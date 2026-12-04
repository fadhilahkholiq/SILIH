<?php

namespace Tests\Feature;

use App\Enums\AssetType;
use App\Enums\DepositStatus;
use App\Enums\DepositType;
use App\Enums\UserRole;
use App\Models\Asset;
use App\Models\Borrower;
use App\Models\Category;
use App\Models\Deposit;
use App\Models\InspectionPhoto;
use App\Models\Loan;
use App\Services\FeatureToggleService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PrivateFilesAndPhase2TogglesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->useTempLockPath(true);
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
    }

    public function test_private_bast_signature_and_inspection_photos_enforce_authorization(): void
    {
        $operator = $this->createUserWithRole(UserRole::Operator);
        $memberOwner = $this->createUserWithRole(UserRole::Member);
        $otherMember = $this->createUserWithRole(UserRole::Member);
        $auditor = $this->createUserWithRole(UserRole::Auditor);

        $borrower = Borrower::query()->create([
            'user_id' => $memberOwner->id,
            'name' => $memberOwner->name,
            'phone' => '081234560000',
        ]);

        $category = Category::query()->create(['name' => 'Alat', 'slug' => 'alat']);
        $asset = Asset::query()->create([
            'category_id' => $category->id,
            'asset_type' => AssetType::Bulk->value,
            'sku' => 'ALT-01',
            'qr_token' => fake()->uuid(),
            'name' => 'Generator Portable',
            'slug' => 'generator-portable',
            'total_quantity' => 2,
            'available_quantity' => 2,
        ]);

        $tinyPng = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';
        $photo = UploadedFile::fake()->image('out.jpg', 200, 200);

        $this->actingAs($operator)->post('/admin/loans', [
            'borrower_id' => $borrower->id,
            'due_at' => now()->addDays(3)->toDateTimeString(),
            'borrower_signature' => $tinyPng,
            'operator_signature' => $tinyPng,
            'items' => [
                [
                    'asset_id' => $asset->id,
                    'quantity' => 1,
                    'condition_out' => 'good',
                    'photos' => [$photo],
                ],
            ],
        ])->assertRedirect();

        $loan = Loan::query()->firstOrFail();
        $inspectionPhoto = InspectionPhoto::query()->firstOrFail();

        // Owning member can download own BAST and view private files
        $this->actingAs($memberOwner)->get("/loans/{$loan->id}/bast")->assertOk();
        $this->actingAs($memberOwner)->get("/loans/{$loan->id}/signatures/borrower")->assertOk();
        $this->actingAs($memberOwner)->get("/loans/{$loan->id}/photos/{$inspectionPhoto->id}")->assertOk();

        // Another member receives 403 Forbidden
        $this->actingAs($otherMember)->get("/loans/{$loan->id}/bast")->assertForbidden();
        $this->actingAs($otherMember)->get("/loans/{$loan->id}/signatures/borrower")->assertForbidden();
        $this->actingAs($otherMember)->get("/loans/{$loan->id}/photos/{$inspectionPhoto->id}")->assertForbidden();

        // Auditor is strictly read-only: cannot checkout, checkin, or renew
        $this->actingAs($auditor)->get("/admin/loans/{$loan->id}")->assertOk();
        $this->actingAs($auditor)->post('/admin/loans', [])->assertForbidden();
        $this->actingAs($auditor)->post("/admin/loans/{$loan->id}/checkin", [])->assertForbidden();
        $this->actingAs($auditor)->post("/admin/loans/{$loan->id}/renew", [])->assertForbidden();
    }

    public function test_bast_pdf_and_deposits_feature_toggles_gate_routes_and_workflows(): void
    {
        $operator = $this->createUserWithRole(UserRole::Operator);
        $category = Category::query()->create(['name' => 'Properti', 'slug' => 'properti']);
        $asset = Asset::query()->create([
            'category_id' => $category->id,
            'asset_type' => AssetType::Bulk->value,
            'sku' => 'PRP-01',
            'qr_token' => fake()->uuid(),
            'name' => 'Sound System',
            'slug' => 'sound-system',
            'total_quantity' => 2,
            'available_quantity' => 2,
        ]);
        $borrower = Borrower::query()->create(['name' => 'Tono', 'phone' => '081211112222']);

        $toggles = app(FeatureToggleService::class);
        $toggles->set('bast_pdf', false);
        $toggles->set('deposits', false);

        $this->actingAs($operator)->post('/admin/loans', [
            'borrower_id' => $borrower->id,
            'due_at' => now()->addDays(2)->toDateTimeString(),
            'items' => [
                ['asset_id' => $asset->id, 'quantity' => 1, 'condition_out' => 'good'],
            ],
            'deposit' => [
                'type' => DepositType::Cash->value,
                'amount' => 100000,
            ],
        ])->assertRedirect();

        $loan = Loan::query()->firstOrFail();
        $this->assertNull($loan->bast_pdf_path);
        $this->assertCount(0, $loan->deposits);
        $this->actingAs($operator)->get("/loans/{$loan->id}/bast")->assertNotFound();

        // Enable deposits & bast_pdf, then verify deposit lifecycle
        $toggles->set('deposits', true);
        $toggles->set('bast_pdf', true);

        $this->actingAs($operator)->post('/admin/loans', [
            'borrower_id' => $borrower->id,
            'due_at' => now()->addDays(2)->toDateTimeString(),
            'items' => [
                ['asset_id' => $asset->id, 'quantity' => 1, 'condition_out' => 'good'],
            ],
            'deposit' => [
                'type' => DepositType::Cash->value,
                'amount' => 150000,
                'description' => 'Uang jaminan',
            ],
        ])->assertRedirect();

        $secondLoan = Loan::query()->latest('id')->firstOrFail();
        $this->assertNotNull($secondLoan->bast_pdf_path);
        $deposit = Deposit::query()->where('loan_id', $secondLoan->id)->firstOrFail();
        $this->assertSame(DepositStatus::Held, $deposit->status);

        $this->actingAs($operator)
            ->patch("/admin/loans/{$secondLoan->id}/deposits/{$deposit->id}", [
                'status' => DepositStatus::Returned->value,
            ])
            ->assertRedirect();

        $this->assertSame(DepositStatus::Returned, $deposit->fresh()->status);

        // Disable deposits again -> route returns 404
        $toggles->set('deposits', false);
        $this->actingAs($operator)
            ->patch("/admin/loans/{$secondLoan->id}/deposits/{$deposit->id}", [
                'status' => DepositStatus::Forfeited->value,
            ])
            ->assertNotFound();
    }
}

<?php

namespace Tests\Feature;

use App\Enums\AssetType;
use App\Enums\LoanItemStatus;
use App\Enums\LoanStatus;
use App\Enums\UnitCondition;
use App\Enums\UnitStatus;
use App\Enums\UserRole;
use App\Models\Asset;
use App\Models\AssetUnit;
use App\Models\Borrower;
use App\Models\Category;
use App\Models\Loan;
use App\Services\WhatsAppLinkBuilder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LoanCheckinAndRenewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->useTempLockPath(true);
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
    }

    public function test_partial_checkin_transitions_loan_status_and_restores_stock(): void
    {
        $operator = $this->createUserWithRole(UserRole::Operator);
        $category = Category::query()->create(['name' => 'Kegiatan', 'slug' => 'kegiatan']);

        $tent = Asset::query()->create([
            'category_id' => $category->id,
            'asset_type' => AssetType::Bulk->value,
            'sku' => 'TND-01',
            'qr_token' => fake()->uuid(),
            'name' => 'Tenda',
            'slug' => 'tenda',
            'total_quantity' => 5,
            'available_quantity' => 5,
        ]);

        $projector = Asset::query()->create([
            'category_id' => $category->id,
            'asset_type' => AssetType::Serialized->value,
            'sku' => 'PRJ-01',
            'qr_token' => fake()->uuid(),
            'name' => 'Proyektor',
            'slug' => 'proyektor',
            'total_quantity' => 1,
            'available_quantity' => 1,
        ]);
        $projUnit = AssetUnit::query()->create([
            'asset_id' => $projector->id,
            'unit_code' => 'PRJ-01-001',
            'qr_token' => fake()->uuid(),
        ]);

        $borrower = Borrower::query()->create(['name' => 'Dewi Lestari', 'phone' => '081345678901']);

        $this->actingAs($operator)->post('/admin/loans', [
            'borrower_id' => $borrower->id,
            'due_at' => now()->addDays(4)->toDateTimeString(),
            'items' => [
                ['asset_id' => $tent->id, 'quantity' => 4, 'condition_out' => 'good'],
                ['asset_id' => $projector->id, 'asset_unit_id' => $projUnit->id, 'quantity' => 1, 'condition_out' => 'good'],
            ],
        ])->assertRedirect();

        $loan = Loan::query()->with('items')->firstOrFail();
        $tentItem = $loan->items->firstWhere('asset_id', $tent->id);
        $projItem = $loan->items->firstWhere('asset_id', $projector->id);

        $this->assertSame(1, $tent->fresh()->available_quantity);
        $this->assertSame(UnitStatus::Loaned, $projUnit->fresh()->status);

        // Partial check-in: return 2 of 4 tents only
        $this->actingAs($operator)->post("/admin/loans/{$loan->id}/checkin", [
            'items' => [
                [
                    'loan_item_id' => $tentItem->id,
                    'quantity_returned' => 2,
                    'condition_in' => UnitCondition::Good->value,
                ],
            ],
        ])->assertRedirect();

        $loan->refresh();
        $this->assertSame(LoanStatus::PartiallyReturned, $loan->status);
        $this->assertSame(LoanItemStatus::PartiallyReturned, $tentItem->fresh()->status);
        $this->assertSame(3, $tent->fresh()->available_quantity);

        // Return remaining 2 tents + damaged projector
        $checkinPhoto = UploadedFile::fake()->image('damaged.webp', 300, 300);
        $this->actingAs($operator)->post("/admin/loans/{$loan->id}/checkin", [
            'items' => [
                [
                    'loan_item_id' => $tentItem->id,
                    'quantity_returned' => 2,
                    'condition_in' => UnitCondition::Good->value,
                ],
                [
                    'loan_item_id' => $projItem->id,
                    'quantity_returned' => 1,
                    'condition_in' => UnitCondition::Damaged->value,
                    'notes' => 'Lensa retak',
                    'photos' => [$checkinPhoto],
                ],
            ],
        ])->assertRedirect();

        $loan->refresh();
        $this->assertSame(LoanStatus::Returned, $loan->status);
        $this->assertNotNull($loan->returned_at);
        $this->assertSame(5, $tent->fresh()->available_quantity);
        $this->assertSame(UnitCondition::Damaged, $projUnit->fresh()->condition);
        $this->assertSame(UnitStatus::Maintenance, $projUnit->fresh()->status);
        $this->assertSame(0, $projector->fresh()->available_quantity);
    }

    public function test_operator_can_renew_loan_and_build_whatsapp_link(): void
    {
        $operator = $this->createUserWithRole(UserRole::Operator);
        $category = Category::query()->create(['name' => 'Buku', 'slug' => 'buku']);
        $book = Asset::query()->create([
            'category_id' => $category->id,
            'asset_type' => AssetType::Bulk->value,
            'sku' => 'BK-01',
            'qr_token' => fake()->uuid(),
            'name' => 'Panduan Komunitas',
            'slug' => 'panduan-komunitas',
            'total_quantity' => 2,
            'available_quantity' => 2,
        ]);
        $borrower = Borrower::query()->create(['name' => 'Rudi', 'phone' => '0812-8888-9999']);

        $this->actingAs($operator)->post('/admin/loans', [
            'borrower_id' => $borrower->id,
            'due_at' => now()->addDays(2)->toDateTimeString(),
            'items' => [
                ['asset_id' => $book->id, 'quantity' => 1, 'condition_out' => 'good'],
            ],
        ])->assertRedirect();

        $loan = Loan::query()->firstOrFail();
        $newDue = now()->addDays(7)->format('Y-m-d H:i:s');

        $this->actingAs($operator)->post("/admin/loans/{$loan->id}/renew", [
            'due_at' => $newDue,
            'notes' => 'Perpanjangan disetujui',
        ])->assertRedirect();

        $loan->refresh();
        $this->assertSame(1, $loan->renewal_count);

        $waUrl = app(WhatsAppLinkBuilder::class)->forLoan($loan);
        $this->assertNotNull($waUrl);
        $this->assertStringStartsWith('https://wa.me/6281288889999?text=', $waUrl);
        $this->assertStringContainsString(rawurlencode($loan->loan_code), $waUrl);
    }
}

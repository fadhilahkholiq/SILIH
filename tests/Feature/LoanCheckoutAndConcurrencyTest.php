<?php

namespace Tests\Feature;

use App\Enums\AssetType;
use App\Enums\LoanStatus;
use App\Enums\UnitStatus;
use App\Enums\UserRole;
use App\Models\Asset;
use App\Models\AssetKitItem;
use App\Models\AssetUnit;
use App\Models\Borrower;
use App\Models\Category;
use App\Models\Loan;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LoanCheckoutAndConcurrencyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->useTempLockPath(true);
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
    }

    public function test_batch_checkout_mixed_serialized_bulk_and_kit_and_blocks_child_components(): void
    {
        $operator = $this->createUserWithRole(UserRole::Operator);
        $category = Category::query()->create(['name' => 'Medis', 'slug' => 'medis']);

        // 1. Standalone serialized asset
        $wheelchair = Asset::query()->create([
            'category_id' => $category->id,
            'asset_type' => AssetType::Serialized->value,
            'sku' => 'KRS-01',
            'qr_token' => fake()->uuid(),
            'name' => 'Kursi Roda',
            'slug' => 'kursi-roda',
            'checklist_template' => ['Rem tangan', 'Bantalan duduk'],
            'total_quantity' => 1,
            'available_quantity' => 1,
        ]);
        $wheelchairUnit = AssetUnit::query()->create([
            'asset_id' => $wheelchair->id,
            'unit_code' => 'KRS-01-001',
            'qr_token' => fake()->uuid(),
        ]);

        // 2. Bulk asset
        $chairs = Asset::query()->create([
            'category_id' => $category->id,
            'asset_type' => AssetType::Bulk->value,
            'sku' => 'LPT-01',
            'qr_token' => fake()->uuid(),
            'name' => 'Kursi Lipat',
            'slug' => 'kursi-lipat',
            'total_quantity' => 5,
            'available_quantity' => 5,
        ]);

        // 3. Kit containing a pinned serialized unit + 2 bulk cables
        $mic = Asset::query()->create([
            'category_id' => $category->id,
            'asset_type' => AssetType::Serialized->value,
            'sku' => 'MIC-01',
            'qr_token' => fake()->uuid(),
            'name' => 'Mikrofon',
            'slug' => 'mikrofon',
            'total_quantity' => 1,
            'available_quantity' => 1,
        ]);
        $micUnit = AssetUnit::query()->create([
            'asset_id' => $mic->id,
            'unit_code' => 'MIC-01-001',
            'qr_token' => fake()->uuid(),
        ]);
        $cables = Asset::query()->create([
            'category_id' => $category->id,
            'asset_type' => AssetType::Bulk->value,
            'sku' => 'CBL-01',
            'qr_token' => fake()->uuid(),
            'name' => 'Kabel Audio',
            'slug' => 'kabel-audio',
            'total_quantity' => 3,
            'available_quantity' => 3,
        ]);

        $kit = Asset::query()->create([
            'category_id' => $category->id,
            'asset_type' => AssetType::Kit->value,
            'sku' => 'KIT-SND',
            'qr_token' => fake()->uuid(),
            'name' => 'Paket Sound Mini',
            'slug' => 'paket-sound-mini',
            'total_quantity' => 1,
            'available_quantity' => 1,
        ]);
        AssetKitItem::query()->create([
            'kit_asset_id' => $kit->id,
            'component_asset_id' => $mic->id,
            'component_unit_id' => $micUnit->id,
            'quantity' => 1,
        ]);
        AssetKitItem::query()->create([
            'kit_asset_id' => $kit->id,
            'component_asset_id' => $cables->id,
            'quantity' => 2,
        ]);

        $borrower = Borrower::query()->create([
            'name' => 'Budi Santoso',
            'phone' => '081234567890',
        ]);

        // Verify scan API returns kit breakdown
        $this->actingAs($operator)
            ->getJson("/api/operator/scan/{$kit->qr_token}")
            ->assertOk()
            ->assertJson([
                'available' => true,
                'asset' => ['sku' => 'KIT-SND'],
            ])
            ->assertJsonCount(2, 'kit_components');

        $tinyPng = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';
        $photo = UploadedFile::fake()->image('condition.jpg', 400, 400);

        $this->actingAs($operator)->post('/admin/loans', [
            'borrower_id' => $borrower->id,
            'due_at' => now()->addDays(5)->toDateTimeString(),
            'purpose' => 'Acara warga',
            'borrower_signature' => $tinyPng,
            'operator_signature' => $tinyPng,
            'items' => [
                [
                    'asset_id' => $wheelchair->id,
                    'asset_unit_id' => $wheelchairUnit->id,
                    'quantity' => 1,
                    'condition_out' => 'good',
                    'checklist_results' => [
                        ['item' => 'Rem tangan', 'checked' => true, 'note' => ''],
                    ],
                    'photos' => [$photo],
                ],
                [
                    'asset_id' => $chairs->id,
                    'quantity' => 3,
                    'condition_out' => 'good',
                ],
                [
                    'asset_id' => $kit->id,
                    'quantity' => 1,
                    'condition_out' => 'good',
                ],
            ],
        ])->assertRedirect();

        $loan = Loan::query()->firstOrFail();
        $this->assertSame(LoanStatus::Active, $loan->status);
        $this->assertCount(4, $loan->items); // wheelchair + chairs + micUnit + cables
        $this->assertNotNull($loan->bast_pdf_path);
        Storage::disk('local')->assertExists($loan->bast_pdf_path);
        Storage::disk('local')->assertExists($loan->borrower_signature_path);
        Storage::disk('local')->assertExists($loan->operator_signature_path);

        // Serialized unit & kit child unit both marked loaned
        $this->assertSame(UnitStatus::Loaned, $wheelchairUnit->fresh()->status);
        $this->assertSame(UnitStatus::Loaned, $micUnit->fresh()->status);
        $this->assertSame(2, $chairs->fresh()->available_quantity);
        $this->assertSame(1, $cables->fresh()->available_quantity);
        $this->assertSame(0, $kit->fresh()->available_quantity);

        // Attempting to separately loan the kit's child mic unit MUST be rejected
        $otherBorrower = Borrower::query()->create(['name' => 'Siti Aminah', 'phone' => '081299988877']);

        $this->actingAs($operator)->post('/admin/loans', [
            'borrower_id' => $otherBorrower->id,
            'due_at' => now()->addDays(2)->toDateTimeString(),
            'items' => [
                [
                    'asset_id' => $mic->id,
                    'asset_unit_id' => $micUnit->id,
                    'quantity' => 1,
                    'condition_out' => 'good',
                ],
            ],
        ])->assertSessionHasErrors('items');

        // Attempting to exceed remaining bulk stock MUST be rejected
        $this->actingAs($operator)->post('/admin/loans', [
            'borrower_id' => $otherBorrower->id,
            'due_at' => now()->addDays(2)->toDateTimeString(),
            'items' => [
                [
                    'asset_id' => $chairs->id,
                    'quantity' => 3, // only 2 left!
                    'condition_out' => 'good',
                ],
            ],
        ])->assertSessionHasErrors('items');
    }

    public function test_suspended_borrower_cannot_checkout(): void
    {
        $operator = $this->createUserWithRole(UserRole::Operator);
        $category = Category::query()->create(['name' => 'Umum', 'slug' => 'umum']);
        $asset = Asset::query()->create([
            'category_id' => $category->id,
            'asset_type' => AssetType::Bulk->value,
            'sku' => 'BLK-01',
            'qr_token' => fake()->uuid(),
            'name' => 'Meja Lipat',
            'slug' => 'meja-lipat',
            'total_quantity' => 4,
            'available_quantity' => 4,
        ]);
        $borrower = Borrower::query()->create([
            'name' => 'Suspended User',
            'phone' => '08111111111',
            'is_suspended' => true,
            'suspension_reason' => 'Terlambat',
        ]);

        $this->actingAs($operator)->post('/admin/loans', [
            'borrower_id' => $borrower->id,
            'due_at' => now()->addDays(2)->toDateTimeString(),
            'items' => [
                ['asset_id' => $asset->id, 'quantity' => 1, 'condition_out' => 'good'],
            ],
        ])->assertSessionHasErrors('borrower_id');
    }
}

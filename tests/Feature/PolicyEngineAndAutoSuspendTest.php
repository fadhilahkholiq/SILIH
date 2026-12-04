<?php

namespace Tests\Feature;

use App\Actions\Loans\CheckoutLoan;
use App\Actions\Loans\RenewLoan;
use App\Actions\Reservations\CreateReservation;
use App\Enums\AssetType;
use App\Enums\ReservationStatus;
use App\Enums\UnitCondition;
use App\Enums\UserRole;
use App\Models\Asset;
use App\Models\Borrower;
use App\Models\Category;
use App\Models\LendingPolicy;
use App\Models\Loan;
use App\Models\Reservation;
use App\Services\FeatureToggleService;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class PolicyEngineAndAutoSuspendTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->useTempLockPath(true);
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
    }

    public function test_policy_engine_enforces_quota_days_renewals_bast_and_super_admin_override(): void
    {
        app(FeatureToggleService::class)->set('deposits', true);

        $operator = $this->createUserWithRole(UserRole::Operator);
        $superAdmin = $this->createUserWithRole(UserRole::SuperAdmin);
        $category = Category::query()->create(['name' => 'Special Gear', 'slug' => 'special-gear']);

        LendingPolicy::query()->create([
            'category_id' => $category->id,
            'max_active_items' => 2,
            'max_loan_days' => 5,
            'max_renewals' => 1,
            'grace_period_days' => 1,
            'auto_suspend_overdue_days' => 3,
            'require_bast' => true,
            'require_deposit' => true,
        ]);

        $asset = Asset::query()->create([
            'category_id' => $category->id,
            'asset_type' => AssetType::Bulk->value,
            'sku' => 'GEAR-01',
            'qr_token' => fake()->uuid(),
            'name' => 'Climbing Harness',
            'slug' => 'climbing-harness',
            'total_quantity' => 10,
            'available_quantity' => 10,
        ]);

        $borrower = Borrower::query()->create([
            'member_code' => 'MBR-P01',
            'name' => 'Rizky Hidayat',
            'phone' => '628133333333',
        ]);

        $sampleSig = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

        // Exceeds max_active_items (3 > 2) for operator -> rejected
        $quotaFailed = false;
        try {
            app(CheckoutLoan::class)->execute([
                'borrower_id' => $borrower->id,
                'due_at' => now()->addDays(2)->toDateTimeString(),
                'borrower_signature' => $sampleSig,
                'operator_signature' => $sampleSig,
                'deposit' => ['type' => 'cash', 'amount' => 50000],
                'items' => [['asset_id' => $asset->id, 'quantity' => 3, 'condition_out' => UnitCondition::Good->value]],
            ], $operator);
        } catch (ValidationException $e) {
            $quotaFailed = array_key_exists('items', $e->errors());
        }
        $this->assertTrue($quotaFailed);

        // Missing BAST signature -> rejected when require_bast = true
        $bastFailed = false;
        try {
            app(CheckoutLoan::class)->execute([
                'borrower_id' => $borrower->id,
                'due_at' => now()->addDays(2)->toDateTimeString(),
                'deposit' => ['type' => 'cash', 'amount' => 50000],
                'items' => [['asset_id' => $asset->id, 'quantity' => 1, 'condition_out' => UnitCondition::Good->value]],
            ], $operator);
        } catch (ValidationException $e) {
            $bastFailed = array_key_exists('borrower_signature', $e->errors());
        }
        $this->assertTrue($bastFailed);

        // Missing deposit -> rejected when require_deposit = true
        $depositFailed = false;
        try {
            app(CheckoutLoan::class)->execute([
                'borrower_id' => $borrower->id,
                'due_at' => now()->addDays(2)->toDateTimeString(),
                'borrower_signature' => $sampleSig,
                'operator_signature' => $sampleSig,
                'items' => [['asset_id' => $asset->id, 'quantity' => 1, 'condition_out' => UnitCondition::Good->value]],
            ], $operator);
        } catch (ValidationException $e) {
            $depositFailed = array_key_exists('deposit', $e->errors());
        }
        $this->assertTrue($depositFailed);

        // Exceeds max_loan_days (8 > 5) on reservation -> rejected
        $resDaysFailed = false;
        try {
            app(CreateReservation::class)->execute([
                'borrower_id' => $borrower->id,
                'start_at' => now()->addDay()->toDateTimeString(),
                'end_at' => now()->addDays(9)->toDateTimeString(),
                'items' => [['asset_id' => $asset->id, 'quantity' => 1]],
            ]);
        } catch (ValidationException $e) {
            $resDaysFailed = array_key_exists('end_at', $e->errors());
        }
        $this->assertTrue($resDaysFailed);

        // Super admin override succeeds even with quota + days exceeded and writes activity_log
        $loan = app(CheckoutLoan::class)->execute([
            'borrower_id' => $borrower->id,
            'due_at' => now()->addDays(6)->toDateTimeString(),
            'policy_override' => true,
            'items' => [['asset_id' => $asset->id, 'quantity' => 3, 'condition_out' => UnitCondition::Good->value]],
        ], $superAdmin);

        $this->assertDatabaseHas('activity_log', [
            'description' => 'policy_overridden',
            'causer_id' => $superAdmin->id,
        ]);
        $this->assertNotNull(Activity::query()->where('description', 'policy_overridden')->first());

        // First renewal within max_loan_days succeeds; second renewal fails (max_renewals = 1)
        $renewed = app(RenewLoan::class)->execute($loan, CarbonImmutable::instance($loan->due_at)->addDays(3), null, $operator);
        $this->assertSame(1, $renewed->renewal_count);

        $secondRenewalFailed = false;
        try {
            app(RenewLoan::class)->execute($renewed, CarbonImmutable::instance($renewed->due_at)->addDays(2), null, $operator);
        } catch (ValidationException $e) {
            $secondRenewalFailed = array_key_exists('loan', $e->errors());
        }
        $this->assertTrue($secondRenewalFailed);
    }

    public function test_auto_suspend_and_expire_reservations_commands_and_policy_rbac(): void
    {
        $superAdmin = $this->createUserWithRole(UserRole::SuperAdmin);
        app(FeatureToggleService::class)->set('deposits', true);

        $operator = $this->createUserWithRole(UserRole::Operator);
        $auditor = $this->createUserWithRole(UserRole::Auditor);
        $category = Category::query()->create(['name' => 'General', 'slug' => 'general']);

        $asset = Asset::query()->create([
            'category_id' => $category->id,
            'asset_type' => AssetType::Bulk->value,
            'sku' => 'GEN-01',
            'qr_token' => fake()->uuid(),
            'name' => 'Folding Chair',
            'slug' => 'folding-chair',
            'total_quantity' => 10,
            'available_quantity' => 10,
        ]);

        // Set global policy auto_suspend_overdue_days = 3, grace_period_days = 1
        $globalPolicy = LendingPolicy::query()->whereNull('category_id')->firstOrFail();
        $globalPolicy->update([
            'auto_suspend_overdue_days' => 3,
            'grace_period_days' => 1,
        ]);

        $borrower = Borrower::query()->create([
            'member_code' => 'MBR-S01',
            'name' => 'Bambang Overdue',
            'phone' => '628144444444',
        ]);

        $overdueLoan = Loan::query()->create([
            'loan_code' => 'LN-OVERDUE-01',
            'borrower_id' => $borrower->id,
            'operator_id' => $operator->id,
            'status' => 'active',
            'loaned_at' => now()->subDays(12),
            'due_at' => now()->subDays(5),
        ]);

        $staleReservation = Reservation::query()->create([
            'reservation_code' => 'RSV-STALE-01',
            'borrower_id' => $borrower->id,
            'status' => ReservationStatus::Approved->value,
            'start_at' => now()->subDays(2),
            'end_at' => now()->addDay(),
        ]);

        $this->artisan('silih:check-auto-suspend')->assertExitCode(0);
        $this->artisan('silih:expire-reservations')->assertExitCode(0);

        $this->assertTrue($borrower->fresh()->is_suspended);
        $this->assertNotNull($overdueLoan->fresh());
        $this->assertEquals(ReservationStatus::Expired, $staleReservation->fresh()->status);

        // Suspended borrower cannot check out new items
        $blocked = false;
        try {
            app(CheckoutLoan::class)->execute([
                'borrower_id' => $borrower->id,
                'due_at' => now()->addDays(2)->toDateTimeString(),
                'items' => [['asset_id' => $asset->id, 'quantity' => 1, 'condition_out' => UnitCondition::Good->value]],
            ], $operator);
        } catch (ValidationException $e) {
            $blocked = array_key_exists('borrower_id', $e->errors());
        }
        $this->assertTrue($blocked);

        // RBAC checks on /admin/policies
        $this->actingAs($auditor)->get('/admin/policies')->assertOk();
        $this->actingAs($operator)->post('/admin/policies', [
            'category_id' => $category->id,
            'max_active_items' => 3,
            'max_loan_days' => 4,
            'max_renewals' => 1,
            'grace_period_days' => 1,
        ])->assertForbidden();

        $this->actingAs($superAdmin)->post('/admin/policies', [
            'category_id' => $category->id,
            'max_active_items' => 3,
            'max_loan_days' => 4,
            'max_renewals' => 1,
            'grace_period_days' => 1,
        ])->assertRedirect();

        // Global policy cannot be deleted
        $this->actingAs($superAdmin)->delete("/admin/policies/{$globalPolicy->id}")->assertStatus(422);

        // Disabled policies feature returns 404
        app(FeatureToggleService::class)->set('policies', false);
        $this->actingAs($superAdmin)->get('/admin/policies')->assertNotFound();
    }
}

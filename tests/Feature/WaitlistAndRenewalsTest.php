<?php

namespace Tests\Feature;

use App\Enums\AssetType;
use App\Enums\RenewalRequestStatus;
use App\Enums\UnitCondition;
use App\Enums\UserRole;
use App\Enums\WaitlistStatus;
use App\Models\Asset;
use App\Models\Borrower;
use App\Models\Category;
use App\Models\Loan;
use App\Models\RenewalRequest;
use App\Models\Waitlist;
use App\Notifications\WaitlistAvailableNotification;
use App\Services\FeatureToggleService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WaitlistAndRenewalsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->useTempLockPath(true);
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
    }

    public function test_checkin_notifies_oldest_waiting_entry_in_waitlist(): void
    {
        Notification::fake();

        $operator = $this->createUserWithRole(UserRole::Operator);
        $borrowerUser = $this->createUserWithRole(UserRole::Member);
        $firstWaiter = $this->createUserWithRole(UserRole::Member);
        $secondWaiter = $this->createUserWithRole(UserRole::Member);

        $category = Category::query()->create(['name' => 'Umum', 'slug' => 'umum']);
        $asset = Asset::query()->create([
            'category_id' => $category->id,
            'asset_type' => AssetType::Bulk->value,
            'sku' => 'GEN-01',
            'qr_token' => fake()->uuid(),
            'name' => 'Genset 2KW',
            'slug' => 'genset-2kw',
            'total_quantity' => 1,
            'available_quantity' => 1,
        ]);

        $borrower = Borrower::query()->create([
            'user_id' => $borrowerUser->id,
            'name' => $borrowerUser->name,
            'phone' => '081234560001',
        ]);

        $this->actingAs($operator)->post('/admin/loans', [
            'borrower_id' => $borrower->id,
            'due_at' => now()->addDays(2)->toDateTimeString(),
            'items' => [['asset_id' => $asset->id, 'quantity' => 1, 'condition_out' => 'good']],
        ])->assertRedirect();

        $loan = Loan::query()->with('items')->firstOrFail();

        // Two members join waitlist in order
        $this->actingAs($firstWaiter)->post('/member/waitlists', ['asset_id' => $asset->id])->assertRedirect();
        $this->actingAs($secondWaiter)->post('/member/waitlists', ['asset_id' => $asset->id])->assertRedirect();

        $firstEntry = Waitlist::query()->orderBy('id')->firstOrFail();
        $secondEntry = Waitlist::query()->orderByDesc('id')->firstOrFail();

        // Operator checks in the asset -> oldest waiter is notified
        $this->actingAs($operator)->post("/admin/loans/{$loan->id}/checkin", [
            'items' => [
                [
                    'loan_item_id' => $loan->items->first()->id,
                    'quantity_returned' => 1,
                    'condition_in' => UnitCondition::Good->value,
                ],
            ],
        ])->assertRedirect();

        $this->assertSame(WaitlistStatus::Notified, $firstEntry->fresh()->status);
        $this->assertNotNull($firstEntry->fresh()->notified_at);
        $this->assertSame(WaitlistStatus::Waiting, $secondEntry->fresh()->status);

        Notification::assertSentTo($firstWaiter, WaitlistAvailableNotification::class);
        Notification::assertNotSentTo($secondWaiter, WaitlistAvailableNotification::class);
    }

    public function test_member_can_submit_renewal_request_and_operator_can_approve(): void
    {
        $operator = $this->createUserWithRole(UserRole::Operator);
        $member = $this->createUserWithRole(UserRole::Member);
        $borrower = Borrower::query()->create([
            'user_id' => $member->id,
            'name' => $member->name,
            'phone' => '081234560002',
        ]);

        $category = Category::query()->create(['name' => 'Umum', 'slug' => 'umum']);
        $asset = Asset::query()->create([
            'category_id' => $category->id,
            'asset_type' => AssetType::Bulk->value,
            'sku' => 'PRJ-02',
            'qr_token' => fake()->uuid(),
            'name' => 'Layar Proyektor',
            'slug' => 'layar-proyektor',
            'total_quantity' => 2,
            'available_quantity' => 2,
        ]);

        $this->actingAs($operator)->post('/admin/loans', [
            'borrower_id' => $borrower->id,
            'due_at' => now()->addDays(2)->toDateTimeString(),
            'items' => [['asset_id' => $asset->id, 'quantity' => 1, 'condition_out' => 'good']],
        ])->assertRedirect();

        $loan = Loan::query()->firstOrFail();
        $requestedDue = now()->addDays(7)->format('Y-m-d H:i:s');

        $this->actingAs($member)->post("/member/loans/{$loan->id}/renew", [
            'requested_due_at' => $requestedDue,
            'reason' => 'Acara diperpanjang',
        ])->assertRedirect();

        $renewal = RenewalRequest::query()->firstOrFail();
        $this->assertSame(RenewalRequestStatus::Pending, $renewal->status);

        $this->actingAs($operator)->post("/admin/renewals/{$renewal->id}/review", [
            'decision' => RenewalRequestStatus::Approved->value,
            'review_notes' => 'Disetujui',
        ])->assertRedirect();

        $this->assertSame(RenewalRequestStatus::Approved, $renewal->fresh()->status);
        $this->assertSame(1, $loan->fresh()->renewal_count);
    }

    public function test_disabled_reservations_and_waitlist_toggles_return_404(): void
    {
        $member = $this->createUserWithRole(UserRole::Member);
        $operator = $this->createUserWithRole(UserRole::Operator);
        $toggles = app(FeatureToggleService::class);

        $toggles->set('reservations', false);
        $toggles->set('waitlist', false);

        $this->actingAs($member)->get('/member/reservations')->assertNotFound();
        $this->actingAs($member)->get('/member/reservations/create')->assertNotFound();
        $this->actingAs($operator)->get('/admin/reservations')->assertNotFound();
        $this->actingAs($member)->get('/member/waitlists')->assertNotFound();
    }
}

<?php

namespace Tests\Feature;

use App\Enums\AssetType;
use App\Enums\UserRole;
use App\Models\Asset;
use App\Models\Borrower;
use App\Models\Category;
use App\Models\Loan;
use App\Models\Reservation;
use App\Models\Waitlist;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MemberIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->useTempLockPath(true);
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
    }

    public function test_member_cannot_cancel_or_modify_another_members_reservations_waitlists_or_loans(): void
    {
        $operator = $this->createUserWithRole(UserRole::Operator);
        $auditor = $this->createUserWithRole(UserRole::Auditor);
        $memberA = $this->createUserWithRole(UserRole::Member);
        $memberB = $this->createUserWithRole(UserRole::Member);

        $category = Category::query()->create(['name' => 'Alat', 'slug' => 'alat']);
        $asset = Asset::query()->create([
            'category_id' => $category->id,
            'asset_type' => AssetType::Bulk->value,
            'sku' => 'ISO-01',
            'qr_token' => fake()->uuid(),
            'name' => 'Sound Monitor',
            'slug' => 'sound-monitor',
            'total_quantity' => 3,
            'available_quantity' => 3,
        ]);

        // Member A creates a reservation & joins waitlist
        $this->actingAs($memberA)->post('/member/reservations', [
            'start_at' => now()->addDay()->toDateTimeString(),
            'end_at' => now()->addDays(2)->toDateTimeString(),
            'items' => [['asset_id' => $asset->id, 'quantity' => 1]],
        ])->assertRedirect();

        $this->actingAs($memberA)->post('/member/waitlists', ['asset_id' => $asset->id])->assertRedirect();

        $reservationA = Reservation::query()->firstOrFail();
        $waitlistA = Waitlist::query()->firstOrFail();

        // Operator creates a loan for Member A
        $borrowerA = Borrower::query()->where('user_id', $memberA->id)->firstOrFail();
        $this->actingAs($operator)->post('/admin/loans', [
            'borrower_id' => $borrowerA->id,
            'due_at' => now()->addDays(2)->toDateTimeString(),
            'items' => [['asset_id' => $asset->id, 'quantity' => 1, 'condition_out' => 'good']],
        ])->assertRedirect();
        $loanA = Loan::query()->firstOrFail();

        // Member B receives 403 on all of Member A's records + admin routes
        $this->actingAs($memberB)->post("/member/reservations/{$reservationA->id}/cancel")->assertForbidden();
        $this->actingAs($memberB)->post("/member/waitlists/{$waitlistA->id}/cancel")->assertForbidden();
        $this->actingAs($memberB)->post("/member/loans/{$loanA->id}/renew", [
            'requested_due_at' => now()->addDays(5)->toDateTimeString(),
        ])->assertForbidden();
        $this->actingAs($memberB)->get('/admin/reservations')->assertForbidden();

        // Auditor is strictly read-only on admin reservations queue
        $this->actingAs($auditor)->get('/admin/reservations')->assertOk();
        $this->actingAs($auditor)->post("/admin/reservations/{$reservationA->id}/approve")->assertForbidden();
        $this->actingAs($auditor)->post("/admin/reservations/{$reservationA->id}/cancel")->assertForbidden();
    }
}

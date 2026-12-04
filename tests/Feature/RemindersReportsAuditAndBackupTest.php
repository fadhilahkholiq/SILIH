<?php

namespace Tests\Feature;

use App\Actions\System\CreateBackupArchive;
use App\Enums\AssetType;
use App\Enums\LoanItemStatus;
use App\Enums\LoanStatus;
use App\Enums\ReminderChannel;
use App\Enums\ReminderType;
use App\Enums\UnitCondition;
use App\Enums\UserRole;
use App\Mail\LoanReminderMail;
use App\Models\Asset;
use App\Models\Borrower;
use App\Models\Category;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\ReminderLog;
use App\Models\Setting;
use App\Services\FeatureToggleService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RemindersReportsAuditAndBackupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->useTempLockPath(true);
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
    }

    public function test_due_reminders_dispatch_once_per_day_and_mark_overdue(): void
    {
        Mail::fake();
        Http::fake([
            'https://hooks.example.test/*' => Http::response(['ok' => true], 200),
        ]);

        app(FeatureToggleService::class)->set('webhooks', true);
        Setting::query()->where('key', 'notifications.webhook_url')->firstOrFail()->update(['value' => 'https://hooks.example.test/silih']);
        Setting::query()->where('key', 'notifications.webhook_secret')->firstOrFail()->update(['value' => 'secret-token']);

        $operator = $this->createUserWithRole(UserRole::Operator);
        $borrower = Borrower::query()->create([
            'member_code' => 'MBR-R01',
            'name' => 'Dewi Lestari',
            'phone' => '628155555555',
            'email' => 'dewi@example.org',
        ]);

        $overdueLoan = Loan::query()->create([
            'loan_code' => 'LN-REM-OVR',
            'borrower_id' => $borrower->id,
            'operator_id' => $operator->id,
            'status' => LoanStatus::Active->value,
            'loaned_at' => now()->subDays(5),
            'due_at' => now()->subHours(4),
        ]);

        $dueTodayLoan = Loan::query()->create([
            'loan_code' => 'LN-REM-TDY',
            'borrower_id' => $borrower->id,
            'operator_id' => $operator->id,
            'status' => LoanStatus::Active->value,
            'loaned_at' => now()->subDays(2),
            'due_at' => now()->addHours(2),
        ]);

        $hMinus1Loan = Loan::query()->create([
            'loan_code' => 'LN-REM-HM1',
            'borrower_id' => $borrower->id,
            'operator_id' => $operator->id,
            'status' => LoanStatus::Active->value,
            'loaned_at' => now()->subDay(),
            'due_at' => now()->addDay(),
        ]);

        // Run command twice on the same date -> idempotent deduplication via reminder_logs
        $this->artisan('silih:send-due-reminders')->assertExitCode(0);
        $this->artisan('silih:send-due-reminders')->assertExitCode(0);

        $this->assertEquals(LoanStatus::Overdue, $overdueLoan->fresh()->status);

        Mail::assertSent(LoanReminderMail::class, 3);
        Http::assertSentCount(3);

        $this->assertDatabaseHas('reminder_logs', [
            'loan_id' => $overdueLoan->id,
            'channel' => ReminderChannel::Email->value,
            'reminder_type' => ReminderType::Overdue->value,
        ]);
        $this->assertDatabaseHas('reminder_logs', [
            'loan_id' => $dueTodayLoan->id,
            'channel' => ReminderChannel::Webhook->value,
            'reminder_type' => ReminderType::DueToday->value,
        ]);
        $this->assertDatabaseHas('reminder_logs', [
            'loan_id' => $hMinus1Loan->id,
            'channel' => ReminderChannel::Email->value,
            'reminder_type' => ReminderType::HMinus1->value,
        ]);

        $this->assertSame(6, ReminderLog::query()->count());
    }

    public function test_reports_audit_logs_and_user_management_permissions(): void
    {
        $superAdmin = $this->createUserWithRole(UserRole::SuperAdmin);
        $auditor = $this->createUserWithRole(UserRole::Auditor);
        $operator = $this->createUserWithRole(UserRole::Operator);
        $member = $this->createUserWithRole(UserRole::Member);

        $category = Category::query()->create(['name' => 'IT', 'slug' => 'it']);
        $asset = Asset::query()->create([
            'category_id' => $category->id,
            'asset_type' => AssetType::Bulk->value,
            'sku' => 'IT-01',
            'qr_token' => fake()->uuid(),
            'name' => 'HDMI Cable',
            'slug' => 'hdmi-cable',
            'total_quantity' => 5,
            'available_quantity' => 4,
        ]);

        $borrower = Borrower::query()->create([
            'member_code' => 'MBR-REP1',
            'name' => 'Reporter Test',
            'phone' => '628166666666',
        ]);

        $loan = Loan::query()->create([
            'loan_code' => 'LN-REP-01',
            'borrower_id' => $borrower->id,
            'operator_id' => $operator->id,
            'status' => LoanStatus::Overdue->value,
            'loaned_at' => now()->subDays(4),
            'due_at' => now()->subDay(),
        ]);

        LoanItem::query()->create([
            'loan_id' => $loan->id,
            'asset_id' => $asset->id,
            'quantity_loaned' => 1,
            'quantity_returned' => 0,
            'due_at' => $loan->due_at,
            'condition_out' => UnitCondition::Good->value,
            'status' => LoanItemStatus::Loaned->value,
        ]);

        // Reports accessible to auditor and super_admin, forbidden to member
        $this->actingAs($auditor)->get('/admin/reports')->assertOk();
        $this->actingAs($member)->get('/admin/reports')->assertForbidden();

        foreach (['utilized', 'monthly', 'conditions', 'overdue'] as $type) {
            $csvResponse = $this->actingAs($auditor)->get("/admin/reports/{$type}/csv");
            $csvResponse->assertOk();
            $pdfResponse = $this->actingAs($auditor)->get("/admin/reports/{$type}/pdf");
            $pdfResponse->assertOk();
        }

        // Audit logs accessible to auditor and super_admin, forbidden to operator & member
        $this->actingAs($auditor)->get('/admin/audit-logs')->assertOk();
        $this->actingAs($superAdmin)->get('/admin/audit-logs?causer_id='.$superAdmin->id)->assertOk();
        $this->actingAs($operator)->get('/admin/audit-logs')->assertForbidden();
        $this->actingAs($member)->get('/admin/audit-logs')->assertForbidden();

        // User management strictly super_admin only
        $this->actingAs($auditor)->get('/admin/users')->assertForbidden();
        $this->actingAs($operator)->post('/admin/users', [
            'name' => 'Unauthorized',
            'email' => 'unauth@example.org',
            'password' => 'Secret123!',
            'role' => UserRole::Operator->value,
        ])->assertForbidden();

        $this->actingAs($superAdmin)->post('/admin/users', [
            'name' => 'New Operator',
            'email' => 'newop@example.org',
            'password' => 'Secret123!',
            'role' => UserRole::Operator->value,
            'is_active' => true,
        ])->assertRedirect();

        $this->assertDatabaseHas('users', ['email' => 'newop@example.org']);
    }

    public function test_backup_archive_pure_php_generation_and_super_admin_only_download(): void
    {
        $superAdmin = $this->createUserWithRole(UserRole::SuperAdmin);
        $operator = $this->createUserWithRole(UserRole::Operator);
        $auditor = $this->createUserWithRole(UserRole::Auditor);
        $member = $this->createUserWithRole(UserRole::Member);

        $this->actingAs($operator)->get('/admin/backups/download')->assertForbidden();
        $this->actingAs($auditor)->get('/admin/backups/download')->assertForbidden();
        $this->actingAs($member)->get('/admin/backups/download')->assertForbidden();

        $archivePath = app(CreateBackupArchive::class)->execute();
        Storage::disk('local')->assertExists($archivePath);

        $bytes = Storage::disk('local')->get($archivePath);
        $this->assertIsString($bytes);
        $this->assertStringStartsWith("PK\x03\x04", $bytes);
        $this->assertStringContainsString('.sql', $bytes);

        $response = $this->actingAs($superAdmin)->get('/admin/backups/download');
        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/zip');
    }
}

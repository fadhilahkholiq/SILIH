<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\LendingPolicy;
use App\Models\Setting;
use App\Services\FeatureToggleService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SchemaAndSeedersTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_database_tables_and_baseline_seeders_exist(): void
    {
        $this->useTempLockPath(true);
        $this->seed(DatabaseSeeder::class);

        $expectedTables = [
            'users',
            'settings',
            'categories',
            'locations',
            'assets',
            'asset_units',
            'asset_kit_items',
            'asset_location_movements',
            'borrowers',
            'reservations',
            'loans',
            'reservation_items',
            'loan_items',
            'loan_inspections',
            'inspection_photos',
            'deposits',
            'waitlists',
            'renewal_requests',
            'maintenances',
            'incident_reports',
            'lending_policies',
            'reminder_logs',
            'roles',
            'permissions',
            'activity_log',
            'notifications',
            'jobs',
            'cache',
            'sessions',
        ];

        foreach ($expectedTables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing expected table [{$table}].");
        }

        foreach (UserRole::values() as $role) {
            $this->assertTrue(Role::where('name', $role)->exists(), "Missing role [{$role}].");
        }

        foreach (array_keys(FeatureToggleService::DEFAULTS) as $featureKey) {
            $this->assertTrue(
                Setting::query()->where('key', "features.{$featureKey}")->exists(),
                "Missing setting [features.{$featureKey}]."
            );
        }

        $this->assertTrue(LendingPolicy::query()->whereNull('category_id')->exists());
    }
}

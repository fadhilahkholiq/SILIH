<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /**
     * Canonical granular permissions for SILIH.
     *
     * @return list<string>
     */
    public static function permissions(): array
    {
        return [
            'catalog.view',
            'catalog.manage',
            'locations.view',
            'locations.manage',
            'loans.view',
            'loans.view_own',
            'loans.process',
            'loans.bast_download',
            'reservations.view',
            'reservations.view_own',
            'reservations.create',
            'reservations.approve',
            'waitlist.join',
            'waitlist.manage',
            'maintenance.view',
            'maintenance.manage',
            'incidents.view',
            'incidents.manage',
            'policies.view',
            'policies.manage',
            'reports.view',
            'audit.view',
            'settings.view',
            'settings.manage',
            'users.manage',
            'imports.manage',
            'backups.manage',
        ];
    }

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $allPermissions = self::permissions();

        foreach ($allPermissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $superAdmin = Role::findOrCreate(UserRole::SuperAdmin->value, 'web');
        $operator = Role::findOrCreate(UserRole::Operator->value, 'web');
        $auditor = Role::findOrCreate(UserRole::Auditor->value, 'web');
        $member = Role::findOrCreate(UserRole::Member->value, 'web');

        $superAdmin->syncPermissions($allPermissions);

        $operator->syncPermissions([
            'catalog.view',
            'catalog.manage',
            'locations.view',
            'locations.manage',
            'loans.view',
            'loans.view_own',
            'loans.process',
            'loans.bast_download',
            'reservations.view',
            'reservations.view_own',
            'reservations.create',
            'reservations.approve',
            'waitlist.join',
            'waitlist.manage',
            'maintenance.view',
            'maintenance.manage',
            'incidents.view',
            'incidents.manage',
            'policies.view',
            'reports.view',
        ]);

        // Auditor is strictly read-only across the entire system.
        $auditor->syncPermissions([
            'catalog.view',
            'locations.view',
            'loans.view',
            'reservations.view',
            'maintenance.view',
            'incidents.view',
            'policies.view',
            'reports.view',
            'audit.view',
            'settings.view',
        ]);

        $member->syncPermissions([
            'catalog.view',
            'loans.view_own',
            'loans.bast_download',
            'reservations.view_own',
            'reservations.create',
            'waitlist.join',
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}

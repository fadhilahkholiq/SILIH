<?php

namespace Tests;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\File;

abstract class TestCase extends BaseTestCase
{
    /** @var list<string> */
    private array $tempPaths = [];

    protected function tearDown(): void
    {
        foreach ($this->tempPaths as $path) {
            if (File::exists($path)) {
                File::delete($path);
            }
        }

        $this->tempPaths = [];

        parent::tearDown();
    }

    protected function useTempLockPath(bool $createLock = true): string
    {
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'silih_test_installed_'.uniqid('', true).'.lock';
        $this->tempPaths[] = $path;

        if ($createLock) {
            File::put($path, json_encode(['installed_at' => now()->toIso8601String(), 'version' => '1.0.0']));
        } elseif (File::exists($path)) {
            File::delete($path);
        }

        config(['app.installed_lock_path' => $path]);

        return $path;
    }

    protected function useTempEnvPath(): string
    {
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'silih_test_env_'.uniqid('', true);
        File::copy(base_path('.env.example'), $path);
        $this->tempPaths[] = $path;

        config(['app.installer_env_path' => $path]);

        return $path;
    }

    protected function createUserWithRole(UserRole $role, bool $isActive = true): User
    {
        $this->seed(RolePermissionSeeder::class);

        $user = User::factory()->create([
            'is_active' => $isActive,
        ]);

        $user->assignRole($role->value);

        return $user;
    }
}

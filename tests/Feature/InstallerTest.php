<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InstallerTest extends TestCase
{
    use RefreshDatabase;

    public function test_uninstalled_requests_redirect_to_install_wizard(): void
    {
        $this->useTempLockPath(false);

        $this->get('/')->assertRedirect(route('install.index'));
        $this->get('/login')->assertRedirect(route('install.index'));

        $this->get('/install')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Install/Index')
                ->where('installed', false)
                ->has('requirements.extensions')
                ->has('requirements.permissions')
            );
    }

    public function test_database_connection_test_returns_validation_and_connection_errors(): void
    {
        $this->useTempLockPath(false);

        $this->postJson('/install/database-test', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['db_host', 'db_port', 'db_database', 'db_username']);

        $this->postJson('/install/database-test', [
            'db_host' => '127.0.0.1',
            'db_port' => 39999,
            'db_database' => 'non_existent_db',
            'db_username' => 'invalid_user',
            'db_password' => 'invalid_pass',
        ])
            ->assertStatus(422)
            ->assertJson(['ok' => false]);
    }

    public function test_full_installer_flow_creates_super_admin_and_locks_installer_with_404(): void
    {
        $lockPath = $this->useTempLockPath(false);
        $envPath = $this->useTempEnvPath();

        // Step 3: write .env, migrate, seed (SQLite test DB active in phpunit.xml)
        $this->postJson('/install/setup', [
            'app_url' => 'https://komunitas.example.org',
            'org_name' => 'Klinik Komunitas Harmoni',
            'timezone' => 'Asia/Jakarta',
            'locale' => 'id',
            'db_host' => '127.0.0.1',
            'db_port' => 3306,
            'db_database' => 'silih',
            'db_username' => 'root',
            'db_password' => '',
        ])
            ->assertStatus(200)
            ->assertJson(['ok' => true]);

        $envContents = File::get($envPath);
        $this->assertStringContainsString('APP_NAME="Klinik Komunitas Harmoni"', $envContents);
        $this->assertStringContainsString('QUEUE_CONNECTION=database', $envContents);
        $this->assertStringContainsString('CACHE_STORE=database', $envContents);
        $this->assertStringContainsString('SESSION_DRIVER=database', $envContents);
        $this->assertStringContainsString('FILESYSTEM_DISK=local', $envContents);

        // Step 4: create first super_admin and lock installer
        $this->post('/install/admin', [
            'name' => 'Ketua Pengurus',
            'email' => 'admin@harmoni.org',
            'phone' => '6281234567890',
            'password' => 'SecretPass123!',
            'password_confirmation' => 'SecretPass123!',
        ])->assertRedirect(route('dashboard'));

        $this->assertFileExists($lockPath);

        $admin = User::query()->where('email', 'admin@harmoni.org')->first();
        $this->assertNotNull($admin);
        $this->assertTrue($admin->hasRole(UserRole::SuperAdmin->value));
        $this->assertAuthenticatedAs($admin);

        // Once installed.lock exists, all /install* routes permanently return 404
        $this->get('/install')->assertNotFound();
        $this->postJson('/install/database-test', [
            'db_host' => '127.0.0.1',
            'db_port' => 3306,
            'db_database' => 'silih',
            'db_username' => 'root',
        ])->assertNotFound();
        $this->postJson('/install/setup', [])->assertNotFound();
        $this->post('/install/admin', [])->assertNotFound();
    }
}

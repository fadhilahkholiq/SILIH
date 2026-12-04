<?php

namespace App\Actions\System;

use App\Enums\SettingGroup;
use App\Enums\UserRole;
use App\Models\Setting;
use App\Models\User;
use App\Services\FeatureToggleService;
use App\Services\OrganizationSettingsService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use PDO;
use RuntimeException;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

class RunInstaller
{
    public function __construct(
        private readonly FeatureToggleService $featureToggles,
        private readonly OrganizationSettingsService $organizationSettings,
    ) {}

    public static function lockPath(): string
    {
        $configured = config('app.installed_lock_path');

        return is_string($configured) && $configured !== ''
            ? $configured
            : storage_path('app/installed.lock');
    }

    public static function isInstalled(): bool
    {
        return file_exists(self::lockPath());
    }

    /**
     * Step 1: Verify PHP version, required extensions, and writable directories.
     *
     * @return array{
     *     php_version: string,
     *     php_ok: bool,
     *     extensions: list<array{name: string, label_key: string, passed: bool, required: bool}>,
     *     permissions: list<array{path: string, label: string, passed: bool}>,
     *     all_passed: bool
     * }
     */
    public function checkRequirements(): array
    {
        $phpOk = version_compare(PHP_VERSION, '8.2.0', '>=');
        $hasImageExt = extension_loaded('gd') || extension_loaded('imagick');

        $extensions = [
            ['name' => 'pdo_mysql', 'label_key' => 'installer.ext_pdo_mysql', 'passed' => extension_loaded('pdo_mysql'), 'required' => true],
            ['name' => 'mbstring', 'label_key' => 'installer.ext_mbstring', 'passed' => extension_loaded('mbstring'), 'required' => true],
            ['name' => 'gd_or_imagick', 'label_key' => 'installer.ext_gd_imagick', 'passed' => $hasImageExt, 'required' => true],
            ['name' => 'zip', 'label_key' => 'installer.ext_zip', 'passed' => extension_loaded('zip'), 'required' => true],
            ['name' => 'json', 'label_key' => 'installer.ext_json', 'passed' => extension_loaded('json'), 'required' => true],
            ['name' => 'fileinfo', 'label_key' => 'installer.ext_fileinfo', 'passed' => extension_loaded('fileinfo'), 'required' => true],
        ];

        $envTarget = base_path('.env');
        $envWritable = File::exists($envTarget) ? is_writable($envTarget) : is_writable(base_path());

        $permissions = [
            ['path' => 'storage/app', 'label' => 'storage/app', 'passed' => is_writable(storage_path('app'))],
            ['path' => 'storage/framework', 'label' => 'storage/framework', 'passed' => is_writable(storage_path('framework'))],
            ['path' => 'storage/logs', 'label' => 'storage/logs', 'passed' => is_writable(storage_path('logs'))],
            ['path' => 'bootstrap/cache', 'label' => 'bootstrap/cache', 'passed' => is_writable(base_path('bootstrap/cache'))],
            ['path' => '.env', 'label' => '.env', 'passed' => $envWritable],
        ];

        $allExtensionsPassed = collect($extensions)->every(fn (array $item): bool => $item['passed']);
        $allPermissionsPassed = collect($permissions)->every(fn (array $item): bool => $item['passed']);

        return [
            'php_version' => PHP_VERSION,
            'php_ok' => $phpOk,
            'extensions' => $extensions,
            'permissions' => $permissions,
            'all_passed' => $phpOk && $allExtensionsPassed && $allPermissionsPassed,
        ];
    }

    /**
     * Step 2: Test live MySQL PDO connection using provided credentials.
     *
     * @param  array{db_host: string, db_port: int|string, db_database: string, db_username: string, db_password?: ?string}  $config
     */
    public function testDatabaseConnection(array $config): void
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $config['db_host'],
            $config['db_port'],
            $config['db_database'],
        );

        try {
            new PDO(
                $dsn,
                $config['db_username'],
                (string) ($config['db_password'] ?? ''),
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_TIMEOUT => 5,
                ],
            );
        } catch (Throwable $exception) {
            throw new RuntimeException($exception->getMessage(), 0, $exception);
        }
    }

    /**
     * Step 3: Persist .env configuration, ensure APP_KEY, migrate schema, and seed baseline data.
     *
     * @param  array{
     *     app_url: string,
     *     org_name: string,
     *     timezone: string,
     *     locale: string,
     *     db_connection?: string,
     *     db_host: string,
     *     db_port: int|string,
     *     db_database: string,
     *     db_username: string,
     *     db_password?: ?string
     * }  $payload
     */
    public function writeEnvironmentAndMigrate(array $payload, ?string $envPath = null): void
    {
        $targetEnv = $envPath ?? $this->resolveEnvPath();
        $appKey = $this->resolveOrGenerateAppKey($targetEnv);
        $dbConnection = $payload['db_connection'] ?? 'mysql';

        $updates = [
            'APP_NAME' => $payload['org_name'],
            'APP_ENV' => 'production',
            'APP_DEBUG' => 'false',
            'APP_KEY' => $appKey,
            'APP_URL' => rtrim($payload['app_url'], '/'),
            'APP_LOCALE' => $payload['locale'],
            'APP_FALLBACK_LOCALE' => 'en',
            'APP_TIMEZONE' => $payload['timezone'],
            'SHARED_HOSTING_QUEUE_CRON' => 'true',
            'DB_CONNECTION' => $dbConnection,
            'DB_HOST' => $payload['db_host'],
            'DB_PORT' => (string) $payload['db_port'],
            'DB_DATABASE' => $payload['db_database'],
            'DB_USERNAME' => $payload['db_username'],
            'DB_PASSWORD' => (string) ($payload['db_password'] ?? ''),
            'QUEUE_CONNECTION' => 'database',
            'CACHE_STORE' => 'database',
            'SESSION_DRIVER' => 'database',
            'FILESYSTEM_DISK' => 'local',
        ];

        $this->writeEnvFile($targetEnv, $updates);

        config([
            'app.name' => $payload['org_name'],
            'app.url' => rtrim($payload['app_url'], '/'),
            'app.locale' => $payload['locale'],
            'app.timezone' => $payload['timezone'],
            'app.key' => $appKey,
        ]);

        if ($dbConnection === 'mysql') {
            config([
                'database.default' => 'mysql',
                'database.connections.mysql.host' => $payload['db_host'],
                'database.connections.mysql.port' => (int) $payload['db_port'],
                'database.connections.mysql.database' => $payload['db_database'],
                'database.connections.mysql.username' => $payload['db_username'],
                'database.connections.mysql.password' => (string) ($payload['db_password'] ?? ''),
            ]);

            DB::purge('mysql');
            DB::reconnect('mysql');
        }

        Artisan::call('migrate', ['--force' => true]);
        Artisan::call('db:seed', ['--force' => true]);

        Setting::query()->updateOrCreate(
            ['key' => 'org.name'],
            ['group' => SettingGroup::Organization->value, 'value' => $payload['org_name']],
        );
        Setting::query()->updateOrCreate(
            ['key' => 'org.short_name'],
            ['group' => SettingGroup::Organization->value, 'value' => Str::limit($payload['org_name'], 24, '')],
        );
        Setting::query()->updateOrCreate(
            ['key' => 'org.timezone'],
            ['group' => SettingGroup::Organization->value, 'value' => $payload['timezone']],
        );
        Setting::query()->updateOrCreate(
            ['key' => 'org.locale'],
            ['group' => SettingGroup::Organization->value, 'value' => $payload['locale']],
        );

        $this->featureToggles->clearCache();
        $this->organizationSettings->clearCache();
    }

    /**
     * Step 4: Create first super_admin user and write installed.lock permanently locking /install*.
     *
     * @param  array{name: string, email: string, phone?: ?string, password: string}  $adminData
     */
    public function createSuperAdminAndLock(array $adminData): User
    {
        $user = DB::transaction(function () use ($adminData): User {
            $user = User::query()->create([
                'name' => $adminData['name'],
                'email' => $adminData['email'],
                'phone' => $adminData['phone'] ?? null,
                'password' => $adminData['password'],
                'is_active' => true,
            ]);

            $user->forceFill(['email_verified_at' => now()])->save();
            $user->syncRoles([UserRole::SuperAdmin->value]);

            return $user;
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $lockPath = self::lockPath();
        File::ensureDirectoryExists(dirname($lockPath));
        File::put($lockPath, json_encode([
            'installed_at' => now()->toIso8601String(),
            'version' => (string) config('app.version', '1.0.0'),
        ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

        $this->featureToggles->clearCache();
        $this->organizationSettings->clearCache();

        return $user;
    }

    private function resolveEnvPath(): string
    {
        $configured = config('app.installer_env_path');

        return is_string($configured) && $configured !== ''
            ? $configured
            : base_path('.env');
    }

    private function resolveOrGenerateAppKey(string $envPath): string
    {
        $existingKey = config('app.key');
        if (is_string($existingKey) && $existingKey !== '') {
            return $existingKey;
        }

        if (File::exists($envPath)) {
            $contents = File::get($envPath);
            if (preg_match('/^APP_KEY=(.+)$/m', $contents, $matches) === 1) {
                $value = trim($matches[1], " \t\n\r\0\x0B\"'");
                if ($value !== '') {
                    return $value;
                }
            }
        }

        return 'base64:'.base64_encode(random_bytes(32));
    }

    /**
     * @param  array<string, string>  $updates
     */
    private function writeEnvFile(string $envPath, array $updates): void
    {
        $examplePath = base_path('.env.example');
        $content = File::exists($envPath)
            ? File::get($envPath)
            : (File::exists($examplePath) ? File::get($examplePath) : '');

        foreach ($updates as $key => $rawValue) {
            $formatted = $this->formatEnvValue($rawValue);
            $pattern = "/^{$key}=.*/m";

            if (preg_match($pattern, $content) === 1) {
                $content = (string) preg_replace($pattern, "{$key}={$formatted}", $content);
            } else {
                $content = rtrim($content)."\n{$key}={$formatted}\n";
            }
        }

        File::ensureDirectoryExists(dirname($envPath));
        File::put($envPath, $content);
    }

    private function formatEnvValue(string $value): string
    {
        if ($value === '') {
            return '';
        }

        if (preg_match('/[\s#"\'\\\\]/', $value) === 1) {
            $escaped = str_replace(['\\', '"'], ['\\\\', '\\"'], $value);

            return "\"{$escaped}\"";
        }

        return $value;
    }
}

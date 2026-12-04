<?php

namespace App\Http\Controllers\Install;

use App\Actions\System\RunInstaller;
use App\Http\Controllers\Controller;
use App\Http\Requests\Install\CreateSuperAdminRequest;
use App\Http\Requests\Install\SetupEnvironmentRequest;
use App\Http\Requests\Install\TestDatabaseConnectionRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class InstallController extends Controller
{
    public function __construct(
        private readonly RunInstaller $installer,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Install/Index', [
            'requirements' => $this->installer->checkRequirements(),
            'defaults' => [
                'app_url' => url('/'),
                'org_name' => config('app.name', 'SILIH'),
                'timezone' => config('app.timezone', 'Asia/Jakarta'),
                'locale' => app()->getLocale(),
                'db_host' => config('database.connections.mysql.host', '127.0.0.1'),
                'db_port' => (int) config('database.connections.mysql.port', 3306),
                'db_database' => config('database.connections.mysql.database', 'silih'),
                'db_username' => config('database.connections.mysql.username', 'root'),
            ],
            'timezones' => [
                'Asia/Jakarta',
                'Asia/Makassar',
                'Asia/Jayapura',
                'UTC',
            ],
        ]);
    }

    public function testDatabase(TestDatabaseConnectionRequest $request): JsonResponse
    {
        try {
            $this->installer->testDatabaseConnection($request->validated());

            return response()->json([
                'ok' => true,
                'message' => __('installer.db_connection_success'),
            ]);
        } catch (Throwable $exception) {
            return response()->json([
                'ok' => false,
                'message' => __('installer.db_connection_failed', ['error' => $exception->getMessage()]),
            ], 422);
        }
    }

    public function setup(SetupEnvironmentRequest $request): JsonResponse
    {
        $validated = $request->validated();

        try {
            if (config('database.default') !== 'sqlite') {
                $this->installer->testDatabaseConnection($validated);
            }

            $this->installer->writeEnvironmentAndMigrate([
                ...$validated,
                'db_connection' => config('database.default') === 'sqlite' ? 'sqlite' : 'mysql',
            ]);

            return response()->json([
                'ok' => true,
                'message' => __('installer.setup_completed'),
            ]);
        } catch (Throwable $exception) {
            return response()->json([
                'ok' => false,
                'message' => __('installer.setup_failed', ['error' => $exception->getMessage()]),
            ], 422);
        }
    }

    public function storeAdmin(CreateSuperAdminRequest $request): RedirectResponse
    {
        $user = $this->installer->createSuperAdminAndLock($request->validated());

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', __('installer.completed_welcome'));
    }
}

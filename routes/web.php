<?php

use App\Http\Controllers\Admin\AssetController;
use App\Http\Controllers\Admin\AssetImportController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\BorrowerController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LoanController;
use App\Http\Controllers\Admin\LocationController;
use App\Http\Controllers\Admin\MaintenanceController;
use App\Http\Controllers\Admin\OperatorScanController;
use App\Http\Controllers\Admin\PolicyController;
use App\Http\Controllers\Admin\QrPrintController;
use App\Http\Controllers\Admin\RenewalRequestController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ReservationController as AdminReservationController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Api\AvailabilityCalendarController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Install\InstallController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\Member\PortalController;
use App\Http\Controllers\PrivateFileController;
use App\Http\Controllers\Public\CatalogController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\SeoController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Locale switch (available pre- and post-install)
Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');

// Zero-SSH Web Installer (permanently returns 404 once storage/app/installed.lock exists)
Route::prefix('install')
    ->name('install.')
    ->middleware('not_installed')
    ->group(function () {
        Route::get('/', [InstallController::class, 'index'])->name('index');
        Route::post('/database-test', [InstallController::class, 'testDatabase'])->name('database-test');
        Route::post('/setup', [InstallController::class, 'setup'])->name('setup');
        Route::post('/admin', [InstallController::class, 'storeAdmin'])->name('admin');
    });

// Public Landing, Catalog & QR Item Landing
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/catalog', [CatalogController::class, 'index'])
    ->middleware('feature:public_catalog')
    ->name('catalog.index');
Route::get('/item/{token}', [CatalogController::class, 'showItem'])->name('catalog.item');
Route::get('/guidelines', [SeoController::class, 'guidelines'])->name('catalog.guidelines');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('seo.robots');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('seo.sitemap');
Route::get('/api/catalog/{asset}/availability', [AvailabilityCalendarController::class, 'show'])
    ->middleware('feature:reservations')
    ->name('api.catalog.availability');

// Authentication
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// Authenticated App Shell & Modules
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/reservations', fn () => Inertia::render('Admin/ModulePlaceholder', [
        'moduleKey' => 'reservations',
    ]))
        ->middleware(['feature:reservations', 'permission:reservations.view|reservations.view_own'])
        ->name('reservations.index');

    Route::get('/maintenance', fn () => Inertia::render('Admin/ModulePlaceholder', [
        'moduleKey' => 'maintenance',
    ]))
        ->middleware(['feature:maintenance', 'permission:maintenance.view'])
        ->name('maintenance.index');

    // Member Self-Service Portal
    Route::prefix('member')->name('member.')->group(function () {
        Route::get('/dashboard', [PortalController::class, 'dashboard'])->name('dashboard');
        Route::post('/loans/{loan}/renew', [PortalController::class, 'storeRenewal'])->name('loans.renew');

        Route::middleware('feature:reservations')->group(function () {
            Route::get('/reservations', [PortalController::class, 'reservations'])
                ->middleware('permission:reservations.view_own|reservations.view')
                ->name('reservations.index');
            Route::get('/reservations/create', [PortalController::class, 'createReservation'])
                ->middleware('permission:reservations.create')
                ->name('reservations.create');
            Route::post('/reservations', [PortalController::class, 'storeReservation'])
                ->middleware('permission:reservations.create')
                ->name('reservations.store');
            Route::post('/reservations/{reservation}/cancel', [PortalController::class, 'cancelReservation'])
                ->name('reservations.cancel');
        });

        Route::middleware('feature:waitlist')->group(function () {
            Route::get('/waitlists', [PortalController::class, 'waitlists'])
                ->middleware('permission:waitlist.join|waitlist.manage')
                ->name('waitlists.index');
            Route::post('/waitlists', [PortalController::class, 'storeWaitlist'])
                ->middleware('permission:waitlist.join')
                ->name('waitlists.store');
            Route::post('/waitlists/{waitlist}/cancel', [PortalController::class, 'cancelWaitlist'])
                ->name('waitlists.cancel');
        });
    });

    // Policy-authorized Private File Routes (never exposed via public/storage)
    Route::get('/loans/{loan}/bast', [PrivateFileController::class, 'downloadBast'])
        ->middleware('feature:bast_pdf')
        ->name('loans.bast');
    Route::get('/loans/{loan}/signatures/{party}', [PrivateFileController::class, 'showSignature'])
        ->name('loans.signature');
    Route::get('/loans/{loan}/photos/{photo}', [PrivateFileController::class, 'showInspectionPhoto'])
        ->name('loans.photo');

    // Operator JSON APIs
    Route::prefix('api/operator')->name('api.operator.')->middleware('role:super_admin|operator|auditor')->group(function () {
        Route::get('/scan/{code}', [OperatorScanController::class, 'scan'])->name('scan');
        Route::get('/borrowers/search', [BorrowerController::class, 'search'])->name('borrowers.search');
    });

    Route::prefix('admin')->name('admin.')->middleware('role:super_admin|operator|auditor')->group(function () {
        // Categories (Catalog)
        Route::get('/categories', [CategoryController::class, 'index'])
            ->middleware('permission:catalog.view')
            ->name('categories.index');
        Route::post('/categories', [CategoryController::class, 'store'])
            ->middleware('permission:catalog.manage')
            ->name('categories.store');
        Route::patch('/categories/{category}', [CategoryController::class, 'update'])
            ->middleware('permission:catalog.manage')
            ->name('categories.update');
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])
            ->middleware('permission:catalog.manage')
            ->name('categories.destroy');

        // Locations & Transfers
        Route::get('/locations', [LocationController::class, 'index'])
            ->middleware('permission:locations.view')
            ->name('locations.index');
        Route::post('/locations', [LocationController::class, 'store'])
            ->middleware('permission:locations.manage')
            ->name('locations.store');
        Route::patch('/locations/{location}', [LocationController::class, 'update'])
            ->middleware('permission:locations.manage')
            ->name('locations.update');
        Route::delete('/locations/{location}', [LocationController::class, 'destroy'])
            ->middleware('permission:locations.manage')
            ->name('locations.destroy');
        Route::post('/locations/move', [LocationController::class, 'move'])
            ->middleware('permission:locations.manage')
            ->name('locations.move');

        // CSV Bulk Import (Super Admin only)
        Route::get('/assets/import', [AssetImportController::class, 'index'])
            ->middleware('permission:imports.manage')
            ->name('assets.import');
        Route::get('/assets/import/template', [AssetImportController::class, 'template'])
            ->middleware('permission:imports.manage')
            ->name('assets.import.template');
        Route::post('/assets/import', [AssetImportController::class, 'store'])
            ->middleware('permission:imports.manage')
            ->name('assets.import.store');

        // Batch QR Print Sheet
        Route::get('/assets/print-qr', [QrPrintController::class, 'index'])
            ->middleware('permission:catalog.view')
            ->name('assets.print-qr');

        // Master Assets & Units
        Route::get('/assets', [AssetController::class, 'index'])
            ->middleware('permission:catalog.view')
            ->name('assets.index');
        Route::get('/assets/create', [AssetController::class, 'create'])
            ->middleware('permission:catalog.manage')
            ->name('assets.create');
        Route::post('/assets', [AssetController::class, 'store'])
            ->middleware('permission:catalog.manage')
            ->name('assets.store');
        Route::get('/assets/{asset}', [AssetController::class, 'show'])
            ->middleware('permission:catalog.view')
            ->name('assets.show');
        Route::get('/assets/{asset}/edit', [AssetController::class, 'edit'])
            ->middleware('permission:catalog.manage')
            ->name('assets.edit');
        Route::patch('/assets/{asset}', [AssetController::class, 'update'])
            ->middleware('permission:catalog.manage')
            ->name('assets.update');
        Route::delete('/assets/{asset}', [AssetController::class, 'destroy'])
            ->middleware('permission:catalog.manage')
            ->name('assets.destroy');

        Route::post('/assets/{asset}/adjust-stock', [AssetController::class, 'adjustStock'])
            ->middleware('permission:catalog.manage')
            ->name('assets.adjust-stock');
        Route::post('/assets/{asset}/units', [AssetController::class, 'storeUnit'])
            ->middleware('permission:catalog.manage')
            ->name('assets.units.store');
        Route::patch('/assets/{asset}/units/{unit}', [AssetController::class, 'updateUnit'])
            ->middleware('permission:catalog.manage')
            ->name('assets.units.update');
        Route::delete('/assets/{asset}/units/{unit}', [AssetController::class, 'destroyUnit'])
            ->middleware('permission:catalog.manage')
            ->name('assets.units.destroy');

        // Borrowers Directory
        Route::get('/borrowers', [BorrowerController::class, 'index'])
            ->name('borrowers.index');
        Route::post('/borrowers', [BorrowerController::class, 'store'])
            ->middleware('permission:loans.process')
            ->name('borrowers.store');
        Route::patch('/borrowers/{borrower}', [BorrowerController::class, 'update'])
            ->middleware('permission:loans.process')
            ->name('borrowers.update');
        Route::delete('/borrowers/{borrower}', [BorrowerController::class, 'destroy'])
            ->middleware('permission:loans.process')
            ->name('borrowers.destroy');

        // Field Lending Transactions
        Route::get('/loans', [LoanController::class, 'index'])
            ->middleware('permission:loans.view')
            ->name('loans.index');
        Route::get('/loans/checkout', [LoanController::class, 'create'])
            ->middleware('permission:loans.process')
            ->name('loans.checkout');
        Route::post('/loans', [LoanController::class, 'store'])
            ->middleware('permission:loans.process')
            ->name('loans.store');
        Route::get('/loans/{loan}', [LoanController::class, 'show'])
            ->middleware('permission:loans.view')
            ->name('loans.show');
        Route::post('/loans/{loan}/checkin', [LoanController::class, 'checkin'])
            ->middleware('permission:loans.process')
            ->name('loans.checkin');
        Route::post('/loans/{loan}/renew', [LoanController::class, 'renew'])
            ->middleware('permission:loans.process')
            ->name('loans.renew');
        Route::patch('/loans/{loan}/deposits/{deposit}', [LoanController::class, 'updateDeposit'])
            ->middleware(['feature:deposits', 'permission:loans.process'])
            ->name('loans.deposits.update');

        // Reservations Approval & Conversion Queue
        Route::middleware('feature:reservations')->group(function () {
            Route::get('/reservations', [AdminReservationController::class, 'index'])
                ->middleware('permission:reservations.view')
                ->name('reservations.index');
            Route::post('/reservations/{reservation}/approve', [AdminReservationController::class, 'approve'])
                ->middleware('permission:reservations.approve')
                ->name('reservations.approve');
            Route::post('/reservations/{reservation}/reject', [AdminReservationController::class, 'reject'])
                ->middleware('permission:reservations.approve')
                ->name('reservations.reject');
            Route::post('/reservations/{reservation}/cancel', [AdminReservationController::class, 'cancel'])
                ->middleware('permission:reservations.approve')
                ->name('reservations.cancel');
            Route::post('/reservations/{reservation}/convert', [AdminReservationController::class, 'convert'])
                ->middleware('permission:reservations.approve')
                ->name('reservations.convert');
        });

        // Renewal Request Review
        Route::post('/renewals/{renewalRequest}/review', [RenewalRequestController::class, 'review'])
            ->middleware('permission:loans.process')
            ->name('renewals.review');

        // Maintenance & Incidents
        Route::middleware('feature:maintenance')->group(function () {
            Route::get('/maintenance', [MaintenanceController::class, 'index'])
                ->middleware('permission:maintenance.view')
                ->name('maintenance.index');
            Route::post('/maintenance', [MaintenanceController::class, 'store'])
                ->middleware('permission:maintenance.manage')
                ->name('maintenance.store');
            Route::post('/maintenance/{maintenance}/start', [MaintenanceController::class, 'start'])
                ->middleware('permission:maintenance.manage')
                ->name('maintenance.start');
            Route::post('/maintenance/{maintenance}/complete', [MaintenanceController::class, 'complete'])
                ->middleware('permission:maintenance.manage')
                ->name('maintenance.complete');
            Route::post('/incidents', [MaintenanceController::class, 'storeIncident'])
                ->middleware('permission:incidents.manage')
                ->name('incidents.store');
            Route::post('/incidents/{incident}/resolve', [MaintenanceController::class, 'resolveIncident'])
                ->middleware('permission:incidents.manage')
                ->name('incidents.resolve');
        });

        // Lending Policies
        Route::middleware('feature:policies')->group(function () {
            Route::get('/policies', [PolicyController::class, 'index'])
                ->middleware('permission:policies.view')
                ->name('policies.index');
            Route::post('/policies', [PolicyController::class, 'store'])
                ->middleware('permission:policies.manage')
                ->name('policies.store');
            Route::patch('/policies/{policy}', [PolicyController::class, 'update'])
                ->middleware('permission:policies.manage')
                ->name('policies.update');
            Route::delete('/policies/{policy}', [PolicyController::class, 'destroy'])
                ->middleware('permission:policies.manage')
                ->name('policies.destroy');
        });

        // Reports & Exports
        Route::get('/reports', [ReportController::class, 'index'])
            ->middleware('permission:reports.view')
            ->name('reports.index');
        Route::get('/reports/{type}/csv', [ReportController::class, 'exportCsv'])
            ->middleware('permission:reports.view')
            ->name('reports.export-csv');
        Route::get('/reports/{type}/pdf', [ReportController::class, 'exportPdf'])
            ->middleware('permission:reports.view')
            ->name('reports.export-pdf');

        // Immutable Audit Log (Auditor & Super Admin)
        Route::get('/audit-logs', [AuditLogController::class, 'index'])
            ->middleware('permission:audit.view')
            ->name('audit-logs.index');

        // User & Role Management (Super Admin only)
        Route::get('/users', [UserController::class, 'index'])
            ->middleware('permission:users.manage')
            ->name('users.index');
        Route::post('/users', [UserController::class, 'store'])
            ->middleware('permission:users.manage')
            ->name('users.store');
        Route::patch('/users/{user}', [UserController::class, 'update'])
            ->middleware('permission:users.manage')
            ->name('users.update');

        // 1-Click Backup Archive (Super Admin only)
        Route::get('/backups/download', [BackupController::class, 'download'])
            ->middleware('permission:backups.manage')
            ->name('backups.download');

        // System Settings
        Route::get('/settings', [SettingsController::class, 'index'])
            ->middleware('permission:settings.view')
            ->name('settings.index');
        Route::patch('/settings/features', [SettingsController::class, 'updateFeatures'])
            ->middleware('permission:settings.manage')
            ->name('settings.features.update');
        Route::post('/settings/organization', [SettingsController::class, 'updateOrganization'])
            ->middleware('permission:settings.manage')
            ->name('settings.organization.update');
        Route::patch('/settings/notifications', [SettingsController::class, 'updateNotifications'])
            ->middleware('permission:settings.manage')
            ->name('settings.notifications.update');
        Route::patch('/settings/numbering', [SettingsController::class, 'updateNumbering'])
            ->middleware('permission:settings.manage')
            ->name('settings.numbering.update');
    });
});

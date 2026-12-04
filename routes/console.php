<?php

use App\Console\Commands\CheckAutoSuspend;
use App\Console\Commands\ExpireUnclaimedReservations;
use App\Console\Commands\SendDueReminders;
use App\Services\OrganizationSettingsService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

$orgTimezone = app(OrganizationSettingsService::class)->all()['timezone'] ?? config('app.timezone', 'Asia/Jakarta');

Schedule::command(SendDueReminders::class)->dailyAt('07:00')->timezone($orgTimezone);
Schedule::command(ExpireUnclaimedReservations::class)->dailyAt('07:00')->timezone($orgTimezone);
Schedule::command(CheckAutoSuspend::class)->dailyAt('07:00')->timezone($orgTimezone);

if (config('queue.default') === 'database' && config('app.shared_hosting_queue_cron', true)) {
    Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')
        ->everyMinute()
        ->withoutOverlapping();
}

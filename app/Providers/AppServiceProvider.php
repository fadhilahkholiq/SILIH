<?php

namespace App\Providers;

use App\Actions\System\RunInstaller;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if (! RunInstaller::isInstalled() && ! $this->app->runningInConsole()) {
            if (config('session.driver') === 'database') {
                config(['session.driver' => 'file']);
            }

            if (config('cache.default') === 'database') {
                config(['cache.default' => 'array']);
            }
        }
    }
}

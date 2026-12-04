<?php

namespace App\Http\Middleware;

use App\Services\OrganizationSettingsService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function __construct(
        private readonly OrganizationSettingsService $organizationSettings,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $sessionLocale = $request->hasSession() ? $request->session()->get('locale') : null;

        if (is_string($sessionLocale) && in_array($sessionLocale, ['id', 'en'], true)) {
            app()->setLocale($sessionLocale);

            return $next($request);
        }

        $orgLocale = $this->organizationSettings->all()['locale'] ?? config('app.locale', 'id');

        if (in_array($orgLocale, ['id', 'en'], true)) {
            app()->setLocale($orgLocale);
        }

        return $next($request);
    }
}

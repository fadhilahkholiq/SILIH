<?php

namespace App\Http\Middleware;

use App\Actions\System\RunInstaller;
use App\Services\FeatureToggleService;
use App\Services\OrganizationSettingsService;
use App\Services\SeoService;
use App\Services\TranslationService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function __construct(
        private readonly FeatureToggleService $features,
        private readonly OrganizationSettingsService $organizationSettings,
        private readonly TranslationService $translations,
        private readonly SeoService $seo,
    ) {}

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = null;

        if (RunInstaller::isInstalled()) {
            $authUser = $request->user();

            if ($authUser !== null) {
                $user = [
                    'id' => $authUser->id,
                    'name' => $authUser->name,
                    'email' => $authUser->email,
                    'phone' => $authUser->phone,
                    'is_active' => $authUser->is_active,
                    'roles' => $authUser->getRoleNames()->values()->all(),
                    'permissions' => $authUser->getAllPermissions()->pluck('name')->values()->all(),
                ];
            }
        }

        $locale = app()->getLocale();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user,
            ],
            'features' => $this->features->all(),
            'org' => $this->organizationSettings->all(),
            'locale' => $locale,
            'available_locales' => ['id', 'en'],
            'translations' => $this->translations->forLocale($locale),
            'seo' => fn () => $request->attributes->get(SeoService::REQUEST_ATTRIBUTE) ?? $this->seo->build($request),
            'installed' => RunInstaller::isInstalled(),
            'flash' => [
                'success' => fn () => $request->hasSession() ? $request->session()->get('success') : null,
                'error' => fn () => $request->hasSession() ? $request->session()->get('error') : null,
                'warning' => fn () => $request->hasSession() ? $request->session()->get('warning') : null,
            ],
        ];
    }
}

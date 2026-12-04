<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\OrganizationSettingsService;
use App\Services\SeoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    public function __construct(
        private readonly OrganizationSettingsService $organizationSettings,
        private readonly SeoService $seo,
    ) {}

    public function create(Request $request): Response
    {
        $org = $this->organizationSettings->all();
        $shortName = $org['short_name'] !== '' ? $org['short_name'] : (string) config('app.name', 'SILIH');

        $this->seo->apply($request, [
            'title' => __('auth.title').' — '.$shortName,
            'description' => __('auth.subtitle'),
            'canonical' => route('login'),
            'robots' => 'noindex, nofollow',
        ]);

        return Inertia::render('Auth/Login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->only('email', 'password');
        $remember = $request->boolean('remember');

        if (! Auth::attempt([...$credentials, 'is_active' => true], $remember)) {
            return back()
                ->withErrors(['email' => __('auth.failed')])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}

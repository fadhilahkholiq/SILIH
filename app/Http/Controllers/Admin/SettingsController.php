<?php

namespace App\Http\Controllers\Admin;

use App\Actions\System\UpdateFeatureToggles;
use App\Actions\System\UpdateSettings;
use App\Enums\SettingGroup;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateFeatureTogglesRequest;
use App\Models\Setting;
use App\Services\FeatureToggleService;
use App\Services\OrganizationSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function __construct(
        private readonly FeatureToggleService $featureToggles,
        private readonly OrganizationSettingsService $organizationSettings,
    ) {}

    public function index(Request $request): Response
    {
        $notifications = Setting::query()
            ->where('group', SettingGroup::Notifications->value)
            ->pluck('value', 'key')
            ->mapWithKeys(fn ($val, $key) => [str_replace('notifications.', '', (string) $key) => $val])
            ->all();

        $numbering = Setting::query()
            ->where('group', SettingGroup::Numbering->value)
            ->pluck('value', 'key')
            ->mapWithKeys(fn ($val, $key) => [str_replace('numbering.', '', (string) $key) => $val])
            ->all();

        return Inertia::render('Admin/Settings', [
            'canManage' => $request->user()?->can('settings.manage') ?? false,
            'canBackup' => $request->user()?->can('backups.manage') ?? false,
            'featureToggles' => $this->featureToggles->all(),
            'organization' => $this->organizationSettings->all(),
            'notifications' => $notifications,
            'numbering' => $numbering,
        ]);
    }

    public function updateFeatures(
        UpdateFeatureTogglesRequest $request,
        UpdateFeatureToggles $action,
    ): RedirectResponse {
        $action->execute($request->validated('features'), $request->user());

        return back()->with('success', __('settings.features_updated'));
    }

    public function updateOrganization(Request $request, UpdateSettings $action): RedirectResponse
    {
        abort_unless($request->user()?->can('settings.manage'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'short_name' => ['required', 'string', 'max:40'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:191'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'timezone' => ['required', 'string', 'timezone:all'],
            'locale' => ['required', Rule::in(['id', 'en'])],
            'currency' => ['required', 'string', 'max:10'],
            'default_requires_approval' => ['boolean'],
            'logo' => ['nullable', 'image', 'mimes:webp,jpeg,jpg,png', 'max:2048'],
            'remove_logo' => ['boolean'],
        ]);

        $action->execute(
            SettingGroup::Organization,
            $validated,
            $request->user(),
            $request->file('logo'),
            $request->boolean('remove_logo'),
        );

        return back()->with('success', __('settings.org_updated'));
    }

    public function updateNotifications(Request $request, UpdateSettings $action): RedirectResponse
    {
        abort_unless($request->user()?->can('settings.manage'), 403);

        $validated = $request->validate([
            'email_enabled' => ['boolean'],
            'h_minus_1_enabled' => ['boolean'],
            'due_today_enabled' => ['boolean'],
            'overdue_enabled' => ['boolean'],
            'webhook_url' => ['nullable', 'url', 'max:255'],
            'webhook_secret' => ['nullable', 'string', 'max:120'],
            'whatsapp_template' => ['required', 'string', 'max:500'],
        ]);

        $action->execute(SettingGroup::Notifications, $validated, $request->user());

        return back()->with('success', __('settings.notifications_updated'));
    }

    public function updateNumbering(Request $request, UpdateSettings $action): RedirectResponse
    {
        abort_unless($request->user()?->can('settings.manage'), 403);

        $validated = $request->validate([
            'loan_prefix' => ['required', 'string', 'max:15', 'alpha_num'],
            'reservation_prefix' => ['required', 'string', 'max:15', 'alpha_num'],
            'unit_prefix' => ['required', 'string', 'max:15', 'alpha_num'],
            'member_prefix' => ['required', 'string', 'max:15', 'alpha_num'],
            'reset_monthly' => ['boolean'],
        ]);

        $action->execute(SettingGroup::Numbering, $validated, $request->user());

        return back()->with('success', __('settings.numbering_updated'));
    }
}

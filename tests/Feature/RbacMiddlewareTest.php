<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Services\FeatureToggleService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RbacMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->useTempLockPath(true);
        $this->seed(DatabaseSeeder::class);
    }

    public function test_guests_are_redirected_from_protected_routes(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/admin/settings')->assertRedirect(route('login'));
        $this->patch('/admin/settings/features', [])->assertRedirect(route('login'));
    }

    public function test_member_and_operator_cannot_access_or_mutate_settings(): void
    {
        $member = $this->createUserWithRole(UserRole::Member);
        $operator = $this->createUserWithRole(UserRole::Operator);

        $payload = ['features' => FeatureToggleService::DEFAULTS];

        $this->actingAs($member)->get('/admin/settings')->assertForbidden();
        $this->actingAs($member)->patch('/admin/settings/features', $payload)->assertForbidden();
        $this->actingAs($member)->get('/maintenance')->assertForbidden();

        $this->actingAs($operator)->get('/admin/settings')->assertForbidden();
        $this->actingAs($operator)->patch('/admin/settings/features', $payload)->assertForbidden();
        $this->actingAs($operator)->get('/maintenance')->assertOk();
    }

    public function test_auditor_can_view_settings_read_only_but_cannot_mutate_settings(): void
    {
        $auditor = $this->createUserWithRole(UserRole::Auditor);

        $this->actingAs($auditor)
            ->get('/admin/settings')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Settings')
                ->where('canManage', false)
            );

        $toggles = FeatureToggleService::DEFAULTS;
        $toggles['deposits'] = true;

        $this->actingAs($auditor)
            ->patch('/admin/settings/features', ['features' => $toggles])
            ->assertForbidden();

        $this->assertFalse(app(FeatureToggleService::class)->isEnabled('deposits'));
    }

    public function test_super_admin_can_view_and_mutate_feature_toggles(): void
    {
        $superAdmin = $this->createUserWithRole(UserRole::SuperAdmin);

        $this->actingAs($superAdmin)
            ->get('/admin/settings')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Settings')
                ->where('canManage', true)
            );

        $toggles = FeatureToggleService::DEFAULTS;
        $toggles['deposits'] = true;
        $toggles['webhooks'] = true;
        $toggles['reservations'] = false;

        $this->actingAs($superAdmin)
            ->patch('/admin/settings/features', ['features' => $toggles])
            ->assertRedirect();

        $service = app(FeatureToggleService::class);
        $this->assertTrue($service->isEnabled('deposits'));
        $this->assertTrue($service->isEnabled('webhooks'));
        $this->assertFalse($service->isEnabled('reservations'));
    }

    public function test_inactive_user_cannot_authenticate(): void
    {
        $inactive = $this->createUserWithRole(UserRole::Operator, isActive: false);

        $this->post('/login', [
            'email' => $inactive->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}

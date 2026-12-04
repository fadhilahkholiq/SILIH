<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Services\FeatureToggleService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FeatureToggleMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->useTempLockPath(true);
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_catalog_route_returns_404_when_disabled(): void
    {
        $this->get('/catalog')->assertOk();

        app(FeatureToggleService::class)->set('public_catalog', false);

        $this->get('/catalog')->assertNotFound();
    }

    public function test_reservations_route_returns_404_when_disabled_even_for_super_admin(): void
    {
        $superAdmin = $this->createUserWithRole(UserRole::SuperAdmin);
        $member = $this->createUserWithRole(UserRole::Member);

        $this->actingAs($member)->get('/reservations')->assertOk();
        $this->actingAs($superAdmin)->get('/reservations')->assertOk();

        app(FeatureToggleService::class)->set('reservations', false, $superAdmin->id);

        $this->actingAs($member)->get('/reservations')->assertNotFound();
        $this->actingAs($superAdmin)->get('/reservations')->assertNotFound();
    }

    public function test_maintenance_route_returns_404_when_disabled_and_shares_updated_props(): void
    {
        $operator = $this->createUserWithRole(UserRole::Operator);

        $this->actingAs($operator)->get('/maintenance')->assertOk();

        app(FeatureToggleService::class)->set('maintenance', false);

        $this->actingAs($operator)->get('/maintenance')->assertNotFound();

        $this->actingAs($operator)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard')
                ->where('features.maintenance', false)
            );
    }
}

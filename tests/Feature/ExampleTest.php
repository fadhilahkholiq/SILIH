<?php

namespace Tests\Feature;

use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_home_renders_with_default_indonesian_locale(): void
    {
        $this->useTempLockPath(true);
        $this->seed(SettingSeeder::class);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Public/Home')
            ->where('locale', 'id')
            ->where('installed', true)
            ->has('features')
            ->has('org')
            ->has('translations')
        );
    }
}

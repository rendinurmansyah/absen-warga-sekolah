<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_redirects_guest_to_qr_login(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('login'));
    }

    public function test_dedicated_install_route_renders_and_app_pages_do_not_show_install_banner(): void
    {
        $this->get(route('install'))
            ->assertOk()
            ->assertSee('Mobile App Shortcut (PWA)')
            ->assertSee('/manifest.webmanifest', false);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertDontSee('pwaInstallBanner')
            ->assertSee(config('version.current'))
            ->assertSee('Log Versi');
    }
}

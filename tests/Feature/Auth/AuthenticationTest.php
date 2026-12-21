<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_login_screen_renders_interaction_only_turnstile_security_bar_when_configured(): void
    {
        config(['services.turnstile.site_key' => '0x4AAAAAAATestSiteKey123']);

        $response = $this->get('/login');

        $response->assertOk()
            ->assertSee('render=explicit&onload=onSibimaTurnstileLoad', false)
            ->assertSee("appearance: 'interaction-only'", false)
            ->assertSee('Keamanan Terverifikasi')
            ->assertSee('Dilindungi Cloudflare Turnstile');
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create(['identifier' => '1234567890']);

        $response = $this->post('/login', [
            'username' => '1234567890',
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('portal.index', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create(['identifier' => '1234567890']);

        $this->post('/login', [
            'username' => '1234567890',
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }

    public function test_login_ignores_generic_dashboard_intended_url_and_redirects_to_portal(): void
    {
        $user = User::factory()->create(['identifier' => '1234567891']);

        $response = $this->withSession(['url.intended' => 'http://sibima.test/dashboard'])
            ->post('/login', [
                'username' => '1234567891',
                'password' => 'password',
            ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('portal.index', absolute: false));
    }

    public function test_login_ignores_deep_link_intended_url_and_always_redirects_to_portal(): void
    {
        $user = User::factory()->create(['identifier' => '1234567892']);

        $response = $this->withSession(['url.intended' => 'http://sibima.test/mbkm/bimbingan'])
            ->post('/login', [
                'username' => '1234567892',
                'password' => 'password',
            ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('portal.index', absolute: false));
    }

    public function test_authenticated_user_visiting_login_redirects_to_portal(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/login');

        $response->assertRedirect(route('portal.index'));
    }
}

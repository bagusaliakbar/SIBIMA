<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_registration_screen_renders_interaction_only_turnstile_security_bar_when_configured(): void
    {
        config(['services.turnstile.site_key' => '0x4AAAAAAATestSiteKey123']);

        $response = $this->get('/register');

        $response->assertOk()
            ->assertSee('render=explicit&onload=onSibimaTurnstileLoad', false)
            ->assertSee("appearance: 'interaction-only'", false)
            ->assertSee('Keamanan Terverifikasi')
            ->assertSee('Dilindungi Cloudflare Turnstile');
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'role' => 'mahasiswa',
            'identifier' => '211010999',
            'email' => 'test@example.com',
            'entry_year' => 2022,
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertGuest();
        $response->assertRedirect(route('login'));
        $response->assertSessionHas('status', 'Registrasi berhasil! Akun Anda sedang menunggu validasi dari Admin.');
    }
}

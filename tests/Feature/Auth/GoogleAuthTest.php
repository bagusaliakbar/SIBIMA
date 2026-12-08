<?php

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'services.google.client_id' => 'test-google-client-id',
        'services.google.client_secret' => 'test-google-client-secret',
        'services.google.redirect' => 'http://localhost/auth/google/callback',
    ]);
});

test('google redirect sends guest to accounts.google.com and stores state in session', function () {
    $response = $this->get(route('auth.google.redirect'));

    $response->assertRedirect();
    $target = $response->headers->get('Location');
    expect($target)->toStartWith('https://accounts.google.com/o/oauth2/v2/auth?');
    expect($target)->toContain('client_id=test-google-client-id');
    expect(session('google_oauth_state'))->not->toBeEmpty();
    expect(session('google_oauth_intent'))->toBe('login');
});

test('existing active user matching by gmail email auto-links google_id and logs in', function () {
    $user = User::factory()->create([
        'email' => 'mahasiswa@gmail.com',
        'role' => 'mahasiswa',
        'is_active' => true,
        'google_id' => null,
    ]);

    Http::fake([
        'https://oauth2.googleapis.com/token' => Http::response([
            'access_token' => 'fake-access-token',
        ], 200),
        'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
            'sub' => 'google-sub-12345',
            'email' => 'Mahasiswa@gmail.com',
            'email_verified' => true,
            'name' => 'Mahasiswa Demo',
        ], 200),
    ]);

    $response = $this->withSession([
        'google_oauth_state' => 'valid-state-token',
        'google_oauth_intent' => 'login',
        'google_oauth_expires_at' => now()->addMinutes(5)->timestamp,
    ])->get(route('auth.google.callback', [
        'state' => 'valid-state-token',
        'code' => 'auth-code-123',
    ]));

    $response->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticatedAs($user);

    $user->refresh();
    expect($user->google_id)->toBe('google-sub-12345');
    expect($user->google_email)->toBe('mahasiswa@gmail.com');
});

test('inactive user cannot log in via google', function () {
    User::factory()->create([
        'email' => 'pending@gmail.com',
        'role' => 'mahasiswa',
        'is_active' => false,
    ]);

    Http::fake([
        'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'tok'], 200),
        'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
            'sub' => 'google-sub-999',
            'email' => 'pending@gmail.com',
            'email_verified' => true,
            'name' => 'Pending User',
        ], 200),
    ]);

    $response = $this->withSession([
        'google_oauth_state' => 'state-1',
        'google_oauth_intent' => 'login',
        'google_oauth_expires_at' => now()->addMinutes(5)->timestamp,
    ])->get(route('auth.google.callback', [
        'state' => 'state-1',
        'code' => 'code-1',
    ]));

    $response->assertRedirect(route('login'));
    $response->assertSessionHasErrors('username');
    $this->assertGuest();
});

test('google login rejects unverified email or invalid state', function () {
    // Invalid state
    $badState = $this->withSession([
        'google_oauth_state' => 'expected-state',
        'google_oauth_intent' => 'login',
        'google_oauth_expires_at' => now()->addMinutes(5)->timestamp,
    ])->get(route('auth.google.callback', [
        'state' => 'wrong-state',
        'code' => 'code-1',
    ]));
    $badState->assertRedirect(route('login'));
    $badState->assertSessionHasErrors('google');

    // Unverified Google email
    User::factory()->create([
        'email' => 'unverified@gmail.com',
        'is_active' => true,
    ]);

    Http::fake([
        'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'tok'], 200),
        'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
            'sub' => 'google-sub-unverified',
            'email' => 'unverified@gmail.com',
            'email_verified' => false,
            'name' => 'Unverified',
        ], 200),
    ]);

    $unverified = $this->withSession([
        'google_oauth_state' => 'state-2',
        'google_oauth_intent' => 'login',
        'google_oauth_expires_at' => now()->addMinutes(5)->timestamp,
    ])->get(route('auth.google.callback', [
        'state' => 'state-2',
        'code' => 'code-2',
    ]));

    $unverified->assertRedirect(route('login'));
    $unverified->assertSessionHasErrors('google');
    $this->assertGuest();
});

test('unregistered google email redirects to register with prefill and links after registration', function () {
    Http::fake([
        'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'tok'], 200),
        'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
            'sub' => 'google-new-sub-777',
            'email' => 'calon.mhs@gmail.com',
            'email_verified' => true,
            'name' => 'Calon Mahasiswa',
        ], 200),
    ]);

    $callback = $this->withSession([
        'google_oauth_state' => 'state-reg',
        'google_oauth_intent' => 'login',
        'google_oauth_expires_at' => now()->addMinutes(5)->timestamp,
    ])->get(route('auth.google.callback', [
        'state' => 'state-reg',
        'code' => 'code-reg',
    ]));

    $callback->assertRedirect(route('register'));
    expect(session('google_pending_registration.email'))->toBe('calon.mhs@gmail.com');
    expect(session('google_pending_registration.google_id'))->toBe('google-new-sub-777');

    $register = $this->post(route('register'), [
        'role' => 'mahasiswa',
        'name' => 'Calon Mahasiswa',
        'identifier' => '2110999888',
        'email' => 'calon.mhs@gmail.com',
        'entry_year' => 2022,
        'phone_number' => '08123456789',
        'password' => 'PasswordKuat123!',
        'password_confirmation' => 'PasswordKuat123!',
    ]);

    $register->assertRedirect(route('login'));

    $created = User::where('identifier', '2110999888')->first();
    expect($created)->not->toBeNull();
    expect($created->is_active)->toBeFalsy();
    expect($created->google_id)->toBe('google-new-sub-777');
    expect($created->google_email)->toBe('calon.mhs@gmail.com');
});

test('authenticated user can link and unlink google account from profile', function () {
    $user = User::factory()->create([
        'email' => 'dosen@unsub.ac.id',
        'role' => 'dosen',
        'is_active' => true,
    ]);

    Http::fake([
        'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'tok'], 200),
        'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
            'sub' => 'dosen-sub-555',
            'email' => 'dosen@unsub.ac.id',
            'email_verified' => true,
            'name' => 'Dosen Penguji',
        ], 200),
    ]);

    $link = $this->actingAs($user)->withSession([
        'google_oauth_state' => 'state-link',
        'google_oauth_intent' => 'link',
        'google_oauth_expires_at' => now()->addMinutes(5)->timestamp,
    ])->get(route('auth.google.callback', [
        'state' => 'state-link',
        'code' => 'code-link',
    ]));

    $link->assertRedirect(route('profile.edit'));
    $user->refresh();
    expect($user->google_id)->toBe('dosen-sub-555');

    $unlink = $this->actingAs($user)->delete(route('auth.google.unlink'));
    $unlink->assertRedirect(route('profile.edit'));
    $user->refresh();
    expect($user->google_id)->toBeNull();
    expect($user->google_email)->toBeNull();
});

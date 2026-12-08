<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'services.github.client_id' => 'test-github-client-id',
        'services.github.client_secret' => 'test-github-client-secret',
        'services.github.redirect' => 'http://localhost/auth/github/callback',
    ]);
});

test('github redirect sends guest to github.com and stores state in session', function () {
    $response = $this->get(route('auth.github.redirect'));

    $response->assertRedirect();
    $target = $response->headers->get('Location');
    expect($target)->toStartWith('https://github.com/login/oauth/authorize?');
    expect($target)->toContain('client_id=test-github-client-id');
    expect($target)->toContain('scope=read%3Auser+user%3Aemail');
    expect(session('github_oauth_state'))->not->toBeEmpty();
    expect(session('github_oauth_intent'))->toBe('login');
});

test('existing active user matching by private verified github email auto-links github_id and logs in', function () {
    $user = User::factory()->create([
        'email' => 'mahasiswa@gmail.com',
        'role' => 'mahasiswa',
        'is_active' => true,
        'github_id' => null,
    ]);

    Http::fake([
        'https://github.com/login/oauth/access_token' => Http::response([
            'access_token' => 'fake-github-access-token',
            'token_type' => 'bearer',
            'scope' => 'read:user,user:email',
        ], 200),
        'https://api.github.com/user' => Http::response([
            'id' => 98765432,
            'login' => 'mhs-dev',
            'name' => 'Mahasiswa Developer',
            'email' => null,
        ], 200),
        'https://api.github.com/user/emails' => Http::response([
            [
                'email' => '98765432+mhs-dev@users.noreply.github.com',
                'primary' => false,
                'verified' => true,
            ],
            [
                'email' => 'Mahasiswa@gmail.com',
                'primary' => true,
                'verified' => true,
            ],
        ], 200),
    ]);

    $response = $this->withSession([
        'github_oauth_state' => 'valid-github-state',
        'github_oauth_intent' => 'login',
        'github_oauth_expires_at' => now()->addMinutes(5)->timestamp,
    ])->get(route('auth.github.callback', [
        'state' => 'valid-github-state',
        'code' => 'gh-code-123',
    ]));

    $response->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticatedAs($user);

    $user->refresh();
    expect($user->github_id)->toBe('98765432');
    expect($user->github_email)->toBe('mahasiswa@gmail.com');
    expect($user->github_username)->toBe('mhs-dev');
});

test('inactive user cannot log in via github', function () {
    User::factory()->create([
        'email' => 'pending-gh@gmail.com',
        'role' => 'mahasiswa',
        'is_active' => false,
    ]);

    Http::fake([
        'https://github.com/login/oauth/access_token' => Http::response(['access_token' => 'tok'], 200),
        'https://api.github.com/user' => Http::response([
            'id' => 555111,
            'login' => 'pending-user',
            'name' => 'Pending User',
            'email' => null,
        ], 200),
        'https://api.github.com/user/emails' => Http::response([
            [
                'email' => 'pending-gh@gmail.com',
                'primary' => true,
                'verified' => true,
            ],
        ], 200),
    ]);

    $response = $this->withSession([
        'github_oauth_state' => 'gh-state-1',
        'github_oauth_intent' => 'login',
        'github_oauth_expires_at' => now()->addMinutes(5)->timestamp,
    ])->get(route('auth.github.callback', [
        'state' => 'gh-state-1',
        'code' => 'gh-code-1',
    ]));

    $response->assertRedirect(route('login'));
    $response->assertSessionHasErrors('username');
    $this->assertGuest();
});

test('github login rejects unverified email or invalid state', function () {
    $badState = $this->withSession([
        'github_oauth_state' => 'expected-gh-state',
        'github_oauth_intent' => 'login',
        'github_oauth_expires_at' => now()->addMinutes(5)->timestamp,
    ])->get(route('auth.github.callback', [
        'state' => 'wrong-gh-state',
        'code' => 'gh-code-1',
    ]));
    $badState->assertRedirect(route('login'));
    $badState->assertSessionHasErrors('github');

    User::factory()->create([
        'email' => 'unverified-gh@gmail.com',
        'is_active' => true,
    ]);

    Http::fake([
        'https://github.com/login/oauth/access_token' => Http::response(['access_token' => 'tok'], 200),
        'https://api.github.com/user' => Http::response([
            'id' => 777222,
            'login' => 'unverified-dev',
            'name' => 'Unverified Dev',
            'email' => 'unverified-gh@gmail.com',
        ], 200),
        'https://api.github.com/user/emails' => Http::response([
            [
                'email' => 'unverified-gh@gmail.com',
                'primary' => true,
                'verified' => false,
            ],
        ], 200),
    ]);

    $unverified = $this->withSession([
        'github_oauth_state' => 'gh-state-2',
        'github_oauth_intent' => 'login',
        'github_oauth_expires_at' => now()->addMinutes(5)->timestamp,
    ])->get(route('auth.github.callback', [
        'state' => 'gh-state-2',
        'code' => 'gh-code-2',
    ]));

    $unverified->assertRedirect(route('login'));
    $unverified->assertSessionHasErrors('github');
    $this->assertGuest();
});

test('unregistered github email redirects to register with prefill and links after registration', function () {
    Http::fake([
        'https://github.com/login/oauth/access_token' => Http::response(['access_token' => 'tok'], 200),
        'https://api.github.com/user' => Http::response([
            'id' => 444888,
            'login' => 'calon-dev',
            'name' => 'Calon Developer',
            'email' => null,
        ], 200),
        'https://api.github.com/user/emails' => Http::response([
            [
                'email' => 'calon.dev@gmail.com',
                'primary' => true,
                'verified' => true,
            ],
        ], 200),
    ]);

    $callback = $this->withSession([
        'github_oauth_state' => 'gh-state-reg',
        'github_oauth_intent' => 'login',
        'github_oauth_expires_at' => now()->addMinutes(5)->timestamp,
    ])->get(route('auth.github.callback', [
        'state' => 'gh-state-reg',
        'code' => 'gh-code-reg',
    ]));

    $callback->assertRedirect(route('register'));
    expect(session('github_pending_registration.email'))->toBe('calon.dev@gmail.com');
    expect(session('github_pending_registration.github_id'))->toBe('444888');
    expect(session('github_pending_registration.username'))->toBe('calon-dev');

    $register = $this->post(route('register'), [
        'role' => 'mahasiswa',
        'name' => 'Calon Developer',
        'identifier' => '2110777666',
        'email' => 'calon.dev@gmail.com',
        'entry_year' => 2023,
        'phone_number' => '08123456789',
        'password' => 'PasswordKuat123!',
        'password_confirmation' => 'PasswordKuat123!',
    ]);

    $register->assertRedirect(route('login'));

    $created = User::where('identifier', '2110777666')->first();
    expect($created)->not->toBeNull();
    expect($created->is_active)->toBeFalsy();
    expect($created->github_id)->toBe('444888');
    expect($created->github_email)->toBe('calon.dev@gmail.com');
    expect($created->github_username)->toBe('calon-dev');
});

test('authenticated user can link and unlink github account from profile', function () {
    $user = User::factory()->create([
        'email' => 'dosen@unsub.ac.id',
        'role' => 'dosen',
        'is_active' => true,
    ]);

    Http::fake([
        'https://github.com/login/oauth/access_token' => Http::response(['access_token' => 'tok'], 200),
        'https://api.github.com/user' => Http::response([
            'id' => 333999,
            'login' => 'dosen-unsub',
            'name' => 'Dosen Penguji',
            'email' => 'dosen@unsub.ac.id',
        ], 200),
        'https://api.github.com/user/emails' => Http::response([
            [
                'email' => 'dosen@unsub.ac.id',
                'primary' => true,
                'verified' => true,
            ],
        ], 200),
    ]);

    $link = $this->actingAs($user)->withSession([
        'github_oauth_state' => 'gh-state-link',
        'github_oauth_intent' => 'link',
        'github_oauth_expires_at' => now()->addMinutes(5)->timestamp,
    ])->get(route('auth.github.callback', [
        'state' => 'gh-state-link',
        'code' => 'gh-code-link',
    ]));

    $link->assertRedirect(route('profile.edit'));
    $user->refresh();
    expect($user->github_id)->toBe('333999');
    expect($user->github_email)->toBe('dosen@unsub.ac.id');
    expect($user->github_username)->toBe('dosen-unsub');

    $unlink = $this->actingAs($user)->delete(route('auth.github.unlink'));
    $unlink->assertRedirect(route('profile.edit'));
    $user->refresh();
    expect($user->github_id)->toBeNull();
    expect($user->github_email)->toBeNull();
    expect($user->github_username)->toBeNull();
});

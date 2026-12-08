<?php

use App\Http\Controllers\Auth\WhatsAppOtpController;
use App\Models\Setting;
use App\Models\User;
use App\Models\WhatsappOtp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'services.whatsapp.token' => 'test-fonnte-token',
        'services.whatsapp.base_url' => 'https://api.fonnte.com/send',
    ]);
    Setting::setWhatsAppEnabled(true);
    Setting::resetWhatsAppCircuit();
});

test('whatsapp otp login page renders', function () {
    $response = $this->get(route('auth.whatsapp.login'));

    $response->assertStatus(200);
});

test('sending login otp calls fonnte immediately, hashes otp, and logs in on verification', function () {
    $user = User::factory()->create([
        'identifier' => '2110555001',
        'username' => 'mhs.otp',
        'email' => 'mhs.otp@unsub.ac.id',
        'phone_number' => '081234567890',
        'role' => 'mahasiswa',
        'is_active' => true,
    ]);

    $capturedCode = null;
    $capturedDelay = null;
    $capturedTarget = null;

    Http::fake([
        'https://api.fonnte.com/send' => function ($request) use (&$capturedCode, &$capturedDelay, &$capturedTarget) {
            $capturedDelay = $request['delay'] ?? null;
            $capturedTarget = $request['target'] ?? null;
            if (preg_match('/\*(\d{6})\*/', (string) ($request['message'] ?? ''), $matches)) {
                $capturedCode = $matches[1];
            }

            return Http::response(['status' => true], 200);
        },
    ]);

    $send = $this->post(route('auth.whatsapp.send'), [
        'purpose' => 'login',
        'identity' => '2110555001',
    ]);

    $send->assertRedirect(route('auth.whatsapp.login'));
    expect($capturedDelay)->toBe('0');
    expect($capturedTarget)->toBe('6281234567890');
    expect($capturedCode)->toMatch('/^\d{6}$/');

    $otpRecord = WhatsappOtp::where('user_id', $user->id)->where('purpose', 'login')->first();
    expect($otpRecord)->not->toBeNull();
    expect($otpRecord->code_hash)->not->toBe($capturedCode);
    expect(Hash::check($capturedCode, $otpRecord->code_hash))->toBeTrue();
    expect(session(WhatsAppOtpController::SESSION_KEY . '.user_id'))->toBe($user->id);

    $verify = $this->post(route('auth.whatsapp.verify-login'), [
        'code' => $capturedCode,
    ]);

    $verify->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticatedAs($user);

    $otpRecord->refresh();
    expect($otpRecord->consumed_at)->not->toBeNull();
});

test('wrong otp increments attempts and invalidates otp after 5 failed attempts', function () {
    $user = User::factory()->create([
        'identifier' => '2110555002',
        'phone_number' => '081298765432',
        'is_active' => true,
    ]);

    $otp = WhatsappOtp::create([
        'user_id' => $user->id,
        'purpose' => 'login',
        'code_hash' => Hash::make('123456'),
        'attempts' => 0,
        'expires_at' => now()->addMinutes(5),
    ]);

    session([
        WhatsAppOtpController::SESSION_KEY => [
            'otp_id' => $otp->id,
            'user_id' => $user->id,
            'purpose' => 'login',
            'masked_phone' => '0812•••••432',
            'identity' => '2110555002',
            'expires_at' => now()->addMinutes(5)->timestamp,
            'resend_available_at' => now()->addSeconds(60)->timestamp,
        ],
    ]);

    for ($i = 1; $i <= 5; $i++) {
        $resp = $this->post(route('auth.whatsapp.verify-login'), [
            'code' => '000000',
        ]);
        $resp->assertRedirect(route('auth.whatsapp.login'));
        $resp->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    $otp->refresh();
    expect($otp->attempts)->toBe(5);
    expect($otp->consumed_at)->not->toBeNull();
    expect(session()->has(WhatsAppOtpController::SESSION_KEY))->toBeFalse();
});

test('user without phone_number or inactive user is rejected cleanly', function () {
    Http::fake();

    User::factory()->create([
        'identifier' => '2110555003',
        'phone_number' => null,
        'is_active' => true,
    ]);

    $noPhone = $this->post(route('auth.whatsapp.send'), [
        'purpose' => 'login',
        'identity' => '2110555003',
    ]);
    $noPhone->assertSessionHasErrors('identity');

    User::factory()->create([
        'identifier' => '2110555004',
        'phone_number' => '081200001111',
        'is_active' => false,
    ]);

    $inactive = $this->post(route('auth.whatsapp.send'), [
        'purpose' => 'login',
        'identity' => '2110555004',
    ]);
    $inactive->assertSessionHasErrors('identity');

    Http::assertNothingSent();
});

test('cooldown prevents requesting another otp within 60 seconds', function () {
    $user = User::factory()->create([
        'identifier' => '2110555005',
        'phone_number' => '081355556666',
        'is_active' => true,
    ]);

    Http::fake([
        'https://api.fonnte.com/send' => Http::response(['status' => true], 200),
    ]);

    $first = $this->post(route('auth.whatsapp.send'), [
        'purpose' => 'login',
        'identity' => '2110555005',
    ]);
    $first->assertRedirect(route('auth.whatsapp.login'));

    $second = $this->post(route('auth.whatsapp.send'), [
        'purpose' => 'login',
        'identity' => '2110555005',
    ]);
    $second->assertSessionHasErrors('identity');

    expect(WhatsappOtp::where('user_id', $user->id)->count())->toBe(1);
    Http::assertSentCount(1);
});

test('forgot password via whatsapp otp resets password and consumes otp', function () {
    $user = User::factory()->create([
        'identifier' => '0412345678',
        'phone_number' => '085611112222',
        'role' => 'dosen',
        'is_active' => true,
        'password' => Hash::make('OldPassword123!'),
    ]);

    $capturedCode = null;
    Http::fake([
        'https://api.fonnte.com/send' => function ($request) use (&$capturedCode) {
            if (preg_match('/\*(\d{6})\*/', (string) ($request['message'] ?? ''), $matches)) {
                $capturedCode = $matches[1];
            }

            return Http::response(['status' => true], 200);
        },
    ]);

    $send = $this->post(route('auth.whatsapp.send'), [
        'purpose' => 'reset_password',
        'identity' => '0412345678',
    ]);

    $send->assertRedirect(route('auth.whatsapp.reset'));
    expect($capturedCode)->toMatch('/^\d{6}$/');

    $reset = $this->post(route('auth.whatsapp.verify-reset'), [
        'code' => $capturedCode,
        'password' => 'NewStrongPass123!',
        'password_confirmation' => 'NewStrongPass123!',
    ]);

    $reset->assertRedirect(route('login'));
    $reset->assertSessionHas('status');

    $user->refresh();
    expect(Hash::check('NewStrongPass123!', $user->password))->toBeTrue();

    $otpRecord = WhatsappOtp::where('user_id', $user->id)->where('purpose', 'reset_password')->first();
    expect($otpRecord)->not->toBeNull();
    expect($otpRecord->consumed_at)->not->toBeNull();
});

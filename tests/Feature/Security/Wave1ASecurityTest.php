<?php

use App\Http\Controllers\Auth\WhatsAppOtpController;
use App\Models\ActivityLog;
use App\Models\Setting;
use App\Models\Thesis;
use App\Models\User;
use App\Models\WhatsappOtp;
use App\Services\WebAuthnService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('reflected xss query parameters are escaped and allowlisted in blade views', function () {
    $payload = "all', x: alert(1), y: '";

    // /faq (guest accessible)
    $faqResponse = $this->get(route('faqs.index', ['category' => $payload]));
    $faqResponse->assertStatus(200);
    $faqResponse->assertDontSee("x: alert(1)", false);
    $faqResponse->assertSee("selectedCategory: 'all'", false);

    // /register with old('role') injection
    $registerResponse = $this->withSession([
        '_old_input' => ['role' => "mahasiswa', x: alert(1), y: '"],
    ])->get(route('register'));
    $registerResponse->assertStatus(200);
    $registerResponse->assertDontSee("x: alert(1)", false);
    $registerResponse->assertSee("role: 'mahasiswa'", false);

    $admin = User::factory()->create([
        'role' => 'admin',
        'is_active' => true,
    ]);

    // /monitoring/activity?tab=...
    $activityResponse = $this->actingAs($admin)->get(route('monitoring.activity', ['tab' => $payload]));
    $activityResponse->assertStatus(200);
    $activityResponse->assertDontSee("x: alert(1)", false);
    $activityResponse->assertSee("mentoringActivityApp('mahasiswa')", false);

    // /theses/clean-audit?category=...&search=...
    $searchPayload = "test', x: alert(2), y: '";
    $cleanAuditResponse = $this->actingAs($admin)->get(route('theses.clean-audit', [
        'category' => $payload,
        'search' => $searchPayload,
    ]));
    $cleanAuditResponse->assertStatus(200);
    $cleanAuditResponse->assertDontSee("cleanSearch: 'test'", false);
    $cleanAuditResponse->assertSee("cleanTab: 'all'", false);
});

test('stored xss payloads in identifier and phone_number are rejected by validation', function () {
    $student = User::factory()->create([
        'role' => 'mahasiswa',
        'is_active' => true,
        'identifier' => '2110555100',
    ]);

    $this->actingAs($student)
        ->patch(route('profile.update'), [
            'name' => 'Student Safe Name',
            'email' => $student->email,
            'phone_number' => "081234', alert(1), '",
        ])
        ->assertSessionHasErrors('phone_number');

    $this->post(route('logout'));

    $this->post(route('register'), [
        'name' => 'New Student',
        'role' => 'mahasiswa',
        'identifier' => "21105',alert(1)",
        'email' => 'xss.student@unsub.ac.id',
        'entry_year' => 2024,
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertSessionHasErrors('identifier');
});

test('calendar tippy tooltip markup escapes dynamic event fields', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $response = $this->actingAs($admin)->get(route('calendar.index'));
    $response->assertStatus(200);
    $response->assertSee('function escapeHtml(value)', false);
    $response->assertSee('${safeTitle}', false);
    $response->assertSee('${safeLocation}', false);
});

test('webauthn service rejects crossOrigin clientData and deeply nested cbor', function () {
    $service = app(WebAuthnService::class);
    $challenge = $service->generateChallenge();

    $clientDataCrossOrigin = $service->base64UrlEncode(json_encode([
        'type' => 'webauthn.create',
        'challenge' => $challenge,
        'origin' => 'http://localhost',
        'crossOrigin' => true,
    ], JSON_THROW_ON_ERROR));

    // Nested CBOR of 20 arrays (> MAX_CBOR_DEPTH of 16)
    $deepCbor = str_repeat("\x81", 20) . "\xf5";

    expect(fn () => $service->verifyRegistration(
        $clientDataCrossOrigin,
        $service->base64UrlEncode("\xa0"),
        $challenge,
        'http://localhost',
        'localhost'
    ))->toThrow(RuntimeException::class, 'cross-origin');

    $validClientData = $service->base64UrlEncode(json_encode([
        'type' => 'webauthn.create',
        'challenge' => $challenge,
        'origin' => 'http://localhost',
    ], JSON_THROW_ON_ERROR));

    expect(fn () => $service->verifyRegistration(
        $validClientData,
        $service->base64UrlEncode($deepCbor),
        $challenge,
        'http://localhost',
        'localhost'
    ))->toThrow(RuntimeException::class, 'terlalu dalam');
});

test('whatsapp otp reset revokes active db sessions and rotates remember_token', function () {
    config(['services.whatsapp.token' => 'test-token']);
    Setting::setWhatsAppEnabled(true);
    Setting::resetWhatsAppCircuit();

    $user = User::factory()->create([
        'role' => 'mahasiswa',
        'is_active' => true,
        'phone_number' => '081234567891',
        'remember_token' => 'old-remember-token',
    ]);

    DB::table('sessions')->insert([
        'id' => 'stale-wa-session-1',
        'user_id' => $user->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'Test',
        'payload' => base64_encode('test'),
        'last_activity' => now()->timestamp,
    ]);

    $otp = WhatsappOtp::create([
        'user_id' => $user->id,
        'purpose' => WhatsAppOtpController::PURPOSE_RESET,
        'code_hash' => Hash::make('654321'),
        'attempts' => 0,
        'expires_at' => now()->addMinutes(5),
    ]);

    $response = $this->withSession([
        WhatsAppOtpController::SESSION_KEY => [
            'otp_id' => $otp->id,
            'user_id' => $user->id,
            'purpose' => WhatsAppOtpController::PURPOSE_RESET,
            'masked_phone' => '0812••••891',
            'identity' => $user->identifier,
            'expires_at' => now()->addMinutes(5)->timestamp,
            'resend_available_at' => now()->addMinute()->timestamp,
        ],
    ])->post(route('auth.whatsapp.verify-reset'), [
        'code' => '654321',
        'password' => 'NewSecurePass123!',
        'password_confirmation' => 'NewSecurePass123!',
    ]);

    $response->assertRedirect(route('login'));

    $user->refresh();
    expect($user->remember_token)->not->toBe('old-remember-token');
    expect(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(0);
    expect($otp->fresh()->consumed_at)->not->toBeNull();
});

test('admin password reset generates non-predictable password, rotates remember_token, and clears sessions', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $target = User::factory()->create([
        'role' => 'mahasiswa',
        'is_active' => true,
        'identifier' => '2110555999',
        'remember_token' => 'old-user-remember',
    ]);

    DB::table('sessions')->insert([
        'id' => 'target-active-session',
        'user_id' => $target->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'Test',
        'payload' => base64_encode('test'),
        'last_activity' => now()->timestamp,
    ]);

    $response = $this->actingAs($admin)->post(route('users.reset-password', $target));
    $response->assertRedirect(route('users.index'));
    $response->assertSessionHas('success');

    $target->refresh();
    expect(Hash::check('2110555999', $target->password))->toBeFalse();
    expect($target->remember_token)->not->toBe('old-user-remember');
    expect(DB::table('sessions')->where('user_id', $target->id)->count())->toBe(0);
});

test('password update rotates remember_token, evicts other sessions, and keeps current session alive', function () {
    $user = User::factory()->create([
        'role' => 'mahasiswa',
        'is_active' => true,
        'password' => Hash::make('OldPassword123!'),
        'remember_token' => 'stale-remember-token',
    ]);

    DB::table('sessions')->insert([
        'id' => 'other-device-session',
        'user_id' => $user->id,
        'ip_address' => '127.0.0.2',
        'user_agent' => 'OtherDevice',
        'payload' => base64_encode('test'),
        'last_activity' => now()->timestamp,
    ]);

    $response = $this->actingAs($user)
        ->from(route('profile.edit'))
        ->put(route('password.update'), [
            'current_password' => 'OldPassword123!',
            'password' => 'BrandNewPass456!',
            'password_confirmation' => 'BrandNewPass456!',
        ]);

    $response->assertRedirect(route('profile.edit'));
    $response->assertSessionHas('status', 'password-updated');

    $user->refresh();
    expect($user->remember_token)->not->toBe('stale-remember-token');
    expect(DB::table('sessions')->where('id', 'other-device-session')->exists())->toBeFalse();

    // Verify current session stays authenticated across AuthenticateSession on subsequent request
    $this->get(route('profile.edit'))->assertStatus(200);
});

test('impersonation start and leave work cleanly with authenticateSessions enabled', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $student = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true]);

    $startResponse = $this->actingAs($admin)->post(route('users.impersonate', $student));
    $startResponse->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($student);

    // Follow-up authenticated page as impersonated student must not be logged out by AuthenticateSession
    $this->get(route('profile.edit'))->assertStatus(200);

    $leaveResponse = $this->post(route('impersonate.leave'));
    $leaveResponse->assertRedirect();
    $this->assertAuthenticatedAs($admin);

    // Follow-up request back as admin must remain authenticated
    $this->get(route('users.index'))->assertStatus(200);
});

test('auditable trait does not persist hidden or sensitive user attributes into activity logs', function () {
    $user = User::factory()->create([
        'name' => 'Audit Safe User',
        'role' => 'mahasiswa',
        'is_active' => true,
        'phone_number' => '081299988877',
        'google_id' => 'google-secret-sub-123',
        'github_id' => 'github-secret-id-456',
        'signature' => 'encrypted-sig-blob',
        'signature_token' => 'sig-uuid-789',
        'remember_token' => 'rem-secret-abc',
    ]);

    $createLog = ActivityLog::where('module', 'User')
        ->where('activity', 'Data Dibuat')
        ->latest('id')
        ->first();

    expect($createLog)->not->toBeNull();
    $after = $createLog->properties['after'] ?? [];
    expect($after)->toHaveKey('name', 'Audit Safe User');
    expect($after)->not->toHaveKeys([
        'password',
        'remember_token',
        'phone_number',
        'google_id',
        'github_id',
        'signature',
        'signature_token',
    ]);

    // Updating only sensitive fields should not leak them into Data Diperbarui logs
    $user->update([
        'phone_number' => '089911223344',
        'google_id' => 'google-secret-sub-999',
        'remember_token' => 'rem-secret-xyz',
    ]);

    $updateLog = ActivityLog::where('module', 'User')
        ->where('activity', 'Data Diperbarui')
        ->where('subject_id', $user->id)
        ->latest('id')
        ->first();

    expect($updateLog)->toBeNull();
});

test('theses index safely encodes thesis titles containing newlines and quotes without js syntax errors', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $student = User::factory()->create([
        'role' => 'mahasiswa',
        'is_active' => true,
        'identifier' => '2110555777',
        'name' => "O'Connor \"Quote\" Student",
    ]);

    Thesis::create([
        'student_id' => $student->id,
        'title' => "Judul Baris Satu\r\nJudul \"Baris\" Kedua 'Alert'",
        'status' => 'active',
    ]);

    $response = $this->actingAs($admin)->get(route('theses.index'));
    $response->assertStatus(200);
    $response->assertDontSee("title: \"Judul Baris Satu\n", false);
    $response->assertDontSee("title: \"Judul Baris Satu\r", false);
});

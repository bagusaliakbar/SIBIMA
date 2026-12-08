<?php

use App\Models\Passkey;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function passkeyTestOrigin(): string
{
    $parts = parse_url(url('/'));
    $scheme = $parts['scheme'] ?? 'http';
    $host = $parts['host'] ?? 'localhost';
    $port = isset($parts['port']) ? ':' . $parts['port'] : '';

    return "{$scheme}://{$host}{$port}";
}

function passkeyB64uEncode(string $bin): string
{
    return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
}

function cborEncodeUint(int $major, int $value): string
{
    $prefix = $major << 5;
    if ($value < 24) {
        return chr($prefix | $value);
    }
    if ($value < 256) {
        return chr($prefix | 24) . chr($value);
    }
    if ($value < 65536) {
        return chr($prefix | 25) . pack('n', $value);
    }

    return chr($prefix | 26) . pack('N', $value);
}

function cborEncodeInt(int $val): string
{
    if ($val >= 0) {
        return cborEncodeUint(0, $val);
    }

    return cborEncodeUint(1, -1 - $val);
}

function cborEncodeBytes(string $bin): string
{
    return cborEncodeUint(2, strlen($bin)) . $bin;
}

function cborEncodeText(string $text): string
{
    return cborEncodeUint(3, strlen($text)) . $text;
}

function generateEcPasskeyMaterial(): array
{
    $config = [
        'private_key_type' => OPENSSL_KEYTYPE_EC,
        'curve_name' => 'prime256v1',
    ];

    $privateKey = openssl_pkey_new($config);
    if ($privateKey === false) {
        $candidates = array_filter([
            getenv('OPENSSL_CONF') ?: null,
            dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . 'extras' . DIRECTORY_SEPARATOR . 'openssl' . DIRECTORY_SEPARATOR . 'openssl.cnf',
            'C:\\xampp\\php\\extras\\openssl\\openssl.cnf',
        ]);
        foreach ($candidates as $cnfPath) {
            if (is_file($cnfPath)) {
                $privateKey = openssl_pkey_new($config + ['config' => $cnfPath]);
                if ($privateKey !== false) {
                    break;
                }
            }
        }
    }

    expect($privateKey)->not->toBeFalse();

    $details = openssl_pkey_get_details($privateKey);
    $x = str_pad($details['ec']['x'], 32, "\x00", STR_PAD_LEFT);
    $y = str_pad($details['ec']['y'], 32, "\x00", STR_PAD_LEFT);

    return [
        'private_key' => $privateKey,
        'x' => $x,
        'y' => $y,
    ];
}

function buildAttestationObject(string $rpId, string $credIdRaw, string $x, string $y, int $signCount = 0): string
{
    $coseMap = cborEncodeUint(5, 5)
        . cborEncodeInt(1) . cborEncodeInt(2)
        . cborEncodeInt(3) . cborEncodeInt(-7)
        . cborEncodeInt(-1) . cborEncodeInt(1)
        . cborEncodeInt(-2) . cborEncodeBytes($x)
        . cborEncodeInt(-3) . cborEncodeBytes($y);

    $authData = hash('sha256', $rpId, true)
        . chr(0x45) // UP (0x01) + UV (0x04) + AT (0x40)
        . pack('N', $signCount)
        . str_repeat("\x00", 16) // AAGUID
        . pack('n', strlen($credIdRaw))
        . $credIdRaw
        . $coseMap;

    return cborEncodeUint(5, 3)
        . cborEncodeText('fmt') . cborEncodeText('none')
        . cborEncodeText('attStmt') . cborEncodeUint(5, 0)
        . cborEncodeText('authData') . cborEncodeBytes($authData);
}

test('authenticated user can register a real ES256 passkey', function () {
    $user = User::factory()->create([
        'is_active' => true,
        'role' => 'mahasiswa',
    ]);

    $optionsRes = $this->actingAs($user)->postJson(route('profile.passkeys.options'));
    $optionsRes->assertOk();
    $challenge = $optionsRes->json('challenge');
    $rpId = $optionsRes->json('rp.id');
    expect($challenge)->not->toBeEmpty();

    $material = generateEcPasskeyMaterial();
    $credIdRaw = random_bytes(32);

    $clientDataJson = json_encode([
        'type' => 'webauthn.create',
        'challenge' => $challenge,
        'origin' => passkeyTestOrigin(),
        'crossOrigin' => false,
    ]);
    $attestationObject = buildAttestationObject($rpId, $credIdRaw, $material['x'], $material['y'], 1);

    $storeRes = $this->actingAs($user)->postJson(route('profile.passkeys.store'), [
        'name' => 'Laptop Windows Hello',
        'clientDataJSON' => passkeyB64uEncode($clientDataJson),
        'attestationObject' => passkeyB64uEncode($attestationObject),
        'transports' => ['internal'],
    ]);

    $storeRes->assertCreated();
    $storeRes->assertJsonPath('ok', true);
    $storeRes->assertJsonPath('passkey.name', 'Laptop Windows Hello');
    $storeRes->assertJsonPath('passkey.algorithm', -7);

    $passkey = Passkey::where('user_id', $user->id)->first();
    expect($passkey)->not->toBeNull();
    expect($passkey->credential_id)->toBe(passkeyB64uEncode($credIdRaw));
    expect($passkey->public_key_pem)->toContain('BEGIN PUBLIC KEY');
});

test('guest can authenticate with a real signed passkey assertion', function () {
    $user = User::factory()->create([
        'identifier' => '2110888001',
        'is_active' => true,
        'role' => 'mahasiswa',
    ]);

    $material = generateEcPasskeyMaterial();
    $credIdRaw = random_bytes(32);
    $credIdB64 = passkeyB64uEncode($credIdRaw);

    // Register first
    $regOptions = $this->actingAs($user)->postJson(route('profile.passkeys.options'));
    $regChallenge = $regOptions->json('challenge');
    $rpId = $regOptions->json('rp.id');

    $this->actingAs($user)->postJson(route('profile.passkeys.store'), [
        'name' => 'Mac Touch ID',
        'clientDataJSON' => passkeyB64uEncode(json_encode([
            'type' => 'webauthn.create',
            'challenge' => $regChallenge,
            'origin' => passkeyTestOrigin(),
        ])),
        'attestationObject' => passkeyB64uEncode(buildAttestationObject($rpId, $credIdRaw, $material['x'], $material['y'], 1)),
    ])->assertCreated();

    $this->post(route('logout'));
    $this->assertGuest();

    // Request login options with identity
    $loginOptions = $this->postJson(route('auth.passkey.options'), [
        'identity' => '2110888001',
    ]);
    $loginOptions->assertOk();
    $loginChallenge = $loginOptions->json('challenge');
    expect($loginOptions->json('allowCredentials.0.id'))->toBe($credIdB64);

    // Sign WebAuthn assertion with private key
    $clientDataRaw = json_encode([
        'type' => 'webauthn.get',
        'challenge' => $loginChallenge,
        'origin' => passkeyTestOrigin(),
        'crossOrigin' => false,
    ]);
    $authDataRaw = hash('sha256', $rpId, true) . chr(0x05) . pack('N', 2);
    $signedData = $authDataRaw . hash('sha256', $clientDataRaw, true);
    openssl_sign($signedData, $signatureRaw, $material['private_key'], OPENSSL_ALGO_SHA256);

    $verify = $this->postJson(route('auth.passkey.verify'), [
        'id' => $credIdB64,
        'clientDataJSON' => passkeyB64uEncode($clientDataRaw),
        'authenticatorData' => passkeyB64uEncode($authDataRaw),
        'signature' => passkeyB64uEncode($signatureRaw),
    ]);

    $verify->assertOk();
    $verify->assertJsonPath('ok', true);
    $this->assertAuthenticatedAs($user);

    $passkey = Passkey::where('credential_id', $credIdB64)->first();
    expect($passkey->sign_count)->toBe(2);
    expect($passkey->last_used_at)->not->toBeNull();
});

test('tampered passkey signature or wrong origin is rejected', function () {
    $user = User::factory()->create(['is_active' => true]);
    $material = generateEcPasskeyMaterial();
    $credIdRaw = random_bytes(32);
    $credIdB64 = passkeyB64uEncode($credIdRaw);

    $regOptions = $this->actingAs($user)->postJson(route('profile.passkeys.options'));
    $rpId = $regOptions->json('rp.id');

    $this->actingAs($user)->postJson(route('profile.passkeys.store'), [
        'name' => 'Key Test',
        'clientDataJSON' => passkeyB64uEncode(json_encode([
            'type' => 'webauthn.create',
            'challenge' => $regOptions->json('challenge'),
            'origin' => passkeyTestOrigin(),
        ])),
        'attestationObject' => passkeyB64uEncode(buildAttestationObject($rpId, $credIdRaw, $material['x'], $material['y'], 1)),
    ])->assertCreated();

    $this->post(route('logout'));

    // Tampered signature
    $opt1 = $this->postJson(route('auth.passkey.options'));
    $clientData1 = json_encode([
        'type' => 'webauthn.get',
        'challenge' => $opt1->json('challenge'),
        'origin' => passkeyTestOrigin(),
    ]);
    $authData1 = hash('sha256', $rpId, true) . chr(0x05) . pack('N', 2);
    openssl_sign($authData1 . hash('sha256', $clientData1, true), $sig1, $material['private_key'], OPENSSL_ALGO_SHA256);
    $sig1[strlen($sig1) - 1] = chr(ord($sig1[strlen($sig1) - 1]) ^ 0xFF);

    $this->postJson(route('auth.passkey.verify'), [
        'id' => $credIdB64,
        'clientDataJSON' => passkeyB64uEncode($clientData1),
        'authenticatorData' => passkeyB64uEncode($authData1),
        'signature' => passkeyB64uEncode($sig1),
    ])->assertStatus(422);
    $this->assertGuest();

    // Wrong origin
    $opt2 = $this->postJson(route('auth.passkey.options'));
    $clientData2 = json_encode([
        'type' => 'webauthn.get',
        'challenge' => $opt2->json('challenge'),
        'origin' => 'https://evil.example.com',
    ]);
    $authData2 = hash('sha256', $rpId, true) . chr(0x05) . pack('N', 2);
    openssl_sign($authData2 . hash('sha256', $clientData2, true), $sig2, $material['private_key'], OPENSSL_ALGO_SHA256);

    $this->postJson(route('auth.passkey.verify'), [
        'id' => $credIdB64,
        'clientDataJSON' => passkeyB64uEncode($clientData2),
        'authenticatorData' => passkeyB64uEncode($authData2),
        'signature' => passkeyB64uEncode($sig2),
    ])->assertStatus(422);
    $this->assertGuest();
});

test('cloned signCount and inactive user are rejected during passkey verification', function () {
    $user = User::factory()->create(['is_active' => true]);
    $material = generateEcPasskeyMaterial();
    $credIdRaw = random_bytes(32);
    $credIdB64 = passkeyB64uEncode($credIdRaw);

    $regOptions = $this->actingAs($user)->postJson(route('profile.passkeys.options'));
    $rpId = $regOptions->json('rp.id');

    $this->actingAs($user)->postJson(route('profile.passkeys.store'), [
        'name' => 'Clone Test Key',
        'clientDataJSON' => passkeyB64uEncode(json_encode([
            'type' => 'webauthn.create',
            'challenge' => $regOptions->json('challenge'),
            'origin' => passkeyTestOrigin(),
        ])),
        'attestationObject' => passkeyB64uEncode(buildAttestationObject($rpId, $credIdRaw, $material['x'], $material['y'], 10)),
    ])->assertCreated();

    $this->post(route('logout'));

    // Clone test: stored signCount is 10, incoming signCount is 9
    $opt1 = $this->postJson(route('auth.passkey.options'));
    $clientData1 = json_encode([
        'type' => 'webauthn.get',
        'challenge' => $opt1->json('challenge'),
        'origin' => passkeyTestOrigin(),
    ]);
    $authData1 = hash('sha256', $rpId, true) . chr(0x05) . pack('N', 9);
    openssl_sign($authData1 . hash('sha256', $clientData1, true), $sig1, $material['private_key'], OPENSSL_ALGO_SHA256);

    $this->postJson(route('auth.passkey.verify'), [
        'id' => $credIdB64,
        'clientDataJSON' => passkeyB64uEncode($clientData1),
        'authenticatorData' => passkeyB64uEncode($authData1),
        'signature' => passkeyB64uEncode($sig1),
    ])->assertStatus(422);

    // Inactive user test
    $user->update(['is_active' => false]);
    $opt2 = $this->postJson(route('auth.passkey.options'));
    $clientData2 = json_encode([
        'type' => 'webauthn.get',
        'challenge' => $opt2->json('challenge'),
        'origin' => passkeyTestOrigin(),
    ]);
    $authData2 = hash('sha256', $rpId, true) . chr(0x05) . pack('N', 11);
    openssl_sign($authData2 . hash('sha256', $clientData2, true), $sig2, $material['private_key'], OPENSSL_ALGO_SHA256);

    $this->postJson(route('auth.passkey.verify'), [
        'id' => $credIdB64,
        'clientDataJSON' => passkeyB64uEncode($clientData2),
        'authenticatorData' => passkeyB64uEncode($authData2),
        'signature' => passkeyB64uEncode($sig2),
    ])->assertStatus(403);
    $this->assertGuest();
});

test('user can delete own passkey and cannot delete another users passkey', function () {
    $owner = User::factory()->create(['is_active' => true]);
    $other = User::factory()->create(['is_active' => true]);

    $passkey = Passkey::create([
        'user_id' => $owner->id,
        'name' => 'Owner Device',
        'credential_id' => passkeyB64uEncode(random_bytes(16)),
        'public_key_pem' => "-----BEGIN PUBLIC KEY-----\nTEST\n-----END PUBLIC KEY-----\n",
        'algorithm' => -7,
        'sign_count' => 0,
    ]);

    $this->actingAs($other)
        ->delete(route('profile.passkeys.destroy', $passkey))
        ->assertForbidden();

    expect(Passkey::find($passkey->id))->not->toBeNull();

    $this->actingAs($owner)
        ->delete(route('profile.passkeys.destroy', $passkey))
        ->assertRedirect(route('profile.edit'));

    expect(Passkey::find($passkey->id))->toBeNull();
});

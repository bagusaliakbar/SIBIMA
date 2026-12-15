<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Controllers\ImpersonationController;
use App\Models\ActivityLog;
use App\Models\Passkey;
use App\Models\Setting;
use App\Models\User;
use App\Services\WebAuthnService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PasskeyController extends Controller
{
    private const REGISTER_SESSION_KEY = 'webauthn_register_challenge';
    private const LOGIN_SESSION_KEY = 'webauthn_login_challenge';
    private const CHALLENGE_TTL_MINUTES = 5;

    public function __construct(
        private readonly WebAuthnService $webAuthn
    ) {}

    public function registerOptions(Request $request): JsonResponse
    {
        if ($request->session()->has(ImpersonationController::SESSION_IMPERSONATOR_ID)) {
            return response()->json([
                'message' => 'Pendaftaran Passkey dinonaktifkan selama mode Login As aktif.',
            ], 403);
        }

        /** @var User $user */
        $user = Auth::user();
        $rpId = $request->getHost();
        $origin = $request->getSchemeAndHttpHost();
        $challenge = $this->webAuthn->generateChallenge();

        $request->session()->put(self::REGISTER_SESSION_KEY, [
            'challenge' => $challenge,
            'user_id' => $user->id,
            'rp_id' => $rpId,
            'origin' => $origin,
            'expires_at' => now()->addMinutes(self::CHALLENGE_TTL_MINUTES)->timestamp,
        ]);

        $excludeCredentials = $user->passkeys()
            ->get(['credential_id', 'transports'])
            ->map(function (Passkey $pk) {
                $item = [
                    'type' => 'public-key',
                    'id' => $pk->credential_id,
                ];
                if (!empty($pk->transports) && is_array($pk->transports)) {
                    $item['transports'] = array_values($pk->transports);
                }

                return $item;
            })
            ->values()
            ->all();

        return response()->json([
            'rp' => [
                'name' => config('app.name', 'SIBIMA'),
                'id' => $rpId,
            ],
            'user' => [
                'id' => $this->webAuthn->base64UrlEncode((string) $user->id),
                'name' => (string) ($user->email ?: $user->username ?: $user->identifier),
                'displayName' => (string) $user->name,
            ],
            'challenge' => $challenge,
            'pubKeyCredParams' => [
                ['type' => 'public-key', 'alg' => WebAuthnService::ALG_ES256],
                ['type' => 'public-key', 'alg' => WebAuthnService::ALG_RS256],
            ],
            'timeout' => 60000,
            'attestation' => 'none',
            'authenticatorSelection' => [
                'residentKey' => 'preferred',
                'requireResidentKey' => false,
                'userVerification' => 'preferred',
            ],
            'excludeCredentials' => $excludeCredentials,
        ]);
    }

    public function registerStore(Request $request): JsonResponse
    {
        if ($request->session()->has(ImpersonationController::SESSION_IMPERSONATOR_ID)) {
            return response()->json([
                'message' => 'Pendaftaran Passkey dinonaktifkan selama mode Login As aktif.',
            ], 403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'clientDataJSON' => ['required', 'string'],
            'attestationObject' => ['required', 'string'],
            'transports' => ['nullable', 'array'],
            'transports.*' => ['string', 'max:32'],
        ], [
            'name.required' => 'Masukkan nama perangkat untuk Passkey ini.',
        ]);

        /** @var User $user */
        $user = Auth::user();
        $sessionData = $request->session()->pull(self::REGISTER_SESSION_KEY);

        if (
            !is_array($sessionData)
            || (int) ($sessionData['user_id'] ?? 0) !== $user->id
            || empty($sessionData['challenge'])
            || (int) ($sessionData['expires_at'] ?? 0) < now()->timestamp
        ) {
            return response()->json([
                'message' => 'Sesi pendaftaran Passkey tidak valid atau telah kedaluwarsa. Silakan coba lagi.',
            ], 422);
        }

        try {
            $verified = $this->webAuthn->verifyRegistration(
                (string) $validated['clientDataJSON'],
                (string) $validated['attestationObject'],
                (string) $sessionData['challenge'],
                (string) $sessionData['origin'],
                (string) $sessionData['rp_id']
            );
        } catch (\Throwable $e) {
            return response()->json([
                'message' => $e->getMessage() ?: 'Gagal memverifikasi data Passkey.',
            ], 422);
        }

        if (Passkey::where('credential_id', $verified['credential_id'])->exists()) {
            return response()->json([
                'message' => 'Passkey dari perangkat ini sudah terdaftar sebelumnya.',
            ], 422);
        }

        $passkey = Passkey::create([
            'user_id' => $user->id,
            'name' => trim((string) $validated['name']),
            'credential_id' => $verified['credential_id'],
            'public_key_pem' => $verified['public_key_pem'],
            'algorithm' => $verified['algorithm'],
            'sign_count' => $verified['sign_count'],
            'transports' => $validated['transports'] ?? null,
        ]);

        ActivityLog::log('Daftar Passkey', "Mendaftarkan Passkey '{$passkey->name}'.", 'Auth');

        return response()->json([
            'ok' => true,
            'message' => 'Passkey berhasil didaftarkan.',
            'passkey' => [
                'id' => $passkey->id,
                'name' => $passkey->name,
                'algorithm' => $passkey->algorithm,
            ],
        ], 201);
    }

    public function destroy(Request $request, Passkey $passkey): RedirectResponse
    {
        if ($request->session()->has(ImpersonationController::SESSION_IMPERSONATOR_ID)) {
            return redirect()->route('profile.edit')
                ->withErrors(['passkey' => 'Penghapusan Passkey dinonaktifkan selama mode Login As aktif.']);
        }

        if ($passkey->user_id !== Auth::id()) {
            abort(403);
        }

        $passkeyName = $passkey->name;
        $passkey->delete();

        ActivityLog::log('Hapus Passkey', "Menghapus Passkey '{$passkeyName}'.", 'Auth');

        return redirect()->route('profile.edit')->with('status', 'passkey-deleted');
    }

    public function loginOptions(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'identity' => ['nullable', 'string', 'max:120'],
        ]);

        $rpId = $request->getHost();
        $origin = $request->getSchemeAndHttpHost();
        $challenge = $this->webAuthn->generateChallenge();

        $request->session()->put(self::LOGIN_SESSION_KEY, [
            'challenge' => $challenge,
            'rp_id' => $rpId,
            'origin' => $origin,
            'expires_at' => now()->addMinutes(self::CHALLENGE_TTL_MINUTES)->timestamp,
        ]);

        $allowCredentials = [];
        $identity = trim((string) ($validated['identity'] ?? ''));

        if ($identity !== '') {
            $user = User::where('identifier', $identity)
                ->orWhere('username', $identity)
                ->orWhereRaw('LOWER(email) = ?', [strtolower($identity)])
                ->first();

            if ($user && $user->is_active) {
                $allowCredentials = $user->passkeys()
                    ->get(['credential_id', 'transports'])
                    ->map(function (Passkey $pk) {
                        $item = [
                            'type' => 'public-key',
                            'id' => $pk->credential_id,
                        ];
                        if (!empty($pk->transports) && is_array($pk->transports)) {
                            $item['transports'] = array_values($pk->transports);
                        }

                        return $item;
                    })
                    ->values()
                    ->all();
            }
        }

        return response()->json([
            'challenge' => $challenge,
            'rpId' => $rpId,
            'timeout' => 60000,
            'userVerification' => 'preferred',
            'allowCredentials' => $allowCredentials,
        ]);
    }

    public function loginVerify(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['required', 'string', 'max:255'],
            'clientDataJSON' => ['required', 'string'],
            'authenticatorData' => ['required', 'string'],
            'signature' => ['required', 'string'],
        ]);

        $sessionData = $request->session()->pull(self::LOGIN_SESSION_KEY);
        if (
            !is_array($sessionData)
            || empty($sessionData['challenge'])
            || (int) ($sessionData['expires_at'] ?? 0) < now()->timestamp
        ) {
            return response()->json([
                'message' => 'Sesi verifikasi Passkey kedaluwarsa atau tidak valid. Silakan coba lagi.',
            ], 422);
        }

        $passkey = Passkey::with('user')
            ->where('credential_id', (string) $validated['id'])
            ->first();

        if (!$passkey || !$passkey->user) {
            return response()->json([
                'message' => 'Passkey tidak dikenali di SIBIMA. Silakan masuk dengan password lalu daftarkan Passkey di Profil Anda.',
            ], 422);
        }

        $user = $passkey->user;

        if (Setting::isGuestMaintenanceLocked() && !in_array($user->role, ['admin', 'kaprodi'], true)) {
            return response()->json([
                'message' => 'Sistem sedang dalam mode pemeliharaan. Hanya Admin dan Kaprodi yang dapat masuk saat ini.',
            ], 403);
        }

        if (!$user->is_active) {
            return response()->json([
                'message' => 'Akun Anda belum aktif atau sedang menunggu validasi dari Admin.',
            ], 403);
        }

        try {
            $verified = $this->webAuthn->verifyAssertion(
                (string) $validated['clientDataJSON'],
                (string) $validated['authenticatorData'],
                (string) $validated['signature'],
                (string) $passkey->public_key_pem,
                (int) $passkey->sign_count,
                (string) $sessionData['challenge'],
                (string) $sessionData['origin'],
                (string) $sessionData['rp_id']
            );
        } catch (\Throwable $e) {
            return response()->json([
                'message' => $e->getMessage() ?: 'Verifikasi Passkey gagal.',
            ], 422);
        }

        $passkey->sign_count = $verified['sign_count'];
        $passkey->last_used_at = now();
        $passkey->save();

        $user->last_login_at = now();
        $user->save();

        Auth::login($user, true);
        $request->session()->regenerate();
        $request->session()->put('last_activity_at', now()->timestamp);

        ActivityLog::log('Login Passkey', "User masuk menggunakan Passkey '{$passkey->name}'.", 'Auth');

        return response()->json([
            'ok' => true,
            'redirect' => route('portal.index', absolute: false),
        ]);
    }
}

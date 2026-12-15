<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Controllers\ImpersonationController;
use App\Models\ActivityLog;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class GoogleAuthController extends Controller
{
    private const AUTH_ENDPOINT = 'https://accounts.google.com/o/oauth2/v2/auth';
    private const TOKEN_ENDPOINT = 'https://oauth2.googleapis.com/token';
    private const USERINFO_ENDPOINT = 'https://openidconnect.googleapis.com/v1/userinfo';

    public static function isConfigured(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'));
    }

    private function redirectUri(): string
    {
        return config('services.google.redirect') ?: route('auth.google.callback');
    }

    public function redirect(Request $request): RedirectResponse
    {
        if (!self::isConfigured()) {
            return redirect()->route(Auth::check() ? 'profile.edit' : 'login')
                ->withErrors(['google' => 'Login dengan Google belum dikonfigurasi pada server.']);
        }

        if (Auth::check() && $request->session()->has(ImpersonationController::SESSION_IMPERSONATOR_ID)) {
            return redirect()->route('profile.edit')
                ->withErrors(['google' => 'Penautan akun Google dinonaktifkan selama mode Login As aktif.']);
        }

        $state = Str::random(40);
        $intent = Auth::check() ? 'link' : 'login';

        $request->session()->put([
            'google_oauth_state' => $state,
            'google_oauth_intent' => $intent,
            'google_oauth_expires_at' => now()->addMinutes(10)->timestamp,
        ]);

        $query = http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ]);

        return redirect()->away(self::AUTH_ENDPOINT . '?' . $query);
    }

    public function callback(Request $request): RedirectResponse
    {
        $expectedState = (string) $request->session()->pull('google_oauth_state', '');
        $intent = (string) $request->session()->pull('google_oauth_intent', 'login');
        $expiresAt = (int) $request->session()->pull('google_oauth_expires_at', 0);

        $fallbackRoute = ($intent === 'link' && Auth::check()) ? 'profile.edit' : 'login';

        if (!self::isConfigured()) {
            return redirect()->route($fallbackRoute)
                ->withErrors(['google' => 'Login dengan Google belum dikonfigurasi pada server.']);
        }

        if ($request->filled('error')) {
            return redirect()->route($fallbackRoute)
                ->withErrors(['google' => 'Autentikasi Google dibatalkan atau ditolak.']);
        }

        $providedState = (string) $request->query('state', '');
        $code = (string) $request->query('code', '');

        if (
            $expectedState === ''
            || $providedState === ''
            || !hash_equals($expectedState, $providedState)
            || $expiresAt < now()->timestamp
            || $code === ''
        ) {
            return redirect()->route($fallbackRoute)
                ->withErrors(['google' => 'Sesi verifikasi Google tidak valid atau telah kedaluwarsa. Silakan coba lagi.']);
        }

        try {
            $tokenResponse = Http::asForm()
                ->timeout(10)
                ->post(self::TOKEN_ENDPOINT, [
                    'code' => $code,
                    'client_id' => config('services.google.client_id'),
                    'client_secret' => config('services.google.client_secret'),
                    'redirect_uri' => $this->redirectUri(),
                    'grant_type' => 'authorization_code',
                ]);

            if (!$tokenResponse->successful()) {
                return redirect()->route($fallbackRoute)
                    ->withErrors(['google' => 'Gagal menukar token autentikasi dengan Google. Silakan coba lagi.']);
            }

            $accessToken = (string) $tokenResponse->json('access_token', '');
            if ($accessToken === '') {
                return redirect()->route($fallbackRoute)
                    ->withErrors(['google' => 'Token akses Google tidak diterima.']);
            }

            $profileResponse = Http::withToken($accessToken)
                ->timeout(10)
                ->get(self::USERINFO_ENDPOINT);

            if (!$profileResponse->successful()) {
                return redirect()->route($fallbackRoute)
                    ->withErrors(['google' => 'Gagal mengambil data profil dari Google.']);
            }

            $profile = $profileResponse->json();
        } catch (\Throwable $e) {
            return redirect()->route($fallbackRoute)
                ->withErrors(['google' => 'Koneksi ke layanan Google bermasalah. Silakan coba beberapa saat lagi.']);
        }

        $googleId = trim((string) ($profile['sub'] ?? ''));
        $email = strtolower(trim((string) ($profile['email'] ?? '')));
        $name = trim((string) ($profile['name'] ?? ''));
        $emailVerified = filter_var($profile['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if ($googleId === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !$emailVerified) {
            return redirect()->route($fallbackRoute)
                ->withErrors(['google' => 'Email Google Anda belum terverifikasi atau tidak valid untuk autentikasi SIBIMA.']);
        }

        // 1. Authenticated user linking their Google account from Profile
        if ($intent === 'link' && Auth::check()) {
            /** @var User $currentUser */
            $currentUser = Auth::user();

            if ($request->session()->has(ImpersonationController::SESSION_IMPERSONATOR_ID)) {
                return redirect()->route('profile.edit')
                    ->withErrors(['google' => 'Penautan akun Google dinonaktifkan selama mode Login As aktif.']);
            }

            $owner = User::where('google_id', $googleId)
                ->where('id', '!=', $currentUser->id)
                ->first();

            if ($owner) {
                return redirect()->route('profile.edit')
                    ->withErrors(['google' => 'Akun Google tersebut sudah tertaut ke pengguna SIBIMA lain.']);
            }

            $currentUser->update([
                'google_id' => $googleId,
                'google_email' => $email,
            ]);

            ActivityLog::log('Tautkan Google', "Menautkan akun Google ({$email}) ke profil.", 'Auth');

            return redirect()->route('profile.edit')->with('status', 'google-linked');
        }

        // 2. Guest sign-in via Google (Pola A: match existing user by google_id or email)
        $user = User::where('google_id', $googleId)->first()
            ?? User::whereRaw('LOWER(email) = ?', [$email])->first();

        if ($user) {
            if (Setting::isGuestMaintenanceLocked() && !in_array($user->role, ['admin', 'kaprodi'], true)) {
                return redirect()->route('login')->withErrors([
                    'username' => 'Sistem sedang dalam mode pemeliharaan. Hanya Admin dan Kaprodi yang dapat masuk saat ini.',
                ]);
            }

            if (!$user->is_active) {
                return redirect()->route('login')->withErrors([
                    'username' => 'Akun Anda belum aktif atau sedang menunggu validasi dari Admin.',
                ]);
            }

            if (empty($user->google_id)) {
                // Ensure no collision on google_id before auto-linking
                $conflict = User::where('google_id', $googleId)->where('id', '!=', $user->id)->exists();
                if ($conflict) {
                    return redirect()->route('login')->withErrors([
                        'google' => 'Akun Google ini sudah terhubung dengan akun SIBIMA lain.',
                    ]);
                }

                $user->google_id = $googleId;
                $user->google_email = $email;
            } elseif ($user->google_email !== $email) {
                $user->google_email = $email;
            }

            $user->last_login_at = now();
            $user->save();

            Auth::login($user, true);
            $request->session()->regenerate();
            $request->session()->put('last_activity_at', now()->timestamp);

            ActivityLog::log('Login Google', "User masuk menggunakan akun Google ({$email}).", 'Auth');

            $intendedPath = parse_url((string) $request->session()->get('url.intended', ''), PHP_URL_PATH);
            if (in_array($intendedPath, ['/', '/dashboard'], true)) {
                $request->session()->forget('url.intended');
            }

            return redirect()->intended(route('portal.index', absolute: false));
        }

        // 3. Unregistered email: store verified Google identity briefly and auto-fill Register page
        $request->session()->put('google_pending_registration', [
            'google_id' => $googleId,
            'email' => $email,
            'name' => $name,
            'expires_at' => now()->addMinutes(15)->timestamp,
        ]);

        return redirect()->route('register')
            ->with('google_prefill_notice', 'Email Google Anda belum terdaftar di SIBIMA. Nama dan email telah diisi otomatis—silakan lengkapi Role dan NPM/NIDN Anda.');
    }

    public function unlink(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        if ($request->session()->has(ImpersonationController::SESSION_IMPERSONATOR_ID)) {
            return redirect()->route('profile.edit')
                ->withErrors(['google' => 'Pemutusan akun Google dinonaktifkan selama mode Login As aktif.']);
        }

        $oldGoogleEmail = $user->google_email;
        $user->update([
            'google_id' => null,
            'google_email' => null,
        ]);

        ActivityLog::log('Putus Tautan Google', 'Memutus tautan akun Google' . ($oldGoogleEmail ? " ({$oldGoogleEmail})" : '') . '.', 'Auth');

        return redirect()->route('profile.edit')->with('status', 'google-unlinked');
    }
}

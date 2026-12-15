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

class GithubAuthController extends Controller
{
    private const AUTH_ENDPOINT = 'https://github.com/login/oauth/authorize';
    private const TOKEN_ENDPOINT = 'https://github.com/login/oauth/access_token';
    private const USER_ENDPOINT = 'https://api.github.com/user';
    private const USER_EMAILS_ENDPOINT = 'https://api.github.com/user/emails';

    public static function isConfigured(): bool
    {
        return filled(config('services.github.client_id'))
            && filled(config('services.github.client_secret'));
    }

    private function redirectUri(): string
    {
        return config('services.github.redirect') ?: route('auth.github.callback');
    }

    public function redirect(Request $request): RedirectResponse
    {
        if (!self::isConfigured()) {
            return redirect()->route(Auth::check() ? 'profile.edit' : 'login')
                ->withErrors(['github' => 'Login dengan GitHub belum dikonfigurasi pada server.']);
        }

        if (Auth::check() && $request->session()->has(ImpersonationController::SESSION_IMPERSONATOR_ID)) {
            return redirect()->route('profile.edit')
                ->withErrors(['github' => 'Penautan akun GitHub dinonaktifkan selama mode Login As aktif.']);
        }

        $state = Str::random(40);
        $intent = Auth::check() ? 'link' : 'login';

        $request->session()->put([
            'github_oauth_state' => $state,
            'github_oauth_intent' => $intent,
            'github_oauth_expires_at' => now()->addMinutes(10)->timestamp,
        ]);

        $query = http_build_query([
            'client_id' => config('services.github.client_id'),
            'redirect_uri' => $this->redirectUri(),
            'scope' => 'read:user user:email',
            'state' => $state,
        ]);

        return redirect()->away(self::AUTH_ENDPOINT . '?' . $query);
    }

    public function callback(Request $request): RedirectResponse
    {
        $expectedState = (string) $request->session()->pull('github_oauth_state', '');
        $intent = (string) $request->session()->pull('github_oauth_intent', 'login');
        $expiresAt = (int) $request->session()->pull('github_oauth_expires_at', 0);

        $fallbackRoute = ($intent === 'link' && Auth::check()) ? 'profile.edit' : 'login';

        if (!self::isConfigured()) {
            return redirect()->route($fallbackRoute)
                ->withErrors(['github' => 'Login dengan GitHub belum dikonfigurasi pada server.']);
        }

        if ($request->filled('error')) {
            return redirect()->route($fallbackRoute)
                ->withErrors(['github' => 'Autentikasi GitHub dibatalkan atau ditolak.']);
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
                ->withErrors(['github' => 'Sesi verifikasi GitHub tidak valid atau telah kedaluwarsa. Silakan coba lagi.']);
        }

        try {
            $tokenResponse = Http::acceptJson()
                ->asForm()
                ->timeout(10)
                ->post(self::TOKEN_ENDPOINT, [
                    'client_id' => config('services.github.client_id'),
                    'client_secret' => config('services.github.client_secret'),
                    'code' => $code,
                    'redirect_uri' => $this->redirectUri(),
                ]);

            if (!$tokenResponse->successful() || filled($tokenResponse->json('error'))) {
                return redirect()->route($fallbackRoute)
                    ->withErrors(['github' => 'Gagal menukar token autentikasi dengan GitHub. Silakan coba lagi.']);
            }

            $accessToken = (string) $tokenResponse->json('access_token', '');
            if ($accessToken === '') {
                return redirect()->route($fallbackRoute)
                    ->withErrors(['github' => 'Token akses GitHub tidak diterima.']);
            }

            $githubHeaders = [
                'Accept' => 'application/vnd.github+json',
                'User-Agent' => 'SIBIMA-FASILKOM',
                'X-GitHub-Api-Version' => '2022-11-28',
            ];

            $profileResponse = Http::withToken($accessToken)
                ->withHeaders($githubHeaders)
                ->timeout(10)
                ->get(self::USER_ENDPOINT);

            if (!$profileResponse->successful()) {
                return redirect()->route($fallbackRoute)
                    ->withErrors(['github' => 'Gagal mengambil data profil dari GitHub.']);
            }

            $emailsResponse = Http::withToken($accessToken)
                ->withHeaders($githubHeaders)
                ->timeout(10)
                ->get(self::USER_EMAILS_ENDPOINT);

            if (!$emailsResponse->successful()) {
                return redirect()->route($fallbackRoute)
                    ->withErrors(['github' => 'Gagal mengambil daftar email terverifikasi dari GitHub.']);
            }

            $profile = $profileResponse->json();
            $emails = $emailsResponse->json();
        } catch (\Throwable $e) {
            return redirect()->route($fallbackRoute)
                ->withErrors(['github' => 'Koneksi ke layanan GitHub bermasalah. Silakan coba beberapa saat lagi.']);
        }

        if (!is_array($profile)) {
            $profile = [];
        }
        if (!is_array($emails)) {
            $emails = [];
        }

        $githubId = trim((string) ($profile['id'] ?? ''));
        $githubUsername = trim((string) ($profile['login'] ?? ''));
        $name = trim((string) ($profile['name'] ?? '')) ?: $githubUsername;
        $email = $this->resolveVerifiedEmail($emails);

        if ($githubId === '' || $email === '') {
            return redirect()->route($fallbackRoute)
                ->withErrors(['github' => 'Email GitHub Anda belum terverifikasi atau tidak valid untuk autentikasi SIBIMA.']);
        }

        // 1. Authenticated user linking their GitHub account from Profile
        if ($intent === 'link' && Auth::check()) {
            /** @var User $currentUser */
            $currentUser = Auth::user();

            if ($request->session()->has(ImpersonationController::SESSION_IMPERSONATOR_ID)) {
                return redirect()->route('profile.edit')
                    ->withErrors(['github' => 'Penautan akun GitHub dinonaktifkan selama mode Login As aktif.']);
            }

            $owner = User::where('github_id', $githubId)
                ->where('id', '!=', $currentUser->id)
                ->first();

            if ($owner) {
                return redirect()->route('profile.edit')
                    ->withErrors(['github' => 'Akun GitHub tersebut sudah tertaut ke pengguna SIBIMA lain.']);
            }

            $currentUser->update([
                'github_id' => $githubId,
                'github_email' => $email,
                'github_username' => $githubUsername !== '' ? $githubUsername : null,
            ]);

            ActivityLog::log('Tautkan GitHub', "Menautkan akun GitHub ({$email}) ke profil.", 'Auth');

            return redirect()->route('profile.edit')->with('status', 'github-linked');
        }

        // 2. Guest sign-in via GitHub (Pola A: match existing user by github_id or email)
        $user = User::where('github_id', $githubId)->first()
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

            if (empty($user->github_id)) {
                $conflict = User::where('github_id', $githubId)->where('id', '!=', $user->id)->exists();
                if ($conflict) {
                    return redirect()->route('login')->withErrors([
                        'github' => 'Akun GitHub ini sudah terhubung dengan akun SIBIMA lain.',
                    ]);
                }

                $user->github_id = $githubId;
            }

            $user->github_email = $email;
            if ($githubUsername !== '') {
                $user->github_username = $githubUsername;
            }
            $user->last_login_at = now();
            $user->save();

            Auth::login($user, true);
            $request->session()->regenerate();
            $request->session()->put('last_activity_at', now()->timestamp);

            ActivityLog::log('Login GitHub', "User masuk menggunakan akun GitHub ({$email}).", 'Auth');

            $intendedPath = parse_url((string) $request->session()->get('url.intended', ''), PHP_URL_PATH);
            if (in_array($intendedPath, ['/', '/dashboard'], true)) {
                $request->session()->forget('url.intended');
            }

            return redirect()->intended(route('portal.index', absolute: false));
        }

        // 3. Unregistered email: store verified GitHub identity briefly and auto-fill Register page
        $request->session()->forget('google_pending_registration');
        $request->session()->put('github_pending_registration', [
            'github_id' => $githubId,
            'email' => $email,
            'name' => $name,
            'username' => $githubUsername,
            'expires_at' => now()->addMinutes(15)->timestamp,
        ]);

        return redirect()->route('register')
            ->with('github_prefill_notice', 'Email GitHub Anda belum terdaftar di SIBIMA. Nama dan email telah diisi otomatis—silakan lengkapi Role dan NPM/NIDN Anda.');
    }

    public function unlink(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        if ($request->session()->has(ImpersonationController::SESSION_IMPERSONATOR_ID)) {
            return redirect()->route('profile.edit')
                ->withErrors(['github' => 'Pemutusan akun GitHub dinonaktifkan selama mode Login As aktif.']);
        }

        $oldGithubEmail = $user->github_email;
        $user->update([
            'github_id' => null,
            'github_email' => null,
            'github_username' => null,
        ]);

        ActivityLog::log('Putus Tautan GitHub', 'Memutus tautan akun GitHub' . ($oldGithubEmail ? " ({$oldGithubEmail})" : '') . '.', 'Auth');

        return redirect()->route('profile.edit')->with('status', 'github-unlinked');
    }

    /**
     * Pick the best verified email returned by GitHub's /user/emails endpoint.
     * Prefers primary non-noreply > any non-noreply > primary verified > first verified.
     */
    private function resolveVerifiedEmail(array $emails): string
    {
        $verified = [];

        foreach ($emails as $item) {
            if (!is_array($item)) {
                continue;
            }

            $isVerified = filter_var($item['verified'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $candidate = strtolower(trim((string) ($item['email'] ?? '')));

            if (!$isVerified || !filter_var($candidate, FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            $verified[] = [
                'email' => $candidate,
                'primary' => filter_var($item['primary'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'noreply' => str_ends_with($candidate, '@users.noreply.github.com'),
            ];
        }

        if ($verified === []) {
            return '';
        }

        foreach ($verified as $item) {
            if ($item['primary'] && !$item['noreply']) {
                return $item['email'];
            }
        }

        foreach ($verified as $item) {
            if (!$item['noreply']) {
                return $item['email'];
            }
        }

        foreach ($verified as $item) {
            if ($item['primary']) {
                return $item['email'];
            }
        }

        return $verified[0]['email'];
    }
}

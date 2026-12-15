<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\PhoneHelper;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Setting;
use App\Models\User;
use App\Models\WhatsappOtp;
use App\Services\WhatsAppService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class WhatsAppOtpController extends Controller
{
    public const PURPOSE_LOGIN = 'login';
    public const PURPOSE_RESET = 'reset_password';
    public const OTP_TTL_MINUTES = 5;
    public const RESEND_COOLDOWN_SECONDS = 60;
    public const MAX_ATTEMPTS = 5;
    public const MAX_HOURLY_OTPS = 5;
    public const SESSION_KEY = 'wa_otp_challenge';

    public function __construct(
        private readonly WhatsAppService $whatsApp
    ) {}

    public static function isAvailable(): bool
    {
        return filled(config('services.whatsapp.token'))
            && Setting::isWhatsAppEnabled()
            && !Setting::isWhatsAppCircuitTripped();
    }

    public function showLogin(Request $request): View
    {
        $challenge = $this->getActiveSessionChallenge($request, self::PURPOSE_LOGIN);

        return view('auth.whatsapp-otp', [
            'challenge' => $challenge,
            'waAvailable' => self::isAvailable(),
        ]);
    }

    public function showReset(Request $request): View|RedirectResponse
    {
        $challenge = $this->getActiveSessionChallenge($request, self::PURPOSE_RESET);

        if ($challenge === null) {
            return redirect()->route('password.request');
        }

        return view('auth.whatsapp-reset-password', [
            'challenge' => $challenge,
            'waAvailable' => self::isAvailable(),
        ]);
    }

    public function send(Request $request): RedirectResponse
    {
        $rules = [
            'purpose' => ['required', 'string', 'in:login,reset_password'],
            'identity' => ['required', 'string', 'max:120'],
        ];

        if (config('services.turnstile.secret_key') && !app()->environment('testing')) {
            $rules['cf-turnstile-response'] = ['required', new \App\Rules\Turnstile];
        }

        $validated = $request->validate($rules, [
            'identity.required' => 'Masukkan NPM, NIDN, Username, atau Email Anda.',
            'cf-turnstile-response.required' => 'Mohon selesaikan verifikasi keamanan Cloudflare Turnstile.',
        ]);

        $purpose = (string) $validated['purpose'];
        $identity = trim((string) $validated['identity']);

        if (!self::isAvailable()) {
            return back()->withInput($request->only('identity', 'purpose'))
                ->withErrors(['wa_otp' => 'Layanan OTP WhatsApp sedang tidak tersedia atau dinonaktifkan sementara.']);
        }

        $user = User::where('identifier', $identity)
            ->orWhere('username', $identity)
            ->orWhereRaw('LOWER(email) = ?', [strtolower($identity)])
            ->first();

        if (!$user) {
            return back()->withInput($request->only('identity', 'purpose'))
                ->withErrors(['identity' => 'Akun dengan NPM, NIDN, Username, atau Email tersebut tidak ditemukan.']);
        }

        if ($error = $this->checkUserEligibility($user)) {
            return back()->withInput($request->only('identity', 'purpose'))
                ->withErrors(['identity' => $error]);
        }

        $phone = PhoneHelper::formatForWhatsApp($user->phone_number);
        if (empty($phone) || strlen($phone) < 10) {
            return back()->withInput($request->only('identity', 'purpose'))
                ->withErrors(['identity' => 'Akun ini belum memiliki nomor WhatsApp yang valid. Silakan gunakan metode login lain atau hubungi Admin.']);
        }

        if ($rateError = $this->checkRateLimit($user, $purpose)) {
            return back()->withInput($request->only('identity', 'purpose'))
                ->withErrors(['identity' => $rateError]);
        }

        if (!$this->issueAndSendOtp($user, $purpose, $phone, $identity, $request)) {
            return back()->withInput($request->only('identity', 'purpose'))
                ->withErrors(['wa_otp' => 'Gagal mengirim kode OTP ke WhatsApp Anda. Silakan coba lagi beberapa saat lagi.']);
        }

        $targetRoute = $purpose === self::PURPOSE_RESET ? 'auth.whatsapp.reset' : 'auth.whatsapp.login';
        $maskedPhone = $this->maskPhoneNumber($phone);

        return redirect()->route($targetRoute)
            ->with('status', "Kode OTP 6 digit telah dikirim ke WhatsApp {$maskedPhone}. Berlaku " . self::OTP_TTL_MINUTES . ' menit.');
    }

    public function resend(Request $request): RedirectResponse
    {
        $challenge = $request->session()->get(self::SESSION_KEY);
        if (!is_array($challenge) || empty($challenge['user_id']) || empty($challenge['purpose'])) {
            return redirect()->route('login')
                ->withErrors(['wa_otp' => 'Sesi OTP tidak ditemukan. Silakan mulai ulang permintaan OTP.']);
        }

        $purpose = (string) $challenge['purpose'];
        $identity = (string) ($challenge['identity'] ?? '');
        $targetRoute = $purpose === self::PURPOSE_RESET ? 'auth.whatsapp.reset' : 'auth.whatsapp.login';

        if (!self::isAvailable()) {
            return redirect()->route($targetRoute)
                ->withErrors(['wa_otp' => 'Layanan OTP WhatsApp sedang tidak tersedia atau dinonaktifkan sementara.']);
        }

        $user = User::find((int) $challenge['user_id']);
        if (!$user || ($eligibilityError = $this->checkUserEligibility($user)) !== null) {
            $request->session()->forget(self::SESSION_KEY);
            return redirect()->route('login')
                ->withErrors(['wa_otp' => $eligibilityError ?? 'Akun tidak ditemukan atau tidak aktif.']);
        }

        $phone = PhoneHelper::formatForWhatsApp($user->phone_number);
        if (empty($phone) || strlen($phone) < 10) {
            $request->session()->forget(self::SESSION_KEY);
            return redirect()->route($targetRoute)
                ->withErrors(['wa_otp' => 'Nomor WhatsApp pada akun ini tidak valid.']);
        }

        if ($rateError = $this->checkRateLimit($user, $purpose)) {
            return redirect()->route($targetRoute)
                ->withErrors(['wa_otp' => $rateError]);
        }

        if (!$this->issueAndSendOtp($user, $purpose, $phone, $identity, $request)) {
            return redirect()->route($targetRoute)
                ->withErrors(['wa_otp' => 'Gagal mengirim ulang kode OTP. Silakan coba lagi.']);
        }

        $maskedPhone = $this->maskPhoneNumber($phone);

        return redirect()->route($targetRoute)
            ->with('status', "Kode OTP baru telah dikirim ulang ke WhatsApp {$maskedPhone}.");
    }

    public function cancel(Request $request): RedirectResponse
    {
        $challenge = $request->session()->pull(self::SESSION_KEY);
        $purpose = is_array($challenge) ? (string) ($challenge['purpose'] ?? self::PURPOSE_LOGIN) : self::PURPOSE_LOGIN;

        return redirect()->route($purpose === self::PURPOSE_RESET ? 'password.request' : 'auth.whatsapp.login');
    }

    public function verifyLogin(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ], [
            'code.required' => 'Masukkan 6 digit kode OTP.',
            'code.digits' => 'Kode OTP harus berupa 6 digit angka.',
        ]);

        $check = $this->validateOtpChallenge($request, self::PURPOSE_LOGIN, (string) $validated['code']);
        if (isset($check['error'])) {
            return redirect()->route('auth.whatsapp.login')
                ->withErrors(['code' => $check['error']]);
        }

        /** @var WhatsappOtp $otp */
        $otp = $check['otp'];
        /** @var User $user */
        $user = $check['user'];

        $consumed = WhatsappOtp::whereKey($otp->id)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);
        $request->session()->forget(self::SESSION_KEY);

        if ($consumed !== 1) {
            return redirect()->route('auth.whatsapp.login')
                ->withErrors(['code' => 'Kode OTP sudah digunakan. Silakan minta kode baru.']);
        }

        if ($error = $this->checkUserEligibility($user)) {
            return redirect()->route('login')->withErrors(['username' => $error]);
        }

        $user->last_login_at = now();
        $user->save();

        Auth::login($user, true);
        $request->session()->regenerate();
        $request->session()->put('last_activity_at', now()->timestamp);

        ActivityLog::log('Login OTP WhatsApp', 'User masuk menggunakan OTP WhatsApp.', 'Auth');

        $intendedPath = parse_url((string) $request->session()->get('url.intended', ''), PHP_URL_PATH);
        if (in_array($intendedPath, ['/', '/dashboard'], true)) {
            $request->session()->forget('url.intended');
        }

        return redirect()->intended(route('portal.index', absolute: false));
    }

    public function verifyReset(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ], [
            'code.required' => 'Masukkan 6 digit kode OTP.',
            'code.digits' => 'Kode OTP harus berupa 6 digit angka.',
        ]);

        $check = $this->validateOtpChallenge($request, self::PURPOSE_RESET, (string) $validated['code']);
        if (isset($check['error'])) {
            $route = $request->session()->has(self::SESSION_KEY) ? 'auth.whatsapp.reset' : 'password.request';
            return redirect()->route($route)->withErrors(['code' => $check['error']]);
        }

        /** @var WhatsappOtp $otp */
        $otp = $check['otp'];
        /** @var User $user */
        $user = $check['user'];

        $consumed = WhatsappOtp::whereKey($otp->id)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);
        $request->session()->forget(self::SESSION_KEY);

        if ($consumed !== 1) {
            return redirect()->route('password.request')
                ->withErrors(['code' => 'Kode OTP sudah digunakan. Silakan minta kode baru.']);
        }

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'remember_token' => Str::random(60),
        ])->save();

        try {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        } catch (\Throwable $e) {
        }

        event(new PasswordReset($user));

        ActivityLog::create([
            'user_id' => $user->id,
            'activity' => 'Reset Password WhatsApp',
            'description' => 'User mengatur ulang password melalui OTP WhatsApp.',
            'module' => 'Auth',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('login')
            ->with('status', 'Password berhasil diatur ulang melalui WhatsApp. Silakan masuk dengan password baru Anda.');
    }

    private function getActiveSessionChallenge(Request $request, string $expectedPurpose): ?array
    {
        $challenge = $request->session()->get(self::SESSION_KEY);
        if (!is_array($challenge)) {
            return null;
        }

        if (($challenge['purpose'] ?? null) !== $expectedPurpose) {
            return null;
        }

        $expiresAt = (int) ($challenge['expires_at'] ?? 0);
        if (($expiresAt + 600) < now()->timestamp) {
            $request->session()->forget(self::SESSION_KEY);
            return null;
        }

        return $challenge;
    }

    private function checkUserEligibility(User $user): ?string
    {
        if (Setting::isGuestMaintenanceLocked() && !in_array($user->role, ['admin', 'kaprodi'], true)) {
            return 'Sistem sedang dalam mode pemeliharaan. Hanya Admin dan Kaprodi yang dapat mengakses saat ini.';
        }

        if (!$user->is_active) {
            return 'Akun Anda belum aktif atau sedang menunggu validasi dari Admin.';
        }

        return null;
    }

    private function checkRateLimit(User $user, string $purpose): ?string
    {
        $latest = WhatsappOtp::where('user_id', $user->id)
            ->where('purpose', $purpose)
            ->latest('id')
            ->first();

        if ($latest && $latest->created_at) {
            $elapsed = now()->timestamp - $latest->created_at->timestamp;
            if ($elapsed < self::RESEND_COOLDOWN_SECONDS) {
                $remaining = self::RESEND_COOLDOWN_SECONDS - $elapsed;
                return "Mohon tunggu {$remaining} detik sebelum meminta kode OTP baru.";
            }
        }

        $hourlyCount = WhatsappOtp::where('user_id', $user->id)
            ->where('created_at', '>=', now()->subHour())
            ->count();

        if ($hourlyCount >= self::MAX_HOURLY_OTPS) {
            return 'Batas maksimal permintaan OTP per jam telah tercapai. Silakan coba lagi nanti.';
        }

        return null;
    }

    private function issueAndSendOtp(User $user, string $purpose, string $formattedPhone, string $identity, Request $request): bool
    {
        WhatsappOtp::where('user_id', $user->id)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiresAt = now()->addMinutes(self::OTP_TTL_MINUTES);

        $otp = WhatsappOtp::create([
            'user_id' => $user->id,
            'purpose' => $purpose,
            'code_hash' => Hash::make($code),
            'attempts' => 0,
            'expires_at' => $expiresAt,
            'ip_address' => $request->ip(),
        ]);

        $message = $purpose === self::PURPOSE_RESET
            ? "{Halo|Hai} *{$user->name}*,\n\nKode OTP untuk *Reset Password* akun SIBIMA Anda adalah: *{$code}*\n\nKode ini berlaku selama " . self::OTP_TTL_MINUTES . " menit.\nDemi keamanan, *JANGAN* bagikan kode ini kepada siapa pun termasuk pihak kampus atau admin."
            : "{Halo|Hai} *{$user->name}*,\n\nKode OTP untuk *Login* ke SIBIMA Anda adalah: *{$code}*\n\nKode ini berlaku selama " . self::OTP_TTL_MINUTES . " menit.\nDemi keamanan, *JANGAN* bagikan kode ini kepada siapa pun termasuk pihak kampus atau admin.";

        $sent = $this->whatsApp->sendMessage($formattedPhone, $message, 0);

        if (!$sent) {
            $otp->delete();
            return false;
        }

        $request->session()->put(self::SESSION_KEY, [
            'otp_id' => $otp->id,
            'user_id' => $user->id,
            'purpose' => $purpose,
            'masked_phone' => $this->maskPhoneNumber($formattedPhone),
            'identity' => $identity,
            'expires_at' => $expiresAt->timestamp,
            'resend_available_at' => now()->addSeconds(self::RESEND_COOLDOWN_SECONDS)->timestamp,
        ]);

        return true;
    }

    /**
     * @return array{otp: WhatsappOtp, user: User}|array{error: string}
     */
    private function validateOtpChallenge(Request $request, string $purpose, string $code): array
    {
        $challenge = $request->session()->get(self::SESSION_KEY);
        if (!is_array($challenge) || ($challenge['purpose'] ?? null) !== $purpose) {
            return ['error' => 'Sesi verifikasi OTP tidak ditemukan atau telah kedaluwarsa. Silakan minta kode baru.'];
        }

        $otp = WhatsappOtp::where('id', (int) ($challenge['otp_id'] ?? 0))
            ->where('user_id', (int) ($challenge['user_id'] ?? 0))
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->first();

        if (!$otp || !$otp->expires_at || $otp->expires_at->isPast()) {
            $request->session()->forget(self::SESSION_KEY);
            return ['error' => 'Kode OTP telah kedaluwarsa atau sudah tidak berlaku. Silakan kirim ulang kode baru.'];
        }

        if ($otp->attempts >= self::MAX_ATTEMPTS) {
            $otp->consumed_at = now();
            $otp->save();
            $request->session()->forget(self::SESSION_KEY);
            return ['error' => 'Batas percobaan OTP telah tercapai. Silakan minta kode OTP baru.'];
        }

        if (!Hash::check($code, $otp->code_hash)) {
            $otp->attempts = $otp->attempts + 1;

            if ($otp->attempts >= self::MAX_ATTEMPTS) {
                $otp->consumed_at = now();
                $otp->save();
                $request->session()->forget(self::SESSION_KEY);
                return ['error' => 'Kode OTP salah sebanyak ' . self::MAX_ATTEMPTS . ' kali. Silakan minta kode OTP baru.'];
            }

            $otp->save();
            $remaining = self::MAX_ATTEMPTS - $otp->attempts;
            return ['error' => "Kode OTP tidak sesuai. Sisa kesempatan: {$remaining} kali."];
        }

        $user = User::find($otp->user_id);
        if (!$user) {
            $request->session()->forget(self::SESSION_KEY);
            return ['error' => 'Akun pengguna tidak ditemukan.'];
        }

        return [
            'otp' => $otp,
            'user' => $user,
        ];
    }

    private function maskPhoneNumber(string $formattedPhone): string
    {
        $display = str_starts_with($formattedPhone, '62')
            ? '0' . substr($formattedPhone, 2)
            : $formattedPhone;

        $len = strlen($display);
        if ($len <= 6) {
            return str_repeat('•', max(0, $len - 2)) . substr($display, -2);
        }

        return substr($display, 0, 4) . str_repeat('•', $len - 7) . substr($display, -3);
    }
}

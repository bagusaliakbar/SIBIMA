<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use App\Models\ActivityLog;
use App\Models\User;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ];

        if (config('services.turnstile.secret_key') && ! app()->environment('testing')) {
            $rules['cf-turnstile-response'] = ['required', new \App\Rules\Turnstile];
        }

        return $rules;
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cf-turnstile-response.required' => 'Mohon selesaikan verifikasi keamanan Cloudflare Turnstile.',
        ];
    }

    private ?User $resolvedLoginUser = null;
    private bool $loginUserResolved = false;

    /**
     * Resolve target user across username, identifier, and email aliases once per request.
     */
    protected function resolveLoginUser(): ?User
    {
        if ($this->loginUserResolved) {
            return $this->resolvedLoginUser;
        }

        $loginInput = trim((string) $this->input('username', ''));
        $this->loginUserResolved = true;

        if ($loginInput === '') {
            return $this->resolvedLoginUser = null;
        }

        $lower = Str::lower($loginInput);

        return $this->resolvedLoginUser = User::where('username', $loginInput)
            ->orWhere('identifier', $loginInput)
            ->orWhereRaw('LOWER(email) = ?', [$lower])
            ->first();
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $password = (string) $this->input('password', '');
        $user = $this->resolveLoginUser();

        if ($user && ! $user->is_active) {
            RateLimiter::hit($this->throttleKey());
            RateLimiter::hit($this->accountThrottleKey(), 300);
            Auth::logout();

            throw ValidationException::withMessages([
                'username' => 'Akun Anda belum aktif. Silakan hubungi admin untuk validasi.',
            ]);
        }

        if (! $user || ! Hash::check($password, $user->password)) {
            RateLimiter::hit($this->throttleKey());
            RateLimiter::hit($this->accountThrottleKey(), 300);

            throw ValidationException::withMessages([
                'username' => 'Username, NPM, Email, atau password yang Anda masukkan tidak sesuai.',
            ]);
        }

        Auth::login($user, $this->boolean('remember'));

        RateLimiter::clear($this->throttleKey());
        RateLimiter::clear($this->accountThrottleKey());
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        $ipLimited = RateLimiter::tooManyAttempts($this->throttleKey(), 5);
        $accountLimited = RateLimiter::tooManyAttempts($this->accountThrottleKey(), 15);

        if (! $ipLimited && ! $accountLimited) {
            return;
        }

        event(new Lockout($this));

        ActivityLog::create([
            'user_id' => null,
            'activity' => 'Login Diblokir (Rate Limit)',
            'description' => "Terdeteksi percobaan login berulang untuk username: {$this->input('username')}",
            'module' => 'Auth',
            'ip_address' => $this->ip(),
            'user_agent' => $this->userAgent(),
        ]);

        $seconds = max(
            $ipLimited ? RateLimiter::availableIn($this->throttleKey()) : 0,
            $accountLimited ? RateLimiter::availableIn($this->accountThrottleKey()) : 0
        );

        throw ValidationException::withMessages([
            'username' => "Terlalu banyak percobaan masuk. Silakan coba lagi dalam {$seconds} detik.",
        ]);
    }

    /**
     * Normalize principal key across username/identifier/email aliases.
     */
    private function principalThrottleSubject(): string
    {
        $user = $this->resolveLoginUser();
        if ($user) {
            return 'user:' . $user->id;
        }

        return Str::transliterate(Str::lower($this->string('username')));
    }

    /**
     * Get the rate limiting throttle key for the request (per normalized account + IP).
     */
    public function throttleKey(): string
    {
        return $this->principalThrottleSubject() . '|' . $this->ip();
    }

    /**
     * Secondary account-level throttle key (protects against IP spoofing / distributed brute-force).
     */
    public function accountThrottleKey(): string
    {
        return 'login_account|' . $this->principalThrottleSubject();
    }
}


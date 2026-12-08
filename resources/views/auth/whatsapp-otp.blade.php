<x-guest-layout :split="true" max-width="400px">
    @section('title', 'Masuk dengan OTP WhatsApp')

    <!-- Clean Centered Brand Header -->
    <div class="text-center mb-6 sm:mb-7">
        <div class="inline-flex items-center justify-center mb-3">
            <img src="{{ asset('logo_unsub.png') }}" alt="Logo UNSUB" class="w-16 h-16 sm:w-20 sm:h-20 object-contain drop-shadow-xs">
        </div>
        <h1 class="auth-title text-2xl sm:text-3xl font-black tracking-tight">
            SIBIMA
        </h1>
        <p class="auth-subtitle text-xs sm:text-sm font-semibold mt-1">
            Masuk Cepat dengan OTP WhatsApp
        </p>
    </div>

    @if (!$challenge && session('status'))
        <div class="mb-4 p-3.5 rounded-xl bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60 text-xs font-semibold flex items-start gap-2.5">
            <svg class="w-4 h-4 shrink-0 mt-0.5 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    @if ($errors->has('wa_otp'))
        <div class="mb-4 p-3.5 rounded-xl bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60 text-xs font-semibold flex items-start gap-2.5">
            <svg class="w-4 h-4 shrink-0 mt-0.5 text-rose-600 dark:text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <span>{{ $errors->first('wa_otp') }}</span>
        </div>
    @endif

    @if (!$waAvailable)
        <div class="mb-4 p-3.5 rounded-xl bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60 text-xs font-semibold flex items-start gap-2.5">
            <svg class="w-4 h-4 shrink-0 mt-0.5 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
            </svg>
            <span>Layanan WhatsApp OTP sedang tidak aktif atau dalam jeda pemeliharaan. Silakan masuk menggunakan password atau akun terhubung lainnya.</span>
        </div>
    @endif

    @if (!$challenge)
        <form method="POST"
              action="{{ route('auth.whatsapp.send') }}"
              class="space-y-4 sm:space-y-5"
              x-data="{
                  turnstileReady: {{ config('services.turnstile.site_key') ? 'false' : 'true' }},
                  turnstileStatus: '{{ config('services.turnstile.site_key') ? 'verifying' : 'verified' }}'
              }"
              @turnstile-change="turnstileReady = $event.detail.ready; turnstileStatus = $event.detail.status">
            @csrf
            <input type="hidden" name="purpose" value="login">

            <div>
                <label for="identity" class="auth-label block text-xs sm:text-sm font-bold uppercase tracking-wider mb-2">
                    NPM / NIDN / Username / Email
                </label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-500 dark:text-slate-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                        </svg>
                    </div>
                    <input id="identity" type="text" name="identity" value="{{ old('identity') }}" required autofocus
                           class="auth-input block w-full pl-11 pr-4 py-3 sm:py-3.5 rounded-xl text-sm sm:text-base font-medium transition-all duration-200"
                           placeholder="Masukkan NPM, NIDN, Username, atau Email">
                </div>
                <x-input-error :messages="$errors->get('identity')" class="mt-1" />
                <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">
                    Kode OTP 6 digit akan dikirim langsung ke nomor WhatsApp yang terdaftar di profil akun Anda.
                </p>
            </div>

            <x-turnstile-widget action="wa_otp_login" />

            <button type="submit"
                    :disabled="!turnstileReady || {{ $waAvailable ? 'false' : 'true' }}"
                    class="w-full py-3.5 sm:py-4 px-6 rounded-xl bg-orange-600 hover:bg-orange-700 active:bg-orange-800 disabled:opacity-60 disabled:cursor-not-allowed text-white text-sm sm:text-base font-bold tracking-wide shadow-lg shadow-orange-600/25 transition-all duration-200 flex items-center justify-center gap-2 cursor-pointer">
                <template x-if="!turnstileReady && turnstileStatus === 'verifying'">
                    <span>Menyiapkan Keamanan...</span>
                </template>
                <template x-if="turnstileReady || turnstileStatus !== 'verifying'">
                    <span class="inline-flex items-center gap-2">
                        <span>Kirim Kode OTP</span>
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path>
                        </svg>
                    </span>
                </template>
            </button>
        </form>
    @else
        @php
            $initialRemaining = max(0, (int) (($challenge['resend_available_at'] ?? 0) - now()->timestamp));
        @endphp

        @if (session('status'))
            <div class="mb-4 p-3.5 rounded-xl bg-emerald-50 text-emerald-900 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-200 dark:border-emerald-800/60 text-xs flex items-start gap-2.5">
                <svg class="w-4 h-4 shrink-0 mt-0.5 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <div class="space-y-0.5">
                    <p class="font-bold">{{ session('status') }}</p>
                    <p class="text-[11px] opacity-90">Masukkan 6 digit kode verifikasi yang dikirim ke WhatsApp Anda.</p>
                </div>
            </div>
        @else
            <div class="mb-4 p-3.5 rounded-xl bg-blue-50 text-blue-900 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-200 dark:border-blue-800/60 text-xs flex items-start gap-2.5">
                <svg class="w-4 h-4 shrink-0 mt-0.5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <div class="space-y-0.5">
                    <p class="font-bold">OTP Dikirim ke {{ $challenge['masked_phone'] ?? 'WhatsApp Anda' }}</p>
                    <p class="text-[11px] opacity-90">Masukkan 6 digit kode verifikasi yang dikirim ke WhatsApp Anda.</p>
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('auth.whatsapp.verify-login') }}" class="space-y-4">
            @csrf

            <div>
                <label for="code" class="auth-label block text-xs sm:text-sm font-bold uppercase tracking-wider mb-2">
                    Kode OTP (6 Digit)
                </label>
                <input id="code" type="text" name="code" inputmode="numeric" pattern="[0-9]*" maxlength="6" required autofocus autocomplete="one-time-code"
                       class="auth-input block w-full px-4 py-3.5 rounded-xl text-center text-lg sm:text-xl font-mono font-bold tracking-[0.35em] transition-all duration-200"
                       placeholder="••••••">
                <x-input-error :messages="$errors->get('code')" class="mt-1" />
            </div>

            <button type="submit"
                    class="w-full py-3.5 px-6 rounded-xl bg-orange-600 hover:bg-orange-700 active:bg-orange-800 text-white text-sm sm:text-base font-bold tracking-wide shadow-lg shadow-orange-600/25 transition-all duration-200 flex items-center justify-center gap-2 cursor-pointer">
                <span>Verifikasi &amp; Masuk</span>
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                </svg>
            </button>
        </form>

        <div class="mt-4 flex items-center justify-between gap-2 text-xs"
             x-data="{
                 seconds: {{ $initialRemaining }},
                 init() {
                     if (this.seconds > 0) {
                         const timer = setInterval(() => {
                             if (this.seconds > 0) { this.seconds--; } else { clearInterval(timer); }
                         }, 1000);
                     }
                 }
             }">
            <form method="POST" action="{{ route('auth.whatsapp.resend') }}">
                @csrf
                <button type="submit"
                        :disabled="seconds > 0"
                        class="font-bold text-orange-600 hover:text-orange-700 dark:text-orange-400 dark:hover:text-orange-300 disabled:text-slate-400 dark:disabled:text-slate-500 disabled:cursor-not-allowed transition-colors cursor-pointer">
                    <span x-show="seconds === 0">Kirim Ulang OTP</span>
                    <span x-show="seconds > 0" x-cloak x-text="'Kirim ulang dalam ' + seconds + 'd'"></span>
                </button>
            </form>

            <form method="POST" action="{{ route('auth.whatsapp.cancel') }}">
                @csrf
                <button type="submit"
                        class="font-semibold text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200 transition-colors cursor-pointer">
                    Ganti Akun
                </button>
            </form>
        </div>
    @endif

    <div class="auth-footer-border pt-5 mt-6 border-t text-center">
        <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-bold text-slate-600 hover:text-orange-600 dark:text-slate-300 dark:hover:text-orange-400 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
            <span>Kembali ke Login Password</span>
        </a>
    </div>
</x-guest-layout>

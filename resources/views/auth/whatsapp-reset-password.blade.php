<x-guest-layout :split="true" max-width="420px">
    @section('title', 'Reset Password via WhatsApp')

    @php
        $initialRemaining = max(0, (int) (($challenge['resend_available_at'] ?? 0) - now()->timestamp));
    @endphp

    <!-- Clean Centered Brand Header -->
    <div class="text-center mb-6">
        <div class="inline-flex items-center justify-center mb-3">
            <img src="{{ asset('logo_unsub.png') }}" alt="Logo UNSUB" class="w-16 h-16 sm:w-20 sm:h-20 object-contain drop-shadow-xs">
        </div>
        <h1 class="auth-title text-2xl sm:text-3xl font-black tracking-tight">
            SIBIMA
        </h1>
        <p class="auth-subtitle text-xs sm:text-sm font-semibold mt-1">
            Atur Ulang Password dengan OTP WhatsApp
        </p>
    </div>

    @if ($errors->has('wa_otp'))
        <div class="mb-4 p-3.5 rounded-xl bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60 text-xs font-semibold flex items-start gap-2.5">
            <svg class="w-4 h-4 shrink-0 mt-0.5 text-rose-600 dark:text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <span>{{ $errors->first('wa_otp') }}</span>
        </div>
    @endif

    @if (session('status'))
        <div class="mb-4 p-3.5 rounded-xl bg-emerald-50 text-emerald-900 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-200 dark:border-emerald-800/60 text-xs flex items-start gap-2.5">
            <svg class="w-4 h-4 shrink-0 mt-0.5 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <div class="space-y-0.5">
                <p class="font-bold">{{ session('status') }}</p>
                <p class="text-[11px] opacity-90">Masukkan kode OTP 6 digit lalu buat password baru Anda.</p>
            </div>
        </div>
    @else
        <div class="mb-4 p-3.5 rounded-xl bg-blue-50 text-blue-900 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-200 dark:border-blue-800/60 text-xs flex items-start gap-2.5">
            <svg class="w-4 h-4 shrink-0 mt-0.5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <div class="space-y-0.5">
                <p class="font-bold">OTP Reset Password Dikirim ke {{ $challenge['masked_phone'] ?? 'WhatsApp Anda' }}</p>
                <p class="text-[11px] opacity-90">Masukkan kode OTP 6 digit lalu buat password baru Anda.</p>
            </div>
        </div>
    @endif

    <form method="POST"
          action="{{ route('auth.whatsapp.verify-reset') }}"
          class="space-y-4"
          x-data="{ showPassword: false, showPasswordConfirm: false }">
        @csrf

        <div>
            <label for="code" class="auth-label block text-xs sm:text-sm font-bold uppercase tracking-wider mb-1.5">
                Kode OTP (6 Digit)
            </label>
            <input id="code" type="text" name="code" inputmode="numeric" pattern="[0-9]*" maxlength="6" required autofocus autocomplete="one-time-code"
                   class="auth-input block w-full px-4 py-3 rounded-xl text-center text-lg font-mono font-bold tracking-[0.35em] transition-all duration-200"
                   placeholder="••••••">
            <x-input-error :messages="$errors->get('code')" class="mt-1" />
        </div>

        <div>
            <label for="password" class="auth-label block text-xs sm:text-sm font-bold uppercase tracking-wider mb-1.5">
                Password Baru
            </label>
            <div class="relative">
                <input id="password" :type="showPassword ? 'text' : 'password'" name="password" required autocomplete="new-password"
                       class="auth-input block w-full pl-4 pr-11 py-3 rounded-xl text-sm font-medium transition-all duration-200"
                       placeholder="Minimal 8 karakter">
                <button type="button" @click="showPassword = !showPassword"
                        :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                        class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-500 dark:text-slate-400 hover:text-orange-600 dark:hover:text-orange-400 transition-colors cursor-pointer">
                    <svg x-show="!showPassword" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                    <svg x-show="showPassword" x-cloak class="w-4 h-4 text-orange-600 dark:text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                    </svg>
                </button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-1" />
        </div>

        <div>
            <label for="password_confirmation" class="auth-label block text-xs sm:text-sm font-bold uppercase tracking-wider mb-1.5">
                Konfirmasi Password Baru
            </label>
            <div class="relative">
                <input id="password_confirmation" :type="showPasswordConfirm ? 'text' : 'password'" name="password_confirmation" required autocomplete="new-password"
                       class="auth-input block w-full pl-4 pr-11 py-3 rounded-xl text-sm font-medium transition-all duration-200"
                       placeholder="Ulangi password baru">
                <button type="button" @click="showPasswordConfirm = !showPasswordConfirm"
                        :aria-label="showPasswordConfirm ? 'Sembunyikan konfirmasi password' : 'Tampilkan konfirmasi password'"
                        class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-500 dark:text-slate-400 hover:text-orange-600 dark:hover:text-orange-400 transition-colors cursor-pointer">
                    <svg x-show="!showPasswordConfirm" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                    <svg x-show="showPasswordConfirm" x-cloak class="w-4 h-4 text-orange-600 dark:text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                    </svg>
                </button>
            </div>
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1" />
        </div>

        <button type="submit"
                class="w-full py-3.5 px-6 rounded-xl bg-orange-600 hover:bg-orange-700 active:bg-orange-800 text-white text-sm font-bold tracking-wide shadow-lg shadow-orange-600/25 transition-all duration-200 flex items-center justify-center gap-2 cursor-pointer">
            <span>Simpan Password Baru</span>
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
                Ganti Metode / Akun
            </button>
        </form>
    </div>

    <div class="auth-footer-border pt-5 mt-6 border-t text-center">
        <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-bold text-slate-600 hover:text-orange-600 dark:text-slate-300 dark:hover:text-orange-400 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
            <span>Kembali ke Halaman Login</span>
        </a>
    </div>
</x-guest-layout>

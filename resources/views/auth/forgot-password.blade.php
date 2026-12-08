<x-guest-layout :split="true" max-width="420px">
    @section('title', 'Lupa Password')

    @php
        $waAvailable = \App\Http\Controllers\Auth\WhatsAppOtpController::isAvailable();
        $defaultMethod = ($waAvailable && !$errors->has('email') && !old('email')) ? 'whatsapp' : 'email';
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
            Pemulihan Password Akun
        </p>
    </div>

    @if (session('status'))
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

    <div x-data="{ method: '{{ $defaultMethod }}' }" class="space-y-4">
        @if ($waAvailable)
            <div class="grid grid-cols-2 gap-1.5 p-1 rounded-xl bg-slate-100 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700/80">
                <button type="button"
                        @click="method = 'whatsapp'"
                        :class="method === 'whatsapp'
                            ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-white shadow-xs font-bold'
                            : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-200 font-semibold'"
                        class="py-2 px-3 rounded-lg text-xs transition-all cursor-pointer flex items-center justify-center gap-1.5">
                    <svg class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                    </svg>
                    <span>OTP WhatsApp</span>
                </button>
                <button type="button"
                        @click="method = 'email'"
                        :class="method === 'email'
                            ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-white shadow-xs font-bold'
                            : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-200 font-semibold'"
                        class="py-2 px-3 rounded-lg text-xs transition-all cursor-pointer flex items-center justify-center gap-1.5">
                    <svg class="w-3.5 h-3.5 text-orange-600 dark:text-orange-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                    </svg>
                    <span>Tautan Email</span>
                </button>
            </div>

            <!-- Form 1: OTP WhatsApp -->
            <form x-show="method === 'whatsapp'"
                  method="POST"
                  action="{{ route('auth.whatsapp.send') }}"
                  class="space-y-4"
                  x-data="{
                      turnstileReady: {{ config('services.turnstile.site_key') ? 'false' : 'true' }},
                      turnstileStatus: '{{ config('services.turnstile.site_key') ? 'verifying' : 'verified' }}'
                  }"
                  @turnstile-change="turnstileReady = $event.detail.ready; turnstileStatus = $event.detail.status">
                @csrf
                <input type="hidden" name="purpose" value="reset_password">

                <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                    Masukkan NPM, NIDN, Username, atau Email Anda. Kode OTP 6 digit untuk mengatur ulang password akan dikirim ke WhatsApp yang terdaftar di akun Anda.
                </p>

                <div>
                    <label for="identity" class="auth-label block text-xs sm:text-sm font-bold uppercase tracking-wider mb-2">
                        NPM / NIDN / Username / Email
                    </label>
                    <input id="identity" type="text" name="identity" value="{{ old('identity') }}" required
                           class="auth-input block w-full px-4 py-3 rounded-xl text-sm font-medium transition-all duration-200"
                           placeholder="Masukkan NPM, NIDN, Username, atau Email">
                    <x-input-error :messages="$errors->get('identity')" class="mt-1" />
                </div>

                <x-turnstile-widget action="wa_otp_reset" />

                <button type="submit"
                        :disabled="!turnstileReady"
                        class="w-full py-3.5 px-6 rounded-xl bg-orange-600 hover:bg-orange-700 active:bg-orange-800 disabled:opacity-60 disabled:cursor-not-allowed text-white text-sm font-bold tracking-wide shadow-lg shadow-orange-600/25 transition-all duration-200 flex items-center justify-center gap-2 cursor-pointer">
                    <span>Kirim Kode OTP ke WhatsApp</span>
                </button>
            </form>
        @endif

        <!-- Form 2: Tautan Email -->
        <form x-show="method === 'email'" x-cloak method="POST" action="{{ route('password.email') }}" class="space-y-4">
            @csrf

            <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                Lupa kata sandi Anda? Masukkan alamat email akun SIBIMA Anda dan kami akan mengirimkan tautan pengaturan ulang kata sandi melalui email.
            </p>

            <div>
                <label for="email" class="auth-label block text-xs sm:text-sm font-bold uppercase tracking-wider mb-2">
                    Alamat Email
                </label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required
                       class="auth-input block w-full px-4 py-3 rounded-xl text-sm font-medium transition-all duration-200"
                       placeholder="nama@email.com">
                <x-input-error :messages="$errors->get('email')" class="mt-1" />
            </div>

            <button type="submit"
                    class="w-full py-3.5 px-6 rounded-xl bg-orange-600 hover:bg-orange-700 active:bg-orange-800 text-white text-sm font-bold tracking-wide shadow-lg shadow-orange-600/25 transition-all duration-200 flex items-center justify-center gap-2 cursor-pointer">
                <span>Kirim Tautan Atur Ulang Kata Sandi</span>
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

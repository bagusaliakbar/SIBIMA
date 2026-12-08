<x-guest-layout :split="true" max-width="400px">
    @section('title', 'Masuk Akun')

    <!-- Clean Centered Brand Header -->
    <div class="text-center mb-6 sm:mb-8">
        <div class="inline-flex items-center justify-center mb-3">
            <img src="{{ asset('logo_unsub.png') }}" alt="Logo UNSUB" class="w-16 h-16 sm:w-20 sm:h-20 object-contain drop-shadow-xs">
        </div>
        <h1 class="auth-title text-2xl sm:text-3xl font-black tracking-tight">
            SIBIMA
        </h1>
        <p class="auth-subtitle text-xs sm:text-sm font-semibold mt-1">
            Fakultas Ilmu Komputer &bull; Universitas Subang
        </p>
    </div>

    @php
        $loginMaintenance = \App\Models\Setting::getMaintenanceConfig();
        $isGuestLockedBypass = \App\Models\Setting::isGuestMaintenanceLocked($loginMaintenance);
        $isLoginBannerMode = !empty($loginMaintenance['enabled']) && ($loginMaintenance['mode'] ?? 'banner') === 'banner';
        $loginEndsAtIso = \App\Models\Setting::resolveMaintenanceEndsAt($loginMaintenance) ?? '';
    @endphp

    <!-- Maintenance Bypass Notice (Only visible to Admin/Kaprodi entering via Secret URL) -->
    @if($isGuestLockedBypass)
        <div class="mb-4 p-3.5 rounded-xl bg-blue-50 text-blue-900 border border-blue-200 dark:bg-blue-950/50 dark:text-blue-200 dark:border-blue-800/60 text-xs flex items-start gap-2.5">
            <svg class="w-4 h-4 shrink-0 mt-0.5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path>
            </svg>
            <div class="space-y-0.5">
                <p class="font-bold">Jalur Akses Khusus Pengelola</p>
                <p class="text-[11px] opacity-90">Mode pemeliharaan publik sedang aktif. Masuk menggunakan akun <strong>Admin</strong> atau <strong>Kaprodi</strong>.</p>
            </div>
        </div>
    @elseif($isLoginBannerMode)
        <div class="mb-4 p-3.5 rounded-xl bg-amber-50 text-amber-950 border border-amber-200 dark:bg-amber-950/50 dark:text-amber-200 dark:border-amber-800/60 text-xs flex items-start gap-2.5"
             x-data="{
                 targetMs: @js($loginEndsAtIso) ? new Date(@js($loginEndsAtIso)).getTime() : null,
                 countdown: '',
                 tick() {
                     if (!this.targetMs || isNaN(this.targetMs)) return;
                     const diff = this.targetMs - Date.now();
                     if (diff <= 0) { this.countdown = ''; return; }
                     const sec = Math.floor(diff / 1000);
                     const d = Math.floor(sec / 86400);
                     const h = Math.floor((sec % 86400) / 3600);
                     const m = Math.floor((sec % 3600) / 60);
                     const s = sec % 60;
                     const pad = n => String(n).padStart(2, '0');
                     this.countdown = (d > 0 ? d + 'h ' : '') + pad(h) + ':' + pad(m) + ':' + pad(s);
                 },
                 init() {
                     if (this.targetMs) { this.tick(); setInterval(() => this.tick(), 1000); }
                 }
             }">
            <svg class="w-4 h-4 shrink-0 mt-0.5 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
            </svg>
            <div class="space-y-1 min-w-0 flex-1">
                <div class="flex items-center justify-between gap-2 flex-wrap">
                    <p class="font-bold">{{ $loginMaintenance['title'] }}</p>
                    <template x-if="countdown">
                        <span class="px-2 py-0.5 rounded bg-orange-600 text-white text-[10px] font-bold tabular-nums" x-text="countdown"></span>
                    </template>
                </div>
                <p class="text-[11px] opacity-90 leading-relaxed">{{ $loginMaintenance['message'] }}</p>
            </div>
        </div>
    @endif

    <!-- Session Status / Idle Expiry Alert -->
    @if (session('status'))
        <div class="mb-4 p-3.5 rounded-xl bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60 text-xs font-semibold flex items-start gap-2.5">
            <svg class="w-4 h-4 shrink-0 mt-0.5 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <span>{{ session('status') }}</span>
        </div>
    @elseif (request()->boolean('expired'))
        <div class="mb-4 p-3.5 rounded-xl bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60 text-xs font-semibold flex items-start gap-2.5">
            <svg class="w-4 h-4 shrink-0 mt-0.5 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <span>Sesi Anda telah berakhir karena tidak ada aktivitas selama {{ (int) config('session.idle_timeout', 60) }} menit. Silakan login kembali.</span>
        </div>
    @endif

    @if ($errors->has('google') || $errors->has('github'))
        <div class="mb-4 p-3.5 rounded-xl bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60 text-xs font-semibold flex items-start gap-2.5">
            <svg class="w-4 h-4 shrink-0 mt-0.5 text-rose-600 dark:text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <span>{{ $errors->first('google') ?: $errors->first('github') }}</span>
        </div>
    @endif

    <form method="POST"
          action="{{ route('login') }}"
          class="space-y-4 sm:space-y-5"
          x-data="{
              showPassword: false,
              turnstileReady: {{ config('services.turnstile.site_key') ? 'false' : 'true' }},
              turnstileStatus: '{{ config('services.turnstile.site_key') ? 'verifying' : 'verified' }}'
          }"
          @turnstile-change="turnstileReady = $event.detail.ready; turnstileStatus = $event.detail.status">
        @csrf

        <!-- Username / NPM / NIDN -->
        <div>
            <label for="username" class="auth-label block text-xs sm:text-sm font-bold uppercase tracking-wider mb-2">
                Username / NPM / NIDN
            </label>
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-500 dark:text-slate-400">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                    </svg>
                </div>
                <input id="username" type="text" name="username" value="{{ old('username') }}" required autofocus autocomplete="username" 
                    class="auth-input block w-full pl-11 pr-4 py-3 sm:py-3.5 rounded-xl text-sm sm:text-base font-medium transition-all duration-200" 
                    placeholder="Masukkan NPM, NIDN, atau Username">
            </div>
            <x-input-error :messages="$errors->get('username')" class="mt-1" />
        </div>

        <!-- Password -->
        <div>
            <div class="flex justify-between items-center mb-2">
                <label for="password" class="auth-label block text-xs sm:text-sm font-bold uppercase tracking-wider">
                    Password
                </label>
                @unless($isGuestLockedBypass)
                    <a href="{{ route('password.request') }}"
                       class="text-xs font-semibold text-orange-600 hover:text-orange-700 dark:text-orange-400 dark:hover:text-orange-300 transition-colors">
                        Lupa password?
                    </a>
                @endunless
            </div>
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-500 dark:text-slate-400">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                    </svg>
                </div>
                <input id="password" :type="showPassword ? 'text' : 'password'" name="password" required autocomplete="current-password" 
                    class="auth-input block w-full pl-11 pr-12 py-3 sm:py-3.5 rounded-xl text-sm sm:text-base font-medium transition-all duration-200" 
                    placeholder="Masukkan password Anda">
                
                <!-- Toggle Password Button -->
                <button type="button" @click="showPassword = !showPassword" 
                        :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                        :aria-pressed="showPassword"
                        class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-500 dark:text-slate-400 hover:text-orange-600 dark:hover:text-orange-400 transition-colors focus:outline-none cursor-pointer"
                        title="Tampilkan / Sembunyikan Password">
                    <svg x-show="!showPassword" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                    <svg x-show="showPassword" x-cloak class="w-5 h-5 text-orange-600 dark:text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                    </svg>
                </button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-1" />
        </div>

        <!-- Remember Me Checkbox -->
        <div class="flex items-center justify-between text-xs sm:text-sm pt-0.5">
            <label for="remember_me" class="inline-flex items-center gap-2 cursor-pointer select-none">
                <input id="remember_me" type="checkbox" name="remember" 
                       class="w-4 h-4 rounded border-slate-300 dark:border-slate-600 text-orange-600 focus:ring-orange-500/20 bg-slate-50 dark:bg-slate-800 transition-all cursor-pointer">
                <span class="auth-label font-medium">Ingat saya</span>
            </label>
        </div>

        <!-- Cloudflare Turnstile Verification (Interaction-Only + Custom Security Bar) -->
        <x-turnstile-widget action="login" />

        <!-- Submit Button -->
        <div class="pt-1.5 sm:pt-2">
            <button type="submit"
                :disabled="!turnstileReady"
                class="w-full py-3.5 sm:py-4 px-6 rounded-xl bg-orange-600 hover:bg-orange-700 active:bg-orange-800 disabled:opacity-60 disabled:cursor-not-allowed text-white text-sm sm:text-base font-bold tracking-wide shadow-lg shadow-orange-600/25 hover:shadow-orange-600/35 transition-all duration-200 flex items-center justify-center gap-2 cursor-pointer">
                <template x-if="!turnstileReady && turnstileStatus === 'verifying'">
                    <span class="inline-flex items-center gap-2">
                        <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-80" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span>Menyiapkan Keamanan...</span>
                    </span>
                </template>
                <template x-if="turnstileReady || turnstileStatus !== 'verifying'">
                    <span class="inline-flex items-center gap-2">
                        <span>Masuk ke Dashboard</span>
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path>
                        </svg>
                    </span>
                </template>
            </button>
        </div>

        @php
            $hasGoogleAuth = \App\Http\Controllers\Auth\GoogleAuthController::isConfigured();
            $hasGithubAuth = \App\Http\Controllers\Auth\GithubAuthController::isConfigured();
            $hasWhatsappOtp = \App\Http\Controllers\Auth\WhatsAppOtpController::isAvailable();
            $hasBothOAuth = $hasGoogleAuth && $hasGithubAuth;
            $hasServerAlternative = $hasGoogleAuth || $hasGithubAuth || $hasWhatsappOtp;
        @endphp

        @unless($isGuestLockedBypass)
            <div x-data="sibimaPasskeyLogin()" class="space-y-2.5">
                <div class="relative flex items-center py-1"
                     @if(!$hasServerAlternative) x-show="passkeySupported" x-cloak @endif>
                    <div class="grow border-t border-slate-200 dark:border-slate-700/80"></div>
                    <span class="shrink mx-3 text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">atau</span>
                    <div class="grow border-t border-slate-200 dark:border-slate-700/80"></div>
                </div>

                <div x-show="passkeyError" x-cloak
                     class="p-3 rounded-xl bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60 text-xs font-semibold flex items-start gap-2">
                    <svg class="w-4 h-4 shrink-0 mt-0.5 text-rose-600 dark:text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <span x-text="passkeyError"></span>
                </div>

                @if($hasGoogleAuth || $hasGithubAuth)
                    <div class="grid gap-3 {{ $hasBothOAuth ? 'grid-cols-1 sm:grid-cols-2' : 'grid-cols-1' }}">
                        @if($hasGoogleAuth)
                            <a href="{{ route('auth.google.redirect') }}"
                               class="w-full py-3 px-4 rounded-xl bg-white hover:bg-slate-50 dark:bg-slate-900 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-sm font-bold shadow-xs transition-all duration-150 flex items-center justify-center gap-2.5">
                                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                                    <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z"/>
                                    <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24Z"/>
                                    <path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14Z"/>
                                    <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96Z"/>
                                </svg>
                                <span>{{ $hasBothOAuth ? 'Google' : 'Masuk dengan Google' }}</span>
                            </a>
                        @endif

                        @if($hasGithubAuth)
                            <a href="{{ route('auth.github.redirect') }}"
                               class="w-full py-3 px-4 rounded-xl bg-white hover:bg-slate-50 dark:bg-slate-900 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-sm font-bold shadow-xs transition-all duration-150 flex items-center justify-center gap-2.5">
                                <svg class="w-4 h-4 shrink-0 text-slate-800 dark:text-slate-100" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" clip-rule="evenodd" d="M12 2C6.477 2 2 6.484 2 12.017c0 4.425 2.865 8.18 6.839 9.504.5.092.682-.217.682-.483 0-.237-.008-.868-.013-1.703-2.782.605-3.369-1.343-3.369-1.343-.454-1.158-1.11-1.466-1.11-1.466-.908-.62.069-.608.069-.608 1.003.07 1.53 1.032 1.53 1.032.892 1.53 2.341 1.088 2.91.832.092-.647.35-1.088.636-1.338-2.22-.253-4.555-1.113-4.555-4.951 0-1.093.39-1.988 1.029-2.688-.103-.253-.446-1.272.098-2.65 0 0 .84-.27 2.75 1.026A9.564 9.564 0 0112 6.844c.85.004 1.705.115 2.504.337 1.909-1.296 2.747-1.027 2.747-1.027.546 1.379.202 2.398.1 2.651.64.7 1.028 1.595 1.028 2.688 0 3.848-2.339 4.695-4.566 4.943.359.309.678.92.678 1.855 0 1.338-.012 2.419-.012 2.747 0 .268.18.58.688.482A10.019 10.019 0 0022 12.017C22 6.484 17.522 2 12 2z"/>
                                </svg>
                                <span>{{ $hasBothOAuth ? 'GitHub' : 'Masuk dengan GitHub' }}</span>
                            </a>
                        @endif
                    </div>
                @endif

                @if($hasWhatsappOtp)
                    <a href="{{ route('auth.whatsapp.login') }}"
                       class="w-full py-3 px-4 rounded-xl bg-white hover:bg-slate-50 dark:bg-slate-900 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-sm font-bold shadow-xs transition-all duration-150 flex items-center justify-center gap-2.5">
                        <svg class="w-4 h-4 shrink-0 text-[#25D366]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M12.031 2C6.498 2 2 6.498 2 12.031c0 1.768.462 3.494 1.339 5.012L2 22l5.091-1.335a10.005 10.005 0 004.94 1.304h.004c5.532 0 10.03-4.498 10.03-10.031C22.065 6.498 17.563 2 12.031 2zm5.854 14.236c-.249.7-1.453 1.339-2.01 1.422-.512.076-1.178.108-1.901-.121-.438-.139-1.001-.325-1.724-.637-3.035-1.31-5.017-4.374-5.169-4.576-.151-.202-1.233-1.64-1.233-3.128 0-1.488.779-2.219 1.056-2.522.277-.303.605-.378.807-.378.202 0 .403.002.58.01.186.009.435-.071.681.519.252.605.857 2.093.933 2.244.075.151.126.328.025.53-.101.202-.151.328-.302.504-.151.176-.318.394-.454.529-.151.151-.309.315-.133.618.177.303.785 1.294 1.685 2.097 1.158 1.032 2.134 1.352 2.437 1.503.303.151.479.126.655-.076.176-.202.756-.882.958-1.185.202-.303.403-.252.681-.151.277.101 1.765.832 2.068.983.303.151.504.227.58.353.075.126.075.731-.174 1.431z"/>
                        </svg>
                        <span>Masuk dengan OTP WhatsApp</span>
                    </a>
                @endif

                <button type="button"
                        x-show="passkeySupported"
                        x-cloak
                        @click="loginWithPasskey()"
                        :disabled="passkeyLoading"
                        class="w-full py-3 px-4 rounded-xl bg-white hover:bg-slate-50 dark:bg-slate-900 dark:hover:bg-slate-800 disabled:opacity-60 disabled:cursor-not-allowed text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-sm font-bold shadow-xs transition-all duration-150 flex items-center justify-center gap-2.5 cursor-pointer">
                    <svg x-show="!passkeyLoading" class="w-4 h-4 shrink-0 text-orange-600 dark:text-orange-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 008 4.07M3 15.364c.64-1.319 1-2.8 1-4.364 0-1.457.39-2.823 1.07-4" />
                    </svg>
                    <svg x-show="passkeyLoading" x-cloak class="w-4 h-4 shrink-0 animate-spin text-orange-600 dark:text-orange-400" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-80" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span x-text="passkeyLoading ? 'Menunggu Verifikasi Perangkat...' : 'Masuk dengan Passkey'"></span>
                </button>
            </div>
        @endunless

        <!-- Card Footer -->
        @unless($isGuestLockedBypass)
            <div class="auth-footer-border pt-5 sm:pt-6 mt-6 sm:mt-7 border-t text-center space-y-2">
                <p class="auth-footer-text text-xs sm:text-sm font-medium">
                    Belum memiliki akun? 
                    <a href="{{ route('register') }}" class="font-bold text-orange-600 hover:text-orange-700 dark:text-orange-400 dark:hover:text-orange-300 transition-colors">
                        Daftar Sekarang
                    </a>
                </p>
                <p class="text-xs">
                    <a href="{{ route('faqs.index') }}" class="inline-flex items-center gap-1 font-semibold text-slate-500 hover:text-orange-600 dark:text-slate-400 dark:hover:text-orange-400 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        Pusat Bantuan & Tanya Jawab (FAQ)
                    </a>
                </p>
            </div>
        @endunless
    </form>

    <script>
        (function () {
            const loadedAt = Date.now();
            let lastRefreshedAt = loadedAt;
            const REFRESH_AFTER_MS = 15 * 60 * 1000;

            const refreshGuestCsrf = () => {
                if ((Date.now() - lastRefreshedAt) < REFRESH_AFTER_MS) return;
                fetch('{{ route("csrf.refresh") }}', {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                })
                    .then(res => res.ok ? res.json() : null)
                    .then(data => {
                        if (!data || !data.csrf_token) return;
                        lastRefreshedAt = Date.now();
                        const meta = document.querySelector('meta[name="csrf-token"]');
                        if (meta) meta.setAttribute('content', data.csrf_token);
                        document.querySelectorAll('input[name="_token"]').forEach(el => {
                            el.value = data.csrf_token;
                        });
                    })
                    .catch(() => {});
            };

            document.addEventListener('visibilitychange', () => {
                if (!document.hidden) refreshGuestCsrf();
            });
            window.addEventListener('focus', refreshGuestCsrf);
        })();

        function sibimaPasskeyLogin() {
            const b64uToBuf = (b64u) => {
                const pad = '='.repeat((4 - (b64u.length % 4)) % 4);
                const bin = atob(b64u.replace(/-/g, '+').replace(/_/g, '/') + pad);
                return Uint8Array.from(bin, c => c.charCodeAt(0)).buffer;
            };
            const bufToB64u = (buf) => {
                const bytes = new Uint8Array(buf);
                let bin = '';
                for (let i = 0; i < bytes.length; i++) bin += String.fromCharCode(bytes[i]);
                return btoa(bin).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
            };

            return {
                passkeySupported: Boolean(window.PublicKeyCredential && window.isSecureContext),
                passkeyLoading: false,
                passkeyError: '',
                async loginWithPasskey() {
                    if (!this.passkeySupported || this.passkeyLoading) return;
                    this.passkeyLoading = true;
                    this.passkeyError = '';
                    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                    const identity = (document.getElementById('username')?.value || '').trim();

                    try {
                        const optRes = await fetch('{{ route("auth.passkey.options") }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrf,
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                            body: JSON.stringify({ identity }),
                        });
                        const options = await optRes.json();
                        if (!optRes.ok) {
                            throw new Error(options.message || 'Gagal menyiapkan verifikasi Passkey.');
                        }

                        const publicKey = {
                            challenge: b64uToBuf(options.challenge),
                            rpId: options.rpId,
                            timeout: options.timeout || 60000,
                            userVerification: options.userVerification || 'preferred',
                            allowCredentials: (options.allowCredentials || []).map(c => ({
                                type: c.type,
                                id: b64uToBuf(c.id),
                                ...(c.transports ? { transports: c.transports } : {}),
                            })),
                        };

                        const assertion = await navigator.credentials.get({ publicKey });
                        if (!assertion) {
                            throw new Error('Passkey tidak dipilih.');
                        }

                        const verifyRes = await fetch('{{ route("auth.passkey.verify") }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrf,
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                            body: JSON.stringify({
                                id: assertion.id,
                                clientDataJSON: bufToB64u(assertion.response.clientDataJSON),
                                authenticatorData: bufToB64u(assertion.response.authenticatorData),
                                signature: bufToB64u(assertion.response.signature),
                            }),
                        });
                        const result = await verifyRes.json();
                        if (!verifyRes.ok || !result.ok) {
                            throw new Error(result.message || 'Verifikasi Passkey gagal.');
                        }

                        window.location.assign(result.redirect || '{{ route("dashboard") }}');
                    } catch (err) {
                        if (err?.name === 'NotAllowedError') {
                            this.passkeyError = 'Autentikasi Passkey dibatalkan atau waktu verifikasi habis.';
                        } else {
                            this.passkeyError = err?.message || 'Gagal masuk menggunakan Passkey.';
                        }
                    } finally {
                        this.passkeyLoading = false;
                    }
                },
            };
        }
    </script>
</x-guest-layout>

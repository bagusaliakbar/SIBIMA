<x-guest-layout :split="true" max-width="500px">
    @section('title', 'Pendaftaran Akun')

    <!-- Clean Centered Brand Header -->
    <div class="text-center mb-6">
        <div class="inline-flex items-center justify-center mb-2.5">
            <img src="{{ asset('logo_unsub.png') }}" alt="Logo UNSUB" class="w-14 h-14 object-contain drop-shadow-xs">
        </div>
        <h1 class="text-2xl font-black text-slate-900 dark:text-white tracking-tight">
            SIBIMA
        </h1>
        <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 mt-1">
            Fakultas Ilmu Komputer &bull; Universitas Subang
        </p>
        <div class="mt-3 inline-flex items-center px-3 py-1 rounded-full bg-orange-50 dark:bg-orange-950/40 border border-orange-200/60 dark:border-orange-900/50 text-xs font-bold text-orange-600 dark:text-orange-400">
            Pendaftaran Akun Baru
        </div>
    </div>

    @php
        $pendingGoogle = session('google_pending_registration');
        $hasValidPendingGoogle = is_array($pendingGoogle)
            && !empty($pendingGoogle['google_id'])
            && !empty($pendingGoogle['email'])
            && (int) ($pendingGoogle['expires_at'] ?? 0) >= now()->timestamp;

        $pendingGithub = session('github_pending_registration');
        $hasValidPendingGithub = is_array($pendingGithub)
            && !empty($pendingGithub['github_id'])
            && !empty($pendingGithub['email'])
            && (int) ($pendingGithub['expires_at'] ?? 0) >= now()->timestamp;

        $hasAnyPendingOAuth = $hasValidPendingGoogle || $hasValidPendingGithub;
        $prefillName = $hasValidPendingGithub
            ? ($pendingGithub['name'] ?? '')
            : ($hasValidPendingGoogle ? ($pendingGoogle['name'] ?? '') : '');
        $prefillEmail = $hasValidPendingGithub
            ? ($pendingGithub['email'] ?? '')
            : ($hasValidPendingGoogle ? ($pendingGoogle['email'] ?? '') : '');

        $hasGoogleAuth = \App\Http\Controllers\Auth\GoogleAuthController::isConfigured();
        $hasGithubAuth = \App\Http\Controllers\Auth\GithubAuthController::isConfigured();
        $hasBothOAuth = $hasGoogleAuth && $hasGithubAuth;
    @endphp

    @if(session('github_prefill_notice') || $hasValidPendingGithub)
        <div class="mb-4 p-3.5 rounded-xl bg-blue-50 text-blue-900 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-200 dark:border-blue-800/60 text-xs flex items-start gap-2.5">
            <svg class="w-4 h-4 shrink-0 mt-0.5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <div class="space-y-0.5">
                <p class="font-bold">Data Terisi dari Akun GitHub ({{ $pendingGithub['email'] ?? '' }})</p>
                <p class="text-[11px] opacity-90">{{ session('github_prefill_notice', 'Nama dan email telah diisi otomatis. Lengkapi Role dan NPM/NIDN Anda, lalu akun GitHub akan otomatis ditautkan.') }}</p>
            </div>
        </div>
    @elseif(session('google_prefill_notice') || $hasValidPendingGoogle)
        <div class="mb-4 p-3.5 rounded-xl bg-blue-50 text-blue-900 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-200 dark:border-blue-800/60 text-xs flex items-start gap-2.5">
            <svg class="w-4 h-4 shrink-0 mt-0.5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <div class="space-y-0.5">
                <p class="font-bold">Data Terisi dari Akun Google ({{ $pendingGoogle['email'] ?? '' }})</p>
                <p class="text-[11px] opacity-90">{{ session('google_prefill_notice', 'Nama dan email telah diisi otomatis. Lengkapi Role dan NPM/NIDN Anda, lalu akun Google akan otomatis ditautkan.') }}</p>
            </div>
        </div>
    @endif

    <form method="POST"
          action="{{ route('register') }}"
          class="space-y-4"
          x-data="{
              role: @js(in_array(old('role'), ['mahasiswa', 'dosen'], true) ? old('role') : 'mahasiswa'),
              showPassword: false,
              showPasswordConfirm: false,
              turnstileReady: {{ config('services.turnstile.site_key') ? 'false' : 'true' }},
              turnstileStatus: '{{ config('services.turnstile.site_key') ? 'verifying' : 'verified' }}'
          }"
          @turnstile-change="turnstileReady = $event.detail.ready; turnstileStatus = $event.detail.status">
        @csrf

        <!-- Pilihan Role -->
        <div>
            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Daftar Sebagai</label>
            <div class="grid grid-cols-2 gap-3">
                <label class="relative flex items-center justify-center py-3 px-4 rounded-xl border cursor-pointer transition-all duration-200 select-none"
                       :class="role === 'mahasiswa' ? 'bg-orange-50/80 dark:bg-orange-950/30 border-orange-500 text-orange-700 dark:text-orange-400 ring-2 ring-orange-500/20 font-bold shadow-xs' : 'bg-slate-50/70 dark:bg-slate-900/50 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800/80 font-medium'">
                    <input type="radio" name="role" value="mahasiswa" x-model="role" class="sr-only">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-orange-600 dark:text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0112 20.055a11.952 11.952 0 01-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"></path></svg>
                        <span class="text-sm">Mahasiswa</span>
                    </div>
                </label>
                <label class="relative flex items-center justify-center py-3 px-4 rounded-xl border cursor-pointer transition-all duration-200 select-none"
                       :class="role === 'dosen' ? 'bg-orange-50/80 dark:bg-orange-950/30 border-orange-500 text-orange-700 dark:text-orange-400 ring-2 ring-orange-500/20 font-bold shadow-xs' : 'bg-slate-50/70 dark:bg-slate-900/50 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800/80 font-medium'">
                    <input type="radio" name="role" value="dosen" x-model="role" class="sr-only">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-orange-600 dark:text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                        <span class="text-sm">Dosen</span>
                    </div>
                </label>
            </div>
            <x-input-error :messages="$errors->get('role')" class="mt-1" />
        </div>

        <!-- Nama Lengkap -->
        <div>
            <label for="name" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Nama Lengkap</label>
            <input id="name" type="text" name="name" value="{{ old('name', $prefillName) }}" required autofocus
                   class="block w-full px-4 py-3 bg-slate-50 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-700 rounded-xl text-sm font-medium text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:bg-white dark:focus:bg-slate-900 focus:border-orange-500 transition-all duration-200"
                   placeholder="Masukkan nama lengkap beserta gelar">
            <x-input-error :messages="$errors->get('name')" class="mt-1" />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <!-- Identitas (NPM / NIDN) -->
            <div>
                <label for="identifier" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5" x-text="role === 'mahasiswa' ? 'NPM' : 'NIDN / NIP'"></label>
                <input id="identifier" type="text" name="identifier" value="{{ old('identifier') }}" required
                       class="block w-full px-4 py-3 bg-slate-50 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-700 rounded-xl text-sm font-medium text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:bg-white dark:focus:bg-slate-900 focus:border-orange-500 transition-all duration-200"
                       :placeholder="role === 'mahasiswa' ? '211010001' : '0412345678'">
                <x-input-error :messages="$errors->get('identifier')" class="mt-1" />
            </div>

            <!-- Username -->
            <div>
                <label for="username" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Username <span class="text-[11px] font-normal text-slate-400 normal-case">(Opsional)</span></label>
                <input id="username" type="text" name="username" value="{{ old('username') }}"
                       class="block w-full px-4 py-3 bg-slate-50 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-700 rounded-xl text-sm font-medium text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:bg-white dark:focus:bg-slate-900 focus:border-orange-500 transition-all duration-200"
                       placeholder="Sama dengan NPM/NIDN jika kosong">
                <x-input-error :messages="$errors->get('username')" class="mt-1" />
            </div>
        </div>

        <!-- Email -->
        <div>
            <label for="email" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Alamat Email</label>
            <input id="email" type="email" name="email" value="{{ old('email', $prefillEmail) }}" required
                   class="block w-full px-4 py-3 bg-slate-50 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-700 rounded-xl text-sm font-medium text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:bg-white dark:focus:bg-slate-900 focus:border-orange-500 transition-all duration-200"
                   placeholder="nama@email.com">
            <x-input-error :messages="$errors->get('email')" class="mt-1" />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <!-- Tahun Angkatan (Khusus Mahasiswa) -->
            <div x-show="role === 'mahasiswa'" x-transition>
                <label for="entry_year" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Tahun Angkatan</label>
                <select id="entry_year" name="entry_year" :required="role === 'mahasiswa'"
                        class="block w-full px-4 py-3 bg-slate-50 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-700 rounded-xl text-sm font-medium text-slate-900 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-900 focus:border-orange-500 transition-all duration-200">
                    <option value="">Pilih Angkatan</option>
                    @for($y = date('Y'); $y >= 2018; $y--)
                        <option value="{{ $y }}" {{ old('entry_year') == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
                <x-input-error :messages="$errors->get('entry_year')" class="mt-1" />
            </div>

            <!-- Nomor WhatsApp -->
            <div :class="role === 'mahasiswa' ? '' : 'sm:col-span-2'">
                <label for="phone_number" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">No. WhatsApp / HP</label>
                <input id="phone_number" type="text" name="phone_number" value="{{ old('phone_number') }}"
                       class="block w-full px-4 py-3 bg-slate-50 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-700 rounded-xl text-sm font-medium text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:bg-white dark:focus:bg-slate-900 focus:border-orange-500 transition-all duration-200"
                       placeholder="081234567890">
                <x-input-error :messages="$errors->get('phone_number')" class="mt-1" />
            </div>
        </div>

        <!-- Password Fields -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label for="password" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Password</label>
                <div class="relative rounded-xl">
                    <input id="password" :type="showPassword ? 'text' : 'password'" name="password" required autocomplete="new-password"
                           class="block w-full pl-4 pr-11 py-3 bg-slate-50 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-700 rounded-xl text-sm font-medium text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:bg-white dark:focus:bg-slate-900 focus:border-orange-500 transition-all duration-200"
                           placeholder="••••••••">
                    <button type="button" @click="showPassword = !showPassword" 
                            class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-500 dark:text-slate-400 hover:text-orange-600 dark:hover:text-orange-400 transition-colors focus:outline-none cursor-pointer"
                            title="Tampilkan / Sembunyikan Password" aria-label="Tampilkan / Sembunyikan Password">
                        <svg x-show="!showPassword" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                        <svg x-show="showPassword" x-cloak class="w-4 h-4 text-orange-600 dark:text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                        </svg>
                    </button>
                </div>
                <x-input-error :messages="$errors->get('password')" class="mt-1" />
            </div>

            <div>
                <label for="password_confirmation" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Konfirmasi</label>
                <div class="relative rounded-xl">
                    <input id="password_confirmation" :type="showPasswordConfirm ? 'text' : 'password'" name="password_confirmation" required autocomplete="new-password"
                           class="block w-full pl-4 pr-11 py-3 bg-slate-50 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-700 rounded-xl text-sm font-medium text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:bg-white dark:focus:bg-slate-900 focus:border-orange-500 transition-all duration-200"
                           placeholder="••••••••">
                    <button type="button" @click="showPasswordConfirm = !showPasswordConfirm" 
                            class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-500 dark:text-slate-400 hover:text-orange-600 dark:hover:text-orange-400 transition-colors focus:outline-none cursor-pointer"
                            title="Tampilkan / Sembunyikan Password" aria-label="Tampilkan / Sembunyikan Password">
                        <svg x-show="!showPasswordConfirm" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                        <svg x-show="showPasswordConfirm" x-cloak class="w-4 h-4 text-orange-600 dark:text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                        </svg>
                    </button>
                </div>
                <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1" />
            </div>
        </div>

        <!-- Cloudflare Turnstile Verification (Interaction-Only + Custom Security Bar) -->
        <x-turnstile-widget action="register" />

        <div class="pt-2">
            <button type="submit"
                :disabled="!turnstileReady"
                class="w-full py-3.5 px-6 rounded-xl bg-orange-600 hover:bg-orange-700 active:bg-orange-800 disabled:opacity-60 disabled:cursor-not-allowed text-white text-sm font-bold tracking-wide shadow-sm hover:shadow transition-all duration-200 flex items-center justify-center gap-2 cursor-pointer">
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
                        <span>Daftar Akun Baru</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path>
                        </svg>
                    </span>
                </template>
            </button>
        </div>

        @if(!$hasAnyPendingOAuth && ($hasGoogleAuth || $hasGithubAuth))
            <div class="relative flex items-center py-0.5">
                <div class="grow border-t border-slate-200 dark:border-slate-700/80"></div>
                <span class="shrink mx-3 text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">atau</span>
                <div class="grow border-t border-slate-200 dark:border-slate-700/80"></div>
            </div>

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
                        <span>{{ $hasBothOAuth ? 'Google' : 'Isi Cepat dengan Google' }}</span>
                    </a>
                @endif

                @if($hasGithubAuth)
                    <a href="{{ route('auth.github.redirect') }}"
                       class="w-full py-3 px-4 rounded-xl bg-white hover:bg-slate-50 dark:bg-slate-900 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-sm font-bold shadow-xs transition-all duration-150 flex items-center justify-center gap-2.5">
                        <svg class="w-4 h-4 shrink-0 text-slate-800 dark:text-slate-100" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" clip-rule="evenodd" d="M12 2C6.477 2 2 6.484 2 12.017c0 4.425 2.865 8.18 6.839 9.504.5.092.682-.217.682-.483 0-.237-.008-.868-.013-1.703-2.782.605-3.369-1.343-3.369-1.343-.454-1.158-1.11-1.466-1.11-1.466-.908-.62.069-.608.069-.608 1.003.07 1.53 1.032 1.53 1.032.892 1.53 2.341 1.088 2.91.832.092-.647.35-1.088.636-1.338-2.22-.253-4.555-1.113-4.555-4.951 0-1.093.39-1.988 1.029-2.688-.103-.253-.446-1.272.098-2.65 0 0 .84-.27 2.75 1.026A9.564 9.564 0 0112 6.844c.85.004 1.705.115 2.504.337 1.909-1.296 2.747-1.027 2.747-1.027.546 1.379.202 2.398.1 2.651.64.7 1.028 1.595 1.028 2.688 0 3.848-2.339 4.695-4.566 4.943.359.309.678.92.678 1.855 0 1.338-.012 2.419-.012 2.747 0 .268.18.58.688.482A10.019 10.019 0 0022 12.017C22 6.484 17.522 2 12 2z"/>
                        </svg>
                        <span>{{ $hasBothOAuth ? 'GitHub' : 'Isi Cepat dengan GitHub' }}</span>
                    </a>
                @endif
            </div>
        @endif

        <div class="text-center pt-3 border-t border-slate-100 dark:border-slate-800 mt-5">
            <p class="text-xs text-slate-500 dark:text-slate-400 font-medium">
                Sudah memiliki akun? 
                <a href="{{ route('login') }}" class="font-bold text-orange-600 hover:text-orange-700 dark:text-orange-400 dark:hover:text-orange-300">
                    Masuk ke Dashboard
                </a>
            </p>
        </div>
    </form>
</x-guest-layout>

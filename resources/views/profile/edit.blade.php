<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="font-bold text-xl text-slate-800 dark:text-slate-100 leading-tight tracking-tight">
                    {{ __('Pengaturan Profil') }}
                </h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Kelola biodata akun, kartu bimbingan digital, tautan akun, serta keamanan login.
                </p>
            </div>
        </div>
    </x-slot>

    @php
        $user = $user ?? auth()->user();
        $isImpersonating = session()->has(\App\Http\Controllers\ImpersonationController::SESSION_IMPERSONATOR_ID);
        $hasGoogle = \App\Http\Controllers\Auth\GoogleAuthController::isConfigured();
        $hasGithub = \App\Http\Controllers\Auth\GithubAuthController::isConfigured();
        $hasSocialProviders = $hasGoogle || $hasGithub;
        $passkeyCount = $user->passkeys()->count();
        $linkedSocialCount = ($hasGoogle && $user->google_id ? 1 : 0) + ($hasGithub && $user->github_id ? 1 : 0);
        $status = session('status');

        $isCardEvent = $status === 'signature-updated' || $errors->has('signature');
        $isConnectionEvent = !$isImpersonating
            && $hasSocialProviders
            && (in_array($status, ['google-linked', 'google-unlinked', 'github-linked', 'github-unlinked'], true)
                || $errors->has('google')
                || $errors->has('github'));
        $isSecurityEvent = in_array($status, ['password-updated', 'passkey-deleted'], true)
            || $errors->updatePassword->isNotEmpty()
            || $errors->userDeletion->isNotEmpty()
            || $errors->has('passkey');
        $isProfileEvent = $status === 'profile-updated'
            || $status === 'verification-link-sent'
            || $errors->hasAny(['name', 'email', 'avatar', 'phone_number', 'birth_date', 'research_interests']);

        $hasForcedTab = $isCardEvent || $isConnectionEvent || $isSecurityEvent || $isProfileEvent;

        $defaultTab = 'profile';
        if ($isCardEvent) {
            $defaultTab = 'card';
        } elseif ($isConnectionEvent) {
            $defaultTab = 'connections';
        } elseif ($isSecurityEvent) {
            $defaultTab = 'security';
        }

        $validTabs = array_values(array_filter([
            'profile',
            'card',
            ($hasSocialProviders && !$isImpersonating) ? 'connections' : null,
            'security',
        ]));

        $roleBadgeMap = [
            'admin' => ['label' => 'Administrator', 'classes' => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60'],
            'kaprodi' => ['label' => 'Ketua Program Studi', 'classes' => 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60'],
            'dosen' => ['label' => 'Dosen Pembimbing', 'classes' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60'],
            'mahasiswa' => ['label' => 'Mahasiswa', 'classes' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60'],
        ];
        $roleInfo = $roleBadgeMap[$user->role] ?? ['label' => ucfirst((string) $user->role), 'classes' => 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700'];
        $hasSignature = !empty($user->signature);
    @endphp

    <div class="py-6 sm:py-8"
         x-data="{
             tab: '{{ $defaultTab }}',
             hasForcedTab: {{ $hasForcedTab ? 'true' : 'false' }},
             validTabs: @js($validTabs),
             init() {
                 const hash = window.location.hash.replace('#', '');
                 if (!this.hasForcedTab && hash && this.validTabs.includes(hash)) {
                     this.tab = hash;
                 }
             },
             setTab(next) {
                 this.tab = next;
                 if (history && history.replaceState) {
                     history.replaceState(null, '', '#' + next);
                 }
             }
         }">
        <div class="w-full mx-auto space-y-6">

            <!-- Identity Hero Card -->
            <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm p-5 sm:p-6">
                <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-5">
                    <!-- Left: Avatar + Account Identity -->
                    <div class="flex flex-col sm:flex-row sm:items-center gap-4 min-w-0">
                        <div class="shrink-0">
                            <img src="{{ $user->avatar_url }}"
                                 alt="{{ $user->name }}"
                                 class="h-16 w-16 sm:h-18 sm:w-18 rounded-2xl object-cover ring-2 ring-orange-100 dark:ring-slate-700 shadow-xs bg-slate-100 dark:bg-slate-800">
                        </div>
                        <div class="min-w-0 space-y-1.5">
                            <div class="flex items-center gap-2 flex-wrap">
                                <h3 class="text-lg sm:text-xl font-bold text-slate-900 dark:text-slate-100 tracking-tight truncate">
                                    {{ $user->name }}
                                </h3>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $roleInfo['classes'] }}">
                                    {{ $roleInfo['label'] }}
                                </span>
                                @if($user->identifier)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-mono font-bold bg-slate-100 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700">
                                        {{ $user->identifier }}
                                    </span>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500 dark:text-slate-400">
                                <span class="inline-flex items-center gap-1.5 min-w-0">
                                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                    </svg>
                                    <span class="truncate">{{ $user->email }}</span>
                                </span>
                                @if($user->phone_number)
                                    <span class="inline-flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                                        </svg>
                                        <span class="font-medium text-slate-600 dark:text-slate-300">{{ $user->phone_number }}</span>
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Right: Quick Status Pills -->
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <button type="button"
                                @click="setTab('card')"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold border transition-colors cursor-pointer {{ $hasSignature ? 'bg-emerald-50 text-emerald-800 border-emerald-200 hover:bg-emerald-100/70 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-100/70 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60' }}">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                            </svg>
                            <span>TTD: {{ $hasSignature ? 'Aktif' : 'Belum Diatur' }}</span>
                        </button>

                        @if(!$isImpersonating)
                            @if($hasGoogle)
                                <button type="button"
                                        @click="setTab('connections')"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold border transition-colors cursor-pointer {{ $user->google_id ? 'bg-emerald-50 text-emerald-800 border-emerald-200 hover:bg-emerald-100/70 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100 dark:bg-slate-800/70 dark:text-slate-300 dark:border-slate-700' }}">
                                    <span class="w-2 h-2 rounded-full {{ $user->google_id ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                    <span>Google: {{ $user->google_id ? 'Terhubung' : 'Belum' }}</span>
                                </button>
                            @endif

                            @if($hasGithub)
                                <button type="button"
                                        @click="setTab('connections')"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold border transition-colors cursor-pointer {{ $user->github_id ? 'bg-emerald-50 text-emerald-800 border-emerald-200 hover:bg-emerald-100/70 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100 dark:bg-slate-800/70 dark:text-slate-300 dark:border-slate-700' }}">
                                    <span class="w-2 h-2 rounded-full {{ $user->github_id ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                    <span>GitHub: {{ $user->github_id ? 'Terhubung' : 'Belum' }}</span>
                                </button>
                            @endif

                            <button type="button"
                                    @click="setTab('security')"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold border transition-colors cursor-pointer {{ $passkeyCount > 0 ? 'bg-blue-50 text-blue-800 border-blue-200 hover:bg-blue-100/70 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100 dark:bg-slate-800/70 dark:text-slate-300 dark:border-slate-700' }}">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 008 4.07M3 15.364c.64-1.319 1-2.8 1-4.364 0-1.457.39-2.823 1.07-4" />
                                </svg>
                                <span>Passkey: {{ $passkeyCount }} Perangkat</span>
                            </button>
                        @endif
                    </div>
                </div>
            </div>

            <!-- 2-Column Tabbed Settings Workspace -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <!-- Left Navigation Sidebar -->
                <aside class="lg:col-span-3 lg:sticky lg:top-6">
                    <nav aria-label="Menu Pengaturan Profil"
                         class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-sm p-2 flex lg:flex-col gap-1 overflow-x-auto">
                        <button type="button"
                                @click="setTab('profile')"
                                :class="tab === 'profile'
                                    ? 'bg-orange-50 text-orange-700 border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800/60 font-bold'
                                    : 'text-slate-600 dark:text-slate-300 border-transparent hover:bg-slate-50 dark:hover:bg-slate-800/70 font-medium'"
                                class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl border text-xs sm:text-sm whitespace-nowrap transition-colors cursor-pointer shrink-0 lg:w-full text-left">
                            <svg class="w-4 h-4 shrink-0" :class="tab === 'profile' ? 'text-orange-600 dark:text-orange-400' : 'text-slate-400 dark:text-slate-500'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                            <span>Profil &amp; Biodata</span>
                        </button>

                        <button type="button"
                                @click="setTab('card')"
                                :class="tab === 'card'
                                    ? 'bg-orange-50 text-orange-700 border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800/60 font-bold'
                                    : 'text-slate-600 dark:text-slate-300 border-transparent hover:bg-slate-50 dark:hover:bg-slate-800/70 font-medium'"
                                class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl border text-xs sm:text-sm whitespace-nowrap transition-colors cursor-pointer shrink-0 lg:w-full text-left">
                            <svg class="w-4 h-4 shrink-0" :class="tab === 'card' ? 'text-orange-600 dark:text-orange-400' : 'text-slate-400 dark:text-slate-500'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2" />
                            </svg>
                            <span>Kartu Digital &amp; TTD</span>
                        </button>

                        @if($hasSocialProviders && !$isImpersonating)
                            <button type="button"
                                    @click="setTab('connections')"
                                    :class="tab === 'connections'
                                        ? 'bg-orange-50 text-orange-700 border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800/60 font-bold'
                                        : 'text-slate-600 dark:text-slate-300 border-transparent hover:bg-slate-50 dark:hover:bg-slate-800/70 font-medium'"
                                    class="flex items-center justify-between gap-2.5 px-3.5 py-2.5 rounded-xl border text-xs sm:text-sm whitespace-nowrap transition-colors cursor-pointer shrink-0 lg:w-full text-left">
                                <span class="inline-flex items-center gap-2.5">
                                    <svg class="w-4 h-4 shrink-0" :class="tab === 'connections' ? 'text-orange-600 dark:text-orange-400' : 'text-slate-400 dark:text-slate-500'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
                                    </svg>
                                    <span>Akun Terhubung</span>
                                </span>
                                @if($linkedSocialCount > 0)
                                    <span class="px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                                        {{ $linkedSocialCount }}
                                    </span>
                                @endif
                            </button>
                        @endif

                        <button type="button"
                                @click="setTab('security')"
                                :class="tab === 'security'
                                    ? 'bg-orange-50 text-orange-700 border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800/60 font-bold'
                                    : 'text-slate-600 dark:text-slate-300 border-transparent hover:bg-slate-50 dark:hover:bg-slate-800/70 font-medium'"
                                class="flex items-center justify-between gap-2.5 px-3.5 py-2.5 rounded-xl border text-xs sm:text-sm whitespace-nowrap transition-colors cursor-pointer shrink-0 lg:w-full text-left">
                            <span class="inline-flex items-center gap-2.5">
                                <svg class="w-4 h-4 shrink-0" :class="tab === 'security' ? 'text-orange-600 dark:text-orange-400' : 'text-slate-400 dark:text-slate-500'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                </svg>
                                <span>Keamanan &amp; Passkey</span>
                            </span>
                            @if(!$isImpersonating && $passkeyCount > 0)
                                <span class="px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-blue-50 text-blue-800 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60">
                                    {{ $passkeyCount }}
                                </span>
                            @endif
                        </button>
                    </nav>
                </aside>

                <!-- Right Main Content Panel -->
                <div class="lg:col-span-9 space-y-6 min-w-0">
                    <!-- Tab 1: Profil & Biodata -->
                    <div x-show="tab === 'profile'" @if($defaultTab !== 'profile') x-cloak @endif>
                        <div class="p-6 sm:p-8 bg-white dark:bg-slate-900 shadow-sm border border-slate-200 dark:border-slate-800 rounded-2xl">
                            <div class="max-w-2xl">
                                @include('profile.partials.update-profile-information-form')
                            </div>
                        </div>
                    </div>

                    <!-- Tab 2: Kartu Digital & TTD -->
                    <div x-show="tab === 'card'" @if($defaultTab !== 'card') x-cloak @endif class="space-y-6">
                        <div class="p-6 sm:p-8 bg-white dark:bg-slate-900 shadow-sm border border-slate-200 dark:border-slate-800 rounded-2xl">
                            @include('profile.partials.mentoring-id-card')
                        </div>

                        <div class="p-6 sm:p-8 bg-white dark:bg-slate-900 shadow-sm border border-slate-200 dark:border-slate-800 rounded-2xl">
                            <div class="max-w-2xl">
                                @include('profile.partials.update-signature-form')
                            </div>
                        </div>
                    </div>

                    <!-- Tab 3: Akun Terhubung -->
                    @if($hasSocialProviders && !$isImpersonating)
                        <div x-show="tab === 'connections'" @if($defaultTab !== 'connections') x-cloak @endif class="space-y-6">
                            @if($hasGoogle)
                                <div class="p-6 sm:p-8 bg-white dark:bg-slate-900 shadow-sm border border-slate-200 dark:border-slate-800 rounded-2xl">
                                    <div class="max-w-2xl">
                                        @include('profile.partials.google-account-card')
                                    </div>
                                </div>
                            @endif

                            @if($hasGithub)
                                <div class="p-6 sm:p-8 bg-white dark:bg-slate-900 shadow-sm border border-slate-200 dark:border-slate-800 rounded-2xl">
                                    <div class="max-w-2xl">
                                        @include('profile.partials.github-account-card')
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif

                    <!-- Tab 4: Keamanan & Passkey -->
                    <div x-show="tab === 'security'" @if($defaultTab !== 'security') x-cloak @endif class="space-y-6">
                        @if($isImpersonating)
                            <div class="p-6 sm:p-8 bg-amber-50/80 dark:bg-amber-950/30 shadow-sm border border-amber-200 dark:border-amber-800/60 rounded-2xl">
                                <div class="flex items-start gap-3">
                                    <svg class="w-5 h-5 text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                                    </svg>
                                    <div>
                                        <h3 class="text-sm font-bold text-amber-900 dark:text-amber-200">Proteksi Kredensial Mode Login As</h3>
                                        <p class="mt-1 text-xs text-amber-800 dark:text-amber-300 leading-relaxed">
                                            Pengelolaan Passkey, perubahan password, dan penghapusan akun dinonaktifkan sementara selama mode <strong>Login As</strong> aktif untuk menjaga keamanan akun pengguna. Gunakan menu Manajemen Pengguna pada akun Admin/Kaprodi untuk mereset password jika diperlukan.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="p-6 sm:p-8 bg-white dark:bg-slate-900 shadow-sm border border-slate-200 dark:border-slate-800 rounded-2xl">
                                <div class="max-w-2xl">
                                    @include('profile.partials.passkeys-card')
                                </div>
                            </div>

                            <div class="p-6 sm:p-8 bg-white dark:bg-slate-900 shadow-sm border border-slate-200 dark:border-slate-800 rounded-2xl">
                                <div class="max-w-2xl">
                                    @include('profile.partials.update-password-form')
                                </div>
                            </div>

                            <div class="p-6 sm:p-8 bg-rose-50/40 dark:bg-rose-950/20 shadow-sm border border-rose-200 dark:border-rose-900/60 rounded-2xl">
                                <div class="max-w-2xl">
                                    @include('profile.partials.delete-user-form')
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-bold text-xl text-slate-800 dark:text-slate-100 leading-tight tracking-tight">
            {{ __('Pengaturan Profil') }}
        </h2>
    </x-slot>

    @php
        $user = $user ?? auth()->user();
        $isImpersonating = session()->has(\App\Http\Controllers\ImpersonationController::SESSION_IMPERSONATOR_ID);
        $hasGoogle = \App\Http\Controllers\Auth\GoogleAuthController::isConfigured();
        $hasGithub = \App\Http\Controllers\Auth\GithubAuthController::isConfigured();
        $hasSocialProviders = $hasGoogle || $hasGithub;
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
            $user->role === 'mahasiswa' ? 'krs' : null,
            'card',
            ($hasSocialProviders && !$isImpersonating) ? 'connections' : null,
            'security',
        ]));

        $roleLabels = [
            'admin' => 'Administrator',
            'kaprodi' => 'Ketua Program Studi',
            'dosen' => 'Dosen Pembimbing',
            'mahasiswa' => 'Mahasiswa',
        ];
        $roleLabel = $roleLabels[$user->role] ?? ucfirst((string) $user->role);
        $metaParts = array_filter([$roleLabel, $user->identifier, $user->email]);
    @endphp

    <div class="py-6 sm:py-10"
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
        <div class="w-full mx-auto space-y-6 sm:space-y-8">

            <!-- Minimalist Profile Header (Directly on Canvas) -->
            <div class="flex flex-col sm:flex-row sm:items-center gap-4 sm:gap-5">
                <img src="{{ $user->avatar_url }}"
                     alt="{{ $user->name }}"
                     class="h-16 w-16 rounded-2xl object-cover ring-1 ring-slate-200 dark:ring-slate-700 shadow-xs bg-white dark:bg-slate-900 shrink-0">
                <div class="min-w-0">
                    <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight truncate">
                        {{ $user->name }}
                    </h1>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400 truncate">
                        {{ implode(' · ', $metaParts) }}
                    </p>
                </div>
            </div>

            <!-- Underline Horizontal Tab Bar -->
            <nav aria-label="Menu Pengaturan Profil"
                 class="border-b border-slate-200 dark:border-slate-800 flex items-center gap-6 overflow-x-auto">
                <button type="button"
                        @click="setTab('profile')"
                        :class="tab === 'profile'
                            ? 'border-orange-600 text-slate-900 dark:text-white font-semibold'
                            : 'border-transparent text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200 font-medium'"
                        class="py-3 text-sm whitespace-nowrap border-b-2 transition-colors cursor-pointer inline-flex items-center gap-2 shrink-0">
                    <svg class="w-4 h-4 shrink-0" :class="tab === 'profile' ? 'text-orange-600 dark:text-orange-400' : 'text-slate-400 dark:text-slate-500'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                    <span>Profil &amp; Biodata</span>
                </button>

                @if($user->role === 'mahasiswa')
                    <button type="button"
                            @click="setTab('krs')"
                            :class="tab === 'krs'
                                ? 'border-orange-600 text-slate-900 dark:text-white font-semibold'
                                : 'border-transparent text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200 font-medium'"
                            class="py-3 text-sm whitespace-nowrap border-b-2 transition-colors cursor-pointer inline-flex items-center gap-2 shrink-0">
                        <svg class="w-4 h-4 shrink-0" :class="tab === 'krs' ? 'text-orange-600 dark:text-orange-400' : 'text-slate-400 dark:text-slate-500'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                        </svg>
                        <span>Akademik &amp; KRS</span>
                    </button>
                @endif

                <button type="button"
                        @click="setTab('card')"
                        :class="tab === 'card'
                            ? 'border-orange-600 text-slate-900 dark:text-white font-semibold'
                            : 'border-transparent text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200 font-medium'"
                        class="py-3 text-sm whitespace-nowrap border-b-2 transition-colors cursor-pointer inline-flex items-center gap-2 shrink-0">
                    <svg class="w-4 h-4 shrink-0" :class="tab === 'card' ? 'text-orange-600 dark:text-orange-400' : 'text-slate-400 dark:text-slate-500'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2" />
                    </svg>
                    <span>Kartu Digital &amp; TTD</span>
                </button>

                @if($hasSocialProviders && !$isImpersonating)
                    <button type="button"
                            @click="setTab('connections')"
                            :class="tab === 'connections'
                                ? 'border-orange-600 text-slate-900 dark:text-white font-semibold'
                                : 'border-transparent text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200 font-medium'"
                            class="py-3 text-sm whitespace-nowrap border-b-2 transition-colors cursor-pointer inline-flex items-center gap-2 shrink-0">
                        <svg class="w-4 h-4 shrink-0" :class="tab === 'connections' ? 'text-orange-600 dark:text-orange-400' : 'text-slate-400 dark:text-slate-500'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
                        </svg>
                        <span>Akun Terhubung</span>
                    </button>
                @endif

                <button type="button"
                        @click="setTab('security')"
                        :class="tab === 'security'
                            ? 'border-orange-600 text-slate-900 dark:text-white font-semibold'
                            : 'border-transparent text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200 font-medium'"
                        class="py-3 text-sm whitespace-nowrap border-b-2 transition-colors cursor-pointer inline-flex items-center gap-2 shrink-0">
                    <svg class="w-4 h-4 shrink-0" :class="tab === 'security' ? 'text-orange-600 dark:text-orange-400' : 'text-slate-400 dark:text-slate-500'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                    <span>Keamanan &amp; Passkey</span>
                </button>
            </nav>

            <!-- Tab Content Panels -->
            <div>
                <!-- Tab 1: Profil & Biodata -->
                <div x-show="tab === 'profile'" @if($defaultTab !== 'profile') x-cloak @endif>
                    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/90 dark:border-slate-800 shadow-2xs overflow-hidden">
                        @include('profile.partials.update-profile-information-form')
                    </div>
                </div>

                <!-- Tab 1b: Akademik & KRS (Mahasiswa) -->
                @if($user->role === 'mahasiswa')
                    <div x-show="tab === 'krs'" @if($defaultTab !== 'krs') x-cloak @endif>
                        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/90 dark:border-slate-800 shadow-2xs overflow-hidden">
                            @include('profile.partials.student-krs-card')
                        </div>
                    </div>
                @endif

                <!-- Tab 2: Kartu Digital & TTD -->
                <div x-show="tab === 'card'" @if($defaultTab !== 'card') x-cloak @endif class="space-y-8">
                    <div class="p-6 sm:p-8 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/90 dark:border-slate-800 shadow-2xs">
                        @include('profile.partials.mentoring-id-card')
                    </div>

                    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/90 dark:border-slate-800 shadow-2xs overflow-hidden">
                        @include('profile.partials.update-signature-form')
                    </div>
                </div>

                <!-- Tab 3: Akun Terhubung -->
                @if($hasSocialProviders && !$isImpersonating)
                    <div x-show="tab === 'connections'" @if($defaultTab !== 'connections') x-cloak @endif>
                        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/90 dark:border-slate-800 shadow-2xs divide-y divide-slate-200/80 dark:divide-slate-800 overflow-hidden">
                            @if($hasGoogle)
                                @include('profile.partials.google-account-card')
                            @endif

                            @if($hasGithub)
                                @include('profile.partials.github-account-card')
                            @endif
                        </div>
                    </div>
                @endif

                <!-- Tab 4: Keamanan & Passkey -->
                <div x-show="tab === 'security'" @if($defaultTab !== 'security') x-cloak @endif>
                    @if($isImpersonating)
                        <div class="p-6 sm:p-8 bg-amber-50/80 dark:bg-amber-950/30 shadow-2xs border border-amber-200 dark:border-amber-800/60 rounded-2xl">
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
                        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/90 dark:border-slate-800 shadow-2xs divide-y divide-slate-200/80 dark:divide-slate-800 overflow-hidden">
                            @include('profile.partials.passkeys-card')
                            @include('profile.partials.update-password-form')
                            @include('profile.partials.delete-user-form')
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

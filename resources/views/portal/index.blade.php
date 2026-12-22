<!DOCTYPE html>
<html
    lang="{{ str_replace('_', '-', app()->getLocale()) }}"
    x-data="{ darkMode: localStorage.getItem('darkMode') === 'true' }"
    x-init="$watch('darkMode', val => localStorage.setItem('darkMode', val))"
    :class="{ 'dark': darkMode }"
>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Portal Modul - {{ config('app.name', 'SIBIMA') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:300,400,500,600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>
        if (localStorage.getItem('darkMode') === 'true') {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>
</head>
<body class="font-sans antialiased bg-slate-50 dark:bg-slate-900 text-slate-800 dark:text-slate-100 min-h-screen flex flex-col transition-colors duration-300">
    {{-- Top Navigation Bar --}}
    <header class="bg-white dark:bg-slate-800 border-b border-slate-100 dark:border-slate-700 sticky top-0 z-30 transition-all duration-300">
        <div class="w-full px-4 sm:px-8 lg:px-12 h-14 sm:h-20 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3 overflow-hidden">
                <img src="{{ asset('logo_unsub.png') }}" alt="Logo UNSUB" class="w-10 h-10 object-contain shrink-0">
                <div class="whitespace-nowrap overflow-hidden">
                    <span class="text-xl font-black text-slate-900 dark:text-white tracking-tighter block">SIBIMA</span>
                    <span class="text-[11px] uppercase tracking-wider text-orange-600 dark:text-orange-400 font-bold block -mt-1">Fasilkom UNSUB</span>
                </div>
            </div>

            <div class="flex items-center space-x-1 sm:space-x-5">
                <div class="flex items-center space-x-0.5 sm:space-x-2">
                    <!-- Dark Mode Toggle -->
                    <button
                        type="button"
                        @click="darkMode = !darkMode"
                        :aria-label="darkMode ? 'Aktifkan Mode Terang' : 'Aktifkan Mode Gelap'"
                        class="w-10 h-10 rounded-xl flex items-center justify-center text-slate-500 dark:text-slate-400 hover:text-orange-600 dark:hover:text-orange-400 hover:bg-orange-50 dark:hover:bg-slate-700 transition-all relative cursor-pointer"
                        title="Toggle Mode Gelap/Terang"
                    >
                        <svg aria-hidden="true" x-cloak x-show="!darkMode" class="w-5 h-5 dark:hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path></svg>
                        <svg aria-hidden="true" x-cloak x-show="darkMode" class="w-5 h-5 text-yellow-400 hidden dark:block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                    </button>

                    @include('layouts.partials.notification-dropdown')

                    <!-- Divider -->
                    <div class="h-5 sm:h-6 w-px bg-slate-200 dark:bg-slate-700 mx-0.5 sm:mx-1 self-center"></div>

                    <!-- Logout Button -->
                    <form id="portal-logout-form" method="POST" action="{{ route('logout') }}" class="hidden">
                        @csrf
                    </form>
                    <button
                        type="button"
                        onclick="event.preventDefault(); document.getElementById('portal-logout-form').submit();"
                        aria-label="Keluar dari akun"
                        class="w-10 h-10 rounded-xl flex items-center justify-center text-slate-500 dark:text-slate-400 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-900/20 transition-all group cursor-pointer"
                        title="Keluar"
                    >
                        <svg aria-hidden="true" class="w-5 h-5 group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                    </button>
                </div>

                <audio id="notif-sound" preload="none" class="hidden" hidden>
                    <source src="{{ asset('sounds/notification.mp3') }}" type="audio/mpeg">
                </audio>

                @include('layouts.partials.notification-script')

                <a href="{{ route('profile.edit') }}" aria-label="Buka profil {{ $user->name }}" class="flex items-center pl-2.5 sm:pl-5 border-l border-slate-100 dark:border-slate-700 ml-1 sm:ml-2 group/profile">
                    <div class="hidden sm:flex flex-col items-end mr-4">
                        <span class="text-xs font-bold text-slate-800 dark:text-slate-200 leading-none mb-1 group-hover/profile:text-orange-600 transition-colors">{{ $user->name }}</span>
                        <span class="text-[11px] font-black text-orange-600 uppercase tracking-widest">{{ $user->role }}</span>
                    </div>
                    <div class="w-10 h-10 rounded-xl overflow-hidden shadow-md shadow-orange-200 dark:shadow-none ring-2 ring-white dark:ring-slate-700 cursor-pointer hover:scale-105 transition-transform relative group">
                        <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="w-full h-full object-cover">
                        <div class="absolute inset-0 bg-white/20 opacity-0 group-hover:opacity-100 transition-opacity"></div>
                    </div>
                </a>
            </div>
        </div>
    </header>

    {{-- Main Portal Content --}}
    <main
        class="flex-1 w-full px-4 sm:px-8 lg:px-12 py-8 sm:py-10 space-y-6"
        x-data="{
            lockedModalOpen: @js((bool) (session('alumni_locked', false) || session('capstone_locked', false))),
            lockedType: @js(session('capstone_locked', false) ? 'capstone' : 'alumni'),
            lockedBadge: @js(session('capstone_locked', false) ? 'Khusus Semester 6' : 'Khusus Lulusan'),
            lockedTitle: @js(session('locked_title') ?? (session('capstone_locked', false) ? 'Modul Khusus Mahasiswa Semester 6' : 'Anda Belum Berstatus Alumni')),
            lockedMessage: @js(session('locked_message') ?? (session('capstone_locked', false) ? 'Modul Bimbingan Capstone Project aktif otomatis untuk mahasiswa Semester 6.' : 'Modul Pengelolaan Alumni hanya dapat diakses setelah status kelulusan Anda terverifikasi di sistem.')),
            dosenSurveyModalOpen: false,
            dosenReminderKey: 'sibima_dosen_survey_dismissed_' + @js($activePeriod?->id ?? date('Y')),
            mahasiswaSurveyModalOpen: false,
            mahasiswaReminderKey: 'sibima_mahasiswa_survey_dismissed_' + @js($activePeriod?->id ?? date('Y')),
            mitraSurveyModalOpen: false,
            mitraReminderKey: 'sibima_mitra_survey_dismissed_' + @js($activePeriod?->id ?? date('Y')),
            init() {
                if (@json($showDosenSurveyReminder ?? false) && !sessionStorage.getItem(this.dosenReminderKey)) {
                    this.dosenSurveyModalOpen = true;
                }
                if (@json($showMahasiswaSurveyReminder ?? false) && !sessionStorage.getItem(this.mahasiswaReminderKey)) {
                    this.mahasiswaSurveyModalOpen = true;
                }
                if (@json($showMitraSurveyReminder ?? false) && !sessionStorage.getItem(this.mitraReminderKey)) {
                    this.mitraSurveyModalOpen = true;
                }
            },
            dismissDosenSurvey() {
                sessionStorage.setItem(this.dosenReminderKey, '1');
                this.dosenSurveyModalOpen = false;
            },
            dismissMahasiswaSurvey() {
                sessionStorage.setItem(this.mahasiswaReminderKey, '1');
                this.mahasiswaSurveyModalOpen = false;
            },
            dismissMitraSurvey() {
                sessionStorage.setItem(this.mitraReminderKey, '1');
                this.mitraSurveyModalOpen = false;
            }
        }"
    >
        @php
            $modCount = count($modules);
            $portalContainerMaxClass = match ($modCount) {
                1 => 'max-w-sm',
                2 => 'max-w-2xl',
                3 => 'max-w-4xl',
                5, 6 => 'max-w-5xl',
                default => 'max-w-7xl',
            };
        @endphp
        <div class="{{ $portalContainerMaxClass }} mx-auto space-y-3">
        @if($whatsappMaintenance ?? false)
            <div role="alert" class="bg-white dark:bg-slate-900 border border-slate-200/90 dark:border-slate-800 border-l-4 border-l-rose-500 rounded-2xl p-4 sm:px-5 sm:py-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3.5 sm:gap-4 shadow-sm">
                <div class="flex items-start gap-3.5 min-w-0">
                    <span class="w-10 h-10 rounded-xl bg-rose-50 dark:bg-rose-950/50 border border-rose-200/70 dark:border-rose-800/60 text-rose-600 dark:text-rose-300 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2 mb-1">
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-rose-50 text-rose-700 border border-rose-200/80 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60">
                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                Maintenance
                            </span>
                            <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Pengumuman Layanan</span>
                        </div>
                        <p class="text-sm font-bold text-slate-900 dark:text-slate-100 leading-snug">Layanan Notifikasi WhatsApp Sedang Maintenance</p>
                        <p class="text-xs text-slate-600 dark:text-slate-400 mt-0.5 leading-relaxed">
                            Seluruh notifikasi WhatsApp SIBIMA sedang dimatikan sementara selama pemeliharaan. Pantau informasi terbaru melalui dashboard atau ikon lonceng notifikasi.
                        </p>
                    </div>
                </div>
                <div class="shrink-0">
                    <span class="inline-flex items-center gap-2 h-10 px-3.5 rounded-xl bg-rose-50/70 dark:bg-rose-950/40 border border-rose-200/80 dark:border-rose-800/60 text-xs font-semibold text-rose-700 dark:text-rose-300 whitespace-nowrap">
                        <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                        WA Nonaktif Sementara
                    </span>
                </div>
            </div>
        @endif

        @if($showMahasiswaSurveyReminder ?? false)
            <div class="bg-white dark:bg-slate-900 border border-slate-200/90 dark:border-slate-800 border-l-4 border-l-amber-500 rounded-2xl p-4 sm:px-5 sm:py-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3.5 sm:gap-4 shadow-sm">
                <div class="flex items-start gap-3.5 min-w-0">
                    <span class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-950/50 border border-amber-200/70 dark:border-amber-800/60 text-amber-600 dark:text-amber-300 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2 mb-1">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-amber-50 text-amber-700 border border-amber-200/80 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">
                                Survei{{ $activePeriod ? ' · ' . $activePeriod->name : '' }}
                            </span>
                        </div>
                        <p class="text-sm font-bold text-slate-900 dark:text-slate-100 leading-snug">Himbauan Pengisian Survei Kepuasan Mahasiswa</p>
                        <p class="text-xs text-slate-600 dark:text-slate-400 mt-0.5 leading-relaxed">
                            Anda masih memiliki {{ count($pendingMahasiswaSurveys ?? []) }} survei kepuasan yang belum diisi:
                            <span class="font-semibold text-slate-800 dark:text-slate-200">{{ collect($pendingMahasiswaSurveys ?? [])->pluck('title')->implode(', ') }}</span>.
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    @foreach($pendingMahasiswaSurveys ?? [] as $pendingSurvey)
                        <a href="{{ $pendingSurvey['url'] }}"
                           class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 text-white text-xs font-semibold shadow-sm inline-flex items-center justify-center gap-1.5 transition-colors whitespace-nowrap">
                            <span>Isi {{ $pendingSurvey['key'] === 'mahasiswa' ? 'Layanan Kemahasiswaan' : 'Proses Pendidikan' }}</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" /></svg>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
        @if($showMitraSurveyReminder ?? false)
            <div class="bg-white dark:bg-slate-900 border border-slate-200/90 dark:border-slate-800 border-l-4 border-l-amber-500 rounded-2xl p-4 sm:px-5 sm:py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3.5 sm:gap-4 shadow-sm">
                <div class="flex items-start gap-3.5 min-w-0">
                    <span class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-950/50 border border-amber-200/70 dark:border-amber-800/60 text-amber-600 dark:text-amber-300 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2 mb-1">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-amber-50 text-amber-700 border border-amber-200/80 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">
                                Survei{{ $activePeriod ? ' · ' . $activePeriod->name : '' }}
                            </span>
                        </div>
                        <p class="text-sm font-bold text-slate-900 dark:text-slate-100 leading-snug">Himbauan Pengisian Survei Kepuasan Mitra</p>
                        <p class="text-xs text-slate-600 dark:text-slate-400 mt-0.5 leading-relaxed">
                            @if($activePeriod)
                                Anda belum mengisi Survei Kepuasan Mitra Terhadap Manajemen Fakultas pada periode <strong class="font-semibold text-slate-800 dark:text-slate-200">{{ $activePeriod->name }}</strong>.
                            @else
                                Anda belum mengisi Survei Kepuasan Mitra Terhadap Manajemen Fakultas.
                            @endif
                            Masukan Bapak/Ibu sangat berarti bagi peningkatan mutu layanan kerja sama fakultas.
                        </p>
                    </div>
                </div>
                <a href="{{ route('tracer-study.satisfaction.form', 'mitra') }}"
                   class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 text-white text-xs font-semibold shadow-sm inline-flex items-center justify-center gap-1.5 transition-colors shrink-0 whitespace-nowrap">
                    <span>Isi Survei Sekarang</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" /></svg>
                </a>
            </div>
        @endif
        @if($showDosenSurveyReminder ?? false)
            <div class="bg-white dark:bg-slate-900 border border-slate-200/90 dark:border-slate-800 border-l-4 border-l-amber-500 rounded-2xl p-4 sm:px-5 sm:py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3.5 sm:gap-4 shadow-sm">
                <div class="flex items-start gap-3.5 min-w-0">
                    <span class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-950/50 border border-amber-200/70 dark:border-amber-800/60 text-amber-600 dark:text-amber-300 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2 mb-1">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-amber-50 text-amber-700 border border-amber-200/80 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">
                                Survei{{ $activePeriod ? ' · ' . $activePeriod->name : '' }}
                            </span>
                        </div>
                        <p class="text-sm font-bold text-slate-900 dark:text-slate-100 leading-snug">Himbauan Pengisian Survei Kepuasan Dosen</p>
                        <p class="text-xs text-slate-600 dark:text-slate-400 mt-0.5 leading-relaxed">
                            @if($activePeriod)
                                Anda belum mengisi Survei Kepuasan Dosen Terhadap Layanan Manajemen Fakultas pada periode <strong class="font-semibold text-slate-800 dark:text-slate-200">{{ $activePeriod->name }}</strong>.
                            @else
                                Anda belum mengisi Survei Kepuasan Dosen Terhadap Layanan Manajemen Fakultas.
                            @endif
                            Partisipasi Bapak/Ibu sangat membantu peningkatan mutu layanan fakultas.
                        </p>
                    </div>
                </div>
                <a href="{{ route('tracer-study.satisfaction.form', 'dosen') }}"
                   class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 text-white text-xs font-semibold shadow-sm inline-flex items-center justify-center gap-1.5 transition-colors shrink-0 whitespace-nowrap">
                    <span>Isi Survei Sekarang</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" /></svg>
                </a>
            </div>
        @endif
        @if(session('info'))
            <div class="bg-white dark:bg-slate-900 border border-slate-200/90 dark:border-slate-800 border-l-4 border-l-amber-500 rounded-2xl p-4 sm:px-5 sm:py-3.5 flex items-start sm:items-center gap-3.5 shadow-sm">
                <span class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-950/50 border border-amber-200/70 dark:border-amber-800/60 text-amber-600 dark:text-amber-300 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </span>
                <div class="min-w-0">
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-amber-50 text-amber-700 border border-amber-200/80 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60 mb-1">
                        Info
                    </span>
                    <p class="text-xs sm:text-sm font-semibold text-slate-800 dark:text-slate-100 leading-relaxed">{{ session('info') }}</p>
                </div>
            </div>
        @endif
        </div>

        {{-- Modern App Launcher (Sample 3) --}}
        <div
            x-data="{
                portalSearch: '',
                totalModules: {{ count($modules) }},
                match(text) {
                    const q = this.portalSearch.trim().toLowerCase();
                    return !q || text.toLowerCase().includes(q);
                }
            }"
            class="{{ $portalContainerMaxClass }} mx-auto space-y-8 pt-3"
        >
            {{-- Centered Welcome & Search --}}
            <section class="text-center space-y-3">
                <div class="flex flex-wrap items-center justify-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold {{ $activePeriod ? 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 shadow-2xs' : 'bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $activePeriod ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                        {{ $activePeriod ? 'SIBIMA · ' . $activePeriod->name : 'Periode Akademik Belum Diaktifkan' }}
                    </span>
                    @if(in_array($user->role, ['admin', 'kaprodi'], true))
                        <a href="{{ route('admin.academic-periods.index') }}" class="text-xs font-semibold text-orange-600 dark:text-orange-400 hover:underline">
                            Kelola Periode &rarr;
                        </a>
                    @endif
                </div>

                <h1 class="text-3xl sm:text-4xl font-extrabold text-slate-900 dark:text-white tracking-tight">
                    Pilih Modul Kerja Anda
                </h1>
                <p class="text-sm sm:text-base text-slate-500 dark:text-slate-400 max-w-2xl mx-auto">
                    Selamat datang, <span class="font-semibold text-slate-700 dark:text-slate-200">{{ $user->name }}</span>. Pilih layanan akademik yang ingin Anda akses hari ini.
                </p>

                @if(count($modules) >= 4)
                    <div class="max-w-lg mx-auto pt-2">
                        <div class="relative">
                            <svg class="w-5 h-5 text-slate-400 absolute left-4 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z" />
                            </svg>
                            <input
                                type="search"
                                x-model="portalSearch"
                                placeholder="Cari modul (mis. Tugas Akhir, MBKM, LMS)..."
                                aria-label="Cari modul portal"
                                class="w-full h-12 pl-12 pr-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 placeholder:text-slate-400 shadow-sm focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition-all"
                            />
                        </div>
                    </div>
                @endif
            </section>

            {{-- Compact App Launcher Grid (Aligned with Container Width) --}}
            @php
                $launcherGridClass = match ($modCount) {
                    1 => 'grid-cols-1',
                    2 => 'grid-cols-1 sm:grid-cols-2',
                    3 => 'grid-cols-1 sm:grid-cols-3',
                    5, 6 => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3',
                    default => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-4',
                };
            @endphp
            <section class="grid {{ $launcherGridClass }} gap-5">
                @foreach($modules as $mod)
                    @php
                        $isAvailable = (bool) ($mod['is_available'] ?? false);
                        $searchBlob = $mod['name'] . ' ' . ($mod['short_name'] ?? '') . ' ' . ($mod['tagline'] ?? '') . ' ' . ($mod['description'] ?? '');
                        $accentClasses = match ($mod['accent']) {
                            'blue' => [
                                'icon_bg' => 'bg-blue-50 text-blue-600 border-blue-200/80 dark:bg-blue-950/50 dark:text-blue-300 dark:border-blue-800/60',
                                'hover' => 'hover:border-blue-300 dark:hover:border-blue-600',
                            ],
                            'emerald' => [
                                'icon_bg' => 'bg-emerald-50 text-emerald-600 border-emerald-200/80 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800/60',
                                'hover' => 'hover:border-emerald-300 dark:hover:border-emerald-600',
                            ],
                            'teal' => [
                                'icon_bg' => 'bg-teal-50 text-teal-600 border-teal-200/80 dark:bg-teal-950/50 dark:text-teal-300 dark:border-teal-800/60',
                                'hover' => 'hover:border-teal-300 dark:hover:border-teal-600',
                            ],
                            'indigo' => [
                                'icon_bg' => 'bg-indigo-50 text-indigo-600 border-indigo-200/80 dark:bg-indigo-950/50 dark:text-indigo-300 dark:border-indigo-800/60',
                                'hover' => 'hover:border-indigo-300 dark:hover:border-indigo-600',
                            ],
                            'amber' => [
                                'icon_bg' => 'bg-amber-50 text-amber-600 border-amber-200/80 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800/60',
                                'hover' => 'hover:border-amber-300 dark:hover:border-amber-600',
                            ],
                            'rose' => [
                                'icon_bg' => 'bg-rose-50 text-rose-600 border-rose-200/80 dark:bg-rose-950/50 dark:text-rose-300 dark:border-rose-800/60',
                                'hover' => 'hover:border-rose-300 dark:hover:border-rose-600',
                            ],
                            'slate' => [
                                'icon_bg' => 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700',
                                'hover' => 'hover:border-slate-400 dark:hover:border-slate-500',
                            ],
                            default => [
                                'icon_bg' => 'bg-orange-50 text-orange-600 border-orange-200/80 dark:bg-orange-950/50 dark:text-orange-300 dark:border-orange-800/60',
                                'hover' => 'hover:border-orange-300 dark:hover:border-orange-500',
                            ],
                        };
                    @endphp

                    @if($isAvailable && !($mod['is_locked'] ?? false))
                        <a
                            href="{{ $mod['switch_url'] }}"
                            x-show="match(@js($searchBlob))"
                            title="{{ $mod['description'] }}"
                            class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 {{ $accentClasses['hover'] }} hover:shadow-md hover:-translate-y-0.5 rounded-2xl p-7 sm:p-8 min-h-[250px] text-center shadow-sm transition-all flex flex-col items-center gap-4"
                        >
                            <div class="w-20 h-20 rounded-2xl bg-white p-1.5 shadow-sm ring-1 ring-slate-200/70 dark:ring-slate-700/80 flex items-center justify-center shrink-0 overflow-hidden group-hover:scale-105 transition-transform">
                                @if(in_array($mod['key'], ['perwalian', 'mbkm', 'skripsi', 'capstone', 'alumni', 'tracer_study', 'executive', 'sistem'], true) && file_exists(public_path('images/portal-icons/' . $mod['key'] . '.jpg')))
                                    <img src="{{ asset('images/portal-icons/' . $mod['key'] . '.jpg') }}"
                                         alt="{{ $mod['name'] }}"
                                         loading="lazy"
                                         class="w-full h-full object-contain rounded-xl">
                                @elseif($mod['key'] === 'capstone')
                                    <div class="w-full h-full rounded-xl bg-teal-50 border border-teal-100 flex items-center justify-center">
                                        <svg class="w-9 h-9 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
                                    </div>
                                @else
                                    <svg class="w-8 h-8 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M12 14l9-5-9-5-9 5 9 5z" /></svg>
                                @endif
                            </div>

                            <div class="space-y-1.5">
                                <h2 class="text-base font-bold text-slate-900 dark:text-white leading-snug group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors">
                                    {{ $mod['name'] }}
                                </h2>
                                <p class="text-xs text-slate-500 dark:text-slate-400 line-clamp-2 leading-relaxed">
                                    {{ $mod['tagline'] }}
                                </p>
                            </div>

                            @if($mod['is_last'])
                                <span class="mt-auto inline-flex items-center px-3 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">
                                    Terakhir Dibuka
                                </span>
                            @else
                                <span class="mt-auto inline-flex items-center gap-1 text-xs font-semibold text-slate-400 dark:text-slate-500 group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors">
                                    <span>Buka Modul</span>
                                    <svg class="w-4 h-4 group-hover:translate-x-0.5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                                </span>
                            @endif
                        </a>
                    @elseif($isAvailable && ($mod['is_locked'] ?? false))
                        <button
                            type="button"
                            x-show="match(@js($searchBlob))"
                            @click="lockedType = @js($mod['lock_type'] ?? 'alumni'); lockedBadge = @js($mod['lock_badge'] ?? 'Terkunci'); lockedTitle = @js($mod['lock_title'] ?? 'Akses Dibatasi'); lockedMessage = @js($mod['lock_message'] ?? 'Anda belum memenuhi syarat untuk mengakses modul ini.'); lockedModalOpen = true"
                            class="group bg-white/90 dark:bg-slate-900/90 border border-slate-200 dark:border-slate-800 hover:border-amber-300 dark:hover:border-amber-700 hover:shadow-md rounded-2xl p-7 sm:p-8 min-h-[250px] text-center shadow-sm transition-all flex flex-col items-center gap-4 cursor-pointer"
                        >
                            <div class="w-20 h-20 rounded-2xl bg-white p-1.5 shadow-sm ring-1 ring-slate-200/70 dark:ring-slate-700/80 opacity-85 flex items-center justify-center shrink-0 overflow-hidden">
                                @if(in_array($mod['key'], ['perwalian', 'mbkm', 'skripsi', 'capstone', 'alumni', 'tracer_study', 'executive', 'sistem'], true) && file_exists(public_path('images/portal-icons/' . $mod['key'] . '.jpg')))
                                    <img src="{{ asset('images/portal-icons/' . $mod['key'] . '.jpg') }}"
                                         alt="{{ $mod['name'] }}"
                                         loading="lazy"
                                         class="w-full h-full object-contain rounded-xl grayscale-[35%]">
                                @elseif($mod['key'] === 'capstone')
                                    <div class="w-full h-full rounded-xl bg-teal-50/70 border border-teal-100 flex items-center justify-center grayscale-[35%]">
                                        <svg class="w-9 h-9 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
                                    </div>
                                @else
                                    <svg class="w-8 h-8 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5" /></svg>
                                @endif
                            </div>

                            <div class="space-y-1.5">
                                <h2 class="text-base font-bold text-slate-700 dark:text-slate-200 leading-snug group-hover:text-amber-700 dark:group-hover:text-amber-300 transition-colors">
                                    {{ $mod['name'] }}
                                </h2>
                                <p class="text-xs text-slate-500 dark:text-slate-400 line-clamp-2 leading-relaxed">
                                    {{ $mod['tagline'] }}
                                </p>
                            </div>

                            <span class="mt-auto inline-flex items-center gap-1 px-3 py-1 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                                <span>{{ $mod['lock_badge'] ?? 'Terkunci' }}</span>
                            </span>
                        </button>
                    @else
                        <div
                            x-show="match(@js($searchBlob))"
                            aria-disabled="true"
                            class="bg-white/75 dark:bg-slate-900/75 border border-dashed border-slate-200 dark:border-slate-800 rounded-2xl p-7 sm:p-8 min-h-[250px] text-center opacity-75 cursor-not-allowed select-none flex flex-col items-center gap-4"
                        >
                            <div class="w-20 h-20 rounded-2xl bg-white p-1.5 shadow-sm ring-1 ring-slate-200/70 dark:ring-slate-700/80 opacity-65 flex items-center justify-center shrink-0 overflow-hidden">
                                @if(in_array($mod['key'], ['perwalian', 'mbkm', 'skripsi', 'capstone', 'alumni', 'tracer_study', 'executive', 'sistem'], true) && file_exists(public_path('images/portal-icons/' . $mod['key'] . '.jpg')))
                                    <img src="{{ asset('images/portal-icons/' . $mod['key'] . '.jpg') }}"
                                         alt="{{ $mod['name'] }}"
                                         loading="lazy"
                                         class="w-full h-full object-contain rounded-xl grayscale">
                                @else
                                    <svg class="w-8 h-8 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                                @endif
                            </div>
                            <div class="space-y-1.5">
                                <h2 class="text-base font-bold text-slate-700 dark:text-slate-200 leading-snug">{{ $mod['name'] }}</h2>
                                <p class="text-xs text-slate-500 dark:text-slate-400 line-clamp-2 leading-relaxed">{{ $mod['tagline'] }}</p>
                            </div>
                            @if($mod['is_disabled'] ?? false)
                                <span class="mt-auto inline-flex items-center gap-1 px-3 py-1 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600 border border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                                    <span>{{ $mod['disabled_badge'] ?? 'Tidak Tersedia' }}</span>
                                </span>
                            @else
                                <span class="mt-auto px-3 py-1 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">
                                    Coming Soon
                                </span>
                            @endif
                        </div>
                    @endif
                @endforeach
            </section>
        </div>

        {{-- Bottom Utility Strips aligned with launcher --}}
        <div class="{{ $portalContainerMaxClass }} mx-auto space-y-3">
        {{-- Compact Birthday Strip (Sample 1) --}}
        <x-birthday-strip :birthdays="$todayBirthdays ?? collect()" :wishedUserIds="$wishedUserIds ?? []" />

        {{-- WhatsApp Bot Contact Save Strip (hidden during maintenance) --}}
        @if(!($whatsappMaintenance ?? false))
            @php
                $botNumberRaw = config('services.whatsapp.bot_number') ?: env('WHATSAPP_BOT_NUMBER', '');
                $botNumberFormatted = $botNumberRaw ? \App\Helpers\PhoneHelper::formatForWhatsApp($botNumberRaw) : null;
            @endphp
            @if($botNumberRaw)
                <div
                    x-data="{ dismissed: localStorage.getItem('hide_wa_bot_banner') === 'true' }"
                    x-show="!dismissed"
                    x-cloak
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 scale-100"
                    x-transition:leave-end="opacity-0 scale-95"
                    class="bg-white dark:bg-slate-900 border border-slate-200/90 dark:border-slate-800 border-l-4 border-l-emerald-500 rounded-2xl p-4 sm:px-5 sm:py-4 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3.5 sm:gap-4"
                >
                    <div class="flex items-start sm:items-center gap-3.5 min-w-0">
                        <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200/70 dark:border-emerald-800/60 text-emerald-600 dark:text-emerald-300 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2 mb-1">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200/80 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                                    WhatsApp Bot
                                </span>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md font-mono text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-200/80 dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700">
                                    {{ $botNumberRaw }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                                Simpan nomor bot di atas ke kontak HP Anda agar notifikasi akademik (bimbingan TA, perwalian, MBKM, revisi, &amp; jadwal sidang) masuk lancar tanpa terblokir.
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 shrink-0 w-full sm:w-auto">
                        @if($botNumberFormatted)
                            <a
                                href="https://wa.me/{{ $botNumberFormatted }}?text={{ urlencode('Halo Bot SIBIMA, saya menyimpan nomor ini untuk menerima notifikasi akademik.') }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="flex-1 sm:flex-none h-10 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 dark:bg-emerald-600 dark:hover:bg-emerald-500 text-white text-xs font-semibold shadow-sm inline-flex items-center justify-center gap-1.5 transition-colors whitespace-nowrap"
                            >
                                <svg class="w-3.5 h-3.5 fill-current shrink-0" viewBox="0 0 24 24" aria-hidden="true"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
                                <span>Chat / Simpan Bot</span>
                            </a>
                        @endif
                        <button
                            type="button"
                            @click="dismissed = true; localStorage.setItem('hide_wa_bot_banner', 'true')"
                            class="w-9 h-9 rounded-xl bg-white hover:bg-slate-50 text-slate-500 hover:text-slate-800 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-400 dark:hover:text-slate-100 border border-slate-200 dark:border-slate-700 transition-colors flex items-center justify-center shrink-0 cursor-pointer"
                            title="Tutup pemberitahuan"
                            aria-label="Tutup pemberitahuan bot WhatsApp"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                </div>
            @endif
        @endif
        </div>

        {{-- Modal Informasi Modul Khusus Lulusan / Alumni --}}
        <div
            x-show="lockedModalOpen"
            x-cloak
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @keydown.escape.window="lockedModalOpen = false"
            class="fixed inset-0 !mt-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm"
            role="dialog"
            aria-modal="true"
            aria-labelledby="alumni-locked-modal-title"
        >
            <div
                @click.away="lockedModalOpen = false"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                x-transition:leave-end="opacity-0 scale-95 translate-y-2"
                class="relative w-full max-w-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl overflow-hidden"
            >
                <button
                    type="button"
                    @click="lockedModalOpen = false"
                    aria-label="Tutup dialog"
                    class="absolute top-4 right-4 w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>

                <div class="px-6 pt-7 pb-6 space-y-5">
                    <div class="flex flex-col items-center text-center">
                        <div class="w-14 h-14 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 ring-4 ring-amber-50/70 dark:ring-amber-950/30 text-amber-600 dark:text-amber-400 flex items-center justify-center mb-4">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                        </div>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold uppercase tracking-wider bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60 mb-2" x-text="lockedBadge"></span>
                        <h3 id="alumni-locked-modal-title" class="text-lg font-bold text-slate-800 dark:text-slate-100 tracking-tight" x-text="lockedTitle"></h3>
                        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1.5 leading-relaxed max-w-sm" x-text="lockedMessage"></p>
                    </div>

                    <div x-show="lockedType === 'alumni'" class="rounded-xl bg-slate-50/80 dark:bg-slate-800/50 border border-slate-200/80 dark:border-slate-700/80 p-4 space-y-3">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            Syarat Aktivasi Otomatis
                        </p>
                        <div class="space-y-2.5">
                            <div class="flex items-start gap-2.5">
                                <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                <div class="text-xs leading-relaxed">
                                    <span class="font-semibold text-slate-700 dark:text-slate-200">Yudisium / SKL Disetujui</span>
                                    <span class="text-slate-500 dark:text-slate-400"> &mdash; Pengajuan kelulusan telah diverifikasi prodi.</span>
                                </div>
                            </div>
                            <div class="flex items-start gap-2.5">
                                <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                <div class="text-xs leading-relaxed">
                                    <span class="font-semibold text-slate-700 dark:text-slate-200">Tugas Akhir Selesai</span>
                                    <span class="text-slate-500 dark:text-slate-400"> &mdash; Seluruh tahapan skripsi telah dinyatakan rampung.</span>
                                </div>
                            </div>
                            <div class="flex items-start gap-2.5">
                                <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                <div class="text-xs leading-relaxed">
                                    <span class="font-semibold text-slate-700 dark:text-slate-200">Status PDDIKTI Lulus</span>
                                    <span class="text-slate-500 dark:text-slate-400"> &mdash; Tercatat lulus di Neo Feeder atau terdaftar di data alumni.</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div x-show="lockedType === 'capstone'" x-cloak class="rounded-xl bg-slate-50/80 dark:bg-slate-800/50 border border-slate-200/80 dark:border-slate-700/80 p-4 space-y-3">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            Syarat Akses Capstone Project
                        </p>
                        <div class="space-y-2.5">
                            <div class="flex items-start gap-2.5">
                                <svg class="w-4 h-4 text-teal-600 dark:text-teal-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                <div class="text-xs leading-relaxed">
                                    <span class="font-semibold text-slate-700 dark:text-slate-200">Mahasiswa Semester 6</span>
                                    <span class="text-slate-500 dark:text-slate-400"> &mdash; Modul terbuka otomatis sesuai angkatan dan periode akademik aktif.</span>
                                </div>
                            </div>
                            <div class="flex items-start gap-2.5">
                                <svg class="w-4 h-4 text-teal-600 dark:text-teal-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                <div class="text-xs leading-relaxed">
                                    <span class="font-semibold text-slate-700 dark:text-slate-200">Riwayat / Mengulang (Sem &gt; 6)</span>
                                    <span class="text-slate-500 dark:text-slate-400"> &mdash; Hubungi Kaprodi agar data proyek lama atau tim Anda dimasukkan ke sistem.</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <button
                        type="button"
                        @click="lockedModalOpen = false"
                        class="w-full h-11 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-sm font-semibold shadow-sm transition-colors cursor-pointer"
                    >
                        Saya Mengerti
                    </button>
                </div>
            </div>
        </div>

        {{-- Modal Himbauan Survei Kepuasan Dosen (1x per sesi login) --}}
        <div
            x-show="dosenSurveyModalOpen"
            x-cloak
            @keydown.escape.window="dismissDosenSurvey()"
            class="fixed inset-0 !mt-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm"
            role="dialog"
            aria-modal="true"
            aria-labelledby="dosen-survey-reminder-title"
        >
            <div @click.away="dismissDosenSurvey()" class="relative w-full max-w-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl overflow-hidden">
                <button type="button" @click="dismissDosenSurvey()" aria-label="Tutup himbauan" class="absolute top-4 right-4 w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
                <div class="px-6 pt-7 pb-6 text-center space-y-4">
                    <div class="w-14 h-14 mx-auto rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 ring-4 ring-amber-50/70 dark:ring-amber-950/30 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    </div>
                    <div>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold uppercase tracking-wider bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60 mb-2">
                            {{ $activePeriod ? 'Periode: ' . $activePeriod->name : 'Survei Kepuasan Dosen' }}
                        </span>
                        <h3 id="dosen-survey-reminder-title" class="text-lg font-bold text-slate-800 dark:text-slate-100">Himbauan Survei Kepuasan Dosen</h3>
                        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1.5 leading-relaxed">
                            Bapak/Ibu tercatat belum mengisi Survei Kepuasan Dosen Terhadap Layanan Manajemen Fakultas pada semester ini. Mohon luangkan waktu sejenak untuk mengisi.
                        </p>
                    </div>
                    <div class="flex flex-col sm:flex-row gap-2.5 pt-2">
                        <button type="button" @click="dismissDosenSurvey()" class="flex-1 h-11 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">
                            Nanti Saja
                        </button>
                        <a href="{{ route('tracer-study.satisfaction.form', 'dosen') }}" class="flex-1 h-11 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center justify-center">
                            Isi Survei Sekarang
                        </a>
                    </div>
                </div>
            </div>
        </div>

        {{-- Modal Himbauan Survei Kepuasan Mahasiswa (1x per sesi login) --}}
        <div
            x-show="mahasiswaSurveyModalOpen"
            x-cloak
            @keydown.escape.window="dismissMahasiswaSurvey()"
            class="fixed inset-0 !mt-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm"
            role="dialog"
            aria-modal="true"
            aria-labelledby="mahasiswa-survey-reminder-title"
        >
            <div @click.away="dismissMahasiswaSurvey()" class="relative w-full max-w-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl overflow-hidden">
                <button type="button" @click="dismissMahasiswaSurvey()" aria-label="Tutup himbauan" class="absolute top-4 right-4 w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
                <div class="px-6 pt-7 pb-6 text-center space-y-4">
                    <div class="w-14 h-14 mx-auto rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 ring-4 ring-amber-50/70 dark:ring-amber-950/30 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    </div>
                    <div>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold uppercase tracking-wider bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60 mb-2">
                            {{ $activePeriod ? 'Periode: ' . $activePeriod->name : 'Survei Kepuasan Mahasiswa' }}
                        </span>
                        <h3 id="mahasiswa-survey-reminder-title" class="text-lg font-bold text-slate-800 dark:text-slate-100">Himbauan Survei Kepuasan Mahasiswa</h3>
                        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1.5 leading-relaxed">
                            Anda memiliki {{ count($pendingMahasiswaSurveys ?? []) }} survei kepuasan yang belum diisi pada semester ini. Partisipasi Anda sangat berarti untuk peningkatan layanan fakultas.
                        </p>
                    </div>
                    @if(count($pendingMahasiswaSurveys ?? []) > 0)
                        <div class="rounded-xl bg-slate-50/80 dark:bg-slate-800/50 border border-slate-200/80 dark:border-slate-700/80 p-3 text-left space-y-2">
                            @foreach($pendingMahasiswaSurveys as $pendingItem)
                                <a href="{{ $pendingItem['url'] }}"
                                   class="flex items-center justify-between gap-2 px-2.5 py-2 rounded-lg bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-700 hover:border-orange-300 dark:hover:border-orange-700 transition">
                                    <span class="flex items-center gap-2 text-xs font-semibold text-slate-700 dark:text-slate-200">
                                        <span class="w-2 h-2 rounded-full bg-amber-500 shrink-0"></span>
                                        <span>{{ $pendingItem['title'] }}</span>
                                    </span>
                                    <svg class="w-3.5 h-3.5 text-orange-600 dark:text-orange-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                </a>
                            @endforeach
                        </div>
                    @endif
                    <div class="flex flex-col sm:flex-row gap-2.5 pt-2">
                        <button type="button" @click="dismissMahasiswaSurvey()" class="flex-1 h-11 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">
                            Nanti Saja
                        </button>
                        <a href="{{ count($pendingMahasiswaSurveys ?? []) === 1 ? $pendingMahasiswaSurveys[0]['url'] : route('tracer-study.employer-surveys') }}" class="flex-1 h-11 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center justify-center">
                            {{ count($pendingMahasiswaSurveys ?? []) > 1 ? 'Lihat Daftar Survei' : 'Isi Survei Sekarang' }}
                        </a>
                    </div>
                </div>
            </div>
        </div>

        {{-- Modal Himbauan Survei Kepuasan Mitra (1x per sesi login) --}}
        <div
            x-show="mitraSurveyModalOpen"
            x-cloak
            @keydown.escape.window="dismissMitraSurvey()"
            class="fixed inset-0 !mt-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm"
            role="dialog"
            aria-modal="true"
            aria-labelledby="mitra-survey-reminder-title"
        >
            <div @click.away="dismissMitraSurvey()" class="relative w-full max-w-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl overflow-hidden">
                <button type="button" @click="dismissMitraSurvey()" aria-label="Tutup himbauan" class="absolute top-4 right-4 w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
                <div class="px-6 pt-7 pb-6 text-center space-y-4">
                    <div class="w-14 h-14 mx-auto rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 ring-4 ring-amber-50/70 dark:ring-amber-950/30 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    </div>
                    <div>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold uppercase tracking-wider bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60 mb-2">
                            {{ $activePeriod ? 'Periode: ' . $activePeriod->name : 'Survei Kepuasan Mitra' }}
                        </span>
                        <h3 id="mitra-survey-reminder-title" class="text-lg font-bold text-slate-800 dark:text-slate-100">Himbauan Survei Kepuasan Mitra</h3>
                        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1.5 leading-relaxed">
                            Bapak/Ibu Mitra tercatat belum mengisi Survei Kepuasan Mitra Terhadap Manajemen Fakultas pada semester ini. Mohon luangkan waktu sejenak untuk mengisi.
                        </p>
                    </div>
                    <div class="flex flex-col sm:flex-row gap-2.5 pt-2">
                        <button type="button" @click="dismissMitraSurvey()" class="flex-1 h-11 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">
                            Nanti Saja
                        </button>
                        <a href="{{ route('tracer-study.satisfaction.form', 'mitra') }}" class="flex-1 h-11 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center justify-center">
                            Isi Survei Sekarang
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </main>
    <x-toast />
</body>
</html>

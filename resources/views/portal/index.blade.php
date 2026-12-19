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
            lockedModalOpen: @json((bool) session('alumni_locked', false)),
            lockedTitle: 'Anda Belum Berstatus Alumni',
            lockedMessage: 'Modul Pengelolaan Alumni hanya dapat diakses setelah status kelulusan Anda terverifikasi di sistem.',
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
        @if($whatsappMaintenance ?? false)
            <div role="alert" class="p-4 sm:p-5 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 flex flex-col lg:flex-row lg:items-center justify-between gap-4 shadow-sm">
                <div class="flex items-start gap-3">
                    <span class="w-10 h-10 rounded-xl bg-rose-100 dark:bg-rose-900/60 text-rose-700 dark:text-rose-300 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
                    </span>
                    <div>
                        <div class="flex flex-wrap items-center gap-2 mb-1">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-rose-100 text-rose-800 border border-rose-200 dark:bg-rose-900/60 dark:text-rose-200 dark:border-rose-800/80">
                                Pengumuman
                            </span>
                            <span class="text-[11px] font-semibold text-rose-700 dark:text-rose-300">Maintenance Layanan</span>
                        </div>
                        <p class="text-sm font-bold text-rose-950 dark:text-rose-100">Layanan Notifikasi WhatsApp Sedang Maintenance</p>
                        <p class="text-xs text-rose-800 dark:text-rose-200 mt-0.5 leading-relaxed">
                            Seluruh notifikasi WhatsApp SIBIMA sedang dimatikan sementara selama proses pemeliharaan berlangsung. Silakan pantau pembaruan informasi secara berkala langsung melalui dashboard atau ikon lonceng notifikasi di aplikasi.
                        </p>
                    </div>
                </div>
                <div class="shrink-0">
                    <span class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white/80 dark:bg-slate-900/70 border border-rose-200 dark:border-rose-800/60 text-xs font-semibold text-rose-800 dark:text-rose-200">
                        <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                        Status WA: Nonaktif Sementara
                    </span>
                </div>
            </div>
        @endif

        @if($showMahasiswaSurveyReminder ?? false)
            <div class="p-4 sm:p-5 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 flex flex-col lg:flex-row lg:items-center justify-between gap-4 shadow-sm">
                <div class="flex items-start gap-3">
                    <span class="w-10 h-10 rounded-xl bg-amber-100 dark:bg-amber-900/60 text-amber-700 dark:text-amber-300 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                    </span>
                    <div>
                        <p class="text-sm font-bold text-amber-950 dark:text-amber-100">Himbauan Pengisian Survei Kepuasan Mahasiswa</p>
                        <p class="text-xs text-amber-800 dark:text-amber-200 mt-0.5 leading-relaxed">
                            Anda masih memiliki {{ count($pendingMahasiswaSurveys ?? []) }} survei kepuasan yang belum diisi
                            @if($activePeriod) pada periode <strong>{{ $activePeriod->name }}</strong> @endif:
                            <span class="font-semibold">{{ collect($pendingMahasiswaSurveys ?? [])->pluck('title')->implode(', ') }}</span>.
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    @foreach($pendingMahasiswaSurveys ?? [] as $pendingSurvey)
                        <a href="{{ $pendingSurvey['url'] }}"
                           class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                            <span>Isi {{ $pendingSurvey['key'] === 'mahasiswa' ? 'Layanan Kemahasiswaan' : 'Proses Pendidikan' }}</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" /></svg>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
        @if($showMitraSurveyReminder ?? false)
            <div class="p-4 sm:p-5 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm">
                <div class="flex items-start gap-3">
                    <span class="w-10 h-10 rounded-xl bg-amber-100 dark:bg-amber-900/60 text-amber-700 dark:text-amber-300 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                    </span>
                    <div>
                        <p class="text-sm font-bold text-amber-950 dark:text-amber-100">Himbauan Pengisian Survei Kepuasan Mitra</p>
                        <p class="text-xs text-amber-800 dark:text-amber-200 mt-0.5 leading-relaxed">
                            Anda belum mengisi Survei Kepuasan Mitra Terhadap Manajemen Fakultas
                            @if($activePeriod) pada periode <strong>{{ $activePeriod->name }}</strong> @endif.
                            Masukan Bapak/Ibu sangat berarti bagi peningkatan mutu layanan kerja sama fakultas.
                        </p>
                    </div>
                </div>
                <a href="{{ route('tracer-study.satisfaction.form', 'mitra') }}"
                   class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center justify-center gap-1.5 shrink-0 whitespace-nowrap">
                    <span>Isi Survei Sekarang</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" /></svg>
                </a>
            </div>
        @endif
        @if($showDosenSurveyReminder ?? false)
            <div class="p-4 sm:p-5 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm">
                <div class="flex items-start gap-3">
                    <span class="w-10 h-10 rounded-xl bg-amber-100 dark:bg-amber-900/60 text-amber-700 dark:text-amber-300 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                    </span>
                    <div>
                        <p class="text-sm font-bold text-amber-950 dark:text-amber-100">Himbauan Pengisian Survei Kepuasan Dosen</p>
                        <p class="text-xs text-amber-800 dark:text-amber-200 mt-0.5 leading-relaxed">
                            Anda belum mengisi Survei Kepuasan Dosen Terhadap Layanan Manajemen Fakultas
                            @if($activePeriod) pada periode <strong>{{ $activePeriod->name }}</strong> @endif.
                            Partisipasi Bapak/Ibu sangat membantu peningkatan mutu layanan fakultas.
                        </p>
                    </div>
                </div>
                <a href="{{ route('tracer-study.satisfaction.form', 'dosen') }}"
                   class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center justify-center gap-1.5 shrink-0 whitespace-nowrap">
                    <span>Isi Survei Sekarang</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" /></svg>
                </a>
            </div>
        @endif
        @if(session('info'))
            <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 flex items-center gap-3">
                <span class="w-8 h-8 rounded-full bg-amber-100 dark:bg-amber-900/60 text-amber-700 dark:text-amber-300 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </span>
                <p class="text-xs sm:text-sm font-semibold text-amber-900 dark:text-amber-200">{{ session('info') }}</p>
            </div>
        @endif

        {{-- Greeting & Active Period Header --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-7 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-5">
            <div class="space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $activePeriod ? 'bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $activePeriod ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                        {{ $activePeriod ? 'Periode Aktif: ' . $activePeriod->name : 'Periode Akademik Belum Diaktifkan' }}
                    </span>
                    @if(in_array($user->role, ['admin', 'kaprodi'], true))
                        <a href="{{ route('admin.academic-periods.index') }}" class="text-xs font-semibold text-orange-600 dark:text-orange-400 hover:underline">
                            Kelola Periode &rarr;
                        </a>
                    @endif
                </div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                    Selamat datang, {{ $user->name }}
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                    Pilih layanan bimbingan akademik yang ingin Anda akses. Anda dapat berpindah modul kapan saja dari menu atas.
                </p>
            </div>

            @if($lastModule)
                <div class="p-4 rounded-xl bg-slate-50/80 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shrink-0">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Modul Terakhir Dibuka</p>
                        <p class="text-sm font-bold text-slate-800 dark:text-slate-100 mt-0.5">{{ $lastModule['name'] }}</p>
                    </div>
                    <a
                        href="{{ route('portal.switch', $lastModule['key']) }}"
                        class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center justify-center gap-1.5 transition-colors whitespace-nowrap"
                    >
                        <span>Lanjutkan</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" /></svg>
                    </a>
                </div>
            @endif
        </section>

        {{-- Module Cards Grid --}}
        <section class="grid grid-cols-1 md:grid-cols-3 gap-5">
            @foreach($modules as $mod)
                @php
                    $isAvailable = (bool) ($mod['is_available'] ?? false);
                    $accentClasses = match ($mod['accent']) {
                        'blue' => [
                            'icon_bg' => 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60',
                            'badge' => 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60',
                            'hover' => 'hover:border-blue-300 dark:hover:border-blue-700',
                        ],
                        'emerald' => [
                            'icon_bg' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60',
                            'badge' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60',
                            'hover' => 'hover:border-emerald-300 dark:hover:border-emerald-700',
                        ],
                        'indigo' => [
                            'icon_bg' => 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-950/40 dark:text-indigo-300 dark:border-indigo-800/60',
                            'badge' => 'bg-indigo-50 text-indigo-800 border-indigo-200 dark:bg-indigo-950/40 dark:text-indigo-300 dark:border-indigo-800/60',
                            'hover' => 'hover:border-indigo-300 dark:hover:border-indigo-700',
                        ],
                        'amber' => [
                            'icon_bg' => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
                            'badge' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
                            'hover' => 'hover:border-amber-300 dark:hover:border-amber-700',
                        ],
                        'rose' => [
                            'icon_bg' => 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60',
                            'badge' => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60',
                            'hover' => 'hover:border-rose-300 dark:hover:border-rose-700',
                        ],
                        'slate' => [
                            'icon_bg' => 'bg-slate-100 text-slate-700 border-slate-300 dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700',
                            'badge' => 'bg-slate-100 text-slate-800 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
                            'hover' => 'hover:border-slate-400 dark:hover:border-slate-600',
                        ],
                        default => [
                            'icon_bg' => 'bg-orange-50 text-orange-700 border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800/60',
                            'badge' => 'bg-orange-50 text-orange-800 border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800/60',
                            'hover' => 'hover:border-orange-300 dark:hover:border-orange-700',
                        ],
                    };
                @endphp

                @if($isAvailable && !($mod['is_locked'] ?? false))
                <a
                    href="{{ $mod['switch_url'] }}"
                    class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 {{ $accentClasses['hover'] }} rounded-2xl p-6 shadow-sm hover:shadow-md transition-all flex flex-col justify-between gap-6"
                >
                    <div class="space-y-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="w-12 h-12 rounded-2xl border {{ $accentClasses['icon_bg'] }} flex items-center justify-center shrink-0">
                                @if($mod['key'] === 'perwalian')
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                @elseif($mod['key'] === 'mbkm')
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                                @elseif($mod['key'] === 'alumni')
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>
                                @elseif($mod['key'] === 'tracer_study')
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" /></svg>
                                @elseif($mod['key'] === 'executive')
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z" /></svg>
                                @elseif($mod['key'] === 'sistem')
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                @else
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z" /></svg>
                                @endif
                            </div>

                            @if($mod['is_last'])
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">
                                    Terakhir
                                </span>
                            @endif
                        </div>

                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">{{ $mod['tagline'] }}</p>
                            <h2 class="text-lg font-bold text-slate-800 dark:text-slate-100 mt-1 group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors">
                                {{ $mod['name'] }}
                            </h2>
                            <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-400 leading-relaxed mt-2">
                                {{ $mod['description'] }}
                            </p>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3">
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400 truncate">{{ $mod['status_text'] }}</span>
                        <span class="inline-flex items-center gap-1 text-xs font-bold text-orange-600 dark:text-orange-400 shrink-0 group-hover:translate-x-0.5 transition-transform">
                            <span>Masuk</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                        </span>
                    </div>
                </a>
                @elseif($isAvailable && ($mod['is_locked'] ?? false))
                <button
                    type="button"
                    @click="lockedTitle = @js($mod['lock_title'] ?? 'Anda Belum Berstatus Alumni'); lockedMessage = @js($mod['lock_message'] ?? 'Modul Pengelolaan Alumni hanya aktif bagi mahasiswa yang sudah lulus.'); lockedModalOpen = true"
                    class="text-left group bg-white/90 dark:bg-slate-900/90 border border-slate-200 dark:border-slate-800 hover:border-amber-300 dark:hover:border-amber-700 rounded-2xl p-6 shadow-sm hover:shadow-md transition-all flex flex-col justify-between gap-6 cursor-pointer"
                >
                    <div class="space-y-4 w-full">
                        <div class="flex items-start justify-between gap-3">
                            <div class="w-12 h-12 rounded-2xl border {{ $accentClasses['icon_bg'] }} opacity-80 flex items-center justify-center shrink-0">
                                @if($mod['key'] === 'tracer_study')
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" /></svg>
                                @else
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>
                                @endif
                            </div>

                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">
                                Khusus Lulusan
                            </span>
                        </div>

                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">{{ $mod['tagline'] }}</p>
                            <h2 class="text-lg font-bold text-slate-700 dark:text-slate-200 mt-1 group-hover:text-amber-700 dark:group-hover:text-amber-300 transition-colors">
                                {{ $mod['name'] }}
                            </h2>
                            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 leading-relaxed mt-2">
                                {{ $mod['description'] }}
                            </p>
                        </div>
                    </div>

                    <div class="w-full pt-4 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3">
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400 truncate">{{ $mod['status_text'] }}</span>
                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-amber-700 dark:text-amber-300 shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                            <span>Terkunci</span>
                        </span>
                    </div>
                </button>
                @else
                <div
                    aria-disabled="true"
                    class="bg-white/75 dark:bg-slate-900/75 border border-dashed border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-xs opacity-75 cursor-not-allowed select-none flex flex-col justify-between gap-6"
                >
                    <div class="space-y-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="w-12 h-12 rounded-2xl border {{ $accentClasses['icon_bg'] }} opacity-80 flex items-center justify-center shrink-0">
                                @if($mod['key'] === 'perwalian')
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                @elseif($mod['key'] === 'mbkm')
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                                @elseif($mod['key'] === 'alumni')
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>
                                @elseif($mod['key'] === 'tracer_study')
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" /></svg>
                                @elseif($mod['key'] === 'executive')
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z" /></svg>
                                @elseif($mod['key'] === 'sistem')
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                @else
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z" /></svg>
                                @endif
                            </div>

                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">
                                Coming Soon
                            </span>
                        </div>

                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">{{ $mod['tagline'] }}</p>
                            <h2 class="text-lg font-bold text-slate-700 dark:text-slate-200 mt-1">
                                {{ $mod['name'] }}
                            </h2>
                            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 leading-relaxed mt-2">
                                {{ $mod['description'] }}
                            </p>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3">
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400 truncate">{{ $mod['status_text'] }}</span>
                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-400 dark:text-slate-500 shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                            <span>Segera Hadir</span>
                        </span>
                    </div>
                </div>
                @endif
            @endforeach
        </section>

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
                    class="bg-emerald-50/90 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 rounded-2xl px-4 py-3.5 sm:px-5 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4"
                >
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-xl bg-emerald-600 dark:bg-emerald-500 text-white flex items-center justify-center shrink-0 shadow-sm">
                            <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-bold uppercase tracking-wide text-emerald-950 dark:text-emerald-100">
                                Pemberitahuan WhatsApp Bot SIBIMA
                            </p>
                            <p class="text-xs text-emerald-800 dark:text-emerald-300/90 leading-relaxed mt-0.5">
                                Agar notifikasi akademik (bimbingan TA, perwalian, MBKM, revisi, &amp; jadwal sidang) masuk lancar tanpa terblokir, mohon
                                <strong class="font-bold text-emerald-950 dark:text-white">simpan nomor {{ $botNumberRaw }}</strong>
                                ke kontak HP Anda.
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 shrink-0 w-full sm:w-auto">
                        @if($botNumberFormatted)
                            <a
                                href="https://wa.me/{{ $botNumberFormatted }}?text={{ urlencode('Halo Bot SIBIMA, saya menyimpan nomor ini untuk menerima notifikasi akademik.') }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="flex-1 sm:flex-none h-9 px-3.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white dark:bg-emerald-500 dark:hover:bg-emerald-400 dark:text-slate-950 text-xs font-semibold shadow-sm inline-flex items-center justify-center gap-1.5 transition-colors whitespace-nowrap"
                            >
                                <svg class="w-3.5 h-3.5 fill-current shrink-0" viewBox="0 0 24 24" aria-hidden="true"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
                                <span>Chat / Simpan Bot</span>
                            </a>
                        @endif
                        <button
                            type="button"
                            @click="dismissed = true; localStorage.setItem('hide_wa_bot_banner', 'true')"
                            class="w-9 h-9 rounded-xl text-emerald-700/80 hover:text-emerald-950 hover:bg-emerald-200/60 dark:text-emerald-400 dark:hover:text-white dark:hover:bg-emerald-900/50 transition-colors flex items-center justify-center shrink-0 cursor-pointer"
                            title="Tutup pemberitahuan"
                            aria-label="Tutup pemberitahuan bot WhatsApp"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                </div>
            @endif
        @endif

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
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold uppercase tracking-wider bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60 mb-2">
                            Khusus Lulusan
                        </span>
                        <h3 id="alumni-locked-modal-title" class="text-lg font-bold text-slate-800 dark:text-slate-100 tracking-tight" x-text="lockedTitle"></h3>
                        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1.5 leading-relaxed max-w-sm" x-text="lockedMessage"></p>
                    </div>

                    <div class="rounded-xl bg-slate-50/80 dark:bg-slate-800/50 border border-slate-200/80 dark:border-slate-700/80 p-4 space-y-3">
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

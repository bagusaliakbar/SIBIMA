<x-app-layout>
    @section('title', 'Manajemen Sistem')

    <div class="space-y-6">
        {{-- Header Card --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-800 border border-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700">
                        <span class="w-1.5 h-1.5 rounded-full bg-slate-500"></span>
                        Khusus Kaprodi &amp; Admin
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $activePeriod ? 'bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $activePeriod ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                        {{ $activePeriod ? 'Periode: ' . $activePeriod->name : 'Periode Belum Aktif' }}
                    </span>
                    @if(!empty($maintenanceConfig['enabled']))
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60">
                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                            Mode Pemeliharaan Aktif
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                            Sistem Berjalan Normal
                        </span>
                    @endif
                </div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                    Manajemen Sistem
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                    Pusat kendali terpadu untuk pengelolaan pengguna, konfigurasi akademik, komunikasi WhatsApp, integrasi data, serta pemeliharaan sistem SIBIMA.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a href="{{ route('users.index') }}"
                   class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-2 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
                    <span>Kelola Pengguna</span>
                </a>
                <a href="{{ route('portal.index') }}"
                   class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-2 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" /></svg>
                    <span>Portal Modul</span>
                </a>
            </div>
        </section>

        {{-- 4 KPI Cards --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Total Pengguna</p>
                    <span class="w-9 h-9 rounded-xl bg-blue-50 text-blue-700 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                    </span>
                </div>
                <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-2 tabular-nums">{{ number_format($userStats['total']) }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1.5">
                    {{ $userStats['mahasiswa'] }} Mhs &middot; {{ $userStats['dosen'] }} Dosen &middot; {{ $userStats['mitra'] }} Mitra &middot; {{ $userStats['kaprodi'] + $userStats['admin'] }} Pengelola
                </p>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Periode Akademik Aktif</p>
                    <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                    </span>
                </div>
                <p class="text-lg font-bold text-slate-800 dark:text-slate-100 mt-2 truncate">{{ $activePeriod?->name ?? 'Belum Aktif' }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1.5 truncate">
                    Gelombang: {{ $activeWave?->name ?? 'Tidak ada gelombang aktif' }}
                </p>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Laporan Bug Terbuka</p>
                    <span class="w-9 h-9 rounded-xl {{ $openBugCount > 0 ? 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60' : 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' }} border flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
                    </span>
                </div>
                <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-2 tabular-nums">{{ $openBugCount }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1.5">
                    {{ $openBugCount > 0 ? 'Perlu tindak lanjut tim pengelola' : 'Semua laporan kendala telah ditangani' }}
                </p>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Mode Pemeliharaan</p>
                    <span class="w-9 h-9 rounded-xl {{ !empty($maintenanceConfig['enabled']) ? 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60' : 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700' }} border flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                    </span>
                </div>
                <p class="text-lg font-bold text-slate-800 dark:text-slate-100 mt-2">
                    {{ !empty($maintenanceConfig['enabled']) ? 'Aktif (' . ucfirst($maintenanceConfig['mode'] ?? 'banner') . ')' : 'Nonaktif' }}
                </p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1.5">
                    {{ $announcementCount }} Pengumuman &middot; {{ $faqCount }} FAQ terdaftar
                </p>
            </div>
        </section>

        {{-- Section 1: Pengguna & Pusat Informasi --}}
        <section class="space-y-3">
            <div>
                <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Pengguna &amp; Pusat Informasi</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Kelola akun sivitas akademika, pengumuman resmi, dan daftar pertanyaan umum.</p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <a href="{{ route('users.index') }}" class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-orange-300 dark:hover:border-orange-700 rounded-2xl p-5 shadow-sm transition-all flex items-start gap-4">
                    <span class="w-11 h-11 rounded-xl bg-blue-50 text-blue-700 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors">Data Pengguna</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Tambah, import Excel, kelola role, status aktif, dan fitur Login As.</p>
                    </div>
                </a>

                <a href="{{ route('announcements.index') }}" class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-orange-300 dark:hover:border-orange-700 rounded-2xl p-5 shadow-sm transition-all flex items-start gap-4">
                    <span class="w-11 h-11 rounded-xl bg-orange-50 text-orange-700 border border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800/60 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" /></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors">Pengumuman</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Publikasi informasi resmi akademik ke dashboard mahasiswa dan dosen.</p>
                    </div>
                </a>

                <a href="{{ route('faqs.manage') }}" class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-orange-300 dark:hover:border-orange-700 rounded-2xl p-5 shadow-sm transition-all flex items-start gap-4">
                    <span class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors">Kelola FAQ</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Atur pertanyaan dan panduan penggunaan sistem pada Pusat Bantuan.</p>
                    </div>
                </a>
            </div>
        </section>

        {{-- Section 2: Konfigurasi Akademik & Komunikasi --}}
        <section class="space-y-3">
            <div>
                <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Konfigurasi Akademik &amp; Komunikasi</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Pengaturan periode semester, penomoran surat, notifikasi WhatsApp, dan sinkronisasi PDDIKTI.</p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                <a href="{{ route('admin.academic-periods.index') }}" class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-orange-300 dark:hover:border-orange-700 rounded-2xl p-5 shadow-sm transition-all flex items-start gap-4">
                    <span class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors">Periode Akademik</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Atur master semester aktif lintas modul Perwalian, MBKM, dan Skripsi.</p>
                    </div>
                </a>

                <a href="{{ route('waves.index') }}" class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-orange-300 dark:hover:border-orange-700 rounded-2xl p-5 shadow-sm transition-all flex items-start gap-4">
                    <span class="w-11 h-11 rounded-xl bg-blue-50 text-blue-700 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors">Gelombang Pelaksanaan</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Kelola jadwal pembukaan gelombang pendaftaran seminar &amp; sidang.</p>
                    </div>
                </a>

                <a href="{{ route('admin.letter-settings.index') }}" class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-orange-300 dark:hover:border-orange-700 rounded-2xl p-5 shadow-sm transition-all flex items-start gap-4">
                    <span class="w-11 h-11 rounded-xl bg-amber-50 text-amber-700 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors">Pengaturan Nomor Surat</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Konfigurasi format kode dan penomoran otomatis dokumen resmi.</p>
                    </div>
                </a>

                <a href="{{ route('wa-templates.index') }}" class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-orange-300 dark:hover:border-orange-700 rounded-2xl p-5 shadow-sm transition-all flex items-start gap-4">
                    <span class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" /></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors">Template WA</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Atur format pesan notifikasi WhatsApp otomatis dan status gateway.</p>
                    </div>
                </a>

                <a href="{{ route('wa-broadcasts.index') }}" class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-orange-300 dark:hover:border-orange-700 rounded-2xl p-5 shadow-sm transition-all flex items-start gap-4">
                    <span class="w-11 h-11 rounded-xl bg-orange-50 text-orange-700 border border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800/60 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" /></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors">Broadcast WA</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Kirim pesan siaran WhatsApp bertarget ke mahasiswa atau dosen.</p>
                    </div>
                </a>

                <a href="{{ route('perwalian.neo-feeder.index') }}" class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-orange-300 dark:hover:border-orange-700 rounded-2xl p-5 shadow-sm transition-all flex items-start gap-4">
                    <span class="w-11 h-11 rounded-xl bg-blue-50 text-blue-700 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors">Integrasi Neo Feeder</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Sinkronisasi data mahasiswa, riwayat KRS, dan judul tugas akhir.</p>
                    </div>
                </a>
            </div>
        </section>

        {{-- Section 3: Pemeliharaan & Keamanan Sistem --}}
        <section class="space-y-3">
            <div>
                <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Pemeliharaan &amp; Keamanan Sistem</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Kontrol mode pemeliharaan, pencadangan basis data, audit log, dan penanganan laporan bug.</p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                <a href="{{ route('admin.maintenance.index') }}" class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-orange-300 dark:hover:border-orange-700 rounded-2xl p-5 shadow-sm transition-all flex items-start gap-4">
                    <span class="w-11 h-11 rounded-xl bg-amber-50 text-amber-700 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors">Mode Pemeliharaan</h3>
                            @if(!empty($maintenanceConfig['enabled']))
                                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-900/60 dark:text-amber-200">ON</span>
                            @endif
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Aktifkan banner pemberitahuan atau kunci akses sementara saat maintenance.</p>
                    </div>
                </a>

                @if(Auth::user()->role === 'admin')
                    <a href="{{ route('admin.backups.index') }}" class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-orange-300 dark:hover:border-orange-700 rounded-2xl p-5 shadow-sm transition-all flex items-start gap-4">
                        <span class="w-11 h-11 rounded-xl bg-slate-100 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4" /></svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors">Backup &amp; Restore</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Unduh cadangan database dan kelola pemulihan data sistem.</p>
                        </div>
                    </a>
                @endif

                <a href="{{ route('admin.logs') }}" class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-orange-300 dark:hover:border-orange-700 rounded-2xl p-5 shadow-sm transition-all flex items-start gap-4">
                    <span class="w-11 h-11 rounded-xl bg-blue-50 text-blue-700 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" /></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors">Log Sistem</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Pantau riwayat aktivitas sistem, error aplikasi, dan jejak audit.</p>
                    </div>
                </a>

                <a href="{{ route('admin.bug-reports.index') }}" class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-orange-300 dark:hover:border-orange-700 rounded-2xl p-5 shadow-sm transition-all flex items-start gap-4">
                    <span class="w-11 h-11 rounded-xl bg-rose-50 text-rose-700 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors">Laporan Bug</h3>
                            @if($openBugCount > 0)
                                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-600 text-white">{{ $openBugCount }}</span>
                            @endif
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Tinjau dan tindak lanjuti laporan kendala teknis dari pengguna.</p>
                    </div>
                </a>

                @if(Auth::user()->role === 'admin')
                    <a href="{{ route('system.clear-cache', ['migrate' => 1]) }}"
                       target="_blank"
                       data-confirm="Bersihkan cache sistem dan jalankan migrasi database sekarang?"
                       data-confirm-title="Bersihkan Cache &amp; Migrasi"
                       data-confirm-type="warning"
                       data-confirm-button="Ya, Jalankan"
                       class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-amber-300 dark:hover:border-amber-700 rounded-2xl p-5 shadow-sm transition-all flex items-start gap-4">
                        <span class="w-11 h-11 rounded-xl bg-amber-50 text-amber-700 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 group-hover:text-amber-600 dark:group-hover:text-amber-400 transition-colors">Bersihkan Cache &amp; Migrasi</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Segarkan cache konfigurasi/tampilan dan jalankan migrasi database terbaru.</p>
                        </div>
                    </a>
                @endif
            </div>
        </section>
    </div>
</x-app-layout>

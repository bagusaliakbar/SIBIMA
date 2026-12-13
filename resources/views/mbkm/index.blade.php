<x-app-layout>
    <x-slot name="header">
        <div class="w-full flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <x-breadcrumb :items="[
                    ['label' => 'Portal Modul', 'route' => route('portal.index')],
                    ['label' => 'MBKM & Praktik Kerja', 'route' => null],
                ]" />
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                    @if($user->role === 'mahasiswa')
                        Workspace MBKM &amp; Praktik Kerja
                    @elseif($user->role === 'dosen')
                        Dashboard Bimbingan MBKM
                    @elseif($user->role === 'mitra')
                        Portal Pembimbing Mitra MBKM
                    @else
                        Command Center MBKM &amp; Praktik Kerja
                    @endif
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    @if($user->role === 'mahasiswa')
                        Pantau progres 8 BKP MBKM &amp; Kerja Praktik, pengisian logbook, laporan akhir, dan konversi SKS Anda.
                    @elseif($user->role === 'dosen')
                        Validasi antrean logbook harian dan kelola penilaian mahasiswa bimbingan P1 / P2 Anda.
                    @elseif($user->role === 'mitra')
                        Validasi logbook kegiatan harian dan penilaian lapangan peserta magang / MBKM mitra.
                    @else
                        Verifikasi pengajuan MBKM / KP, penetapan Pembimbing 1 &amp; 2, sebaran BKP, serta persetujuan konversi SKS.
                    @endif
                </p>
            </div>

            <a href="{{ route('portal.index') }}" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-2 transition-colors shrink-0">
                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" /></svg>
                <span>Ganti Modul</span>
            </a>
        </div>
    </x-slot>

    <div class="w-full space-y-6" x-data="{ importModalOpen: false }">
        @if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 flex items-center gap-3">
                <span class="w-8 h-8 rounded-full bg-emerald-100 dark:bg-emerald-900/60 text-emerald-700 dark:text-emerald-300 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                </span>
                <p class="text-xs sm:text-sm font-semibold text-emerald-800 dark:text-emerald-200">{{ session('success') }}</p>
            </div>
        @endif

        @if(session('error'))
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 flex items-center gap-3">
                <span class="w-8 h-8 rounded-full bg-rose-100 dark:bg-rose-900/60 text-rose-700 dark:text-rose-300 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </span>
                <p class="text-xs sm:text-sm font-semibold text-rose-800 dark:text-rose-200">{{ session('error') }}</p>
            </div>
        @endif

        @if($user->role === 'mahasiswa')
            @include('mbkm.partials.dashboard_mahasiswa')
        @elseif($user->role === 'dosen')
            @include('mbkm.partials.dashboard_dosen')
        @elseif($user->role === 'mitra')
            @include('mbkm.partials.dashboard_mitra')
        @else
            @include('mbkm.partials.dashboard_manager')
        @endif
    </div>
</x-app-layout>

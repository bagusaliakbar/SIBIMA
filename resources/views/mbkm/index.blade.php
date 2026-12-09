<x-app-layout>
    <x-slot name="header">
        <div class="w-full flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <x-breadcrumb :items="[
                    ['label' => 'Portal Modul', 'route' => route('portal.index')],
                    ['label' => 'MBKM & Praktik Kerja', 'route' => null],
                ]" />
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                    Modul MBKM &amp; Praktik Kerja (KP)
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    Pendampingan 8 Bentuk Kegiatan Pembelajaran (BKP) MBKM dan Kerja Praktik bersama dosen serta pembimbing lapangan/mitra.
                </p>
            </div>
            <a href="{{ route('portal.index') }}" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-2 transition-colors shrink-0">
                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" /></svg>
                Ganti Modul
            </a>
        </div>
    </x-slot>

    <div class="w-full space-y-6">
        {{-- Context Banner --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        Fondasi Fase 3.0A Aktif
                    </span>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $activePeriod ? 'bg-blue-50 text-blue-800 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60' : 'bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60' }}">
                        {{ $activePeriod ? 'Periode Aktif: ' . $activePeriod->name : 'Belum Ada Periode Aktif' }}
                    </span>
                </div>
                <h2 class="text-base sm:text-lg font-bold text-slate-800 dark:text-slate-100">
                    8 Bentuk Kegiatan Pembelajaran (BKP) MBKM
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                    Alur lengkap pengajuan program, penetapan dosen pembimbing &amp; akun pembimbing lapangan/mitra (registrasi + verifikasi Admin), logbook mingguan, laporan akhir, dan usulan konversi SKS disiapkan pada Fase 3.0C.
                </p>
            </div>

            @if(in_array($user->role, ['admin', 'kaprodi'], true))
                <a href="{{ route('admin.academic-periods.index') }}" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-2 transition-colors shrink-0">
                    Kelola Periode Akademik
                </a>
            @endif
        </section>

        {{-- 8 BKP Programs Grid --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach($programs as $idx => $program)
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-mono text-[11px] font-bold text-slate-700 dark:text-slate-200">
                            BKP {{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}
                        </span>
                        <span class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400">Fase 3.0C</span>
                    </div>
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ $program['name'] }}</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">{{ $program['desc'] }}</p>
                </div>
            @endforeach
        </section>
    </div>
</x-app-layout>

<x-app-layout>
    <x-slot name="header">
        <div class="w-full flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <x-breadcrumb :items="[
                    ['label' => 'Portal Modul', 'route' => route('portal.index')],
                    ['label' => 'Perwalian Akademik', 'route' => null],
                ]" />
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                    Modul Perwalian Akademik (Dosen PA)
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    Ruang kerja terpisah untuk perwalian semester 1–8 sebagai pelengkap SIAKAD universitas.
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
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-800 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60">
                        <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                        Fondasi Fase 3.0A Aktif
                    </span>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $activePeriod ? 'bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60' }}">
                        {{ $activePeriod ? 'Periode Aktif: ' . $activePeriod->name : 'Belum Ada Periode Aktif' }}
                    </span>
                </div>
                <h2 class="text-base sm:text-lg font-bold text-slate-800 dark:text-slate-100">
                    Workspace Perwalian Semester {{ $activePeriod ? $activePeriod->name : '' }}
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                    Pengelolaan data Dosen PA, catatan evaluasi IPS/IPK &amp; kendala, persetujuan PA, Kartu Kendali PDF, serta Early Warning akan diaktifkan pada Fase 3.0B tanpa mengganggu modul Skripsi.
                </p>
            </div>

            @if(in_array($user->role, ['admin', 'kaprodi'], true))
                <a href="{{ route('admin.academic-periods.index') }}" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-2 transition-colors shrink-0">
                    Kelola Periode Akademik
                </a>
            @endif
        </section>

        {{-- Feature Blueprint Cards (Fase 3.0B) --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @php
                $features = [
                    ['title' => 'Penetapan Dosen PA', 'desc' => '1 Mahasiswa memiliki 1 Dosen Wali tetap dengan dukungan import Excel per angkatan.', 'status' => 'Fase 3.0B'],
                    ['title' => 'Sesi Konsultasi Semester', 'desc' => 'Catatan IPS/IPK, total SKS, rencana KRS, serta kendala akademik pelengkap SIAKAD.', 'status' => 'Fase 3.0B'],
                    ['title' => 'ACC PA & Kartu Kendali PDF', 'desc' => 'Persetujuan perwalian oleh Dosen PA lengkap dengan TTD digital & QR verifikasi.', 'status' => 'Fase 3.0B'],
                    ['title' => 'Rekap & Early Warning WA', 'desc' => 'Monitoring mahasiswa belum perwalian per prodi dan pengingat WhatsApp otomatis.', 'status' => 'Fase 3.0B'],
                ];
            @endphp
            @foreach($features as $feat)
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm space-y-2.5">
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700">
                        {{ $feat['status'] }}
                    </span>
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ $feat['title'] }}</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">{{ $feat['desc'] }}</p>
                </div>
            @endforeach
        </section>
    </div>
</x-app-layout>

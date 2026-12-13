<x-app-layout>
    <x-slot name="header">
        <div class="w-full flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <x-breadcrumb :items="[
                    ['label' => 'Portal Modul', 'route' => route('portal.index')],
                    ['label' => 'MBKM & Praktik Kerja', 'route' => null],
                ]" />
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                    MBKM &amp; Praktik Kerja (KP)
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    @if($user->role === 'mahasiswa')
                        Kelola pendaftaran 8 BKP MBKM &amp; Kerja Praktik, pengisian logbook, laporan akhir, dan konversi SKS Anda.
                    @elseif($user->role === 'dosen')
                        Monitoring logbook dan penilaian mahasiswa bimbingan MBKM / Kerja Praktik Anda.
                    @elseif($user->role === 'mitra')
                        Validasi logbook kegiatan harian dan penilaian lapangan mahasiswa bimbingan mitra.
                    @else
                        Verifikasi pengajuan MBKM / KP, penetapan dosen pembimbing &amp; mitra, serta persetujuan konversi SKS.
                    @endif
                </p>
            </div>

            <a href="{{ route('portal.index') }}" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-2 transition-colors shrink-0">
                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" /></svg>
                <span>Ganti Modul</span>
            </a>
        </div>
    </x-slot>

    @php
        $hasActiveFilter = $filters['period_id'] !== '' || $filters['program_type'] !== '' || $filters['status'] !== '' || $filters['search'] !== '';
    @endphp

    <div class="w-full space-y-6" x-data="{ createModalOpen: {{ $errors->any() ? 'true' : 'false' }}, showProgramsRef: false }">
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

        {{-- KPI Cards --}}
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Pengajuan</p>
                    <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-1 tabular-nums">{{ number_format($stats['total']) }}</p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Seluruh program BKP &amp; KP</p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 text-slate-500 dark:text-slate-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                </span>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Aktif Berjalan</p>
                    <p class="text-2xl font-bold text-blue-600 dark:text-blue-400 mt-1 tabular-nums">{{ number_format($stats['approved']) }}</p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Sedang mengisi logbook</p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800/60 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                </span>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Menunggu Verifikasi</p>
                    <p class="text-2xl font-bold text-amber-600 dark:text-amber-400 mt-1 tabular-nums">{{ number_format($stats['pending']) }}</p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Butuh review / revisi</p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </span>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Selesai &amp; Dinilai</p>
                    <p class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums">{{ number_format($stats['completed']) }}</p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Siap konversi SKS</p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </span>
            </div>
        </section>

        {{-- 2-Tier Registration List Card --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            {{-- Tier 1 --}}
            <div class="px-5 py-4 sm:px-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Daftar Kegiatan MBKM &amp; Kerja Praktik</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Klik detail kegiatan untuk melihat logbook, bimbingan, penilaian, dan konversi SKS.</p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    @if(in_array($user->role, ['admin', 'kaprodi'], true))
                        <a href="{{ route('mbkm.export.excel', request()->query()) }}"
                           class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5">
                            Export Excel
                        </a>
                        <a href="{{ route('mbkm.export.pdf', request()->query()) }}" target="_blank"
                           class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5">
                            Export PDF
                        </a>
                    @endif

                    <button type="button" @click="showProgramsRef = !showProgramsRef"
                            class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold transition-colors inline-flex items-center gap-2 cursor-pointer">
                        <span>Referensi 8 BKP</span>
                    </button>

                    @if($user->role === 'mahasiswa')
                        <button type="button" @click="createModalOpen = true"
                                class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-2 transition-colors cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" /></svg>
                            <span>Ajukan Program MBKM / KP</span>
                        </button>
                    @endif
                </div>
            </div>

            {{-- Tier 2: Filter Toolbar --}}
            <div class="px-5 py-3.5 sm:px-6 border-t border-slate-100 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40">
                <form method="GET" action="{{ route('mbkm.index') }}" class="flex flex-wrap items-center gap-2.5">
                    <input type="text" name="search" value="{{ $filters['search'] }}" placeholder="Cari nama, NPM, mitra, atau judul..."
                           class="w-full sm:w-56 h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200 px-3.5 focus:border-orange-500 focus:ring-orange-500">

                    <select name="period_id" class="w-full sm:w-44 h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 px-3 focus:border-orange-500 focus:ring-orange-500">
                        <option value="">Semua Periode</option>
                        @foreach($periods as $p)
                            <option value="{{ $p->id }}" @selected($filters['period_id'] === (string) $p->id)>{{ $p->name }}</option>
                        @endforeach
                    </select>

                    <select name="program_type" class="w-full sm:w-52 h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 px-3 focus:border-orange-500 focus:ring-orange-500">
                        <option value="">Semua 8 BKP</option>
                        @foreach($programs as $prog)
                            <option value="{{ $prog['code'] }}" @selected($filters['program_type'] === $prog['code'])>{{ $prog['name'] }}</option>
                        @endforeach
                    </select>

                    <select name="status" class="w-full sm:w-44 h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 px-3 focus:border-orange-500 focus:ring-orange-500">
                        <option value="">Semua Status</option>
                        @foreach(\App\Models\MbkmRegistration::STATUSES as $key => $label)
                            <option value="{{ $key }}" @selected($filters['status'] === $key)>{{ $label }}</option>
                        @endforeach
                    </select>

                    <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm transition-colors cursor-pointer">
                        Terapkan
                    </button>

                    @if($hasActiveFilter)
                        <a href="{{ route('mbkm.index') }}" class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center">
                            Reset
                        </a>
                    @endif
                </form>
            </div>

            {{-- Table --}}
            <div class="overflow-x-auto border-t border-slate-100 dark:border-slate-800">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-left text-xs">
                    <thead class="bg-slate-50/70 dark:bg-slate-800/50">
                        <tr>
                            <th class="px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Mahasiswa</th>
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Program BKP &amp; Mitra</th>
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Pembimbing</th>
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-center">Logbook &amp; SKS</th>
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-center">Status</th>
                            <th class="px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($registrations as $reg)
                            @php
                                $badge = $reg->status_badge;
                            @endphp
                            <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/30 transition-colors">
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <div class="font-bold text-slate-800 dark:text-slate-100">{{ $reg->student?->name ?? '-' }}</div>
                                    <div class="text-[11px] font-mono text-slate-500 dark:text-slate-400">
                                        {{ $reg->student?->identifier ?? '-' }}
                                        @if($reg->student?->study_program)
                                            &middot; {{ $reg->student->study_program }}
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 max-w-xs">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 mb-1">
                                        {{ $reg->program_label }}
                                    </span>
                                    <div class="font-semibold text-slate-800 dark:text-slate-100 truncate">{{ $reg->activity_title }}</div>
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400 truncate">
                                        {{ $reg->partner_name }} &middot; {{ $reg->start_date->format('d/m/Y') }} - {{ $reg->end_date->format('d/m/Y') }}
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap text-[11px]">
                                    <div class="text-slate-700 dark:text-slate-200 font-semibold">
                                        DPL: {{ $reg->supervisor?->name ?? 'Belum ditetapkan' }}
                                    </div>
                                    <div class="text-slate-500 dark:text-slate-400">
                                        Mitra: {{ $reg->mitraUser?->name ?? ($reg->partner_mentor_name ?: '-') }}
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                    <div class="font-bold text-slate-800 dark:text-slate-100 tabular-nums">{{ $reg->logbooks_count }} logbook</div>
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">{{ (int) ($reg->total_sks ?? 0) }} SKS konversi</div>
                                </td>
                                <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                    <x-status-badge :type="$badge['type']" :label="$badge['label']" />
                                    @if($reg->final_grade)
                                        <div class="mt-1 text-[11px] font-bold text-emerald-700 dark:text-emerald-400">
                                            Nilai: {{ number_format($reg->final_score, 1) }} ({{ $reg->final_grade }})
                                        </div>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <a href="{{ route('mbkm.registrations.show', $reg) }}"
                                       class="h-8 px-3 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center transition-colors">
                                        Detail &rarr;
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center space-y-2">
                                    <p class="text-sm font-bold text-slate-800 dark:text-slate-100">Belum Ada Data MBKM / Praktik Kerja</p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">
                                        @if($user->role === 'mahasiswa')
                                            Klik tombol <strong>Ajukan Program MBKM / KP</strong> di atas untuk memulai pendaftaran.
                                        @else
                                            Belum ada pengajuan kegiatan MBKM yang sesuai dengan filter saat ini.
                                        @endif
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($registrations->hasPages())
                <div class="px-5 py-3.5 border-t border-slate-100 dark:border-slate-800">
                    {{ $registrations->links() }}
                </div>
            @endif
        </section>

        {{-- Collapsible 8 BKP Reference --}}
        <section x-show="showProgramsRef" x-cloak class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach($programs as $idx => $program)
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm space-y-2">
                    <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-mono text-[11px] font-bold text-slate-700 dark:text-slate-200">
                        BKP {{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}
                    </span>
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ $program['name'] }}</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">{{ $program['desc'] }}</p>
                </div>
            @endforeach
        </section>

        {{-- Student Registration Modal --}}
        @if($user->role === 'mahasiswa')
            <div x-show="createModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
                <div @click.away="createModalOpen = false" class="w-full max-w-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden max-h-[90vh] flex flex-col">
                    <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Ajukan Program MBKM / Kerja Praktik</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Lengkapi informasi mitra dan unggah LoA / surat penerimaan (jika ada).</p>
                        </div>
                        <button type="button" @click="createModalOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    </div>

                    <form action="{{ route('mbkm.registrations.store') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4 overflow-y-auto">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Periode Akademik</label>
                                <select name="academic_period_id" class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200 px-3">
                                    @foreach($periods as $p)
                                        <option value="{{ $p->id }}" @selected($activePeriod && $activePeriod->id === $p->id)>{{ $p->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Jenis Program BKP <span class="text-rose-600">*</span></label>
                                <select name="program_type" required class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200 px-3">
                                    @foreach($programs as $prog)
                                        <option value="{{ $prog['code'] }}" @selected(old('program_type') === $prog['code'])>{{ $prog['name'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Judul / Posisi Kegiatan <span class="text-rose-600">*</span></label>
                            <input type="text" name="activity_title" value="{{ old('activity_title') }}" required placeholder="Contoh: Backend Developer Intern - Sistem ERP"
                                   class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Pilih Mitra Terdaftar (Opsional)</label>
                                <select name="mbkm_partner_id"
                                        @change="
                                            const opt = $event.target.selectedOptions[0];
                                            if (opt && opt.value) {
                                                $refs.partnerNameInput.value = opt.dataset.name || '';
                                                $refs.partnerLocationInput.value = opt.dataset.city || '';
                                            }
                                        "
                                        class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200 px-3">
                                    <option value="">-- Input Manual di Bawah --</option>
                                    @foreach($partners as $pt)
                                        <option value="{{ $pt->id }}" data-name="{{ $pt->name }}" data-city="{{ $pt->city }}">{{ $pt->name }}{{ $pt->city ? ' (' . $pt->city . ')' : '' }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div></div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Nama Instansi / Mitra <span class="text-rose-600">*</span></label>
                                <input x-ref="partnerNameInput" type="text" name="partner_name" value="{{ old('partner_name') }}" required placeholder="PT / Dinas / Sekolah / Desa Mitra"
                                       class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Lokasi Mitra</label>
                                <input x-ref="partnerLocationInput" type="text" name="partner_location" value="{{ old('partner_location') }}" placeholder="Kab. Subang / Bandung / Remote"
                                       class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Nama Pembimbing Lapangan</label>
                                <input type="text" name="partner_mentor_name" value="{{ old('partner_mentor_name') }}" placeholder="Nama mentor dari mitra"
                                       class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Kontak Pembimbing Lapangan</label>
                                <input type="text" name="partner_mentor_contact" value="{{ old('partner_mentor_contact') }}" placeholder="No. HP / Email mentor"
                                       class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Tanggal Mulai <span class="text-rose-600">*</span></label>
                                <input type="date" name="start_date" value="{{ old('start_date') }}" required
                                       class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Tanggal Selesai <span class="text-rose-600">*</span></label>
                                <input type="date" name="end_date" value="{{ old('end_date') }}" required
                                       class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Deskripsi Singkat Kegiatan</label>
                            <textarea name="description" rows="3" placeholder="Uraikan ruang lingkup pekerjaan atau proyek yang akan dijalankan..."
                                      class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 p-3.5">{{ old('description') }}</textarea>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Surat Penerimaan / LoA (PDF/JPG/PNG, maks 5MB)</label>
                            <input type="file" name="loa_file" accept=".pdf,.jpg,.jpeg,.png"
                                   class="w-full text-xs text-slate-600 dark:text-slate-300 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-slate-100 dark:file:bg-slate-800 file:text-slate-700 dark:file:text-slate-200">
                        </div>

                        <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-2.5">
                            <button type="button" @click="createModalOpen = false"
                                    class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">
                                Batal
                            </button>
                            <button type="submit"
                                    class="h-10 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">
                                Kirim Pengajuan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>

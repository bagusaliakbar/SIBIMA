<x-app-layout>
    @php
        $hasActiveFilter = $filters['period_id'] !== '' || $filters['program_type'] !== '' || $filters['status'] !== '' || $filters['search'] !== '';
        $pageTitle = match ($user->role) {
            'mahasiswa' => 'Kegiatan MBKM Saya',
            'mitra' => 'Peserta MBKM',
            default => 'Mahasiswa MBKM',
        };
        $pageSubtitle = match ($user->role) {
            'mahasiswa' => 'Daftar seluruh pengajuan 8 BKP MBKM dan Kerja Praktik yang Anda ikuti.',
            'dosen' => 'Daftar mahasiswa bimbingan MBKM yang Anda dampingi sebagai Pembimbing 1 atau Pembimbing 2.',
            'mitra' => 'Daftar peserta magang / MBKM pada instansi mitra yang Anda bimbing dan nilai.',
            default => 'Kelola pengajuan mahasiswa MBKM & Kerja Praktik, penetapan Pembimbing 1 & 2, penilaian, dan konversi SKS.',
        };
    @endphp

    <x-slot name="header">
        <div class="w-full flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <x-breadcrumb :items="[
                    ['label' => 'Dashboard MBKM', 'route' => route('mbkm.index')],
                    ['label' => $pageTitle, 'route' => null],
                ]" />
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">{{ $pageTitle }}</h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">{{ $pageSubtitle }}</p>
            </div>

            <a href="{{ route('mbkm.index') }}" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-2 transition-colors shrink-0">
                <span>&larr; Dashboard MBKM</span>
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

        {{-- 2-Tier Management Table Card --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            {{-- Tier 1 --}}
            <div class="px-5 py-4 sm:px-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Daftar {{ $pageTitle }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Total {{ number_format($stats['total']) }} data &middot; {{ number_format($stats['approved']) }} aktif &middot; {{ number_format($stats['pending']) }} menunggu &middot; {{ number_format($stats['completed']) }} selesai
                    </p>
                </div>

                @if(in_array($user->role, ['admin', 'kaprodi'], true))
                    <div class="flex flex-wrap items-center gap-2.5">
                        <button type="button" @click="importModalOpen = true"
                                class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" /></svg>
                            <span>Import Excel (GForm)</span>
                        </button>
                        <a href="{{ route('mbkm.export.excel', request()->query()) }}"
                           class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5">
                            Export Excel
                        </a>
                        <a href="{{ route('mbkm.export.pdf', request()->query()) }}" target="_blank"
                           class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5">
                            Export PDF
                        </a>
                    </div>
                @elseif($user->role === 'mahasiswa' && ! ($hasActiveSemesterRegistration ?? false))
                    <a href="{{ route('mbkm.create') }}"
                       class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                        <span>Daftar Program Baru</span>
                    </a>
                @endif
            </div>

            {{-- Tier 2: Filter Toolbar --}}
            <div class="px-5 py-3.5 sm:px-6 border-t border-slate-100 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40">
                <form method="GET" action="{{ route('mbkm.students.index') }}" class="flex flex-wrap items-center gap-2.5">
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
                        <a href="{{ route('mbkm.students.index') }}" class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center">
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
                            @if($user->role !== 'mahasiswa')
                                <th class="px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Mahasiswa</th>
                            @endif
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Program BKP &amp; Mitra</th>
                            @if($user->role === 'dosen')
                                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Peran Anda</th>
                            @else
                                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Pembimbing</th>
                            @endif
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-center">Logbook &amp; SKS</th>
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-center">Status</th>
                            <th class="px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($registrations as $reg)
                            @php
                                $badge = $reg->status_badge;
                                $isP1 = (int) $reg->supervisor_id === (int) $user->id;
                                $isP2 = (int) $reg->supervisor2_id === (int) $user->id;
                            @endphp
                            <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/30 transition-colors">
                                @if($user->role !== 'mahasiswa')
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        <div class="font-bold text-slate-800 dark:text-slate-100">{{ $reg->student?->name ?? '-' }}</div>
                                        <div class="text-[11px] font-mono text-slate-500 dark:text-slate-400">
                                            {{ $reg->student?->identifier ?? '-' }}
                                            @if($reg->student?->study_program)
                                                &middot; {{ $reg->student->study_program }}
                                            @endif
                                        </div>
                                    </td>
                                @endif
                                <td class="px-4 py-3.5 max-w-xs">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 mb-1">
                                        {{ $reg->program_label }}
                                    </span>
                                    <div class="font-semibold text-slate-800 dark:text-slate-100 truncate">{{ $reg->activity_title }}</div>
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400 truncate">
                                        {{ $reg->partner_name }} &middot; {{ $reg->start_date->format('d/m/Y') }} - {{ $reg->end_date->format('d/m/Y') }}
                                    </div>
                                </td>
                                @if($user->role === 'dosen')
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        <div class="flex flex-wrap gap-1.5">
                                            @if($isP1)
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-blue-50 text-blue-800 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60">Pembimbing 1</span>
                                            @endif
                                            @if($isP2)
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">Pembimbing 2</span>
                                            @endif
                                        </div>
                                    </td>
                                @else
                                    <td class="px-4 py-3.5 whitespace-nowrap text-[11px]">
                                        <div class="text-slate-700 dark:text-slate-200 font-semibold">
                                            P1: {{ $reg->supervisor?->name ?? 'Belum ditetapkan' }}
                                        </div>
                                        <div class="text-slate-500 dark:text-slate-400">
                                            P2: {{ $reg->second_supervisor_name !== '-' ? $reg->second_supervisor_name : ($reg->partner_mentor_name ?: 'Belum ditetapkan') }}
                                        </div>
                                    </td>
                                @endif
                                <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                    <div class="font-bold text-slate-800 dark:text-slate-100 tabular-nums">{{ $reg->logbooks_count }} logbook</div>
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">{{ (int) ($reg->total_sks ?? 0) }} SKS konversi</div>
                                </td>
                                <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                    <x-status-badge :type="$badge['type']" :label="$badge['label']" />
                                    @if($user->role === 'mitra')
                                        <div class="mt-1 text-[11px] font-semibold text-slate-600 dark:text-slate-300">
                                            Nilai P2: {{ $reg->mitra_score !== null ? number_format($reg->mitra_score, 1) : 'Belum' }}
                                        </div>
                                    @elseif($reg->final_grade)
                                        <div class="mt-1 text-[11px] font-bold text-emerald-700 dark:text-emerald-400">
                                            Nilai: {{ number_format($reg->final_score, 1) }} ({{ $reg->final_grade }})
                                        </div>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <a href="{{ route('mbkm.registrations.show', $reg) }}"
                                       class="h-8 px-3 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center transition-colors">
                                        @if($user->role === 'mitra')
                                            Validasi &amp; Nilai &rarr;
                                        @elseif($user->role === 'dosen')
                                            Kelola &rarr;
                                        @else
                                            Detail &rarr;
                                        @endif
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center space-y-2">
                                    <p class="text-sm font-bold text-slate-800 dark:text-slate-100">Belum Ada Data {{ $pageTitle }}</p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">
                                        @if($user->role === 'mahasiswa')
                                            Klik <strong>Daftar Program Baru</strong> untuk mengajukan kegiatan MBKM atau Kerja Praktik.
                                        @else
                                            Belum ada data kegiatan MBKM yang sesuai dengan filter saat ini.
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

        @if(in_array($user->role, ['admin', 'kaprodi'], true))
            <div x-show="importModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
                <div @click.away="importModalOpen = false" class="w-full max-w-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Import Data MBKM dari Excel / Google Form</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Otomatis melewati data duplikat dan menautkan Pembimbing 1 &amp; Pembimbing 2 jika diisi.</p>
                        </div>
                        <button type="button" @click="importModalOpen = false" class="p-1.5 text-slate-400 hover:text-slate-700 cursor-pointer">&times;</button>
                    </div>

                    <form action="{{ route('mbkm.import.store') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                        @csrf
                        <div class="p-3.5 rounded-xl bg-blue-50/70 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-800/60 flex items-center justify-between gap-3">
                            <span class="text-xs text-blue-800 dark:text-blue-200">Gunakan format kolom sesuai template resmi:</span>
                            <a href="{{ route('mbkm.import.template') }}" class="h-8 px-3 rounded-lg bg-white dark:bg-slate-900 border border-blue-200 dark:border-blue-700 text-xs font-semibold text-blue-700 dark:text-blue-300 inline-flex items-center shrink-0">
                                Unduh Template
                            </a>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Periode Akademik Target</label>
                            <select name="academic_period_id" required class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs px-3">
                                @foreach($periods as $p)
                                    <option value="{{ $p->id }}" @selected($activePeriod && $activePeriod->id === $p->id)>{{ $p->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Status Default Baris Impor</label>
                            <select name="default_status" required class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs px-3">
                                <option value="approved" selected>Aktif Berjalan (Sudah Berjalan)</option>
                                <option value="pending">Menunggu Verifikasi</option>
                                <option value="completed">Selesai</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Berkas Excel / CSV (.xlsx, .xls, .csv) *</label>
                            <input type="file" name="file" accept=".xlsx,.xls,.csv" required class="w-full text-xs text-slate-600 dark:text-slate-300">
                        </div>

                        <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex justify-end gap-2.5">
                            <button type="button" @click="importModalOpen = false" class="h-10 px-4 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                            <button type="submit" class="h-10 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">Import Data</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>

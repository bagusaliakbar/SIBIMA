@php
    $missingSupervisor = (int) ($dashboardData['missing_supervisor'] ?? 0);
    $activePartners = (int) ($dashboardData['active_partners'] ?? 0);
    $bkpBreakdown = $dashboardData['bkp_breakdown'] ?? collect();
    $pendingQueue = $dashboardData['pending_queue'] ?? collect();
    $hasActiveFilter = $filters['period_id'] !== '' || $filters['program_type'] !== '' || $filters['status'] !== '' || $filters['search'] !== '';
    $totalReg = max(1, (int) $stats['total']);
    $pctApproved = (int) round(($stats['approved'] / $totalReg) * 100);
    $pctPending = (int) round(($stats['pending'] / $totalReg) * 100);
    $pctCompleted = max(0, 100 - $pctApproved - $pctPending);
@endphp

{{-- Top 12-Col Bento: Pusat Aksi & Kesehatan Operasional + Sebaran 8 BKP --}}
<section class="grid grid-cols-1 lg:grid-cols-12 gap-5">
    {{-- Left: Pusat Aksi & Kesehatan Operasional (5 cols) --}}
    <div class="lg:col-span-5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm flex flex-col justify-between gap-4">
        <div class="space-y-4">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Pusat Aksi &amp; Kesehatan Operasional</h2>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Kontrol cepat pengajuan, pembimbing, dan direktori mitra.</p>
                </div>
                <span class="px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 tabular-nums">
                    {{ number_format($stats['total']) }} total
                </span>
            </div>

            {{-- 3 Operational Alert Tiles --}}
            <div class="grid grid-cols-3 gap-2.5">
                <div class="p-3 rounded-xl bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/60">
                    <p class="text-[11px] font-medium text-amber-800 dark:text-amber-300">Perlu Verifikasi</p>
                    <p class="text-xl font-bold text-amber-700 dark:text-amber-300 tabular-nums mt-0.5">{{ number_format($stats['pending']) }}</p>
                </div>
                <div class="p-3 rounded-xl bg-rose-50/70 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/60">
                    <p class="text-[11px] font-medium text-rose-800 dark:text-rose-300">P1/P2 Kosong</p>
                    <p class="text-xl font-bold text-rose-700 dark:text-rose-300 tabular-nums mt-0.5">{{ number_format($missingSupervisor) }}</p>
                </div>
                <div class="p-3 rounded-xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/60">
                    <p class="text-[11px] font-medium text-emerald-800 dark:text-emerald-300">Mitra Aktif</p>
                    <p class="text-xl font-bold text-emerald-700 dark:text-emerald-300 tabular-nums mt-0.5">{{ number_format($activePartners) }}</p>
                </div>
            </div>

            {{-- Quick Action Grid --}}
            <div class="grid grid-cols-2 gap-2.5">
                <button type="button" @click="importModalOpen = true"
                        class="h-10 px-3.5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center justify-center gap-1.5 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" /></svg>
                    <span>Import Excel (GForm)</span>
                </button>
                <a href="{{ route('mbkm.partners.index') }}"
                   class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5">
                    <span>Direktori Mitra</span>
                </a>
                <a href="{{ route('mbkm.analytics.index') }}"
                   class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5">
                    <span>Grafik Analitik</span>
                </a>
                <div class="grid grid-cols-2 gap-2">
                    <a href="{{ route('mbkm.export.excel', request()->query()) }}"
                       class="h-10 px-2.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center justify-center">
                        Excel
                    </a>
                    <a href="{{ route('mbkm.export.pdf', request()->query()) }}" target="_blank"
                       class="h-10 px-2.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center justify-center">
                        PDF
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Right: Sebaran 8 BKP & Status Pelaksanaan (7 cols) --}}
    <div class="lg:col-span-7 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Sebaran 8 BKP &amp; Status Pelaksanaan</h2>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">Distribusi program BKP serta proporsi status mahasiswa MBKM.</p>
            </div>
            <div class="flex items-center gap-3 text-[11px] font-semibold">
                <span class="text-blue-600 dark:text-blue-400">Aktif: {{ $stats['approved'] }}</span>
                <span class="text-amber-600 dark:text-amber-400">Menunggu: {{ $stats['pending'] }}</span>
                <span class="text-emerald-600 dark:text-emerald-400">Selesai: {{ $stats['completed'] }}</span>
            </div>
        </div>

        {{-- Stacked Status Progress Bar --}}
        <div class="w-full h-2.5 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden flex">
            @if($stats['total'] > 0)
                <div class="bg-blue-600 h-full" style="width: {{ $pctApproved }}%"></div>
                <div class="bg-amber-500 h-full" style="width: {{ $pctPending }}%"></div>
                <div class="bg-emerald-600 h-full" style="width: {{ $pctCompleted }}%"></div>
            @endif
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-1">
            {{-- BKP Horizontal Bars --}}
            <div class="space-y-2.5">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Top Program BKP</p>
                @foreach($bkpBreakdown as $item)
                    <div class="space-y-1">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-medium text-slate-700 dark:text-slate-200 truncate pr-2">{{ $item['name'] }}</span>
                            <span class="font-bold text-slate-800 dark:text-slate-100 tabular-nums shrink-0">{{ $item['count'] }}</span>
                        </div>
                        <div class="w-full h-1.5 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                            <div class="h-full rounded-full bg-orange-600" style="width: {{ $item['percent'] }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Pending Queue Quick Links --}}
            <div class="space-y-2.5">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Antrean Verifikasi Terbaru</p>
                @if($pendingQueue->isNotEmpty())
                    <div class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($pendingQueue as $pq)
                            <div class="py-2 first:pt-0 last:pb-0 flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-slate-800 dark:text-slate-100 truncate">{{ $pq->student?->name ?? '-' }}</p>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">{{ $pq->program_label }} &middot; {{ $pq->partner_name }}</p>
                                </div>
                                <a href="{{ route('mbkm.registrations.show', $pq) }}" class="text-xs font-semibold text-orange-600 hover:text-orange-700 dark:text-orange-400 shrink-0">
                                    Verifikasi &rarr;
                                </a>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="p-4 rounded-xl bg-slate-50/60 dark:bg-slate-800/40 border border-dashed border-slate-200 dark:border-slate-700 text-xs text-slate-500 dark:text-slate-400">
                        Tidak ada pengajuan menunggu verifikasi.
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>

{{-- 2-Tier Registration List Card --}}
<section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
    {{-- Tier 1 --}}
    <div class="px-5 py-4 sm:px-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Daftar Kegiatan MBKM &amp; Kerja Praktik</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">Klik detail kegiatan untuk melihat logbook, penetapan Pembimbing 1 &amp; 2, penilaian, dan konversi SKS.</p>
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
                                P1: {{ $reg->supervisor?->name ?? 'Belum ditetapkan' }}
                            </div>
                            <div class="text-slate-500 dark:text-slate-400">
                                P2: {{ $reg->second_supervisor_name !== '-' ? $reg->second_supervisor_name : ($reg->partner_mentor_name ?: 'Belum ditetapkan') }}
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
                            <p class="text-xs text-slate-500 dark:text-slate-400">Belum ada pengajuan kegiatan MBKM yang sesuai dengan filter saat ini.</p>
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

{{-- Import Modal --}}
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

@php
    $missingSupervisor = (int) ($dashboardData['missing_supervisor'] ?? 0);
    $activePartners = (int) ($dashboardData['active_partners'] ?? 0);
    $bkpBreakdown = $dashboardData['bkp_breakdown'] ?? collect();
    $earlyWarnings = $dashboardData['early_warnings'] ?? collect();
    $earlyWarningsCount = (int) ($dashboardData['early_warnings_count'] ?? 0);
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

            {{-- 3 Clickable Operational Alert Tiles --}}
            <div class="grid grid-cols-3 gap-2.5">
                <a href="{{ route('mbkm.students.index', ['status' => 'pending']) }}"
                   class="group p-3 rounded-xl bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/60 hover:ring-2 hover:ring-amber-300/60 dark:hover:ring-amber-700/60 transition-all block">
                    <p class="text-[11px] font-medium text-amber-800 dark:text-amber-300 group-hover:underline">Perlu Verifikasi</p>
                    <p class="text-xl font-bold text-amber-700 dark:text-amber-300 tabular-nums mt-0.5">{{ number_format($stats['pending']) }}</p>
                </a>
                <a href="{{ route('mbkm.students.index', ['missing_supervisor' => 1]) }}"
                   class="group p-3 rounded-xl bg-rose-50/70 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/60 hover:ring-2 hover:ring-rose-300/60 dark:hover:ring-rose-700/60 transition-all block">
                    <p class="text-[11px] font-medium text-rose-800 dark:text-rose-300 group-hover:underline">P1/P2 Kosong</p>
                    <p class="text-xl font-bold text-rose-700 dark:text-rose-300 tabular-nums mt-0.5">{{ number_format($missingSupervisor) }}</p>
                </a>
                <a href="{{ route('mbkm.partners.index') }}"
                   class="group p-3 rounded-xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/60 hover:ring-2 hover:ring-emerald-300/60 dark:hover:ring-emerald-700/60 transition-all block">
                    <p class="text-[11px] font-medium text-emerald-800 dark:text-emerald-300 group-hover:underline">Mitra Aktif</p>
                    <p class="text-xl font-bold text-emerald-700 dark:text-emerald-300 tabular-nums mt-0.5">{{ number_format($activePartners) }}</p>
                </a>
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

{{-- Radar Mahasiswa Pasif (Early Warning MBKM) --}}
@if($earlyWarnings->isNotEmpty())
    <section class="bg-white dark:bg-slate-900 border border-amber-200 dark:border-amber-800/60 rounded-2xl p-5 shadow-sm space-y-3.5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.65 18.5h16.7a1 1 0 00.86-1.5l-7.5-13a1 1 0 00-1.72 0z" /></svg>
                </span>
                <div>
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Radar Mahasiswa Pasif (Early Warning MBKM)</h2>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Peserta aktif yang belum mengisi logbook/absensi &ge; 7 hari atau pembimbing belum lengkap.</p>
                </div>
            </div>
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60 tabular-nums">
                {{ $earlyWarningsCount }} perlu perhatian
            </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3">
            @foreach($earlyWarnings as $ew)
                @php $ewReg = $ew['registration']; @endphp
                <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/80 flex flex-col justify-between gap-2.5">
                    <div class="space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">{{ $ewReg->student?->name ?? '-' }}</span>
                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold shrink-0 {{ $ew['severity'] === 'high' ? 'bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300' }}">
                                {{ $ew['inactive_days'] }}h
                            </span>
                        </div>
                        <p class="text-[11px] font-mono text-slate-500 dark:text-slate-400">{{ $ewReg->student?->identifier ?? '-' }}</p>
                        <p class="text-[11px] font-semibold text-amber-700 dark:text-amber-300">{{ $ew['reason'] }}</p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">{{ $ewReg->partner?->name ?? $ewReg->partner_name }}</p>
                    </div>
                    <a href="{{ route('mbkm.registrations.show', $ewReg) }}"
                       class="h-8 px-3 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-[11px] font-semibold inline-flex items-center justify-center">
                        Tinjau &rarr;
                    </a>
                </div>
            @endforeach
        </div>
    </section>
@endif

{{-- Compact Recent Submissions Card --}}
<section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
    <div class="px-5 py-4 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 dark:border-slate-800">
        <div>
            <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Pengajuan MBKM Terbaru</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">Ringkasan 5 pengajuan terbaru. Gunakan menu Mahasiswa MBKM untuk pencarian, filter lengkap, dan pengelolaan.</p>
        </div>

        <a href="{{ route('mbkm.students.index') }}"
           class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 shrink-0 transition-colors">
            <span>Kelola Semua Mahasiswa MBKM &rarr;</span>
        </a>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-left text-xs">
            <thead class="bg-slate-50/70 dark:bg-slate-800/50">
                <tr>
                    <th class="px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Mahasiswa</th>
                    <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Program BKP &amp; Mitra</th>
                    <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Pembimbing</th>
                    <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-center">Status</th>
                    <th class="px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse($registrations->take(5) as $reg)
                    @php $badge = $reg->status_badge; @endphp
                    <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/30 transition-colors">
                        <td class="px-5 py-3.5 whitespace-nowrap">
                            <div class="font-bold text-slate-800 dark:text-slate-100">{{ $reg->student?->name ?? '-' }}</div>
                            <div class="text-[11px] font-mono text-slate-500 dark:text-slate-400">{{ $reg->student?->identifier ?? '-' }}</div>
                        </td>
                        <td class="px-4 py-3.5 max-w-xs">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 mb-1">
                                {{ $reg->program_label }}
                            </span>
                            <div class="font-semibold text-slate-800 dark:text-slate-100 truncate">{{ $reg->activity_title }}</div>
                            <div class="text-[11px] text-slate-500 dark:text-slate-400 truncate">{{ $reg->partner_name }}</div>
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap text-[11px]">
                            <div class="text-slate-700 dark:text-slate-200 font-semibold">P1: {{ $reg->supervisor?->name ?? 'Belum ditetapkan' }}</div>
                            <div class="text-slate-500 dark:text-slate-400">P2: {{ $reg->second_supervisor_name !== '-' ? $reg->second_supervisor_name : 'Belum ditetapkan' }}</div>
                        </td>
                        <td class="px-4 py-3.5 text-center whitespace-nowrap">
                            <x-status-badge :type="$badge['type']" :label="$badge['label']" />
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
                        <td colspan="5" class="px-6 py-10 text-center">
                            <p class="text-sm font-bold text-slate-800 dark:text-slate-100">Belum Ada Data MBKM / Praktik Kerja</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Gunakan tombol Import Excel atau tunggu pengajuan mahasiswa.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

{{-- Import Modal --}}
<div x-show="importModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
    <div @click.away="importModalOpen = false" class="w-full max-w-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
            <div>
                <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Import Data MBKM dari Excel / Google Form</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400">Otomatis melewati data duplikat dan menautkan Pembimbing 1 &amp; Pembimbing 2 jika diisi.</p>
            </div>
            <button type="button" @click="importModalOpen = false" aria-label="Tutup dialog" class="w-8 h-8 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-100 hover:bg-slate-50 dark:hover:bg-slate-800 flex items-center justify-center shrink-0 transition-colors cursor-pointer"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg></button>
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

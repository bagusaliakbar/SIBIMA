@php
    $asP1 = (int) ($dashboardData['as_p1'] ?? 0);
    $asP2 = (int) ($dashboardData['as_p2'] ?? 0);
    $unscoredCount = (int) ($dashboardData['unscored_count'] ?? 0);
    $avgScore = $dashboardData['avg_score'] ?? null;
    $pendingLogbooksCount = (int) ($dashboardData['pending_logbooks_count'] ?? 0);
    $pendingLogbooks = $dashboardData['pending_logbooks'] ?? collect();
    $unscoredList = $dashboardData['unscored_list'] ?? collect();
    $bkpBreakdown = $dashboardData['bkp_breakdown'] ?? collect();
@endphp

{{-- Top Unified Metric & Quick Action Card --}}
<section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-100 dark:border-slate-800">
        <div class="flex items-center gap-3">
            <span class="w-10 h-10 rounded-xl bg-orange-50 dark:bg-orange-950/40 border border-orange-200 dark:border-orange-800/60 text-orange-600 dark:text-orange-400 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
            </span>
            <div>
                <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Ringkasan Bimbingan</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Ikhtisar antrean validasi logbook, penilaian P1/P2, dan sebaran program MBKM bimbingan Anda.</p>
            </div>
        </div>

        <a href="{{ route('mbkm.students.index') }}"
           class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 shrink-0 transition-colors">
            <span>Buka Daftar Mahasiswa MBKM &rarr;</span>
        </a>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 lg:divide-x lg:divide-slate-200 dark:lg:divide-slate-800">
        <div class="lg:pr-4">
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Bimbingan</p>
            <div class="flex items-baseline gap-2.5 mt-1">
                <span class="text-2xl font-bold text-slate-800 dark:text-slate-100 tabular-nums">{{ number_format($stats['total']) }}</span>
                <div class="flex items-center gap-1">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-blue-700 dark:bg-blue-950/40 dark:text-blue-300 border border-blue-200 dark:border-blue-800/60">P1: {{ $asP1 }}</span>
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 border border-slate-200 dark:border-slate-700">P2: {{ $asP2 }}</span>
                </div>
            </div>
        </div>

        <div class="lg:px-4">
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Logbook Pending</p>
            <p class="text-2xl font-bold mt-1 tabular-nums {{ $pendingLogbooksCount > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-slate-800 dark:text-slate-100' }}">
                {{ number_format($pendingLogbooksCount) }}
            </p>
            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Menunggu persetujuan</p>
        </div>

        <div class="lg:px-4">
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Perlu Penilaian</p>
            <p class="text-2xl font-bold mt-1 tabular-nums {{ $unscoredCount > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                {{ number_format($unscoredCount) }}
            </p>
            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Belum input nilai Anda</p>
        </div>

        <div class="lg:pl-4">
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Rata-rata Nilai</p>
            <p class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums">
                {{ $avgScore !== null ? number_format($avgScore, 1) : '-' }}
            </p>
            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Dari mahasiswa dinilai</p>
        </div>
    </div>
</section>

{{-- Main 12-Col Actionable Bento --}}
<section class="grid grid-cols-1 lg:grid-cols-12 gap-5">
    {{-- Left: Antrean Validasi Logbook (7 cols) --}}
    <div class="lg:col-span-7 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm flex flex-col justify-between">
        <div class="space-y-4">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Antrean Validasi Logbook</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Catatan aktivitas mahasiswa bimbingan yang menunggu persetujuan Anda.</p>
                </div>
                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60 tabular-nums shrink-0">
                    {{ $pendingLogbooksCount }} pending
                </span>
            </div>

            @if($pendingLogbooks->isNotEmpty())
                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach($pendingLogbooks as $log)
                        @php
                            $logReg = $log->registration;
                            $isP1Slot = (int) ($logReg?->supervisor_id) === (int) $user->id;
                            $isP2Slot = (int) ($logReg?->supervisor2_id) === (int) $user->id;
                            $dosenSlot = ($isP1Slot && ! $isP2Slot) ? 'p1' : (($isP2Slot && ! $isP1Slot) ? 'p2' : 'both');
                        @endphp
                        <div class="py-3.5 first:pt-0 last:pb-0 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-2 text-xs">
                                    <span class="font-bold text-slate-800 dark:text-slate-100">{{ $log->student?->name ?? '-' }}</span>
                                    <span class="font-mono text-[11px] text-slate-500 dark:text-slate-400">{{ $log->student?->identifier ?? '' }}</span>
                                    <span class="text-slate-300 dark:text-slate-600">&bull;</span>
                                    <span class="text-[11px] text-slate-500 dark:text-slate-400">{{ $log->log_date?->format('d M Y') }} ({{ number_format((float) $log->hours, 1) }} jam)</span>
                                </div>
                                <p class="text-xs text-slate-600 dark:text-slate-300 line-clamp-2">{{ $log->activity_summary }}</p>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">{{ $logReg?->activity_title }} &middot; {{ $logReg?->partner_name }}</p>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <form action="{{ route('mbkm.logbooks.review', $log) }}" method="POST" class="inline">
                                    @csrf
                                    <input type="hidden" name="status" value="approved">
                                    <input type="hidden" name="validator_slot" value="{{ $dosenSlot }}">
                                    <input type="hidden" name="return_to" value="dashboard">
                                    <button type="submit"
                                            class="h-9 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold cursor-pointer transition-colors">
                                        Setujui
                                    </button>
                                </form>
                                <a href="{{ route('mbkm.registrations.show', ['registration' => $log->mbkm_registration_id, 'tab' => 'logbooks']) }}"
                                   class="h-9 px-3 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center transition-colors">
                                    Detail
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="py-12 text-center rounded-xl bg-slate-50/60 dark:bg-slate-800/40 border border-dashed border-slate-200 dark:border-slate-700">
                    <p class="text-xs font-semibold text-slate-700 dark:text-slate-200">Semua logbook mahasiswa bimbingan sudah divalidasi.</p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Antrean akan muncul otomatis saat mahasiswa mengirim entri logbook baru.</p>
                </div>
            @endif
        </div>
    </div>

    {{-- Right: Stacked Operational Cards (5 cols) --}}
    <div class="lg:col-span-5 space-y-5">
        {{-- Card 1: Menunggu Input Nilai --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm space-y-3.5">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Menunggu Input Nilai</h3>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Mahasiswa yang belum menerima nilai dari Anda.</p>
                </div>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60 tabular-nums">
                    {{ $unscoredCount }}
                </span>
            </div>

            @if($unscoredList->isNotEmpty())
                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach($unscoredList as $item)
                        @php
                            $roleBadge = (int) $item->supervisor_id === (int) $user->id ? 'P1' : 'P2';
                        @endphp
                        <div class="py-2.5 first:pt-0 last:pb-0 flex items-center justify-between gap-2.5">
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <p class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">{{ $item->student?->name ?? '-' }}</p>
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700 shrink-0">{{ $roleBadge }}</span>
                                </div>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">
                                    {{ $item->activity_title }}
                                    @if($item->final_report_path)
                                        &middot; <span class="text-emerald-600 dark:text-emerald-400 font-semibold">Laporan tersedia</span>
                                    @endif
                                </p>
                                @php
                                    $lbCount = (int) ($item->logbooks_count ?? 0);
                                    $attCount = (int) ($item->present_attendances_count ?? 0);
                                    $sksCount = (int) ($item->total_sks ?? 0);
                                @endphp
                                <div class="flex flex-wrap items-center gap-1 mt-1">
                                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full text-[10px] font-semibold border tabular-nums bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">
                                        {{ $lbCount }} Logbook
                                    </span>
                                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full text-[10px] font-semibold border tabular-nums bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                                        {{ $attCount }} Hadir
                                    </span>
                                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full text-[10px] font-semibold border tabular-nums bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60">
                                        {{ $sksCount }} SKS
                                    </span>
                                </div>
                            </div>
                            <a href="{{ route('mbkm.registrations.show', ['registration' => $item, 'tab' => 'evaluation']) }}"
                               class="h-8 px-3 rounded-lg bg-orange-600 hover:bg-orange-700 text-white text-[11px] font-semibold inline-flex items-center shrink-0 transition-colors">
                                Beri Nilai &rarr;
                            </a>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="p-4 rounded-xl bg-slate-50/60 dark:bg-slate-800/40 border border-dashed border-slate-200 dark:border-slate-700 text-xs text-slate-500 dark:text-slate-400">
                    Seluruh mahasiswa bimbingan aktif sudah memiliki nilai Anda.
                </div>
            @endif
        </div>

        {{-- Card 2: Sebaran Program BKP Bimbingan --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm space-y-3.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Sebaran Program BKP Bimbingan</h3>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Distribusi program dan status kegiatan bimbingan.</p>
                </div>
                <div class="flex items-center gap-2.5 text-[11px] font-semibold">
                    <span class="text-blue-600 dark:text-blue-400">Aktif: {{ $stats['approved'] }}</span>
                    <span class="text-emerald-600 dark:text-emerald-400">Selesai: {{ $stats['completed'] }}</span>
                </div>
            </div>

            @if($bkpBreakdown->isNotEmpty())
                <div class="space-y-2.5">
                    @foreach($bkpBreakdown as $bkp)
                        <div class="space-y-1">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-medium text-slate-700 dark:text-slate-200 truncate pr-2">{{ $bkp['name'] }}</span>
                                <span class="font-bold text-slate-800 dark:text-slate-100 tabular-nums shrink-0">{{ $bkp['count'] }} mhs</span>
                            </div>
                            <div class="w-full h-1.5 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                                <div class="h-full rounded-full bg-orange-600" style="width: {{ $bkp['percent'] }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-xs text-slate-500 dark:text-slate-400">Belum ada data mahasiswa bimbingan MBKM.</p>
            @endif
        </div>

        {{-- Card 3: Radar Mahasiswa Pasif (Early Warning) --}}
        @php
            $dosenEarlyWarnings = $dashboardData['early_warnings'] ?? collect();
        @endphp
        @if($dosenEarlyWarnings->isNotEmpty())
            <div class="bg-white dark:bg-slate-900 border border-amber-200 dark:border-amber-800/60 rounded-2xl p-5 shadow-sm space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Radar Mahasiswa Pasif</h3>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Bimbingan aktif tanpa logbook/absensi &ge; 7 hari.</p>
                    </div>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60 tabular-nums">
                        {{ $dosenEarlyWarnings->count() }}
                    </span>
                </div>
                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach($dosenEarlyWarnings->take(5) as $ew)
                        @php $ewReg = $ew['registration']; @endphp
                        <div class="py-2 first:pt-0 last:pb-0 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">{{ $ewReg->student?->name ?? '-' }}</p>
                                <p class="text-[11px] text-amber-700 dark:text-amber-300 truncate">{{ $ew['reason'] }}</p>
                            </div>
                            <a href="{{ route('mbkm.registrations.show', $ewReg) }}"
                               class="h-7 px-2.5 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-[11px] font-semibold inline-flex items-center shrink-0">
                                Tinjau
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</section>

@php
    $asP1 = (int) ($dashboardData['as_p1'] ?? 0);
    $asP2 = (int) ($dashboardData['as_p2'] ?? 0);
    $unscoredCount = (int) ($dashboardData['unscored_count'] ?? 0);
    $avgScore = $dashboardData['avg_score'] ?? null;
    $pendingLogbooksCount = (int) ($dashboardData['pending_logbooks_count'] ?? 0);
    $pendingLogbooks = $dashboardData['pending_logbooks'] ?? collect();
    $hasActiveFilter = $filters['period_id'] !== '' || $filters['program_type'] !== '' || $filters['status'] !== '' || $filters['search'] !== '';
@endphp

{{-- Top 12-Col Bento: Unified Mentoring Summary + Antrean Validasi Logbook --}}
<section class="grid grid-cols-1 lg:grid-cols-12 gap-5">
    {{-- Left: Unified Mentoring Summary Card (4 cols) --}}
    <div class="lg:col-span-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Ringkasan Bimbingan</h2>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Beban bimbingan P1 &amp; P2 Anda</p>
                </div>
                <span class="w-9 h-9 rounded-xl bg-orange-50 dark:bg-orange-950/40 border border-orange-200 dark:border-orange-800/60 text-orange-600 dark:text-orange-400 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                </span>
            </div>

            <div class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                <div class="py-3 first:pt-0 flex items-center justify-between gap-2">
                    <div>
                        <p class="font-semibold text-slate-700 dark:text-slate-200">Total Mahasiswa Bimbingan</p>
                        <div class="flex items-center gap-1.5 mt-1">
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-blue-700 dark:bg-blue-950/40 dark:text-blue-300 border border-blue-200 dark:border-blue-800/60">P1: {{ $asP1 }}</span>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 border border-slate-200 dark:border-slate-700">P2: {{ $asP2 }}</span>
                        </div>
                    </div>
                    <span class="text-xl font-bold text-slate-800 dark:text-slate-100 tabular-nums">{{ number_format($stats['total']) }}</span>
                </div>

                <div class="py-3 flex items-center justify-between gap-2">
                    <span class="font-medium text-slate-600 dark:text-slate-300">Logbook Menunggu Validasi</span>
                    <span class="px-2.5 py-1 rounded-lg text-xs font-bold tabular-nums {{ $pendingLogbooksCount > 0 ? 'bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400' }}">
                        {{ number_format($pendingLogbooksCount) }}
                    </span>
                </div>

                <div class="py-3 flex items-center justify-between gap-2">
                    <span class="font-medium text-slate-600 dark:text-slate-300">Belum Dinilai</span>
                    <span class="px-2.5 py-1 rounded-lg text-xs font-bold tabular-nums {{ $unscoredCount > 0 ? 'bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60' : 'bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' }}">
                        {{ number_format($unscoredCount) }}
                    </span>
                </div>

                <div class="py-3 last:pb-0 flex items-center justify-between gap-2">
                    <span class="font-medium text-slate-600 dark:text-slate-300">Rata-rata Nilai Bimbingan</span>
                    <span class="text-base font-bold text-emerald-600 dark:text-emerald-400 tabular-nums">{{ $avgScore !== null ? number_format($avgScore, 1) : '-' }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Right: Antrean Validasi Logbook (8 cols) --}}
    <div class="lg:col-span-8 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between gap-3 mb-4">
                <div>
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Antrean Validasi Logbook</h2>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Catatan aktivitas mahasiswa bimbingan yang menunggu persetujuan Anda.</p>
                </div>
                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60 tabular-nums">
                    {{ $pendingLogbooksCount }} pending
                </span>
            </div>

            @if($pendingLogbooks->isNotEmpty())
                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach($pendingLogbooks as $log)
                        <div class="py-3 first:pt-0 last:pb-0 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="min-w-0 space-y-0.5">
                                <div class="flex flex-wrap items-center gap-2 text-xs">
                                    <span class="font-bold text-slate-800 dark:text-slate-100">{{ $log->student?->name ?? '-' }}</span>
                                    <span class="font-mono text-[11px] text-slate-500 dark:text-slate-400">{{ $log->student?->identifier ?? '' }}</span>
                                    <span class="text-slate-300 dark:text-slate-600">&bull;</span>
                                    <span class="text-[11px] text-slate-500 dark:text-slate-400">{{ $log->log_date?->format('d M Y') }} ({{ number_format((float) $log->hours, 1) }} jam)</span>
                                </div>
                                <p class="text-xs text-slate-600 dark:text-slate-300 truncate">{{ $log->activity_summary }}</p>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">{{ $log->registration?->activity_title }} &middot; {{ $log->registration?->partner_name }}</p>
                            </div>
                            <a href="{{ route('mbkm.registrations.show', $log->mbkm_registration_id) }}"
                               class="h-8 px-3 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center shrink-0 transition-colors">
                                Tinjau &rarr;
                            </a>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="py-10 text-center rounded-xl bg-slate-50/60 dark:bg-slate-800/40 border border-dashed border-slate-200 dark:border-slate-700">
                    <p class="text-xs font-semibold text-slate-700 dark:text-slate-200">Semua logbook mahasiswa bimbingan sudah divalidasi.</p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Antrean akan muncul otomatis saat mahasiswa mengirim entri logbook baru.</p>
                </div>
            @endif
        </div>
    </div>
</section>

{{-- Bottom Section: Daftar Mahasiswa Bimbingan MBKM --}}
<section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
    <div class="px-5 py-4 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Daftar Mahasiswa Bimbingan MBKM</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">Kelola validasi logbook, laporan akhir, dan input nilai sesuai peran Pembimbing 1 atau Pembimbing 2.</p>
        </div>
        <a href="{{ route('mbkm.students.index') }}" class="text-xs font-semibold text-orange-600 hover:text-orange-700 dark:text-orange-400 shrink-0">
            Lihat Semua &rarr;
        </a>
    </div>

    <div class="px-5 py-3.5 sm:px-6 border-t border-slate-100 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40">
        <form method="GET" action="{{ route('mbkm.index') }}" class="flex flex-wrap items-center gap-2.5">
            <input type="text" name="search" value="{{ $filters['search'] }}" placeholder="Cari nama, NPM, atau kegiatan..."
                   class="w-full sm:w-56 h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200 px-3.5 focus:border-orange-500 focus:ring-orange-500">

            <select name="period_id" class="w-full sm:w-44 h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 px-3 focus:border-orange-500 focus:ring-orange-500">
                <option value="">Semua Periode</option>
                @foreach($periods as $p)
                    <option value="{{ $p->id }}" @selected($filters['period_id'] === (string) $p->id)>{{ $p->name }}</option>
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

    <div class="overflow-x-auto border-t border-slate-100 dark:border-slate-800">
        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-left text-xs">
            <thead class="bg-slate-50/70 dark:bg-slate-800/50">
                <tr>
                    <th class="px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Mahasiswa</th>
                    <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Kegiatan &amp; Mitra</th>
                    <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Peran Anda</th>
                    <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-center">Progres &amp; Nilai</th>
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
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            @if($isP1)
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-blue-50 text-blue-800 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60">
                                    Pembimbing 1
                                </span>
                            @endif
                            @if($isP2)
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                                    Pembimbing 2
                                </span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 text-center whitespace-nowrap">
                            <div class="font-bold text-slate-800 dark:text-slate-100 tabular-nums">{{ $reg->logbooks_count }} logbook</div>
                            <div class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">
                                P1: {{ $reg->supervisor_score ?? '-' }} &middot; P2: {{ $reg->mitra_score ?? '-' }}
                            </div>
                        </td>
                        <td class="px-4 py-3.5 text-center whitespace-nowrap">
                            <x-status-badge :type="$badge['type']" :label="$badge['label']" />
                        </td>
                        <td class="px-5 py-3.5 text-right whitespace-nowrap">
                            <a href="{{ route('mbkm.registrations.show', $reg) }}"
                               class="h-8 px-3 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center transition-colors">
                                Kelola &rarr;
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center">
                            <p class="text-sm font-bold text-slate-800 dark:text-slate-100">Belum Ada Mahasiswa Bimbingan</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Belum ada mahasiswa bimbingan MBKM yang sesuai dengan filter ini.</p>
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

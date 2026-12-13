@php
    $totalHours = (float) ($dashboardData['total_hours'] ?? 0);
    $unscoredCount = (int) ($dashboardData['unscored_count'] ?? 0);
    $pendingLogbooksCount = (int) ($dashboardData['pending_logbooks_count'] ?? 0);
    $pendingLogbooks = $dashboardData['pending_logbooks'] ?? collect();
    $hasActiveFilter = $filters['period_id'] !== '' || $filters['program_type'] !== '' || $filters['status'] !== '' || $filters['search'] !== '';
@endphp

{{-- Top Partner Summary Strip --}}
<section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 border-l-4 border-l-emerald-600 rounded-2xl p-5 shadow-sm">
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/60">
                Portal Pembimbing Mitra / Lapangan
            </span>
            <h2 class="text-base sm:text-lg font-bold text-slate-800 dark:text-slate-100 mt-1.5">{{ $user->name }}</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">Validasi logbook lapangan harian dan berikan penilaian Pembimbing 2 untuk peserta magang / MBKM.</p>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 shrink-0">
            <div class="px-4 py-2.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80">
                <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Peserta Aktif</p>
                <p class="text-lg font-bold text-slate-800 dark:text-slate-100 tabular-nums">{{ number_format($stats['approved']) }}</p>
            </div>
            <div class="px-4 py-2.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80">
                <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Total Jam Lapangan</p>
                <p class="text-lg font-bold text-blue-600 dark:text-blue-400 tabular-nums">{{ number_format($totalHours, 1) }}</p>
            </div>
            <div class="px-4 py-2.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80">
                <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Logbook Pending</p>
                <p class="text-lg font-bold text-amber-600 dark:text-amber-400 tabular-nums">{{ number_format($pendingLogbooksCount) }}</p>
            </div>
            <div class="px-4 py-2.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80">
                <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Belum Dinilai</p>
                <p class="text-lg font-bold text-rose-600 dark:text-rose-400 tabular-nums">{{ number_format($unscoredCount) }}</p>
            </div>
        </div>
    </div>
</section>

{{-- Middle 12-Col Split Workbench --}}
<section class="grid grid-cols-1 lg:grid-cols-12 gap-5">
    {{-- Left: Daftar Peserta Magang / MBKM (7 cols) --}}
    <div class="lg:col-span-7 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Daftar Peserta Magang / MBKM</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Mahasiswa yang dibimbing langsung pada instansi/mitra Anda.</p>
            </div>
            <div class="flex items-center gap-3 shrink-0">
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 tabular-nums">{{ number_format($stats['total']) }} peserta</span>
                <a href="{{ route('mbkm.students.index') }}" class="text-xs font-semibold text-orange-600 hover:text-orange-700 dark:text-orange-400">
                    Lihat Semua &rarr;
                </a>
            </div>
        </div>

        <div class="px-5 py-3 border-b border-slate-100 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40">
            <form method="GET" action="{{ route('mbkm.index') }}" class="flex flex-wrap items-center gap-2">
                <input type="text" name="search" value="{{ $filters['search'] }}" placeholder="Cari nama, NPM, atau posisi..."
                       class="flex-1 min-w-[160px] h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200 px-3.5 focus:border-orange-500 focus:ring-orange-500">
                <select name="status" class="w-full sm:w-40 h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 px-3">
                    <option value="">Semua Status</option>
                    @foreach(\App\Models\MbkmRegistration::STATUSES as $key => $label)
                        <option value="{{ $key }}" @selected($filters['status'] === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">Filter</button>
                @if($hasActiveFilter)
                    <a href="{{ route('mbkm.index') }}" class="h-10 px-3 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center">Reset</a>
                @endif
            </form>
        </div>

        <div class="p-5 space-y-3">
            @forelse($registrations as $reg)
                @php $badge = $reg->status_badge; @endphp
                <div class="p-4 rounded-xl bg-slate-50/60 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="space-y-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-bold text-sm text-slate-800 dark:text-slate-100">{{ $reg->student?->name ?? '-' }}</span>
                            <span class="text-[11px] font-mono text-slate-500 dark:text-slate-400">{{ $reg->student?->identifier ?? '-' }}</span>
                            <x-status-badge :type="$badge['type']" :label="$badge['label']" />
                        </div>
                        <p class="text-xs font-semibold text-slate-700 dark:text-slate-200 truncate">
                            {{ $reg->program_label }} &middot; {{ $reg->activity_title }}
                        </p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">
                            Pembimbing 1: {{ $reg->supervisor?->name ?? 'Belum ditetapkan' }} &middot; {{ $reg->logbooks_count }} logbook
                        </p>
                    </div>

                    <div class="flex items-center gap-3 shrink-0">
                        <div class="text-right">
                            <p class="text-[10px] font-medium uppercase text-slate-500 dark:text-slate-400">Nilai P2</p>
                            <p class="text-xs font-bold text-slate-800 dark:text-slate-100 tabular-nums">
                                {{ $reg->mitra_score !== null ? number_format($reg->mitra_score, 1) : 'Belum' }}
                            </p>
                        </div>
                        <a href="{{ route('mbkm.registrations.show', $reg) }}"
                           class="h-9 px-3.5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold inline-flex items-center transition-colors">
                            Validasi &amp; Nilai &rarr;
                        </a>
                    </div>
                </div>
            @empty
                <div class="py-10 text-center">
                    <p class="text-sm font-bold text-slate-800 dark:text-slate-100">Belum Ada Peserta Bimbingan Mitra</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Peserta akan tampil setelah Kaprodi menautkan akun mitra Anda sebagai Pembimbing 2.</p>
                </div>
            @endforelse
        </div>

        @if($registrations->hasPages())
            <div class="px-5 py-3.5 border-t border-slate-100 dark:border-slate-800">
                {{ $registrations->links() }}
            </div>
        @endif
    </div>

    {{-- Right: Logbook Lapangan Menunggu Persetujuan (5 cols) --}}
    <div class="lg:col-span-5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm space-y-4">
        <div class="flex items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Logbook Lapangan Menunggu Persetujuan</h2>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">Aktivitas harian peserta yang perlu validasi mitra.</p>
            </div>
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60 tabular-nums">
                {{ $pendingLogbooksCount }}
            </span>
        </div>

        @if($pendingLogbooks->isNotEmpty())
            <div class="divide-y divide-slate-100 dark:divide-slate-800">
                @foreach($pendingLogbooks as $log)
                    <div class="py-3 first:pt-0 last:pb-0 space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-slate-800 dark:text-slate-100">{{ $log->student?->name ?? '-' }}</span>
                            <span class="text-[11px] text-slate-500 dark:text-slate-400">{{ $log->log_date?->format('d M Y') }} &middot; {{ number_format((float) $log->hours, 1) }} jam</span>
                        </div>
                        <p class="text-xs text-slate-600 dark:text-slate-300 line-clamp-2">{{ $log->activity_summary }}</p>
                        <div class="flex items-center justify-between gap-2 pt-1">
                            <span class="text-[11px] text-slate-500 dark:text-slate-400 truncate">{{ $log->registration?->activity_title }}</span>
                            <a href="{{ route('mbkm.registrations.show', $log->mbkm_registration_id) }}" class="text-xs font-semibold text-orange-600 hover:text-orange-700 dark:text-orange-400 shrink-0">
                                Review &rarr;
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="py-10 text-center rounded-xl bg-slate-50/60 dark:bg-slate-800/40 border border-dashed border-slate-200 dark:border-slate-700">
                <p class="text-xs font-semibold text-slate-700 dark:text-slate-200">Tidak ada logbook yang menunggu validasi.</p>
            </div>
        @endif
    </div>
</section>

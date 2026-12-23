@php
    $ews = $dashboard['ews'] ?? null;
    $ewsSummary = $ews['summary'] ?? ['total_at_risk' => 0, 'low_ipk_count' => 0, 'ips_drop_count' => 0, 'no_krs_count' => 0, 'critical_semester_count' => 0, 'repeat_course_count' => 0];
    $ewsStudents = ($ews['students'] ?? collect())->take(8);
@endphp

<section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <span class="w-9 h-9 rounded-xl bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800/60 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </span>
            <div>
                <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Early Warning System (EWS) Akademik</h3>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">Deteksi otomatis mahasiswa berisiko (IPK &lt; 2,00, IPS turun &ge; 0,50, MK Nilai D/E, belum KRS/Non-Aktif, atau Semester &ge; 10).</p>
            </div>
        </div>

        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold border {{ $ewsSummary['total_at_risk'] > 0 ? 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60' : 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' }}">
            {{ $ewsSummary['total_at_risk'] }} Mahasiswa Perlu Perhatian
        </span>
    </div>

    <div class="px-5 py-3.5 bg-slate-50/60 dark:bg-slate-800/30 border-b border-slate-100 dark:border-slate-800 grid grid-cols-2 lg:grid-cols-5 gap-3">
        <div class="p-3 rounded-xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800">
            <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">IPK &lt; 2,00</p>
            <p class="text-lg font-bold text-rose-600 dark:text-rose-400 tabular-nums mt-0.5">{{ $ewsSummary['low_ipk_count'] }}</p>
        </div>
        <div class="p-3 rounded-xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800">
            <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">IPS Turun &ge; 0,50</p>
            <p class="text-lg font-bold text-amber-600 dark:text-amber-400 tabular-nums mt-0.5">{{ $ewsSummary['ips_drop_count'] }}</p>
        </div>
        <div class="p-3 rounded-xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800">
            <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">MK Nilai D/E</p>
            <p class="text-lg font-bold text-rose-600 dark:text-rose-400 tabular-nums mt-0.5">{{ $ewsSummary['repeat_course_count'] ?? 0 }}</p>
        </div>
        <div class="p-3 rounded-xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800">
            <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Belum KRS / Non-Aktif</p>
            <p class="text-lg font-bold text-amber-600 dark:text-amber-400 tabular-nums mt-0.5">{{ $ewsSummary['no_krs_count'] }}</p>
        </div>
        <div class="p-3 rounded-xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 col-span-2 lg:col-span-1">
            <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Masa Studi Kritis (&ge; Smt 10)</p>
            <p class="text-lg font-bold text-rose-600 dark:text-rose-400 tabular-nums mt-0.5">{{ $ewsSummary['critical_semester_count'] }}</p>
        </div>
    </div>

    @if($ewsStudents->isNotEmpty())
        <ul class="divide-y divide-slate-100 dark:divide-slate-800">
            @foreach($ewsStudents as $row)
                @php $st = $row['student']; @endphp
                <li class="px-5 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-slate-50/50 dark:hover:bg-slate-800/20">
                    <div class="flex items-center gap-3 min-w-0">
                        <img src="{{ $st->avatar_url }}" alt="" class="w-9 h-9 rounded-xl object-cover border border-slate-200 dark:border-slate-700 shrink-0">
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">{{ $st->name }}</p>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 font-mono">
                                {{ $st->identifier ?? '-' }} &middot; Angkatan {{ $st->entry_year ?? '-' }}
                                @if($row['ipk'] !== null)
                                    &middot; IPK {{ number_format($row['ipk'], 2) }}
                                @endif
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5 sm:justify-end">
                        @foreach($row['reasons'] as $reason)
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold border {{ $reason['severity'] === 'high' ? 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60' : 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60' }}">
                                {{ $reason['label'] }}
                            </span>
                        @endforeach

                        <a href="{{ route('perwalian.students.index', ['search' => $st->identifier ?: $st->name]) }}" class="ml-1 inline-flex items-center px-2.5 py-1 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-[11px] font-semibold transition-colors">
                            Tinjau &rarr;
                        </a>
                        @php $waPhone = $st->phone ? \App\Helpers\PhoneHelper::formatForWhatsApp($st->phone) : null; @endphp
                        @if($waPhone)
                            <a href="https://wa.me/{{ $waPhone }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:hover:bg-emerald-900/50 dark:text-emerald-300 dark:border-emerald-800/60 text-[11px] font-semibold transition-colors">
                                WhatsApp
                            </a>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    @else
        <div class="px-5 py-8 text-center text-xs text-slate-500 dark:text-slate-400">
            Tidak ada mahasiswa yang terdeteksi berisiko akademik pada periode ini.
        </div>
    @endif
</section>

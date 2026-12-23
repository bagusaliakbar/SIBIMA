<section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    <a href="{{ route('perwalian.students.index') }}" class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-orange-300 dark:hover:border-orange-700 rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3 transition-colors">
        <div>
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400 group-hover:text-slate-700 dark:group-hover:text-slate-200">Mahasiswa Aktif</p>
            <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-1 tabular-nums">{{ $dashboard['total'] }}</p>
        </div>
        <span class="w-10 h-10 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 text-slate-500 dark:text-slate-400 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
        </span>
    </a>
    <a href="{{ route('perwalian.assignments.index', ['assignment_status' => 'assigned']) }}" class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-emerald-300 dark:hover:border-emerald-700 rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3 transition-colors">
        <div>
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400 group-hover:text-emerald-700 dark:group-hover:text-emerald-300">Sudah Punya Dosen PA</p>
            <p class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums">{{ $dashboard['assigned'] }}</p>
        </div>
        <span class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
        </span>
    </a>
    <a href="{{ route('perwalian.assignments.index', ['assignment_status' => 'unassigned']) }}" class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-amber-300 dark:hover:border-amber-700 rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3 transition-colors">
        <div>
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400 group-hover:text-amber-700 dark:group-hover:text-amber-300">Belum Punya Dosen PA</p>
            <p class="text-2xl font-bold text-amber-600 dark:text-amber-400 mt-1 tabular-nums">{{ $dashboard['unassigned'] }}</p>
        </div>
        <span class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
        </span>
    </a>
    <a href="{{ route('perwalian.monitoring.index', ['status' => 'sudah']) }}" class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-blue-300 dark:hover:border-blue-700 rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3 transition-colors">
        <div>
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400 group-hover:text-blue-700 dark:group-hover:text-blue-300">Sudah Perwalian</p>
            <p class="text-2xl font-bold text-blue-600 dark:text-blue-400 mt-1 tabular-nums">{{ $dashboard['completed'] }}</p>
        </div>
        <span class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800/60 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
        </span>
    </a>
</section>

@include('perwalian.dashboard.insights')

@include('perwalian.dashboard.ews')

<section class="grid grid-cols-1 lg:grid-cols-2 gap-4">
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Progres per Angkatan</h3>
        <p class="text-[11px] text-slate-500 dark:text-slate-400">Persentase mahasiswa sudah perwalian</p>
        <ul class="mt-4 space-y-3">
            @forelse($dashboard['by_cohort'] as $cohort)
                @php $pct = $cohort['total'] > 0 ? (int) round($cohort['completed'] / $cohort['total'] * 100) : 0; @endphp
                <li>
                    <div class="flex items-center justify-between text-xs mb-1">
                        <span class="font-semibold text-slate-700 dark:text-slate-200">Angkatan {{ $cohort['year'] }}</span>
                        <span class="text-slate-500 dark:text-slate-400 tabular-nums">{{ $cohort['completed'] }}/{{ $cohort['total'] }} &middot; {{ $pct }}%</span>
                    </div>
                    <div class="h-2.5 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                        <div class="h-full rounded-full bg-orange-600" style="width: {{ $pct }}%"></div>
                    </div>
                </li>
            @empty
                <li class="text-xs text-slate-500 dark:text-slate-400">Belum ada data angkatan.</li>
            @endforelse
        </ul>
    </div>

    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Kepatuhan per Dosen PA</h3>
        <p class="text-[11px] text-slate-500 dark:text-slate-400">Enam dosen dengan capaian perwalian terendah</p>
        <ul class="mt-4 space-y-3">
            @forelse($dashboard['by_advisor'] as $adv)
                <li>
                    <div class="flex items-center justify-between text-xs mb-1">
                        <span class="font-semibold text-slate-700 dark:text-slate-200 truncate pr-2">{{ $adv['name'] }}</span>
                        <span class="text-slate-500 dark:text-slate-400 tabular-nums shrink-0">{{ $adv['completed'] }}/{{ $adv['total'] }} &middot; {{ $adv['rate'] }}%</span>
                    </div>
                    <div class="h-2.5 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                        <div class="h-full rounded-full {{ $adv['rate'] < 30 ? 'bg-rose-500' : ($adv['rate'] < 70 ? 'bg-amber-500' : 'bg-emerald-600') }}" style="width: {{ $adv['rate'] }}%"></div>
                    </div>
                </li>
            @empty
                <li class="text-xs text-slate-500 dark:text-slate-400">Belum ada pemetaan Dosen PA.</li>
            @endforelse
        </ul>
    </div>
</section>

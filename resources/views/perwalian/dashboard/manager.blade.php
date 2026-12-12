<section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Mahasiswa Aktif</p>
        <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-1 tabular-nums">{{ $dashboard['total'] }}</p>
    </div>
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Sudah Punya Dosen PA</p>
        <p class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums">{{ $dashboard['assigned'] }}</p>
    </div>
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Belum Punya Dosen PA</p>
        <p class="text-2xl font-bold text-amber-600 dark:text-amber-400 mt-1 tabular-nums">{{ $dashboard['unassigned'] }}</p>
    </div>
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Sudah Perwalian</p>
        <p class="text-2xl font-bold text-blue-600 dark:text-blue-400 mt-1 tabular-nums">{{ $dashboard['completed'] }}</p>
    </div>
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

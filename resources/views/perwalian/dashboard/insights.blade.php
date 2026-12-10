@php
    $statusTotal = max(1, $dashboard['total']);
    $segments = [
        ['label' => 'Disetujui PA', 'value' => $dashboard['approved'], 'color' => '#059669', 'dot' => 'bg-emerald-600'],
        ['label' => 'Menunggu ACC', 'value' => $dashboard['pending'], 'color' => '#d97706', 'dot' => 'bg-amber-600'],
        ['label' => 'Perlu Revisi', 'value' => $dashboard['revision'], 'color' => '#e11d48', 'dot' => 'bg-rose-600'],
        ['label' => 'Belum Perwalian', 'value' => $dashboard['belum'], 'color' => '#94a3b8', 'dot' => 'bg-slate-400'],
    ];
    $acc = 0;
    $stops = [];
    foreach ($segments as $seg) {
        $from = $acc / $statusTotal * 100;
        $acc += $seg['value'];
        $to = $acc / $statusTotal * 100;
        $stops[] = "{$seg['color']} {$from}% {$to}%";
    }
    $donut = $dashboard['total'] > 0 ? 'conic-gradient(' . implode(', ', $stops) . ')' : 'conic-gradient(#e2e8f0 0% 100%)';
    $completion = $dashboard['total'] > 0 ? (int) round($dashboard['approved'] / $dashboard['total'] * 100) : 0;
    $ipkMax = max(1, collect($dashboard['ipk_buckets'])->max('count'));
    $krsTotal = max(1, $dashboard['total']);
    $krsPct = (int) round($dashboard['krs_yes'] / $krsTotal * 100);
@endphp

<section class="grid grid-cols-1 lg:grid-cols-3 gap-4">
    {{-- Status Perwalian --}}
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Status Perwalian Semester</h3>
        <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $activePeriod?->name ?? 'Belum ada periode' }}</p>
        <div class="mt-4 flex items-center gap-5">
            <div class="relative w-28 h-28 shrink-0 rounded-full" style="background: {{ $donut }}" role="img" aria-label="Diagram status perwalian">
                <div class="absolute inset-3 rounded-full bg-white dark:bg-slate-900 flex flex-col items-center justify-center">
                    <span class="text-xl font-bold text-slate-800 dark:text-slate-100 tabular-nums">{{ $completion }}%</span>
                    <span class="text-[10px] text-slate-500 dark:text-slate-400">selesai</span>
                </div>
            </div>
            <ul class="space-y-1.5 min-w-0">
                @foreach($segments as $seg)
                    <li class="flex items-center gap-2 text-xs">
                        <span class="w-2.5 h-2.5 rounded-full {{ $seg['dot'] }} shrink-0"></span>
                        <span class="text-slate-600 dark:text-slate-300 truncate">{{ $seg['label'] }}</span>
                        <span class="ml-auto font-bold text-slate-800 dark:text-slate-100 tabular-nums">{{ $seg['value'] }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

    {{-- KRS --}}
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Pengisian KRS (Neo Feeder)</h3>
        <p class="text-[11px] text-slate-500 dark:text-slate-400">Sudah vs belum KRS pada periode ini</p>
        @if($dashboard['krs_synced'])
            <p class="mt-4 text-3xl font-bold text-slate-800 dark:text-slate-100 tabular-nums">{{ $krsPct }}<span class="text-lg text-slate-400">%</span></p>
            <div class="mt-2 h-3 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden" role="progressbar" aria-valuenow="{{ $krsPct }}" aria-valuemin="0" aria-valuemax="100">
                <div class="h-full bg-blue-600" style="width: {{ $krsPct }}%"></div>
            </div>
            <div class="mt-3 flex justify-between text-xs">
                <span class="text-blue-700 dark:text-blue-300 font-semibold">{{ $dashboard['krs_yes'] }} sudah KRS</span>
                <span class="text-slate-500 dark:text-slate-400 font-semibold">{{ $dashboard['krs_no'] }} belum</span>
            </div>
        @else
            <div class="mt-4 p-3 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/80 text-xs text-slate-600 dark:text-slate-300">
                Data KRS belum disinkronkan dari Neo Feeder untuk periode ini.
                @if(in_array($user->role, ['admin', 'kaprodi'], true))
                    <a href="{{ route('perwalian.neo-feeder.index') }}" class="font-semibold text-orange-700 dark:text-orange-400 hover:underline">Sinkronkan sekarang</a>
                @endif
            </div>
        @endif
    </div>

    {{-- IPK --}}
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Sebaran IPK</h3>
        <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $dashboard['ipk_known'] }} mahasiswa memiliki data IPK</p>
        @if($dashboard['ipk_known'] > 0)
            <ul class="mt-4 space-y-2">
                @foreach($dashboard['ipk_buckets'] as $i => $bucket)
                    <li class="flex items-center gap-2 text-xs">
                        <span class="w-20 shrink-0 text-slate-600 dark:text-slate-300 tabular-nums">{{ $bucket['label'] }}</span>
                        <div class="flex-1 h-2.5 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                            <div class="h-full rounded-full {{ $i === 0 ? 'bg-rose-500' : ($i === 1 ? 'bg-amber-500' : 'bg-emerald-600') }}" style="width: {{ (int) round($bucket['count'] / $ipkMax * 100) }}%"></div>
                        </div>
                        <span class="w-6 text-right font-bold text-slate-800 dark:text-slate-100 tabular-nums">{{ $bucket['count'] }}</span>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="mt-4 text-xs text-slate-500 dark:text-slate-400">Belum ada data IPK dari sinkronisasi Neo Feeder.</p>
        @endif
    </div>
</section>

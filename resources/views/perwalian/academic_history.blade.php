<x-app-layout>
    <x-slot name="header">
        <div class="w-full flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <x-breadcrumb :items="[
                    ['label' => 'Portal Modul', 'route' => route('portal.index')],
                    ['label' => 'Perwalian Akademik', 'route' => route('perwalian.index')],
                    ['label' => 'Riwayat Akademik & KRS', 'route' => null],
                ]" />
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                    Riwayat Akademik &amp; KRS
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    Pantau KRS semester aktif, riwayat mata kuliah lintas semester, serta perkembangan IPS &amp; IPK Anda.
                </p>
            </div>
        </div>
    </x-slot>

    @php
        $snapshots = ($academicSnapshots ?? collect())->values();
        $latestWithMetrics = $snapshots->first(fn ($s) => $s->ipk !== null || $s->ips !== null);
        $latestIpk = $latestWithMetrics?->ipk;
        $latestIps = $latestWithMetrics?->ips;
        $totalSksKumulatif = $snapshots->max('sks_total') ?? $snapshots->sum('krs_total_sks');

        $chartPoints = $snapshots
            ->filter(fn ($s) => $s->ips !== null || $s->ipk !== null)
            ->sortBy(fn ($s) => $s->academicPeriod?->code ?? '')
            ->values();
    @endphp

    <div class="w-full space-y-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Total Semester</p>
                <p class="mt-2 text-2xl font-bold text-slate-800 dark:text-slate-100">{{ $snapshots->count() }}</p>
            </div>

            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">IPK Terbaru</p>
                <p class="mt-2 text-2xl font-bold text-emerald-600 dark:text-emerald-400">
                    {{ $latestIpk !== null ? number_format((float) $latestIpk, 2) : '-' }}
                </p>
            </div>

            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">IPS Terbaru</p>
                <p class="mt-2 text-2xl font-bold text-orange-600 dark:text-orange-400">
                    {{ $latestIps !== null ? number_format((float) $latestIps, 2) : '-' }}
                </p>
            </div>

            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Total SKS Kumulatif</p>
                <p class="mt-2 text-2xl font-bold text-slate-800 dark:text-slate-100">{{ $totalSksKumulatif ?? 0 }}</p>
            </div>
        </div>

        @if($chartPoints->isNotEmpty())
            @php
                $svgW = 680;
                $svgH = 220;
                $padL = 42;
                $padR = 24;
                $padT = 20;
                $padB = 38;
                $plotW = $svgW - $padL - $padR;
                $plotH = $svgH - $padT - $padB;
                $count = $chartPoints->count();
                $xFor = fn (int $idx) => $count <= 1 ? ($padL + $plotW / 2) : ($padL + ($idx / ($count - 1)) * $plotW);
                $yFor = fn (float $val) => $padT + $plotH - (min(4.0, max(0.0, $val)) / 4.0) * $plotH;

                $ipsCoords = [];
                $ipkCoords = [];
                foreach ($chartPoints as $i => $pt) {
                    $x = round($xFor($i), 1);
                    if ($pt->ips !== null) {
                        $ipsCoords[] = ['x' => $x, 'y' => round($yFor((float) $pt->ips), 1), 'val' => number_format((float) $pt->ips, 2), 'label' => $pt->academicPeriod?->code ?? '-'];
                    }
                    if ($pt->ipk !== null) {
                        $ipkCoords[] = ['x' => $x, 'y' => round($yFor((float) $pt->ipk), 1), 'val' => number_format((float) $pt->ipk, 2), 'label' => $pt->academicPeriod?->code ?? '-'];
                    }
                }
                $ipsPolyline = implode(' ', array_map(fn ($p) => "{$p['x']},{$p['y']}", $ipsCoords));
                $ipkPolyline = implode(' ', array_map(fn ($p) => "{$p['x']},{$p['y']}", $ipkCoords));
            @endphp
            <section class="p-5 sm:p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm sm:text-base font-bold text-slate-800 dark:text-slate-100">Grafik Tren IPS &amp; IPK per Semester</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Perkembangan Indeks Prestasi Semester (IPS) dan Indeks Prestasi Kumulatif (IPK) skala 0,00 &ndash; 4,00.</p>
                    </div>
                    <div class="flex items-center gap-4 text-xs font-semibold">
                        <span class="inline-flex items-center gap-1.5 text-orange-600 dark:text-orange-400">
                            <span class="w-2.5 h-2.5 rounded-full bg-orange-500"></span> IPS
                        </span>
                        <span class="inline-flex items-center gap-1.5 text-emerald-600 dark:text-emerald-400">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> IPK
                        </span>
                    </div>
                </div>

                <div class="w-full overflow-x-auto">
                    <svg viewBox="0 0 {{ $svgW }} {{ $svgH }}" class="w-full min-w-[460px] h-56" role="img" aria-label="Grafik Tren IPS dan IPK">
                        @foreach([0, 1, 2, 3, 4] as $tick)
                            @php $gy = round($yFor((float) $tick), 1); @endphp
                            <line x1="{{ $padL }}" y1="{{ $gy }}" x2="{{ $svgW - $padR }}" y2="{{ $gy }}" class="stroke-slate-200 dark:stroke-slate-800" stroke-dasharray="3 3" stroke-width="1" />
                            <text x="{{ $padL - 8 }}" y="{{ $gy + 4 }}" text-anchor="end" class="fill-slate-400 dark:fill-slate-500 text-[10px] font-mono">{{ number_format($tick, 1) }}</text>
                        @endforeach

                        @if(count($ipkCoords) > 1)
                            <polyline fill="none" stroke="#10b981" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" points="{{ $ipkPolyline }}" />
                        @endif
                        @if(count($ipsCoords) > 1)
                            <polyline fill="none" stroke="#ea580c" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" points="{{ $ipsPolyline }}" />
                        @endif

                        @foreach($ipkCoords as $p)
                            <circle cx="{{ $p['x'] }}" cy="{{ $p['y'] }}" r="4" fill="#10b981" class="stroke-white dark:stroke-slate-900" stroke-width="1.5">
                                <title>IPK {{ $p['label'] }}: {{ $p['val'] }}</title>
                            </circle>
                            <text x="{{ $p['x'] }}" y="{{ $p['y'] - 8 }}" text-anchor="middle" class="fill-emerald-600 dark:fill-emerald-400 text-[10px] font-bold">{{ $p['val'] }}</text>
                        @endforeach

                        @foreach($ipsCoords as $p)
                            <circle cx="{{ $p['x'] }}" cy="{{ $p['y'] }}" r="4" fill="#ea580c" class="stroke-white dark:stroke-slate-900" stroke-width="1.5">
                                <title>IPS {{ $p['label'] }}: {{ $p['val'] }}</title>
                            </circle>
                            <text x="{{ $p['x'] }}" y="{{ $p['y'] + 14 }}" text-anchor="middle" class="fill-orange-600 dark:fill-orange-400 text-[10px] font-bold">{{ $p['val'] }}</text>
                        @endforeach

                        @foreach($chartPoints as $i => $pt)
                            <text x="{{ round($xFor($i), 1) }}" y="{{ $svgH - 10 }}" text-anchor="middle" class="fill-slate-500 dark:fill-slate-400 text-[10px] font-semibold">
                                {{ $pt->academicPeriod?->name ?? $pt->academicPeriod?->code ?? '-' }}
                            </text>
                        @endforeach
                    </svg>
                </div>
            </section>
        @endif

        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
            @include('profile.partials.student-krs-card', ['previousOnly' => false])
        </div>
    </div>
</x-app-layout>

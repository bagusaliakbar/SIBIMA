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
        $totalSksKumulatif = $snapshots->max('total_sks') ?? $snapshots->sum('sks_taken');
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

        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
            @include('profile.partials.student-krs-card', ['previousOnly' => false])
        </div>
    </div>
</x-app-layout>

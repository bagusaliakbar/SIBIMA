<x-app-layout>
    @section('title', 'Monitoring Logbook MBKM')

    <div
        class="space-y-6"
        x-data="{ activeTab: @js($defaultTab) }"
    >
        {{-- Header Card --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="space-y-1.5">
                <x-breadcrumb :items="[
                    ['label' => 'Portal Modul', 'route' => route('portal.index')],
                    ['label' => 'MBKM & Praktik Kerja', 'route' => route('mbkm.index')],
                    ['label' => 'Monitoring Logbook MBKM', 'route' => null],
                ]" />
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-orange-50 text-orange-700 border border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800/60">
                        <span class="w-1.5 h-1.5 rounded-full bg-orange-500"></span>
                        Khusus Kaprodi &amp; Admin
                    </span>
                    @if($activePeriod)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                            Periode Aktif: {{ $activePeriod->name }}
                        </span>
                    @endif
                </div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                    Monitoring Logbook MBKM
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                    Pantau keaktifan pengisian logbook harian mahasiswa MBKM, jam kegiatan, serta status validasi Pembimbing 1 &amp; Pembimbing 2.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a href="{{ route('mbkm.students.index') }}"
                   class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-2 transition">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span>Mahasiswa MBKM</span>
                </a>
                <a href="{{ route('mbkm.analytics.index') }}"
                   class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-2 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"/></svg>
                    <span>Analitik MBKM</span>
                </a>
            </div>
        </section>

        {{-- 4 KPI Cards --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Total Entri Logbook</p>
                <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-1.5 tabular-nums">{{ number_format($kpis['total_logbooks']) }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                    Akumulasi <span class="font-semibold text-slate-700 dark:text-slate-200">{{ number_format($kpis['total_hours'], 1) }} jam</span> kegiatan
                </p>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Logbook Disetujui</p>
                <p class="text-2xl font-bold text-emerald-700 dark:text-emerald-400 mt-1.5 tabular-nums">{{ number_format($kpis['approved_count']) }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                    <span class="font-semibold text-emerald-700 dark:text-emerald-400">{{ $kpis['approved_rate'] }}%</span> tervalidasi Pembimbing 1 &amp; 2
                </p>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Menunggu / Perlu Revisi</p>
                <p class="text-2xl font-bold text-amber-600 dark:text-amber-400 mt-1.5 tabular-nums">{{ number_format($kpis['pending_count']) }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                    <span class="font-semibold text-rose-600 dark:text-rose-400">{{ number_format($kpis['revision_count']) }}</span> entri perlu perbaikan mahasiswa
                </p>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Mahasiswa Menunggak (&ge; 7 Hari)</p>
                <p class="text-2xl font-bold {{ $kpis['overdue_students_count'] > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-700 dark:text-emerald-400' }} mt-1.5 tabular-nums">
                    {{ number_format($kpis['overdue_students_count']) }}
                </p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                    Dari {{ number_format($kpis['active_students_count']) }} mahasiswa MBKM terdaftar
                </p>
            </div>
        </section>

        {{-- 2-Tab Workspace --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            {{-- Tab Switcher + Period Selector --}}
            <div class="px-5 py-4 sm:px-6 border-b border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="inline-flex p-1 rounded-xl bg-slate-100 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 self-start">
                    <button type="button" @click="activeTab = 'summary'"
                            :class="activeTab === 'summary' ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 shadow-sm' : 'text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200'"
                            class="px-3.5 py-2 rounded-lg text-xs font-semibold transition cursor-pointer">
                        Rekap Progres Mahasiswa ({{ $studentSummaries->count() }})
                    </button>
                    <button type="button" @click="activeTab = 'entries'"
                            :class="activeTab === 'entries' ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 shadow-sm' : 'text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200'"
                            class="px-3.5 py-2 rounded-lg text-xs font-semibold transition cursor-pointer">
                        Seluruh Entri Logbook ({{ $logbooks->total() }})
                    </button>
                </div>

                <form method="GET" action="{{ route('mbkm.logbooks.index') }}" class="flex items-center gap-2">
                    <select name="academic_period_id" onchange="this.form.submit()"
                            class="h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200 box-border">
                        <option value="all" @selected($selectedPeriodId === null)>Semua Periode</option>
                        @foreach($periods as $period)
                            <option value="{{ $period->id }}" @selected((int) $selectedPeriodId === (int) $period->id)>{{ $period->name }}</option>
                        @endforeach
                    </select>
                </form>
            </div>

            {{-- TAB 1: REKAP PROGRES MAHASISWA --}}
            <div x-show="activeTab === 'summary'" x-cloak>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-slate-200 dark:border-slate-800 bg-slate-50/80 dark:bg-slate-800/60 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                <th class="px-5 py-3.5">Mahasiswa</th>
                                <th class="px-5 py-3.5">Program &amp; Mitra</th>
                                <th class="px-5 py-3.5">Pembimbing 1 &amp; 2</th>
                                <th class="px-5 py-3.5">Statistik Logbook</th>
                                <th class="px-5 py-3.5">Aktivitas Terakhir</th>
                                <th class="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-sm">
                            @forelse($studentSummaries as $row)
                                @php
                                    $reg = $row['registration'];
                                    $student = $reg->student;
                                @endphp
                                <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition-colors">
                                    <td class="px-5 py-4 align-top">
                                        <div class="font-bold text-slate-800 dark:text-slate-100">{{ $student?->name ?? '-' }}</div>
                                        <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 font-mono">{{ $student?->identifier ?? '-' }}</div>
                                    </td>
                                    <td class="px-5 py-4 align-top text-xs space-y-1">
                                        <div class="font-semibold text-slate-800 dark:text-slate-200">{{ $reg->partner_name }}</div>
                                        <div class="text-slate-500 dark:text-slate-400">{{ $reg->program_label ?? strtoupper($reg->program_type) }}</div>
                                    </td>
                                    <td class="px-5 py-4 align-top text-xs space-y-1">
                                        <div class="text-slate-700 dark:text-slate-300">
                                            <span class="text-slate-400">P1:</span> {{ $reg->supervisor?->name ?? 'Belum ditetapkan' }}
                                        </div>
                                        <div class="text-slate-700 dark:text-slate-300">
                                            <span class="text-slate-400">P2:</span> {{ $reg->supervisor2?->name ?? ($reg->mitraUser?->name ?? 'Belum ditetapkan') }}
                                        </div>
                                    </td>
                                    <td class="px-5 py-4 align-top text-xs space-y-1.5">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="px-2 py-0.5 rounded-full font-semibold bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                                {{ $row['total_logs'] }} entri ({{ $row['total_hours'] }} jam)
                                            </span>
                                            <span class="px-2 py-0.5 rounded-full font-semibold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">
                                                {{ $row['approved_logs'] }} disetujui
                                            </span>
                                        </div>
                                        @if($row['pending_logs'] > 0 || $row['revision_logs'] > 0)
                                            <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                                                @if($row['pending_logs'] > 0)
                                                    <span class="text-amber-700 dark:text-amber-300 font-medium">{{ $row['pending_logs'] }} menunggu</span>
                                                @endif
                                                @if($row['revision_logs'] > 0)
                                                    <span class="text-rose-700 dark:text-rose-300 font-medium">{{ $row['revision_logs'] }} revisi</span>
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 align-top text-xs space-y-1">
                                        @if($row['last_log_date'])
                                            <div class="font-semibold text-slate-800 dark:text-slate-100">
                                                {{ $row['last_log_date']->translatedFormat('d M Y') }}
                                            </div>
                                            @if($row['is_overdue'])
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60">
                                                    Menunggak {{ $row['days_since_last_log'] }} hari
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                                                    Aktif ({{ $row['days_since_last_log'] }} hari lalu)
                                                </span>
                                            @endif
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60">
                                                Belum Mengisi Logbook
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 align-top text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <a href="{{ route('mbkm.logbooks.index', array_filter(['academic_period_id' => $selectedPeriodId ?? 'all', 'registration_id' => $reg->id, 'tab' => 'entries'])) }}"
                                               class="h-8 px-3 rounded-lg bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center transition">
                                                Lihat Logbook
                                            </a>
                                            <a href="{{ route('mbkm.registrations.show', $reg) }}"
                                               class="h-8 px-3 rounded-lg bg-orange-50 hover:bg-orange-100 text-orange-700 border border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800/60 text-xs font-semibold inline-flex items-center transition">
                                                Detail MBKM
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-12 text-center text-sm text-slate-500 dark:text-slate-400">
                                        Belum ada mahasiswa MBKM aktif/selesai pada periode ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- TAB 2: SELURUH ENTRI LOGBOOK --}}
            @php
                $approvedEntryIds = collect($logbooks->items())
                    ->filter(fn ($l) => $l->status === 'approved' || $l->supervisor1_status === 'approved' || $l->supervisor2_status === 'approved')
                    ->pluck('id')
                    ->map(fn ($id) => (string) $id)
                    ->values()
                    ->all();
            @endphp
            <div x-show="activeTab === 'entries'" x-cloak
                 x-data="{
                     selectedEntryIds: [],
                     approvedIds: @js($approvedEntryIds),
                     toggleAll(checked) {
                         this.selectedEntryIds = checked ? [...this.approvedIds] : [];
                     }
                 }">
                {{-- Filter Bar --}}
                <div class="px-5 py-3.5 sm:px-6 bg-slate-50/60 dark:bg-slate-800/40 border-b border-slate-100 dark:border-slate-800">
                    <form method="GET" action="{{ route('mbkm.logbooks.index') }}" class="flex flex-wrap items-center gap-2.5">
                        <input type="hidden" name="tab" value="entries">
                        <input type="hidden" name="academic_period_id" value="{{ $selectedPeriodId ?? 'all' }}">

                        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari mahasiswa, NIM, mitra, aktivitas..."
                               class="h-10 w-full sm:w-60 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 box-border">

                        <select name="registration_id" class="h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200 box-border">
                            <option value="">Semua Mahasiswa MBKM</option>
                            @foreach($registrations as $reg)
                                <option value="{{ $reg->id }}" @selected((string) request('registration_id') === (string) $reg->id)>
                                    {{ $reg->student?->name }} ({{ $reg->partner_name }})
                                </option>
                            @endforeach
                        </select>

                        <select name="status" class="h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200 box-border">
                            <option value="">Semua Status</option>
                            <option value="pending" @selected(request('status') === 'pending')>Menunggu Validasi</option>
                            <option value="approved" @selected(request('status') === 'approved')>Disetujui</option>
                            <option value="revision" @selected(request('status') === 'revision')>Perlu Perbaikan</option>
                        </select>

                        <input type="date" name="date_from" value="{{ request('date_from') }}" title="Dari tanggal"
                               class="h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200 box-border">
                        <input type="date" name="date_to" value="{{ request('date_to') }}" title="Sampai tanggal"
                               class="h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200 box-border">

                        <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold cursor-pointer transition">
                            Filter
                        </button>
                        @if(request()->hasAny(['q', 'status', 'registration_id', 'date_from', 'date_to']))
                            <a href="{{ route('mbkm.logbooks.index', ['tab' => 'entries', 'academic_period_id' => $selectedPeriodId ?? 'all']) }}"
                               class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center">
                                Reset
                            </a>
                        @endif
                    </form>
                </div>

                <div x-show="selectedEntryIds.length > 0" x-cloak
                     class="px-5 py-2.5 sm:px-6 bg-amber-50/70 dark:bg-amber-950/20 border-b border-amber-200 dark:border-amber-800/60 flex flex-wrap items-center justify-between gap-3">
                    <div class="text-xs font-semibold text-amber-800 dark:text-amber-300">
                        <span x-text="selectedEntryIds.length"></span> logbook dipilih untuk dibatalkan persetujuannya.
                    </div>
                    <form action="{{ route('mbkm.logbooks.bulk-unapprove') }}" method="POST"
                          data-confirm="Batalkan persetujuan untuk semua logbook yang dipilih agar mahasiswa dapat mengedit kembali?"
                          data-confirm-title="Batalkan Persetujuan Logbook"
                          data-confirm-type="warning"
                          data-confirm-button="Ya, Batalkan"
                          class="inline-flex items-center gap-2">
                        @csrf
                        <input type="hidden" name="validator_slot" value="both">
                        <template x-for="id in selectedEntryIds" :key="id">
                            <input type="hidden" name="logbook_ids[]" :value="id">
                        </template>
                        <button type="submit"
                                class="h-8 px-3.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer transition shadow-xs">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6" /></svg>
                            <span>Batalkan Persetujuan (<span x-text="selectedEntryIds.length"></span>)</span>
                        </button>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-slate-200 dark:border-slate-800 bg-slate-50/80 dark:bg-slate-800/60 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                <th class="pl-5 pr-2 py-3.5 w-10">
                                    @if(count($approvedEntryIds) > 0)
                                        <input type="checkbox"
                                               title="Pilih semua logbook yang disetujui"
                                               :checked="selectedEntryIds.length > 0 && selectedEntryIds.length === approvedIds.length"
                                               @change="toggleAll($event.target.checked)"
                                               class="rounded border-slate-300 text-orange-600 focus:ring-orange-500 cursor-pointer">
                                    @endif
                                </th>
                                <th class="px-5 py-3.5">Tanggal &amp; Jam</th>
                                <th class="px-5 py-3.5">Mahasiswa &amp; Mitra</th>
                                <th class="px-5 py-3.5">Ringkasan Aktivitas</th>
                                <th class="px-5 py-3.5">Status Validasi (P1 &amp; P2)</th>
                                <th class="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-sm">
                            @forelse($logbooks as $log)
                                @php
                                    $reg = $log->registration;
                                    $hasSup2 = (bool) ($reg && ($reg->supervisor2_id || $reg->mitra_user_id));
                                    $s1 = $log->supervisor1_status ?: 'pending';
                                    $s2 = $log->supervisor2_status ?: 'pending';
                                    $badgeFor = fn (string $st) => match ($st) {
                                        'approved' => ['label' => 'Disetujui', 'cls' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60'],
                                        'revision' => ['label' => 'Revisi', 'cls' => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60'],
                                        default => ['label' => 'Menunggu', 'cls' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60'],
                                    };
                                    $agg = $badgeFor($log->status ?: 'pending');
                                    $b1 = $badgeFor($s1);
                                    $b2 = $badgeFor($s2);
                                @endphp
                                <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition-colors">
                                    <td class="pl-5 pr-2 py-4 align-top">
                                        @if(in_array((string) $log->id, $approvedEntryIds, true))
                                            <input type="checkbox" value="{{ $log->id }}" x-model="selectedEntryIds"
                                                   title="Pilih logbook untuk batalkan persetujuan"
                                                   class="rounded border-slate-300 text-orange-600 focus:ring-orange-500 cursor-pointer mt-0.5">
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 align-top text-xs whitespace-nowrap">
                                        <div class="font-bold text-slate-800 dark:text-slate-100">{{ $log->log_date?->translatedFormat('d M Y') ?? '-' }}</div>
                                        <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                            @if($log->start_time && $log->end_time)
                                                <span class="px-2 py-0.5 rounded bg-blue-50 text-blue-700 dark:bg-blue-950/40 dark:text-blue-300 font-medium">
                                                    {{ \Illuminate\Support\Str::substr($log->start_time, 0, 5) }}–{{ \Illuminate\Support\Str::substr($log->end_time, 0, 5) }}
                                                </span>
                                            @endif
                                            @if($log->week_number)
                                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 font-medium">
                                                    Minggu {{ $log->week_number }}
                                                </span>
                                            @endif
                                        </div>
                                        <div class="text-slate-500 dark:text-slate-400 mt-1">{{ number_format((float) $log->hours, 2) }} jam</div>
                                    </td>
                                    <td class="px-5 py-4 align-top text-xs">
                                        <div class="font-bold text-slate-800 dark:text-slate-100">{{ $reg?->student?->name ?? $log->student?->name ?? '-' }}</div>
                                        <div class="font-mono text-slate-500 dark:text-slate-400">{{ $reg?->student?->identifier ?? $log->student?->identifier ?? '-' }}</div>
                                        <div class="text-slate-600 dark:text-slate-300 mt-1">{{ $reg?->partner_name ?? '-' }}</div>
                                    </td>
                                    <td class="px-5 py-4 align-top text-xs max-w-md space-y-1">
                                        <p class="text-slate-800 dark:text-slate-100 font-medium leading-relaxed">{{ $log->activity_summary }}</p>
                                        @if($log->output_notes)
                                            <p class="text-slate-500 dark:text-slate-400">Output: {{ $log->output_notes }}</p>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 align-top text-xs space-y-1.5">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full font-semibold border {{ $agg['cls'] }}">
                                            {{ $agg['label'] }}
                                        </span>
                                        <div class="space-y-1 text-[11px]">
                                            <div class="flex items-center gap-1.5">
                                                <span class="text-slate-400">P1:</span>
                                                <span class="px-1.5 py-0.2 rounded border font-medium {{ $b1['cls'] }}">{{ $b1['label'] }}</span>
                                            </div>
                                            @if($hasSup2)
                                                <div class="flex items-center gap-1.5">
                                                    <span class="text-slate-400">P2:</span>
                                                    <span class="px-1.5 py-0.2 rounded border font-medium {{ $b2['cls'] }}">{{ $b2['label'] }}</span>
                                                </div>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-5 py-4 align-top text-right whitespace-nowrap">
                                        @if($reg)
                                            <a href="{{ route('mbkm.registrations.show', $reg) }}"
                                               class="h-8 px-3 rounded-lg bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center transition">
                                                Buka
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-12 text-center text-sm text-slate-500 dark:text-slate-400">
                                        Belum ada entri logbook yang sesuai filter.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($logbooks->hasPages())
                    <div class="px-5 py-4 border-t border-slate-100 dark:border-slate-800">
                        {{ $logbooks->links() }}
                    </div>
                @endif
            </div>
        </section>
    </div>
</x-app-layout>

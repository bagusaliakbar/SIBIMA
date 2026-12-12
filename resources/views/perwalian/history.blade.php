<x-app-layout>
    <x-slot name="header">
        <div class="w-full flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <x-breadcrumb :items="[
                    ['label' => 'Portal Modul', 'route' => route('portal.index')],
                    ['label' => 'Perwalian Akademik', 'route' => route('perwalian.index')],
                    ['label' => 'Riwayat Perwalian', 'route' => null],
                ]" />
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                    Riwayat Perwalian
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    @if($user->role === 'mahasiswa')
                        Arsip seluruh catatan perwalian semester, rencana studi, dan arahan Dosen PA Anda dari semester ke semester.
                    @elseif($user->role === 'dosen')
                        Arsip catatan perwalian seluruh mahasiswa bimbingan akademik Anda lintas periode semester.
                    @else
                        Arsip lengkap pelaksanaan perwalian akademik seluruh mahasiswa dan Dosen PA lintas periode semester.
                    @endif
                </p>
            </div>
        </div>
    </x-slot>

    <div
        x-data="{
            detailModalOpen: false,
            detailItem: {
                studentName: '',
                studentIdentifier: '',
                studentProgram: '',
                advisorName: '',
                periodName: '',
                sessionDate: '',
                sessionType: '',
                ips: '-',
                ipk: '-',
                sks: '-',
                studyPlan: '',
                advisorNotes: '',
                studentNotes: '',
                pdfUrl: '#',
            },
            openDetail(item) {
                this.detailItem = item;
                this.detailModalOpen = true;
            }
        }"
        class="w-full space-y-6"
    >
        @if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 flex items-center gap-3">
                <span class="w-8 h-8 rounded-full bg-emerald-100 dark:bg-emerald-900/60 text-emerald-700 dark:text-emerald-300 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                </span>
                <p class="text-xs sm:text-sm font-semibold text-emerald-800 dark:text-emerald-200">{{ session('success') }}</p>
            </div>
        @endif

        @if(session('error'))
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 flex items-center gap-3">
                <span class="w-8 h-8 rounded-full bg-rose-100 dark:bg-rose-900/60 text-rose-700 dark:text-rose-300 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </span>
                <p class="text-xs sm:text-sm font-semibold text-rose-800 dark:text-rose-200">{{ session('error') }}</p>
            </div>
        @endif

        {{-- KPI Cards --}}
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Sesi Perwalian</p>
                <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-1 tabular-nums">{{ $stats['total_sessions'] }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Periode Tercatat</p>
                <p class="text-2xl font-bold text-blue-600 dark:text-blue-400 mt-1 tabular-nums">{{ $stats['unique_periods'] }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Dengan Catatan PA</p>
                <p class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums">{{ $stats['with_advisor_notes'] }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                @if($user->role === 'mahasiswa')
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Perwalian Terakhir</p>
                    <p class="text-lg sm:text-xl font-bold text-orange-600 dark:text-orange-400 mt-1.5">{{ $stats['latest_date'] }}</p>
                @else
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Mahasiswa Tercatat</p>
                    <p class="text-2xl font-bold text-orange-600 dark:text-orange-400 mt-1 tabular-nums">{{ $stats['unique_students'] }}</p>
                @endif
            </div>
        </section>

        {{-- 2-Tier History Card --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            {{-- Tier 1 --}}
            <div class="p-4 sm:px-6 sm:py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Arsip Catatan Perwalian</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Menampilkan {{ $sessions->total() }} catatan perwalian{{ request()->filled('period_id') ? ' pada periode terpilih' : ' lintas semester' }}.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    @if($user->role === 'mahasiswa')
                        <a
                            href="{{ route('perwalian.control-card', request()->filled('period_id') ? ['period_id' => request('period_id')] : []) }}"
                            target="_blank"
                            class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 transition-colors"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                            Cetak Kartu Perwalian PDF
                        </a>
                    @else
                        <a
                            href="{{ route('perwalian.export.excel', request()->only(['period_id', 'entry_year', 'advisor_id', 'search'])) }}"
                            class="h-10 px-3.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:hover:bg-emerald-900/50 dark:text-emerald-300 dark:border-emerald-800/60 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                            Export Excel
                        </a>
                        <a
                            href="{{ route('perwalian.export.pdf', request()->only(['period_id', 'entry_year', 'advisor_id', 'search'])) }}"
                            target="_blank"
                            class="h-10 px-3.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 dark:text-rose-300 dark:border-rose-800/60 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>
                            Cetak PDF
                        </a>
                    @endif
                </div>
            </div>

            {{-- Tier 2 Filters --}}
            <form method="GET" action="{{ route('perwalian.history.index') }}" class="px-4 sm:px-6 py-3.5 border-t border-b border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40 flex flex-wrap items-center gap-2.5">
                <div class="relative w-full sm:w-64 lg:w-72">
                    <svg class="w-4 h-4 text-slate-400 pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="{{ $user->role === 'mahasiswa' ? 'Cari rencana studi atau catatan...' : 'Cari nama, NPM, atau catatan...' }}"
                        class="w-full h-10 pl-10 pr-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 placeholder:text-slate-400 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-colors"
                    />
                </div>

                <select name="period_id" class="w-full sm:w-auto min-w-[185px] h-10 pl-3.5 pr-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-colors">
                    <option value="">Semua Periode</option>
                    @foreach($periods as $p)
                        <option value="{{ $p->id }}" @selected((int) request('period_id') === $p->id)>{{ $p->name }} {{ $p->is_active ? '(Aktif)' : '' }}</option>
                    @endforeach
                </select>

                @if($user->role !== 'mahasiswa' && $entryYears->isNotEmpty())
                    <select name="entry_year" class="w-full sm:w-auto min-w-[155px] h-10 pl-3.5 pr-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-colors">
                        <option value="">Semua Angkatan</option>
                        @foreach($entryYears as $yr)
                            <option value="{{ $yr }}" @selected((string) request('entry_year') === (string) $yr)>Angkatan {{ $yr }}</option>
                        @endforeach
                    </select>
                @endif

                @if(in_array($user->role, ['admin', 'kaprodi'], true) && $advisors->isNotEmpty())
                    <select name="advisor_id" class="w-full sm:w-auto min-w-[180px] h-10 pl-3.5 pr-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-colors">
                        <option value="">Semua Dosen PA</option>
                        @foreach($advisors as $adv)
                            <option value="{{ $adv->id }}" @selected((string) request('advisor_id') === (string) $adv->id)>{{ $adv->name }}</option>
                        @endforeach
                    </select>
                @endif

                <div class="flex items-center gap-2 shrink-0">
                    <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 text-white text-xs font-semibold shadow-sm inline-flex items-center justify-center gap-1.5 transition-colors cursor-pointer shrink-0">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" /></svg>
                        Filter
                    </button>
                    @if(request()->hasAny(['search', 'period_id', 'entry_year', 'advisor_id']))
                        <a href="{{ route('perwalian.history.index') }}" class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 transition-colors shrink-0">
                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                            Reset
                        </a>
                    @endif
                </div>
            </form>

            {{-- Body --}}
            @if($user->role === 'mahasiswa')
                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($sessions as $session)
                        <article class="p-5 sm:p-6 space-y-3.5 hover:bg-slate-50/40 dark:hover:bg-slate-800/20 transition-colors">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $session->status_badge_class }}">
                                        {{ $session->status_label }}
                                    </span>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-blue-50 text-blue-800 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60">
                                        {{ $session->academicPeriod?->name ?? '-' }}
                                    </span>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700">
                                        {{ $session->session_type_label }}
                                    </span>
                                    <span class="text-xs text-slate-500 dark:text-slate-400">
                                        {{ $session->session_date->locale('id')->translatedFormat('d M Y') }} &middot; Dosen PA: <strong class="text-slate-700 dark:text-slate-200">{{ $session->advisor?->name ?? '-' }}</strong>
                                    </span>
                                </div>

                                <a
                                    href="{{ route('perwalian.control-card', ['period_id' => $session->academic_period_id]) }}"
                                    target="_blank"
                                    class="h-8 px-3 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 shrink-0 transition-colors"
                                >
                                    <svg class="w-3.5 h-3.5 text-rose-600 dark:text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                    Kartu PDF
                                </a>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <span class="px-2.5 py-1 rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700 text-slate-600 dark:text-slate-300 tabular-nums">
                                    IPS Lalu: <strong class="text-slate-800 dark:text-slate-100">{{ $session->ips_previous ?? '-' }}</strong>
                                </span>
                                <span class="px-2.5 py-1 rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700 text-slate-600 dark:text-slate-300 tabular-nums">
                                    IPK: <strong class="text-slate-800 dark:text-slate-100">{{ $session->ipk_current ?? '-' }}</strong>
                                </span>
                                <span class="px-2.5 py-1 rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700 text-slate-600 dark:text-slate-300 tabular-nums">
                                    Rencana SKS: <strong class="text-slate-800 dark:text-slate-100">{{ $session->sks_planned ?? '-' }}</strong>
                                </span>
                            </div>

                            <div class="grid grid-cols-1 lg:grid-cols-2 gap-3">
                                @if($session->study_plan)
                                    <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 space-y-1">
                                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Rencana Studi / Topik</p>
                                        <p class="text-xs text-slate-700 dark:text-slate-200 leading-relaxed whitespace-pre-line">{{ $session->study_plan }}</p>
                                    </div>
                                @endif
                                @if($session->advisor_notes)
                                    <div class="p-3.5 rounded-xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/60 space-y-1">
                                        <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-300">Catatan Dosen PA</p>
                                        <p class="text-xs text-slate-800 dark:text-slate-100 leading-relaxed whitespace-pre-line">{{ $session->advisor_notes }}</p>
                                    </div>
                                @endif
                            </div>

                            @if($session->student_notes)
                                <p class="text-xs text-slate-500 dark:text-slate-400">Catatan Anda: {{ $session->student_notes }}</p>
                            @endif
                        </article>
                    @empty
                        <div class="p-10 text-center space-y-1.5">
                            <p class="text-sm font-bold text-slate-800 dark:text-slate-100">Belum Ada Riwayat Perwalian</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Catatan perwalian yang Anda isi atau dicatat oleh Dosen PA akan tersimpan di sini.</p>
                        </div>
                    @endforelse
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-left text-xs">
                        <thead class="bg-slate-50/70 dark:bg-slate-800/50">
                            <tr>
                                <th class="px-4 sm:px-6 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Tanggal &amp; Periode</th>
                                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Mahasiswa</th>
                                @if(in_array($user->role, ['admin', 'kaprodi'], true))
                                    <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Dosen PA</th>
                                @endif
                                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Ringkasan &amp; Catatan PA</th>
                                <th class="px-4 sm:px-6 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($sessions as $session)
                                <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition-colors">
                                    <td class="px-4 sm:px-6 py-3.5 whitespace-nowrap">
                                        <p class="font-bold text-slate-800 dark:text-slate-100">{{ $session->session_date->locale('id')->translatedFormat('d M Y') }}</p>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $session->academicPeriod?->name ?? '-' }}</p>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <div class="flex items-center gap-3">
                                            @if($session->student)
                                                <img src="{{ $session->student->avatar_url }}" alt="{{ $session->student->name }}" class="w-8 h-8 rounded-xl object-cover border border-slate-200 dark:border-slate-700 shrink-0">
                                            @endif
                                            <div class="min-w-0">
                                                <p class="font-bold text-slate-800 dark:text-slate-100 truncate">{{ $session->student?->name ?? '-' }}</p>
                                                <p class="text-[11px] font-mono text-slate-500 dark:text-slate-400">
                                                    {{ $session->student?->identifier ?? '-' }} &middot; {{ $session->student?->entry_year ?? '-' }}
                                                </p>
                                            </div>
                                        </div>
                                    </td>
                                    @if(in_array($user->role, ['admin', 'kaprodi'], true))
                                        <td class="px-4 py-3.5 text-slate-700 dark:text-slate-200 whitespace-nowrap">
                                            {{ $session->advisor?->name ?? '-' }}
                                        </td>
                                    @endif
                                    <td class="px-4 py-3.5 max-w-md">
                                        <p class="text-slate-700 dark:text-slate-200 line-clamp-2">{{ $session->advisor_notes ?: $session->study_plan }}</p>
                                        <div class="mt-1 flex flex-wrap items-center gap-2 text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">
                                            <span>IPS {{ $session->ips_previous ?? '-' }}</span>
                                            <span>&middot;</span>
                                            <span>IPK {{ $session->ipk_current ?? '-' }}</span>
                                            <span>&middot;</span>
                                            <span>{{ $session->sks_planned ?? '-' }} SKS</span>
                                        </div>
                                    </td>
                                    <td class="px-4 sm:px-6 py-3.5 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            <button
                                                type="button"
                                                @click="openDetail(@js([
                                                    'studentName' => $session->student?->name ?? '-',
                                                    'studentIdentifier' => $session->student?->identifier ?? '-',
                                                    'studentProgram' => ($session->student?->study_program ?? '-') . ' (' . ($session->student?->entry_year ?? '-') . ')',
                                                    'advisorName' => $session->advisor?->name ?? '-',
                                                    'periodName' => $session->academicPeriod?->name ?? '-',
                                                    'sessionDate' => $session->session_date->locale('id')->translatedFormat('d M Y'),
                                                    'sessionType' => $session->session_type_label,
                                                    'ips' => $session->ips_previous ?? '-',
                                                    'ipk' => $session->ipk_current ?? '-',
                                                    'sks' => $session->sks_planned ?? '-',
                                                    'studyPlan' => $session->study_plan ?? '',
                                                    'advisorNotes' => $session->advisor_notes ?? '',
                                                    'studentNotes' => $session->student_notes ?? '',
                                                    'pdfUrl' => $session->student ? route('perwalian.control-card', ['student' => $session->student_id, 'period_id' => $session->academic_period_id]) : '#',
                                                ]))"
                                                class="h-8 px-2.5 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer"
                                            >
                                                Detail
                                            </button>
                                            @if($session->student)
                                                <a
                                                    href="{{ route('perwalian.control-card', ['student' => $session->student_id, 'period_id' => $session->academic_period_id]) }}"
                                                    target="_blank"
                                                    class="h-8 px-2.5 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center"
                                                >
                                                    Kartu PDF
                                                </a>
                                            @endif
                                            @if(in_array($user->role, ['admin', 'kaprodi'], true))
                                                <form
                                                    action="{{ route('perwalian.sessions.destroy', $session) }}"
                                                    method="POST"
                                                    onsubmit="return confirm('Yakin ingin menghapus riwayat perwalian ini?');"
                                                    class="inline"
                                                >
                                                    @csrf
                                                    @method('DELETE')
                                                    <button
                                                        type="submit"
                                                        class="h-8 px-2.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 dark:text-rose-300 dark:border-rose-800/60 text-xs font-semibold cursor-pointer transition-colors"
                                                    >
                                                        Hapus
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ in_array($user->role, ['admin', 'kaprodi'], true) ? 5 : 4 }}" class="px-6 py-12 text-center space-y-1">
                                        <p class="text-sm font-bold text-slate-800 dark:text-slate-100">Belum Ada Riwayat Perwalian</p>
                                        <p class="text-xs text-slate-500 dark:text-slate-400">Belum ada catatan perwalian yang cocok dengan filter ini.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif

            @if($sessions->hasPages())
                <div class="px-4 sm:px-6 py-3 border-t border-slate-200 dark:border-slate-800">
                    {{ $sessions->links() }}
                </div>
            @endif
        </section>

        {{-- Detail Modal for Dosen / Admin / Kaprodi --}}
        @if($user->role !== 'mahasiswa')
            <div x-show="detailModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs" role="dialog" aria-modal="true">
                <div @click.away="detailModalOpen = false" class="w-full max-w-xl max-h-[90vh] overflow-y-auto bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl">
                    <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between sticky top-0 bg-white dark:bg-slate-900 z-10">
                        <div>
                            <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Detail Riwayat Perwalian</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400" x-text="detailItem.studentName + ' (' + detailItem.studentIdentifier + ')'"></p>
                        </div>
                        <button type="button" @click="detailModalOpen = false" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    </div>

                    <div class="p-5 space-y-4 text-xs">
                        <div class="grid grid-cols-2 gap-3 p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80">
                            <div>
                                <p class="text-slate-500 dark:text-slate-400">Periode</p>
                                <p class="font-bold text-slate-800 dark:text-slate-100 mt-0.5" x-text="detailItem.periodName"></p>
                            </div>
                            <div>
                                <p class="text-slate-500 dark:text-slate-400">Tanggal Perwalian</p>
                                <p class="font-bold text-slate-800 dark:text-slate-100 mt-0.5" x-text="detailItem.sessionDate"></p>
                            </div>
                            <div>
                                <p class="text-slate-500 dark:text-slate-400">Dosen PA</p>
                                <p class="font-semibold text-slate-800 dark:text-slate-100 mt-0.5" x-text="detailItem.advisorName"></p>
                            </div>
                            <div>
                                <p class="text-slate-500 dark:text-slate-400">IPS / IPK / SKS</p>
                                <p class="font-semibold text-slate-800 dark:text-slate-100 mt-0.5 tabular-nums" x-text="detailItem.ips + ' / ' + detailItem.ipk + ' / ' + detailItem.sks + ' SKS'"></p>
                            </div>
                        </div>

                        <div x-show="detailItem.studyPlan" class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 space-y-1">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Rencana Studi / Topik</p>
                            <p class="text-slate-700 dark:text-slate-200 leading-relaxed whitespace-pre-line" x-text="detailItem.studyPlan"></p>
                        </div>

                        <div x-show="detailItem.advisorNotes" class="p-3.5 rounded-xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/60 space-y-1">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-300">Catatan / Arahan Dosen PA</p>
                            <p class="text-slate-800 dark:text-slate-100 leading-relaxed whitespace-pre-line" x-text="detailItem.advisorNotes"></p>
                        </div>

                        <div x-show="detailItem.studentNotes" class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 space-y-1">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Catatan Mahasiswa</p>
                            <p class="text-slate-700 dark:text-slate-200 leading-relaxed whitespace-pre-line" x-text="detailItem.studentNotes"></p>
                        </div>

                        <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-2">
                            <button type="button" @click="detailModalOpen = false" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">Tutup</button>
                            <a :href="detailItem.pdfUrl" target="_blank" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold inline-flex items-center gap-1.5">
                                Cetak Kartu PDF
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>

<x-app-layout>
    <x-slot name="header">
        <div class="w-full flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <x-breadcrumb :items="[
                    ['label' => 'Portal Modul', 'route' => route('portal.index')],
                    ['label' => 'Perwalian Akademik', 'route' => null],
                ]" />
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                    Perwalian Akademik (Dosen PA)
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    Konsultasi rencana studi, catatan perkembangan IPS/IPK, persetujuan PA, dan Kartu Kendali Perwalian sebagai pelengkap SIAKAD.
                </p>
            </div>
        </div>
    </x-slot>

    <div
        x-data="perwalianWorkspace()"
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

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 space-y-1">
                <p class="text-xs font-bold text-rose-800 dark:text-rose-200">Periksa input perwalian:</p>
                <ul class="list-disc list-inside text-xs text-rose-700 dark:text-rose-300 space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if($user->role === 'mahasiswa')
            {{-- Dosen PA & Semester Banner --}}
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-5">
                <div class="space-y-2 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $activePeriod ? 'bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60' }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $activePeriod ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                            {{ $activePeriod ? 'Periode Aktif: ' . $activePeriod->name : 'Belum Ada Periode Aktif' }}
                        </span>
                        <span class="text-xs text-slate-500 dark:text-slate-400">NPM: <span class="font-semibold text-slate-700 dark:text-slate-200">{{ $user->identifier ?? '-' }}</span></span>
                    </div>

                    @if($assignment && $assignment->advisor)
                        <div class="flex items-center gap-3 pt-1">
                            <img src="{{ $assignment->advisor->avatar_url }}" alt="{{ $assignment->advisor->name }}" class="w-11 h-11 rounded-xl object-cover border border-slate-200 dark:border-slate-700 shrink-0">
                            <div class="min-w-0">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Dosen Pembimbing Akademik (PA)</p>
                                <p class="text-base font-bold text-slate-800 dark:text-slate-100 truncate">{{ $assignment->advisor->name }}</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400">NIDN: {{ $assignment->advisor->identifier ?? '-' }}</p>
                            </div>
                        </div>
                    @else
                        <div class="pt-1">
                            <p class="text-sm font-bold text-amber-800 dark:text-amber-300">Dosen PA Belum Ditetapkan</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Silakan hubungi Kaprodi atau Admin Prodi agar Dosen Pembimbing Akademik Anda dipetakan terlebih dahulu.</p>
                        </div>
                    @endif

                    @if($activePeriod)
                        <div class="pt-2 flex flex-wrap items-center gap-2 text-xs">
                            @php
                                $schedStatus = $activePeriod->advising_schedule_status;
                                $schedBadgeClass = match($schedStatus) {
                                    'open' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60',
                                    'closed' => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60',
                                    default => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
                                };
                            @endphp
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $schedBadgeClass }}">
                                {{ $activePeriod->advising_schedule_label }}
                            </span>
                            @if($activePeriod->hasAdvisingSchedule())
                                <span class="text-slate-600 dark:text-slate-300">
                                    Jadwal Perwalian: <strong class="text-slate-800 dark:text-slate-100">{{ $activePeriod->advising_start_date->locale('id')->translatedFormat('d M Y') }} &ndash; {{ $activePeriod->advising_end_date->locale('id')->translatedFormat('d M Y') }}</strong>
                                </span>
                            @else
                                <span class="text-slate-500 dark:text-slate-400">Menunggu Kaprodi menetapkan rentang tanggal perwalian semester ini.</span>
                            @endif
                            @if($activePeriod->advising_notes)
                                <span class="w-full text-xs text-slate-500 dark:text-slate-400">Info Kaprodi: {{ $activePeriod->advising_notes }}</span>
                            @endif
                        </div>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <a
                        href="{{ route('perwalian.control-card') }}"
                        target="_blank"
                        class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-2 transition-colors"
                    >
                        <svg class="w-4 h-4 text-rose-600 dark:text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                        Cetak Kartu Kendali PDF
                    </a>

                    @if($assignment && $activePeriod)
                        <button
                            type="button"
                            @click="openCreateSession(@js(\App\Models\AdvisingSession::TYPE_CONSULTATION))"
                            class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-2 transition-colors cursor-pointer"
                        >
                            <svg class="w-4 h-4 text-slate-500 dark:text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" /></svg>
                            Konsultasi Insidental
                        </button>

                        @if(!$mandatorySessionThisPeriod && $activePeriod->isAdvisingOpen())
                            <button
                                type="button"
                                @click="openCreateSession(@js(\App\Models\AdvisingSession::TYPE_MANDATORY))"
                                class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-2 transition-colors cursor-pointer"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" /></svg>
                                Ajukan Perwalian Semester
                            </button>
                        @elseif($mandatorySessionThisPeriod)
                            <span class="h-10 px-3.5 rounded-xl border text-xs font-semibold inline-flex items-center gap-1.5 {{ $mandatorySessionThisPeriod->status_badge_class }}">
                                Perwalian Semester: {{ $mandatorySessionThisPeriod->status_label }}
                            </span>
                        @else
                            <button
                                type="button"
                                disabled
                                class="h-10 px-4 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-2 cursor-not-allowed"
                                title="{{ $activePeriod->advising_schedule_label }}"
                            >
                                Perwalian Semester ({{ $activePeriod->advising_schedule_label }})
                            </button>
                        @endif
                    @endif
                </div>
            </section>

            {{-- Dashboard Perjalanan Perwalian (Mahasiswa) --}}
            @include('perwalian.dashboard.student')

            {{-- Student Sessions List --}}
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="p-4 sm:px-6 sm:py-4 border-b border-slate-200 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Riwayat Konsultasi Perwalian</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Catatan rencana studi dan evaluasi tiap semester.</p>
                    </div>

                    <form method="GET" action="{{ route('perwalian.index') }}" class="flex items-center gap-2">
                        <select name="period_id" onchange="this.form.submit()" class="w-full sm:w-auto min-w-[185px] h-10 pl-3.5 pr-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-colors">
                            <option value="">Semua Periode</option>
                            @foreach($periods as $p)
                                <option value="{{ $p->id }}" @selected((int) request('period_id') === $p->id)>{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </form>
                </div>

                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($sessions as $session)
                        <article class="p-4 sm:p-6 space-y-3 hover:bg-slate-50/40 dark:hover:bg-slate-800/20 transition-colors">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $session->status_badge_class }}">
                                        {{ $session->status_label }}
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-800 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60">
                                        {{ $session->session_type_label }}
                                    </span>
                                    <span class="text-xs text-slate-500 dark:text-slate-400">
                                        {{ $session->academicPeriod?->name ?? '-' }} &middot; {{ $session->session_date->locale('id')->translatedFormat('d M Y') }}
                                    </span>
                                </div>

                                @if($session->status !== 'approved')
                                    <button
                                        type="button"
                                        @click="openEditSession(@js([
                                            'id' => $session->id,
                                            'session_type' => $session->session_type,
                                            'session_date' => $session->session_date->format('Y-m-d'),
                                            'ips_previous' => $session->ips_previous,
                                            'ipk_current' => $session->ipk_current,
                                            'sks_planned' => $session->sks_planned,
                                            'study_plan' => $session->study_plan,
                                            'student_notes' => $session->student_notes ?? '',
                                            'updateUrl' => route('perwalian.sessions.update', $session),
                                        ]))"
                                        class="h-8 px-3 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer"
                                    >
                                        Ubah Pengajuan
                                    </button>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-4 text-xs text-slate-600 dark:text-slate-300">
                                <span>IPS Lalu: <strong class="text-slate-800 dark:text-slate-100">{{ $session->ips_previous !== null ? number_format((float) $session->ips_previous, 2) : '-' }}</strong></span>
                                <span>IPK: <strong class="text-slate-800 dark:text-slate-100">{{ $session->ipk_current !== null ? number_format((float) $session->ipk_current, 2) : '-' }}</strong></span>
                                <span>Rencana SKS: <strong class="text-slate-800 dark:text-slate-100">{{ $session->sks_planned !== null ? $session->sks_planned . ' SKS' : '-' }}</strong></span>
                            </div>

                            <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 space-y-1.5">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Rencana Studi / Topik Konsultasi</p>
                                <p class="text-xs sm:text-sm text-slate-700 dark:text-slate-200 leading-relaxed whitespace-pre-line">{{ $session->study_plan }}</p>
                                @if($session->student_notes)
                                    <p class="text-xs text-slate-500 dark:text-slate-400 pt-1">Catatan Mahasiswa: {{ $session->student_notes }}</p>
                                @endif
                            </div>

                            @if($session->advisor_notes)
                                <div class="p-3.5 rounded-xl {{ $session->status === 'approved' ? 'bg-emerald-50/70 border-emerald-200 dark:bg-emerald-950/30 dark:border-emerald-800/60' : 'bg-amber-50/70 border-amber-200 dark:bg-amber-950/30 dark:border-amber-800/60' }} border space-y-1">
                                    <p class="text-[11px] font-bold uppercase tracking-wider {{ $session->status === 'approved' ? 'text-emerald-700 dark:text-emerald-300' : 'text-amber-700 dark:text-amber-300' }}">
                                        Catatan Dosen PA ({{ $session->advisor?->name ?? '-' }})
                                    </p>
                                    <p class="text-xs sm:text-sm text-slate-800 dark:text-slate-100">{{ $session->advisor_notes }}</p>
                                </div>
                            @endif
                        </article>
                    @empty
                        <div class="p-10 text-center space-y-2">
                            <p class="text-sm font-bold text-slate-800 dark:text-slate-100">Belum Ada Riwayat Perwalian</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Gunakan tombol "Ajukan Perwalian Semester" saat jadwal dibuka oleh Kaprodi, atau "Konsultasi Insidental" kapan saja untuk berkonsultasi dengan Dosen PA Anda.</p>
                        </div>
                    @endforelse
                </div>

                @if($sessions->hasPages())
                    <div class="px-4 sm:px-6 py-3 border-t border-slate-200 dark:border-slate-800">
                        {{ $sessions->links() }}
                    </div>
                @endif
            </section>
        @elseif($user->role === 'dosen')
            {{-- Dashboard Dosen PA --}}
            @include('perwalian.dashboard.advisor')

            {{-- Dosen PA Sessions Review Table --}}
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="p-4 sm:px-6 sm:py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Antrean &amp; Riwayat Perwalian Mahasiswa</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Tinjau pengajuan perwalian dan berikan ACC atau catatan perbaikan.</p>
                    </div>
                    <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">{{ $activePeriod ? 'Periode Aktif: ' . $activePeriod->name : '' }}</span>
                </div>

                <form method="GET" action="{{ route('perwalian.index') }}" class="px-4 sm:px-6 py-3.5 border-t border-b border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40 flex flex-wrap items-center gap-2.5">
                    <div class="relative w-full sm:w-64 lg:w-72">
                        <svg class="w-4 h-4 text-slate-400 pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama atau NPM..." class="w-full h-10 pl-10 pr-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 placeholder:text-slate-400 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-colors" />
                    </div>
                    <select name="period_id" class="w-full sm:w-auto min-w-[185px] h-10 pl-3.5 pr-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-colors">
                        <option value="">Semua Periode</option>
                        @foreach($periods as $p)
                            <option value="{{ $p->id }}" @selected((int) request('period_id') === $p->id)>{{ $p->name }}</option>
                        @endforeach
                    </select>
                    <select name="status" class="w-full sm:w-auto min-w-[155px] h-10 pl-3.5 pr-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-colors">
                        <option value="">Semua Status</option>
                        <option value="pending" @selected(request('status') === 'pending')>Menunggu ACC</option>
                        <option value="approved" @selected(request('status') === 'approved')>Disetujui PA</option>
                        <option value="revision" @selected(request('status') === 'revision')>Perlu Revisi</option>
                    </select>
                    <div class="flex items-center gap-2 shrink-0">
                        <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 text-white text-xs font-semibold shadow-sm inline-flex items-center justify-center gap-1.5 transition-colors cursor-pointer shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" /></svg>
                            Filter
                        </button>
                        @if(request()->hasAny(['search', 'period_id', 'status']))
                            <a href="{{ route('perwalian.index') }}" class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 transition-colors shrink-0">
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                                Reset
                            </a>
                        @endif
                    </div>
                </form>

                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($sessions as $session)
                        <div class="p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4 hover:bg-slate-50/50 dark:hover:bg-slate-800/20">
                            <div class="space-y-1.5 min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $session->status_badge_class }}">
                                        {{ $session->status_label }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-200">
                                        {{ $session->session_type_label }}
                                    </span>
                                    <span class="text-xs text-slate-500 dark:text-slate-400">
                                        {{ $session->academicPeriod?->name ?? '-' }} &middot; {{ $session->session_date->locale('id')->translatedFormat('d M Y') }}
                                    </span>
                                </div>
                                <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">
                                    {{ $session->student?->name ?? '-' }}
                                    <span class="font-normal text-slate-500 dark:text-slate-400">({{ $session->student?->identifier ?? '-' }} &middot; {{ $session->student?->study_program ?? '-' }})</span>
                                </h3>
                                <p class="text-xs text-slate-600 dark:text-slate-300 line-clamp-2">{{ $session->study_plan }}</p>
                                <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500 dark:text-slate-400">
                                    <span>IPS: <strong class="text-slate-700 dark:text-slate-200">{{ $session->ips_previous ?? '-' }}</strong></span>
                                    <span>IPK: <strong class="text-slate-700 dark:text-slate-200">{{ $session->ipk_current ?? '-' }}</strong></span>
                                    <span>SKS: <strong class="text-slate-700 dark:text-slate-200">{{ $session->sks_planned ?? '-' }}</strong></span>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                @if($session->student)
                                    <a href="{{ route('perwalian.control-card', $session->student) }}" target="_blank" class="h-9 px-3 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5">
                                        PDF
                                    </a>
                                @endif
                                @php
                                    $snap = isset($snapshotsByKey)
                                        ? $snapshotsByKey->get($session->academic_period_id . ':' . $session->student_id)
                                        : null;
                                    $krsPayload = $snap ? [
                                        'synced' => true,
                                        'submitted' => (bool) $snap->krs_submitted,
                                        'totalSks' => (int) ($snap->krs_total_sks ?? 0),
                                        'courseCount' => (int) ($snap->krs_course_count ?? 0),
                                        'ips' => $snap->ips !== null ? number_format((float) $snap->ips, 2) : null,
                                        'ipk' => $snap->ipk !== null ? number_format((float) $snap->ipk, 2) : null,
                                        'courses' => array_values($snap->krs_courses ?? []),
                                    ] : [
                                        'synced' => false,
                                        'submitted' => false,
                                        'totalSks' => 0,
                                        'courseCount' => 0,
                                        'ips' => null,
                                        'ipk' => null,
                                        'courses' => [],
                                    ];
                                @endphp
                                <button
                                    type="button"
                                    @click="openReviewModal(@js([
                                        'studentName' => $session->student?->name ?? '-',
                                        'studentIdentifier' => $session->student?->identifier ?? '-',
                                        'sessionType' => $session->session_type_label,
                                        'studyPlan' => $session->study_plan,
                                        'studentNotes' => $session->student_notes ?? '',
                                        'status' => $session->status === 'revision' ? 'revision' : 'approved',
                                        'advisorNotes' => $session->advisor_notes ?? '',
                                        'reviewUrl' => route('perwalian.sessions.review', $session),
                                        'krs' => $krsPayload,
                                    ]))"
                                    class="h-9 px-3.5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer"
                                >
                                    Tinjau / ACC
                                </button>
                            </div>
                        </div>
                    @empty
                        <div class="p-10 text-center text-xs text-slate-500 dark:text-slate-400">
                            Belum ada pengajuan perwalian yang cocok dengan filter ini.
                        </div>
                    @endforelse
                </div>

                @if($sessions->hasPages())
                    <div class="px-4 sm:px-6 py-3 border-t border-slate-200 dark:border-slate-800">
                        {{ $sessions->links() }}
                    </div>
                @endif
            </section>
        @else
            {{-- Dashboard Admin & Kaprodi --}}
            @include('perwalian.dashboard.manager')

            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="space-y-1.5">
                    <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Manajemen Perwalian Prodi</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Petakan Dosen PA mahasiswa per angkatan (termasuk Import Excel) atau pantau Early Warning mahasiswa yang belum perwalian pada periode {{ $activePeriod?->name ?? 'berjalan' }}.
                    </p>
                    @if($activePeriod)
                        <div class="pt-1 flex flex-wrap items-center gap-2 text-xs">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $activePeriod->isAdvisingOpen() ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60' }}">
                                {{ $activePeriod->advising_schedule_label }}
                            </span>
                            <span class="text-slate-600 dark:text-slate-300">
                                @if($activePeriod->hasAdvisingSchedule())
                                    Jadwal Perwalian Aktif: <strong class="text-slate-800 dark:text-slate-100">{{ $activePeriod->advising_start_date->locale('id')->translatedFormat('d M Y') }} &ndash; {{ $activePeriod->advising_end_date->locale('id')->translatedFormat('d M Y') }}</strong>
                                @else
                                    Rentang tanggal perwalian untuk {{ $activePeriod->name }} belum ditetapkan.
                                @endif
                            </span>
                        </div>
                    @endif
                </div>
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    @if($activePeriod)
                        <button
                            type="button"
                            @click="scheduleModalOpen = true"
                            class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-2 cursor-pointer"
                        >
                            Atur Jadwal Perwalian
                        </button>
                    @endif
                    <a href="{{ route('perwalian.assignments.index') }}" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-2">
                        Penetapan Dosen PA
                    </a>
                    <a href="{{ route('perwalian.monitoring.index') }}" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-2">
                        Rekap &amp; Early Warning
                    </a>
                </div>
            </section>

            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="p-4 sm:px-6 sm:py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                    <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Aktivitas Perwalian Terbaru ({{ $activePeriod?->name ?? 'Semua Periode' }})</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-left">
                        <thead class="bg-slate-50/70 dark:bg-slate-800/50">
                            <tr>
                                <th class="px-4 sm:px-6 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Mahasiswa</th>
                                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Dosen PA</th>
                                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Jenis &amp; Tanggal</th>
                                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Status</th>
                                <th class="px-4 sm:px-6 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($recentSessions as $session)
                                <tr>
                                    <td class="px-4 sm:px-6 py-3.5">
                                        <p class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100">{{ $session->student?->name ?? '-' }}</p>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $session->student?->identifier ?? '-' }}</p>
                                    </td>
                                    <td class="px-4 py-3.5 text-xs text-slate-700 dark:text-slate-200">{{ $session->advisor?->name ?? '-' }}</td>
                                    <td class="px-4 py-3.5 text-xs text-slate-600 dark:text-slate-300">
                                        {{ $session->session_type_label }} &middot; {{ $session->session_date->locale('id')->translatedFormat('d M Y') }}
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $session->status_badge_class }}">
                                            {{ $session->status_label }}
                                        </span>
                                    </td>
                                    <td class="px-4 sm:px-6 py-3.5 text-right whitespace-nowrap">
                                        @if($session->student)
                                            <a href="{{ route('perwalian.control-card', $session->student) }}" target="_blank" class="h-8 px-2.5 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center">
                                                Kartu PDF
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-10 text-center text-xs text-slate-500 dark:text-slate-400">
                                        Belum ada sesi perwalian tercatat pada periode ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        {{-- Mahasiswa Create / Edit Modal --}}
        @if($user->role === 'mahasiswa')
            <div x-show="sessionModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs" role="dialog" aria-modal="true">
                <div @click.away="sessionModalOpen = false" class="w-full max-w-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                        <h3 class="text-base font-bold text-slate-800 dark:text-slate-100" x-text="editingSession ? 'Ubah Pengajuan Perwalian' : 'Ajukan Konsultasi Perwalian'"></h3>
                        <button type="button" @click="sessionModalOpen = false" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    </div>

                    <form :action="sessionFormAction" method="POST" class="p-5 space-y-4">
                        @csrf
                        <template x-if="editingSession">
                            <input type="hidden" name="_method" value="PUT">
                        </template>
                        <input type="hidden" name="session_type" :value="sessionForm.session_type">

                        <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold text-slate-600 dark:text-slate-300">Jenis Sesi</span>
                            <span
                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border"
                                :class="sessionForm.session_type === @js(\App\Models\AdvisingSession::TYPE_CONSULTATION) ? 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60' : 'bg-orange-50 text-orange-800 border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800/60'"
                                x-text="sessionForm.session_type === @js(\App\Models\AdvisingSession::TYPE_CONSULTATION) ? 'Konsultasi Insidental (Opsional)' : 'Perwalian Semester (Wajib 1x)'"
                            ></span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <template x-if="!editingSession">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Periode Akademik</label>
                                    <template x-if="sessionForm.session_type === @js(\App\Models\AdvisingSession::TYPE_MANDATORY) && @js((bool) $activePeriod)">
                                        <div>
                                            <input type="hidden" name="academic_period_id" value="{{ $activePeriod?->id }}">
                                            <div class="h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/60 text-xs font-semibold text-slate-700 dark:text-slate-200 flex items-center">
                                                {{ $activePeriod?->name }} (Aktif)
                                            </div>
                                        </div>
                                    </template>
                                    <template x-if="sessionForm.session_type !== @js(\App\Models\AdvisingSession::TYPE_MANDATORY) || !@js((bool) $activePeriod)">
                                        <select name="academic_period_id" required class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100">
                                            @foreach($periods as $p)
                                                <option value="{{ $p->id }}" @selected($activePeriod && $activePeriod->id === $p->id)>{{ $p->name }} {{ $p->is_active ? '(Aktif)' : '' }}</option>
                                            @endforeach
                                        </select>
                                    </template>
                                </div>
                            </template>
                            <div :class="editingSession ? 'sm:col-span-2' : ''">
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Tanggal Konsultasi</label>
                                <input type="date" name="session_date" x-model="sessionForm.session_date" required class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100" />
                            </div>
                        </div>

                        @if(isset($academicSnapshot) && $academicSnapshot)
                            <div class="p-3.5 rounded-xl bg-blue-50/70 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-800/60 space-y-2.5">
                                <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-blue-800 dark:text-blue-200">
                                    <div>
                                        Data dari Neo Feeder tersedia:
                                        <strong class="font-semibold">
                                            {{ $academicSnapshot->krs_submitted ? 'Sudah KRS (' . $academicSnapshot->krs_total_sks . ' SKS)' : 'Belum KRS' }}
                                        </strong>
                                        @if($academicSnapshot->ipk !== null)
                                            &middot; IPK {{ number_format((float) $academicSnapshot->ipk, 2) }}
                                        @endif
                                    </div>
                                    @if(! empty($academicSnapshot->krs_courses))
                                        <button
                                            type="button"
                                            @click="fillStudyPlanFromKrs()"
                                            class="px-2.5 py-1 rounded-lg bg-white hover:bg-blue-50 dark:bg-slate-900 dark:hover:bg-slate-800 border border-blue-200 dark:border-blue-700 text-[11px] font-semibold text-blue-700 dark:text-blue-300 transition-colors cursor-pointer"
                                        >
                                            Salin Daftar MK ke Rencana Studi
                                        </button>
                                    @endif
                                </div>

                                @if(! empty($academicSnapshot->krs_courses))
                                    <div class="max-h-36 overflow-y-auto rounded-lg bg-white/80 dark:bg-slate-900/70 border border-blue-100 dark:border-blue-900/50 divide-y divide-slate-100 dark:divide-slate-800">
                                        @foreach($academicSnapshot->krs_courses as $course)
                                            <div class="px-3 py-1.5 flex items-center justify-between gap-2 text-[11px]">
                                                <span class="text-slate-700 dark:text-slate-200 truncate">
                                                    <span class="font-mono font-semibold text-slate-500 dark:text-slate-400">{{ $course['kode'] ?? '-' }}</span>
                                                    &mdash; {{ $course['nama'] ?? '-' }}
                                                </span>
                                                <span class="font-semibold text-slate-600 dark:text-slate-300 shrink-0 tabular-nums">{{ $course['sks'] ?? 0 }} SKS</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endif

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">IPS Semester Lalu</label>
                                <input type="number" step="0.01" min="0" max="4" name="ips_previous" x-model="sessionForm.ips_previous" placeholder="3.55" class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">IPK Kumulatif</label>
                                <input type="number" step="0.01" min="0" max="4" name="ipk_current" x-model="sessionForm.ipk_current" placeholder="3.62" class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100" />
                            </div>
                            <div>
                                <div class="flex items-center justify-between gap-1 mb-1">
                                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200">Rencana SKS</label>
                                    <span class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400" x-text="'Maks. ' + recommendedMaxSks() + ' SKS'"></span>
                                </div>
                                <input type="number" min="0" max="30" name="sks_planned" x-model="sessionForm.sks_planned" placeholder="22" class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100" />
                                <p
                                    x-show="Number(sessionForm.sks_planned) > recommendedMaxSks()"
                                    x-cloak
                                    class="mt-1 text-[11px] font-semibold text-amber-700 dark:text-amber-400"
                                >
                                    Melebihi rekomendasi batas SKS (<span x-text="recommendedMaxSks()"></span> SKS). Diskusikan dengan Dosen PA.
                                </p>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Rencana Studi / Topik Konsultasi</label>
                            <textarea name="study_plan" x-model="sessionForm.study_plan" rows="3" required placeholder="Tuliskan ringkasan mata kuliah yang direncanakan pada KRS SIAKAD atau topik evaluasi semester..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100"></textarea>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Kendala / Catatan Tambahan (Opsional)</label>
                            <textarea name="student_notes" x-model="sessionForm.student_notes" rows="2" placeholder="Kendala perkuliahan, prasyarat mata kuliah, atau rencana MBKM/skripsi..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100"></textarea>
                        </div>

                        <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-2">
                            <button type="button" @click="sessionModalOpen = false" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                            <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">Kirim ke Dosen PA</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        {{-- Dosen / Manager Review Modal --}}
        @if(in_array($user->role, ['dosen', 'admin', 'kaprodi'], true))
            <div x-show="reviewModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs" role="dialog" aria-modal="true">
                <div @click.away="reviewModalOpen = false" class="w-full max-w-2xl max-h-[90vh] overflow-y-auto bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl">
                    <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between sticky top-0 bg-white dark:bg-slate-900 z-10">
                        <div>
                            <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Tinjau Perwalian Mahasiswa</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400" x-text="reviewData.studentName + ' (' + reviewData.studentIdentifier + ')'"></p>
                        </div>
                        <button type="button" @click="reviewModalOpen = false" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    </div>

                    <form :action="reviewAction" method="POST" class="p-5 space-y-4">
                        @csrf
                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 space-y-1">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400" x-text="reviewData.sessionType"></p>
                            <p class="text-xs text-slate-700 dark:text-slate-200 whitespace-pre-line" x-text="reviewData.studyPlan"></p>
                            <p x-show="reviewData.studentNotes" class="text-xs text-slate-500 dark:text-slate-400 pt-1" x-text="'Catatan: ' + reviewData.studentNotes"></p>
                        </div>

                        @include('perwalian.partials.krs_review_section')

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Keputusan Dosen PA</label>
                            <select name="status" x-model="reviewData.status" required class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100">
                                <option value="approved">Setujui Perwalian (ACC PA)</option>
                                <option value="revision">Minta Perbaikan / Revisi</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Catatan / Arahan Dosen PA</label>
                            <textarea name="advisor_notes" x-model="reviewData.advisorNotes" rows="3" :required="reviewData.status === 'revision'" placeholder="Berikan arahan mata kuliah atau catatan perbaikan untuk mahasiswa..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100"></textarea>
                        </div>

                        <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-2">
                            <button type="button" @click="reviewModalOpen = false" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                            <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">Simpan Keputusan</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        {{-- Admin / Kaprodi Schedule Modal --}}
        @if(in_array($user->role, ['admin', 'kaprodi'], true) && $activePeriod)
            <div x-show="scheduleModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs" role="dialog" aria-modal="true">
                <div @click.away="scheduleModalOpen = false" class="w-full max-w-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Atur Jadwal Perwalian</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Periode Aktif: {{ $activePeriod->name }}</p>
                        </div>
                        <button type="button" @click="scheduleModalOpen = false" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    </div>

                    <form action="{{ route('perwalian.schedule.update') }}" method="POST" class="p-5 space-y-4">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="academic_period_id" value="{{ $activePeriod->id }}">

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Tanggal Mulai Perwalian</label>
                                <input type="date" name="advising_start_date" value="{{ $activePeriod->advising_start_date?->format('Y-m-d') }}" class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Batas Akhir Perwalian</label>
                                <input type="date" name="advising_end_date" value="{{ $activePeriod->advising_end_date?->format('Y-m-d') }}" class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100" />
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Catatan / Pengumuman Jadwal (Opsional)</label>
                            <textarea name="advising_notes" rows="2" placeholder="Misal: Perwalian wajib dilaksanakan sebelum pengisian KRS di SIAKAD." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100">{{ $activePeriod->advising_notes }}</textarea>
                        </div>

                        <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-2">
                            <button type="button" @click="scheduleModalOpen = false" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                            <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">Simpan Jadwal</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>

    @push('scripts')
        <script>
            function perwalianWorkspace() {
                const feederPrefill = @js([
                    'ips' => (isset($previousSnapshot) && $previousSnapshot?->ips !== null)
                        ? number_format((float) $previousSnapshot->ips, 2, '.', '')
                        : (isset($academicSnapshot) && $academicSnapshot?->ips !== null ? number_format((float) $academicSnapshot->ips, 2, '.', '') : ''),
                    'ipk' => (isset($academicSnapshot) && $academicSnapshot?->ipk !== null)
                        ? number_format((float) $academicSnapshot->ipk, 2, '.', '')
                        : (isset($previousSnapshot) && $previousSnapshot?->ipk !== null ? number_format((float) $previousSnapshot->ipk, 2, '.', '') : ''),
                    'sks' => isset($academicSnapshot) && ($academicSnapshot?->krs_total_sks ?? 0) > 0 ? (string) $academicSnapshot->krs_total_sks : '',
                    'courses' => array_values($academicSnapshot?->krs_courses ?? []),
                ]);

                return {
                    scheduleModalOpen: false,
                    sessionModalOpen: false,
                    editingSession: false,
                    sessionFormAction: @js(route('perwalian.sessions.store')),
                    sessionForm: {
                        session_type: @js(\App\Models\AdvisingSession::TYPE_MANDATORY),
                        session_date: @js(now()->format('Y-m-d')),
                        ips_previous: feederPrefill.ips,
                        ipk_current: feederPrefill.ipk,
                        sks_planned: feederPrefill.sks,
                        study_plan: '',
                        student_notes: '',
                    },
                    recommendedMaxSks() {
                        const raw = parseFloat(this.sessionForm.ips_previous);
                        if (Number.isNaN(raw)) return 24;
                        if (raw >= 3.0) return 24;
                        if (raw >= 2.5) return 21;
                        if (raw >= 2.0) return 18;
                        return 15;
                    },
                    fillStudyPlanFromKrs() {
                        if (!Array.isArray(feederPrefill.courses) || feederPrefill.courses.length === 0) return;
                        const lines = feederPrefill.courses.map((c) => `- ${c.kode || '-'} ${c.nama || '-'} (${c.sks || 0} SKS)`);
                        this.sessionForm.study_plan = `Rencana KRS Semester Aktif (${feederPrefill.sks || 0} SKS):\n` + lines.join('\n');
                    },
                    reviewModalOpen: false,
                    reviewAction: '',
                    reviewData: {
                        studentName: '',
                        studentIdentifier: '',
                        sessionType: '',
                        studyPlan: '',
                        studentNotes: '',
                        status: 'approved',
                        advisorNotes: '',
                        krs: { synced: false, submitted: false, totalSks: 0, courseCount: 0, ips: null, ipk: null, courses: [] },
                    },
                    openCreateSession(type = @js(\App\Models\AdvisingSession::TYPE_MANDATORY)) {
                        this.editingSession = false;
                        this.sessionFormAction = @js(route('perwalian.sessions.store'));
                        this.sessionForm = {
                            session_type: type,
                            session_date: @js(now()->format('Y-m-d')),
                            ips_previous: feederPrefill.ips,
                            ipk_current: feederPrefill.ipk,
                            sks_planned: feederPrefill.sks,
                            study_plan: '',
                            student_notes: '',
                        };
                        this.sessionModalOpen = true;
                    },
                    openEditSession(item) {
                        this.editingSession = true;
                        this.sessionFormAction = item.updateUrl;
                        this.sessionForm = {
                            session_type: item.session_type,
                            session_date: item.session_date,
                            ips_previous: item.ips_previous ?? '',
                            ipk_current: item.ipk_current ?? '',
                            sks_planned: item.sks_planned ?? '',
                            study_plan: item.study_plan ?? '',
                            student_notes: item.student_notes ?? '',
                        };
                        this.sessionModalOpen = true;
                    },
                    openReviewModal(item) {
                        this.reviewAction = item.reviewUrl;
                        this.reviewData = {
                            studentName: item.studentName,
                            studentIdentifier: item.studentIdentifier,
                            sessionType: item.sessionType,
                            studyPlan: item.studyPlan,
                            studentNotes: item.studentNotes || '',
                            status: item.status || 'approved',
                            advisorNotes: item.advisorNotes || '',
                            krs: item.krs || { synced: false, submitted: false, totalSks: 0, courseCount: 0, ips: null, ipk: null, courses: [] },
                        };
                        this.reviewModalOpen = true;
                    },
                };
            }
        </script>
    @endpush
</x-app-layout>

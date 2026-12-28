{{-- Ringkasan Operasional Capstone (Setup & Orkestrasi) --}}
<section class="space-y-3">
    <div>
        <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Ringkasan Operasional Capstone</h2>
        <p class="text-xs text-slate-500 dark:text-slate-400">Akses cepat ke pemetaan minat peran, plotting mahasiswa/dosen, dan catatan log bimbingan.</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="{{ route('capstone.role-interest.index') }}" class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-orange-300 dark:hover:border-orange-700 rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3 transition-colors">
            <div class="min-w-0">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Hasil Minat Peran</p>
                <p class="text-2xl font-extrabold text-blue-600 dark:text-blue-400 mt-1 tabular-nums">{{ $managerDashboard['interest_count'] }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 truncate">
                    PM {{ $managerDashboard['interest_by_role']['project_manager'] }} &middot; SA {{ $managerDashboard['interest_by_role']['analyst'] }} &middot; K {{ $managerDashboard['interest_by_role']['programmer'] }} &middot; UX {{ $managerDashboard['interest_by_role']['uiux'] }}
                </p>
            </div>
            <span class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800/60 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
            </span>
        </a>

        <a href="{{ route('capstone.student-plots.index') }}" class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-orange-300 dark:hover:border-orange-700 rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3 transition-colors">
            <div class="min-w-0">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Plot Mahasiswa Capstone</p>
                <p class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums">{{ $managerDashboard['plotted_groups'] }} <span class="text-sm font-bold text-slate-500 dark:text-slate-400">kel.</span></p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">{{ $managerDashboard['plotted_students'] }} mahasiswa terplot</p>
            </div>
            <span class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" /></svg>
            </span>
        </a>

        <a href="{{ route('capstone.lecturers.index') }}" class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-orange-300 dark:hover:border-orange-700 rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3 transition-colors">
            <div class="min-w-0">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Plot Dosen Capstone</p>
                <p class="text-2xl font-extrabold text-orange-600 dark:text-orange-400 mt-1 tabular-nums">{{ $managerDashboard['plotted_lecturers'] }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Dosen dengan akses aktif</p>
            </div>
            <span class="w-10 h-10 rounded-xl bg-orange-50 dark:bg-orange-950/40 border border-orange-200 dark:border-orange-800/60 text-orange-600 dark:text-orange-400 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
            </span>
        </a>

        <a href="{{ route('capstone.mentoring.index') }}" class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-orange-300 dark:hover:border-orange-700 rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3 transition-colors">
            <div class="min-w-0">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Log Bimbingan</p>
                <p class="text-2xl font-extrabold text-slate-800 dark:text-slate-100 mt-1 tabular-nums">{{ $stats['total_logs'] }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Catatan bimbingan tercatat</p>
            </div>
            <span class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2" /></svg>
            </span>
        </a>
    </div>
</section>

{{-- Status Proyek KPI Strip (Clickable Filters) --}}
<section class="grid grid-cols-2 lg:grid-cols-5 gap-3 sm:gap-4">
    <a href="{{ route('capstone.index') }}" class="bg-white dark:bg-slate-900 border rounded-2xl p-4 shadow-sm hover:border-orange-300 dark:hover:border-orange-700 transition-colors {{ ! $statusFilter && $typeFilter === 'all' ? 'border-orange-300 dark:border-orange-700 ring-2 ring-orange-500/10' : 'border-slate-200 dark:border-slate-800' }}">
        <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Total Proyek</p>
        <p class="text-2xl font-extrabold text-slate-800 dark:text-slate-100 mt-1 tabular-nums">{{ $stats['total'] }}</p>
        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Tim terdaftar</p>
    </a>
    <a href="{{ route('capstone.index', ['status' => 'pending']) }}" class="bg-white dark:bg-slate-900 border rounded-2xl p-4 shadow-sm hover:border-amber-300 dark:hover:border-amber-700 transition-colors {{ $statusFilter === 'pending' ? 'border-amber-400 dark:border-amber-600 ring-2 ring-amber-500/10' : 'border-slate-200 dark:border-slate-800' }}">
        <p class="text-[11px] font-semibold text-amber-700 dark:text-amber-400">Menunggu Verifikasi</p>
        <p class="text-2xl font-extrabold text-amber-600 dark:text-amber-400 mt-1 tabular-nums">{{ $stats['pending'] }}</p>
        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Pending / revisi</p>
    </a>
    <a href="{{ route('capstone.index', ['status' => 'active']) }}" class="bg-white dark:bg-slate-900 border rounded-2xl p-4 shadow-sm hover:border-blue-300 dark:hover:border-blue-700 transition-colors {{ $statusFilter === 'active' ? 'border-blue-400 dark:border-blue-600 ring-2 ring-blue-500/10' : 'border-slate-200 dark:border-slate-800' }}">
        <p class="text-[11px] font-semibold text-blue-700 dark:text-blue-400">Aktif Berjalan</p>
        <p class="text-2xl font-extrabold text-blue-600 dark:text-blue-400 mt-1 tabular-nums">{{ $stats['active'] }}</p>
        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Dalam bimbingan</p>
    </a>
    <a href="{{ route('capstone.index', ['status' => 'completed']) }}" class="bg-white dark:bg-slate-900 border rounded-2xl p-4 shadow-sm hover:border-emerald-300 dark:hover:border-emerald-700 transition-colors {{ $statusFilter === 'completed' ? 'border-emerald-400 dark:border-emerald-600 ring-2 ring-emerald-500/10' : 'border-slate-200 dark:border-slate-800' }}">
        <p class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400">Selesai</p>
        <p class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums">{{ $stats['completed'] }}</p>
        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Telah dinilai</p>
    </a>
    <a href="{{ route('capstone.index', ['type' => 'legacy']) }}" class="col-span-2 lg:col-span-1 bg-white dark:bg-slate-900 border rounded-2xl p-4 shadow-sm hover:border-teal-300 dark:hover:border-teal-700 transition-colors {{ $typeFilter === 'legacy' ? 'border-teal-400 dark:border-teal-600 ring-2 ring-teal-500/10' : 'border-slate-200 dark:border-slate-800' }}">
        <p class="text-[11px] font-semibold text-teal-700 dark:text-teal-400">Arsip Data Lama</p>
        <p class="text-2xl font-extrabold text-teal-600 dark:text-teal-400 mt-1 tabular-nums">{{ $stats['legacy'] }}</p>
        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Mahasiswa Sem &gt; 6</p>
    </a>
</section>

{{-- Main Table Card (2-Tier Header) --}}
<section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
    <div class="px-5 py-4 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Daftar Tim Capstone Project</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">Data reguler Semester 6 dan arsip data lama mahasiswa Semester &gt; 6.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <a href="{{ route('capstone.index', array_merge(request()->except('page'), ['type' => 'all'])) }}"
               class="h-8 px-3 rounded-lg border inline-flex items-center font-semibold transition-colors {{ $typeFilter === 'all' ? 'bg-slate-800 text-white border-slate-800 dark:bg-slate-100 dark:text-slate-900' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800' }}">
                Semua
            </a>
            <a href="{{ route('capstone.index', array_merge(request()->except('page'), ['type' => 'reguler'])) }}"
               class="h-8 px-3 rounded-lg border inline-flex items-center font-semibold transition-colors {{ $typeFilter === 'reguler' ? 'bg-orange-600 text-white border-orange-600' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800' }}">
                Reguler (Sem 6)
            </a>
            <a href="{{ route('capstone.index', array_merge(request()->except('page'), ['type' => 'legacy'])) }}"
               class="h-8 px-3 rounded-lg border inline-flex items-center font-semibold transition-colors {{ $typeFilter === 'legacy' ? 'bg-teal-600 text-white border-teal-600' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800' }}">
                Data Lama (Sem &gt; 6)
            </a>
        </div>
    </div>

    <form method="GET" action="{{ route('capstone.index') }}" class="px-5 py-3 sm:px-6 bg-slate-50/60 dark:bg-slate-800/40 border-y border-slate-100 dark:border-slate-800 flex flex-col md:flex-row md:items-center gap-3">
        <input type="hidden" name="type" value="{{ $typeFilter }}">
        <div class="relative flex-1 min-w-[200px]">
            <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z" /></svg>
            <input type="search" name="search" value="{{ $search }}" placeholder="Cari nama tim, judul, mahasiswa, NIM, pembimbing..."
                   class="w-full h-10 pl-10 pr-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 placeholder:text-slate-400 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20">
        </div>
        <select name="period_id" onchange="this.form.submit()" class="h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200 px-3 min-w-[160px]">
            <option value="">Semua Periode</option>
            @foreach($periods as $p)
                <option value="{{ $p->id }}" @selected((string) $periodFilter === (string) $p->id)>{{ $p->name }}</option>
            @endforeach
        </select>
        <select name="status" onchange="this.form.submit()" class="h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200 px-3 min-w-[160px]">
            <option value="">Semua Status</option>
            @foreach(\App\Models\CapstoneProject::STATUSES as $k => $lbl)
                <option value="{{ $k }}" @selected($statusFilter === $k)>{{ $lbl }}</option>
            @endforeach
        </select>
        <div class="flex items-center gap-2 shrink-0">
            <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">Terapkan</button>
            @if($search !== '' || $periodFilter || $statusFilter || $typeFilter !== 'all')
                <a href="{{ route('capstone.index') }}" class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 dark:bg-slate-900 dark:hover:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-600 dark:text-slate-300 inline-flex items-center">Reset</a>
            @endif
        </div>
    </form>

    @if($projects->isEmpty())
        <div class="p-10 text-center space-y-3">
            <div class="w-12 h-12 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-400 mx-auto flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
            </div>
            <p class="text-sm font-bold text-slate-700 dark:text-slate-200">Belum ada data Capstone Project</p>
            <p class="text-xs text-slate-500 dark:text-slate-400 max-w-md mx-auto">
                Tambahkan tim baru atau gunakan tombol <strong>Input Data Lama</strong> untuk memasukkan riwayat mahasiswa Semester &gt; 6.
            </p>
            <a href="{{ route('capstone.create', ['legacy' => 1]) }}" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold inline-flex items-center gap-2 shadow-sm">
                <span>Input Data Lama (Sem &gt; 6)</span>
            </a>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50/70 dark:bg-slate-800/50 border-b border-slate-100 dark:border-slate-800 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    <tr>
                        <th class="px-5 py-3.5">Tim &amp; Judul Proyek</th>
                        <th class="px-4 py-3.5">Anggota</th>
                        <th class="px-4 py-3.5">Pembimbing</th>
                        <th class="px-4 py-3.5">Progres &amp; Log</th>
                        <th class="px-4 py-3.5">Status / Nilai</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach($projects as $proj)
                        @php
                            $badge = $proj->status_badge;
                            $logCount = $proj->mentoringLogs->count();
                            $elig = ($eligibilityMap[$proj->id] ?? null) ?: $proj->mentoringEligibility(0);
                            $eligCls = match ($elig['badge']['type']) {
                                'emerald' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60',
                                'blue' => 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60',
                                'amber' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
                                default => 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30 transition-colors">
                            <td class="px-5 py-4 align-top max-w-sm">
                                <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                    <span class="font-bold text-slate-800 dark:text-slate-100">{{ $proj->team_name }}</span>
                                    @if($proj->is_legacy)
                                        <span class="px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-teal-50 text-teal-700 border border-teal-200 dark:bg-teal-950/40 dark:text-teal-300 dark:border-teal-800/60">Data Lama</span>
                                    @endif
                                    @if($proj->category)
                                        <span class="px-1.5 py-0.5 rounded-md text-[10px] font-semibold bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300">{{ $proj->category }}</span>
                                    @endif
                                </div>
                                <p class="text-slate-700 dark:text-slate-300 font-medium line-clamp-2 leading-relaxed">{{ $proj->title }}</p>
                                @if($proj->has_tech_stack)
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 truncate">
                                        {{ collect([$proj->tech_languages, $proj->tech_frameworks, $proj->tech_databases])->filter()->implode(' · ') }}
                                    </p>
                                @endif
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">{{ $proj->academicPeriod?->name ?? '-' }}</p>
                            </td>
                            <td class="px-4 py-4 align-top">
                                <div class="space-y-1">
                                    @foreach($proj->members->take(3) as $m)
                                        <div class="flex items-center gap-1.5">
                                            <span class="px-1.5 py-0.5 rounded text-[9px] font-bold {{ $m->member_role === 'leader' ? 'bg-orange-50 text-orange-700 dark:bg-orange-950/50 dark:text-orange-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300' }}">
                                                {{ $m->member_role === 'leader' ? 'Ketua' : 'Angg' }}
                                            </span>
                                            <span class="text-slate-700 dark:text-slate-200 truncate max-w-[160px]">{{ $m->student?->name ?? '-' }}</span>
                                        </div>
                                    @endforeach
                                    @if($proj->members->count() > 3)
                                        <span class="text-[10px] text-slate-400">+{{ $proj->members->count() - 3 }} anggota lainnya</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-4 align-top">
                                @if($proj->supervisor)
                                    <p class="font-semibold text-slate-700 dark:text-slate-200">{{ $proj->supervisor->name }}</p>
                                @elseif(isset($plottedLecturers) && $plottedLecturers->isNotEmpty())
                                    <p class="font-semibold text-slate-700 dark:text-slate-200">Tim Dosen Capstone ({{ $plottedLecturers->count() }})</p>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 line-clamp-2 max-w-[200px]">
                                        {{ $plottedLecturers->pluck('dosen.name')->filter()->implode(', ') }}
                                    </p>
                                @else
                                    <p class="font-semibold text-slate-700 dark:text-slate-200">Belum ditetapkan</p>
                                @endif
                                @if($proj->partner_name)
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 truncate max-w-[180px]">Mitra: {{ $proj->partner_name }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-4 align-top">
                                <div class="flex items-center gap-2">
                                    <div class="w-16 h-1.5 rounded-full bg-slate-200 dark:bg-slate-700 overflow-hidden">
                                        <div class="h-full rounded-full {{ $proj->milestone_progress >= 100 ? 'bg-emerald-500' : 'bg-orange-600' }}" style="width: {{ $proj->milestone_progress }}%"></div>
                                    </div>
                                    <span class="text-[11px] font-semibold text-slate-600 dark:text-slate-300 tabular-nums">{{ $proj->milestone_progress }}%</span>
                                </div>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 tabular-nums">
                                    {{ $logCount }} log
                                </p>
                                <span title="Pra-UTS {{ $elig['pre_uts_count'] }}/{{ $elig['min_pre_uts'] }} · Pasca-UTS {{ $elig['post_uts_count'] }}/{{ $elig['min_post_uts'] }}"
                                      class="mt-1 inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold border whitespace-nowrap {{ $eligCls }}">
                                    {{ $elig['badge']['label'] }}
                                </span>
                            </td>
                            <td class="px-4 py-4 align-top space-y-1">
                                <x-status-badge :type="$badge['type']" :label="$badge['label']" />
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">
                                    @if($proj->final_score !== null)
                                        Nilai: <strong class="text-emerald-600 dark:text-emerald-400">{{ number_format($proj->final_score, 1) }} ({{ $proj->final_grade }})</strong>
                                    @else
                                        Belum dinilai
                                    @endif
                                </p>
                            </td>
                            <td class="px-5 py-4 align-top text-right whitespace-nowrap">
                                <a href="{{ route('capstone.projects.show', $proj) }}"
                                   class="h-9 px-3 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors">
                                    <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                    <span>Detail</span>
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($projects->hasPages())
            <div class="px-5 py-4 border-t border-slate-100 dark:border-slate-800">
                {{ $projects->links() }}
            </div>
        @endif
    @endif
</section>

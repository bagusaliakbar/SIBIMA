@php
    $pendingLogs = $dosenDashboard['pending_logs'];
@endphp

{{-- 4 Clickable KPI Cards --}}
<section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    <a href="{{ route('capstone.index') }}" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-orange-300 dark:hover:border-orange-700 rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3 transition-colors">
        <div>
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Tim Bimbingan</p>
            <p class="text-2xl font-extrabold text-slate-800 dark:text-slate-100 mt-1 tabular-nums">{{ $stats['total'] }}</p>
            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">{{ $stats['active'] }} aktif berjalan</p>
        </div>
        <span class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800/60 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
        </span>
    </a>

    <a href="{{ route('capstone.index', ['status' => 'pending']) }}" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-amber-300 dark:hover:border-amber-700 rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3 transition-colors">
        <div>
            <p class="text-xs font-medium text-amber-700 dark:text-amber-400">Menunggu Verifikasi</p>
            <p class="text-2xl font-extrabold text-amber-600 dark:text-amber-400 mt-1 tabular-nums">{{ $stats['pending'] }}</p>
            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Pending / perlu revisi</p>
        </div>
        <span class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
        </span>
    </a>

    <a href="{{ route('capstone.mentoring.index') }}" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-rose-300 dark:hover:border-rose-700 rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3 transition-colors">
        <div>
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Antrean Log Bimbingan</p>
            <p class="text-2xl font-extrabold {{ $stats['pending_logs'] > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-800 dark:text-slate-100' }} mt-1 tabular-nums">{{ $stats['pending_logs'] }}</p>
            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Menunggu review Anda</p>
        </div>
        <span class="w-10 h-10 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2m-6 9l2 2 4-4" /></svg>
        </span>
    </a>

    <a href="{{ route('capstone.groups.index') }}" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-emerald-300 dark:hover:border-emerald-700 rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3 transition-colors">
        <div>
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Kelompok Terplot</p>
            <p class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums">{{ $dosenDashboard['plotted_groups'] }}</p>
            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">{{ $dosenDashboard['interest_count'] }} responden survei</p>
        </div>
        <span class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
        </span>
    </a>
</section>

{{-- Quick Access Strip --}}
<section class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
    <a href="{{ route('capstone.role-interest.index') }}" class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-orange-300 dark:hover:border-orange-700 rounded-2xl p-4 shadow-sm flex items-center gap-3.5 transition-colors">
        <span class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800/60 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
        </span>
        <div class="min-w-0">
            <p class="text-xs font-bold text-slate-800 dark:text-slate-100 group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors">Hasil Minat Peran Mahasiswa</p>
            <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">{{ $dosenDashboard['interest_count'] }} responden tercatat</p>
        </div>
    </a>

    <a href="{{ route('capstone.groups.index') }}" class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-orange-300 dark:hover:border-orange-700 rounded-2xl p-4 shadow-sm flex items-center gap-3.5 transition-colors">
        <span class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
        </span>
        <div class="min-w-0">
            <p class="text-xs font-bold text-slate-800 dark:text-slate-100 group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors">Kelompok Capstone</p>
            <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">Lihat daftar {{ $dosenDashboard['plotted_groups'] }} kelompok terplot</p>
        </div>
    </a>

    <a href="{{ route('capstone.mentoring.index') }}" class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-orange-300 dark:hover:border-orange-700 rounded-2xl p-4 shadow-sm flex items-center gap-3.5 transition-colors">
        <span class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2" /></svg>
        </span>
        <div class="min-w-0">
            <p class="text-xs font-bold text-slate-800 dark:text-slate-100 group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors">Log Bimbingan</p>
            <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">{{ $stats['pending_logs'] }} log menunggu review</p>
        </div>
    </a>
</section>

{{-- Antrean Validasi Project & Tech Stack --}}
@if($dosenDashboard['pending_projects']->isNotEmpty())
    <section class="bg-white dark:bg-slate-900 border border-blue-200 dark:border-blue-800/60 rounded-2xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 bg-blue-50/60 dark:bg-blue-950/30 border-b border-blue-200/70 dark:border-blue-800/50 flex items-center justify-between gap-3">
            <div>
                <h2 class="text-sm sm:text-base font-bold text-slate-800 dark:text-slate-100">Antrean Validasi Project &amp; Tech Stack</h2>
                <p class="text-xs text-slate-600 dark:text-slate-300">Tinjau judul dan pilihan environment tech stack yang diajukan oleh Project Manager tiap kelompok.</p>
            </div>
            <a href="{{ route('capstone.groups.index') }}" class="text-xs font-semibold text-orange-600 dark:text-orange-400 hover:underline shrink-0">
                Lihat Kelompok
            </a>
        </div>
        <ul class="divide-y divide-slate-100 dark:divide-slate-800">
            @foreach($dosenDashboard['pending_projects'] as $pp)
                @php
                    $ppApprovedCount = $pp->validations
                        ->where('decision', \App\Models\CapstoneProjectValidation::DECISION_APPROVED)
                        ->count();
                    $ppTotalPlotted = (int) ($dosenDashboard['plotted_lecturers_count'] ?? 0);
                @endphp
                <li class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-slate-50/60 dark:hover:bg-slate-800/30">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">
                                {{ $pp->team_name }} — {{ $pp->title }}
                            </p>
                            @if($ppTotalPlotted > 0)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold tabular-nums bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60 shrink-0">
                                    {{ $ppApprovedCount }}/{{ $ppTotalPlotted }} Dosen
                                </span>
                            @endif
                        </div>
                        @if($pp->has_tech_stack)
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 truncate">
                                {{ collect([$pp->tech_languages, $pp->tech_frameworks, $pp->tech_databases])->filter()->implode(' · ') }}
                            </p>
                        @endif
                    </div>
                    <a href="{{ route('capstone.projects.show', $pp) }}"
                       class="h-8 px-3 rounded-lg bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold inline-flex items-center gap-1 shrink-0 self-start sm:self-center">
                        <span>Validasi</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
@endif

{{-- Antrean Review Log Bimbingan --}}
@if($pendingLogs->isNotEmpty())
    <section class="bg-white dark:bg-slate-900 border border-amber-200 dark:border-amber-800/60 rounded-2xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 bg-amber-50/60 dark:bg-amber-950/30 border-b border-amber-200/70 dark:border-amber-800/50 flex items-center justify-between gap-3">
            <div>
                <h2 class="text-sm sm:text-base font-bold text-slate-800 dark:text-slate-100">Antrean Review Log Bimbingan</h2>
                <p class="text-xs text-slate-600 dark:text-slate-300">Menampilkan hingga 5 log terbaru yang menunggu tanggapan Anda.</p>
            </div>
            <a href="{{ route('capstone.mentoring.index') }}" class="text-xs font-semibold text-orange-600 dark:text-orange-400 hover:underline shrink-0">
                Buka Semua
            </a>
        </div>
        <ul class="divide-y divide-slate-100 dark:divide-slate-800">
            @foreach($pendingLogs as $log)
                <li class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-slate-50/60 dark:hover:bg-slate-800/30">
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">
                            {{ $log->project?->team_name ?? 'Tim' }} — {{ $log->topic }}
                        </p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                            Oleh {{ $log->submitter?->name ?? '-' }} &middot; {{ $log->session_date?->locale('id')->translatedFormat('d M Y') ?? '-' }}
                        </p>
                    </div>
                    <a href="{{ route('capstone.projects.show', $log->capstone_project_id) }}"
                       class="h-8 px-3 rounded-lg bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold inline-flex items-center gap-1 shrink-0 self-start sm:self-center">
                        <span>Tinjau</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
@endif

{{-- Daftar Tim Bimbingan Anda --}}
<section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
    <div class="px-5 py-4 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Daftar Tim Bimbingan Anda</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">Proyek Capstone Project yang dibimbing oleh Anda.</p>
        </div>
    </div>

    <form method="GET" action="{{ route('capstone.index') }}" class="px-5 py-3 sm:px-6 bg-slate-50/60 dark:bg-slate-800/40 border-y border-slate-100 dark:border-slate-800 flex flex-col md:flex-row md:items-center gap-3">
        <div class="relative flex-1 min-w-[200px]">
            <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z" /></svg>
            <input type="search" name="search" value="{{ $search }}" placeholder="Cari nama tim, judul, atau mahasiswa..."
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
            @if($search !== '' || $periodFilter || $statusFilter)
                <a href="{{ route('capstone.index') }}" class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 dark:bg-slate-900 dark:hover:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-600 dark:text-slate-300 inline-flex items-center">Reset</a>
            @endif
        </div>
    </form>

    @if($projects->isEmpty())
        <div class="p-10 text-center space-y-2">
            <p class="text-sm font-bold text-slate-700 dark:text-slate-200">Belum ada tim bimbingan</p>
            <p class="text-xs text-slate-500 dark:text-slate-400">Tim Capstone Project yang ditugaskan kepada Anda akan muncul di sini.</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50/70 dark:bg-slate-800/50 border-b border-slate-100 dark:border-slate-800 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    <tr>
                        <th class="px-5 py-3.5">Tim &amp; Judul Proyek</th>
                        <th class="px-4 py-3.5">Anggota</th>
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
                            $pendingLogCount = $proj->mentoringLogs->where('status', 'pending')->count();
                        @endphp
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30 transition-colors">
                            <td class="px-5 py-4 align-top max-w-sm">
                                <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                    <span class="font-bold text-slate-800 dark:text-slate-100">{{ $proj->team_name }}</span>
                                    @if($proj->category)
                                        <span class="px-1.5 py-0.5 rounded-md text-[10px] font-semibold bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300">{{ $proj->category }}</span>
                                    @endif
                                </div>
                                <p class="text-slate-700 dark:text-slate-300 font-medium line-clamp-2 leading-relaxed">{{ $proj->title }}</p>
                            </td>
                            <td class="px-4 py-4 align-top">
                                <div class="space-y-1">
                                    @foreach($proj->members->take(3) as $m)
                                        <p class="text-slate-700 dark:text-slate-200 truncate max-w-[180px]">{{ $m->student?->name ?? '-' }}</p>
                                    @endforeach
                                    @if($proj->members->count() > 3)
                                        <span class="text-[10px] text-slate-400">+{{ $proj->members->count() - 3 }} lainnya</span>
                                    @endif
                                </div>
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
                                    @if($pendingLogCount > 0)
                                        <span class="text-amber-600 dark:text-amber-400 font-semibold">({{ $pendingLogCount }} pending)</span>
                                    @endif
                                </p>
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

@php
    $interest = $studentDashboard['interest'];
    $plot = $studentDashboard['plot'];
    $groupPlots = $studentDashboard['group_plots'];
    $groupInterests = $studentDashboard['group_interests'];
    $project = $studentDashboard['project'];
    $recentLogs = $studentDashboard['recent_logs'];

    $roleBadgeClasses = [
        \App\Models\CapstoneStudentPlot::SLOT_PROJECT_MANAGER => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
        \App\Models\CapstoneStudentPlot::SLOT_ANALYST => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60',
        \App\Models\CapstoneStudentPlot::SLOT_PROGRAMMER => 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60',
        \App\Models\CapstoneStudentPlot::SLOT_UIUX => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60',
        \App\Models\CapstoneStudentPlot::SLOT_ADDITIONAL => 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
    ];

    $deliverableTotal = \App\Models\CapstoneProject::DELIVERABLE_COUNT;
    $deliverableFilled = $project ? $project->filledDeliverablesCount() : 0;
    $milestonePct = $project ? (int) $project->milestone_progress : 0;
    $totalLogs = $project ? $project->mentoringLogs->count() : 0;
    $stuElig = $project ? ($studentDashboard['eligibility'] ?? $project->mentoringEligibility(0)) : null;
    $totalBimbingan = $stuElig ? ((int) $stuElig['pre_uts_count'] + (int) $stuElig['post_uts_count']) : 0;
@endphp

{{-- Compact Action Notice (only when Minat Peran is missing or unlocked for editing) --}}
@if(!$interest || $interest->is_unlocked)
    <div class="rounded-2xl border {{ !$interest ? 'bg-amber-50/70 border-amber-200 dark:bg-amber-950/30 dark:border-amber-800/60' : 'bg-blue-50/70 border-blue-200 dark:bg-blue-950/30 dark:border-blue-800/60' }} px-4 sm:px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-start gap-3 min-w-0">
            <span class="w-9 h-9 rounded-xl {{ !$interest ? 'bg-amber-100 text-amber-700 dark:bg-amber-900/50 dark:text-amber-300' : 'bg-blue-100 text-blue-700 dark:bg-blue-900/50 dark:text-blue-300' }} flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </span>
            <div class="min-w-0">
                <p class="text-xs sm:text-sm font-bold {{ !$interest ? 'text-amber-900 dark:text-amber-200' : 'text-blue-900 dark:text-blue-200' }}">
                    {{ !$interest ? 'Lengkapi Survei Minat Peran Anda' : 'Akses Edit Minat Peran Dibuka' }}
                </p>
                <p class="text-[11px] sm:text-xs {{ !$interest ? 'text-amber-800/80 dark:text-amber-300/80' : 'text-blue-800/80 dark:text-blue-300/80' }} mt-0.5">
                    {{ !$interest ? 'Isi survei kompetensi & pilihan peran agar Kaprodi dapat memetakan peran terbaik Anda di kelompok Capstone.' : 'Admin/Kaprodi telah membuka akses edit. Perbarui data minat peran Anda bila diperlukan.' }}
                </p>
            </div>
        </div>
        <a href="{{ route('capstone.role-interest.index') }}"
           class="h-9 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center justify-center gap-1.5 shrink-0 transition-colors">
            <span>{{ !$interest ? 'Isi Sekarang' : 'Perbarui Data' }}</span>
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
        </a>
    </div>
@endif

{{-- 4-Card KPI Summary Strip --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    {{-- KPI 1: Progres Milestone --}}
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm">
        <div class="flex items-center justify-between gap-2 mb-2">
            <span class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Progres Milestone</span>
            <span class="w-8 h-8 rounded-lg bg-orange-50 text-orange-600 dark:bg-orange-950/40 dark:text-orange-400 flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" /></svg>
            </span>
        </div>
        <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 tabular-nums">{{ $milestonePct }}%</p>
        <div class="mt-2.5 h-1.5 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
            <div class="h-full rounded-full {{ $milestonePct >= 100 ? 'bg-emerald-500' : 'bg-orange-600' }}" style="width: {{ $milestonePct }}%"></div>
        </div>
    </div>

    {{-- KPI 2: Kehadiran Bimbingan --}}
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm">
        <div class="flex items-center justify-between gap-2 mb-2">
            <span class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Kehadiran Bimbingan</span>
            <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 dark:bg-emerald-950/40 dark:text-emerald-400 flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            </span>
        </div>
        <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 tabular-nums">{{ $totalBimbingan }} <span class="text-xs font-medium text-slate-500 dark:text-slate-400">sesi</span></p>
        <p class="mt-1.5 text-[11px] font-medium {{ ($stuElig['uas_eligible'] ?? false) ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }} truncate">
            {{ $stuElig ? $stuElig['badge']['label'] : 'Belum ada proyek' }}
        </p>
    </div>

    {{-- KPI 3: Output Capstone --}}
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm">
        <div class="flex items-center justify-between gap-2 mb-2">
            <span class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Output Capstone</span>
            <span class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 dark:bg-blue-950/40 dark:text-blue-400 flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4" /></svg>
            </span>
        </div>
        <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 tabular-nums">{{ $deliverableFilled }}/{{ $deliverableTotal }}</p>
        <p class="mt-1.5 text-[11px] text-slate-500 dark:text-slate-400 truncate">
            {{ $deliverableFilled >= $deliverableTotal ? 'Seluruh luaran lengkap' : ($deliverableTotal - $deliverableFilled) . ' luaran belum diisi' }}
        </p>
    </div>

    {{-- KPI 4: Log Bimbingan / Nilai Akhir --}}
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm">
        @if($project && $project->final_score !== null)
            <div class="flex items-center justify-between gap-2 mb-2">
                <span class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Nilai Akhir Tim</span>
                <span class="px-2 py-0.5 rounded-lg text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                    {{ $project->final_grade }}
                </span>
            </div>
            <p class="text-2xl font-bold text-emerald-700 dark:text-emerald-300 tabular-nums">{{ number_format($project->final_score, 1) }}</p>
            <p class="mt-1.5 text-[11px] text-slate-500 dark:text-slate-400 truncate">Evaluasi telah diterbitkan</p>
        @else
            <div class="flex items-center justify-between gap-2 mb-2">
                <span class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Log Bimbingan</span>
                <span class="w-8 h-8 rounded-lg bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" /></svg>
                </span>
            </div>
            <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 tabular-nums">{{ $totalLogs }}</p>
            <p class="mt-1.5 text-[11px] text-slate-500 dark:text-slate-400 truncate">
                {{ $activePeriod ? 'Periode ' . $activePeriod->name : 'Catatan tersimpan' }}
            </p>
        @endif
    </div>
</div>

{{-- Main 2-Column Workspace (8 / 4) --}}
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    {{-- Left Column (8 cols): Project Overview & Recent Mentoring Logs --}}
    <div class="lg:col-span-8 space-y-6">
        {{-- Proyek Capstone Anda --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Proyek Capstone Anda</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Ringkasan judul, tim dosen, syarat bimbingan, dan pintasan kerja utama.</p>
                </div>
                @if($project)
                    @php $projBadge = $project->status_badge; @endphp
                    <x-status-badge :type="$projBadge['type']" :label="$projBadge['label']" />
                @endif
            </div>

            @if($project)
                <div class="p-5 sm:p-6 space-y-5">
                    <div class="space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-orange-50 text-orange-700 border border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800/60">
                                {{ $project->team_name }}
                            </span>
                            @if($project->category)
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                                    {{ $project->category }}
                                </span>
                            @endif
                            @if($activePeriod)
                                <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400">{{ $activePeriod->name }}</span>
                            @endif
                        </div>
                        <h3 class="text-base sm:text-lg font-bold text-slate-800 dark:text-slate-100 leading-snug">
                            {{ $project->title }}
                        </h3>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                        {{-- Dosen Pembimbing --}}
                        <div class="p-4 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-700/80 space-y-1.5">
                            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Dosen Pembimbing</p>
                            @if($project->supervisor)
                                <p class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100 leading-snug">
                                    {{ $project->supervisor->name }}
                                </p>
                            @elseif(isset($plottedLecturers) && $plottedLecturers->isNotEmpty())
                                <ul class="space-y-0.5">
                                    @foreach($plottedLecturers as $pl)
                                        <li class="text-xs font-semibold text-slate-800 dark:text-slate-100 leading-snug">{{ $pl->dosen?->name ?? '-' }}</li>
                                    @endforeach
                                </ul>
                            @else
                                <p class="text-xs sm:text-sm font-semibold text-slate-600 dark:text-slate-300">Belum ditetapkan</p>
                            @endif
                        </div>

                        {{-- Syarat Minimal Bimbingan --}}
                        @php
                            $stuEligCls = match ($stuElig['badge']['type']) {
                                'emerald' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60',
                                'blue' => 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60',
                                'amber' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
                                default => 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
                            };
                        @endphp
                        <div class="p-4 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-700/80 space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Syarat Minimal Bimbingan</p>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $stuEligCls }} shrink-0">
                                    {{ $stuElig['badge']['label'] }}
                                </span>
                            </div>
                            <div class="grid grid-cols-2 gap-2 text-[11px] tabular-nums">
                                <div class="px-2.5 py-2 rounded-lg bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-700/80">
                                    <p class="text-slate-500 dark:text-slate-400">Pra-UTS</p>
                                    <p class="font-bold mt-0.5 {{ $stuElig['uts_eligible'] ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                                        {{ $stuElig['pre_uts_count'] }}/{{ $stuElig['min_pre_uts'] }}
                                        {{ $stuElig['uts_eligible'] ? 'Layak' : 'Kurang ' . $stuElig['uts_remaining'] }}
                                    </p>
                                </div>
                                <div class="px-2.5 py-2 rounded-lg bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-700/80">
                                    <p class="text-slate-500 dark:text-slate-400">Pasca-UTS (UAS)</p>
                                    <p class="font-bold mt-0.5 {{ $stuElig['uas_eligible'] ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                                        {{ $stuElig['post_uts_count'] }}/{{ $stuElig['min_post_uts'] }}
                                        {{ $stuElig['uas_eligible'] ? 'Layak' : 'Kurang ' . $stuElig['post_uts_remaining'] }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Quick Action Shortcuts --}}
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 pt-1 border-t border-slate-100 dark:border-slate-800">
                        <a href="{{ route('capstone.report.index') }}"
                           class="h-10 px-3 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center justify-center gap-1.5 transition-colors">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                            <span>Laporan</span>
                        </a>
                        <a href="{{ route('capstone.milestones.index') }}"
                           class="h-10 px-3 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 transition-colors">
                            <svg class="w-4 h-4 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2m-6 9l2 2 4-4" /></svg>
                            <span>Milestone</span>
                        </a>
                        <a href="{{ route('capstone.mentoring.index') }}"
                           class="h-10 px-3 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 transition-colors">
                            <svg class="w-4 h-4 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                            <span>Bimbingan</span>
                        </a>
                        <a href="{{ route('capstone.deliverables.index') }}"
                           class="h-10 px-3 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 transition-colors">
                            <svg class="w-4 h-4 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4" /></svg>
                            <span>Luaran</span>
                        </a>
                    </div>
                </div>
            @else
                <div class="p-8 sm:p-10 text-center space-y-3">
                    <span class="w-12 h-12 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-400 dark:text-slate-500 inline-flex items-center justify-center mx-auto">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
                    </span>
                    <p class="text-sm font-bold text-slate-700 dark:text-slate-200">Belum Ada Proyek Tim Terdaftar</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 max-w-md mx-auto leading-relaxed">
                        @if($plot)
                            Kelompok Anda sudah terbentuk. Project Manager dapat menginput nama proyek dan tech stack melalui halaman <strong>Kelompok Capstone</strong>.
                        @else
                            Menunggu plotting kelompok oleh Kaprodi. Setelah kelompok ditetapkan, Project Manager dapat mendaftarkan proyek tim.
                        @endif
                    </p>
                    @if($plot)
                        <a href="{{ route('capstone.groups.index') }}"
                           class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 transition-colors">
                            <span>Buka Kelompok Capstone</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                        </a>
                    @endif
                </div>
            @endif
        </section>

        {{-- Log Bimbingan Terbaru --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Log Bimbingan Terbaru</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">5 catatan bimbingan terakhir pada proyek tim Anda.</p>
                </div>
                <a href="{{ route('capstone.mentoring.index') }}" class="text-xs font-semibold text-orange-600 dark:text-orange-400 hover:underline shrink-0">
                    Lihat Semua
                </a>
            </div>

            @if($recentLogs->isEmpty())
                <div class="px-6 py-8 text-center text-xs text-slate-500 dark:text-slate-400">
                    Belum ada log bimbingan yang tercatat.
                </div>
            @else
                <ul class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach($recentLogs as $log)
                        @php
                            $milestoneLabel = \App\Models\CapstoneProject::allMilestoneLabels()[$log->milestone] ?? ucfirst((string) $log->milestone);
                        @endphp
                        <li class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 hover:bg-slate-50/60 dark:hover:bg-slate-800/30 transition-colors">
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">{{ $log->topic }}</p>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                                    {{ $log->session_date?->locale('id')->translatedFormat('d M Y') ?? '-' }} &middot; {{ $milestoneLabel }}
                                </p>
                            </div>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold border bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60 shrink-0 self-start sm:self-center">
                                Tercatat
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    {{-- Right Column (4 cols): Team Members & Role Interest --}}
    <div class="lg:col-span-4 space-y-6">
        {{-- Kelompok Capstone Anda --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-2">
                <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Kelompok Capstone Anda</h2>
                @if($plot)
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-orange-50 text-orange-700 border border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800/60">
                        Kelompok {{ $plot->group_number }}
                    </span>
                @endif
            </div>

            @if($plot)
                <ul class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach($groupPlots as $gp)
                        @php
                            $isSelf = (int) $gp->student_id === (int) $user->id;
                            $gi = $groupInterests->get($gp->student_id);
                            $rawPhone = $gi?->whatsapp ?: $gp->student?->phone_number;
                            $waNumber = $rawPhone ? \App\Helpers\PhoneHelper::formatForWhatsApp($rawPhone) : null;
                        @endphp
                        <li class="px-4 py-3 flex items-center justify-between gap-2.5 {{ $isSelf ? 'bg-orange-50/40 dark:bg-orange-950/15' : '' }}">
                            <div class="min-w-0">
                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold border {{ $roleBadgeClasses[$gp->role_slot] ?? $roleBadgeClasses['additional'] }}">
                                    {{ $gp->role_slot_label }}
                                </span>
                                <p class="text-xs font-bold text-slate-800 dark:text-slate-100 mt-1 truncate">
                                    {{ $gp->student?->name ?? '-' }}
                                    @if($isSelf)
                                        <span class="text-[10px] font-semibold text-orange-600 dark:text-orange-400">(Anda)</span>
                                    @endif
                                </p>
                                <p class="text-[10px] font-mono text-slate-500 dark:text-slate-400">{{ $gp->student?->identifier ?? '-' }}</p>
                            </div>
                            @if($waNumber && ! $isSelf)
                                <a href="https://wa.me/{{ $waNumber }}" target="_blank" rel="noopener noreferrer"
                                   title="Hubungi via WhatsApp" aria-label="Hubungi {{ $gp->student?->name ?? 'anggota' }} via WhatsApp"
                                   class="w-8 h-8 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/40 dark:hover:bg-emerald-900/50 dark:text-emerald-300 dark:border-emerald-800/60 flex items-center justify-center shrink-0 transition-colors">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" /></svg>
                                </a>
                            @endif
                        </li>
                    @endforeach
                </ul>
                <div class="px-4 py-3 border-t border-slate-100 dark:border-slate-800">
                    <a href="{{ route('capstone.groups.index') }}" class="w-full h-9 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 transition-colors">
                        <span>Lihat Detail Kelompok</span>
                    </a>
                </div>
            @else
                <div class="p-5 text-center space-y-2.5">
                    <p class="text-xs text-slate-600 dark:text-slate-400">
                        Anda belum diplot ke kelompok Capstone Project untuk periode ini.
                    </p>
                    <a href="{{ route('capstone.groups.index') }}" class="text-xs font-semibold text-orange-600 dark:text-orange-400 hover:underline inline-flex items-center gap-1">
                        <span>Cek Halaman Kelompok</span>
                    </a>
                </div>
            @endif
        </section>

        {{-- Minat Peran Anda --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm p-5 space-y-3.5">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Minat Peran Anda</h2>
                @if($interest && $interest->is_unlocked)
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-blue-50 text-blue-800 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60">
                        Edit Dibuka
                    </span>
                @elseif($interest)
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                        Tersimpan
                    </span>
                @else
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">
                        Belum Diisi
                    </span>
                @endif
            </div>

            @if($interest)
                <div class="space-y-3">
                    <div>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Pilihan Peran Utama</p>
                        <span class="mt-1 inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $interest->role_badge_class }}">
                            {{ $interest->role_label }}
                        </span>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-center">
                        <div class="p-2.5 rounded-xl bg-blue-50/70 dark:bg-blue-950/30 border border-blue-200/80 dark:border-blue-800/60">
                            <p class="text-[10px] font-semibold text-blue-700 dark:text-blue-300">Coding</p>
                            <p class="text-sm font-extrabold text-blue-800 dark:text-blue-200 tabular-nums mt-0.5">{{ $interest->skill_coding }}/5</p>
                        </div>
                        <div class="p-2.5 rounded-xl bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200/80 dark:border-amber-800/60">
                            <p class="text-[10px] font-semibold text-amber-700 dark:text-amber-300">PM</p>
                            <p class="text-sm font-extrabold text-amber-800 dark:text-amber-200 tabular-nums mt-0.5">{{ $interest->skill_project_manager }}/5</p>
                        </div>
                        <div class="p-2.5 rounded-xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200/80 dark:border-emerald-800/60">
                            <p class="text-[10px] font-semibold text-emerald-700 dark:text-emerald-300">Analyst</p>
                            <p class="text-sm font-extrabold text-emerald-800 dark:text-emerald-200 tabular-nums mt-0.5">{{ $interest->skill_analyst }}/5</p>
                        </div>
                        <div class="p-2.5 rounded-xl bg-rose-50/70 dark:bg-rose-950/30 border border-rose-200/80 dark:border-rose-800/60">
                            <p class="text-[10px] font-semibold text-rose-700 dark:text-rose-300">UI/UX</p>
                            <p class="text-sm font-extrabold text-rose-800 dark:text-rose-200 tabular-nums mt-0.5">{{ $interest->skill_uiux }}/5</p>
                        </div>
                    </div>
                </div>
            @else
                <p class="text-xs text-slate-600 dark:text-slate-400">
                    Isi formulir minat peran dan keahlian teknis agar Kaprodi dapat memetakan peran terbaik Anda di tim Capstone.
                </p>
            @endif

            <a href="{{ route('capstone.role-interest.index') }}"
               class="w-full h-9 rounded-xl {{ $interest && ! $interest->is_unlocked ? 'bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700' : 'bg-orange-600 hover:bg-orange-700 text-white shadow-sm' }} text-xs font-semibold inline-flex items-center justify-center transition-colors">
                <span>{{ $interest ? ($interest->is_unlocked ? 'Perbarui Minat Peran' : 'Lihat Isian Minat Peran') : 'Isi Minat Peran Sekarang' }}</span>
            </a>
        </section>
    </div>
</div>

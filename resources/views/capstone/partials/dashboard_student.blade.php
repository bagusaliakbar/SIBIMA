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

    $logStatusClasses = [
        \App\Models\CapstoneMentoringLog::STATUS_APPROVED => ['label' => 'Disetujui', 'class' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60'],
        \App\Models\CapstoneMentoringLog::STATUS_REVISION => ['label' => 'Revisi', 'class' => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60'],
        \App\Models\CapstoneMentoringLog::STATUS_PENDING => ['label' => 'Menunggu Review', 'class' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60'],
    ];

    $step4Status = 'belum';
    if ($project?->status === \App\Models\CapstoneProject::STATUS_COMPLETED) {
        $step4Status = 'selesai';
    } elseif ($project && $project->mentoringLogs->isNotEmpty()) {
        $step4Status = 'proses';
    }

    $steps = [
        [
            'num' => '1',
            'title' => '1. Minat Peran',
            'desc' => $interest ? $interest->role_label : 'Isi survei kompetensi & peran',
            'status' => $interest ? 'selesai' : 'belum',
            'url' => route('capstone.role-interest.index'),
            'cta' => $interest ? ($interest->is_unlocked ? 'Ubah Sekarang' : 'Lihat Isian') : 'Isi Sekarang',
        ],
        [
            'num' => '2',
            'title' => '2. Plot Kelompok',
            'desc' => $plot ? "Kelompok {$plot->group_number} · {$plot->role_slot_label}" : 'Menunggu plotting Kaprodi',
            'status' => $plot ? 'selesai' : 'belum',
            'url' => route('capstone.groups.index'),
            'cta' => $plot ? 'Lihat Kelompok' : 'Cek Status',
        ],
        [
            'num' => '3',
            'title' => '3. Pengajuan Proyek Tim',
            'desc' => $project ? $project->team_name : 'Input nama project & tech stack di Kelompok Capstone',
            'status' => $project
                ? (in_array($project->status, [\App\Models\CapstoneProject::STATUS_ACTIVE, \App\Models\CapstoneProject::STATUS_COMPLETED], true) ? 'selesai' : 'proses')
                : 'belum',
            'url' => route('capstone.groups.index'),
            'cta' => $project ? 'Lihat Kelompok' : ($plot ? 'Input Project & Tech' : 'Lihat Kelompok'),
        ],
        [
            'num' => '4',
            'title' => '4. Bimbingan & Penilaian',
            'desc' => $project?->final_score !== null
                ? 'Nilai akhir: ' . number_format($project->final_score, 1) . ' (' . $project->final_grade . ')'
                : ($project ? $project->mentoringLogs->count() . ' log tercatat' : 'Log bimbingan & luaran'),
            'status' => $step4Status,
            'url' => route('capstone.mentoring.index'),
            'cta' => 'Log Bimbingan',
        ],
    ];
@endphp

{{-- 4-Step Readiness Tracker --}}
<section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <div>
            <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Tahapan Capstone Anda</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">Pantau progres Anda dari pemetaan minat peran hingga penilaian akhir.</p>
        </div>
        @if($activePeriod)
            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 border border-slate-200 dark:border-slate-700 shrink-0">
                Periode: {{ $activePeriod->name }}
            </span>
        @endif
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3.5">
        @foreach($steps as $st)
            @php
                $badgeCfg = match ($st['status']) {
                    'selesai' => ['label' => 'Selesai', 'cls' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60', 'card' => 'border-emerald-200/80 dark:border-emerald-800/50 bg-emerald-50/20 dark:bg-emerald-950/10'],
                    'proses' => ['label' => 'Proses', 'cls' => 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60', 'card' => 'border-blue-200/80 dark:border-blue-800/50 bg-blue-50/20 dark:bg-blue-950/10'],
                    default => ['label' => 'Belum', 'cls' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60', 'card' => 'border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/30'],
                };
            @endphp
            <a href="{{ $st['url'] }}" class="group rounded-xl border {{ $badgeCfg['card'] }} p-4 hover:border-orange-300 dark:hover:border-orange-700 transition-colors flex flex-col justify-between gap-3">
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold text-slate-800 dark:text-slate-100">{{ $st['title'] }}</span>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold border {{ $badgeCfg['cls'] }} shrink-0">
                            {{ $badgeCfg['label'] }}
                        </span>
                    </div>
                    <p class="text-[11px] text-slate-600 dark:text-slate-400 leading-relaxed line-clamp-2">{{ $st['desc'] }}</p>
                </div>
                <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-orange-600 dark:text-orange-400 group-hover:translate-x-0.5 transition-transform">
                    <span>{{ $st['cta'] }}</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                </span>
            </a>
        @endforeach
    </div>
</section>

{{-- Main 2-Column Content --}}
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    {{-- Left Column (2/3): Project & Recent Logs --}}
    <div class="lg:col-span-2 space-y-6">
        {{-- Proyek Capstone Anda --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Proyek Capstone Anda</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Ringkasan judul, pembimbing, dan progres milestone proyek tim.</p>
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
                            <span class="text-xs font-bold text-orange-600 dark:text-orange-400 uppercase tracking-wide">{{ $project->team_name }}</span>
                            @if($project->category)
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300 border border-slate-200 dark:border-slate-700">{{ $project->category }}</span>
                            @endif
                            @if($project->is_legacy)
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-teal-50 text-teal-800 border border-teal-200 dark:bg-teal-950/40 dark:text-teal-300 dark:border-teal-800/60">Data Lama</span>
                            @endif
                        </div>
                        <h3 class="text-base sm:text-lg font-bold text-slate-800 dark:text-slate-100 leading-snug">
                            {{ $project->title }}
                        </h3>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-700/80">
                            <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Dosen Pembimbing</p>
                            @if($project->supervisor)
                                <p class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100 mt-0.5">
                                    {{ $project->supervisor->name }}
                                </p>
                            @elseif(isset($plottedLecturers) && $plottedLecturers->isNotEmpty())
                                <ul class="mt-1 space-y-0.5">
                                    @foreach($plottedLecturers as $pl)
                                        <li class="text-xs font-bold text-slate-800 dark:text-slate-100 leading-snug">{{ $pl->dosen?->name ?? '-' }}</li>
                                    @endforeach
                                </ul>
                            @else
                                <p class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100 mt-0.5">Belum ditetapkan</p>
                            @endif
                        </div>
                        <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-700/80">
                            <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Progres Milestone</p>
                            <div class="flex items-center gap-2.5 mt-1.5">
                                <div class="flex-1 h-2 rounded-full bg-slate-200 dark:bg-slate-700 overflow-hidden">
                                    <div class="h-full rounded-full {{ $project->milestone_progress >= 100 ? 'bg-emerald-500' : 'bg-orange-600' }}" style="width: {{ $project->milestone_progress }}%"></div>
                                </div>
                                <span class="text-xs font-bold text-slate-700 dark:text-slate-200 tabular-nums">{{ $project->milestone_progress }}%</span>
                            </div>
                        </div>
                    </div>

                    @if($project->final_score !== null)
                        <div class="p-3.5 rounded-xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/60 flex items-center justify-between gap-3">
                            <span class="text-xs font-semibold text-emerald-800 dark:text-emerald-200">Nilai Akhir Proyek Tim</span>
                            <span class="text-sm font-extrabold text-emerald-700 dark:text-emerald-300 tabular-nums">
                                {{ number_format($project->final_score, 1) }} ({{ $project->final_grade }})
                            </span>
                        </div>
                    @endif

                    @php
                        $stuElig = $studentDashboard['eligibility'] ?? $project->mentoringEligibility(0);
                        $stuEligCls = match ($stuElig['badge']['type']) {
                            'emerald' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60',
                            'blue' => 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60',
                            'amber' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
                            default => 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
                        };
                    @endphp
                    <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-700/80 space-y-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-[11px] font-bold text-slate-700 dark:text-slate-200">Syarat Minimal Bimbingan (Pedoman Bab V.A)</span>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $stuEligCls }}">
                                {{ $stuElig['badge']['label'] }}
                            </span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-[11px] tabular-nums">
                            <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-lg bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-700/80">
                                <span class="text-slate-600 dark:text-slate-300">Pra-UTS</span>
                                <span class="font-bold {{ $stuElig['uts_eligible'] ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                                    {{ $stuElig['pre_uts_count'] }}/{{ $stuElig['min_pre_uts'] }}
                                    {{ $stuElig['uts_eligible'] ? '· Layak UTS' : '· Kurang ' . $stuElig['uts_remaining'] }}
                                </span>
                            </div>
                            <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-lg bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-700/80">
                                <span class="text-slate-600 dark:text-slate-300">Pasca-UTS (UAS)</span>
                                <span class="font-bold {{ $stuElig['uas_eligible'] ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                                    {{ $stuElig['post_uts_count'] }}/{{ $stuElig['min_post_uts'] }}
                                    {{ $stuElig['uas_eligible'] ? '· Layak UAS' : '· Kurang ' . $stuElig['post_uts_remaining'] }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5 pt-1">
                        <a href="{{ route('capstone.milestones.index') }}"
                           class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 transition-colors">
                            <span>Milestone Project</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                        </a>
                        <a href="{{ route('capstone.mentoring.index') }}"
                           class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors">
                            <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2" /></svg>
                            <span>Log Bimbingan</span>
                        </a>
                        <a href="{{ route('capstone.deliverables.index') }}"
                           class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors">
                            <span>Luaran Capstone</span>
                        </a>
                        <a href="{{ route('capstone.evaluations.index') }}"
                           class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors">
                            <span>Penilaian Capstone</span>
                        </a>
                    </div>
                </div>
            @else
                <div class="p-8 sm:p-10 text-center space-y-3">
                    <span class="w-12 h-12 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-400 dark:text-slate-500 inline-flex items-center justify-center mx-auto">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
                    </span>
                    <p class="text-sm font-bold text-slate-700 dark:text-slate-200">Belum Ada Proyek Tim Terdaftar</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 max-w-md mx-auto">
                        @if($plot)
                            Kelompok Anda sudah terbentuk. Silakan input nama project dan environment tech stack melalui halaman <strong>Kelompok Capstone</strong>.
                        @else
                            Menunggu plotting kelompok oleh Kaprodi. Setelah kelompok ditetapkan, Project Manager dapat menginput nama project &amp; tech stack di halaman <strong>Kelompok Capstone</strong>.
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
                    <p class="text-xs text-slate-500 dark:text-slate-400">5 catatan bimbingan terakhir pada proyek Anda.</p>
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
                            $logBadge = $logStatusClasses[$log->status] ?? $logStatusClasses['pending'];
                            $milestoneLabel = \App\Models\CapstoneProject::allMilestoneLabels()[$log->milestone] ?? ucfirst((string) $log->milestone);
                        @endphp
                        <li class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 hover:bg-slate-50/60 dark:hover:bg-slate-800/30">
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

    {{-- Right Column (1/3): Kelompok & Minat Peran --}}
    <div class="space-y-6">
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
                                   class="w-7 h-7 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/40 dark:hover:bg-emerald-900/50 dark:text-emerald-300 dark:border-emerald-800/60 flex items-center justify-center shrink-0">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" /></svg>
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
                        Akses Edit Dibuka
                    </span>
                @elseif($interest)
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                        Terkunci
                    </span>
                @else
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">
                        Belum Mengisi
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
                    <div class="grid grid-cols-4 gap-2 text-center">
                        <div class="p-2 rounded-lg bg-blue-50/80 dark:bg-blue-950/30 border border-blue-200/80 dark:border-blue-800/60">
                            <p class="text-[10px] font-semibold text-blue-700 dark:text-blue-300">K</p>
                            <p class="text-sm font-extrabold text-blue-800 dark:text-blue-200 tabular-nums">{{ $interest->skill_coding }}</p>
                        </div>
                        <div class="p-2 rounded-lg bg-amber-50/80 dark:bg-amber-950/30 border border-amber-200/80 dark:border-amber-800/60">
                            <p class="text-[10px] font-semibold text-amber-700 dark:text-amber-300">PM</p>
                            <p class="text-sm font-extrabold text-amber-800 dark:text-amber-200 tabular-nums">{{ $interest->skill_project_manager }}</p>
                        </div>
                        <div class="p-2 rounded-lg bg-emerald-50/80 dark:bg-emerald-950/30 border border-emerald-200/80 dark:border-emerald-800/60">
                            <p class="text-[10px] font-semibold text-emerald-700 dark:text-emerald-300">SA</p>
                            <p class="text-sm font-extrabold text-emerald-800 dark:text-emerald-200 tabular-nums">{{ $interest->skill_analyst }}</p>
                        </div>
                        <div class="p-2 rounded-lg bg-rose-50/80 dark:bg-rose-950/30 border border-rose-200/80 dark:border-rose-800/60">
                            <p class="text-[10px] font-semibold text-rose-700 dark:text-rose-300">UX</p>
                            <p class="text-sm font-extrabold text-rose-800 dark:text-rose-200 tabular-nums">{{ $interest->skill_uiux }}</p>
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

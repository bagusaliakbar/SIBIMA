<x-app-layout>
    @php
        $phaseOptions = \App\Models\CapstoneMilestone::PHASES;
        $statusOptions = \App\Models\CapstoneMilestone::STATUSES;
        $storeUrl = $selectedProject ? route('capstone.milestones.store', $selectedProject) : '';
        $defaultStartDate = now()->startOfWeek(\Carbon\Carbon::MONDAY)->toDateString();
        $defaultEndDate = now()->startOfWeek(\Carbon\Carbon::MONDAY)->addWeeks(2)->subDay()->toDateString();
    @endphp

    <x-slot name="header">
        <div class="w-full flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <x-breadcrumb :items="[
                    ['label' => 'Portal Modul', 'route' => route('portal.index')],
                    ['label' => 'Bimbingan Capstone Project', 'route' => route('capstone.index')],
                    ['label' => 'Milestone Project', 'route' => null],
                ]" />
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight mt-1">
                    Milestone Project
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    @if($isMahasiswa)
                        Jadwal kerja dan progres deliverable tim dalam tampilan Gantt Chart mingguan.
                    @else
                        Monitoring progres milestone, pembagian PIC, dan keterlambatan setiap kelompok Capstone Project.
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @if($selectedProject)
                    <div class="inline-flex items-center p-1 rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 h-10">
                        <a href="{{ route('capstone.milestones.index', array_merge(request()->query(), ['project_id' => $selectedProject->id, 'view' => 'gantt'])) }}"
                           class="h-8 px-3 rounded-lg text-xs font-semibold inline-flex items-center gap-1.5 transition-colors {{ $viewMode === 'gantt' ? 'bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200' }}">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6h8M3 12h13M3 18h6m8-12h4m-2 6h2m-8 6h10" /></svg>
                            <span>Gantt Chart</span>
                        </a>
                        <a href="{{ route('capstone.milestones.index', array_merge(request()->query(), ['project_id' => $selectedProject->id, 'view' => 'list'])) }}"
                           class="h-8 px-3 rounded-lg text-xs font-semibold inline-flex items-center gap-1.5 transition-colors {{ $viewMode === 'list' ? 'bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200' }}">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16" /></svg>
                            <span>Daftar Tugas</span>
                        </a>
                    </div>
                @endif

                @if($selectedProject && $canManage && $milestones->isEmpty())
                    <form method="POST" action="{{ route('capstone.milestones.template', $selectedProject) }}" class="inline">
                        @csrf
                        <button type="submit"
                                class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors cursor-pointer">
                            <svg class="w-4 h-4 text-orange-600 dark:text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM14 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1v-4zM14 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z" /></svg>
                            <span>Buat Template Standar</span>
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="space-y-6 pb-12"
         x-data="{
            showFormModal: false,
            formMode: 'create',
            formAction: @js($storeUrl),
            formData: {
                phase: 'persiapan',
                title: '',
                description: '',
                pic_student_id: '',
                start_date: @js($defaultStartDate),
                end_date: @js($defaultEndDate),
                progress: 0,
                status: 'todo',
            },
            showProgressModal: false,
            progressAction: '',
            progressTitle: '',
            progressData: {
                progress: 0,
                status: 'in_progress',
                description: '',
            },
            openCreate(phase = 'persiapan', startDate = null, endDate = null) {
                this.formMode = 'create';
                this.formAction = @js($storeUrl);
                this.formData = {
                    phase: phase || 'persiapan',
                    title: '',
                    description: '',
                    pic_student_id: '',
                    start_date: startDate || @js($defaultStartDate),
                    end_date: endDate || @js($defaultEndDate),
                    progress: 0,
                    status: 'todo',
                };
                this.showFormModal = true;
            },
            openEdit(item) {
                this.formMode = 'edit';
                this.formAction = item.updateUrl;
                this.formData = {
                    phase: item.phase,
                    title: item.title,
                    description: item.description || '',
                    pic_student_id: item.pic_student_id ? String(item.pic_student_id) : '',
                    start_date: item.start_date,
                    end_date: item.end_date,
                    progress: Number(item.progress || 0),
                    status: item.status,
                };
                this.showFormModal = true;
            },
            openProgress(item) {
                this.progressAction = item.progressUrl;
                this.progressTitle = item.title;
                this.progressData = {
                    progress: Number(item.progress || 0),
                    status: item.status,
                    description: item.description || '',
                };
                this.showProgressModal = true;
            },
         }"
         @open-milestone-create.window="openCreate()"
         @keydown.escape.window="showFormModal = false; showProgressModal = false">

        {{-- Alerts --}}
        @if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 flex items-center gap-3">
                <span class="w-8 h-8 rounded-full bg-emerald-100 dark:bg-emerald-900/60 text-emerald-700 dark:text-emerald-300 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                </span>
                <p class="text-xs sm:text-sm font-semibold text-emerald-800 dark:text-emerald-200">{{ session('success') }}</p>
            </div>
        @endif

        @if(session('info'))
            <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 flex items-center gap-3">
                <span class="w-8 h-8 rounded-full bg-amber-100 dark:bg-amber-900/60 text-amber-700 dark:text-amber-300 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </span>
                <p class="text-xs sm:text-sm font-semibold text-amber-900 dark:text-amber-200">{{ session('info') }}</p>
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 space-y-1">
                <p class="text-xs font-bold text-rose-800 dark:text-rose-200">Mohon periksa kembali isian milestone:</p>
                <ul class="list-disc list-inside text-xs text-rose-700 dark:text-rose-300 space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Dosen / Kaprodi Filter & Group Summary Strip --}}
        @if(! $isMahasiswa)
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <form method="GET" action="{{ route('capstone.milestones.index') }}" class="px-5 py-3.5 bg-slate-50/60 dark:bg-slate-800/40 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center gap-3">
                    <input type="hidden" name="view" value="{{ $viewMode }}">
                    <select name="period_id" onchange="this.form.submit()" class="h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 px-3 min-w-[180px]">
                        <option value="">Semua Periode</option>
                        @foreach($periods as $p)
                            <option value="{{ $p->id }}" @selected($periodFilter === (string) $p->id)>{{ $p->name }}</option>
                        @endforeach
                    </select>
                    <select name="project_id" onchange="this.form.submit()" class="h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 px-3 min-w-[240px] flex-1 max-w-md">
                        @forelse($projects as $pOpt)
                            <option value="{{ $pOpt->id }}" @selected($selectedProject && $selectedProject->id === $pOpt->id)>
                                {{ $pOpt->team_name }} — {{ \Illuminate\Support\Str::limit($pOpt->title, 50) }}
                            </option>
                        @empty
                            <option value="">Belum ada proyek terdaftar</option>
                        @endforelse
                    </select>
                    <div class="relative min-w-[190px]">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z" /></svg>
                        <input type="search" name="search" value="{{ $search }}" placeholder="Cari kelompok / judul..."
                               class="w-full h-10 pl-10 pr-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 placeholder:text-slate-400">
                    </div>
                    <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">Terapkan</button>
                </form>

                @if($projectSummaries->isNotEmpty())
                    <div class="p-4 overflow-x-auto">
                        <div class="flex items-stretch gap-3 min-w-max">
                            @foreach($projectSummaries as $sum)
                                @php $isActiveSum = $selectedProject && $selectedProject->id === $sum['id']; @endphp
                                <a href="{{ route('capstone.milestones.index', array_filter(['period_id' => $periodFilter, 'search' => $search, 'view' => $viewMode, 'project_id' => $sum['id']])) }}"
                                   class="w-56 p-3 rounded-xl border transition-colors shrink-0 {{ $isActiveSum ? 'border-orange-400 bg-orange-50/60 dark:border-orange-600 dark:bg-orange-950/30 ring-2 ring-orange-500/15' : 'border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 hover:border-orange-300 dark:hover:border-orange-700' }}">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">{{ $sum['team_name'] }}</p>
                                        @if($sum['overdue_count'] > 0)
                                            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200 dark:bg-rose-950/50 dark:text-rose-300 dark:border-rose-800/60 tabular-nums shrink-0">
                                                {{ $sum['overdue_count'] }} Telat
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate mt-0.5">{{ $sum['title'] }}</p>
                                    <div class="mt-2.5 flex items-center gap-2">
                                        <div class="flex-1 h-1.5 rounded-full bg-slate-200 dark:bg-slate-700 overflow-hidden">
                                            <div class="h-full rounded-full {{ $sum['avg_progress'] >= 100 ? 'bg-emerald-500' : 'bg-orange-600' }}" style="width: {{ $sum['avg_progress'] }}%"></div>
                                        </div>
                                        <span class="text-[11px] font-bold text-slate-700 dark:text-slate-200 tabular-nums">{{ $sum['avg_progress'] }}%</span>
                                    </div>
                                    <p class="text-[10px] text-slate-500 dark:text-slate-400 mt-1 tabular-nums">{{ $sum['done_count'] }}/{{ $sum['milestone_count'] }} tugas selesai</p>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </section>
        @endif

        @if(! $selectedProject)
            {{-- Empty State: No Project Yet --}}
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-10 text-center space-y-3 shadow-sm">
                <span class="w-12 h-12 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-400 dark:text-slate-500 inline-flex items-center justify-center mx-auto">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 6h8M3 12h13M3 18h6m8-12h4m-2 6h2m-8 6h10" /></svg>
                </span>
                @if($isMahasiswa)
                    <p class="text-sm font-bold text-slate-800 dark:text-slate-100">Proyek Tim Belum Terdaftar</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 max-w-md mx-auto">
                        @if($studentPlot)
                            Silakan pastikan Project Manager kelompok Anda telah menginput Nama Project &amp; Environment Tech Stack di halaman <strong>Kelompok Capstone</strong> untuk mulai menyusun Milestone Project.
                        @else
                            Menunggu plotting kelompok oleh Kaprodi. Setelah kelompok terbentuk dan proyek diinput, Gantt Chart tim akan aktif di sini.
                        @endif
                    </p>
                    <a href="{{ route('capstone.groups.index') }}" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold inline-flex items-center gap-1.5 shadow-sm">
                        <span>Buka Kelompok Capstone</span>
                    </a>
                @else
                    <p class="text-sm font-bold text-slate-800 dark:text-slate-100">Belum Ada Proyek Capstone</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 max-w-md mx-auto">
                        Belum ada kelompok yang mendaftarkan proyek Capstone pada filter periode ini.
                    </p>
                @endif
            </section>
        @else
            {{-- Project Banner + Role Notice --}}
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="min-w-0 space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-orange-50 text-orange-700 border border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800/60">
                            {{ $selectedProject->team_name }}
                        </span>
                        @if($selectedProject->academicPeriod)
                            <span class="text-xs text-slate-500 dark:text-slate-400">{{ $selectedProject->academicPeriod->name }}</span>
                        @endif
                        @php $projBadge = $selectedProject->status_badge; @endphp
                        <x-status-badge :type="$projBadge['type']" :label="$projBadge['label']" />
                    </div>
                    <h2 class="text-base sm:text-lg font-bold text-slate-800 dark:text-slate-100 leading-snug">
                        {{ $selectedProject->title }}
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Project Manager: <strong class="text-slate-700 dark:text-slate-200">{{ $pmName ?? 'Belum ditetapkan' }}</strong>
                        @if($isMahasiswa)
                            &middot;
                            @if($canManage)
                                <span class="text-emerald-700 dark:text-emerald-400 font-semibold">Anda dapat menambah, mengubah jadwal, mengatur PIC, dan menghapus milestone.</span>
                            @else
                                <span>Anda dapat memperbarui progres pada tugas yang ditugaskan kepada Anda.</span>
                            @endif
                        @else
                            &middot; <span class="text-blue-700 dark:text-blue-400 font-medium">Mode Monitoring (Read-Only)</span>
                        @endif
                    </p>
                </div>
                @if(! $isMahasiswa)
                    <a href="{{ route('capstone.projects.show', $selectedProject) }}"
                       class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 shrink-0 transition-colors">
                        <span>Detail Proyek</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                    </a>
                @endif
            </section>

            {{-- 4 KPI Cards --}}
            <section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Milestone</p>
                        <p class="text-2xl font-extrabold text-slate-800 dark:text-slate-100 mt-1 tabular-nums">{{ $milestoneStats['total'] }}</p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">{{ $milestoneStats['in_progress'] }} sedang berjalan</p>
                    </div>
                    <span class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800/60 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2" /></svg>
                    </span>
                </div>

                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Progres Rata-Rata</p>
                        <p class="text-2xl font-extrabold text-orange-600 dark:text-orange-400 mt-1 tabular-nums">{{ $milestoneStats['avg_progress'] }}%</p>
                        <div class="mt-1.5 h-1.5 w-full rounded-full bg-slate-200 dark:bg-slate-700 overflow-hidden">
                            <div class="h-full rounded-full {{ $milestoneStats['avg_progress'] >= 100 ? 'bg-emerald-500' : 'bg-orange-600' }}" style="width: {{ $milestoneStats['avg_progress'] }}%"></div>
                        </div>
                    </div>
                    <span class="w-10 h-10 rounded-xl bg-orange-50 dark:bg-orange-950/40 border border-orange-200 dark:border-orange-800/60 text-orange-600 dark:text-orange-400 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" /></svg>
                    </span>
                </div>

                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Selesai</p>
                        <p class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums">{{ $milestoneStats['done'] }}</p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Tugas mencapai 100%</p>
                    </div>
                    <span class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    </span>
                </div>

                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Terlambat</p>
                        <p class="text-2xl font-extrabold {{ $milestoneStats['overdue'] > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-800 dark:text-slate-100' }} mt-1 tabular-nums">{{ $milestoneStats['overdue'] }}</p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Lewat target selesai</p>
                    </div>
                    <span class="w-10 h-10 rounded-xl {{ $milestoneStats['overdue'] > 0 ? 'bg-rose-50 dark:bg-rose-950/40 border-rose-200 dark:border-rose-800/60 text-rose-600 dark:text-rose-400' : 'bg-slate-100 dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-500 dark:text-slate-400' }} border flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    </span>
                </div>
            </section>

            @if($milestones->isEmpty())
                {{-- Empty State: Project has no milestones yet --}}
                <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-10 text-center space-y-4 shadow-sm">
                    <span class="w-12 h-12 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-400 dark:text-slate-500 inline-flex items-center justify-center mx-auto">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                    </span>
                    <div class="space-y-1">
                        <p class="text-sm font-bold text-slate-800 dark:text-slate-100">Belum Ada Milestone Project</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400 max-w-md mx-auto">
                            @if($canManage)
                                Mulai dengan membuat <strong>Template Standar 8 Tahap (20 minggu)</strong> dalam satu klik, atau tambahkan tugas pertama secara manual.
                            @else
                                Menunggu Project Manager ({{ $pmName ?? 'Ketua Tim' }}) menyusun jadwal milestone dan membagi tugas tim.
                            @endif
                        </p>
                    </div>
                    @if($canManage)
                        <div class="flex flex-wrap items-center justify-center gap-2.5">
                            <form method="POST" action="{{ route('capstone.milestones.template', $selectedProject) }}">
                                @csrf
                                <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 cursor-pointer">
                                    <span>Buat Template Standar (20 Minggu)</span>
                                </button>
                            </form>
                            <button type="button" @click="openCreate()" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer">
                                <span>+ Tambah Manual</span>
                            </button>
                        </div>
                    @endif
                </section>
            @elseif($viewMode === 'gantt')
                {{-- Gantt Chart View --}}
                <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Gantt Chart Mingguan</h3>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                Rentang: {{ $gantt['timeline_start']?->locale('id')->translatedFormat('d M Y') }} &ndash; {{ $gantt['timeline_end']?->locale('id')->translatedFormat('d M Y') }} ({{ count($gantt['weeks']) }} minggu)
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-3 text-[11px] font-medium text-slate-600 dark:text-slate-300">
                            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-slate-400"></span>Belum Mulai</span>
                            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-blue-600"></span>Berjalan</span>
                            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-emerald-500"></span>Selesai</span>
                            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-amber-500"></span>Terhambat</span>
                            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-rose-500"></span>Terlambat</span>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        @php
                            $weekCount = max(1, count($gantt['weeks']));
                            $timelineMinWidth = max(760, $weekCount * 104);
                        @endphp
                        <div class="min-w-fit">
                            {{-- Header Row --}}
                            <div class="flex border-b border-slate-200 dark:border-slate-700 bg-slate-50/80 dark:bg-slate-800/60">
                                <div class="w-72 sm:w-80 shrink-0 sticky left-0 z-20 bg-slate-50 dark:bg-slate-800 border-r border-slate-200 dark:border-slate-700 px-4 py-2.5 flex items-end">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Fase / Tugas &amp; PIC</span>
                                </div>
                                <div class="flex-1" style="min-width: {{ $timelineMinWidth }}px;">
                                    {{-- Month Header --}}
                                    <div class="grid bg-slate-100/90 dark:bg-slate-800/90 border-b border-slate-200 dark:border-slate-700" style="grid-template-columns: repeat({{ $weekCount }}, minmax(0, 1fr));">
                                        @foreach($gantt['month_groups'] as $mg)
                                            <div class="px-2 py-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200 text-center border-r border-slate-300/80 dark:border-slate-600/80 last:border-r-0 truncate"
                                                 style="grid-column: span {{ $mg['span'] }} / span {{ $mg['span'] }};">
                                                {{ $mg['label'] }}
                                            </div>
                                        @endforeach
                                    </div>
                                    {{-- Week Header --}}
                                    <div class="grid" style="grid-template-columns: repeat({{ $weekCount }}, minmax(0, 1fr));">
                                        @foreach($gantt['weeks'] as $w)
                                            <div class="px-1.5 py-2 text-center border-r border-slate-200/80 dark:border-slate-700/80 last:border-r-0 {{ ! empty($w['is_current']) ? 'bg-orange-50/80 dark:bg-orange-950/35' : '' }}">
                                                <p class="text-xs font-bold leading-none {{ ! empty($w['is_current']) ? 'text-orange-700 dark:text-orange-300' : 'text-slate-800 dark:text-slate-100' }}">
                                                    {{ $w['code'] }}
                                                </p>
                                                <p class="text-[11px] font-medium mt-1 tabular-nums whitespace-nowrap {{ ! empty($w['is_current']) ? 'text-orange-700 dark:text-orange-300' : 'text-slate-600 dark:text-slate-300' }}">
                                                    {{ $w['range'] }}
                                                </p>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            {{-- Body Rows Grouped by Phase --}}
                            @foreach($milestoneGroups as $group)
                                @php
                                    $phaseStart = $group['items']->min('start_date')?->toDateString() ?? $defaultStartDate;
                                    $phaseEnd = $group['items']->max('end_date')?->toDateString() ?? $defaultEndDate;
                                @endphp
                                <div class="flex bg-slate-50/70 dark:bg-slate-800/40 border-b border-slate-200/80 dark:border-slate-800">
                                    <div class="w-72 sm:w-80 shrink-0 sticky left-0 z-10 bg-slate-50 dark:bg-slate-800/90 border-r border-slate-200 dark:border-slate-700 px-4 py-2 flex items-center justify-between gap-2">
                                        <span class="text-[11px] font-bold text-slate-700 dark:text-slate-200 truncate">{{ $group['label'] }}</span>
                                        <div class="flex items-center gap-1.5 shrink-0">
                                            <span class="px-2 py-0.5 rounded bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-[10px] font-semibold text-slate-500 dark:text-slate-400 tabular-nums whitespace-nowrap">{{ $group['items']->count() }} tugas</span>
                                            @if($canManage)
                                                <button type="button"
                                                        @click="openCreate(@js($group['key']), @js($phaseStart), @js($phaseEnd))"
                                                        title="Tambah tugas di fase {{ $group['label'] }}"
                                                        class="h-6 px-2 rounded-md bg-orange-50 hover:bg-orange-100 text-orange-700 border border-orange-200 dark:bg-orange-950/50 dark:hover:bg-orange-900/60 dark:text-orange-300 dark:border-orange-800/60 text-[10px] font-semibold inline-flex items-center gap-0.5 transition-colors cursor-pointer whitespace-nowrap">
                                                    <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" /></svg>
                                                    <span>Tugas</span>
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="flex-1 relative" style="min-width: {{ $timelineMinWidth }}px;">
                                        @if($gantt['today_percent'] !== null)
                                            <div class="absolute top-0 bottom-0 border-l border-dashed border-orange-500/80 pointer-events-none z-10" style="left: {{ $gantt['today_percent'] }}%;"></div>
                                        @endif
                                    </div>
                                </div>

                                @foreach($group['items'] as $m)
                                    @php
                                        $isPicSelf = $isMahasiswa && (int) $m->pic_student_id === (int) $user->id;
                                        $barPalette = $m->is_overdue
                                            ? ['track' => 'bg-rose-100 dark:bg-rose-950/60 border-rose-300 dark:border-rose-700', 'fill' => 'bg-rose-500']
                                            : match ($m->status) {
                                                \App\Models\CapstoneMilestone::STATUS_DONE => ['track' => 'bg-emerald-100 dark:bg-emerald-950/60 border-emerald-300 dark:border-emerald-700', 'fill' => 'bg-emerald-500'],
                                                \App\Models\CapstoneMilestone::STATUS_IN_PROGRESS => ['track' => 'bg-blue-100 dark:bg-blue-950/60 border-blue-300 dark:border-blue-700', 'fill' => 'bg-blue-600'],
                                                \App\Models\CapstoneMilestone::STATUS_BLOCKED => ['track' => 'bg-amber-100 dark:bg-amber-950/60 border-amber-300 dark:border-amber-700', 'fill' => 'bg-amber-500'],
                                                default => ['track' => 'bg-slate-200 dark:bg-slate-700 border-slate-300 dark:border-slate-600', 'fill' => 'bg-slate-500'],
                                            };
                                        $itemPayload = [
                                            'id' => $m->id,
                                            'phase' => $m->phase,
                                            'title' => $m->title,
                                            'description' => $m->description ?? '',
                                            'pic_student_id' => $m->pic_student_id,
                                            'start_date' => $m->start_date?->toDateString() ?? '',
                                            'end_date' => $m->end_date?->toDateString() ?? '',
                                            'progress' => (int) $m->progress,
                                            'status' => $m->status,
                                            'updateUrl' => route('capstone.milestones.update', $m),
                                            'progressUrl' => route('capstone.milestones.progress', $m),
                                        ];
                                    @endphp
                                    <div class="flex border-b border-slate-100 dark:border-slate-800/80 hover:bg-slate-50/50 dark:hover:bg-slate-800/20 transition-colors">
                                        {{-- Sticky Left Task Info --}}
                                        <div class="w-72 sm:w-80 shrink-0 sticky left-0 z-10 bg-white dark:bg-slate-900 border-r border-slate-200 dark:border-slate-700 px-4 py-3 space-y-1.5">
                                            <div class="flex items-start justify-between gap-2">
                                                <p class="text-xs font-semibold text-slate-800 dark:text-slate-100 leading-snug line-clamp-2">{{ $m->title }}</p>
                                                @if($m->is_overdue)
                                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-rose-50 text-rose-700 border border-rose-200 dark:bg-rose-950/50 dark:text-rose-300 dark:border-rose-800/60 shrink-0">Telat</span>
                                                @endif
                                            </div>
                                            <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-1 text-[11px] text-slate-500 dark:text-slate-400">
                                                <span class="truncate max-w-[165px]">
                                                    PIC: <strong class="text-slate-700 dark:text-slate-200">{{ $m->pic?->name ?? 'Belum dipilih' }}</strong>
                                                </span>
                                                <span class="font-bold text-slate-700 dark:text-slate-200 tabular-nums">{{ $m->progress }}%</span>
                                            </div>
                                            <div class="flex flex-wrap items-center justify-between gap-2 pt-0.5">
                                                <span class="text-[10px] text-slate-400 dark:text-slate-500 tabular-nums">
                                                    {{ $m->start_date?->locale('id')->translatedFormat('d M') }} &ndash; {{ $m->end_date?->locale('id')->translatedFormat('d M Y') }}
                                                </span>
                                                <div class="flex items-center gap-1">
                                                    @if($canManage)
                                                        <button type="button" @click="openEdit(@js($itemPayload))" title="Edit Milestone"
                                                                class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-200 cursor-pointer">
                                                            Edit
                                                        </button>
                                                        <form method="POST" action="{{ route('capstone.milestones.destroy', $m) }}"
                                                              data-confirm="Hapus milestone &quot;{{ $m->title }}&quot;?"
                                                              data-confirm-title="Hapus Milestone"
                                                              data-confirm-type="danger"
                                                              data-confirm-button="Ya, Hapus"
                                                              class="inline">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" title="Hapus Milestone"
                                                                    class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-rose-50 hover:bg-rose-100 text-rose-700 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 dark:text-rose-300 cursor-pointer">
                                                                Hapus
                                                            </button>
                                                        </form>
                                                    @elseif($isPicSelf)
                                                        <button type="button" @click="openProgress(@js($itemPayload))"
                                                                class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-orange-50 hover:bg-orange-100 text-orange-700 border border-orange-200 dark:bg-orange-950/40 dark:hover:bg-orange-900/50 dark:text-orange-300 dark:border-orange-800/60 cursor-pointer">
                                                            Update Progres
                                                        </button>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>

                                        {{-- Timeline Track --}}
                                        <div class="flex-1 relative flex items-center" style="min-width: {{ $timelineMinWidth }}px;">
                                            {{-- Background vertical grid lines --}}
                                            <div class="absolute inset-0 grid pointer-events-none" style="grid-template-columns: repeat({{ $weekCount }}, minmax(0, 1fr));">
                                                @foreach($gantt['weeks'] as $w)
                                                    <div class="border-r border-slate-100 dark:border-slate-800/70 last:border-r-0 {{ ! empty($w['is_current']) ? 'bg-orange-50/40 dark:bg-orange-950/15' : '' }}"></div>
                                                @endforeach
                                            </div>

                                            {{-- Today Marker --}}
                                            @if($gantt['today_percent'] !== null)
                                                <div class="absolute top-0 bottom-0 border-l border-dashed border-orange-500/80 pointer-events-none z-10" style="left: {{ $gantt['today_percent'] }}%;"></div>
                                            @endif

                                            {{-- Proportional Gantt Bar --}}
                                            <button type="button"
                                                    @if($canManage)
                                                        @click="openEdit(@js($itemPayload))"
                                                    @elseif($isPicSelf)
                                                        @click="openProgress(@js($itemPayload))"
                                                    @endif
                                                    title="{{ $m->title }} ({{ $m->start_date?->format('d/m/Y') }} - {{ $m->end_date?->format('d/m/Y') }} · {{ $m->progress }}% · {{ $m->status_label }})"
                                                    class="relative z-10 h-7 rounded-lg border {{ $barPalette['track'] }} overflow-hidden {{ $canManage || $isPicSelf ? 'cursor-pointer hover:ring-2 hover:ring-orange-500/30' : 'cursor-default' }} transition-all"
                                                    style="margin-left: {{ $m->bar_left_pct }}%; width: {{ $m->bar_width_pct }}%; min-width: 18px;">
                                                <div class="absolute inset-y-0 left-0 {{ $barPalette['fill'] }} transition-all" style="width: {{ $m->progress }}%;"></div>
                                                <span class="relative z-10 px-2 text-[10px] font-bold text-slate-800 dark:text-white mix-blend-normal drop-shadow-sm truncate block text-left">
                                                    @if($m->bar_width_pct >= 9)
                                                        {{ $m->progress }}%
                                                    @endif
                                                </span>
                                            </button>
                                        </div>
                                    </div>
                                @endforeach
                            @endforeach
                        </div>
                    </div>

                    @if($gantt['today_percent'] !== null)
                        <div class="px-5 py-2.5 bg-slate-50/60 dark:bg-slate-800/40 border-t border-slate-100 dark:border-slate-800 flex items-center gap-2 text-[11px] text-slate-500 dark:text-slate-400">
                            <span class="w-4 border-t-2 border-dashed border-orange-500 inline-block"></span>
                            <span>Garis vertikal putus-putus menandakan <strong>Hari Ini</strong> ({{ now()->locale('id')->translatedFormat('d M Y') }}).</span>
                        </div>
                    @endif
                </section>
            @else
                {{-- List View (Mobile-friendly) --}}
                <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Daftar Tugas Milestone</h3>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400">Seluruh tugas proyek lintas fase beserta PIC dan progresnya.</p>
                        </div>
                        @if($canManage)
                            <button type="button"
                                    @click="openCreate()"
                                    class="h-9 px-3.5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 transition-colors cursor-pointer shrink-0">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" /></svg>
                                <span>Tambah Tugas</span>
                            </button>
                        @endif
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-left text-xs">
                            <thead class="bg-slate-50/70 dark:bg-slate-800/50 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                <tr>
                                    <th class="px-5 py-3.5">Fase &amp; Tugas</th>
                                    <th class="px-4 py-3.5">PIC</th>
                                    <th class="px-4 py-3.5">Jadwal</th>
                                    <th class="px-4 py-3.5">Progres</th>
                                    <th class="px-4 py-3.5">Status</th>
                                    <th class="px-5 py-3.5 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach($milestones as $m)
                                    @php
                                        $isPicSelf = $isMahasiswa && (int) $m->pic_student_id === (int) $user->id;
                                        $itemPayload = [
                                            'id' => $m->id,
                                            'phase' => $m->phase,
                                            'title' => $m->title,
                                            'description' => $m->description ?? '',
                                            'pic_student_id' => $m->pic_student_id,
                                            'start_date' => $m->start_date?->toDateString() ?? '',
                                            'end_date' => $m->end_date?->toDateString() ?? '',
                                            'progress' => (int) $m->progress,
                                            'status' => $m->status,
                                            'updateUrl' => route('capstone.milestones.update', $m),
                                            'progressUrl' => route('capstone.milestones.progress', $m),
                                        ];
                                    @endphp
                                    <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/30">
                                        <td class="px-5 py-3.5 max-w-sm">
                                            <span class="text-[10px] font-semibold text-orange-600 dark:text-orange-400 uppercase tracking-wide">{{ $m->phase_label }}</span>
                                            <p class="font-bold text-slate-800 dark:text-slate-100 mt-0.5">{{ $m->title }}</p>
                                            @if($m->description)
                                                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 line-clamp-2">{{ $m->description }}</p>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3.5 whitespace-nowrap">
                                            <p class="font-semibold text-slate-700 dark:text-slate-200">{{ $m->pic?->name ?? 'Belum dipilih' }}</p>
                                            @if($m->pic_student_id && isset($memberRoleLabels[(int) $m->pic_student_id]))
                                                <p class="text-[10px] text-slate-500 dark:text-slate-400">{{ $memberRoleLabels[(int) $m->pic_student_id] }}</p>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3.5 whitespace-nowrap tabular-nums text-slate-600 dark:text-slate-300">
                                            {{ $m->start_date?->locale('id')->translatedFormat('d M Y') }}<br>
                                            <span class="text-[11px] text-slate-400">s/d {{ $m->end_date?->locale('id')->translatedFormat('d M Y') }}</span>
                                        </td>
                                        <td class="px-4 py-3.5 whitespace-nowrap">
                                            <div class="flex items-center gap-2">
                                                <div class="w-20 h-1.5 rounded-full bg-slate-200 dark:bg-slate-700 overflow-hidden">
                                                    <div class="h-full rounded-full {{ $m->is_overdue ? 'bg-rose-500' : ($m->progress >= 100 ? 'bg-emerald-500' : 'bg-blue-600') }}" style="width: {{ $m->progress }}%"></div>
                                                </div>
                                                <span class="font-bold text-slate-700 dark:text-slate-200 tabular-nums">{{ $m->progress }}%</span>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3.5 whitespace-nowrap">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $m->status_badge_class }}">
                                                {{ $m->is_overdue ? 'Terlambat' : $m->status_label }}
                                            </span>
                                        </td>
                                        <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center gap-1.5">
                                                @if($canManage)
                                                    <button type="button" @click="openEdit(@js($itemPayload))"
                                                            class="h-8 px-3 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">
                                                        Edit
                                                    </button>
                                                    <form method="POST" action="{{ route('capstone.milestones.destroy', $m) }}"
                                                          data-confirm="Hapus milestone &quot;{{ $m->title }}&quot;?"
                                                          data-confirm-title="Hapus Milestone"
                                                          data-confirm-type="danger"
                                                          data-confirm-button="Ya, Hapus"
                                                          class="inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit"
                                                                class="h-8 px-3 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 dark:text-rose-300 dark:border-rose-800/60 text-xs font-semibold cursor-pointer">
                                                            Hapus
                                                        </button>
                                                    </form>
                                                @elseif($isPicSelf)
                                                    <button type="button" @click="openProgress(@js($itemPayload))"
                                                            class="h-8 px-3 rounded-lg bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">
                                                        Update Progres
                                                    </button>
                                                @else
                                                    <span class="text-[11px] text-slate-400">-</span>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif

            {{-- Modal 1: Tambah / Edit Milestone (PM Only) --}}
            @if($canManage)
                <div x-show="showFormModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
                    <div @click.outside="showFormModal = false"
                         class="w-full max-w-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden">
                        <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3">
                            <div>
                                <h3 class="text-base font-bold text-slate-800 dark:text-slate-100" x-text="formMode === 'edit' ? 'Edit Milestone' : 'Tambah Milestone'"></h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">Atur fase, jadwal tanggal, PIC, dan progres tugas tim.</p>
                            </div>
                            <button type="button" @click="showFormModal = false" aria-label="Tutup modal"
                                    class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center justify-center cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                            </button>
                        </div>

                        <form method="POST" :action="formAction" class="p-5 space-y-4">
                            @csrf
                            <template x-if="formMode === 'edit'">
                                <input type="hidden" name="_method" value="PUT">
                            </template>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Fase Capstone <span class="text-rose-600">*</span></label>
                                    <select name="phase" x-model="formData.phase" required
                                            class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs sm:text-sm text-slate-800 dark:text-slate-100">
                                        @foreach($phaseOptions as $phaseKey => $phaseLabel)
                                            <option value="{{ $phaseKey }}">{{ $phaseLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">PIC (Anggota Tim)</label>
                                    <select name="pic_student_id" x-model="formData.pic_student_id"
                                            class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs sm:text-sm text-slate-800 dark:text-slate-100">
                                        <option value="">-- Pilih PIC --</option>
                                        @foreach($selectedProject->members as $member)
                                            <option value="{{ $member->student_id }}">
                                                {{ $member->student?->name ?? '-' }}@if(isset($memberRoleLabels[(int) $member->student_id])) ({{ $memberRoleLabels[(int) $member->student_id] }})@endif
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Nama Tugas / Deliverable <span class="text-rose-600">*</span></label>
                                <input type="text" name="title" x-model="formData.title" required maxlength="180"
                                       placeholder="Mis. Implementasi API Autentikasi & Role"
                                       class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs sm:text-sm text-slate-800 dark:text-slate-100">
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Tanggal Mulai <span class="text-rose-600">*</span></label>
                                    <input type="date" name="start_date" x-model="formData.start_date" required
                                           class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs sm:text-sm text-slate-800 dark:text-slate-100">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Target Selesai <span class="text-rose-600">*</span></label>
                                    <input type="date" name="end_date" x-model="formData.end_date" required
                                           class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs sm:text-sm text-slate-800 dark:text-slate-100">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Status <span class="text-rose-600">*</span></label>
                                    <select name="status" x-model="formData.status" required
                                            class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs sm:text-sm text-slate-800 dark:text-slate-100">
                                        @foreach($statusOptions as $stKey => $stLabel)
                                            <option value="{{ $stKey }}">{{ $stLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">
                                        Progres: <span class="text-orange-600 dark:text-orange-400 tabular-nums" x-text="formData.progress + '%'"></span>
                                    </label>
                                    <input type="range" name="progress" min="0" max="100" step="5" x-model="formData.progress"
                                           class="w-full h-10 accent-orange-600 cursor-pointer">
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Catatan Singkat</label>
                                <textarea name="description" rows="2" maxlength="1000" x-model="formData.description"
                                          placeholder="Opsional: kriteria selesai, tautan Figma/GitHub, atau catatan koordinasi..."
                                          class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs sm:text-sm text-slate-800 dark:text-slate-100"></textarea>
                            </div>

                            <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-slate-100 dark:border-slate-800">
                                <button type="button" @click="showFormModal = false"
                                        class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">
                                    Batal
                                </button>
                                <button type="submit"
                                        class="h-10 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">
                                    <span x-text="formMode === 'edit' ? 'Simpan Perubahan' : 'Simpan Milestone'"></span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif

            {{-- Modal 2: Update Progres (PIC / PM) --}}
            @if($isMahasiswa)
                <div x-show="showProgressModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
                    <div @click.outside="showProgressModal = false"
                         class="w-full max-w-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden">
                        <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Update Progres Tugas</h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400 truncate" x-text="progressTitle"></p>
                            </div>
                            <button type="button" @click="showProgressModal = false" aria-label="Tutup modal"
                                    class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center justify-center cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                            </button>
                        </div>

                        <form method="POST" :action="progressAction" class="p-5 space-y-4">
                            @csrf
                            @method('PATCH')

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">
                                    Progres Saat Ini: <span class="text-orange-600 dark:text-orange-400 tabular-nums" x-text="progressData.progress + '%'"></span>
                                </label>
                                <input type="range" name="progress" min="0" max="100" step="5" x-model="progressData.progress"
                                       class="w-full h-9 accent-orange-600 cursor-pointer">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Status <span class="text-rose-600">*</span></label>
                                <select name="status" x-model="progressData.status" required
                                        class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs sm:text-sm text-slate-800 dark:text-slate-100">
                                    @foreach($statusOptions as $stKey => $stLabel)
                                        <option value="{{ $stKey }}">{{ $stLabel }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Catatan Progres</label>
                                <textarea name="description" rows="2" maxlength="1000" x-model="progressData.description"
                                          placeholder="Apa yang sudah dikerjakan atau kendala yang dihadapi..."
                                          class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs sm:text-sm text-slate-800 dark:text-slate-100"></textarea>
                            </div>

                            <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-slate-100 dark:border-slate-800">
                                <button type="button" @click="showProgressModal = false"
                                        class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">
                                    Batal
                                </button>
                                <button type="submit"
                                        class="h-10 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">
                                    Simpan Progres
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif
        @endif
    </div>
</x-app-layout>

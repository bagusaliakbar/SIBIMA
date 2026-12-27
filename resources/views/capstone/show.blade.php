<x-app-layout>
    <x-slot name="header">
        <div class="w-full flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="min-w-0">
                <x-breadcrumb :items="[
                    ['label' => 'Portal Modul', 'route' => route('portal.index')],
                    ['label' => 'Bimbingan Capstone Project', 'route' => route('capstone.index')],
                    ['label' => $project->team_name, 'route' => null],
                ]" />
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight mt-1">
                    {{ $project->title }}
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    {{ $project->team_name }} &middot; {{ $project->academicPeriod?->name ?? 'Periode belum diatur' }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="{{ route('capstone.index') }}"
                   class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center">
                    &larr; Daftar Tim
                </a>
                @if($isManager)
                    <form method="POST" action="{{ route('capstone.projects.destroy', $project) }}" onsubmit="return confirm('Hapus seluruh data tim Capstone ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="h-10 px-3.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 dark:text-rose-300 border border-rose-200 dark:border-rose-800/60 text-xs font-semibold cursor-pointer">
                            Hapus
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </x-slot>

    @php
        $badge = $project->status_badge;
        $progress = $project->milestone_progress;
        $approvedLogs = $project->mentoringLogs->where('status', 'approved')->count();
        $pendingLogs = $project->mentoringLogs->where('status', 'pending')->count();
        $teamInitials = collect(explode(' ', trim($project->team_name)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
    @endphp

    <div class="space-y-6 pb-12"
         x-data="{
            tab: 'overview',
            init() {
                const params = new URLSearchParams(window.location.search);
                const t = params.get('tab');
                if (t && ['overview', 'logs', 'evaluation'].includes(t)) {
                    this.tab = t;
                }
                this.$watch('tab', (value) => {
                    const url = new URL(window.location.href);
                    url.searchParams.set('tab', value);
                    window.history.replaceState({}, '', url.toString());
                });
            }
         }">
        @if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 flex items-center gap-3">
                <span class="w-8 h-8 rounded-full bg-emerald-100 dark:bg-emerald-900/60 text-emerald-700 dark:text-emerald-300 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                </span>
                <p class="text-xs sm:text-sm font-semibold text-emerald-800 dark:text-emerald-200">{{ session('success') }}</p>
            </div>
        @endif
        @if(session('error'))
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 text-xs sm:text-sm font-semibold text-rose-800 dark:text-rose-200">
                {{ session('error') }}
            </div>
        @endif
        @if($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 text-xs text-rose-800 dark:text-rose-200 space-y-1">
                @foreach($errors->all() as $err)
                    <p>&bull; {{ $err }}</p>
                @endforeach
            </div>
        @endif

        {{-- Unified Command Bar --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-4 py-4 sm:px-6 sm:py-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-start sm:items-center gap-3.5 min-w-0">
                    <span class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-teal-50 dark:bg-teal-950/40 border border-teal-200 dark:border-teal-800/60 text-teal-700 dark:text-teal-300 text-base sm:text-lg font-bold flex items-center justify-center shrink-0">
                        {{ $teamInitials ?: 'CP' }}
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base sm:text-lg font-bold text-slate-800 dark:text-slate-100">{{ $project->team_name }}</h2>
                            @if($project->is_legacy)
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-teal-50 text-teal-700 border border-teal-200 dark:bg-teal-950/50 dark:text-teal-300 dark:border-teal-800/60">Data Lama (Sem &gt; 6)</span>
                            @endif
                            @if($project->category)
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">{{ $project->category }}</span>
                            @endif
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                            @php
                                $supervisorNames = $project->supervisor?->name
                                    ?: ($plottedLecturers->isNotEmpty()
                                        ? $plottedLecturers->pluck('dosen.name')->filter()->implode(', ')
                                        : 'Belum ditetapkan');
                            @endphp
                            Pembimbing: <strong class="text-slate-700 dark:text-slate-200">{{ $supervisorNames }}</strong>
                            @if($project->partner_name)
                                &middot; Mitra: {{ $project->partner_name }}
                            @endif
                        </p>
                        <div class="sm:hidden mt-2">
                            <x-status-badge :type="$badge['type']" :label="$badge['label']" />
                        </div>
                    </div>
                </div>
                <div class="hidden sm:flex flex-col items-end gap-1.5 shrink-0">
                    <x-status-badge :type="$badge['type']" :label="$badge['label']" />
                    <span class="text-[11px] font-mono text-slate-500 dark:text-slate-400">Capstone #{{ $project->id }}</span>
                </div>
            </div>

            <div class="border-y border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 grid grid-cols-2 lg:grid-cols-4 text-xs">
                <button type="button" @click="tab = 'overview'" class="text-left p-3.5 sm:px-5 sm:py-4 border-r border-b lg:border-b-0 border-slate-200/70 dark:border-slate-700/70 hover:bg-white/70 dark:hover:bg-slate-800/70 cursor-pointer">
                    <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Anggota Tim</p>
                    <p class="text-sm font-bold text-slate-800 dark:text-slate-100 mt-1 tabular-nums">{{ $project->members->count() }} mahasiswa</p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">{{ $project->members->firstWhere('member_role', 'leader')?->student?->name ?? '-' }}</p>
                </button>
                <button type="button" @click="tab = 'logs'" class="text-left p-3.5 sm:px-5 sm:py-4 border-b lg:border-b-0 lg:border-r border-slate-200/70 dark:border-slate-700/70 hover:bg-white/70 dark:hover:bg-slate-800/70 cursor-pointer">
                    <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Log Bimbingan</p>
                    <p class="text-sm font-bold text-slate-800 dark:text-slate-100 mt-1 tabular-nums">{{ $project->mentoringLogs->count() }} catatan</p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Catatan hasil bimbingan tim</p>
                </button>
                <div class="p-3.5 sm:px-5 sm:py-4 border-r border-slate-200/70 dark:border-slate-700/70">
                    <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Progres Milestone</p>
                    <p class="text-sm font-bold text-teal-600 dark:text-teal-400 mt-1 tabular-nums">{{ $progress }}%</p>
                    <div class="w-full h-1.5 rounded-full bg-slate-200 dark:bg-slate-700 overflow-hidden mt-1">
                        <div class="h-full rounded-full {{ $progress >= 100 ? 'bg-emerald-500' : 'bg-teal-600' }}" style="width: {{ $progress }}%"></div>
                    </div>
                </div>
                <button type="button" @click="tab = 'evaluation'" class="text-left p-3.5 sm:px-5 sm:py-4 hover:bg-white/70 dark:hover:bg-slate-800/70 cursor-pointer">
                    <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Nilai Akhir Tim</p>
                    <p class="text-sm font-bold {{ $project->final_score !== null ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-700 dark:text-slate-200' }} mt-1 tabular-nums">
                        {{ $project->final_score !== null ? number_format($project->final_score, 2) . ' (' . $project->final_grade . ')' : 'Belum dinilai' }}
                    </p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $project->presentation_date ? 'Demo: ' . $project->presentation_date->format('d M Y') : 'Jadwal demo belum diatur' }}</p>
                </button>
            </div>

            <div class="px-3 sm:px-6 flex items-center gap-2 sm:gap-6 overflow-x-auto">
                <button type="button" @click="tab = 'overview'"
                        :class="tab === 'overview' ? 'border-orange-600 text-orange-600 dark:text-orange-400 font-bold' : 'border-transparent text-slate-500 dark:text-slate-400 font-semibold'"
                        class="min-h-[44px] px-2.5 sm:px-1 py-3 border-b-2 text-xs whitespace-nowrap shrink-0 cursor-pointer">
                    Ringkasan &amp; Tim
                </button>
                <button type="button" @click="tab = 'logs'"
                        :class="tab === 'logs' ? 'border-orange-600 text-orange-600 dark:text-orange-400 font-bold' : 'border-transparent text-slate-500 dark:text-slate-400 font-semibold'"
                        class="min-h-[44px] px-2.5 sm:px-1 py-3 border-b-2 text-xs inline-flex items-center gap-2 whitespace-nowrap shrink-0 cursor-pointer">
                    <span>Log Bimbingan</span>
                    <span class="px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 tabular-nums">{{ $project->mentoringLogs->count() }}</span>
                </button>
                <button type="button" @click="tab = 'evaluation'"
                        :class="tab === 'evaluation' ? 'border-orange-600 text-orange-600 dark:text-orange-400 font-bold' : 'border-transparent text-slate-500 dark:text-slate-400 font-semibold'"
                        class="min-h-[44px] px-2.5 sm:px-1 py-3 border-b-2 text-xs whitespace-nowrap shrink-0 cursor-pointer">
                    Luaran &amp; Penilaian
                </button>
            </div>
        </section>

        {{-- Tab 1: Overview & Team --}}
        <section x-show="tab === 'overview'" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-7 space-y-6">
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 border-b border-slate-100 dark:border-slate-800 pb-3">Deskripsi Proyek</h3>
                    <p class="text-xs text-slate-700 dark:text-slate-300 leading-relaxed whitespace-pre-line">
                        {{ $project->description ?: 'Belum ada deskripsi proyek.' }}
                    </p>
                </div>

                @if($project->has_tech_stack)
                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 border-b border-slate-100 dark:border-slate-800 pb-3">Environment &amp; Tech Stack</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="p-3.5 rounded-xl bg-blue-50/60 dark:bg-blue-950/30 border border-blue-200/70 dark:border-blue-800/50">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-blue-700 dark:text-blue-300">Bahasa Pemrograman</p>
                                <p class="text-xs font-semibold text-slate-800 dark:text-slate-100 mt-1">{{ $project->tech_languages ?: '-' }}</p>
                            </div>
                            <div class="p-3.5 rounded-xl bg-amber-50/60 dark:bg-amber-950/30 border border-amber-200/70 dark:border-amber-800/50">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-amber-700 dark:text-amber-300">Framework / Library</p>
                                <p class="text-xs font-semibold text-slate-800 dark:text-slate-100 mt-1">{{ $project->tech_frameworks ?: '-' }}</p>
                            </div>
                            <div class="p-3.5 rounded-xl bg-emerald-50/60 dark:bg-emerald-950/30 border border-emerald-200/70 dark:border-emerald-800/50">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-300">Database</p>
                                <p class="text-xs font-semibold text-slate-800 dark:text-slate-100 mt-1">{{ $project->tech_databases ?: '-' }}</p>
                            </div>
                            <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Tools &amp; Deployment</p>
                                <p class="text-xs font-semibold text-slate-800 dark:text-slate-100 mt-1">{{ $project->tech_tools ?: '-' }}</p>
                            </div>
                        </div>
                    </div>
                @endif

                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3">
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Anggota Tim ({{ $project->members->count() }})</h3>
                    </div>

                    <div class="space-y-2.5">
                        @foreach($project->members as $member)
                            <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-700/70 flex items-center justify-between gap-3">
                                <div class="min-w-0 flex items-center gap-3">
                                    <span class="w-9 h-9 rounded-xl {{ $member->member_role === 'leader' ? 'bg-orange-100 text-orange-700 dark:bg-orange-950/60 dark:text-orange-300' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700' }} text-xs font-bold flex items-center justify-center shrink-0">
                                        {{ $member->member_role === 'leader' ? 'K' : 'A' }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">
                                            {{ $member->student?->name ?? '-' }}
                                            @if($member->member_role === 'leader')
                                                <span class="ml-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-orange-50 text-orange-700 dark:bg-orange-950/50 dark:text-orange-300">Ketua</span>
                                            @endif
                                        </p>
                                        <p class="text-[11px] font-mono text-slate-500 dark:text-slate-400">
                                            {{ $member->student?->identifier ?? '-' }}
                                            @if($member->student?->entry_year)
                                                &middot; Angkatan {{ $member->student->entry_year }}
                                            @endif
                                        </p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    @if($member->individual_score !== null)
                                        <span class="px-2 py-1 rounded-lg bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300 text-[11px] font-bold tabular-nums">
                                            {{ number_format($member->individual_score, 1) }} ({{ $member->individual_grade }})
                                        </span>
                                    @endif
                                    @if($isManager)
                                        <form method="POST" action="{{ route('capstone.members.destroy', [$project, $member]) }}" onsubmit="return confirm('Hapus anggota ini dari tim?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="w-8 h-8 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40 flex items-center justify-center cursor-pointer" title="Hapus anggota">
                                                &times;
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if($isManager && $availableStudents->isNotEmpty())
                        <form method="POST" action="{{ route('capstone.members.store', $project) }}" class="pt-3 border-t border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row gap-2.5">
                            @csrf
                            <select name="student_id" required class="flex-1 h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                                <option value="">-- Tambah Mahasiswa ke Tim --</option>
                                @foreach($availableStudents as $st)
                                    <option value="{{ $st['id'] }}">{{ $st['label'] }}</option>
                                @endforeach
                            </select>
                            <select name="member_role" class="h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3 sm:w-32">
                                <option value="member">Anggota</option>
                                <option value="leader">Ketua</option>
                            </select>
                            <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shrink-0 cursor-pointer">
                                + Tambah
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            <div class="lg:col-span-5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
                <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 border-b border-slate-100 dark:border-slate-800 pb-3">
                    {{ $isManager ? 'Verifikasi & Pembimbing' : 'Validasi Project & Tech Stack' }}
                </h3>

                @if(! $project->is_legacy && $plottedLecturers->isNotEmpty())
                    @php
                        $validationsByUser = $project->validations->keyBy('validator_id');
                        $plottedDosenIds = $plottedLecturers->pluck('dosen_id')->all();
                        $approvedCount = $project->validations
                            ->whereIn('validator_id', $plottedDosenIds)
                            ->where('decision', \App\Models\CapstoneProjectValidation::DECISION_APPROVED)
                            ->count();
                        $totalPlotted = count($plottedDosenIds);
                        $managerValidations = $project->validations->whereNotIn('validator_id', $plottedDosenIds);
                    @endphp
                    <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/80 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">Checklist Validasi Dosen</p>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold tabular-nums border {{ $approvedCount >= $totalPlotted ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60' }}">
                                {{ $approvedCount }}/{{ $totalPlotted }} Disetujui
                            </span>
                        </div>
                        <ul class="space-y-2">
                            @foreach($plottedLecturers as $pl)
                                @php
                                    $v = $validationsByUser->get($pl->dosen_id);
                                    $vBadge = match ($v?->decision) {
                                        'approved' => ['label' => 'Disetujui', 'cls' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60'],
                                        'revision' => ['label' => 'Revisi', 'cls' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60'],
                                        'rejected' => ['label' => 'Ditolak', 'cls' => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60'],
                                        default => ['label' => 'Menunggu', 'cls' => 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700'],
                                    };
                                @endphp
                                <li class="p-2.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-700/80 space-y-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-xs font-semibold text-slate-800 dark:text-slate-100 truncate">{{ $pl->dosen?->name ?? '-' }}</span>
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold border {{ $vBadge['cls'] }} shrink-0">{{ $vBadge['label'] }}</span>
                                    </div>
                                    @if($v?->validated_at)
                                        <p class="text-[10px] text-slate-500 dark:text-slate-400">{{ $v->validated_at->translatedFormat('d M Y, H:i') }} WIB</p>
                                    @endif
                                    @if($v?->notes)
                                        <p class="text-[11px] text-slate-600 dark:text-slate-300 leading-relaxed">{{ $v->notes }}</p>
                                    @endif
                                </li>
                            @endforeach
                            @foreach($managerValidations as $mv)
                                @php
                                    $mvBadge = match ($mv->decision) {
                                        'approved' => ['label' => 'Disetujui', 'cls' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60'],
                                        'revision' => ['label' => 'Revisi', 'cls' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60'],
                                        'rejected' => ['label' => 'Ditolak', 'cls' => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60'],
                                        default => ['label' => 'Catatan', 'cls' => 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700'],
                                    };
                                @endphp
                                <li class="p-2.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-700/80 space-y-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-xs font-semibold text-slate-800 dark:text-slate-100 truncate">{{ $mv->validator?->name ?? 'Kaprodi/Admin' }} <span class="text-[10px] font-normal text-slate-400">(Pengelola)</span></span>
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold border {{ $mvBadge['cls'] }} shrink-0">{{ $mvBadge['label'] }}</span>
                                    </div>
                                    @if($mv->validated_at)
                                        <p class="text-[10px] text-slate-500 dark:text-slate-400">{{ $mv->validated_at->translatedFormat('d M Y, H:i') }} WIB</p>
                                    @endif
                                    @if($mv->notes)
                                        <p class="text-[11px] text-slate-600 dark:text-slate-300 leading-relaxed">{{ $mv->notes }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                        @if($approvedCount < $totalPlotted)
                            <p class="text-[11px] text-amber-800 dark:text-amber-300 leading-snug">
                                Project belum dapat berjalan sampai seluruh <strong>{{ $totalPlotted }} dosen Capstone</strong> yang diplot menyetujui.
                            </p>
                        @endif
                    </div>
                @endif

                @if($canValidateProject)
                    @php
                        $myValidation = $project->validations->firstWhere('validator_id', $user->id);
                        $hasChecklist = ! $project->is_legacy && $plottedLecturers->isNotEmpty();
                        $defaultDecisionStatus = match ($myValidation?->decision) {
                            \App\Models\CapstoneProjectValidation::DECISION_APPROVED => \App\Models\CapstoneProject::STATUS_ACTIVE,
                            \App\Models\CapstoneProjectValidation::DECISION_REVISION => \App\Models\CapstoneProject::STATUS_REVISION,
                            \App\Models\CapstoneProjectValidation::DECISION_REJECTED => \App\Models\CapstoneProject::STATUS_REJECTED,
                            default => \App\Models\CapstoneProject::STATUS_ACTIVE,
                        };
                    @endphp
                    <form method="POST" action="{{ route('capstone.projects.review', $project) }}" class="space-y-3.5"
                          @if(! $isManager) x-data="{ decision: @js(old('status', $defaultDecisionStatus)) }" @endif>
                        @csrf
                        @if($isManager)
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Keputusan Validasi / Status Proyek</label>
                                <select name="status" class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                                    @foreach(\App\Models\CapstoneProject::STATUSES as $k => $lbl)
                                        @php
                                            $optLabel = ($k === \App\Models\CapstoneProject::STATUS_ACTIVE && $hasChecklist)
                                                ? 'Setujui Project & Tech Stack (Aktif Berjalan)'
                                                : $lbl;
                                        @endphp
                                        <option value="{{ $k }}" @selected(old('status', $project->status) === $k)>{{ $optLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @if($hasChecklist)
                                @php
                                    $showPlottedIdStrings = $plottedLecturers->pluck('dosen_id')->map(fn ($id) => (string) (int) $id)->values()->all();
                                    $showValidationsByUser = $project->validations->keyBy('validator_id');
                                @endphp
                                <div
                                    x-data="{ ids: @js($showPlottedIdStrings), all: @js($showPlottedIdStrings) }"
                                    class="bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/80 rounded-xl p-3 space-y-2"
                                >
                                    <input type="hidden" name="validate_all_lecturers" value="0">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-xs font-semibold text-slate-700 dark:text-slate-200">Validasi Atas Nama Dosen Pembimbing</span>
                                        <button
                                            type="button"
                                            @click="ids = ids.length === all.length ? [] : [...all]"
                                            class="text-[11px] font-semibold text-orange-600 hover:text-orange-700 dark:text-orange-400 dark:hover:text-orange-300 cursor-pointer"
                                            x-text="ids.length === all.length ? 'Hapus Pilihan' : 'Pilih Semua'"
                                        ></button>
                                    </div>
                                    <div class="space-y-1.5">
                                        @foreach($plottedLecturers as $pl)
                                            @php
                                                $v = $showValidationsByUser->get($pl->dosen_id);
                                                $vBadge = match ($v?->decision) {
                                                    'approved' => ['label' => 'Disetujui', 'cls' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60'],
                                                    'revision' => ['label' => 'Revisi', 'cls' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60'],
                                                    'rejected' => ['label' => 'Ditolak', 'cls' => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60'],
                                                    default => ['label' => 'Menunggu', 'cls' => 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700'],
                                                };
                                            @endphp
                                            <label class="flex items-center justify-between gap-2 px-2.5 py-2 rounded-lg bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-700/70 cursor-pointer hover:border-orange-300 dark:hover:border-orange-700 transition-colors">
                                                <span class="inline-flex items-center gap-2 min-w-0">
                                                    <input
                                                        type="checkbox"
                                                        name="validator_ids[]"
                                                        value="{{ (int) $pl->dosen_id }}"
                                                        x-model="ids"
                                                        class="rounded border-slate-300 dark:border-slate-600 text-orange-600 focus:ring-orange-500 shrink-0"
                                                    >
                                                    <span class="text-xs font-medium text-slate-700 dark:text-slate-200 truncate">{{ $pl->dosen?->name ?? '-' }}</span>
                                                </span>
                                                <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold border {{ $vBadge['cls'] }} shrink-0">{{ $vBadge['label'] }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 leading-snug">
                                        Mencentang seluruh dosen pembimbing akan langsung mengaktifkan project saat disetujui.
                                    </p>
                                </div>
                            @endif
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Dosen Pembimbing</label>
                                <select name="supervisor_id" class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                                    <option value="">-- Pilih Dosen Pembimbing --</option>
                                    @foreach($supervisors as $sup)
                                        <option value="{{ $sup->id }}" @selected((int) $project->supervisor_id === (int) $sup->id)>{{ $sup->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-200 cursor-pointer">
                                <input type="checkbox" name="is_legacy" value="1" @checked($project->is_legacy) class="rounded border-slate-300 text-teal-600 focus:ring-teal-500">
                                <span>Tandai sebagai Data Lama (Semester &gt; 6)</span>
                            </label>
                        @else
                            @if($myValidation?->decision === \App\Models\CapstoneProjectValidation::DECISION_APPROVED)
                                <div class="p-3 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-[11px] text-emerald-800 dark:text-emerald-200">
                                    Anda sudah menyetujui project &amp; tech stack ini. Anda tetap dapat memperbarui catatan atau keputusan di bawah jika diperlukan.
                                </div>
                            @endif
                            <div class="space-y-1.5">
                                <span class="block text-xs font-semibold text-slate-700 dark:text-slate-200">Keputusan Validasi Anda</span>
                                <div class="grid grid-cols-3 gap-2">
                                    <label :class="decision === 'active' ? 'border-emerald-500 bg-emerald-50 text-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300 ring-2 ring-emerald-500/20' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:border-slate-300'"
                                           class="h-10 rounded-xl border text-xs font-semibold flex items-center justify-center cursor-pointer transition-all">
                                        <input type="radio" name="status" value="active" x-model="decision" class="sr-only">
                                        <span>Setujui</span>
                                    </label>
                                    <label :class="decision === 'revision' ? 'border-amber-500 bg-amber-50 text-amber-800 dark:bg-amber-950/40 dark:text-amber-300 ring-2 ring-amber-500/20' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:border-slate-300'"
                                           class="h-10 rounded-xl border text-xs font-semibold flex items-center justify-center cursor-pointer transition-all">
                                        <input type="radio" name="status" value="revision" x-model="decision" class="sr-only">
                                        <span>Minta Revisi</span>
                                    </label>
                                    <label :class="decision === 'rejected' ? 'border-rose-500 bg-rose-50 text-rose-800 dark:bg-rose-950/40 dark:text-rose-300 ring-2 ring-rose-500/20' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:border-slate-300'"
                                           class="h-10 rounded-xl border text-xs font-semibold flex items-center justify-center cursor-pointer transition-all">
                                        <input type="radio" name="status" value="rejected" x-model="decision" class="sr-only">
                                        <span>Tolak</span>
                                    </label>
                                </div>
                            </div>
                        @endif
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">
                                {{ $isManager ? 'Catatan Validasi / Tech Stack' : 'Catatan Anda (Opsional)' }}
                            </label>
                            <textarea name="review_notes" rows="3" placeholder="Berikan masukan kesesuaian judul atau environment tech stack..." class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 p-3">{{ old('review_notes', $isManager ? $project->review_notes : $myValidation?->notes) }}</textarea>
                        </div>
                        <button type="submit" class="w-full h-10 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">
                            {{ $isManager ? 'Simpan Verifikasi & Pembimbing' : ($myValidation ? 'Perbarui Validasi Anda' : 'Kirim Validasi Anda') }}
                        </button>
                    </form>

                    @if(! $hasChecklist && $project->reviewer)
                        <div class="pt-3 border-t border-slate-100 dark:border-slate-800 text-[11px] text-slate-500 dark:text-slate-400">
                            Terakhir divalidasi oleh <strong class="text-slate-700 dark:text-slate-200">{{ $project->reviewer->name }}</strong>
                            @if($project->reviewed_at)
                                pada {{ $project->reviewed_at->translatedFormat('d M Y, H:i') }} WIB
                            @endif
                        </div>
                    @endif
                @else
                    @if($project->is_legacy || $plottedLecturers->isEmpty())
                        <div class="space-y-3 text-xs">
                            <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-700/70">
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">Divalidasi oleh</p>
                                <p class="font-bold text-slate-800 dark:text-slate-100 mt-0.5">{{ $project->reviewer?->name ?? 'Menunggu validasi Dosen Capstone / Kaprodi' }}</p>
                                @if($project->reviewed_at)
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">{{ $project->reviewed_at->translatedFormat('d M Y, H:i') }} WIB</p>
                                @endif
                            </div>
                            @if($project->review_notes)
                                <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border-l-4 border-orange-500">
                                    <p class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">Catatan Validasi</p>
                                    <p class="text-slate-700 dark:text-slate-200 leading-relaxed whitespace-pre-line">{{ $project->review_notes }}</p>
                                </div>
                            @endif
                        </div>
                    @endif
                @endif
            </div>
        </section>

        {{-- Tab 2: Mentoring Logs --}}
        <section x-show="tab === 'logs'" x-cloak class="space-y-6">
            @if($isMember || $isManager)
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm">
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 mb-4">Tambah Log Bimbingan</h3>
                    <form method="POST" action="{{ route('capstone.logs.store', $project) }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Tanggal Bimbingan <span class="text-rose-600">*</span></label>
                            <input type="date" name="session_date" value="{{ old('session_date', now()->toDateString()) }}" required
                                   class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Sesi Pertemuan (Opsional)</label>
                            <select name="capstone_attendance_session_id" class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                                <option value="">-- Tidak ditautkan --</option>
                                @foreach($attendanceSessions as $attSes)
                                    <option value="{{ $attSes->id }}" @selected((string) old('capstone_attendance_session_id', request('session_id')) === (string) $attSes->id)>
                                        {{ $attSes->title }}{{ $attSes->session_date ? ' (' . $attSes->session_date->format('d/m') . ')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Milestone <span class="text-rose-600">*</span></label>
                            <select name="milestone" required class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                                @foreach(\App\Models\CapstoneProject::MILESTONES as $k => $lbl)
                                    <option value="{{ $k }}">{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Topik / Bahasan <span class="text-rose-600">*</span></label>
                            <input type="text" name="topic" required placeholder="Mis. Review ERD dan wireframe dashboard"
                                   class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                        </div>
                        <div class="sm:col-span-2 lg:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Progres / Hasil Bimbingan <span class="text-rose-600">*</span></label>
                            <textarea name="progress_notes" rows="2" required placeholder="Ringkas hasil diskusi dan progres tim..."
                                      class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 p-3"></textarea>
                        </div>
                        <div class="sm:col-span-2 lg:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Rencana Selanjutnya</label>
                            <textarea name="next_plan" rows="2" placeholder="Target pengerjaan sampai sesi berikutnya..."
                                      class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 p-3"></textarea>
                        </div>
                        <div class="sm:col-span-2 lg:col-span-3">
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Link Bukti / Dokumen (Opsional)</label>
                            <input type="url" name="attachment_url" placeholder="https://drive.google.com/..."
                                   class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                        </div>
                        <div class="flex items-end">
                            <button type="submit" class="w-full h-10 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">
                                Simpan Log Bimbingan
                            </button>
                        </div>
                    </form>
                </div>
            @endif

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-5 py-4 sm:px-6 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Riwayat Bimbingan ({{ $project->mentoringLogs->count() }})</h3>
                </div>
                @if($project->mentoringLogs->isEmpty())
                    <p class="p-8 text-center text-xs text-slate-500 dark:text-slate-400">Belum ada catatan log bimbingan pada tim ini.</p>
                @else
                    <div class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($project->mentoringLogs as $log)
                            @php $lb = $log->status_badge; @endphp
                            <div class="p-5 sm:px-6 space-y-3">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            @if($log->attendanceSession)
                                                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-blue-50 text-blue-800 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60">{{ $log->attendanceSession->title }}</span>
                                            @endif
                                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-teal-50 text-teal-700 border border-teal-200 dark:bg-teal-950/40 dark:text-teal-300 dark:border-teal-800/60">{{ $log->milestone_label }}</span>
                                            <span class="text-xs font-bold text-slate-800 dark:text-slate-100">{{ $log->topic }}</span>
                                        </div>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                                            {{ $log->session_date->translatedFormat('d M Y') }} &middot; Dicatat oleh {{ $log->submitter?->name ?? '-' }}
                                        </p>
                                    </div>
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60 shrink-0">
                                        Tercatat
                                    </span>
                                </div>
                                <p class="text-xs text-slate-700 dark:text-slate-300 leading-relaxed whitespace-pre-line">{{ $log->progress_notes }}</p>
                                @if($log->next_plan)
                                    <p class="text-xs text-slate-600 dark:text-slate-400"><strong>Rencana selanjutnya:</strong> {{ $log->next_plan }}</p>
                                @endif
                                @if($log->attachment_url)
                                    <a href="{{ $log->attachment_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 dark:text-blue-400 hover:underline">
                                        Buka Bukti / Lampiran &nearr;
                                    </a>
                                @endif
                                @if($log->supervisor_feedback)
                                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 border-l-4 border-emerald-500 text-xs text-slate-700 dark:text-slate-200">
                                        <p class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400 mb-0.5">Umpan Balik Pembimbing ({{ $log->reviewer?->name ?? '-' }})</p>
                                        <p>{{ $log->supervisor_feedback }}</p>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        {{-- Tab 3: Deliverables & Evaluation --}}
        <section x-show="tab === 'evaluation'" x-cloak class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
                <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 border-b border-slate-100 dark:border-slate-800 pb-3">Tautan Luaran Proyek</h3>

                @if($isMember || $isManager)
                    <form method="POST" action="{{ route('capstone.projects.deliverables', $project) }}" class="space-y-3.5">
                        @csrf
                        @method('PUT')
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Proposal</label>
                            <input type="url" name="proposal_url" value="{{ old('proposal_url', $project->proposal_url) }}" placeholder="https://..."
                                   class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Repository / Source Code</label>
                            <input type="url" name="repo_url" value="{{ old('repo_url', $project->repo_url) }}" placeholder="https://github.com/..."
                                   class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Prototype / Aplikasi Demo</label>
                            <input type="url" name="prototype_url" value="{{ old('prototype_url', $project->prototype_url) }}" placeholder="https://..."
                                   class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Laporan Akhir</label>
                            <input type="url" name="final_report_url" value="{{ old('final_report_url', $project->final_report_url) }}" placeholder="https://..."
                                   class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                        </div>
                        @if($isManager)
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Tanggal Presentasi / Demo</label>
                                <input type="date" name="presentation_date" value="{{ old('presentation_date', $project->presentation_date?->toDateString()) }}"
                                       class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                            </div>
                        @endif
                        <button type="submit" class="w-full h-10 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold cursor-pointer">
                            Simpan Tautan Luaran
                        </button>
                    </form>
                @else
                    <div class="space-y-2.5 text-xs">
                        @foreach([
                            'Proposal' => $project->proposal_url,
                            'Repository / Source Code' => $project->repo_url,
                            'Prototype / Demo' => $project->prototype_url,
                            'Laporan Akhir' => $project->final_report_url,
                        ] as $label => $url)
                            <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-700/70 flex items-center justify-between gap-2">
                                <span class="font-semibold text-slate-700 dark:text-slate-200">{{ $label }}</span>
                                @if($url)
                                    <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="text-blue-600 dark:text-blue-400 font-semibold hover:underline">Buka &nearr;</a>
                                @else
                                    <span class="text-slate-400">Belum ada</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="lg:col-span-7 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
                <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 border-b border-slate-100 dark:border-slate-800 pb-3">Penilaian Capstone Project</h3>

                @if($canReview)
                    <form method="POST" action="{{ route('capstone.projects.evaluate', $project) }}" class="space-y-4">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Nilai Akhir Tim (0–100)</label>
                                <input type="number" name="final_score" value="{{ old('final_score', $project->final_score) }}" step="0.01" min="0" max="100"
                                       class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3 tabular-nums">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Tanggal Presentasi / Demo</label>
                                <input type="date" name="presentation_date" value="{{ old('presentation_date', $project->presentation_date?->toDateString()) }}"
                                       class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                            </div>
                        </div>

                        <div class="space-y-2">
                            <p class="text-xs font-semibold text-slate-700 dark:text-slate-200">Nilai Individu per Anggota</p>
                            @foreach($project->members as $member)
                                <div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-700/70">
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">{{ $member->student?->name ?? '-' }}</p>
                                        <p class="text-[11px] font-mono text-slate-500 dark:text-slate-400">{{ $member->student?->identifier ?? '-' }}</p>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <input type="number" name="member_scores[{{ $member->id }}]" value="{{ old('member_scores.' . $member->id, $member->individual_score) }}"
                                               step="0.01" min="0" max="100" placeholder="0–100"
                                               class="w-24 h-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-center text-slate-800 dark:text-slate-100 tabular-nums">
                                        @if($member->individual_grade)
                                            <span class="w-8 text-center text-xs font-bold text-emerald-600 dark:text-emerald-400">{{ $member->individual_grade }}</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Catatan Evaluasi</label>
                            <textarea name="evaluation_notes" rows="3" class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 p-3">{{ old('evaluation_notes', $project->evaluation_notes) }}</textarea>
                        </div>

                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 dark:text-slate-200 cursor-pointer">
                            <input type="checkbox" name="mark_completed" value="1" @checked($project->status === 'completed') class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            <span>Tandai proyek Capstone sebagai <strong>Selesai</strong></span>
                        </label>

                        <button type="submit" class="w-full h-10 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">
                            Simpan Penilaian
                        </button>
                    </form>
                @else
                    <div class="space-y-4 text-xs">
                        <div class="p-4 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-700/70 flex items-center justify-between">
                            <div>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">Nilai Akhir Tim</p>
                                <p class="text-xl font-extrabold text-emerald-600 dark:text-emerald-400 tabular-nums mt-0.5">
                                    {{ $project->final_score !== null ? number_format($project->final_score, 2) . ' (' . $project->final_grade . ')' : 'Belum dinilai' }}
                                </p>
                            </div>
                        </div>
                        @if($project->evaluation_notes)
                            <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border-l-4 border-emerald-500">
                                <p class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">Catatan Evaluasi</p>
                                <p class="text-slate-700 dark:text-slate-200 leading-relaxed whitespace-pre-line">{{ $project->evaluation_notes }}</p>
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </section>
    </div>
</x-app-layout>

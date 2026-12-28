<x-app-layout>
    <x-slot name="header">
        <div class="w-full flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <x-breadcrumb :items="[
                    ['label' => 'Portal Modul', 'route' => route('portal.index')],
                    ['label' => 'Bimbingan Capstone Project', 'route' => route('capstone.index')],
                    ['label' => 'Penilaian Capstone', 'route' => null],
                ]" />
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight mt-1">
                    Penilaian Capstone
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    @if($isMahasiswa)
                        Pantau nilai akhir tim, nilai individu anggota, jadwal presentasi, dan catatan evaluasi dari dosen.
                    @else
                        Berikan nilai akhir tim, nilai individu anggota, dan catatan evaluasi sambil meninjau tautan luaran kelompok.
                    @endif
                </p>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6 pb-12">
        @if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 flex items-center gap-3">
                <span class="w-8 h-8 rounded-full bg-emerald-100 dark:bg-emerald-900/60 text-emerald-700 dark:text-emerald-300 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                </span>
                <p class="text-xs sm:text-sm font-semibold text-emerald-800 dark:text-emerald-200">{{ session('success') }}</p>
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 space-y-1">
                <p class="text-xs font-bold text-rose-800 dark:text-rose-200">Mohon periksa kembali isian:</p>
                <ul class="list-disc list-inside text-xs text-rose-700 dark:text-rose-300 space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Dosen / Kaprodi Filter & Summary Strip --}}
        @if(! $isMahasiswa)
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <form method="GET" action="{{ route('capstone.evaluations.index') }}" class="px-5 py-3.5 bg-slate-50/60 dark:bg-slate-800/40 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center gap-3">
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
                                <a href="{{ route('capstone.evaluations.index', array_filter(['period_id' => $periodFilter, 'search' => $search, 'project_id' => $sum['id']])) }}"
                                   class="w-56 p-3 rounded-xl border transition-colors shrink-0 {{ $isActiveSum ? 'border-orange-400 bg-orange-50/60 dark:border-orange-600 dark:bg-orange-950/30 ring-2 ring-orange-500/15' : 'border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 hover:border-orange-300 dark:hover:border-orange-700' }}">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">{{ $sum['team_name'] }}</p>
                                        @if($sum['final_grade'])
                                            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800/60 shrink-0">
                                                {{ $sum['final_grade'] }}
                                            </span>
                                        @else
                                            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60 shrink-0">
                                                Menunggu
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate mt-0.5">{{ $sum['title'] }}</p>
                                    <div class="mt-2 flex items-center justify-between text-[10px] text-slate-500 dark:text-slate-400 tabular-nums">
                                        <span>{{ $sum['final_score'] !== null ? number_format($sum['final_score'], 1) : 'Belum dinilai' }}</span>
                                        <span>{{ $sum['filled_count'] }}/4 Luaran</span>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </section>
        @endif

        @if(! $selectedProject)
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-10 text-center space-y-3 shadow-sm">
                <p class="text-sm font-bold text-slate-800 dark:text-slate-100">Belum Ada Proyek Capstone</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 max-w-md mx-auto">
                    @if($isMahasiswa)
                        Pastikan proyek kelompok Anda sudah diinput melalui menu <strong>Kelompok Capstone</strong> untuk melihat hasil penilaian.
                    @else
                        Belum ada proyek Capstone yang sesuai filter periode ini.
                    @endif
                </p>
                @if($isMahasiswa)
                    <a href="{{ route('capstone.groups.index') }}" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold inline-flex items-center gap-1.5 shadow-sm">
                        <span>Buka Kelompok Capstone</span>
                    </a>
                @endif
            </section>
        @else
            {{-- Project Identity Header --}}
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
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
                        Dosen Pembimbing:
                        <strong class="text-slate-700 dark:text-slate-200">
                            {{ $selectedProject->supervisor?->name ?: ($plottedLecturers->isNotEmpty() ? $plottedLecturers->pluck('dosen.name')->filter()->implode(', ') : 'Belum ditetapkan') }}
                        </strong>
                    </p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <a href="{{ route('capstone.deliverables.index', $isMahasiswa ? [] : ['project_id' => $selectedProject->id]) }}"
                       class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors whitespace-nowrap">
                        <svg class="w-4 h-4 text-slate-500 dark:text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
                        <span>Lihat Luaran</span>
                    </a>
                </div>
            </section>

            {{-- Main 2-Column Content --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                {{-- Left Column: Evaluation / Grading --}}
                <div class="lg:col-span-7 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
                    <div class="flex items-center justify-between gap-2 border-b border-slate-100 dark:border-slate-800 pb-3">
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">
                            Penilaian Capstone Project
                        </h3>
                        @if($selectedProject->final_grade)
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60 tabular-nums">
                                {{ number_format($selectedProject->final_score, 1) }} ({{ $selectedProject->final_grade }})
                            </span>
                        @endif
                    </div>

                    @if($canReview)
                        <form method="POST" action="{{ route('capstone.projects.evaluate', $selectedProject) }}" class="space-y-4">
                            @csrf
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Nilai Akhir Tim (0–100)</label>
                                    <input type="number" name="final_score" value="{{ old('final_score', $selectedProject->final_score) }}" step="0.01" min="0" max="100"
                                           class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3 tabular-nums">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Tanggal Presentasi / Demo</label>
                                    <input type="date" name="presentation_date" value="{{ old('presentation_date', $selectedProject->presentation_date?->toDateString()) }}"
                                           class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                                </div>
                            </div>

                            <div class="space-y-2">
                                <p class="text-xs font-semibold text-slate-700 dark:text-slate-200">Nilai Individu per Anggota</p>
                                @foreach($selectedProject->members as $member)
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
                                <textarea name="evaluation_notes" rows="3" class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 p-3">{{ old('evaluation_notes', $selectedProject->evaluation_notes) }}</textarea>
                            </div>

                            <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 dark:text-slate-200 cursor-pointer">
                                <input type="checkbox" name="mark_completed" value="1" @checked($selectedProject->status === 'completed') class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                <span>Tandai proyek Capstone sebagai <strong>Selesai</strong></span>
                            </label>

                            <button type="submit" class="w-full h-10 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer transition-colors">
                                Simpan Penilaian
                            </button>
                        </form>
                    @else
                        <div class="space-y-4 text-xs">
                            <div class="p-4 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-700/70 flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Nilai Akhir Tim</p>
                                    <p class="text-xl font-extrabold text-emerald-600 dark:text-emerald-400 tabular-nums mt-0.5">
                                        {{ $selectedProject->final_score !== null ? number_format($selectedProject->final_score, 2) . ' (' . $selectedProject->final_grade . ')' : 'Belum dinilai' }}
                                    </p>
                                </div>
                                @if($selectedProject->presentation_date)
                                    <div class="text-right">
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Jadwal Presentasi</p>
                                        <p class="text-xs font-bold text-slate-800 dark:text-slate-100 mt-0.5">
                                            {{ $selectedProject->presentation_date->locale('id')->translatedFormat('d M Y') }}
                                        </p>
                                    </div>
                                @endif
                            </div>

                            <div class="space-y-2">
                                <p class="text-xs font-semibold text-slate-700 dark:text-slate-200">Nilai Individu Anggota</p>
                                @foreach($selectedProject->members as $member)
                                    <div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-700/70">
                                        <div class="min-w-0">
                                            <p class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">
                                                {{ $member->student?->name ?? '-' }}
                                                @if((int) $member->student_id === (int) $user->id)
                                                    <span class="text-[10px] font-semibold text-orange-600 dark:text-orange-400">(Anda)</span>
                                                @endif
                                            </p>
                                            <p class="text-[11px] font-mono text-slate-500 dark:text-slate-400">{{ $member->student?->identifier ?? '-' }}</p>
                                        </div>
                                        <span class="text-xs font-bold tabular-nums {{ $member->individual_score !== null ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400' }}">
                                            {{ $member->individual_score !== null ? number_format($member->individual_score, 1) . ' (' . $member->individual_grade . ')' : 'Belum dinilai' }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>

                            @if($selectedProject->evaluation_notes)
                                <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border-l-4 border-emerald-500">
                                    <p class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">Catatan Evaluasi</p>
                                    <p class="text-slate-700 dark:text-slate-200 leading-relaxed whitespace-pre-line">{{ $selectedProject->evaluation_notes }}</p>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- Right Column: Quick Reference Links to Team Deliverables --}}
                <div class="lg:col-span-5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
                    <div class="flex items-center justify-between gap-2 border-b border-slate-100 dark:border-slate-800 pb-3">
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">
                            Tautan Luaran Tim
                        </h3>
                        <a href="{{ route('capstone.deliverables.index', $isMahasiswa ? [] : ['project_id' => $selectedProject->id]) }}"
                           class="text-[11px] font-semibold text-orange-600 dark:text-orange-400 hover:underline">
                            Kelola Luaran
                        </a>
                    </div>

                    <div class="space-y-2.5 text-xs">
                        @foreach([
                            'Proposal' => $selectedProject->proposal_url,
                            'Repository / Source Code' => $selectedProject->repo_url,
                            'Prototype / Aplikasi Demo' => $selectedProject->prototype_url,
                            'Laporan Akhir' => $selectedProject->final_report_url,
                        ] as $label => $url)
                            <div class="p-3 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-700/70 flex items-center justify-between gap-2">
                                <span class="font-semibold text-slate-700 dark:text-slate-200">{{ $label }}</span>
                                @if($url)
                                    <a href="{{ $url }}" target="_blank" rel="noopener noreferrer"
                                       class="h-7 px-2.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 dark:bg-blue-950/40 dark:hover:bg-blue-900/50 dark:text-blue-300 border border-blue-200 dark:border-blue-800/60 text-[11px] font-semibold inline-flex items-center gap-1 shrink-0 transition-colors">
                                        <span>Buka</span>
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 3h7v7m0-7L10 14" /></svg>
                                    </a>
                                @else
                                    <span class="text-slate-400 shrink-0">Belum ada</span>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <p class="text-[11px] text-slate-500 dark:text-slate-400 leading-relaxed">
                        Periksa setiap tautan luaran di atas sebagai dasar penilaian akhir tim dan nilai individu masing-masing anggota.
                    </p>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>

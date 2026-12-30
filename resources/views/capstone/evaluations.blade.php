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
                        Pantau hasil penilaian rubrik UTS (40%), UAS (55%), dan Absensi (5%) per mata kuliah secara individu beserta catatan dosen pengampu.
                    @elseif($isDosen && ! empty($visibleCourses))
                        Penilaian rubrik mata kuliah <strong>{{ reset($visibleCourses) }}</strong> untuk UTS (40%), UAS (55%), dan Absensi (5%) secara individu per anggota.
                    @elseif($isDosen)
                        Halaman penilaian rubrik UTS (40%), UAS (55%), dan Absensi (5%) berdasarkan mata kuliah pengampu Anda.
                    @else
                        Penilaian rubrik per mata kuliah (Capstone Project, APSI Lanjut, Workshop Pemrograman) untuk UTS (40%), UAS (55%), dan Absensi (5%) secara individu per anggota.
                    @endif
                </p>
            </div>

            @if(! $isMahasiswa && ! empty($visibleCourses))
                @php
                    $exportBaseParams = array_filter([
                        'period_id' => $periodFilter,
                        'search' => $search,
                    ]);
                @endphp
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    @if($isDosen)
                        @php $dosenCourseKey = array_key_first($visibleCourses); @endphp
                        <a href="{{ route('capstone.evaluations.export-excel', array_merge($exportBaseParams, ['course' => $dosenCourseKey])) }}"
                           class="h-10 px-3.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:hover:bg-emerald-900/50 dark:text-emerald-300 dark:border-emerald-800/60 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors whitespace-nowrap">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                            <span>Export Excel</span>
                        </a>
                        <a href="{{ route('capstone.evaluations.export-pdf', array_merge($exportBaseParams, ['course' => $dosenCourseKey])) }}"
                           class="h-10 px-3.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 dark:text-rose-300 dark:border-rose-800/60 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors whitespace-nowrap">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
                            <span>Cetak PDF</span>
                        </a>
                    @else
                        {{-- Dropdown Export Excel for Kaprodi/Admin --}}
                        <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                            <button type="button" @click="open = !open"
                                    class="h-10 px-3.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:hover:bg-emerald-900/50 dark:text-emerald-300 dark:border-emerald-800/60 text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer transition-colors whitespace-nowrap">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                <span>Export Excel</span>
                                <svg class="w-3.5 h-3.5 shrink-0 opacity-75" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                            </button>
                            <div x-show="open" x-transition x-cloak
                                 class="absolute right-0 mt-1.5 w-56 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 shadow-lg py-1.5 z-30 text-xs">
                                <a href="{{ route('capstone.evaluations.export-excel', array_merge($exportBaseParams, ['course' => 'all'])) }}"
                                   class="block px-3.5 py-2 font-bold text-emerald-700 dark:text-emerald-300 hover:bg-slate-50 dark:hover:bg-slate-800">
                                    Gabungan 3 Mata Kuliah
                                </a>
                                <div class="my-1 border-t border-slate-100 dark:border-slate-800"></div>
                                @foreach($courses as $cKey => $cLabel)
                                    <a href="{{ route('capstone.evaluations.export-excel', array_merge($exportBaseParams, ['course' => $cKey])) }}"
                                       class="block px-3.5 py-2 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800">
                                        {{ $cLabel }}
                                    </a>
                                @endforeach
                            </div>
                        </div>

                        {{-- Dropdown Cetak PDF for Kaprodi/Admin --}}
                        <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                            <button type="button" @click="open = !open"
                                    class="h-10 px-3.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 dark:text-rose-300 dark:border-rose-800/60 text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer transition-colors whitespace-nowrap">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
                                <span>Cetak PDF</span>
                                <svg class="w-3.5 h-3.5 shrink-0 opacity-75" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                            </button>
                            <div x-show="open" x-transition x-cloak
                                 class="absolute right-0 mt-1.5 w-56 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 shadow-lg py-1.5 z-30 text-xs">
                                <a href="{{ route('capstone.evaluations.export-pdf', array_merge($exportBaseParams, ['course' => 'all'])) }}"
                                   class="block px-3.5 py-2 font-bold text-rose-700 dark:text-rose-300 hover:bg-slate-50 dark:hover:bg-slate-800">
                                    Gabungan 3 Mata Kuliah
                                </a>
                                <div class="my-1 border-t border-slate-100 dark:border-slate-800"></div>
                                @foreach($courses as $cKey => $cLabel)
                                    <a href="{{ route('capstone.evaluations.export-pdf', array_merge($exportBaseParams, ['course' => $cKey])) }}"
                                       class="block px-3.5 py-2 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800">
                                        {{ $cLabel }}
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            @endif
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
                    <input type="hidden" name="course" value="{{ $activeCourse }}">
                    <input type="hidden" name="stage" value="{{ $activeStage }}">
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
                                <a href="{{ route('capstone.evaluations.index', array_filter(['period_id' => $periodFilter, 'search' => $search, 'project_id' => $sum['id'], 'course' => $activeCourse, 'stage' => $activeStage])) }}"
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
                                    @if(! empty($sum['eligibility']))
                                        @php
                                            $sElig = $sum['eligibility'];
                                            $sEligCls = match ($sElig['badge']['type']) {
                                                'emerald' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60',
                                                'blue' => 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60',
                                                'amber' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
                                                default => 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
                                            };
                                        @endphp
                                        <span class="mt-1.5 inline-flex items-center px-1.5 py-0.5 rounded-full text-[9px] font-bold border {{ $sEligCls }}">
                                            {{ $sElig['badge']['label'] }}
                                        </span>
                                    @endif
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
                        @php
                            $projBadge = $selectedProject->status_badge;
                            $elig = $selectedEligibility ?? $selectedProject->mentoringEligibility(0);
                            $eligCls = match ($elig['badge']['type']) {
                                'emerald' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60',
                                'blue' => 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60',
                                'amber' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
                                default => 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
                            };
                        @endphp
                        <x-status-badge :type="$projBadge['type']" :label="$projBadge['label']" />
                        <span title="Pra-UTS {{ $elig['pre_uts_count'] }}/{{ $elig['min_pre_uts'] }} · Pasca-UTS {{ $elig['post_uts_count'] }}/{{ $elig['min_post_uts'] }}"
                              class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $eligCls }}">
                            {{ $elig['badge']['label'] }}
                        </span>
                    </div>
                    <h2 class="text-base sm:text-lg font-bold text-slate-800 dark:text-slate-100 leading-snug">
                        {{ $selectedProject->title }}
                    </h2>
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500 dark:text-slate-400">
                        <span>Anggota: <strong class="text-slate-700 dark:text-slate-200">{{ $selectedProject->members->count() }} mahasiswa</strong></span>
                        <span class="tabular-nums">Bimbingan: <strong class="text-slate-700 dark:text-slate-200">Pra-UTS {{ $elig['pre_uts_count'] }}/{{ $elig['min_pre_uts'] }} · Pasca-UTS {{ $elig['post_uts_count'] }}/{{ $elig['min_post_uts'] }}</strong></span>
                        @if($selectedProject->presentation_date)
                            <span>Presentasi: <strong class="text-slate-700 dark:text-slate-200">{{ $selectedProject->presentation_date->locale('id')->translatedFormat('d M Y') }}</strong></span>
                        @endif
                        @if($selectedProject->final_score !== null)
                            <span>Rata-rata Proyek: <strong class="text-emerald-600 dark:text-emerald-400 tabular-nums">{{ number_format($selectedProject->final_score, 2) }} ({{ $selectedProject->final_grade }})</strong></span>
                        @endif
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <a href="{{ route('capstone.deliverables.index', $isMahasiswa ? [] : ['project_id' => $selectedProject->id]) }}"
                       class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors whitespace-nowrap">
                        <svg class="w-4 h-4 text-slate-500 dark:text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
                        <span>Lihat Luaran</span>
                    </a>
                </div>
            </section>

            {{-- Dosen unassigned state: hide all courses and rubrics --}}
            @if($activeStage === 'uas' && ! $elig['uas_eligible'] && ! $elig['is_legacy'])
                <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 flex items-start gap-3">
                    <svg class="w-5 h-5 text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" /></svg>
                    <p class="text-xs text-amber-800 dark:text-amber-200 leading-relaxed">
                        <strong>Peringatan Syarat UAS (Pedoman Bab V.A):</strong> Kelompok ini belum memenuhi syarat minimal bimbingan (saat ini <strong>Pra-UTS {{ $elig['pre_uts_count'] }}/{{ $elig['min_pre_uts'] }}</strong> dan <strong>Pasca-UTS {{ $elig['post_uts_count'] }}/{{ $elig['min_post_uts'] }}</strong>). Kekurangan: <strong>{{ $elig['uas_remaining'] }} bimbingan</strong>. Penilaian tetap dapat dibuka sebagai informasi/evaluasi.
                    </p>
                </div>
            @endif

            @if($isDosen && empty($visibleCourses))
                <section class="bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 rounded-2xl p-6 flex items-start gap-3.5 shadow-sm">
                    <span class="w-10 h-10 rounded-xl bg-amber-100 dark:bg-amber-900/60 text-amber-700 dark:text-amber-300 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" /></svg>
                    </span>
                    <div class="space-y-1">
                        <h3 class="text-sm font-bold text-amber-900 dark:text-amber-100">Mata Kuliah Pengampu Belum Ditetapkan</h3>
                        <p class="text-xs text-amber-800 dark:text-amber-200 leading-relaxed">
                            Akun Anda belum ditetapkan ke mata kuliah pengampu pada menu <strong>Plot Dosen Capstone</strong>. Silakan hubungi Kaprodi untuk menetapkan mata kuliah yang Anda ampu agar formulir penilaian tampil di halaman ini.
                        </p>
                    </div>
                </section>
            @else
                @php $showAllCourses = count($visibleCourses) > 1; @endphp

                {{-- Course Selector Cards (3 cols for Kaprodi/Mahasiswa, single wide card for plotted Dosen) --}}
                <section class="{{ $showAllCourses ? 'grid grid-cols-1 md:grid-cols-3 gap-3.5' : 'block' }}">
                    @foreach($visibleCourses as $cKey => $cLabel)
                        @php
                            $isSelectedCourse = $activeStage !== 'recap' && $activeCourse === $cKey;
                            $lecturers = $courseLecturerMap[$cKey] ?? [];
                            $comp = $courseCompletion[$cKey] ?? ['uts' => 0, 'uas' => 0, 'total_members' => 0];
                            $isMyCourse = $isDosen && $assignedCourseKey === $cKey;
                        @endphp
                        <a href="{{ route('capstone.evaluations.index', array_filter(['period_id' => $periodFilter, 'search' => $search, 'project_id' => $selectedProject->id, 'course' => $cKey, 'stage' => $activeStage === 'recap' ? 'uts' : $activeStage])) }}"
                           class="p-4 rounded-2xl border transition-all flex {{ $showAllCourses ? 'flex-col justify-between gap-3' : 'flex-col sm:flex-row sm:items-center justify-between gap-3' }} {{ $isSelectedCourse ? 'bg-orange-50/70 dark:bg-orange-950/30 border-orange-400 dark:border-orange-600 ring-2 ring-orange-500/15 shadow-sm' : 'bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-800 hover:border-orange-300 dark:hover:border-orange-700 shadow-sm' }}">
                            <div class="space-y-1">
                                <div class="flex items-center {{ $showAllCourses ? 'justify-between' : '' }} gap-2">
                                    <span class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ $cLabel }}</span>
                                    @if($isMyCourse)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-orange-600 text-white shrink-0">MK Anda</span>
                                    @elseif($isManager)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-blue-50 text-blue-700 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60 shrink-0">Kelola</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600 border border-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700 shrink-0">Lihat</span>
                                    @endif
                                </div>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">
                                    Pengampu: <strong class="text-slate-700 dark:text-slate-200">{{ ! empty($lecturers) ? implode(', ', $lecturers) : 'Belum ditetapkan' }}</strong>
                                </p>
                            </div>
                            <div class="flex items-center gap-2 text-[11px] tabular-nums shrink-0">
                                <span class="px-2 py-0.5 rounded-lg border font-semibold {{ $comp['total_members'] > 0 && $comp['uts'] >= $comp['total_members'] ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-slate-50 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700' }}">
                                    UTS {{ $comp['uts'] }}/{{ $comp['total_members'] }}
                                </span>
                                <span class="px-2 py-0.5 rounded-lg border font-semibold {{ $comp['total_members'] > 0 && $comp['uas'] >= $comp['total_members'] ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-slate-50 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700' }}">
                                    UAS {{ $comp['uas'] }}/{{ $comp['total_members'] }}
                                </span>
                            </div>
                        </a>
                    @endforeach
                </section>

            {{-- Stage Sub-Tabs + Quick Deliverable Links --}}
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div class="inline-flex flex-wrap items-center gap-1.5 p-1.5 rounded-2xl bg-slate-100 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 w-fit">
                    @foreach([
                        'uts' => 'UTS (40%)',
                        'uas' => 'UAS (55%)',
                        'recap' => 'Rekap Nilai (40/55/5)',
                        'peer_review' => $isMahasiswa ? 'Peer Review Tim' : 'Peer Review (Rahasia)',
                    ] as $stKey => $stLabel)
                        <a href="{{ route('capstone.evaluations.index', array_filter(['period_id' => $periodFilter, 'search' => $search, 'project_id' => $selectedProject->id, 'course' => $activeCourse, 'stage' => $stKey])) }}"
                           class="h-9 px-3.5 rounded-xl text-xs font-semibold inline-flex items-center transition-colors {{ $activeStage === $stKey ? 'bg-white dark:bg-slate-900 text-orange-600 dark:text-orange-400 shadow-sm border border-slate-200/80 dark:border-slate-700' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white' }}">
                            {{ $stLabel }}
                        </a>
                    @endforeach
                </div>

                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Luaran Tim:</span>
                    @foreach([
                        'Proposal' => $selectedProject->proposal_url,
                        'Repo' => $selectedProject->repo_url,
                        'Demo' => $selectedProject->prototype_url,
                        'Laporan' => $selectedProject->final_report_url,
                    ] as $lbl => $url)
                        @if($url)
                            <a href="{{ $url }}" target="_blank" rel="noopener noreferrer"
                               class="h-8 px-2.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 dark:bg-blue-950/40 dark:hover:bg-blue-900/50 dark:text-blue-300 border border-blue-200 dark:border-blue-800/60 text-[11px] font-semibold inline-flex items-center gap-1 transition-colors">
                                <span>{{ $lbl }}</span>
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 3h7v7m0-7L10 14" /></svg>
                            </a>
                        @else
                            <span class="h-8 px-2.5 rounded-lg bg-slate-100 text-slate-400 dark:bg-slate-800 dark:text-slate-500 border border-slate-200 dark:border-slate-700 text-[11px] font-medium inline-flex items-center">
                                {{ $lbl }}
                            </span>
                        @endif
                    @endforeach
                </div>
            </div>

            {{-- Main Content Area --}}
            @if($activeStage === 'peer_review')
                @php
                    $peerStage = in_array(request()->query('peer_stage'), ['uts', 'uas'], true) ? request()->query('peer_stage') : 'uts';
                @endphp
                @if($isMahasiswa)
                    @php
                        $teammates = $selectedProject->members->filter(fn ($m) => (int) $m->student_id !== (int) $user->id)->values();
                    @endphp
                    <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                        <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <h3 class="text-sm sm:text-base font-bold text-slate-800 dark:text-slate-100">Penilaian Sejawat (Peer Review)</h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Nilai kontribusi rekan satu tim Anda pada tahap UTS atau UAS (skala 1–5).</p>
                            </div>
                            <div class="inline-flex items-center gap-1 p-1 rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs">
                                @foreach(['uts' => 'UTS (40%)', 'uas' => 'UAS (55%)'] as $psKey => $psLbl)
                                    <a href="{{ route('capstone.evaluations.index', ['stage' => 'peer_review', 'peer_stage' => $psKey]) }}"
                                       class="h-8 px-3 rounded-lg inline-flex items-center font-semibold transition-colors {{ $peerStage === $psKey ? 'bg-white dark:bg-slate-900 text-orange-600 dark:text-orange-400 shadow-sm' : 'text-slate-600 dark:text-slate-300' }}">
                                        {{ $psLbl }}
                                    </a>
                                @endforeach
                            </div>
                        </div>

                        <div class="px-5 pt-4">
                            <div class="p-3.5 rounded-xl bg-blue-50/70 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-800/60 flex items-start gap-2.5 text-xs text-blue-800 dark:text-blue-200">
                                <svg class="w-4 h-4 shrink-0 mt-0.5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                                <span><strong>Bersifat Rahasia:</strong> Skor dan catatan yang Anda kirimkan <strong>tidak terlihat oleh rekan tim</strong> dan hanya dapat diakses oleh Dosen Pengampu &amp; Kaprodi sebagai bahan evaluasi kontribusi individu.</span>
                            </div>
                        </div>

                        @if($teammates->isEmpty())
                            <div class="p-8 text-center text-xs text-slate-500 dark:text-slate-400">
                                Tidak ada rekan tim lain pada kelompok Anda untuk dinilai.
                            </div>
                        @else
                            <form method="POST" action="{{ route('capstone.projects.peer-review', $selectedProject) }}" class="p-5 space-y-4">
                                @csrf
                                <input type="hidden" name="stage" value="{{ $peerStage }}">

                                <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
                                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                                        <thead class="bg-slate-50/70 dark:bg-slate-800/50 text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                                            <tr>
                                                <th class="px-4 py-3 text-left min-w-[180px]">Rekan Tim</th>
                                                <th class="px-4 py-3 text-center min-w-[240px]">Skor Kontribusi (1–5)</th>
                                                <th class="px-4 py-3 text-left min-w-[220px]">Catatan Singkat (Opsional)</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                            @foreach($teammates as $tm)
                                                @php $prev = $myPeerReviews[$peerStage][$tm->id] ?? null; @endphp
                                                <tr class="align-middle" x-data="{ val: {{ (int) old("reviews.{$tm->id}.score", $prev?->score ?? 0) }} }">
                                                    <td class="px-4 py-3">
                                                        <p class="font-bold text-slate-800 dark:text-slate-100">{{ $tm->student?->name ?? '-' }}</p>
                                                        <p class="text-[11px] font-mono text-slate-500 dark:text-slate-400">{{ $tm->student?->identifier ?? '-' }}</p>
                                                    </td>
                                                    <td class="px-4 py-3 text-center">
                                                        <div class="inline-flex items-center gap-1 p-1 rounded-xl bg-slate-100/80 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                                                            @foreach([1, 2, 3, 4, 5] as $lv)
                                                                <label @click="val = {{ $lv }}"
                                                                       title="{{ $lv }} — {{ \App\Models\CapstonePeerReview::SCORE_LABELS[$lv] }}"
                                                                       :class="val === {{ $lv }}
                                                                           ? '{{ $lv >= 4 ? 'bg-emerald-600 text-white shadow-sm' : ($lv === 3 ? 'bg-blue-600 text-white shadow-sm' : ($lv === 2 ? 'bg-amber-500 text-white shadow-sm' : 'bg-rose-600 text-white shadow-sm')) }}'
                                                                           : 'text-slate-600 dark:text-slate-300 hover:bg-white dark:hover:bg-slate-700'"
                                                                       class="w-8 h-8 rounded-lg text-xs font-extrabold inline-flex items-center justify-center cursor-pointer transition-all select-none">
                                                                    <input type="radio" name="reviews[{{ $tm->id }}][score]" value="{{ $lv }}" x-model.number="val" required class="sr-only">
                                                                    <span>{{ $lv }}</span>
                                                                </label>
                                                            @endforeach
                                                        </div>
                                                    </td>
                                                    <td class="px-4 py-3">
                                                        <input type="text" name="reviews[{{ $tm->id }}][comment]" value="{{ old("reviews.{$tm->id}.comment", $prev?->comment) }}"
                                                               placeholder="Catatan kontribusi (rahasia)..."
                                                               class="w-full h-9 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>

                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1">
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                        Skala: 1 = Tidak Berkontribusi · 2 = Kurang · 3 = Cukup · 4 = Aktif · 5 = Sangat Aktif
                                    </p>
                                    <button type="submit" class="h-10 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer transition-colors">
                                        Kirim Peer Review {{ strtoupper($peerStage) }}
                                    </button>
                                </div>
                            </form>
                        @endif
                    </section>
                @else
                    {{-- Lecturer & Kaprodi Confidential Peer Review Summary --}}
                    <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                        <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800">
                            <h3 class="text-sm sm:text-base font-bold text-slate-800 dark:text-slate-100">Rekap Peer Review Tim (Rahasia)</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Hanya terlihat oleh Dosen Pengampu &amp; Kaprodi/Admin untuk memantau kontribusi dan mendeteksi <em>free-rider</em> (rata-rata &lt; 3,0 ditandai merah).</p>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                                <thead class="bg-slate-50/70 dark:bg-slate-800/50 text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                                    <tr>
                                        <th class="px-5 py-3 text-left min-w-[180px]">Mahasiswa</th>
                                        <th class="px-4 py-3 text-center min-w-[120px]">Rata-rata UTS</th>
                                        <th class="px-4 py-3 text-center min-w-[120px]">Rata-rata UAS</th>
                                        <th class="px-5 py-3 text-left min-w-[280px]">Catatan Rahasia dari Rekan Tim</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                    @forelse($selectedProject->members as $member)
                                        @php
                                            $utsPr = $peerReviewSummary['uts'][$member->id] ?? null;
                                            $uasPr = $peerReviewSummary['uas'][$member->id] ?? null;
                                            $allNotes = collect($utsPr['reviews'] ?? [])->concat($uasPr['reviews'] ?? []);
                                        @endphp
                                        <tr class="align-top hover:bg-slate-50/60 dark:hover:bg-slate-800/30">
                                            <td class="px-5 py-3.5 whitespace-nowrap">
                                                <p class="font-bold text-slate-800 dark:text-slate-100">{{ $member->student?->name ?? '-' }}</p>
                                                <p class="text-[11px] font-mono text-slate-500 dark:text-slate-400">{{ $member->student?->identifier ?? '-' }}</p>
                                            </td>
                                            @foreach([$utsPr, $uasPr] as $pr)
                                                <td class="px-4 py-3.5 text-center whitespace-nowrap tabular-nums">
                                                    @if($pr)
                                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $pr['is_flagged'] ? 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60' : ($pr['avg'] >= 4 ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60') }}">
                                                            {{ number_format($pr['avg'], 2) }} / 5
                                                        </span>
                                                        <p class="text-[10px] text-slate-500 dark:text-slate-400 mt-0.5">
                                                            {{ $pr['count'] }} penilai{{ $pr['is_flagged'] ? ' · Perlu Perhatian' : '' }}
                                                        </p>
                                                    @else
                                                        <span class="text-slate-400">-</span>
                                                    @endif
                                                </td>
                                            @endforeach
                                            <td class="px-5 py-3.5 space-y-1.5">
                                                @forelse($allNotes as $rev)
                                                    <div class="p-2 rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-700/70 text-[11px]">
                                                        <span class="font-bold text-slate-700 dark:text-slate-200">[{{ strtoupper($rev->stage) }}]</span>
                                                        <span class="text-slate-500 dark:text-slate-400">{{ $rev->reviewer?->student?->name ?? 'Rekan' }}:</span>
                                                        <span class="font-bold {{ $rev->score < 3 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400' }}">Skor {{ $rev->score }}/5</span>
                                                        @if($rev->comment)
                                                            <p class="text-slate-600 dark:text-slate-300 mt-0.5">{{ $rev->comment }}</p>
                                                        @endif
                                                    </div>
                                                @empty
                                                    <span class="text-slate-400">Belum ada penilaian sejawat.</span>
                                                @endforelse
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">Belum ada anggota terdaftar pada proyek ini.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </section>
                @endif
            @elseif($activeStage === 'recap')
                {{-- RECAP 40% UTS + 55% UAS + 5% ABSENSI --}}
                <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <h3 class="text-sm sm:text-base font-bold text-slate-800 dark:text-slate-100">Rekap Nilai Akhir Individu per Mata Kuliah</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Nilai Akhir tiap mata kuliah dihitung dari <strong>40% UTS + 55% UAS + 5% Absensi</strong>.</p>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-left text-xs">
                            <thead class="bg-slate-50/70 dark:bg-slate-800/50">
                                <tr>
                                    <th class="px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Mahasiswa</th>
                                    <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-center">Absensi (5%)</th>
                                    @foreach($visibleCourses as $cLabel)
                                        <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-center">{{ $cLabel }}</th>
                                    @endforeach
                                    @if($showAllCourses)
                                        <th class="px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-center">Rata-rata Akhir</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @forelse($selectedProject->members as $member)
                                    @php
                                        $recap = $memberRecaps[$member->id] ?? ['attendance' => ['present' => 0, 'total' => 0, 'score_100' => 0.0], 'courses' => [], 'overall_score' => null, 'overall_grade' => null];
                                        $attInfo = $recap['attendance'] ?? ['present' => 0, 'total' => 0, 'score_100' => 0.0];
                                        $isSelf = (int) $member->student_id === (int) $user->id;
                                    @endphp
                                    <tr class="{{ $isSelf ? 'bg-orange-50/40 dark:bg-orange-950/20' : 'hover:bg-slate-50/60 dark:hover:bg-slate-800/30' }}">
                                        <td class="px-5 py-3.5 whitespace-nowrap">
                                            <p class="font-bold text-slate-800 dark:text-slate-100">
                                                {{ $member->student?->name ?? '-' }}
                                                @if($isSelf)
                                                    <span class="ml-1 text-[10px] font-semibold text-orange-600 dark:text-orange-400">(Anda)</span>
                                                @endif
                                            </p>
                                            <p class="text-[11px] font-mono text-slate-500 dark:text-slate-400">{{ $member->student?->identifier ?? '-' }}</p>
                                        </td>
                                        <td class="px-4 py-3.5 text-center whitespace-nowrap tabular-nums">
                                            <p class="text-xs font-bold text-slate-800 dark:text-slate-100">{{ number_format((float) ($attInfo['score_100'] ?? 0), 1) }}</p>
                                            <p class="text-[10px] text-slate-500 dark:text-slate-400 mt-0.5">{{ $attInfo['present'] ?? 0 }}/{{ $attInfo['total'] ?? 0 }} sesi</p>
                                        </td>
                                        @foreach(array_keys($visibleCourses) as $cKey)
                                            @php $cRecap = $recap['courses'][$cKey] ?? ['uts' => null, 'uas' => null, 'score' => null, 'grade' => null, 'is_complete' => false]; @endphp
                                            <td class="px-4 py-3.5 text-center whitespace-nowrap tabular-nums">
                                                @if($cRecap['is_complete'])
                                                    <p class="text-sm font-extrabold text-emerald-600 dark:text-emerald-400">
                                                        {{ number_format($cRecap['score'], 2) }}
                                                        <span class="text-xs font-bold">({{ $cRecap['grade'] }})</span>
                                                    </p>
                                                @elseif(($cRecap['grade'] ?? null) === 'T')
                                                    <p class="text-xs font-semibold text-amber-600 dark:text-amber-400">T (Belum lengkap)</p>
                                                @else
                                                    <p class="text-xs font-semibold text-slate-400 dark:text-slate-500">Belum dinilai</p>
                                                @endif
                                                <p class="text-[10px] text-slate-500 dark:text-slate-400 mt-0.5">
                                                    UTS: {{ $cRecap['uts'] !== null ? number_format($cRecap['uts'], 1) : '-' }} · UAS: {{ $cRecap['uas'] !== null ? number_format($cRecap['uas'], 1) : '-' }}
                                                </p>
                                            </td>
                                        @endforeach
                                        @if($showAllCourses)
                                            <td class="px-5 py-3.5 text-center whitespace-nowrap tabular-nums">
                                                @if($recap['overall_score'] !== null)
                                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                                                        {{ number_format($recap['overall_score'], 2) }} ({{ $recap['overall_grade'] }})
                                                    </span>
                                                @else
                                                    <span class="text-slate-400 text-xs">-</span>
                                                @endif
                                            </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ count($visibleCourses) + ($showAllCourses ? 3 : 2) }}" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">
                                            Belum ada anggota terdaftar pada proyek ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($isManager)
                        <div class="px-5 py-4 bg-slate-50/60 dark:bg-slate-800/40 border-t border-slate-100 dark:border-slate-800">
                            <form method="POST" action="{{ route('capstone.projects.rubric-evaluate', $selectedProject) }}" class="flex flex-wrap items-center justify-between gap-4">
                                @csrf
                                <input type="hidden" name="course_key" value="{{ $activeCourse }}">
                                <input type="hidden" name="stage" value="uts">
                                <input type="hidden" name="has_project_meta" value="1">
                                <div class="flex flex-wrap items-center gap-4">
                                    <div class="flex items-center gap-2">
                                        <label for="recap_pres_date" class="text-xs font-semibold text-slate-700 dark:text-slate-200 whitespace-nowrap">Tanggal Presentasi:</label>
                                        <input id="recap_pres_date" type="date" name="presentation_date" value="{{ $selectedProject->presentation_date?->toDateString() }}"
                                               class="h-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                                    </div>
                                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 dark:text-slate-200 cursor-pointer">
                                        <input type="checkbox" name="mark_completed" value="1" @checked($selectedProject->status === 'completed') class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                        <span>Tandai proyek sebagai <strong>Selesai</strong></span>
                                    </label>
                                </div>
                                <button type="submit" class="h-9 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">
                                    Simpan Status Proyek
                                </button>
                            </form>
                        </div>
                    @endif
                </section>

                @if(array_key_exists(\App\Models\CapstoneEvaluation::COURSE_CAPSTONE, $visibleCourses))
                    {{-- REKAP NILAI PER CPMK (OBE - TOTAL BOBOT SIBIMA 95) --}}
                    <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                        <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <h3 class="text-sm sm:text-base font-bold text-slate-800 dark:text-slate-100">Rekap Nilai per CPMK — Capstone Project</h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                    Pemetaan OBE <strong>CPL-2</strong> (total bobot SIBIMA <strong>95</strong>: UTS 40 + UAS rubrik 50 + Kehadiran Bimbingan 5; 5% absensi perkuliahan di luar SIBIMA).
                                </p>
                            </div>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-left text-xs">
                                <thead class="bg-slate-50/70 dark:bg-slate-800/50">
                                    <tr>
                                        <th class="px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Mahasiswa</th>
                                        <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-rose-700 dark:text-rose-300 text-center">CPMK-14 (15)</th>
                                        <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-amber-700 dark:text-amber-300 text-center">CPMK-15 (50)</th>
                                        <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-300 text-center">CPMK-16 (30)</th>
                                        <th class="px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 text-center">Total Poin SIBIMA (/95)</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                    @forelse($selectedProject->members as $member)
                                        @php
                                            $cpmkBundle = $memberRecaps[$member->id]['capstone_cpmk'] ?? ['cpmk' => [], 'total_points' => null, 'total_weight' => 95, 'is_complete' => false];
                                            $isSelf = (int) $member->student_id === (int) $user->id;
                                        @endphp
                                        <tr class="{{ $isSelf ? 'bg-orange-50/40 dark:bg-orange-950/20' : 'hover:bg-slate-50/60 dark:hover:bg-slate-800/30' }}">
                                            <td class="px-5 py-3.5 whitespace-nowrap">
                                                <p class="font-bold text-slate-800 dark:text-slate-100">{{ $member->student?->name ?? '-' }}</p>
                                                <p class="text-[11px] font-mono text-slate-500 dark:text-slate-400">{{ $member->student?->identifier ?? '-' }}</p>
                                            </td>
                                            @foreach(['CPMK-14', 'CPMK-15', 'CPMK-16'] as $cCode)
                                                @php $cEntry = $cpmkBundle['cpmk'][$cCode] ?? null; @endphp
                                                <td class="px-4 py-3.5 text-center whitespace-nowrap tabular-nums">
                                                    @if($cEntry && $cEntry['is_complete'])
                                                        <p class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ number_format($cEntry['points'], 2) }}</p>
                                                        <p class="text-[10px] text-slate-500 dark:text-slate-400">{{ number_format($cEntry['score_100'], 1) }}%</p>
                                                    @else
                                                        <span class="text-slate-400">-</span>
                                                    @endif
                                                </td>
                                            @endforeach
                                            <td class="px-5 py-3.5 text-center whitespace-nowrap tabular-nums">
                                                @if($cpmkBundle['is_complete'] && $cpmkBundle['total_points'] !== null)
                                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-800 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60">
                                                        {{ number_format($cpmkBundle['total_points'], 2) }} / {{ (int) ($cpmkBundle['total_weight'] ?? 95) }}
                                                    </span>
                                                @else
                                                    <span class="text-xs text-slate-400">-</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">Belum ada anggota terdaftar pada proyek ini.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </section>
                @endif
            @else
                {{-- UTS / UAS RUBRIC VIEW --}}
                @php
                    $activeCourseLabel = $courses[$activeCourse] ?? $activeCourse;
                    $activeStageLabel = $stages[$activeStage] ?? strtoupper($activeStage);
                    $aspects = $activeRubric['aspects'] ?? [];
                    $aspectKeys = collect($aspects)->pluck('key')->values()->all();

                    $initialMembersState = [];
                    foreach ($selectedProject->members as $member) {
                        $existing = $evaluationsMap[$member->id][$activeCourse][$activeStage] ?? null;
                        $scoresState = [];
                        foreach ($aspectKeys as $ak) {
                            $oldVal = old("members.{$member->id}.scores.{$ak}", $existing?->scores[$ak] ?? null);
                            $scoresState[$ak] = $oldVal !== null && $oldVal !== '' ? (int) $oldVal : null;
                        }
                        $initialMembersState[$member->id] = $scoresState;
                    }
                @endphp

                {{-- Rubric Reference Guide (Collapsible) --}}
                @php
                    $hasWeights = collect($aspects)->contains(fn ($a) => isset($a['weight']));
                    $aspectWeights = collect($aspects)->mapWithKeys(fn ($a) => [$a['key'] => (float) ($a['weight'] ?? 0)])->all();
                @endphp
                <details class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden group">
                    <summary class="px-5 py-3.5 cursor-pointer flex items-center justify-between gap-3 hover:bg-slate-50/70 dark:hover:bg-slate-800/40 select-none">
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-slate-800 dark:text-slate-100">
                                Pedoman Rubrik {{ strtoupper($activeStage) }} — {{ $activeCourseLabel }}
                            </p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Fokus: {{ $activeRubric['focus'] ?? '-' }} · Skor 1–4 per aspek (Total maks {{ count($aspects) * 4 }} = 100{{ $hasWeights ? ' · Berbobot' : '' }})
                            </p>
                        </div>
                        <span class="text-xs font-semibold text-orange-600 dark:text-orange-400 shrink-0 group-open:rotate-180 transition-transform">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                        </span>
                    </summary>
                    <div class="overflow-x-auto border-t border-slate-100 dark:border-slate-800">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                            <thead class="bg-slate-50/70 dark:bg-slate-800/50">
                                <tr>
                                    <th class="px-4 py-2.5 text-left font-bold text-slate-600 dark:text-slate-300">Aspek</th>
                                    <th class="px-4 py-2.5 text-left font-bold text-slate-600 dark:text-slate-300">{{ $hasWeights ? 'Bobot' : 'Indikator' }}</th>
                                    <th class="px-3 py-2.5 text-left font-bold text-emerald-700 dark:text-emerald-300">4 (Sangat Baik)</th>
                                    <th class="px-3 py-2.5 text-left font-bold text-blue-700 dark:text-blue-300">3 (Baik)</th>
                                    <th class="px-3 py-2.5 text-left font-bold text-amber-700 dark:text-amber-300">2 (Cukup)</th>
                                    <th class="px-3 py-2.5 text-left font-bold text-rose-700 dark:text-rose-300">1 (Kurang)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach($aspects as $asp)
                                    @php
                                        $cpmkBadgeClass = match ($asp['cpmk'] ?? null) {
                                            'CPMK-14' => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60',
                                            'CPMK-15' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
                                            'CPMK-16' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60',
                                            default => 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
                                        };
                                    @endphp
                                    <tr>
                                        <td class="px-4 py-2.5 font-semibold text-slate-800 dark:text-slate-100 whitespace-nowrap">
                                            @if(! empty($asp['cpmk']))
                                                <span class="inline-flex items-center px-1.5 py-0.5 mr-1.5 rounded text-[9px] font-bold border {{ $cpmkBadgeClass }}">
                                                    {{ $asp['cpl'] ?? 'CPL-2' }} &middot; {{ $asp['cpmk'] }}
                                                </span>
                                            @endif
                                            {{ $asp['label'] }}
                                        </td>
                                        <td class="px-4 py-2.5 text-slate-600 dark:text-slate-300 whitespace-nowrap tabular-nums">{{ $hasWeights ? ($asp['weight'] ?? '-') : $asp['indicator'] }}</td>
                                        <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300">{{ $asp['levels'][4] }}</td>
                                        <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300">{{ $asp['levels'][3] }}</td>
                                        <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300">{{ $asp['levels'][2] }}</td>
                                        <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300">{{ $asp['levels'][1] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>

                @if($canEditActiveCourse)
                    {{-- EDITABLE RUBRIC MATRIX TABLE (1 ROW PER STUDENT) --}}
                    <form method="POST" action="{{ route('capstone.projects.rubric-evaluate', $selectedProject) }}"
                          x-data="{
                              scores: @js($initialMembersState),
                              aspectKeys: @js($aspectKeys),
                              aspectWeights: @js($aspectWeights),
                              setScore(memberId, aspectKey, val) {
                                  if (!this.scores[memberId]) this.scores[memberId] = {};
                                  this.scores[memberId][aspectKey] = val;
                              },
                              getSummary(memberId) {
                                  const row = this.scores[memberId] || {};
                                  let filled = 0, sum = 0, wSum = 0, wTotal = 0;
                                  for (const k of this.aspectKeys) {
                                      const v = Number(row[k]);
                                      const w = Number(this.aspectWeights[k] || 0);
                                      if (v >= 1 && v <= 4) {
                                          filled++;
                                          sum += v;
                                          if (w > 0) { wSum += (v / 4) * w; wTotal += w; }
                                      }
                                  }
                                  if (filled < this.aspectKeys.length) {
                                      return { complete: false, filled, sum, score100: null, grade: null };
                                  }
                                  const s100 = wTotal > 0
                                      ? Math.round((wSum / wTotal) * 10000) / 100
                                      : Math.round((sum / (this.aspectKeys.length * 4)) * 10000) / 100;
                                  const grade = s100 >= 80 ? 'A' : (s100 >= 70 ? 'B' : (s100 >= 60 ? 'C' : (s100 >= 55 ? 'D' : 'E')));
                                  return { complete: true, filled, sum, score100: s100, grade };
                              },
                              copyToAll(sourceMemberId) {
                                  const src = this.scores[sourceMemberId] || {};
                                  for (const id of Object.keys(this.scores)) {
                                      if (String(id) === String(sourceMemberId)) continue;
                                      for (const k of this.aspectKeys) {
                                          this.scores[id][k] = src[k] ?? null;
                                      }
                                  }
                              }
                          }"
                          class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                        @csrf
                        <input type="hidden" name="course_key" value="{{ $activeCourse }}">
                        <input type="hidden" name="stage" value="{{ $activeStage }}">

                        <div class="px-5 py-3.5 bg-slate-50/70 dark:bg-slate-800/40 border-b border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">
                                    Input Nilai {{ strtoupper($activeStage) }} — {{ $activeCourseLabel }}
                                </h3>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                    Pilih skor <strong>4</strong> (Sangat Baik) s.d. <strong>1</strong> (Kurang) pada tiap aspek. Arahkan kursor ke angka untuk melihat deskripsi indikator.
                                    @if($activeCourse === \App\Models\CapstoneEvaluation::COURSE_CAPSTONE && $activeStage === \App\Models\CapstoneEvaluation::STAGE_UAS)
                                        <span class="block mt-1 text-emerald-700 dark:text-emerald-300 font-medium">
                                            Kehadiran Bimbingan (CPL-2 &middot; CPMK-16, Bobot 5) dihitung otomatis dari absensi bimbingan di SIBIMA (total bobot SIBIMA 95; 5% absensi perkuliahan di luar SIBIMA).
                                        </span>
                                    @endif
                                </p>
                            </div>
                            <div class="flex items-center gap-1.5 text-[10px] font-bold shrink-0">
                                <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">4 SB</span>
                                <span class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60">3 B</span>
                                <span class="px-2 py-0.5 rounded-md bg-amber-50 text-amber-700 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">2 C</span>
                                <span class="px-2 py-0.5 rounded-md bg-rose-50 text-rose-700 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60">1 K</span>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                                <thead class="bg-slate-50/70 dark:bg-slate-800/50">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 min-w-[190px]">Mahasiswa</th>
                                        @foreach($aspects as $asp)
                                            @php
                                                $hdrCpmkClass = match ($asp['cpmk'] ?? null) {
                                                    'CPMK-14' => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60',
                                                    'CPMK-15' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
                                                    'CPMK-16' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60',
                                                    default => 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
                                                };
                                            @endphp
                                            <th class="px-3 py-3 text-center align-top min-w-[148px]">
                                                @if(! empty($asp['cpmk']))
                                                    <span class="inline-flex items-center px-1.5 py-0.5 mb-1 rounded text-[9px] font-bold border {{ $hdrCpmkClass }}">
                                                        {{ $asp['cpl'] ?? 'CPL-2' }} &middot; {{ $asp['cpmk'] }}
                                                    </span>
                                                @endif
                                                <p class="text-[11px] font-bold text-slate-700 dark:text-slate-200 leading-tight">{{ $asp['label'] }}</p>
                                                <p class="text-[10px] font-normal text-slate-500 dark:text-slate-400 mt-0.5 tabular-nums">{{ isset($asp['weight']) ? 'Bobot ' . $asp['weight'] : $asp['indicator'] }}</p>
                                            </th>
                                        @endforeach
                                        <th class="px-3 py-3 text-center text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 min-w-[104px]">Nilai</th>
                                        <th class="px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 min-w-[180px]">Catatan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                    @forelse($selectedProject->members as $memberIdx => $member)
                                        @php $existing = $evaluationsMap[$member->id][$activeCourse][$activeStage] ?? null; @endphp
                                        <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/30 align-middle">
                                            <td class="px-4 py-3">
                                                <div class="flex flex-wrap items-center gap-1.5">
                                                    <span class="font-bold text-slate-800 dark:text-slate-100 leading-snug">{{ $member->student?->name ?? '-' }}</span>
                                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                                                        {{ $member->member_role === 'leader' ? 'PM' : 'Anggota' }}
                                                    </span>
                                                </div>
                                                <p class="text-[11px] font-mono text-slate-500 dark:text-slate-400 mt-0.5">{{ $member->student?->identifier ?? '-' }}</p>
                                                @if(! $isMahasiswa && ! empty($peerReviewSummary[$activeStage][$member->id]))
                                                    @php $prBadge = $peerReviewSummary[$activeStage][$member->id]; @endphp
                                                    <span title="Rata-rata Peer Review {{ strtoupper($activeStage) }} dari {{ $prBadge['count'] }} rekan tim"
                                                          class="mt-1 inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-bold border tabular-nums {{ $prBadge['is_flagged'] ? 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60' : ($prBadge['avg'] >= 4 ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60') }}">
                                                        PR: {{ number_format($prBadge['avg'], 1) }}/5
                                                    </span>
                                                @endif
                                                @if($selectedProject->members->count() > 1 && $memberIdx === 0)
                                                    <button type="button" @click="copyToAll({{ $member->id }})"
                                                            class="mt-1.5 h-6 px-2 rounded-md bg-white hover:bg-orange-50 text-orange-600 dark:bg-slate-800 dark:hover:bg-orange-950/40 dark:text-orange-400 border border-orange-200 dark:border-orange-800/60 text-[10px] font-semibold cursor-pointer transition-colors">
                                                        Samakan ke tim
                                                    </button>
                                                @endif
                                            </td>
                                            @foreach($aspects as $asp)
                                                <td class="px-2.5 py-3 text-center">
                                                    <div class="inline-flex items-center gap-1 p-1 rounded-xl bg-slate-100/80 dark:bg-slate-800/80 border border-slate-200/80 dark:border-slate-700">
                                                        @foreach([4, 3, 2, 1] as $lv)
                                                            <label @click="setScore({{ $member->id }}, '{{ $asp['key'] }}', {{ $lv }})"
                                                                   title="{{ $lv }} ({{ \App\Models\CapstoneEvaluation::SCORE_LABELS[$lv] }}): {{ $asp['levels'][$lv] }}"
                                                                   :class="scores[{{ $member->id }}]['{{ $asp['key'] }}'] === {{ $lv }}
                                                                       ? '{{ $lv === 4 ? 'bg-emerald-600 text-white shadow-sm' : ($lv === 3 ? 'bg-blue-600 text-white shadow-sm' : ($lv === 2 ? 'bg-amber-500 text-white shadow-sm' : 'bg-rose-600 text-white shadow-sm')) }}'
                                                                       : 'text-slate-600 dark:text-slate-300 hover:bg-white dark:hover:bg-slate-700'"
                                                                   class="w-7 h-7 rounded-lg text-[11px] font-extrabold inline-flex items-center justify-center cursor-pointer transition-all select-none tabular-nums">
                                                                <input type="radio"
                                                                       name="members[{{ $member->id }}][scores][{{ $asp['key'] }}]"
                                                                       value="{{ $lv }}"
                                                                       x-model.number="scores[{{ $member->id }}]['{{ $asp['key'] }}']"
                                                                       class="sr-only">
                                                                <span>{{ $lv }}</span>
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                </td>
                                            @endforeach
                                            <td class="px-3 py-3 text-center whitespace-nowrap tabular-nums">
                                                <template x-if="getSummary({{ $member->id }}).complete">
                                                    <div class="inline-flex flex-col items-center">
                                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-extrabold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60"
                                                              x-text="getSummary({{ $member->id }}).score100.toFixed(1) + ' (' + getSummary({{ $member->id }}).grade + ')'"></span>
                                                        <span class="text-[10px] text-slate-500 dark:text-slate-400 mt-0.5" x-text="getSummary({{ $member->id }}).sum + '/' + (aspectKeys.length * 4)"></span>
                                                    </div>
                                                </template>
                                                <template x-if="!getSummary({{ $member->id }}).complete">
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60"
                                                          x-text="getSummary({{ $member->id }}).filled + '/' + aspectKeys.length"></span>
                                                </template>
                                            </td>
                                            <td class="px-4 py-3">
                                                <input type="text"
                                                       name="members[{{ $member->id }}][notes]"
                                                       value="{{ old("members.{$member->id}.notes", $existing?->notes) }}"
                                                       placeholder="Catatan opsional..."
                                                       aria-label="Catatan untuk {{ $member->student?->name ?? 'Anggota' }}"
                                                       class="w-full h-9 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 placeholder:text-slate-400 px-2.5 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20">
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="{{ count($aspects) + 3 }}" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">
                                                Belum ada anggota terdaftar pada proyek ini.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="px-5 py-3.5 bg-slate-50/70 dark:bg-slate-800/40 border-t border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <p class="text-xs text-slate-600 dark:text-slate-300">
                                Penilaian disimpan per individu untuk <strong>{{ $activeStageLabel }}</strong> — <strong>{{ $activeCourseLabel }}</strong>.
                            </p>
                            <button type="submit"
                                    class="h-10 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer transition-colors whitespace-nowrap">
                                Simpan Penilaian {{ strtoupper($activeStage) }} {{ $activeCourseLabel }}
                            </button>
                        </div>
                    </form>
                @else
                    {{-- READ-ONLY RUBRIC MATRIX TABLE (Students & Lecturers of other courses) --}}
                    <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                        <div class="px-5 py-3.5 bg-slate-50/70 dark:bg-slate-800/40 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">
                                    Hasil Penilaian {{ strtoupper($activeStage) }} — {{ $activeCourseLabel }}
                                </h3>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">Tampilan baca-saja rincian skor rubrik per anggota mahasiswa.</p>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                                <thead class="bg-slate-50/70 dark:bg-slate-800/50">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 min-w-[180px]">Mahasiswa</th>
                                        @foreach($aspects as $asp)
                                            @php
                                                $roCpmkClass = match ($asp['cpmk'] ?? null) {
                                                    'CPMK-14' => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60',
                                                    'CPMK-15' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
                                                    'CPMK-16' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60',
                                                    default => 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
                                                };
                                            @endphp
                                            <th class="px-3 py-3 text-center align-top min-w-[120px]">
                                                @if(! empty($asp['cpmk']))
                                                    <span class="inline-flex items-center px-1.5 py-0.5 mb-1 rounded text-[9px] font-bold border {{ $roCpmkClass }}">
                                                        {{ $asp['cpl'] ?? 'CPL-2' }} &middot; {{ $asp['cpmk'] }}
                                                    </span>
                                                @endif
                                                <p class="text-[11px] font-bold text-slate-700 dark:text-slate-200 leading-tight">{{ $asp['label'] }}</p>
                                                <p class="text-[10px] font-normal text-slate-500 dark:text-slate-400 mt-0.5 tabular-nums">{{ isset($asp['weight']) ? 'Bobot ' . $asp['weight'] : $asp['indicator'] }}</p>
                                            </th>
                                        @endforeach
                                        <th class="px-3 py-3 text-center text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 min-w-[110px]">Nilai</th>
                                        <th class="px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 min-w-[180px]">Catatan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                    @forelse($selectedProject->members as $member)
                                        @php
                                            $existing = $evaluationsMap[$member->id][$activeCourse][$activeStage] ?? null;
                                            $isSelf = (int) $member->student_id === (int) $user->id;
                                        @endphp
                                        <tr class="{{ $isSelf ? 'bg-orange-50/40 dark:bg-orange-950/20' : 'hover:bg-slate-50/60 dark:hover:bg-slate-800/30' }} align-middle">
                                            <td class="px-4 py-3">
                                                <p class="font-bold text-slate-800 dark:text-slate-100 leading-snug">
                                                    {{ $member->student?->name ?? '-' }}
                                                    @if($isSelf)
                                                        <span class="ml-1 text-[10px] font-semibold text-orange-600 dark:text-orange-400">(Anda)</span>
                                                    @endif
                                                </p>
                                                <p class="text-[11px] font-mono text-slate-500 dark:text-slate-400 mt-0.5">{{ $member->student?->identifier ?? '-' }}</p>
                                            </td>
                                            @foreach($aspects as $asp)
                                                @php $lv = $existing ? (int) ($existing->scores[$asp['key']] ?? 0) : 0; @endphp
                                                <td class="px-3 py-3 text-center">
                                                    @if($lv > 0)
                                                        <span title="{{ $asp['levels'][$lv] ?? '' }}"
                                                              class="inline-flex items-center px-2 py-0.5 rounded-lg text-[11px] font-extrabold border tabular-nums {{ $lv >= 4 ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : ($lv === 3 ? 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60' : ($lv === 2 ? 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60' : 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60')) }}">
                                                            {{ $lv }} · {{ \App\Models\CapstoneEvaluation::SCORE_LABELS[$lv] ?? '-' }}
                                                        </span>
                                                        <p class="text-[10px] text-slate-500 dark:text-slate-400 mt-0.5 leading-tight">{{ $asp['levels'][$lv] ?? '' }}</p>
                                                    @else
                                                        <span class="text-slate-400">-</span>
                                                    @endif
                                                </td>
                                            @endforeach
                                            <td class="px-3 py-3 text-center whitespace-nowrap tabular-nums">
                                                @if($existing)
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-extrabold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                                                        {{ number_format($existing->score_100, 1) }} ({{ \App\Models\CapstoneProject::scoreToGrade((float) $existing->score_100) }})
                                                    </span>
                                                    <p class="text-[10px] text-slate-500 dark:text-slate-400 mt-0.5">{{ $existing->total_points }}/{{ count($aspects) * 4 }}</p>
                                                @else
                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">
                                                        Belum Dinilai
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3 text-slate-600 dark:text-slate-300">
                                                @if($existing?->notes)
                                                    <p class="text-[11px] leading-snug">{{ $existing->notes }}</p>
                                                @else
                                                    <span class="text-slate-400">-</span>
                                                @endif
                                                @if($existing?->evaluator)
                                                    <p class="text-[10px] text-slate-400 dark:text-slate-500 mt-1">{{ $existing->evaluator->name }}</p>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="{{ count($aspects) + 3 }}" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">
                                                Belum ada anggota terdaftar pada proyek ini.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </section>
                @endif
            @endif
            @endif
        @endif
    </div>
</x-app-layout>

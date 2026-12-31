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
                    @php
                        $isWorkshopSingleView = $activeCourse === \App\Models\CapstoneEvaluation::COURSE_WORKSHOP && (count($visibleCourses) === 1 || $isDosen);
                    @endphp
                    @if($isMahasiswa)
                        Pantau hasil penilaian rubrik UTS, UAS, dan rekap Nilai per CPMK secara individu beserta catatan dosen pengampu.
                    @elseif($isDosen && ! empty($visibleCourses))
                        @if($isWorkshopSingleView)
                            Penilaian rubrik mata kuliah <strong>{{ reset($visibleCourses) }}</strong> untuk UTS (25%) dan UAS (70%) secara individu per anggota.
                        @else
                            Penilaian rubrik mata kuliah <strong>{{ reset($visibleCourses) }}</strong> untuk UTS (40%), UAS (55%), dan Absensi (5%) secara individu per anggota.
                        @endif
                    @elseif($isDosen)
                        Halaman penilaian rubrik UTS dan UAS berdasarkan mata kuliah pengampu Anda.
                    @else
                        Penilaian rubrik per mata kuliah (Capstone Project, APSI Lanjut, Workshop Pemrograman) secara individu per anggota.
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
                <div class="grid grid-cols-2 sm:flex sm:items-center gap-2 w-full sm:w-auto shrink-0">
                    @if($isDosen)
                        @php $dosenCourseKey = array_key_first($visibleCourses); @endphp
                        <a href="{{ route('capstone.evaluations.export-excel', array_merge($exportBaseParams, ['course' => $dosenCourseKey])) }}"
                           class="h-10 px-3.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:hover:bg-emerald-900/50 dark:text-emerald-300 dark:border-emerald-800/60 text-xs font-semibold inline-flex items-center justify-center gap-1.5 transition-colors whitespace-nowrap">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                            <span>Export Excel</span>
                        </a>
                        <a href="{{ route('capstone.evaluations.export-pdf', array_merge($exportBaseParams, ['course' => $dosenCourseKey])) }}"
                           class="h-10 px-3.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 dark:text-rose-300 dark:border-rose-800/60 text-xs font-semibold inline-flex items-center justify-center gap-1.5 transition-colors whitespace-nowrap">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
                            <span>Cetak PDF</span>
                        </a>
                    @else
                        {{-- Dropdown Export Excel for Kaprodi/Admin --}}
                        <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                            <button type="button" @click="open = !open"
                                    class="w-full sm:w-auto h-10 px-3.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:hover:bg-emerald-900/50 dark:text-emerald-300 dark:border-emerald-800/60 text-xs font-semibold inline-flex items-center justify-center gap-1.5 cursor-pointer transition-colors whitespace-nowrap">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                <span>Export Excel</span>
                                <svg class="w-3.5 h-3.5 shrink-0 opacity-75" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                            </button>
                            <div x-show="open" x-transition x-cloak
                                 class="absolute left-0 sm:left-auto sm:right-0 mt-1.5 w-56 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 shadow-lg py-1.5 z-30 text-xs">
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
                                    class="w-full sm:w-auto h-10 px-3.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 dark:text-rose-300 dark:border-rose-800/60 text-xs font-semibold inline-flex items-center justify-center gap-1.5 cursor-pointer transition-colors whitespace-nowrap">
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

        {{-- Dosen / Kaprodi Filter & Quick Group Switcher --}}
        @if(! $isMahasiswa)
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <form method="GET" action="{{ route('capstone.evaluations.index') }}" class="p-3.5 sm:px-5 sm:py-3.5 bg-slate-50/60 dark:bg-slate-800/40 {{ $projectSummaries->count() > 1 ? 'border-b border-slate-100 dark:border-slate-800' : '' }} grid grid-cols-1 sm:grid-cols-2 lg:flex lg:items-center gap-2.5">
                    <input type="hidden" name="course" value="{{ $activeCourse }}">
                    <input type="hidden" name="stage" value="{{ $activeStage }}">
                    <select name="period_id" onchange="this.form.submit()" aria-label="Filter periode akademik"
                            class="w-full lg:w-48 h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 px-3">
                        <option value="">Semua Periode</option>
                        @foreach($periods as $p)
                            <option value="{{ $p->id }}" @selected($periodFilter === (string) $p->id)>{{ $p->name }}</option>
                        @endforeach
                    </select>
                    <select name="project_id" onchange="this.form.submit()" aria-label="Pilih kelompok capstone"
                            class="w-full lg:flex-1 lg:max-w-md h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 px-3">
                        @forelse($projects as $pOpt)
                            <option value="{{ $pOpt->id }}" @selected($selectedProject && $selectedProject->id === $pOpt->id)>
                                {{ $pOpt->team_name }} — {{ \Illuminate\Support\Str::limit($pOpt->title, 50) }}
                            </option>
                        @empty
                            <option value="">Belum ada proyek terdaftar</option>
                        @endforelse
                    </select>
                    <div class="relative w-full sm:col-span-2 lg:w-56">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z" /></svg>
                        <input type="search" name="search" value="{{ $search }}" placeholder="Cari kelompok / judul..."
                               class="w-full h-10 pl-10 pr-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 placeholder:text-slate-400">
                    </div>
                    <button type="submit" class="w-full sm:col-span-2 lg:w-auto h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer transition-colors whitespace-nowrap">
                        Terapkan
                    </button>
                </form>

                @if($projectSummaries->count() > 1)
                    <div class="px-3.5 sm:px-5 py-2.5 overflow-x-auto">
                        <div class="flex items-center gap-2 min-w-max">
                            @foreach($projectSummaries as $sum)
                                @php $isActiveSum = $selectedProject && $selectedProject->id === $sum['id']; @endphp
                                <a href="{{ route('capstone.evaluations.index', array_filter(['period_id' => $periodFilter, 'search' => $search, 'project_id' => $sum['id'], 'course' => $activeCourse, 'stage' => $activeStage])) }}"
                                   title="{{ $sum['title'] }}"
                                   class="h-8 px-3 rounded-full border text-xs font-semibold inline-flex items-center transition-colors shrink-0 {{ $isActiveSum ? 'border-orange-500 bg-orange-50 text-orange-700 dark:border-orange-500 dark:bg-orange-950/40 dark:text-orange-300' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:border-orange-300 dark:hover:border-orange-700' }}">
                                    {{ $sum['team_name'] }}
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
            @php
                $elig = $selectedEligibility ?? $selectedProject->mentoringEligibility(0);
            @endphp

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

                {{-- Unified Course Header + Stage Tabs + Quick Deliverable Links --}}
                <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                    <div class="{{ $showAllCourses ? 'grid grid-cols-1 md:grid-cols-3 divide-y md:divide-y-0 md:divide-x divide-slate-100 dark:divide-slate-800' : 'block' }}">
                        @foreach($visibleCourses as $cKey => $cLabel)
                            @php
                                $isSelectedCourse = $activeStage !== 'recap' && $activeCourse === $cKey;
                                $lecturers = $courseLecturerMap[$cKey] ?? [];
                                $comp = $courseCompletion[$cKey] ?? ['uts' => 0, 'uas' => 0, 'total_members' => 0];
                                $isMyCourse = $isDosen && $assignedCourseKey === $cKey;
                            @endphp
                            <a href="{{ route('capstone.evaluations.index', array_filter(['period_id' => $periodFilter, 'search' => $search, 'project_id' => $selectedProject->id, 'course' => $cKey, 'stage' => $activeStage === 'recap' ? 'uts' : $activeStage])) }}"
                               class="px-4 py-3.5 sm:px-5 sm:py-4 transition-colors flex {{ $showAllCourses ? 'flex-col justify-between gap-2.5' : 'flex-col sm:flex-row sm:items-center justify-between gap-2.5' }} {{ $isSelectedCourse ? 'bg-orange-50/60 dark:bg-orange-950/25' : 'hover:bg-slate-50/70 dark:hover:bg-slate-800/40' }}">
                                <div class="space-y-1 min-w-0">
                                    <div class="flex flex-wrap items-center {{ $showAllCourses ? 'justify-between' : '' }} gap-2">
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
                                <div class="flex flex-wrap items-center gap-2 text-[11px] tabular-nums shrink-0">
                                    <span class="px-2.5 py-0.5 rounded-lg border font-semibold {{ $comp['total_members'] > 0 && $comp['uts'] >= $comp['total_members'] ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700' }}">
                                        UTS {{ $comp['uts'] }}/{{ $comp['total_members'] }}
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-lg border font-semibold {{ $comp['total_members'] > 0 && $comp['uas'] >= $comp['total_members'] ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700' }}">
                                        UAS {{ $comp['uas'] }}/{{ $comp['total_members'] }}
                                    </span>
                                </div>
                            </a>
                        @endforeach
                    </div>

                    <div class="px-4 py-3 sm:px-5 bg-slate-50/70 dark:bg-slate-800/40 border-t border-slate-100 dark:border-slate-800 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                        <div class="overflow-x-auto max-w-full">
                            @php
                                $isWorkshopActive = $activeCourse === \App\Models\CapstoneEvaluation::COURSE_WORKSHOP;
                                $stageTabs = [
                                    'uts' => $isWorkshopActive ? 'UTS (25%)' : 'UTS (40%)',
                                    'uas' => $isWorkshopActive ? 'UAS (70%)' : 'UAS (55%)',
                                    'recap' => 'Nilai per CPMK',
                                    'peer_review' => $isMahasiswa ? 'Peer Review Tim' : 'Peer Review (Rahasia)',
                                ];
                            @endphp
                            <div class="inline-flex items-center gap-1 p-1 rounded-xl bg-slate-200/60 dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700 min-w-max">
                                @foreach($stageTabs as $stKey => $stLabel)
                                    <a href="{{ route('capstone.evaluations.index', array_filter(['period_id' => $periodFilter, 'search' => $search, 'project_id' => $selectedProject->id, 'course' => $activeCourse, 'stage' => $stKey])) }}"
                                       class="h-8 px-3 rounded-lg text-xs font-semibold inline-flex items-center whitespace-nowrap shrink-0 transition-colors {{ $activeStage === $stKey ? 'bg-white dark:bg-slate-900 text-orange-600 dark:text-orange-400 shadow-sm border border-slate-200/80 dark:border-slate-700' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white' }}">
                                        {{ $stLabel }}
                                    </a>
                                @endforeach
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5 text-xs">
                            <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 mr-0.5">Luaran Tim:</span>
                            @foreach([
                                'Proposal' => $selectedProject->proposal_url,
                                'Repo' => $selectedProject->repo_url,
                                'Demo' => $selectedProject->prototype_url,
                                'Laporan' => $selectedProject->final_report_url,
                            ] as $lbl => $url)
                                @if($url)
                                    <a href="{{ $url }}" target="_blank" rel="noopener noreferrer"
                                       class="h-7 px-2.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 dark:bg-blue-950/40 dark:hover:bg-blue-900/50 dark:text-blue-300 border border-blue-200 dark:border-blue-800/60 text-[11px] font-semibold inline-flex items-center gap-1 transition-colors">
                                        <span>{{ $lbl }}</span>
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 3h7v7m0-7L10 14" /></svg>
                                    </a>
                                @else
                                    <span class="h-7 px-2.5 rounded-lg bg-white dark:bg-slate-900 text-slate-400 dark:text-slate-500 border border-slate-200 dark:border-slate-700 text-[11px] font-medium inline-flex items-center">
                                        {{ $lbl }}
                                    </span>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </section>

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
                                @foreach(['uts' => 'Tahap UTS', 'uas' => 'Tahap UAS'] as $psKey => $psLbl)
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
                                        <th class="px-5 py-3 text-left w-[220px]">Mahasiswa</th>
                                        <th class="px-4 py-3 text-left min-w-[280px]">Peer Review UTS</th>
                                        <th class="px-4 py-3 text-left min-w-[280px]">Peer Review UAS</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                    @forelse($selectedProject->members as $member)
                                        @php
                                            $utsPr = $peerReviewSummary['uts'][$member->id] ?? null;
                                            $uasPr = $peerReviewSummary['uas'][$member->id] ?? null;
                                        @endphp
                                        <tr class="align-top hover:bg-slate-50/60 dark:hover:bg-slate-800/30">
                                            <td class="px-5 py-4 whitespace-nowrap">
                                                <div class="flex flex-wrap items-center gap-1.5">
                                                    <span class="font-bold text-slate-800 dark:text-slate-100">{{ $member->student?->name ?? '-' }}</span>
                                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                                                        {{ $member->member_role === 'leader' ? 'PM' : 'Anggota' }}
                                                    </span>
                                                </div>
                                                <p class="text-[11px] font-mono text-slate-500 dark:text-slate-400 mt-0.5">{{ $member->student?->identifier ?? '-' }}</p>
                                            </td>
                                            @foreach([$utsPr, $uasPr] as $pr)
                                                <td class="px-4 py-4">
                                                    @if($pr)
                                                        <div class="flex flex-wrap items-center gap-2 mb-2.5 tabular-nums">
                                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $pr['is_flagged'] ? 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60' : ($pr['avg'] >= 4 ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60') }}">
                                                                Rata-rata {{ number_format($pr['avg'], 2) }} / 5
                                                            </span>
                                                            <span class="text-[11px] text-slate-500 dark:text-slate-400">
                                                                {{ $pr['count'] }} penilai{{ $pr['is_flagged'] ? ' · Perlu Perhatian' : '' }}
                                                            </span>
                                                        </div>
                                                        <div class="rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/70 dark:border-slate-700/70 divide-y divide-slate-200/60 dark:divide-slate-700/60">
                                                            @foreach($pr['reviews'] ?? [] as $rev)
                                                                @php
                                                                    $revBadgeClass = $rev->score < 3
                                                                        ? 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60'
                                                                        : ($rev->score === 3
                                                                            ? 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60'
                                                                            : 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60');
                                                                @endphp
                                                                <div class="px-3 py-2">
                                                                    <div class="flex items-center justify-between gap-2">
                                                                        <span class="text-[11px] font-semibold text-slate-700 dark:text-slate-200 truncate">
                                                                            {{ $rev->reviewer?->student?->name ?? 'Rekan' }}
                                                                        </span>
                                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold border tabular-nums shrink-0 {{ $revBadgeClass }}">
                                                                            Skor {{ $rev->score }}/5
                                                                        </span>
                                                                    </div>
                                                                    @if($rev->comment)
                                                                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 leading-snug">{{ $rev->comment }}</p>
                                                                    @endif
                                                                </div>
                                                            @endforeach
                                                        </div>
                                                    @else
                                                        <span class="text-[11px] text-slate-400 dark:text-slate-500">Belum ada penilaian sejawat.</span>
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">Belum ada anggota terdaftar pada proyek ini.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </section>
                @endif
            @elseif($activeStage === 'recap')
                {{-- NILAI PER CPMK (OBE - DINAMIS PER MATA KULIAH) --}}
                @php
                    $recapCourseKey = $activeCourse ?? \App\Models\CapstoneEvaluation::COURSE_CAPSTONE;
                    $recapCourseLabel = $courses[$recapCourseKey] ?? $recapCourseKey;
                    $recapMeta = match ($recapCourseKey) {
                        \App\Models\CapstoneEvaluation::COURSE_CAPSTONE => [
                            'has_attendance' => true,
                            'total_weight' => 95,
                            'desc' => 'Pemetaan OBE <strong>CPL-2</strong> — skala <strong>0–100</strong> per CPMK sesuai rumus Excel (total bobot SIBIMA <strong>95</strong>: UTS 40 + UAS rubrik 50 + Kehadiran Bimbingan <strong>/ 8 sesi</strong> bobot 5).',
                            'columns' => [
                                ['code' => 'CPMK-14', 'weight' => 15, 'class' => 'text-rose-700 dark:text-rose-300'],
                                ['code' => 'CPMK-15', 'weight' => 50, 'class' => 'text-amber-700 dark:text-amber-300'],
                                ['code' => 'CPMK-16', 'weight' => 30, 'class' => 'text-emerald-700 dark:text-emerald-300'],
                            ],
                        ],
                        \App\Models\CapstoneEvaluation::COURSE_WORKSHOP => [
                            'has_attendance' => false,
                            'total_weight' => 95,
                            'desc' => 'Pemetaan OBE <strong>CPL-3 &amp; CPL-2</strong> — skala <strong>0–100</strong> per CPMK sesuai rumus Excel (total bobot SIBIMA <strong>95</strong>: UTS 25 + UAS 70).',
                            'columns' => [
                                ['code' => 'CPMK-09', 'weight' => 25, 'class' => 'text-amber-700 dark:text-amber-300'],
                                ['code' => 'CPMK-10', 'weight' => 60, 'class' => 'text-emerald-700 dark:text-emerald-300'],
                                ['code' => 'CPMK-11', 'weight' => 10, 'class' => 'text-rose-700 dark:text-rose-300'],
                            ],
                        ],
                        \App\Models\CapstoneEvaluation::COURSE_APSI => [
                            'has_attendance' => false,
                            'total_weight' => 95,
                            'desc' => 'Pemetaan OBE <strong>CPL-3 &amp; CPL-2</strong> — skala <strong>0–100</strong> per CPMK sesuai rumus Excel (total bobot SIBIMA <strong>95</strong>: UTS 40 + UAS 55).',
                            'columns' => [
                                ['code' => 'CPMK-07', 'weight' => 60, 'class' => 'text-amber-700 dark:text-amber-300'],
                                ['code' => 'CPMK-08', 'weight' => 25, 'class' => 'text-emerald-700 dark:text-emerald-300'],
                                ['code' => 'CPMK-16', 'weight' => 10, 'class' => 'text-rose-700 dark:text-rose-300'],
                            ],
                        ],
                        default => null,
                    };
                @endphp
                <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <h3 class="text-sm sm:text-base font-bold text-slate-800 dark:text-slate-100">Nilai per CPMK — {{ $recapCourseLabel }}</h3>
                            @if($recapMeta)
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{!! $recapMeta['desc'] !!}</p>
                            @endif
                        </div>
                    </div>

                    @if($recapMeta && array_key_exists($recapCourseKey, $visibleCourses))
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-left text-xs">
                                <thead class="bg-slate-50/70 dark:bg-slate-800/50">
                                    <tr>
                                        <th class="px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Mahasiswa</th>
                                        @if($recapMeta['has_attendance'])
                                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-center">Kehadiran (/8)</th>
                                        @endif
                                        @foreach($recapMeta['columns'] as $colMeta)
                                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider {{ $colMeta['class'] }} text-center">{{ $colMeta['code'] }} ({{ $colMeta['weight'] }})</th>
                                        @endforeach
                                        <th class="px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 text-center">Total Poin SIBIMA (/{{ $recapMeta['total_weight'] }})</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                    @forelse($selectedProject->members as $member)
                                        @php
                                            $cpmkBundle = $memberRecaps[$member->id]['course_cpmk'][$recapCourseKey]
                                                ?? ['cpmk' => [], 'attendance_present' => 0, 'attendance_target' => 8, 'total_points' => null, 'total_weight' => $recapMeta['total_weight'], 'is_complete' => false];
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
                                            @if($recapMeta['has_attendance'])
                                                <td class="px-4 py-3.5 text-center whitespace-nowrap tabular-nums">
                                                    <p class="text-xs font-bold text-slate-800 dark:text-slate-100">
                                                        {{ (int) ($cpmkBundle['attendance_present'] ?? 0) }}/{{ (int) ($cpmkBundle['attendance_target'] ?? 8) }}
                                                    </p>
                                                    <p class="text-[10px] text-slate-500 dark:text-slate-400">sesi</p>
                                                </td>
                                            @endif
                                            @foreach($recapMeta['columns'] as $colMeta)
                                                @php $cEntry = $cpmkBundle['cpmk'][$colMeta['code']] ?? null; @endphp
                                                <td class="px-4 py-3.5 text-center whitespace-nowrap tabular-nums">
                                                    @if($cEntry && $cEntry['is_complete'])
                                                        <p class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ number_format($cEntry['score_100'], 2) }}</p>
                                                        <p class="text-[10px] text-slate-500 dark:text-slate-400">{{ number_format($cEntry['points'], 2) }} / {{ (int) $cEntry['weight'] }}</p>
                                                    @else
                                                        <span class="text-slate-400">-</span>
                                                    @endif
                                                </td>
                                            @endforeach
                                            <td class="px-5 py-3.5 text-center whitespace-nowrap tabular-nums">
                                                @if($cpmkBundle['is_complete'] && $cpmkBundle['total_points'] !== null)
                                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-800 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60">
                                                        {{ number_format($cpmkBundle['total_points'], 2) }} / {{ (int) ($cpmkBundle['total_weight'] ?? $recapMeta['total_weight']) }}
                                                    </span>
                                                @else
                                                    <span class="text-xs text-slate-400">-</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="{{ count($recapMeta['columns']) + ($recapMeta['has_attendance'] ? 3 : 2) }}" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">Belum ada anggota terdaftar pada proyek ini.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="px-6 py-10 text-center text-xs text-slate-500 dark:text-slate-400">
                            Pemetaan Nilai per CPMK untuk mata kuliah <strong>{{ $recapCourseLabel }}</strong> belum ditetapkan.
                        </div>
                    @endif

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
                                Fokus: {{ $activeRubric['focus'] ?? '-' }}
                            </p>
                        </div>
                        <span class="text-xs font-semibold text-orange-600 dark:text-orange-400 shrink-0 group-open:rotate-180 transition-transform">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                        </span>
                    </summary>
                    <div class="hidden md:block overflow-x-auto border-t border-slate-100 dark:border-slate-800">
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
                                        $cpmkBadgeClass = ($activeCourse === \App\Models\CapstoneEvaluation::COURSE_APSI && ($asp['cpmk'] ?? null) === 'CPMK-16')
                                            ? 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60'
                                            : match ($asp['cpmk'] ?? null) {
                                                'CPMK-11', 'CPMK-14' => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60',
                                                'CPMK-07', 'CPMK-09', 'CPMK-15' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
                                                'CPMK-08', 'CPMK-10', 'CPMK-16' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60',
                                                default => 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
                                            };
                                    @endphp
                                    <tr>
                                        <td class="px-4 py-2.5 font-semibold text-slate-800 dark:text-slate-100 whitespace-nowrap">
                                            @if(! empty($asp['cpmk']))
                                                <span class="inline-flex items-center px-1.5 py-0.5 mr-1.5 rounded text-[9px] font-bold border {{ $cpmkBadgeClass }}">
                                                    @if(! empty($asp['cpl'])){{ $asp['cpl'] }} &middot; @endif{{ $asp['cpmk'] }}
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

                    {{-- Mobile Card Layout for Pedoman Rubrik --}}
                    <div class="md:hidden border-t border-slate-100 dark:border-slate-800 divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($aspects as $asp)
                            @php
                                $mCpmkBadgeClass = ($activeCourse === \App\Models\CapstoneEvaluation::COURSE_APSI && ($asp['cpmk'] ?? null) === 'CPMK-16')
                                    ? 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60'
                                    : match ($asp['cpmk'] ?? null) {
                                        'CPMK-11', 'CPMK-14' => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60',
                                        'CPMK-07', 'CPMK-09', 'CPMK-15' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
                                        'CPMK-08', 'CPMK-10', 'CPMK-16' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60',
                                        default => 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
                                    };
                            @endphp
                            <div class="p-4 space-y-2.5">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="space-y-1 min-w-0">
                                        @if(! empty($asp['cpmk']))
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-bold border {{ $mCpmkBadgeClass }}">
                                                @if(! empty($asp['cpl'])){{ $asp['cpl'] }} &middot; @endif{{ $asp['cpmk'] }}
                                            </span>
                                        @endif
                                        <p class="text-xs font-bold text-slate-800 dark:text-slate-100 leading-snug">{{ $asp['label'] }}</p>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-[10px] font-semibold text-slate-600 dark:text-slate-300 whitespace-nowrap shrink-0 tabular-nums">
                                        {{ $hasWeights ? 'Bobot ' . ($asp['weight'] ?? '-') : $asp['indicator'] }}
                                    </span>
                                </div>
                                <div class="grid grid-cols-2 gap-2 text-[11px]">
                                    <div class="p-2.5 rounded-xl bg-emerald-50/60 dark:bg-emerald-950/25 border border-emerald-200/70 dark:border-emerald-800/50">
                                        <p class="text-[10px] font-bold text-emerald-700 dark:text-emerald-300 mb-0.5">4 · Sangat Baik</p>
                                        <p class="text-slate-700 dark:text-slate-300 leading-snug">{{ $asp['levels'][4] }}</p>
                                    </div>
                                    <div class="p-2.5 rounded-xl bg-blue-50/60 dark:bg-blue-950/25 border border-blue-200/70 dark:border-blue-800/50">
                                        <p class="text-[10px] font-bold text-blue-700 dark:text-blue-300 mb-0.5">3 · Baik</p>
                                        <p class="text-slate-700 dark:text-slate-300 leading-snug">{{ $asp['levels'][3] }}</p>
                                    </div>
                                    <div class="p-2.5 rounded-xl bg-amber-50/60 dark:bg-amber-950/25 border border-amber-200/70 dark:border-amber-800/50">
                                        <p class="text-[10px] font-bold text-amber-700 dark:text-amber-300 mb-0.5">2 · Cukup</p>
                                        <p class="text-slate-700 dark:text-slate-300 leading-snug">{{ $asp['levels'][2] }}</p>
                                    </div>
                                    <div class="p-2.5 rounded-xl bg-rose-50/60 dark:bg-rose-950/25 border border-rose-200/70 dark:border-rose-800/50">
                                        <p class="text-[10px] font-bold text-rose-700 dark:text-rose-300 mb-0.5">1 · Kurang</p>
                                        <p class="text-slate-700 dark:text-slate-300 leading-snug">{{ $asp['levels'][1] }}</p>
                                    </div>
                                </div>
                            </div>
                        @endforeach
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
                            <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-semibold shrink-0">
                                <span class="px-2.5 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">4 · Sangat Baik</span>
                                <span class="px-2.5 py-0.5 rounded-md bg-blue-50 text-blue-700 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60">3 · Baik</span>
                                <span class="px-2.5 py-0.5 rounded-md bg-amber-50 text-amber-700 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">2 · Cukup</span>
                                <span class="px-2.5 py-0.5 rounded-md bg-rose-50 text-rose-700 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60">1 · Kurang</span>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                                <thead class="bg-slate-50/70 dark:bg-slate-800/50">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 min-w-[190px]">Mahasiswa</th>
                                        @foreach($aspects as $asp)
                                            @php
                                                $hdrCpmkClass = ($activeCourse === \App\Models\CapstoneEvaluation::COURSE_APSI && ($asp['cpmk'] ?? null) === 'CPMK-16')
                                                    ? 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60'
                                                    : match ($asp['cpmk'] ?? null) {
                                                        'CPMK-11', 'CPMK-14' => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60',
                                                        'CPMK-07', 'CPMK-09', 'CPMK-15' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
                                                        'CPMK-08', 'CPMK-10', 'CPMK-16' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60',
                                                        default => 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
                                                    };
                                            @endphp
                                            <th class="px-3 py-3 text-center align-top min-w-[148px]">
                                                @if(! empty($asp['cpmk']))
                                                    <span class="inline-flex items-center px-1.5 py-0.5 mb-1 rounded text-[9px] font-bold border {{ $hdrCpmkClass }}">
                                                        @if(! empty($asp['cpl'])){{ $asp['cpl'] }} &middot; @endif{{ $asp['cpmk'] }}
                                                    </span>
                                                @endif
                                                <p class="text-[11px] font-bold text-slate-700 dark:text-slate-200 leading-tight">{{ $asp['label'] }}</p>
                                                <p class="text-[10px] font-normal text-slate-500 dark:text-slate-400 mt-0.5 tabular-nums">{{ isset($asp['weight']) ? 'Bobot ' . $asp['weight'] : $asp['indicator'] }}</p>
                                            </th>
                                        @endforeach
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
                                            <td colspan="{{ count($aspects) + 2 }}" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">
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
                                                $roCpmkClass = ($activeCourse === \App\Models\CapstoneEvaluation::COURSE_APSI && ($asp['cpmk'] ?? null) === 'CPMK-16')
                                                    ? 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60'
                                                    : match ($asp['cpmk'] ?? null) {
                                                        'CPMK-11', 'CPMK-14' => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60',
                                                        'CPMK-07', 'CPMK-09', 'CPMK-15' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
                                                        'CPMK-08', 'CPMK-10', 'CPMK-16' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60',
                                                        default => 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
                                                    };
                                            @endphp
                                            <th class="px-3 py-3 text-center align-top min-w-[120px]">
                                                @if(! empty($asp['cpmk']))
                                                    <span class="inline-flex items-center px-1.5 py-0.5 mb-1 rounded text-[9px] font-bold border {{ $roCpmkClass }}">
                                                        @if(! empty($asp['cpl'])){{ $asp['cpl'] }} &middot; @endif{{ $asp['cpmk'] }}
                                                    </span>
                                                @endif
                                                <p class="text-[11px] font-bold text-slate-700 dark:text-slate-200 leading-tight">{{ $asp['label'] }}</p>
                                                <p class="text-[10px] font-normal text-slate-500 dark:text-slate-400 mt-0.5 tabular-nums">{{ isset($asp['weight']) ? 'Bobot ' . $asp['weight'] : $asp['indicator'] }}</p>
                                            </th>
                                        @endforeach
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
                                            <td colspan="{{ count($aspects) + 2 }}" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">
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

@php
    $studentPickerOptions = $availableStudents->map(function ($s) use ($interestsByStudent) {
        $interest = $interestsByStudent->get($s->id);
        return [
            'id' => (int) $s->id,
            'name' => (string) $s->name,
            'npm' => (string) ($s->identifier ?? '-'),
            'has_interest' => (bool) $interest,
            'preferred_role' => $interest?->preferred_role ?? '',
            'role_label' => $interest?->role_label ?? 'Belum mengisi survei',
            'skill_coding' => $interest?->skill_coding,
            'skill_pm' => $interest?->skill_project_manager,
            'skill_analyst' => $interest?->skill_analyst,
            'skill_uiux' => $interest?->skill_uiux,
            'label' => $s->name . ' (' . ($s->identifier ?? '-') . ')' . ($interest ? ' — ' . $interest->role_label : ' — Belum survei'),
        ];
    })->values();

    $skillFieldBySlot = [
        \App\Models\CapstoneStudentPlot::SLOT_PROJECT_MANAGER => 'skill_project_manager',
        \App\Models\CapstoneStudentPlot::SLOT_ANALYST => 'skill_analyst',
        \App\Models\CapstoneStudentPlot::SLOT_PROGRAMMER => 'skill_coding',
        \App\Models\CapstoneStudentPlot::SLOT_UIUX => 'skill_uiux',
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="w-full flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <x-breadcrumb :items="[
                    ['label' => 'Portal Modul', 'route' => route('portal.index')],
                    ['label' => 'Bimbingan Capstone Project', 'route' => route('capstone.index')],
                    ['label' => 'Plot Mahasiswa Capstone', 'route' => null],
                ]" />
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                    Plot Mahasiswa Capstone
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    Susun pembagian kelompok Capstone Project berdasarkan peran (Project Manager, System/Business Analyst, Programmer/Developer, UI/UX, dan anggota tambahan).
                </p>
            </div>
        </div>
    </x-slot>

    <div
        x-data="capstoneStudentPlotPage()"
        class="w-full pb-12 space-y-6"
    >
        @if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 flex items-center gap-3">
                <span class="w-8 h-8 rounded-full bg-emerald-100 dark:bg-emerald-900/60 text-emerald-700 dark:text-emerald-300 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                </span>
                <p class="text-xs sm:text-sm font-semibold text-emerald-800 dark:text-emerald-200">{{ session('success') }}</p>
            </div>
        @endif

        @if(session('info'))
            <div class="p-4 rounded-2xl bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800/60 flex items-center gap-3">
                <span class="w-8 h-8 rounded-full bg-blue-100 dark:bg-blue-900/60 text-blue-700 dark:text-blue-300 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </span>
                <p class="text-xs sm:text-sm font-semibold text-blue-800 dark:text-blue-200">{{ session('info') }}</p>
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

        {{-- KPI Cards --}}
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Kelompok Terbentuk</p>
                    <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-1 tabular-nums">{{ $stats['group_count'] }}</p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 text-slate-500 dark:text-slate-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" /></svg>
                </span>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Mahasiswa Terplot</p>
                    <p class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums">{{ $stats['plotted_count'] }}</p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </span>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Belum Diplot</p>
                    <p class="text-2xl font-bold text-amber-600 dark:text-amber-400 mt-1 tabular-nums">{{ $stats['unplotted_count'] }}</p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </span>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Responden Minat Peran</p>
                    <p class="text-2xl font-bold text-blue-600 dark:text-blue-400 mt-1 tabular-nums">{{ $stats['interest_count'] }}</p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800/60 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                </span>
            </div>
        </section>

        {{-- 2-Tier Matrix Card --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            {{-- Tier 1 --}}
            <div class="p-4 sm:px-6 sm:py-4 flex flex-col xl:flex-row xl:items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Matriks Plot Kelompok Mahasiswa</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Klik tombol <span class="font-semibold text-slate-700 dark:text-slate-200">+ Plot</span> pada sel kosong untuk menempatkan mahasiswa secara manual, atau gunakan auto-plot dari hasil survei minat peran.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a
                        href="{{ route('capstone.student-plots.index', array_filter(['period_id' => $selectedPeriodId, 'groups' => min(30, $groupCount + 1)], fn ($v) => $v !== null)) }}"
                        class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 transition-colors"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                        <span>Tambah Kelompok</span>
                    </a>

                    <button
                        type="button"
                        @click="showAutoPlotModal = true"
                        class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 text-white text-xs font-semibold shadow-sm inline-flex items-center justify-center gap-1.5 transition-colors cursor-pointer"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                        <span>Auto-Plot dari Minat Peran</span>
                    </button>

                    <a
                        href="{{ route('capstone.student-plots.export', array_filter(['period_id' => $selectedPeriodId, 'groups' => $groupCount], fn ($v) => $v !== null)) }}"
                        class="h-10 px-3.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:hover:bg-emerald-900/50 dark:text-emerald-300 dark:border-emerald-800/60 text-xs font-semibold inline-flex items-center justify-center gap-1.5 transition-colors"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                        <span>Export Excel (CSV)</span>
                    </a>

                    @if($stats['plotted_count'] > 0)
                        <form
                            method="POST"
                            action="{{ route('capstone.student-plots.reset') }}"
                            data-confirm="Reset seluruh {{ $stats['plotted_count'] }} data plot mahasiswa pada periode ini? Tindakan ini tidak dapat dibatalkan."
                            data-confirm-title="Reset Plot Mahasiswa Capstone"
                            data-confirm-type="danger"
                            data-confirm-button="Ya, Reset Semua"
                            class="inline"
                        >
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="academic_period_id" value="{{ $selectedPeriodId }}" />
                            <button
                                type="submit"
                                class="h-10 px-3.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 dark:text-rose-300 dark:border-rose-800/60 text-xs font-semibold inline-flex items-center justify-center gap-1.5 transition-colors cursor-pointer"
                            >
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                <span>Reset Plot</span>
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            {{-- Tier 2 Toolbar --}}
            <div class="px-4 sm:px-6 py-3 border-t border-b border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40 flex flex-col md:flex-row md:items-center justify-between gap-3">
                <form method="GET" action="{{ route('capstone.student-plots.index') }}" class="flex flex-wrap items-center gap-2.5">
                    <label for="period_id_filter" class="text-xs font-semibold text-slate-600 dark:text-slate-300">Periode:</label>
                    <select
                        id="period_id_filter"
                        name="period_id"
                        onchange="this.form.submit()"
                        class="h-10 min-w-[200px] pl-3.5 pr-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                    >
                        @foreach($periods as $p)
                            <option value="{{ $p->id }}" @selected((int) $selectedPeriodId === (int) $p->id)>
                                {{ $p->name }}{{ $p->is_active ? ' (Aktif)' : '' }}
                            </option>
                        @endforeach
                    </select>
                    <input type="hidden" name="groups" value="{{ $groupCount }}" />
                </form>

                <div class="flex flex-wrap items-center gap-3 text-[11px] font-medium text-slate-600 dark:text-slate-400">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                        <span>Sesuai minat</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                        <span>Lintas minat</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-slate-400"></span>
                        <span>Belum survei</span>
                    </span>
                </div>
            </div>

            {{-- Matrix Table --}}
            <div class="overflow-x-auto">
                <table class="min-w-full border-collapse text-left text-xs">
                    <thead>
                        <tr class="bg-slate-50/90 dark:bg-slate-800/70">
                            <th class="sticky left-0 z-20 min-w-[210px] w-[210px] px-4 py-3.5 border-b border-r border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                Peran / Posisi
                            </th>
                            @for($g = 1; $g <= $groupCount; $g++)
                                @php
                                    $groupMembersCount = isset($matrix[$g]) ? count($matrix[$g]) : 0;
                                    $isCoreFull = true;
                                    foreach ($coreSlots as $cs) {
                                        if (! isset($matrix[$g][$cs])) {
                                            $isCoreFull = false;
                                            break;
                                        }
                                    }
                                @endphp
                                <th class="min-w-[220px] px-3.5 py-3 border-b border-r last:border-r-0 border-slate-200 dark:border-slate-700 text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <span class="text-xs font-bold text-slate-800 dark:text-slate-100">Kelompok {{ $g }}</span>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold tabular-nums border {{ $isCoreFull ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : ($groupMembersCount > 0 ? 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60' : 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700') }}">
                                            {{ $groupMembersCount }}/5
                                        </span>
                                    </div>
                                </th>
                            @endfor
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @foreach($roleSlots as $slotKey => $slotLabel)
                            @php $isAdditional = $slotKey === \App\Models\CapstoneStudentPlot::SLOT_ADDITIONAL; @endphp
                            <tr class="{{ $isAdditional ? 'bg-slate-50/40 dark:bg-slate-800/20' : 'bg-white dark:bg-slate-900' }}">
                                <th scope="row" class="sticky left-0 z-10 px-4 py-3.5 border-r border-slate-200 dark:border-slate-700 {{ $isAdditional ? 'bg-slate-50 dark:bg-slate-800/80' : 'bg-white dark:bg-slate-900' }} align-middle">
                                    <p class="text-xs font-bold {{ $isAdditional ? 'text-slate-500 dark:text-slate-400' : 'text-slate-800 dark:text-slate-100' }}">
                                        {{ $slotLabel }}
                                    </p>
                                    @if($isAdditional)
                                        <p class="text-[11px] font-normal text-slate-400 dark:text-slate-500 mt-0.5">Opsional (anggota ke-5)</p>
                                    @endif
                                </th>

                                @for($g = 1; $g <= $groupCount; $g++)
                                    @php $plot = $matrix[$g][$slotKey] ?? null; @endphp
                                    <td class="p-2.5 border-r last:border-r-0 border-slate-200 dark:border-slate-800 align-top">
                                        @if($plot)
                                            @php
                                                $interest = $interestsByStudent->get($plot->student_id);
                                                $isExactMatch = $interest && ! $isAdditional && $interest->preferred_role === $slotKey;
                                                $slotSkillCol = $skillFieldBySlot[$slotKey] ?? null;
                                                $slotSkillVal = ($interest && $slotSkillCol) ? $interest->{$slotSkillCol} : null;
                                            @endphp
                                            <div class="group relative rounded-xl border border-slate-200 dark:border-slate-700/90 bg-slate-50/70 dark:bg-slate-800/60 p-2.5 pr-8 hover:border-slate-300 dark:hover:border-slate-600 transition-colors">
                                                <form
                                                    method="POST"
                                                    action="{{ route('capstone.student-plots.destroy', $plot) }}"
                                                    data-confirm="Hapus {{ $plot->student?->name ?? 'mahasiswa ini' }} dari Kelompok {{ $g }} ({{ $slotLabel }})?"
                                                    data-confirm-title="Hapus dari Plot Kelompok"
                                                    data-confirm-type="danger"
                                                    data-confirm-button="Ya, Hapus"
                                                    class="absolute top-2 right-2"
                                                >
                                                    @csrf
                                                    @method('DELETE')
                                                    <input type="hidden" name="groups" value="{{ $groupCount }}" />
                                                    <button
                                                        type="submit"
                                                        title="Hapus dari slot ini"
                                                        aria-label="Hapus {{ $plot->student?->name ?? 'mahasiswa' }} dari Kelompok {{ $g }}"
                                                        class="w-6 h-6 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:text-rose-300 dark:hover:bg-rose-950/50 flex items-center justify-center transition-colors cursor-pointer"
                                                    >
                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                                    </button>
                                                </form>

                                                <p class="font-bold text-slate-800 dark:text-slate-100 leading-snug break-words">
                                                    {{ $plot->student?->name ?? '-' }}
                                                </p>
                                                <p class="text-[11px] font-mono text-slate-500 dark:text-slate-400 mt-0.5">
                                                    {{ $plot->student?->identifier ?? '-' }}
                                                </p>

                                                <div class="mt-2 flex flex-wrap items-center gap-1">
                                                    @if($isExactMatch)
                                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                                                            Sesuai Minat
                                                        </span>
                                                    @elseif($interest)
                                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60" title="Minat pilihan: {{ $interest->role_label }}">
                                                            Minat: {{ $interest->role_label }}
                                                        </span>
                                                    @else
                                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-semibold bg-slate-100 text-slate-600 border border-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700">
                                                            Belum Survei
                                                        </span>
                                                    @endif

                                                    @if($slotSkillVal !== null)
                                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-bold font-mono bg-blue-50 text-blue-800 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60" title="Skor keahlian peran ini (1-5)">
                                                            Skor {{ $slotSkillVal }}/5
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>
                                        @else
                                            <button
                                                type="button"
                                                @click="openPlotModal({{ $g }}, @js($slotKey))"
                                                class="w-full min-h-[76px] rounded-xl border border-dashed border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900/50 hover:border-orange-400 hover:bg-orange-50/40 dark:hover:border-orange-600 dark:hover:bg-orange-950/20 text-slate-400 hover:text-orange-600 dark:text-slate-500 dark:hover:text-orange-400 flex items-center justify-center gap-1.5 text-xs font-semibold transition-colors cursor-pointer"
                                            >
                                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                                                <span>Plot</span>
                                            </button>
                                        @endif
                                    </td>
                                @endfor
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Unplotted Students Reference Card --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="p-4 sm:px-6 sm:py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 dark:border-slate-800">
                <div>
                    <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Daftar Mahasiswa Belum Diplot</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Menampilkan {{ $availableStudents->count() }} mahasiswa eligible / responden survei yang belum masuk ke kelompok mana pun.
                    </p>
                </div>

                <div class="relative w-full sm:w-64">
                    <svg class="w-4 h-4 text-slate-400 pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                    <input
                        type="text"
                        x-model="unplottedQuery"
                        placeholder="Cari nama, NPM, minat..."
                        class="w-full h-10 pl-10 pr-8 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 placeholder:text-slate-400 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                    />
                    <button
                        type="button"
                        x-show="unplottedQuery !== ''"
                        @click="unplottedQuery = ''"
                        aria-label="Hapus pencarian"
                        class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-left text-xs">
                    <thead class="bg-slate-50/70 dark:bg-slate-800/50">
                        <tr>
                            <th class="px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Mahasiswa</th>
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Minat Peran</th>
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-center">Skor (K / PM / SA / UX)</th>
                            <th class="px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-right">Aksi Cepat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <template x-for="student in filteredUnplotted" :key="student.id">
                            <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/30">
                                <td class="px-5 py-3 whitespace-nowrap">
                                    <p class="font-bold text-slate-800 dark:text-slate-100" x-text="student.name"></p>
                                    <p class="text-[11px] font-mono text-slate-500 dark:text-slate-400" x-text="student.npm"></p>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span
                                        x-show="student.has_interest"
                                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-blue-50 text-blue-800 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60"
                                        x-text="student.role_label"
                                    ></span>
                                    <span
                                        x-show="!student.has_interest"
                                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600 border border-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700"
                                    >Belum Survei</span>
                                </td>
                                <td class="px-4 py-3 text-center whitespace-nowrap">
                                    <template x-if="student.has_interest">
                                        <div class="inline-flex items-center gap-1.5 font-mono text-[11px] font-bold">
                                            <span title="Koding" class="px-2 py-0.5 rounded bg-blue-50 text-blue-800 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60" x-text="student.skill_coding"></span>
                                            <span title="Project Manager" class="px-2 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60" x-text="student.skill_pm"></span>
                                            <span title="System / Business Analyst" class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60" x-text="student.skill_analyst"></span>
                                            <span title="UI/UX" class="px-2 py-0.5 rounded bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60" x-text="student.skill_uiux"></span>
                                        </div>
                                    </template>
                                    <span x-show="!student.has_interest" class="text-slate-400 dark:text-slate-500">-</span>
                                </td>
                                <td class="px-5 py-3 text-right whitespace-nowrap">
                                    <button
                                        type="button"
                                        @click="openPlotModalForStudent(student)"
                                        class="h-8 px-3 rounded-lg bg-white hover:bg-orange-50 text-slate-700 hover:text-orange-700 border border-slate-200 hover:border-orange-300 dark:bg-slate-900 dark:hover:bg-orange-950/30 dark:text-slate-200 dark:hover:text-orange-300 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1 transition-colors cursor-pointer"
                                    >
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                                        <span>Plot ke Kelompok</span>
                                    </button>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="filteredUnplotted.length === 0">
                            <td colspan="4" class="px-6 py-8 text-center text-xs text-slate-500 dark:text-slate-400">
                                Tidak ada mahasiswa belum terplot yang sesuai pencarian.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Modal: Plot Mahasiswa Manual --}}
        <div
            x-show="showPlotModal"
            x-cloak
            @keydown.escape.window="showPlotModal = false"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
            role="dialog"
            aria-modal="true"
            aria-labelledby="plot-modal-title"
        >
            <div @click.outside="showPlotModal = false" class="w-full max-w-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3">
                    <div>
                        <h3 id="plot-modal-title" class="text-base font-bold text-slate-800 dark:text-slate-100">
                            Plot Mahasiswa ke Kelompok
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            Pilih mahasiswa yang akan ditempatkan pada slot kelompok Capstone Project.
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="showPlotModal = false"
                        aria-label="Tutup modal"
                        class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 dark:hover:text-slate-200 dark:hover:bg-slate-800 flex items-center justify-center cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('capstone.student-plots.store') }}" class="p-5 space-y-4">
                    @csrf
                    <input type="hidden" name="academic_period_id" value="{{ $selectedPeriodId }}" />

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="modal_group_number" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">
                                Kelompok <span class="text-rose-600">*</span>
                            </label>
                            <select
                                id="modal_group_number"
                                name="group_number"
                                x-model="plotGroup"
                                required
                                class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs sm:text-sm text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                            >
                                @for($g = 1; $g <= max($groupCount + 2, 10); $g++)
                                    <option value="{{ $g }}">Kelompok {{ $g }}</option>
                                @endfor
                            </select>
                        </div>

                        <div>
                            <label for="modal_role_slot" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">
                                Peran / Posisi <span class="text-rose-600">*</span>
                            </label>
                            <select
                                id="modal_role_slot"
                                name="role_slot"
                                x-model="plotRole"
                                required
                                class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs sm:text-sm text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                            >
                                @foreach($roleSlots as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="modal_student_search" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">
                            Cari Mahasiswa
                        </label>
                        <input
                            id="modal_student_search"
                            type="text"
                            x-model="modalSearch"
                            placeholder="Ketik nama, NPM, atau minat peran untuk menyaring daftar..."
                            class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 placeholder:text-slate-400 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                        />
                    </div>

                    <div>
                        <label for="modal_student_id" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">
                            Pilih Mahasiswa <span class="text-rose-600">*</span>
                        </label>
                        <select
                            id="modal_student_id"
                            name="student_id"
                            x-model="plotStudentId"
                            required
                            class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                        >
                            <option value="">-- Pilih Mahasiswa --</option>
                            <template x-for="student in filteredModalStudents" :key="student.id">
                                <option :value="String(student.id)" x-text="student.label"></option>
                            </template>
                        </select>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                            Responden survei minat peran diurutkan paling atas.
                        </p>
                    </div>

                    <div>
                        <label for="modal_notes" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">
                            Catatan (Opsional)
                        </label>
                        <input
                            id="modal_notes"
                            type="text"
                            name="notes"
                            maxlength="255"
                            placeholder="Catatan penempatan jika diperlukan"
                            class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs sm:text-sm text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                        />
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-2">
                        <button
                            type="button"
                            @click="showPlotModal = false"
                            class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 text-white text-xs font-semibold shadow-sm cursor-pointer"
                        >
                            Simpan Plot
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal: Auto-Plot dari Minat Peran --}}
        <div
            x-show="showAutoPlotModal"
            x-cloak
            @keydown.escape.window="showAutoPlotModal = false"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
            role="dialog"
            aria-modal="true"
            aria-labelledby="auto-plot-modal-title"
        >
            <div @click.outside="showAutoPlotModal = false" class="w-full max-w-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3">
                    <div>
                        <h3 id="auto-plot-modal-title" class="text-base font-bold text-slate-800 dark:text-slate-100">
                            Auto-Plot dari Minat Peran
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            Distribusi otomatis responden survei yang belum diplot.
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="showAutoPlotModal = false"
                        aria-label="Tutup modal"
                        class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 dark:hover:text-slate-200 dark:hover:bg-slate-800 flex items-center justify-center cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('capstone.student-plots.auto-plot') }}" class="p-5 space-y-4">
                    @csrf
                    <input type="hidden" name="academic_period_id" value="{{ $selectedPeriodId }}" />

                    <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 text-xs text-slate-600 dark:text-slate-300 space-y-1.5">
                        <p>Sistem akan menempatkan responden <strong>Hasil Minat Peran Mahasiswa</strong> yang belum diplot dengan prioritas:</p>
                        <ol class="list-decimal list-inside space-y-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                            <li>Sesuai pilihan minat peran utama &amp; skor keahlian tertinggi.</li>
                            <li>Mengisi slot inti yang masih kosong berdasarkan skor keahlian terbaik.</li>
                            <li>Sisa mahasiswa ditempatkan pada baris Anggota Tambahan (ke-5) atau kelompok baru.</li>
                        </ol>
                    </div>

                    <div>
                        <label for="auto_group_count" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">
                            Jumlah Kelompok Target (Opsional)
                        </label>
                        <input
                            id="auto_group_count"
                            type="number"
                            name="group_count"
                            min="1"
                            max="50"
                            placeholder="Kosongkan untuk otomatis (responden / 4)"
                            class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs sm:text-sm text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                        />
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-2">
                        <button
                            type="button"
                            @click="showAutoPlotModal = false"
                            class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 cursor-pointer"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                            <span>Jalankan Auto-Plot</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        window.__capstoneAvailableStudents = @js($studentPickerOptions);

        function capstoneStudentPlotPage() {
            return {
                students: Array.isArray(window.__capstoneAvailableStudents) ? window.__capstoneAvailableStudents : [],
                showPlotModal: false,
                showAutoPlotModal: false,
                plotGroup: '1',
                plotRole: 'project_manager',
                plotStudentId: '',
                modalSearch: '',
                unplottedQuery: '',

                openPlotModal(group, role) {
                    this.plotGroup = String(group);
                    this.plotRole = String(role);
                    this.plotStudentId = '';
                    this.modalSearch = '';
                    this.showPlotModal = true;
                },

                openPlotModalForStudent(student) {
                    this.plotGroup = '1';
                    this.plotRole = student.preferred_role ? student.preferred_role : 'project_manager';
                    this.modalSearch = '';
                    this.plotStudentId = String(student.id);
                    this.showPlotModal = true;
                },

                get filteredModalStudents() {
                    const q = this.modalSearch.trim().toLowerCase();
                    if (!q) return this.students;
                    return this.students.filter((s) =>
                        s.name.toLowerCase().includes(q) ||
                        s.npm.toLowerCase().includes(q) ||
                        s.role_label.toLowerCase().includes(q)
                    );
                },

                get filteredUnplotted() {
                    const q = this.unplottedQuery.trim().toLowerCase();
                    if (!q) return this.students;
                    return this.students.filter((s) =>
                        s.name.toLowerCase().includes(q) ||
                        s.npm.toLowerCase().includes(q) ||
                        s.role_label.toLowerCase().includes(q)
                    );
                },
            };
        }
    </script>
</x-app-layout>

<x-app-layout>
    <x-slot name="header">
        <div class="w-full flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <x-breadcrumb :items="[
                    ['label' => 'Portal Modul', 'route' => route('portal.index')],
                    ['label' => 'Bimbingan Capstone Project', 'route' => route('capstone.index')],
                    ['label' => 'Luaran Capstone', 'route' => null],
                ]" />
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight mt-1">
                    Luaran Capstone
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    @if($isMahasiswa)
                        Lengkapi seluruh 10 tautan wajib Output Capstone kelompok Anda menggunakan tautan Google Drive yang dapat diakses dosen.
                    @else
                        Tinjau kelengkapan 10 tautan wajib Output Capstone setiap kelompok.
                    @endif
                </p>
            </div>
        </div>
    </x-slot>

    @php
        $totalDeliverables = \App\Models\CapstoneProject::DELIVERABLE_COUNT;
    @endphp

    <div class="space-y-5 pb-12">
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
                <p class="text-xs font-bold text-rose-800 dark:text-rose-200">Mohon periksa kembali isian (seluruh {{ $totalDeliverables }} output wajib diisi):</p>
                <ul class="list-disc list-inside text-xs text-rose-700 dark:text-rose-300 space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Dosen / Kaprodi Filter & Compact Group Pill Switcher --}}
        @if(! $isMahasiswa)
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <form method="GET" action="{{ route('capstone.deliverables.index') }}" class="p-3.5 sm:px-5 sm:py-3.5 bg-slate-50/60 dark:bg-slate-800/40 {{ $projectSummaries->count() > 1 ? 'border-b border-slate-100 dark:border-slate-800' : '' }} grid grid-cols-1 sm:grid-cols-2 lg:flex lg:items-center gap-2.5">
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
                                @php
                                    $isActiveSum = $selectedProject && $selectedProject->id === $sum['id'];
                                    $filledCount = (int) $sum['filled_count'];
                                @endphp
                                <a href="{{ route('capstone.deliverables.index', array_filter(['period_id' => $periodFilter, 'search' => $search, 'project_id' => $sum['id']])) }}"
                                   title="{{ $sum['title'] }}"
                                   class="h-8 px-3 rounded-full border text-xs font-semibold inline-flex items-center gap-1.5 transition-colors shrink-0 {{ $isActiveSum ? 'border-orange-500 bg-orange-50 text-orange-700 dark:border-orange-500 dark:bg-orange-950/40 dark:text-orange-300' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:border-orange-300 dark:hover:border-orange-700' }}">
                                    <span>{{ $sum['team_name'] }}</span>
                                    <span class="text-[10px] font-bold tabular-nums {{ $filledCount >= $totalDeliverables ? 'text-emerald-600 dark:text-emerald-400' : ($isActiveSum ? 'text-orange-600 dark:text-orange-300' : 'text-slate-400 dark:text-slate-500') }}">
                                        {{ $filledCount }}/{{ $totalDeliverables }}
                                    </span>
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
                        Pastikan proyek kelompok Anda sudah diinput melalui menu <strong>Kelompok Capstone</strong> untuk mengelola tautan luaran.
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
                $deliverableItems = [];
                foreach (\App\Models\CapstoneProject::deliverableDefinitions() as $field => $meta) {
                    $deliverableItems[$field] = array_merge($meta, [
                        'url' => $selectedProject->{$field},
                    ]);
                }
                $filledDeliverables = collect($deliverableItems)->filter(fn ($item) => filled($item['url']))->count();
                $completionPct = (int) round(($filledDeliverables / $totalDeliverables) * 100);
                $supervisorNames = $selectedProject->supervisor?->name
                    ? [$selectedProject->supervisor->name]
                    : $plottedLecturers->pluck('dosen.name')->filter()->values()->all();
                $projBadge = $selectedProject->status_badge;
            @endphp

            {{-- Unified Workspace Card: Project Identity Header + Progress Meter + 2-Column Output Grid --}}
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                {{-- Header: Project Identity (Left) + Completeness Meter (Right) --}}
                <div class="px-5 py-4 sm:px-6 sm:py-5 bg-slate-50/70 dark:bg-slate-800/40 border-b border-slate-100 dark:border-slate-800 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="min-w-0 space-y-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-orange-50 text-orange-700 border border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800/60">
                                {{ $selectedProject->team_name }}
                            </span>
                            @if($selectedProject->academicPeriod)
                                <span class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ $selectedProject->academicPeriod->name }}</span>
                            @endif
                            <x-status-badge :type="$projBadge['type']" :label="$projBadge['label']" />
                            @if($selectedProject->presentation_date)
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-blue-50 text-blue-700 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                                    <span>{{ $selectedProject->presentation_date->locale('id')->translatedFormat('d M Y') }}</span>
                                </span>
                            @endif
                        </div>

                        <h2 class="text-base sm:text-lg font-bold text-slate-800 dark:text-slate-100 leading-snug">
                            {{ $selectedProject->title }}
                        </h2>

                        <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                            <span class="text-slate-500 dark:text-slate-400 font-medium">Pembimbing:</span>
                            @forelse($supervisorNames as $supName)
                                <span class="px-2 py-0.5 rounded-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-medium">
                                    {{ $supName }}
                                </span>
                            @empty
                                <span class="text-slate-400 dark:text-slate-500">Belum ditetapkan</span>
                            @endforelse
                        </div>
                    </div>

                    {{-- Right Side: Output Completeness Meter --}}
                    <div class="w-full lg:w-64 shrink-0 p-3.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700/80 space-y-2">
                        <div class="flex items-baseline justify-between gap-2">
                            <span class="text-xs font-bold text-slate-700 dark:text-slate-200 tabular-nums">
                                {{ $filledDeliverables }}/{{ $totalDeliverables }} Output Terisi
                            </span>
                            <span class="text-sm font-extrabold tabular-nums {{ $filledDeliverables >= $totalDeliverables ? 'text-emerald-600 dark:text-emerald-400' : 'text-orange-600 dark:text-orange-400' }}">
                                {{ $completionPct }}%
                            </span>
                        </div>
                        <div class="h-2 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                            <div class="h-full rounded-full transition-all {{ $filledDeliverables >= $totalDeliverables ? 'bg-emerald-500' : ($filledDeliverables > 0 ? 'bg-amber-500' : 'bg-slate-300 dark:bg-slate-600') }}" style="width: {{ $completionPct }}%"></div>
                        </div>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">
                            @if($filledDeliverables >= $totalDeliverables)
                                Seluruh output wajib telah lengkap.
                            @else
                                Kurang {{ $totalDeliverables - $filledDeliverables }} tautan output wajib lagi.
                            @endif
                        </p>
                    </div>
                </div>

                {{-- Body: 2-Column Output Grid --}}
                @if($canEditDeliverables)
                    <form method="POST" action="{{ route('capstone.projects.deliverables', $selectedProject) }}">
                        @csrf
                        @method('PUT')

                        <div class="p-5 sm:p-6 space-y-5">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div>
                                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">
                                        Daftar Output Capstone (Wajib)
                                    </h3>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                                        Seluruh {{ $totalDeliverables }} tautan wajib diisi menggunakan link Google Drive aktif.
                                    </p>
                                </div>
                                <div class="px-3 py-2 rounded-xl bg-blue-50/70 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-800/60 flex items-center gap-2 text-[11px] text-blue-800 dark:text-blue-200 shrink-0">
                                    <svg class="w-4 h-4 shrink-0 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                    <span>Atur izin Google Drive: <strong>Siapa saja yang memiliki tautan dapat melihat</strong></span>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                @foreach($deliverableItems as $field => $meta)
                                    @php $hasUrl = filled($meta['url']); @endphp
                                    <div class="p-4 rounded-xl bg-slate-50/60 dark:bg-slate-800/35 border @error($field) border-rose-300 dark:border-rose-700 @else border-slate-200/80 dark:border-slate-700/70 @enderror space-y-2.5 flex flex-col justify-between">
                                        <div class="flex items-start justify-between gap-2.5">
                                            <div class="flex items-start gap-2.5 min-w-0">
                                                <span class="w-6 h-6 rounded-lg text-[11px] font-bold inline-flex items-center justify-center shrink-0 tabular-nums mt-0.5 {{ $hasUrl ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700' }}">
                                                    @if($hasUrl)
                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                                                    @else
                                                        {{ $meta['number'] }}
                                                    @endif
                                                </span>
                                                <label for="{{ $field }}" class="text-xs font-bold text-slate-800 dark:text-slate-100 leading-snug pt-0.5">
                                                    {{ $meta['label'] }} <span class="text-rose-600" aria-hidden="true">*</span>
                                                </label>
                                            </div>
                                            @if($hasUrl)
                                                <a href="{{ $meta['url'] }}" target="_blank" rel="noopener noreferrer"
                                                   class="h-6 px-2 rounded-md bg-blue-50 hover:bg-blue-100 text-blue-700 dark:bg-blue-950/40 dark:hover:bg-blue-900/50 dark:text-blue-300 border border-blue-200 dark:border-blue-800/60 text-[10px] font-bold inline-flex items-center gap-1 shrink-0 transition-colors">
                                                    <span>Buka</span>
                                                    <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 3h7v7m0-7L10 14" /></svg>
                                                </a>
                                            @else
                                                <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60 shrink-0">Wajib</span>
                                            @endif
                                        </div>

                                        <div class="space-y-1">
                                            <input id="{{ $field }}" type="url" name="{{ $field }}" value="{{ old($field, $meta['url']) }}" placeholder="{{ $meta['placeholder'] }}" required
                                                   class="w-full h-10 rounded-xl border @error($field) border-rose-400 dark:border-rose-600 @else border-slate-200 dark:border-slate-700 @enderror bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20">
                                            @error($field)
                                                <p class="text-[11px] font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                            @else
                                                <p class="text-[11px] text-slate-500 dark:text-slate-400 leading-snug">{{ $meta['desc'] }}</p>
                                            @enderror
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        {{-- Footer Action Bar --}}
                        <div class="px-5 py-4 sm:px-6 bg-slate-50/70 dark:bg-slate-800/40 border-t border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            @if($isManager)
                                <div class="flex flex-wrap items-center gap-2">
                                    <label for="presentation_date" class="text-xs font-semibold text-slate-700 dark:text-slate-200 whitespace-nowrap">Tanggal Presentasi / Demo:</label>
                                    <input id="presentation_date" type="date" name="presentation_date" value="{{ old('presentation_date', $selectedProject->presentation_date?->toDateString()) }}"
                                           class="h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                                </div>
                            @else
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    Pastikan seluruh {{ $totalDeliverables }} kolom bertanda <strong class="text-rose-600">*</strong> telah terisi tautan valid sebelum menyimpan.
                                </p>
                            @endif

                            <button type="submit" class="w-full sm:w-auto h-10 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer transition-colors whitespace-nowrap">
                                Simpan Seluruh Output Capstone
                            </button>
                        </div>
                    </form>
                @else
                    <div class="p-5 sm:p-6 space-y-4">
                        <div>
                            <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Daftar Output Capstone (Wajib)</h3>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Tampilan baca-saja tautan output yang dikumpulkan kelompok.</p>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5 text-xs">
                            @foreach($deliverableItems as $meta)
                                @php $hasUrl = filled($meta['url']); @endphp
                                <div class="p-4 rounded-xl bg-slate-50/60 dark:bg-slate-800/35 border border-slate-200/80 dark:border-slate-700/70 flex items-center justify-between gap-3">
                                    <div class="flex items-start gap-2.5 min-w-0">
                                        <span class="w-6 h-6 rounded-lg text-[11px] font-bold inline-flex items-center justify-center shrink-0 tabular-nums mt-0.5 {{ $hasUrl ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-white dark:bg-slate-900 text-slate-500 dark:text-slate-400 border border-slate-200 dark:border-slate-700' }}">
                                            @if($hasUrl)
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                                            @else
                                                {{ $meta['number'] }}
                                            @endif
                                        </span>
                                        <div class="min-w-0">
                                            <p class="font-bold text-slate-800 dark:text-slate-100 leading-snug">{{ $meta['label'] }}</p>
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 truncate">{{ $meta['url'] ?: 'Belum diunggah oleh kelompok.' }}</p>
                                        </div>
                                    </div>
                                    @if($hasUrl)
                                        <a href="{{ $meta['url'] }}" target="_blank" rel="noopener noreferrer"
                                           class="h-8 px-3 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 dark:bg-blue-950/40 dark:hover:bg-blue-900/50 dark:text-blue-300 border border-blue-200 dark:border-blue-800/60 text-[11px] font-semibold inline-flex items-center gap-1 shrink-0 transition-colors">
                                            <span>Buka</span>
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 3h7v7m0-7L10 14" /></svg>
                                        </a>
                                    @else
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-amber-50 text-amber-800 dark:bg-amber-950/40 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60 shrink-0">Belum ada</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </section>
        @endif
    </div>
</x-app-layout>

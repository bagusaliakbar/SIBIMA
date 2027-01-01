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
                <p class="text-xs font-bold text-rose-800 dark:text-rose-200">Mohon periksa kembali isian (seluruh {{ $totalDeliverables }} output wajib diisi):</p>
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
                <form method="GET" action="{{ route('capstone.deliverables.index') }}" class="px-5 py-3.5 bg-slate-50/60 dark:bg-slate-800/40 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center gap-3">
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
                                @php
                                    $isActiveSum = $selectedProject && $selectedProject->id === $sum['id'];
                                    $filledCount = (int) $sum['filled_count'];
                                    $linkBadgeClass = $filledCount >= $totalDeliverables
                                        ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60'
                                        : ($filledCount > 0
                                            ? 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60'
                                            : 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700');
                                @endphp
                                <a href="{{ route('capstone.deliverables.index', array_filter(['period_id' => $periodFilter, 'search' => $search, 'project_id' => $sum['id']])) }}"
                                   class="w-56 p-3 rounded-xl border transition-colors shrink-0 {{ $isActiveSum ? 'border-orange-400 bg-orange-50/60 dark:border-orange-600 dark:bg-orange-950/30 ring-2 ring-orange-500/15' : 'border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 hover:border-orange-300 dark:hover:border-orange-700' }}">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">{{ $sum['team_name'] }}</p>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border tabular-nums shrink-0 {{ $linkBadgeClass }}">
                                            {{ $filledCount }}/{{ $totalDeliverables }}
                                        </span>
                                    </div>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate mt-0.5">{{ $sum['title'] }}</p>
                                    <div class="mt-2 h-1.5 rounded-full bg-slate-200 dark:bg-slate-700 overflow-hidden">
                                        <div class="h-full rounded-full {{ $filledCount >= $totalDeliverables ? 'bg-emerald-500' : ($filledCount > 0 ? 'bg-amber-500' : 'bg-slate-300 dark:bg-slate-600') }}" style="width: {{ ($filledCount / $totalDeliverables) * 100 }}%"></div>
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
            @endphp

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
                    <a href="{{ route('capstone.evaluations.index', $isMahasiswa ? [] : ['project_id' => $selectedProject->id]) }}"
                       class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors whitespace-nowrap">
                        <svg class="w-4 h-4 text-slate-500 dark:text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        <span>Penilaian Capstone</span>
                    </a>
                </div>
            </section>

            {{-- Main 2-Column Content --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                {{-- Left Column: Deliverables Form / Read-Only Detail --}}
                <div class="lg:col-span-7 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
                    <div class="flex items-center justify-between gap-2 border-b border-slate-100 dark:border-slate-800 pb-3">
                        <div>
                            <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">
                                Daftar Output Capstone (Wajib)
                            </h3>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                                Seluruh {{ $totalDeliverables }} tautan wajib diisi menggunakan link Google Drive aktif.
                            </p>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border tabular-nums shrink-0 {{ $filledDeliverables >= $totalDeliverables ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : ($filledDeliverables > 0 ? 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60' : 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700') }}">
                            {{ $filledDeliverables }}/{{ $totalDeliverables }} Terisi
                        </span>
                    </div>

                    @if($canEditDeliverables)
                        <div class="p-3.5 rounded-xl bg-blue-50/70 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-800/60 flex items-start gap-2.5 text-xs text-blue-800 dark:text-blue-200">
                            <svg class="w-4 h-4 shrink-0 mt-0.5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            <span>Pastikan seluruh tautan Google Drive sudah diatur ke akses <strong>"Siapa saja yang memiliki tautan dapat melihat"</strong>. Semua kolom bertanda <strong class="text-rose-600 dark:text-rose-400">*</strong> wajib diisi sebelum menyimpan.</span>
                        </div>

                        <form method="POST" action="{{ route('capstone.projects.deliverables', $selectedProject) }}" class="space-y-4">
                            @csrf
                            @method('PUT')
                            @foreach($deliverableItems as $field => $meta)
                                <div class="space-y-1.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <label for="{{ $field }}" class="text-xs font-semibold text-slate-700 dark:text-slate-200">
                                            {{ $meta['number'] }}. {{ $meta['label'] }} <span class="text-rose-600" aria-hidden="true">*</span>
                                        </label>
                                        @if($meta['url'])
                                            <a href="{{ $meta['url'] }}" target="_blank" rel="noopener noreferrer" class="text-[11px] font-semibold text-blue-600 dark:text-blue-400 hover:underline inline-flex items-center gap-1 shrink-0">
                                                <span>Buka Tautan</span>
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 3h7v7m0-7L10 14M5 5v14a2 2 0 002 2h14" /></svg>
                                            </a>
                                        @endif
                                    </div>
                                    <input id="{{ $field }}" type="url" name="{{ $field }}" value="{{ old($field, $meta['url']) }}" placeholder="{{ $meta['placeholder'] }}" required
                                           class="w-full h-10 rounded-xl border @error($field) border-rose-400 dark:border-rose-600 @else border-slate-200 dark:border-slate-700 @enderror bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20">
                                    @error($field)
                                        <p class="text-[11px] font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                    @else
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $meta['desc'] }}</p>
                                    @enderror
                                </div>
                            @endforeach

                            @if($isManager)
                                <div class="pt-2 border-t border-slate-100 dark:border-slate-800">
                                    <label for="presentation_date" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Tanggal Presentasi / Demo</label>
                                    <input id="presentation_date" type="date" name="presentation_date" value="{{ old('presentation_date', $selectedProject->presentation_date?->toDateString()) }}"
                                           class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                                </div>
                            @endif

                            <button type="submit" class="w-full h-10 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer transition-colors">
                                Simpan Seluruh Output Capstone
                            </button>
                        </form>
                    @else
                        <div class="space-y-2.5 text-xs">
                            @foreach($deliverableItems as $meta)
                                <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-700/70 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="font-bold text-slate-800 dark:text-slate-100">{{ $meta['number'] }}. {{ $meta['label'] }}</p>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 truncate">{{ $meta['url'] ?: $meta['desc'] }}</p>
                                    </div>
                                    @if($meta['url'])
                                        <a href="{{ $meta['url'] }}" target="_blank" rel="noopener noreferrer"
                                           class="h-8 px-3 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 dark:bg-blue-950/40 dark:hover:bg-blue-900/50 dark:text-blue-300 border border-blue-200 dark:border-blue-800/60 text-[11px] font-semibold inline-flex items-center gap-1 shrink-0 transition-colors">
                                            <span>Buka</span>
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 3h7v7m0-7L10 14" /></svg>
                                        </a>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-800 dark:bg-amber-950/40 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60 shrink-0">Belum ada</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Right Column: Deliverable Completeness Summary --}}
                <div class="lg:col-span-5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 border-b border-slate-100 dark:border-slate-800 pb-3">
                        Ringkasan Kelengkapan
                    </h3>

                    <div class="p-4 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-700/70 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold text-slate-600 dark:text-slate-300">Progres Pengumpulan Output</span>
                            <span class="text-sm font-extrabold {{ $filledDeliverables >= $totalDeliverables ? 'text-emerald-600 dark:text-emerald-400' : 'text-orange-600 dark:text-orange-400' }} tabular-nums">{{ $completionPct }}%</span>
                        </div>
                        <div class="h-2.5 rounded-full bg-slate-200 dark:bg-slate-700 overflow-hidden">
                            <div class="h-full rounded-full transition-all {{ $filledDeliverables >= $totalDeliverables ? 'bg-emerald-500' : ($filledDeliverables > 0 ? 'bg-amber-500' : 'bg-slate-300 dark:bg-slate-600') }}" style="width: {{ $completionPct }}%"></div>
                        </div>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">
                            {{ $filledDeliverables }} dari {{ $totalDeliverables }} komponen output wajib sudah memiliki tautan aktif.
                        </p>
                    </div>

                    <ul class="space-y-2 text-xs">
                        @foreach($deliverableItems as $meta)
                            <li class="flex items-center justify-between gap-2.5 p-2.5 rounded-xl bg-slate-50/50 dark:bg-slate-800/30 border border-slate-100 dark:border-slate-700/60">
                                <div class="flex items-center gap-2 min-w-0">
                                    @if($meta['url'])
                                        <span class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300 flex items-center justify-center shrink-0">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                                        </span>
                                    @else
                                        <span class="w-5 h-5 rounded-full bg-slate-200 text-slate-500 dark:bg-slate-700 dark:text-slate-400 flex items-center justify-center shrink-0">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l2 2" /></svg>
                                        </span>
                                    @endif
                                    <span class="font-medium text-slate-700 dark:text-slate-200 truncate">{{ $meta['number'] }}. {{ $meta['label'] }}</span>
                                </div>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border shrink-0 {{ $meta['url'] ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60' }}">
                                    {{ $meta['url'] ? 'Tersedia' : 'Wajib' }}
                                </span>
                            </li>
                        @endforeach
                    </ul>

                    @if($selectedProject->presentation_date)
                        <div class="p-3.5 rounded-xl bg-blue-50/70 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-800/60 flex items-center justify-between gap-2 text-xs">
                            <span class="font-semibold text-blue-800 dark:text-blue-200">Jadwal Presentasi / Demo</span>
                            <span class="font-bold text-blue-900 dark:text-blue-100">{{ $selectedProject->presentation_date->locale('id')->translatedFormat('d M Y') }}</span>
                        </div>
                    @endif

                    <div class="pt-1 border-t border-slate-100 dark:border-slate-800">
                        <a href="{{ route('capstone.report.index') }}"
                           class="w-full h-10 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 transition-colors">
                            <svg class="w-4 h-4 text-slate-500 dark:text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>
                            <span>Buka Laporan Capstone</span>
                        </a>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>

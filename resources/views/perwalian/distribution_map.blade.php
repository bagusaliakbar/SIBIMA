<x-app-layout>
    @push('styles')
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/maplibre-gl@4.7.1/dist/maplibre-gl.css" crossorigin="" />
        <style>
            #student-distribution-map {
                font-family: 'Inter', sans-serif;
                z-index: 0;
            }
            .maplibregl-popup-content {
                border-radius: 14px;
                padding: 12px 14px;
                box-shadow: 0 12px 28px -8px rgba(15, 23, 42, 0.25);
            }
            .dark .maplibregl-popup-content {
                background-color: #0f172a;
                color: #e2e8f0;
                border: 1px solid #1e293b;
            }
            .dark .maplibregl-popup-anchor-bottom .maplibregl-popup-tip { border-top-color: #0f172a; }
            .dark .maplibregl-popup-anchor-top .maplibregl-popup-tip { border-bottom-color: #0f172a; }
            .dark .maplibregl-popup-anchor-left .maplibregl-popup-tip { border-right-color: #0f172a; }
            .dark .maplibregl-popup-anchor-right .maplibregl-popup-tip { border-left-color: #0f172a; }
            .dark .maplibregl-popup-close-button { color: #94a3b8; }
            .region-bubble-marker {
                border-radius: 9999px;
                display: flex;
                align-items: center;
                justify-content: center;
                color: #ffffff;
                font-weight: 700;
                font-size: 11px;
                cursor: pointer;
                transition: transform 0.15s ease, box-shadow 0.15s ease;
                box-shadow: 0 4px 12px rgba(15, 23, 42, 0.22);
            }
            .region-bubble-marker:hover {
                transform: scale(1.1);
                box-shadow: 0 6px 16px rgba(15, 23, 42, 0.32);
            }
        </style>
    @endpush

    <x-slot name="header">
        <div class="w-full flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <x-breadcrumb :items="[
                    ['label' => 'Portal Modul', 'route' => route('portal.index')],
                    ['label' => 'Perwalian Akademik', 'route' => route('perwalian.index')],
                    ['label' => 'Peta Sebaran Mahasiswa', 'route' => null],
                ]" />
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                    Peta Sebaran Mahasiswa
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    @if($isAdminOrKaprodi)
                        Visualisasi geografis domisili mahasiswa aktif berdasarkan kecamatan dan kabupaten/kota.
                    @else
                        Visualisasi geografis domisili mahasiswa bimbingan PA Anda berdasarkan kecamatan dan kabupaten/kota.
                    @endif
                </p>
            </div>
        </div>
    </x-slot>
@php
    $summary = $mapData['summary'];
    $regions = $mapData['regions'];
    $unmappedStudents = $mapData['unmapped_students'];
    $noAddressStudents = $mapData['no_address_students'];
    $unmappedRegionCount = $mapData['unmapped_region_count'];
    $mappedPct = $summary['total_students'] > 0
        ? round(($summary['mapped_students'] / $summary['total_students']) * 100, 1)
        : 0;
    $subangPct = $summary['mapped_students'] > 0
        ? round(($summary['subang_count'] / $summary['mapped_students']) * 100, 1)
        : 0;
    $outsidePct = $summary['mapped_students'] > 0
        ? round(($summary['outside_subang_count'] / $summary['mapped_students']) * 100, 1)
        : 0;
    $hasActiveFilter = $filters['study_program'] !== '' || $filters['entry_year'] !== '' || $filters['advisor_id'] !== '';
@endphp

<div data-tour="perwalian-map-content" class="space-y-6" x-data="{ unmappedTab: '{{ count($unmappedStudents) > 0 ? 'unmapped' : 'no_address' }}', showUnmapped: false }">
    {{-- Status Alert --}}
    @if(session('status'))
        <div class="rounded-2xl border border-emerald-200 dark:border-emerald-800/60 bg-emerald-50 dark:bg-emerald-950/40 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-300 flex items-center gap-3">
            <svg class="w-5 h-5 shrink-0 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    {{-- Header 2-Tier Enterprise Card --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
        {{-- Tier 1: Title & Primary Actions --}}
        <div class="px-5 py-4 sm:px-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2.5">
                    <span class="w-9 h-9 rounded-xl bg-orange-50 dark:bg-orange-950/50 border border-orange-200/80 dark:border-orange-800/60 text-orange-600 dark:text-orange-400 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </span>
                    <div>
                        <h1 class="text-base sm:text-lg font-bold text-slate-800 dark:text-slate-100">Peta Sebaran Mahasiswa</h1>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            @if($isAdminOrKaprodi)
                                Visualisasi geografis domisili mahasiswa aktif berdasarkan kecamatan dan kabupaten/kota.
                            @else
                                Visualisasi geografis domisili mahasiswa bimbingan PA Anda berdasarkan kecamatan dan kabupaten/kota.
                            @endif
                        </p>
                    </div>
                </div>
            </div>

            @if($isAdminOrKaprodi)
                <div class="flex flex-wrap items-center gap-2.5">
                    @if($unmappedRegionCount > 0)
                        <form method="POST" action="{{ route('perwalian.map.geocode') }}">
                            @csrf
                            <button type="submit"
                                    class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 text-white text-xs font-semibold shadow-sm transition-colors inline-flex items-center gap-2 cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                </svg>
                                <span>Perbarui Koordinat ({{ $unmappedRegionCount }} Wilayah)</span>
                            </button>
                        </form>
                    @endif

                    <a href="{{ route('perwalian.neo-feeder.index') }}"
                       class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold transition-colors inline-flex items-center gap-2">
                        <svg class="w-4 h-4 text-slate-500 dark:text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                        </svg>
                        <span>Sinkron Biodata Feeder</span>
                    </a>
                </div>
            @endif
        </div>

        {{-- Tier 2: Uniform h-10 Filter Toolbar --}}
        <div class="px-5 py-3.5 sm:px-6 border-t border-slate-100 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40">
            <form method="GET" action="{{ route('perwalian.map.index') }}" class="flex flex-wrap items-center gap-2.5">
                <div class="w-full sm:w-52">
                    <select name="study_program" aria-label="Filter Program Studi"
                            class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 px-3 focus:border-orange-500 focus:ring-orange-500">
                        <option value="">Semua Program Studi</option>
                        @foreach($studyPrograms as $prodi)
                            <option value="{{ $prodi }}" @selected($filters['study_program'] === $prodi)>{{ $prodi }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="w-full sm:w-40">
                    <select name="entry_year" aria-label="Filter Angkatan"
                            class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 px-3 focus:border-orange-500 focus:ring-orange-500">
                        <option value="">Semua Angkatan</option>
                        @foreach($entryYears as $year)
                            <option value="{{ $year }}" @selected($filters['entry_year'] === (string) $year)>Angkatan {{ $year }}</option>
                        @endforeach
                    </select>
                </div>

                @if($isAdminOrKaprodi)
                    <div class="w-full sm:w-56">
                        <select name="advisor_id" aria-label="Filter Dosen PA"
                                class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 px-3 focus:border-orange-500 focus:ring-orange-500">
                            <option value="">Semua Dosen PA</option>
                            @foreach($advisors as $advisor)
                                <option value="{{ $advisor->id }}" @selected($filters['advisor_id'] === (string) $advisor->id)>{{ $advisor->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <button type="submit"
                        class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 text-white text-xs font-semibold shadow-sm transition-colors inline-flex items-center gap-1.5 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                    </svg>
                    <span>Terapkan</span>
                </button>

                @if($hasActiveFilter)
                    <a href="{{ route('perwalian.map.index') }}"
                       class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold transition-colors inline-flex items-center">
                        Reset
                    </a>
                @endif
            </form>
        </div>
    </div>

    {{-- 4 KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Mahasiswa</span>
                <span class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </span>
            </div>
            <p class="mt-2.5 text-2xl font-bold text-slate-800 dark:text-slate-100">{{ number_format($summary['total_students']) }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ number_format($summary['with_address']) }} memiliki data alamat</p>
        </div>

        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Terpetakan di Peta</span>
                <span class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </span>
            </div>
            <p class="mt-2.5 text-2xl font-bold text-slate-800 dark:text-slate-100">{{ number_format($summary['mapped_students']) }}</p>
            <p class="mt-1 text-xs text-emerald-700 dark:text-emerald-400 font-medium">{{ $mappedPct }}% dari total mahasiswa ({{ $summary['unique_regions'] }} wilayah)</p>
        </div>

        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Domisili Kab. Subang</span>
                <span class="w-8 h-8 rounded-lg bg-orange-50 dark:bg-orange-950/50 text-orange-600 dark:text-orange-400 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                    </svg>
                </span>
            </div>
            <p class="mt-2.5 text-2xl font-bold text-slate-800 dark:text-slate-100">{{ number_format($summary['subang_count']) }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $subangPct }}% dari mahasiswa terpetakan</p>
        </div>

        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Luar Kab. Subang</span>
                <span class="w-8 h-8 rounded-lg bg-blue-50 dark:bg-blue-950/50 text-blue-600 dark:text-blue-400 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </span>
            </div>
            <p class="mt-2.5 text-2xl font-bold text-slate-800 dark:text-slate-100">{{ number_format($summary['outside_subang_count']) }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $outsidePct }}% dari mahasiswa terpetakan</p>
        </div>
    </div>

    {{-- Main 12-Col Grid: Interactive Map + Region Ranking --}}
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        {{-- Left: MapLibre GL Map --}}
        <div class="xl:col-span-8 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden flex flex-col">
            <div class="px-5 py-3.5 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-4 text-xs">
                    <span class="font-bold text-slate-800 dark:text-slate-100">Peta Interaktif Domisili</span>
                    <span class="inline-flex items-center gap-1.5 text-slate-600 dark:text-slate-300">
                        <span class="w-2.5 h-2.5 rounded-full bg-orange-600 inline-block"></span>
                        Kab. Subang
                    </span>
                    <span class="inline-flex items-center gap-1.5 text-slate-600 dark:text-slate-300">
                        <span class="w-2.5 h-2.5 rounded-full bg-blue-600 inline-block"></span>
                        Luar Kab. Subang
                    </span>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <select id="dist-map-style"
                            class="h-8 py-0 pl-2.5 pr-7 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs leading-tight font-semibold text-slate-700 dark:text-slate-200 cursor-pointer">
                        <option value="liberty">Style: Liberty (3D)</option>
                        <option value="bright">Style: Bright</option>
                        <option value="positron">Style: Positron</option>
                    </select>
                    <button type="button" id="btn-toggle-pitch"
                            class="h-8 px-3 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold transition-colors cursor-pointer">
                        3D Tilt
                    </button>
                    <button type="button" id="btn-focus-subang"
                            class="h-8 px-3 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold transition-colors cursor-pointer">
                        Fokus Subang
                    </button>
                    <button type="button" id="btn-fit-all"
                            class="h-8 px-3 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold transition-colors cursor-pointer">
                        Lihat Semua Wilayah
                    </button>
                </div>
            </div>

            <div class="relative flex-1">
                <div id="student-distribution-map" class="w-full h-[480px] lg:h-[560px] bg-slate-100 dark:bg-slate-800"></div>

                @if(empty($regions))
                    <div class="absolute inset-0 z-10 flex items-center justify-center bg-slate-50/85 dark:bg-slate-900/85 backdrop-blur-xs p-6 text-center pointer-events-none">
                        <div class="max-w-sm">
                            <div class="w-12 h-12 mx-auto rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-400 flex items-center justify-center mb-3">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                            </div>
                            <p class="text-sm font-bold text-slate-800 dark:text-slate-100">Belum Ada Data Wilayah Terpetakan</p>
                            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                Pastikan alamat mahasiswa sudah disinkronkan dari Neo Feeder atau ubah filter pencarian di atas.
                            </p>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        {{-- Right: Ranking Sebaran Wilayah --}}
        <div class="xl:col-span-4 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-100 dark:border-slate-800">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Ranking Sebaran Wilayah</h2>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">
                        {{ count($regions) }} Wilayah
                    </span>
                </div>
                <div class="mt-3 relative">
                    <input type="text" id="region-search-input" placeholder="Cari kecamatan / kabupaten..."
                           class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/60 text-xs text-slate-700 dark:text-slate-200 pl-9 pr-3 focus:border-orange-500 focus:ring-orange-500">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-3 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
            </div>

            <div id="region-ranking-list" class="flex-1 overflow-y-auto max-h-[500px] divide-y divide-slate-100 dark:divide-slate-800">
                @forelse($regions as $index => $region)
                    <button type="button"
                            data-region-key="{{ $region['key'] }}"
                            data-region-label="{{ mb_strtolower($region['label']) }}"
                            class="region-rank-item w-full text-left px-5 py-3.5 hover:bg-slate-50 dark:hover:bg-slate-800/60 transition-colors cursor-pointer group">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="w-6 h-6 rounded-lg text-[11px] font-bold flex items-center justify-center shrink-0 {{ $index < 3 ? 'bg-orange-50 text-orange-700 border border-orange-200 dark:bg-orange-950/50 dark:text-orange-300 dark:border-orange-800/60' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300' }}">
                                    {{ $index + 1 }}
                                </span>
                                <span class="text-xs font-semibold text-slate-800 dark:text-slate-100 truncate group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors">
                                    {{ $region['label'] }}
                                </span>
                            </div>
                            <span class="text-xs font-bold text-slate-800 dark:text-slate-100 shrink-0">
                                {{ $region['count'] }} <span class="font-normal text-slate-500 dark:text-slate-400">({{ $region['percentage'] }}%)</span>
                            </span>
                        </div>
                        <div class="mt-2 h-1.5 w-full rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                            <div class="h-full rounded-full {{ $region['is_subang'] ? 'bg-orange-600' : 'bg-blue-600' }}"
                                 style="width: {{ min(100, max(4, $region['percentage'])) }}%"></div>
                        </div>
                    </button>
                @empty
                    <div class="p-6 text-center text-xs text-slate-500 dark:text-slate-400">
                        Belum ada wilayah yang dapat ditampilkan.
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Collapsible Unmapped & No-Address Students --}}
    @if(count($unmappedStudents) > 0 || count($noAddressStudents) > 0)
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
            <button type="button" @click="showUnmapped = !showUnmapped"
                    class="w-full px-5 py-4 sm:px-6 flex items-center justify-between gap-4 text-left hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition-colors cursor-pointer">
                <div class="flex items-center gap-3">
                    <span class="w-8 h-8 rounded-lg bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800/60 text-amber-700 dark:text-amber-300 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </span>
                    <div>
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Data Mahasiswa Belum Terpetakan</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            {{ count($noAddressStudents) }} mahasiswa belum memiliki alamat, {{ count($unmappedStudents) }} mahasiswa wilayahnya belum memiliki koordinat.
                        </p>
                    </div>
                </div>
                <svg class="w-5 h-5 text-slate-400 transition-transform duration-200" :class="{ 'rotate-180': showUnmapped }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                </svg>
            </button>

            <div x-show="showUnmapped" x-cloak class="border-t border-slate-100 dark:border-slate-800 px-5 py-4 sm:px-6 space-y-4">
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" @click="unmappedTab = 'unmapped'"
                            :class="unmappedTab === 'unmapped' ? 'bg-orange-600 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300'"
                            class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors cursor-pointer">
                        Wilayah Belum Terpetakan ({{ count($unmappedStudents) }})
                    </button>
                    <button type="button" @click="unmappedTab = 'no_address'"
                            :class="unmappedTab === 'no_address' ? 'bg-orange-600 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300'"
                            class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors cursor-pointer">
                        Belum Ada Alamat ({{ count($noAddressStudents) }})
                    </button>
                </div>

                <div x-show="unmappedTab === 'unmapped'" class="overflow-x-auto">
                    @if(count($unmappedStudents) > 0)
                        <table class="min-w-full text-xs">
                            <thead>
                                <tr class="text-left text-slate-500 dark:text-slate-400 border-b border-slate-100 dark:border-slate-800">
                                    <th class="py-2 pr-4 font-semibold">NPM</th>
                                    <th class="py-2 pr-4 font-semibold">Nama Mahasiswa</th>
                                    <th class="py-2 pr-4 font-semibold">Program Studi</th>
                                    <th class="py-2 font-semibold">Wilayah / Alamat Terdeteksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach(array_slice($unmappedStudents, 0, 50) as $item)
                                    <tr>
                                        <td class="py-2 pr-4 font-mono text-slate-600 dark:text-slate-300">{{ $item['identifier'] }}</td>
                                        <td class="py-2 pr-4 font-medium text-slate-800 dark:text-slate-100">{{ $item['name'] }}</td>
                                        <td class="py-2 pr-4 text-slate-600 dark:text-slate-300">{{ $item['study_program'] }}</td>
                                        <td class="py-2 text-amber-700 dark:text-amber-300">{{ $item['region_label'] ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <p class="text-xs text-slate-500 dark:text-slate-400">Semua alamat yang terisi sudah berhasil dipetakan.</p>
                    @endif
                </div>

                <div x-show="unmappedTab === 'no_address'" class="overflow-x-auto">
                    @if(count($noAddressStudents) > 0)
                        <table class="min-w-full text-xs">
                            <thead>
                                <tr class="text-left text-slate-500 dark:text-slate-400 border-b border-slate-100 dark:border-slate-800">
                                    <th class="py-2 pr-4 font-semibold">NPM</th>
                                    <th class="py-2 pr-4 font-semibold">Nama Mahasiswa</th>
                                    <th class="py-2 pr-4 font-semibold">Program Studi</th>
                                    <th class="py-2 font-semibold">Angkatan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach(array_slice($noAddressStudents, 0, 50) as $item)
                                    <tr>
                                        <td class="py-2 pr-4 font-mono text-slate-600 dark:text-slate-300">{{ $item['identifier'] }}</td>
                                        <td class="py-2 pr-4 font-medium text-slate-800 dark:text-slate-100">{{ $item['name'] }}</td>
                                        <td class="py-2 pr-4 text-slate-600 dark:text-slate-300">{{ $item['study_program'] }}</td>
                                        <td class="py-2 text-slate-600 dark:text-slate-300">{{ $item['entry_year'] ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <p class="text-xs text-slate-500 dark:text-slate-400">Semua mahasiswa sudah memiliki data alamat.</p>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/maplibre-gl@4.7.1/dist/maplibre-gl.js" crossorigin=""></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const regions = @json($regions);
    const mapContainer = document.getElementById('student-distribution-map');
    if (!mapContainer || typeof maplibregl === 'undefined') return;

    const escapeHtml = (str) => String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

    const subangCenter = [107.7587, -6.5715]; // [lng, lat]
    let currentPitch = 0;

    const map = new maplibregl.Map({
        container: mapContainer,
        style: 'https://tiles.openfreemap.org/styles/liberty',
        center: subangCenter,
        zoom: 10,
        pitch: 0,
    });
    map.addControl(new maplibregl.NavigationControl({ showCompass: true }), 'bottom-right');

    const maxCount = regions.reduce((max, r) => Math.max(max, r.count), 1);
    const markersByKey = {};
    const allLngLats = [];

    const closeAllPopups = () => {
        Object.values(markersByKey).forEach(({ popup }) => {
            if (popup && popup.isOpen()) popup.remove();
        });
    };

    regions.forEach((region) => {
        const ratio = region.count / maxCount;
        const size = Math.round((9 + Math.sqrt(ratio) * 22) * 2);
        const borderColor = region.is_subang ? '#ea580c' : '#2563eb';
        const bgColor = region.is_subang ? 'rgba(249, 115, 22, 0.86)' : 'rgba(59, 130, 246, 0.86)';

        const cohortBadges = Object.entries(region.cohorts || {})
            .map(([year, cnt]) => `<span style="display:inline-block;padding:2px 7px;border-radius:9999px;font-size:11px;font-weight:600;background:rgba(234,88,12,0.12);color:#c2410c;margin:2px 4px 2px 0;">${escapeHtml(year)}: ${escapeHtml(cnt)}</span>`)
            .join('');

        const studentRows = (region.students || []).slice(0, 25).map((s) => `
            <div style="display:flex;justify-content:space-between;gap:8px;padding:4px 0;border-bottom:1px solid rgba(148,163,184,0.2);font-size:11px;">
                <span style="font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">${escapeHtml(s.name)}</span>
                <span style="font-family:monospace;opacity:0.75;flex-shrink:0;">${escapeHtml(s.identifier)}</span>
            </div>
        `).join('');

        const extraStudentsNote = (region.students || []).length > 25
            ? `<div style="font-size:11px;opacity:0.7;padding-top:6px;">+${region.students.length - 25} mahasiswa lainnya</div>`
            : '';

        const popupHtml = `
            <div style="min-width:240px;max-width:290px;">
                <div style="font-weight:700;font-size:13px;margin-bottom:2px;">${escapeHtml(region.label)}</div>
                <div style="font-size:12px;margin-bottom:8px;opacity:0.85;">
                    <strong>${escapeHtml(region.count)}</strong> mahasiswa (${escapeHtml(region.percentage)}%)
                </div>
                ${cohortBadges ? `<div style="margin-bottom:8px;">${cohortBadges}</div>` : ''}
                <div style="max-height:150px;overflow-y:auto;padding-right:4px;">
                    ${studentRows}
                </div>
                ${extraStudentsNote}
            </div>
        `;

        const el = document.createElement('div');
        el.className = 'region-bubble-marker';
        el.style.width = `${size}px`;
        el.style.height = `${size}px`;
        el.style.backgroundColor = bgColor;
        el.style.border = `2.5px solid ${borderColor}`;
        el.title = `${region.label} (${region.count} mahasiswa)`;
        el.textContent = region.count;

        const popup = new maplibregl.Popup({ offset: Math.round(size / 2) + 4, maxWidth: '320px' })
            .setHTML(popupHtml);

        const marker = new maplibregl.Marker({ element: el })
            .setLngLat([region.lng, region.lat])
            .setPopup(popup)
            .addTo(map);

        markersByKey[region.key] = { marker, popup, region };
        allLngLats.push([region.lng, region.lat]);
    });

    const fitAllRegions = () => {
        if (allLngLats.length === 0) {
            map.flyTo({ center: subangCenter, zoom: 10, duration: 700 });
            return;
        }
        if (allLngLats.length === 1) {
            map.flyTo({ center: allLngLats[0], zoom: 12, duration: 700 });
            return;
        }
        const bounds = new maplibregl.LngLatBounds();
        allLngLats.forEach((coord) => bounds.extend(coord));
        map.fitBounds(bounds, { padding: 50, maxZoom: 12, duration: 700 });
    };

    document.getElementById('dist-map-style')?.addEventListener('change', (e) => {
        const style = e.target.value || 'liberty';
        map.setStyle(`https://tiles.openfreemap.org/styles/${style}`);
    });

    document.getElementById('btn-toggle-pitch')?.addEventListener('click', (e) => {
        currentPitch = currentPitch === 0 ? 45 : 0;
        map.easeTo({ pitch: currentPitch, duration: 500 });
        e.currentTarget.textContent = currentPitch === 0 ? '3D Tilt' : '2D Datar';
    });

    document.getElementById('btn-focus-subang')?.addEventListener('click', () => {
        map.flyTo({ center: subangCenter, zoom: 10, duration: 700 });
    });

    document.getElementById('btn-fit-all')?.addEventListener('click', () => {
        fitAllRegions();
    });

    document.querySelectorAll('.region-rank-item').forEach((btn) => {
        btn.addEventListener('click', () => {
            const key = btn.getAttribute('data-region-key');
            const entry = markersByKey[key];
            if (!entry) return;
            closeAllPopups();
            map.flyTo({ center: [entry.region.lng, entry.region.lat], zoom: 12, duration: 700 });
            setTimeout(() => {
                if (!entry.popup.isOpen()) {
                    entry.marker.togglePopup();
                }
            }, 450);
        });
    });

    const searchInput = document.getElementById('region-search-input');
    searchInput?.addEventListener('input', (e) => {
        const q = (e.target.value || '').trim().toLowerCase();
        document.querySelectorAll('.region-rank-item').forEach((btn) => {
            const label = btn.getAttribute('data-region-label') || '';
            btn.style.display = q === '' || label.includes(q) ? '' : 'none';
        });
    });
});
</script>
@endpush
</x-app-layout>

<x-app-layout>
    @php
        $saveUrl = $selectedProject ? route('capstone.report.save', ['project' => $selectedProject->id, 'sectionKey' => $activeSectionKey]) : '';
        $uploadUrl = $selectedProject ? route('capstone.report.upload-image', ['project' => $selectedProject->id]) : '';
        $reviewUrl = $selectedProject ? route('capstone.report.review', ['project' => $selectedProject->id, 'sectionKey' => $activeSectionKey]) : '';
        $initialHtml = (string) ($activeSection?->content ?? '');
        $initialKeywords = (string) ($activeSection?->keywords ?? '');
        $initialUpdatedAt = (string) ($activeSection?->updated_at?->toIso8601String() ?? '');
        $techStackHtml = '';
        if ($selectedProject && $selectedProject->has_tech_stack) {
            $rows = [];
            if (filled($selectedProject->tech_languages)) $rows[] = '<tr><td>Bahasa Pemrograman</td><td>' . e($selectedProject->tech_languages) . '</td></tr>';
            if (filled($selectedProject->tech_frameworks)) $rows[] = '<tr><td>Framework / Library</td><td>' . e($selectedProject->tech_frameworks) . '</td></tr>';
            if (filled($selectedProject->tech_databases)) $rows[] = '<tr><td>Basis Data</td><td>' . e($selectedProject->tech_databases) . '</td></tr>';
            if (filled($selectedProject->tech_tools)) $rows[] = '<tr><td>Tools &amp; Deployment</td><td>' . e($selectedProject->tech_tools) . '</td></tr>';
            $techStackHtml = '<table><thead><tr><th>Komponen</th><th>Teknologi yang Digunakan</th></tr></thead><tbody>' . implode('', $rows) . '</tbody></table>';
        }
    @endphp

    <style>
        .capstone-prose h2 { font-size: 1.15rem; font-weight: 700; margin: 1rem 0 0.5rem; }
        .capstone-prose h3 { font-size: 1rem; font-weight: 700; margin: 0.9rem 0 0.4rem; }
        .capstone-prose h4 { font-size: 0.9rem; font-weight: 700; margin: 0.7rem 0 0.3rem; }
        .capstone-prose p { margin: 0.45rem 0; line-height: 1.7; }
        .capstone-prose ul { list-style: disc; padding-left: 1.4rem; margin: 0.45rem 0; }
        .capstone-prose ol { list-style: decimal; padding-left: 1.4rem; margin: 0.45rem 0; }
        .capstone-prose li { margin: 0.2rem 0; line-height: 1.65; }
        .capstone-prose blockquote { border-left: 3px solid #ea580c; padding-left: 0.9rem; font-style: italic; opacity: 0.85; margin: 0.6rem 0; }
        .capstone-prose pre { background: #0f172a; color: #f8fafc; padding: 0.85rem 1rem; border-radius: 0.75rem; overflow-x: auto; font-size: 0.8rem; margin: 0.6rem 0; }
        .capstone-prose code { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 0.85em; }
        .capstone-prose table { width: 100%; border-collapse: collapse; margin: 0.75rem 0; font-size: 0.85rem; }
        .capstone-prose th, .capstone-prose td { border: 1px solid #cbd5e1; padding: 0.5rem 0.65rem; text-align: left; }
        .dark .capstone-prose th, .dark .capstone-prose td { border-color: #334155; }
        .capstone-prose th { background: rgba(148, 163, 184, 0.14); font-weight: 700; }
        .capstone-prose img { max-width: 100%; height: auto; border-radius: 0.75rem; margin: 0.75rem 0; border: 1px solid rgba(148, 163, 184, 0.3); cursor: pointer; }
        .capstone-prose figure.capstone-figure { display: block; margin: 1rem auto; text-align: center; transition: outline-color 0.15s ease; }
        .capstone-prose figure.capstone-figure.w-25 { width: 25%; }
        .capstone-prose figure.capstone-figure.w-50 { width: 50%; }
        .capstone-prose figure.capstone-figure.w-75 { width: 75%; }
        .capstone-prose figure.capstone-figure.w-100 { width: 100%; }
        .capstone-prose figure.capstone-figure.align-left { margin-left: 0; margin-right: auto; text-align: left; }
        .capstone-prose figure.capstone-figure.align-center { margin-left: auto; margin-right: auto; text-align: center; }
        .capstone-prose figure.capstone-figure.align-right { margin-left: auto; margin-right: 0; text-align: right; }
        .capstone-prose figure.capstone-figure img { width: 100%; max-width: 100%; height: auto; margin: 0; display: block; cursor: pointer; }
        .capstone-prose figure.capstone-figure figcaption { font-size: 0.8rem; font-style: italic; color: #64748b; margin-top: 0.4rem; line-height: 1.4; }
        .dark .capstone-prose figure.capstone-figure figcaption { color: #94a3b8; }
        .capstone-prose figure.capstone-figure.is-selected-figure { outline: 2px solid #ea580c; outline-offset: 4px; border-radius: 0.75rem; }
        .capstone-prose .text-left { text-align: left; }
        .capstone-prose .text-center { text-align: center; }
        .capstone-prose .text-right { text-align: right; }
        .capstone-prose .text-justify { text-align: justify; }
        .capstone-prose mark { background: #fef08a; color: #1e293b; padding: 0.05rem 0.2rem; border-radius: 0.2rem; }
        .dark .capstone-prose mark { background: rgba(250, 204, 21, 0.3); color: #fef9c3; }
        .capstone-prose s, .capstone-prose del { text-decoration: line-through; }
        .capstone-prose sub { font-size: 0.75em; vertical-align: sub; }
        .capstone-prose sup { font-size: 0.75em; vertical-align: super; }
        .capstone-prose hr { border: none; border-top: 1px solid #cbd5e1; margin: 1rem 0; }
        .dark .capstone-prose hr { border-top-color: #334155; }
        .capstone-prose a { color: #ea580c; text-decoration: underline; }
    </style>

    <x-slot name="header">
        <div class="w-full flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <x-breadcrumb :items="[
                    ['label' => 'Portal Modul', 'route' => route('portal.index')],
                    ['label' => 'Bimbingan Capstone Project', 'route' => route('capstone.index')],
                    ['label' => 'Laporan Capstone', 'route' => null],
                ]" />
                <div class="flex flex-wrap items-center gap-2.5 mt-1">
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                        Laporan Capstone
                    </h1>
                    @if($selectedProject)
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold tabular-nums bg-orange-50 text-orange-700 border border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800/60">
                            {{ $reportStats['filled'] }}/{{ $reportStats['total_sections'] }} Bab Terisi
                        </span>
                    @endif
                </div>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    @if($isMahasiswa)
                        Penyusunan laporan resmi berbasis bab dengan simpan otomatis, pratinjau langsung, dan export PDF / Word.
                    @else
                        Tinjau progres penulisan laporan tiap kelompok, berikan catatan per bab, dan unduh dokumen PDF / Word.
                    @endif
                </p>
            </div>

            @if($selectedProject)
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <a href="{{ route('capstone.report.preview', $selectedProject) }}" target="_blank" rel="noopener noreferrer"
                       class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors">
                        <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                        <span>Live Preview</span>
                    </a>
                    <a href="{{ route('capstone.report.export-pdf', $selectedProject) }}"
                       class="h-10 px-3.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 dark:text-rose-300 dark:border-rose-800/60 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                        <span>Export PDF</span>
                    </a>
                    <a href="{{ route('capstone.report.export-word', $selectedProject) }}"
                       class="h-10 px-3.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-800 border border-blue-200 dark:bg-blue-950/40 dark:hover:bg-blue-900/50 dark:text-blue-300 dark:border-blue-800/60 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                        <span>Export Word</span>
                    </a>
                </div>
            @endif
        </div>
    </x-slot>

    <div class="space-y-6 pb-12">
        {{-- Alerts --}}
        @if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 flex items-center gap-3">
                <span class="w-8 h-8 rounded-full bg-emerald-100 dark:bg-emerald-900/60 text-emerald-700 dark:text-emerald-300 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                </span>
                <p class="text-xs sm:text-sm font-semibold text-emerald-800 dark:text-emerald-200">{{ session('success') }}</p>
            </div>
        @endif

        @if(session('error'))
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 flex items-center gap-3">
                <span class="w-8 h-8 rounded-full bg-rose-100 dark:bg-rose-900/60 text-rose-700 dark:text-rose-300 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z" /></svg>
                </span>
                <p class="text-xs sm:text-sm font-semibold text-rose-800 dark:text-rose-200">{{ session('error') }}</p>
            </div>
        @endif

        {{-- Dosen / Kaprodi Filter & Team Summary Strip --}}
        @if(! $isMahasiswa)
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <form method="GET" action="{{ route('capstone.report.index') }}" class="px-5 py-3.5 bg-slate-50/60 dark:bg-slate-800/40 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center gap-3">
                    <input type="hidden" name="section" value="{{ $activeSectionKey }}">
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
                                <a href="{{ route('capstone.report.index', array_filter(['period_id' => $periodFilter, 'search' => $search, 'project_id' => $sum['id'], 'section' => $activeSectionKey])) }}"
                                   class="w-56 p-3 rounded-xl border transition-colors shrink-0 {{ $isActiveSum ? 'border-orange-400 bg-orange-50/60 dark:border-orange-600 dark:bg-orange-950/30 ring-2 ring-orange-500/15' : 'border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 hover:border-orange-300 dark:hover:border-orange-700' }}">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">{{ $sum['team_name'] }}</p>
                                        @if($sum['ready_count'] > 0)
                                            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200 dark:bg-blue-950/50 dark:text-blue-300 dark:border-blue-800/60 tabular-nums shrink-0">
                                                {{ $sum['ready_count'] }} Siap
                                            </span>
                                        @elseif($sum['revision_count'] > 0)
                                            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200 dark:bg-rose-950/50 dark:text-rose-300 dark:border-rose-800/60 tabular-nums shrink-0">
                                                {{ $sum['revision_count'] }} Revisi
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate mt-0.5">{{ $sum['title'] }}</p>
                                    <div class="mt-2.5 flex items-center gap-2">
                                        <div class="flex-1 h-1.5 rounded-full bg-slate-200 dark:bg-slate-700 overflow-hidden">
                                            <div class="h-full rounded-full {{ $sum['progress_pct'] >= 100 ? 'bg-emerald-500' : 'bg-orange-600' }}" style="width: {{ $sum['progress_pct'] }}%"></div>
                                        </div>
                                        <span class="text-[11px] font-bold text-slate-700 dark:text-slate-200 tabular-nums">{{ $sum['filled_count'] }}/{{ $sum['total_sections'] }}</span>
                                    </div>
                                    <p class="text-[10px] text-slate-500 dark:text-slate-400 mt-1 tabular-nums">{{ $sum['approved_count'] }} bab disetujui</p>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </section>
        @endif

        @if(! $selectedProject)
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-10 text-center space-y-3 shadow-sm">
                <span class="w-12 h-12 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-400 dark:text-slate-500 inline-flex items-center justify-center mx-auto">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>
                </span>
                <p class="text-sm font-bold text-slate-800 dark:text-slate-100">Belum Ada Proyek Capstone</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 max-w-md mx-auto">
                    @if($isMahasiswa)
                        Pastikan proyek kelompok Anda sudah didaftarkan di halaman <strong>Kelompok Capstone</strong> untuk mulai menyusun laporan secara live.
                    @else
                        Belum ada kelompok yang mendaftarkan proyek Capstone pada filter periode ini.
                    @endif
                </p>
                @if($isMahasiswa)
                    <a href="{{ route('capstone.groups.index') }}" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold inline-flex items-center gap-1.5 shadow-sm">
                        <span>Buka Kelompok Capstone</span>
                    </a>
                @endif
            </section>
        @else
            {{-- Main 2-Column Workspace --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                {{-- Left Rail: Chapter Outline --}}
                <aside class="lg:col-span-4 xl:col-span-3 space-y-4">
                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                        <div class="px-4 py-3.5 border-b border-slate-100 dark:border-slate-800">
                            <p class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">{{ $selectedProject->team_name }}</p>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 line-clamp-2 mt-0.5">{{ $selectedProject->title }}</p>
                            <div class="mt-2.5 flex items-center gap-2">
                                <div class="flex-1 h-1.5 rounded-full bg-slate-200 dark:bg-slate-700 overflow-hidden">
                                    <div class="h-full rounded-full {{ $reportStats['progress_pct'] >= 100 ? 'bg-emerald-500' : 'bg-orange-600' }}" style="width: {{ $reportStats['progress_pct'] }}%"></div>
                                </div>
                                <span class="text-[11px] font-bold text-slate-700 dark:text-slate-200 tabular-nums">{{ $reportStats['progress_pct'] }}%</span>
                            </div>
                            <p class="text-[10px] text-slate-500 dark:text-slate-400 mt-1 tabular-nums">
                                {{ $reportStats['approved'] }} disetujui &middot; {{ $reportStats['total_words'] }} kata
                            </p>
                        </div>

                        <div class="px-4 py-2.5 bg-slate-50/70 dark:bg-slate-800/40 border-b border-slate-100 dark:border-slate-800">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Halaman Awal (Otomatis)</p>
                            <p class="text-[11px] text-slate-600 dark:text-slate-300 mt-0.5 leading-snug">
                                Sampul, Lembar Pengesahan, Daftar Isi, Daftar Gambar &amp; Tabel otomatis dibuat saat Preview / Export.
                            </p>
                        </div>

                        <nav class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach($sectionDefs as $sKey => $sMeta)
                                @php
                                    $rec = $sectionsMap->get($sKey);
                                    $isActive = $sKey === $activeSectionKey;
                                    $wc = $rec?->word_count ?? 0;
                                    $badgeCls = $rec?->status_badge_class ?? 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700';
                                    $badgeLabel = $rec?->status_label ?? 'Kosong';
                                @endphp
                                <a href="{{ route('capstone.report.index', array_filter(['period_id' => $periodFilter, 'search' => $search, 'project_id' => $selectedProject->id, 'section' => $sKey])) }}"
                                   class="flex items-start justify-between gap-2.5 px-4 py-3 transition-colors {{ $isActive ? 'bg-orange-50/80 dark:bg-orange-950/30 border-l-4 border-orange-600' : 'hover:bg-slate-50 dark:hover:bg-slate-800/40 border-l-4 border-transparent' }}">
                                    <div class="min-w-0">
                                        <p class="text-[11px] font-bold {{ $isActive ? 'text-orange-700 dark:text-orange-300' : 'text-slate-800 dark:text-slate-100' }}">
                                            {{ $sMeta['code'] }}
                                        </p>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">{{ $sMeta['short_title'] }}</p>
                                        @if($wc > 0)
                                            <p class="text-[10px] text-slate-400 dark:text-slate-500 tabular-nums mt-0.5">{{ $wc }} kata</p>
                                        @endif
                                    </div>
                                    <span class="px-2 py-0.5 rounded-full text-[9px] font-bold border shrink-0 mt-0.5 {{ $badgeCls }}">
                                        {{ $badgeLabel }}
                                    </span>
                                </a>
                            @endforeach
                        </nav>
                    </div>

                    {{-- Hybrid External Final Report Link Card --}}
                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm space-y-2">
                        <p class="text-xs font-bold text-slate-800 dark:text-slate-100">Versi Tanda Tangan / Eksternal</p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 leading-relaxed">
                            Jika perlu melampirkan tautan PDF bertanda tangan basah, perbarui melalui menu <strong>Luaran Capstone</strong>.
                        </p>
                        <a href="{{ $isMahasiswa ? route('capstone.deliverables.index') : route('capstone.deliverables.index', ['project_id' => $selectedProject->id]) }}"
                           class="w-full h-9 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 transition-colors">
                            <span>Buka Luaran Capstone</span>
                        </a>
                    </div>
                </aside>

                {{-- Main Editor / Reader Column --}}
                <section class="lg:col-span-8 xl:col-span-9 space-y-4">
                    @if($canEdit)
                        <script>
                            window.capstoneReportEditor = function (config) {
                                return {
                                    saveUrl: config.saveUrl,
                                    uploadUrl: config.uploadUrl,
                                    csrfToken: config.csrfToken,
                                    keywords: config.keywords,
                                    expectedUpdatedAt: config.expectedUpdatedAt,
                                    saveState: 'idle',
                                    saveMessage: '',
                                    wordCount: config.wordCount,
                                    lastEditedBy: config.lastEditedBy,
                                    lastEditedAt: config.lastEditedAt,
                                    statusLabel: config.statusLabel,
                                    debounceTimer: null,
                                    uploading: false,
                                    showHints: true,
                                    savedRange: null,
                                    isDraggingFile: false,
                                    isFullscreen: false,
                                    selectedFigure: null,
                                    selectedWidth: 'w-75',
                                    selectedAlign: 'align-center',
                                    selectedCaption: '',
                                    selectedCell: null,
                                    activeBlock: 'P',
                                    activeAlign: '',
                                    activeFormats: {
                                        bold: false,
                                        italic: false,
                                        underline: false,
                                        strike: false,
                                        sub: false,
                                        sup: false,
                                        ul: false,
                                        ol: false,
                                    },
                                    init() {
                                        this.recount();
                                    },
                                    recount() {
                                        const ed = this.$refs.editor;
                                        if (!ed) return;
                                        const text = (ed.innerText || '').trim();
                                        this.wordCount = text === '' ? 0 : text.split(/\s+/).length;
                                    },
                                    saveSelection() {
                                        const ed = this.$refs.editor;
                                        const sel = window.getSelection();
                                        if (!ed || !sel || sel.rangeCount === 0) return;
                                        const range = sel.getRangeAt(0);
                                        if (ed.contains(range.commonAncestorContainer)) {
                                            this.savedRange = range.cloneRange();
                                        }
                                    },
                                    restoreSelection() {
                                        const ed = this.$refs.editor;
                                        if (!ed) return;
                                        ed.focus();
                                        if (this.savedRange && ed.contains(this.savedRange.commonAncestorContainer)) {
                                            const sel = window.getSelection();
                                            if (sel) {
                                                sel.removeAllRanges();
                                                sel.addRange(this.savedRange);
                                            }
                                        }
                                    },
                                    updateActiveFormats() {
                                        const ed = this.$refs.editor;
                                        if (!ed) return;
                                        try {
                                            this.activeFormats.bold = document.queryCommandState('bold');
                                            this.activeFormats.italic = document.queryCommandState('italic');
                                            this.activeFormats.underline = document.queryCommandState('underline');
                                            this.activeFormats.strike = document.queryCommandState('strikeThrough');
                                            this.activeFormats.sub = document.queryCommandState('subscript');
                                            this.activeFormats.sup = document.queryCommandState('superscript');
                                            this.activeFormats.ul = document.queryCommandState('insertUnorderedList');
                                            this.activeFormats.ol = document.queryCommandState('insertOrderedList');
                                        } catch (e) {}

                                        const sel = window.getSelection();
                                        if (!sel || sel.rangeCount === 0) return;
                                        let node = sel.anchorNode;
                                        if (node && node.nodeType === Node.TEXT_NODE) {
                                            node = node.parentElement;
                                        }
                                        if (!node || !ed.contains(node)) return;

                                        // Detect table cell
                                        const cell = node.closest('td, th');
                                        this.selectedCell = (cell && ed.contains(cell)) ? cell : null;

                                        // Detect current block tag and alignment class
                                        const block = node.closest('p, h1, h2, h3, h4, blockquote, li, div');
                                        if (block && block !== ed && ed.contains(block)) {
                                            const bt = block.tagName;
                                            if (['P', 'H2', 'H3', 'H4', 'BLOCKQUOTE'].includes(bt)) {
                                                this.activeBlock = bt;
                                            } else if (bt === 'H1') {
                                                this.activeBlock = 'H2';
                                            } else {
                                                this.activeBlock = 'P';
                                            }

                                            if (block.classList.contains('text-center')) {
                                                this.activeAlign = 'center';
                                            } else if (block.classList.contains('text-right')) {
                                                this.activeAlign = 'right';
                                            } else if (block.classList.contains('text-justify')) {
                                                this.activeAlign = 'justify';
                                            } else if (block.classList.contains('text-left')) {
                                                this.activeAlign = 'left';
                                            } else {
                                                this.activeAlign = '';
                                            }
                                        } else {
                                            this.activeBlock = 'P';
                                            this.activeAlign = '';
                                        }
                                    },
                                    markDirty() {
                                        this.recount();
                                        if (this.saveState === 'conflict') return;
                                        this.saveState = 'dirty';
                                        this.saveMessage = 'Menunggu simpan otomatis...';
                                        clearTimeout(this.debounceTimer);
                                        this.debounceTimer = setTimeout(() => {
                                            this.persist(null);
                                        }, 3000);
                                    },
                                    exec(cmd, value = null) {
                                        this.restoreSelection();
                                        document.execCommand(cmd, false, value);
                                        this.saveSelection();
                                        this.updateActiveFormats();
                                        this.markDirty();
                                    },
                                    applyBlockTag(tag) {
                                        this.restoreSelection();
                                        document.execCommand('formatBlock', false, tag);
                                        this.saveSelection();
                                        this.updateActiveFormats();
                                        this.markDirty();
                                    },
                                    applyAlign(align) {
                                        const ed = this.$refs.editor;
                                        if (!ed) return;
                                        this.restoreSelection();
                                        const sel = window.getSelection();
                                        if (!sel || sel.rangeCount === 0) return;

                                        let node = sel.anchorNode;
                                        if (node && node.nodeType === Node.TEXT_NODE) {
                                            node = node.parentElement;
                                        }
                                        if (!node || !ed.contains(node)) return;

                                        let block = node.closest('p, h1, h2, h3, h4, blockquote, li, div');
                                        if (!block || block === ed) {
                                            document.execCommand('formatBlock', false, 'P');
                                            node = sel.anchorNode;
                                            if (node && node.nodeType === Node.TEXT_NODE) {
                                                node = node.parentElement;
                                            }
                                            block = node ? node.closest('p, h1, h2, h3, h4, blockquote, li, div') : null;
                                        }
                                        if (!block || block === ed || !ed.contains(block)) return;

                                        block.classList.remove('text-left', 'text-center', 'text-right', 'text-justify');
                                        block.classList.add('text-' + align);
                                        this.activeAlign = align;
                                        this.saveSelection();
                                        this.markDirty();
                                    },
                                    toggleHighlight() {
                                        const ed = this.$refs.editor;
                                        if (!ed) return;
                                        this.restoreSelection();
                                        const sel = window.getSelection();
                                        if (!sel || sel.rangeCount === 0) return;
                                        const range = sel.getRangeAt(0);
                                        const containerEl = range.commonAncestorContainer.nodeType === Node.TEXT_NODE
                                            ? range.commonAncestorContainer.parentElement
                                            : range.commonAncestorContainer;
                                        const existingMark = containerEl ? containerEl.closest('mark') : null;
                                        if (existingMark && ed.contains(existingMark)) {
                                            const parent = existingMark.parentNode;
                                            while (existingMark.firstChild) {
                                                parent.insertBefore(existingMark.firstChild, existingMark);
                                            }
                                            parent.removeChild(existingMark);
                                            this.saveSelection();
                                            this.markDirty();
                                            return;
                                        }
                                        if (range.collapsed) return;
                                        const selectedText = range.toString();
                                        const escaped = selectedText
                                            .replace(/&/g, '&amp;')
                                            .replace(/</g, '&lt;')
                                            .replace(/>/g, '&gt;');
                                        document.execCommand('insertHTML', false, '<mark>' + escaped + '</mark>');
                                        this.saveSelection();
                                        this.markDirty();
                                    },
                                    clearFormatting() {
                                        const ed = this.$refs.editor;
                                        if (!ed) return;
                                        this.restoreSelection();
                                        document.execCommand('removeFormat', false, null);
                                        const sel = window.getSelection();
                                        if (sel && sel.rangeCount > 0) {
                                            let node = sel.anchorNode;
                                            if (node && node.nodeType === Node.TEXT_NODE) {
                                                node = node.parentElement;
                                            }
                                            const block = node ? node.closest('p, h1, h2, h3, h4, blockquote, li, div') : null;
                                            if (block && block !== ed && ed.contains(block)) {
                                                block.classList.remove('text-left', 'text-center', 'text-right', 'text-justify');
                                                this.activeAlign = '';
                                            }
                                        }
                                        this.saveSelection();
                                        this.updateActiveFormats();
                                        this.markDirty();
                                    },
                                    insertLink() {
                                        this.saveSelection();
                                        const rawUrl = window.prompt('Masukkan tautan URL (awalan https://, http://, atau mailto:):', 'https://');
                                        if (!rawUrl) return;
                                        const url = rawUrl.trim();
                                        if (!/^(https?:\/\/|mailto:)/i.test(url)) {
                                            this.saveState = 'error';
                                            this.saveMessage = 'URL harus diawali https://, http://, atau mailto:';
                                            return;
                                        }
                                        this.restoreSelection();
                                        const sel = window.getSelection();
                                        if (sel && sel.rangeCount > 0 && !sel.getRangeAt(0).collapsed) {
                                            document.execCommand('createLink', false, url);
                                            const anchor = sel.anchorNode?.parentElement?.closest('a');
                                            if (anchor) {
                                                anchor.setAttribute('target', '_blank');
                                                anchor.setAttribute('rel', 'noopener noreferrer');
                                            }
                                        } else {
                                            const safeUrl = url.replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                                            document.execCommand('insertHTML', false, '<a href="' + safeUrl + '" target="_blank" rel="noopener noreferrer">' + safeUrl + '</a>');
                                        }
                                        this.saveSelection();
                                        this.markDirty();
                                    },
                                    insertHr() {
                                        this.insertHtml('<hr><p><br></p>');
                                    },
                                    insertHtml(html) {
                                        this.restoreSelection();
                                        document.execCommand('insertHTML', false, html);
                                        this.saveSelection();
                                        this.updateActiveFormats();
                                        this.markDirty();
                                    },
                                    insertTable() {
                                        this.saveSelection();
                                        const input = window.prompt('Ukuran tabel (Baris x Kolom), contoh 3x3:', '3x3');
                                        if (input === null) return;
                                        const match = input.trim().match(/^(\d+)\s*[xX×]\s*(\d+)$/);
                                        const rows = match ? Math.min(15, Math.max(1, parseInt(match[1], 10))) : 3;
                                        const cols = match ? Math.min(8, Math.max(1, parseInt(match[2], 10))) : 3;
                                        let head = '<thead><tr>';
                                        for (let c = 1; c <= cols; c++) {
                                            head += '<th>Kolom ' + c + '</th>';
                                        }
                                        head += '</tr></thead>';
                                        let body = '<tbody>';
                                        for (let r = 1; r <= rows; r++) {
                                            body += '<tr>';
                                            for (let c = 1; c <= cols; c++) {
                                                body += '<td>&nbsp;</td>';
                                            }
                                            body += '</tr>';
                                        }
                                        body += '</tbody>';
                                        this.insertHtml('<table>' + head + body + '</table><p><br></p>');
                                    },
                                    addTableRow() {
                                        const cell = this.selectedCell;
                                        if (!cell || !cell.isConnected) return;
                                        const row = cell.closest('tr');
                                        const table = cell.closest('table');
                                        if (!row || !table) return;
                                        const count = row.cells.length || 1;
                                        const newRow = document.createElement('tr');
                                        for (let i = 0; i < count; i++) {
                                            const td = document.createElement('td');
                                            td.innerHTML = '&nbsp;';
                                            newRow.appendChild(td);
                                        }
                                        const tbody = table.querySelector('tbody');
                                        if (row.parentElement && row.parentElement.tagName === 'THEAD' && tbody) {
                                            tbody.insertBefore(newRow, tbody.firstChild);
                                        } else if (row.nextSibling) {
                                            row.parentNode.insertBefore(newRow, row.nextSibling);
                                        } else {
                                            row.parentNode.appendChild(newRow);
                                        }
                                        this.markDirty();
                                    },
                                    addTableCol() {
                                        const cell = this.selectedCell;
                                        if (!cell || !cell.isConnected) return;
                                        const table = cell.closest('table');
                                        if (!table) return;
                                        const idx = cell.cellIndex;
                                        table.querySelectorAll('tr').forEach(tr => {
                                            const isHead = tr.parentElement && tr.parentElement.tagName === 'THEAD';
                                            const el = document.createElement(isHead ? 'th' : 'td');
                                            el.innerHTML = isHead ? 'Kolom Baru' : '&nbsp;';
                                            const ref = tr.cells[idx + 1] || null;
                                            tr.insertBefore(el, ref);
                                        });
                                        this.markDirty();
                                    },
                                    deleteTableRow() {
                                        const cell = this.selectedCell;
                                        if (!cell || !cell.isConnected) return;
                                        const row = cell.closest('tr');
                                        const table = cell.closest('table');
                                        if (!row || !table) return;
                                        if (table.querySelectorAll('tr').length <= 1) {
                                            table.remove();
                                            this.selectedCell = null;
                                        } else {
                                            row.remove();
                                            this.selectedCell = null;
                                        }
                                        this.markDirty();
                                    },
                                    deleteTableCol() {
                                        const cell = this.selectedCell;
                                        if (!cell || !cell.isConnected) return;
                                        const table = cell.closest('table');
                                        if (!table) return;
                                        const idx = cell.cellIndex;
                                        const firstRow = table.querySelector('tr');
                                        if (!firstRow || firstRow.cells.length <= 1) {
                                            table.remove();
                                            this.selectedCell = null;
                                        } else {
                                            table.querySelectorAll('tr').forEach(tr => {
                                                if (tr.cells[idx]) tr.cells[idx].remove();
                                            });
                                            this.selectedCell = null;
                                        }
                                        this.markDirty();
                                    },
                                    removeSelectedTable() {
                                        const cell = this.selectedCell;
                                        if (!cell || !cell.isConnected) return;
                                        const table = cell.closest('table');
                                        if (table) table.remove();
                                        this.selectedCell = null;
                                        this.markDirty();
                                    },
                                    insertCodeBlock() {
                                        this.insertHtml('<pre><code>// Tuliskan kode program di sini\n</code></pre><p></p>');
                                    },
                                    insertStarter(html) {
                                        const ed = this.$refs.editor;
                                        if (ed.innerText.trim() === '') {
                                            ed.innerHTML = html;
                                        } else {
                                            ed.innerHTML = ed.innerHTML + html;
                                        }
                                        this.markDirty();
                                    },
                                    insertFigureBlock(url, altText = '') {
                                        const ed = this.$refs.editor;
                                        if (!ed) return;
                                        const figure = document.createElement('figure');
                                        figure.className = 'capstone-figure align-center w-75';

                                        const img = document.createElement('img');
                                        img.setAttribute('src', url);
                                        const cleanAlt = (altText || '').trim();
                                        img.setAttribute('alt', cleanAlt || 'Gambar dokumentasi');
                                        figure.appendChild(img);

                                        const figcaption = document.createElement('figcaption');
                                        figcaption.textContent = cleanAlt || 'Keterangan gambar';
                                        figure.appendChild(figcaption);

                                        const trailingP = document.createElement('p');
                                        trailingP.appendChild(document.createElement('br'));

                                        let anchorBlock = null;
                                        if (this.savedRange && ed.contains(this.savedRange.commonAncestorContainer)) {
                                            let node = this.savedRange.commonAncestorContainer;
                                            while (node && node.parentNode !== ed) {
                                                node = node.parentNode;
                                            }
                                            if (node && node.parentNode === ed) {
                                                anchorBlock = node;
                                            }
                                        }

                                        if (anchorBlock && anchorBlock.nextSibling) {
                                            ed.insertBefore(figure, anchorBlock.nextSibling);
                                            ed.insertBefore(trailingP, figure.nextSibling);
                                        } else {
                                            ed.appendChild(figure);
                                            ed.appendChild(trailingP);
                                        }

                                        this.selectFigure(figure);
                                        figure.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                                        this.markDirty();
                                    },
                                    async uploadImageFile(file) {
                                        if (!file) return;
                                        const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
                                        if (!allowedTypes.includes(file.type)) {
                                            this.saveState = 'error';
                                            this.saveMessage = 'Format gambar harus JPG, PNG, atau WebP.';
                                            return;
                                        }
                                        if (file.size > 3 * 1024 * 1024) {
                                            this.saveState = 'error';
                                            this.saveMessage = 'Ukuran gambar maksimal 3 MB.';
                                            return;
                                        }

                                        this.uploading = true;
                                        this.saveMessage = 'Mengunggah gambar...';
                                        const fd = new FormData();
                                        fd.append('image', file);
                                        try {
                                            const res = await fetch(this.uploadUrl, {
                                                method: 'POST',
                                                headers: {
                                                    'Accept': 'application/json',
                                                    'X-CSRF-TOKEN': this.csrfToken,
                                                },
                                                body: fd,
                                            });
                                            const data = await res.json();
                                            if (!res.ok || !data.url) {
                                                this.saveState = 'error';
                                                this.saveMessage = data.message || 'Gagal mengunggah gambar.';
                                            } else {
                                                const safeAlt = (file.name || '').replace(/\.[^/.]+$/, '').replace(/[-_]+/g, ' ').trim();
                                                this.insertFigureBlock(data.url, safeAlt);
                                                this.saveMessage = 'Gambar disisipkan. Klik gambar untuk mengatur.';
                                            }
                                        } catch (e) {
                                            this.saveState = 'error';
                                            this.saveMessage = 'Gagal menghubungi server saat unggah gambar.';
                                        } finally {
                                            this.uploading = false;
                                        }
                                    },
                                    async handleImageUpload(event) {
                                        const file = event.target.files?.[0];
                                        if (!file) return;
                                        await this.uploadImageFile(file);
                                        event.target.value = '';
                                    },
                                    async handlePaste(event) {
                                        const items = event.clipboardData?.items;
                                        if (!items) return;
                                        const imageFiles = [];
                                        for (const item of items) {
                                            if (item.kind === 'file' && item.type.startsWith('image/')) {
                                                const f = item.getAsFile();
                                                if (f) imageFiles.push(f);
                                            }
                                        }
                                        if (imageFiles.length === 0) return;
                                        event.preventDefault();
                                        this.saveSelection();
                                        for (const f of imageFiles) {
                                            await this.uploadImageFile(f);
                                        }
                                    },
                                    async handleDrop(event) {
                                        this.isDraggingFile = false;
                                        const files = Array.from(event.dataTransfer?.files || []).filter(f => f.type.startsWith('image/'));
                                        if (files.length === 0) return;
                                        event.preventDefault();
                                        this.saveSelection();
                                        for (const f of files) {
                                            await this.uploadImageFile(f);
                                        }
                                    },
                                    handleEditorClick(event) {
                                        const ed = this.$refs.editor;
                                        if (!ed) return;
                                        const target = event.target;
                                        if (!(target instanceof Element)) return;

                                        const fig = target.closest('figure.capstone-figure');
                                        if (fig && ed.contains(fig)) {
                                            this.selectedCell = null;
                                            this.selectFigure(fig);
                                            return;
                                        }

                                        if (target.tagName === 'IMG' && ed.contains(target)) {
                                            this.selectedCell = null;
                                            const wrapper = document.createElement('figure');
                                            wrapper.className = 'capstone-figure align-center w-75';
                                            const alt = (target.getAttribute('alt') || '').trim();
                                            const parent = target.parentNode;
                                            if (parent && parent.tagName === 'P' && parent.parentNode === ed && parent.childNodes.length === 1) {
                                                ed.insertBefore(wrapper, parent);
                                                wrapper.appendChild(target);
                                                parent.remove();
                                            } else if (parent) {
                                                parent.insertBefore(wrapper, target);
                                                wrapper.appendChild(target);
                                            }
                                            const caption = document.createElement('figcaption');
                                            caption.textContent = alt || 'Keterangan gambar';
                                            wrapper.appendChild(caption);
                                            this.selectFigure(wrapper);
                                            this.markDirty();
                                            return;
                                        }

                                        this.clearSelectedFigure();
                                        this.updateActiveFormats();
                                    },
                                    selectFigure(fig) {
                                        if (this.selectedFigure && this.selectedFigure !== fig) {
                                            this.selectedFigure.classList.remove('is-selected-figure');
                                        }
                                        this.selectedFigure = fig;
                                        fig.classList.add('is-selected-figure');

                                        const widthClasses = ['w-25', 'w-50', 'w-75', 'w-100'];
                                        this.selectedWidth = widthClasses.find(c => fig.classList.contains(c)) || 'w-75';

                                        const alignClasses = ['align-left', 'align-center', 'align-right'];
                                        this.selectedAlign = alignClasses.find(c => fig.classList.contains(c)) || 'align-center';

                                        const cap = fig.querySelector('figcaption');
                                        const img = fig.querySelector('img');
                                        this.selectedCaption = cap ? (cap.textContent || '').trim() : ((img?.getAttribute('alt') || '').trim());
                                    },
                                    clearSelectedFigure() {
                                        if (this.selectedFigure) {
                                            this.selectedFigure.classList.remove('is-selected-figure');
                                            this.selectedFigure = null;
                                        }
                                    },
                                    setFigureWidth(wClass) {
                                        if (!this.selectedFigure) return;
                                        this.selectedFigure.classList.remove('w-25', 'w-50', 'w-75', 'w-100');
                                        this.selectedFigure.classList.add(wClass);
                                        this.selectedWidth = wClass;
                                        this.markDirty();
                                    },
                                    setFigureAlign(aClass) {
                                        if (!this.selectedFigure) return;
                                        this.selectedFigure.classList.remove('align-left', 'align-center', 'align-right');
                                        this.selectedFigure.classList.add(aClass);
                                        this.selectedAlign = aClass;
                                        this.markDirty();
                                    },
                                    updateFigureCaption(val) {
                                        if (!this.selectedFigure) return;
                                        const text = val ?? '';
                                        let cap = this.selectedFigure.querySelector('figcaption');
                                        if (!cap) {
                                            cap = document.createElement('figcaption');
                                            this.selectedFigure.appendChild(cap);
                                        }
                                        cap.textContent = text;
                                        const img = this.selectedFigure.querySelector('img');
                                        if (img) {
                                            img.setAttribute('alt', text.trim() || 'Gambar dokumentasi');
                                        }
                                        this.markDirty();
                                    },
                                    moveFigure(direction) {
                                        const fig = this.selectedFigure;
                                        const ed = this.$refs.editor;
                                        if (!fig || !ed || fig.parentNode !== ed) return;
                                        if (direction === 'up' && fig.previousElementSibling) {
                                            ed.insertBefore(fig, fig.previousElementSibling);
                                            fig.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                                            this.markDirty();
                                        } else if (direction === 'down' && fig.nextElementSibling) {
                                            ed.insertBefore(fig.nextElementSibling, fig);
                                            fig.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                                            this.markDirty();
                                        }
                                    },
                                    removeSelectedFigure() {
                                        const fig = this.selectedFigure;
                                        if (!fig) return;
                                        this.clearSelectedFigure();
                                        fig.remove();
                                        this.markDirty();
                                    },
                                    getCleanEditorHtml() {
                                        const ed = this.$refs.editor;
                                        if (!ed) return '';
                                        const clone = ed.cloneNode(true);
                                        clone.querySelectorAll('.is-selected-figure').forEach(el => {
                                            el.classList.remove('is-selected-figure');
                                        });
                                        return clone.innerHTML;
                                    },
                                    async persist(statusOverride = null) {
                                        clearTimeout(this.debounceTimer);
                                        const ed = this.$refs.editor;
                                        if (!ed) return;
                                        this.saveState = 'saving';
                                        this.saveMessage = 'Menyimpan perubahan...';
                                        try {
                                            const payload = {
                                                content: this.getCleanEditorHtml(),
                                    keywords: config.keywords,
                                                expected_updated_at: this.expectedUpdatedAt,
                                            };
                                            if (statusOverride) {
                                                payload.status = statusOverride;
                                            }
                                            const res = await fetch(this.saveUrl, {
                                                method: 'PUT',
                                                headers: {
                                                    'Content-Type': 'application/json',
                                                    'Accept': 'application/json',
                                                    'X-CSRF-TOKEN': this.csrfToken,
                                                },
                                                body: JSON.stringify(payload),
                                            });
                                            const data = await res.json();
                                            if (res.status === 409) {
                                                this.saveState = 'conflict';
                                                this.saveMessage = data.message || 'Bab ini baru diperbarui anggota lain. Muat ulang halaman.';
                                                return;
                                            }
                                            if (!res.ok || !data.ok) {
                                                this.saveState = 'error';
                                                this.saveMessage = data.message || 'Gagal menyimpan perubahan.';
                                                return;
                                            }
                                            this.expectedUpdatedAt = data.updated_at || '';
                                            this.lastEditedBy = data.last_edited_by_name || '';
                                            this.lastEditedAt = data.last_edited_at_human || '';
                                            this.wordCount = data.word_count ?? this.wordCount;
                                            this.statusLabel = data.status_label || this.statusLabel;
                                            this.saveState = 'saved';
                                            this.saveMessage = statusOverride === 'ready' ? 'Ditandai Siap Review.' : 'Tersimpan otomatis.';
                                        } catch (e) {
                                            this.saveState = 'error';
                                            this.saveMessage = 'Koneksi terputus saat menyimpan.';
                                        }
                                    },
                                };
                            };
                        </script>
                    @endif

                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden"
                         @if($canEdit)
                             x-data="capstoneReportEditor({ saveUrl: @js($saveUrl), uploadUrl: @js($uploadUrl), csrfToken: @js(csrf_token()), keywords: @js($initialKeywords), expectedUpdatedAt: @js($initialUpdatedAt), wordCount: @js((int) ($activeSection?->word_count ?? 0)), lastEditedBy: @js((string) ($activeSection?->lastEditor?->name ?? '')), lastEditedAt: @js((string) ($activeSection?->last_edited_at ? $activeSection->last_edited_at->locale('id')->translatedFormat('d M Y H:i') . ' WIB' : '')), statusLabel: @js((string) ($activeSection?->status_label ?? 'Draft')) })"
                         @endif>

                        {{-- Chapter Header --}}
                        <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-base sm:text-lg font-bold text-slate-800 dark:text-slate-100">
                                        {{ $activeSectionMeta['title'] }}
                                    </h2>
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $activeSection?->status_badge_class ?? 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700' }}">
                                        @if($canEdit)
                                            <span x-text="statusLabel">{{ $activeSection?->status_label ?? 'Draft' }}</span>
                                        @else
                                            {{ $activeSection?->status_label ?? 'Kosong' }}
                                        @endif
                                    </span>
                                </div>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                                    @if($canEdit)
                                        <span x-show="lastEditedBy" x-cloak>
                                            Terakhir diedit oleh <strong class="text-slate-700 dark:text-slate-200" x-text="lastEditedBy"></strong>
                                            &middot; <span x-text="lastEditedAt"></span>
                                        </span>
                                        <span x-show="!lastEditedBy">Belum ada perubahan tersimpan.</span>
                                        &middot; <span class="tabular-nums" x-text="wordCount + ' kata'"></span>
                                    @else
                                        @if($activeSection?->lastEditor)
                                            Terakhir diedit oleh <strong class="text-slate-700 dark:text-slate-200">{{ $activeSection->lastEditor->name }}</strong>
                                            &middot; {{ $activeSection->last_edited_at?->locale('id')->translatedFormat('d M Y H:i') }} WIB
                                        @else
                                            Belum diisi oleh tim mahasiswa.
                                        @endif
                                        &middot; <span class="tabular-nums">{{ $activeSection?->word_count ?? 0 }} kata</span>
                                    @endif
                                </p>
                            </div>

                            @if($canEdit)
                                <div class="inline-flex items-center gap-1.5 text-xs font-semibold shrink-0"
                                     :class="{
                                         'text-slate-400': saveState === 'idle',
                                         'text-amber-600 dark:text-amber-400': saveState === 'dirty' || saveState === 'conflict',
                                         'text-blue-600 dark:text-blue-400': saveState === 'saving',
                                         'text-emerald-600 dark:text-emerald-400': saveState === 'saved',
                                         'text-rose-600 dark:text-rose-400': saveState === 'error',
                                     }">
                                    <span class="w-2 h-2 rounded-full"
                                          :class="{
                                              'bg-slate-300 dark:bg-slate-600': saveState === 'idle',
                                              'bg-amber-500': saveState === 'dirty' || saveState === 'conflict',
                                              'bg-blue-500 animate-pulse': saveState === 'saving',
                                              'bg-emerald-500': saveState === 'saved',
                                              'bg-rose-500': saveState === 'error',
                                          }"></span>
                                    <span x-text="saveMessage || 'Auto-save aktif'"></span>
                                </div>
                            @endif
                        </div>

                        {{-- Conflict Warning --}}
                        @if($canEdit)
                            <div x-show="saveState === 'conflict'" x-cloak class="px-5 py-3 bg-amber-50 dark:bg-amber-950/40 border-b border-amber-200 dark:border-amber-800/60 flex flex-wrap items-center justify-between gap-2 text-xs text-amber-900 dark:text-amber-200">
                                <span x-text="saveMessage"></span>
                                <button type="button" onclick="window.location.reload()" class="h-8 px-3 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-semibold cursor-pointer">Muat Ulang</button>
                            </div>
                        @endif

                        {{-- Reviewer Notes Banner --}}
                        @if($activeSection?->reviewer_notes)
                            <div class="px-5 py-3.5 {{ $activeSection->status === \App\Models\CapstoneReportSection::STATUS_REVISION ? 'bg-rose-50/80 dark:bg-rose-950/30 border-rose-200 dark:border-rose-800/60' : 'bg-blue-50/70 dark:bg-blue-950/30 border-blue-200 dark:border-blue-800/60' }} border-b space-y-1">
                                <p class="text-xs font-bold {{ $activeSection->status === \App\Models\CapstoneReportSection::STATUS_REVISION ? 'text-rose-800 dark:text-rose-200' : 'text-blue-900 dark:text-blue-200' }}">
                                    Catatan Review ({{ $activeSection->reviewer?->name ?? 'Dosen / Kaprodi' }})
                                    @if($activeSection->reviewed_at)
                                        <span class="font-normal opacity-80">&middot; {{ $activeSection->reviewed_at->locale('id')->translatedFormat('d M Y H:i') }} WIB</span>
                                    @endif
                                </p>
                                <p class="text-xs text-slate-700 dark:text-slate-200 leading-relaxed whitespace-pre-line">{{ $activeSection->reviewer_notes }}</p>
                            </div>
                        @endif

                        {{-- Official Section Guide --}}
                        <div class="px-5 py-3.5 bg-slate-50/70 dark:bg-slate-800/40 border-b border-slate-100 dark:border-slate-800 space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                                    Panduan Isi Resmi {{ $activeSectionMeta['code'] }}
                                </p>
                                @if($canEdit)
                                    <div class="flex flex-wrap items-center gap-2">
                                        @if($activeSectionKey === 'bab_5' && $techStackHtml !== '')
                                            <button type="button" @click="insertStarter(@js($techStackHtml))"
                                                    class="h-7 px-2.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-800 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60 text-[11px] font-semibold cursor-pointer">
                                                Sisipkan Tech Stack
                                            </button>
                                        @endif
                                        <button type="button" @click="insertStarter(@js($activeSectionMeta['starter_html']))"
                                                class="h-7 px-2.5 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-[11px] font-semibold cursor-pointer">
                                            Isi Kerangka Bab
                                        </button>
                                    </div>
                                @endif
                            </div>
                            <ul class="list-disc list-inside text-xs text-slate-600 dark:text-slate-300 space-y-0.5">
                                @foreach($activeSectionMeta['hints'] as $hint)
                                    <li>{{ $hint }}</li>
                                @endforeach
                            </ul>
                        </div>

                        @if($canEdit)
                            {{-- Student Live Editor --}}
                            <div @keydown.escape.window="isFullscreen = false"
                                 :class="isFullscreen ? 'fixed inset-0 z-50 bg-white dark:bg-slate-900 overflow-y-auto p-4 sm:p-6 flex flex-col gap-3' : 'p-5 space-y-4'">
                                @if(in_array($activeSectionKey, ['abstrak', 'abstract_en'], true))
                                    <div>
                                        <label for="report-keywords" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">
                                            {{ $activeSectionKey === 'abstract_en' ? 'Keywords (separate with commas)' : 'Kata Kunci (pisahkan dengan koma)' }}
                                        </label>
                                        <input id="report-keywords" type="text" x-model="keywords" @input="markDirty()" maxlength="255"
                                               placeholder="{{ $activeSectionKey === 'abstract_en' ? 'Example: Information System, Capstone Project, Laravel, Web' : 'Contoh: Sistem Informasi, Capstone Project, Laravel, Web' }}"
                                               class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs sm:text-sm text-slate-800 dark:text-slate-100">
                                    </div>
                                @endif

                                {{-- Rich Text Toolbar (Word / Google Docs Style) --}}
                                <div class="sticky top-0 z-20 flex flex-wrap items-center gap-1 p-2 rounded-xl bg-slate-50/95 dark:bg-slate-800/95 backdrop-blur border border-slate-200 dark:border-slate-700 shadow-sm">
                                    {{-- Undo / Redo --}}
                                    <div class="inline-flex items-center gap-0.5">
                                        <button type="button" @click="exec('undo')" title="Urungkan (Ctrl+Z)" class="h-8 w-8 rounded-lg text-slate-700 dark:text-slate-200 hover:bg-white dark:hover:bg-slate-700 cursor-pointer inline-flex items-center justify-center">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a5 5 0 015 5v2M3 10l4-4M3 10l4 4" /></svg>
                                        </button>
                                        <button type="button" @click="exec('redo')" title="Ulangi (Ctrl+Y)" class="h-8 w-8 rounded-lg text-slate-700 dark:text-slate-200 hover:bg-white dark:hover:bg-slate-700 cursor-pointer inline-flex items-center justify-center">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 10H11a5 5 0 00-5 5v2M21 10l-4-4M21 10l-4 4" /></svg>
                                        </button>
                                    </div>

                                    <span class="w-px h-5 bg-slate-300 dark:bg-slate-600 mx-0.5"></span>

                                    {{-- Block Style Dropdown --}}
                                    <select x-model="activeBlock"
                                            @mousedown="saveSelection()"
                                            @change="applyBlockTag($event.target.value)"
                                            title="Gaya Teks"
                                            class="h-8 pl-2.5 pr-7 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-semibold text-slate-700 dark:text-slate-200 focus:outline-none focus:border-orange-500 cursor-pointer">
                                        <option value="P">Paragraf</option>
                                        <option value="H2">Judul (H2)</option>
                                        <option value="H3">Sub Judul (H3)</option>
                                        <option value="H4">Sub-Sub (H4)</option>
                                        <option value="BLOCKQUOTE">Kutipan</option>
                                    </select>

                                    <span class="w-px h-5 bg-slate-300 dark:bg-slate-600 mx-0.5"></span>

                                    {{-- Inline Formatting --}}
                                    <div class="inline-flex items-center gap-0.5">
                                        <button type="button" @click="exec('bold')" title="Tebal (Ctrl+B)"
                                                :class="activeFormats.bold ? 'bg-orange-100 text-orange-700 dark:bg-orange-950/60 dark:text-orange-300' : 'text-slate-700 dark:text-slate-200 hover:bg-white dark:hover:bg-slate-700'"
                                                class="h-8 w-8 rounded-lg text-xs font-extrabold cursor-pointer inline-flex items-center justify-center transition-colors">B</button>
                                        <button type="button" @click="exec('italic')" title="Miring (Ctrl+I)"
                                                :class="activeFormats.italic ? 'bg-orange-100 text-orange-700 dark:bg-orange-950/60 dark:text-orange-300' : 'text-slate-700 dark:text-slate-200 hover:bg-white dark:hover:bg-slate-700'"
                                                class="h-8 w-8 rounded-lg text-xs italic font-serif font-bold cursor-pointer inline-flex items-center justify-center transition-colors">I</button>
                                        <button type="button" @click="exec('underline')" title="Garis Bawah (Ctrl+U)"
                                                :class="activeFormats.underline ? 'bg-orange-100 text-orange-700 dark:bg-orange-950/60 dark:text-orange-300' : 'text-slate-700 dark:text-slate-200 hover:bg-white dark:hover:bg-slate-700'"
                                                class="h-8 w-8 rounded-lg text-xs underline font-semibold cursor-pointer inline-flex items-center justify-center transition-colors">U</button>
                                        <button type="button" @click="exec('strikeThrough')" title="Coret (Strikethrough)"
                                                :class="activeFormats.strike ? 'bg-orange-100 text-orange-700 dark:bg-orange-950/60 dark:text-orange-300' : 'text-slate-700 dark:text-slate-200 hover:bg-white dark:hover:bg-slate-700'"
                                                class="h-8 w-8 rounded-lg text-xs line-through font-semibold cursor-pointer inline-flex items-center justify-center transition-colors">S</button>
                                        <button type="button" @click="exec('superscript')" title="Pangkat Atas (Superscript)"
                                                :class="activeFormats.sup ? 'bg-orange-100 text-orange-700 dark:bg-orange-950/60 dark:text-orange-300' : 'text-slate-700 dark:text-slate-200 hover:bg-white dark:hover:bg-slate-700'"
                                                class="h-8 w-8 rounded-lg text-xs font-semibold cursor-pointer inline-flex items-center justify-center transition-colors">x<sup>2</sup></button>
                                        <button type="button" @click="exec('subscript')" title="Indeks Bawah (Subscript)"
                                                :class="activeFormats.sub ? 'bg-orange-100 text-orange-700 dark:bg-orange-950/60 dark:text-orange-300' : 'text-slate-700 dark:text-slate-200 hover:bg-white dark:hover:bg-slate-700'"
                                                class="h-8 w-8 rounded-lg text-xs font-semibold cursor-pointer inline-flex items-center justify-center transition-colors">x<sub>2</sub></button>
                                        <button type="button" @click="toggleHighlight()" title="Stabilo (Highlight Kuning)"
                                                class="h-8 w-8 rounded-lg text-slate-700 dark:text-slate-200 hover:bg-white dark:hover:bg-slate-700 cursor-pointer inline-flex items-center justify-center transition-colors">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536M9 11l6-6 3 3-6 6H9v-3zm-5 9h16" /></svg>
                                        </button>
                                        <button type="button" @click="clearFormatting()" title="Hapus Format Teks"
                                                class="h-8 w-8 rounded-lg text-slate-700 dark:text-slate-200 hover:bg-white dark:hover:bg-slate-700 cursor-pointer inline-flex items-center justify-center transition-colors">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M8 6h12M12 6l-3 12" /></svg>
                                        </button>
                                    </div>

                                    <span class="w-px h-5 bg-slate-300 dark:bg-slate-600 mx-0.5"></span>

                                    {{-- Text Alignment --}}
                                    <div class="inline-flex items-center gap-0.5">
                                        <button type="button" @click="applyAlign('left')" title="Rata Kiri"
                                                :class="activeAlign === 'left' ? 'bg-orange-100 text-orange-700 dark:bg-orange-950/60 dark:text-orange-300' : 'text-slate-700 dark:text-slate-200 hover:bg-white dark:hover:bg-slate-700'"
                                                class="h-8 w-8 rounded-lg cursor-pointer inline-flex items-center justify-center transition-colors">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h10M4 14h16M4 18h10" /></svg>
                                        </button>
                                        <button type="button" @click="applyAlign('center')" title="Rata Tengah"
                                                :class="activeAlign === 'center' ? 'bg-orange-100 text-orange-700 dark:bg-orange-950/60 dark:text-orange-300' : 'text-slate-700 dark:text-slate-200 hover:bg-white dark:hover:bg-slate-700'"
                                                class="h-8 w-8 rounded-lg cursor-pointer inline-flex items-center justify-center transition-colors">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M7 10h10M4 14h16M7 18h10" /></svg>
                                        </button>
                                        <button type="button" @click="applyAlign('right')" title="Rata Kanan"
                                                :class="activeAlign === 'right' ? 'bg-orange-100 text-orange-700 dark:bg-orange-950/60 dark:text-orange-300' : 'text-slate-700 dark:text-slate-200 hover:bg-white dark:hover:bg-slate-700'"
                                                class="h-8 w-8 rounded-lg cursor-pointer inline-flex items-center justify-center transition-colors">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M10 10h10M4 14h16M10 18h10" /></svg>
                                        </button>
                                        <button type="button" @click="applyAlign('justify')" title="Rata Kiri-Kanan (Justify)"
                                                :class="activeAlign === 'justify' ? 'bg-orange-100 text-orange-700 dark:bg-orange-950/60 dark:text-orange-300' : 'text-slate-700 dark:text-slate-200 hover:bg-white dark:hover:bg-slate-700'"
                                                class="h-8 w-8 rounded-lg cursor-pointer inline-flex items-center justify-center transition-colors">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16" /></svg>
                                        </button>
                                    </div>

                                    <span class="w-px h-5 bg-slate-300 dark:bg-slate-600 mx-0.5"></span>

                                    {{-- Lists & Indentation --}}
                                    <div class="inline-flex items-center gap-0.5">
                                        <button type="button" @click="exec('insertUnorderedList')" title="Daftar Poin"
                                                :class="activeFormats.ul ? 'bg-orange-100 text-orange-700 dark:bg-orange-950/60 dark:text-orange-300' : 'text-slate-700 dark:text-slate-200 hover:bg-white dark:hover:bg-slate-700'"
                                                class="h-8 w-8 rounded-lg cursor-pointer inline-flex items-center justify-center transition-colors">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01" /></svg>
                                        </button>
                                        <button type="button" @click="exec('insertOrderedList')" title="Daftar Bernomor"
                                                :class="activeFormats.ol ? 'bg-orange-100 text-orange-700 dark:bg-orange-950/60 dark:text-orange-300' : 'text-slate-700 dark:text-slate-200 hover:bg-white dark:hover:bg-slate-700'"
                                                class="h-8 w-8 rounded-lg text-[11px] font-bold cursor-pointer inline-flex items-center justify-center transition-colors">1.</button>
                                        <button type="button" @click="exec('outdent')" title="Kurangi Indent"
                                                class="h-8 w-8 rounded-lg text-slate-700 dark:text-slate-200 hover:bg-white dark:hover:bg-slate-700 cursor-pointer inline-flex items-center justify-center transition-colors">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M11 12h9M4 18h16M7 9l-3 3 3 3" /></svg>
                                        </button>
                                        <button type="button" @click="exec('indent')" title="Tambah Indent"
                                                class="h-8 w-8 rounded-lg text-slate-700 dark:text-slate-200 hover:bg-white dark:hover:bg-slate-700 cursor-pointer inline-flex items-center justify-center transition-colors">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M11 12h9M4 18h16M4 9l3 3-3 3" /></svg>
                                        </button>
                                    </div>

                                    <span class="w-px h-5 bg-slate-300 dark:bg-slate-600 mx-0.5"></span>

                                    {{-- Insert Tools --}}
                                    <div class="inline-flex items-center gap-0.5">
                                        <button type="button" @click="insertLink()" title="Sisipkan Tautan / Link"
                                                class="h-8 w-8 rounded-lg text-slate-700 dark:text-slate-200 hover:bg-white dark:hover:bg-slate-700 cursor-pointer inline-flex items-center justify-center transition-colors">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" /></svg>
                                        </button>
                                        <button type="button" @click="insertTable()" title="Sisipkan Tabel"
                                                class="h-8 px-2 rounded-lg text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-white dark:hover:bg-slate-700 cursor-pointer inline-flex items-center gap-1 transition-colors">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18M10 3v18M4 5a1 1 0 011-1h14a1 1 0 011 1v14a1 1 0 01-1 1H5a1 1 0 01-1-1V5z" /></svg>
                                            <span class="hidden md:inline">Tabel</span>
                                        </button>
                                        <button type="button" @click="insertCodeBlock()" title="Sisipkan Blok Kode"
                                                class="h-8 px-2 rounded-lg text-xs font-mono font-semibold text-slate-700 dark:text-slate-200 hover:bg-white dark:hover:bg-slate-700 cursor-pointer transition-colors">&lt;/&gt;</button>
                                        <button type="button" @click="insertHr()" title="Sisipkan Garis Pemisah"
                                                class="h-8 w-8 rounded-lg text-slate-700 dark:text-slate-200 hover:bg-white dark:hover:bg-slate-700 cursor-pointer inline-flex items-center justify-center transition-colors">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 12h16" /></svg>
                                        </button>
                                    </div>

                                    {{-- Right Actions: Upload Image & Fullscreen --}}
                                    <div class="inline-flex items-center gap-1.5 ml-auto">
                                        <label @mousedown="saveSelection()" class="h-8 px-2.5 rounded-lg text-xs font-semibold text-orange-700 dark:text-orange-300 bg-orange-50 hover:bg-orange-100 dark:bg-orange-950/40 dark:hover:bg-orange-900/50 border border-orange-200 dark:border-orange-800/60 cursor-pointer inline-flex items-center gap-1 transition-colors">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                                            <span x-text="uploading ? 'Mengunggah...' : 'Gambar'"></span>
                                            <input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="handleImageUpload($event)">
                                        </label>
                                        <button type="button" @click="isFullscreen = !isFullscreen"
                                                :title="isFullscreen ? 'Keluar Layar Penuh (Esc)' : 'Mode Fokus Layar Penuh'"
                                                :class="isFullscreen ? 'bg-slate-800 text-white dark:bg-slate-200 dark:text-slate-900' : 'text-slate-600 dark:text-slate-300 hover:bg-white dark:hover:bg-slate-700 border border-slate-200 dark:border-slate-700'"
                                                class="h-8 w-8 rounded-lg cursor-pointer inline-flex items-center justify-center transition-colors">
                                            <svg x-show="!isFullscreen" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4" /></svg>
                                            <svg x-show="isFullscreen" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 9L4 4m0 0v4m0-4h4m7 5l5-5m0 0v4m0-4h-4M9 15l-5 5m0 0v-4m0 4h4m7-5l5 5m0 0v-4m0 4h-4" /></svg>
                                        </button>
                                    </div>
                                </div>

                                {{-- Contextual Table Inspector Bar --}}
                                <div x-show="selectedCell && !selectedFigure" x-cloak
                                     class="rounded-xl bg-blue-50/70 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-800/60 px-3.5 py-2 flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="text-[11px] font-bold uppercase tracking-wider text-blue-800 dark:text-blue-300 mr-1">Atur Tabel</span>
                                        <button type="button" @click="addTableRow()" class="h-7 px-2.5 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-blue-200 dark:border-blue-800/70 text-[11px] font-semibold cursor-pointer">+ Baris</button>
                                        <button type="button" @click="addTableCol()" class="h-7 px-2.5 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-blue-200 dark:border-blue-800/70 text-[11px] font-semibold cursor-pointer">+ Kolom</button>
                                        <button type="button" @click="deleteTableRow()" class="h-7 px-2.5 rounded-lg bg-white hover:bg-rose-50 text-rose-700 dark:bg-slate-900 dark:hover:bg-rose-950/40 dark:text-rose-300 border border-rose-200 dark:border-rose-800/60 text-[11px] font-semibold cursor-pointer">- Baris</button>
                                        <button type="button" @click="deleteTableCol()" class="h-7 px-2.5 rounded-lg bg-white hover:bg-rose-50 text-rose-700 dark:bg-slate-900 dark:hover:bg-rose-950/40 dark:text-rose-300 border border-rose-200 dark:border-rose-800/60 text-[11px] font-semibold cursor-pointer">- Kolom</button>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <button type="button" @click="removeSelectedTable()" class="h-7 px-2.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 dark:text-rose-300 border border-rose-200 dark:border-rose-800/60 text-[11px] font-semibold cursor-pointer">Hapus Tabel</button>
                                        <button type="button" @click="selectedCell = null" title="Tutup" class="h-7 w-7 rounded-lg bg-white hover:bg-slate-50 text-slate-500 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-400 border border-slate-200 dark:border-slate-700 cursor-pointer inline-flex items-center justify-center">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                        </button>
                                    </div>
                                </div>

                                {{-- Contextual Image Inspector Bar --}}
                                <div x-show="selectedFigure" x-cloak
                                     class="rounded-xl bg-orange-50/70 dark:bg-orange-950/30 border border-orange-200 dark:border-orange-800/60 px-3.5 py-2.5 space-y-2.5">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="text-[11px] font-bold uppercase tracking-wider text-orange-800 dark:text-orange-300">Atur Gambar</span>
                                            {{-- Width --}}
                                            <div class="inline-flex rounded-lg border border-orange-200 dark:border-orange-800/70 bg-white dark:bg-slate-900 p-0.5">
                                                <button type="button" @click="setFigureWidth('w-25')"
                                                        :class="selectedWidth === 'w-25' ? 'bg-orange-600 text-white' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'"
                                                        class="h-7 px-2 rounded-md text-[11px] font-semibold cursor-pointer transition-colors">25%</button>
                                                <button type="button" @click="setFigureWidth('w-50')"
                                                        :class="selectedWidth === 'w-50' ? 'bg-orange-600 text-white' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'"
                                                        class="h-7 px-2 rounded-md text-[11px] font-semibold cursor-pointer transition-colors">50%</button>
                                                <button type="button" @click="setFigureWidth('w-75')"
                                                        :class="selectedWidth === 'w-75' ? 'bg-orange-600 text-white' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'"
                                                        class="h-7 px-2 rounded-md text-[11px] font-semibold cursor-pointer transition-colors">75%</button>
                                                <button type="button" @click="setFigureWidth('w-100')"
                                                        :class="selectedWidth === 'w-100' ? 'bg-orange-600 text-white' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'"
                                                        class="h-7 px-2 rounded-md text-[11px] font-semibold cursor-pointer transition-colors">100%</button>
                                            </div>
                                            {{-- Alignment --}}
                                            <div class="inline-flex rounded-lg border border-orange-200 dark:border-orange-800/70 bg-white dark:bg-slate-900 p-0.5">
                                                <button type="button" @click="setFigureAlign('align-left')" title="Rata Kiri"
                                                        :class="selectedAlign === 'align-left' ? 'bg-orange-600 text-white' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'"
                                                        class="h-7 px-2 rounded-md text-[11px] font-semibold cursor-pointer inline-flex items-center gap-1 transition-colors">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h10M4 18h14" /></svg>
                                                    <span class="hidden sm:inline">Kiri</span>
                                                </button>
                                                <button type="button" @click="setFigureAlign('align-center')" title="Rata Tengah"
                                                        :class="selectedAlign === 'align-center' ? 'bg-orange-600 text-white' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'"
                                                        class="h-7 px-2 rounded-md text-[11px] font-semibold cursor-pointer inline-flex items-center gap-1 transition-colors">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M7 12h10M5 18h14" /></svg>
                                                    <span class="hidden sm:inline">Tengah</span>
                                                </button>
                                                <button type="button" @click="setFigureAlign('align-right')" title="Rata Kanan"
                                                        :class="selectedAlign === 'align-right' ? 'bg-orange-600 text-white' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'"
                                                        class="h-7 px-2 rounded-md text-[11px] font-semibold cursor-pointer inline-flex items-center gap-1 transition-colors">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M10 12h10M6 18h14" /></svg>
                                                    <span class="hidden sm:inline">Kanan</span>
                                                </button>
                                            </div>
                                        </div>

                                        <div class="flex items-center gap-1.5">
                                            <button type="button" @click="moveFigure('up')" title="Pindah ke Atas"
                                                    class="h-7 px-2 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-[11px] font-semibold cursor-pointer inline-flex items-center gap-1">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7" /></svg>
                                                <span class="hidden sm:inline">Naik</span>
                                            </button>
                                            <button type="button" @click="moveFigure('down')" title="Pindah ke Bawah"
                                                    class="h-7 px-2 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-[11px] font-semibold cursor-pointer inline-flex items-center gap-1">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                                                <span class="hidden sm:inline">Turun</span>
                                            </button>
                                            <button type="button" @click="removeSelectedFigure()" title="Hapus Gambar"
                                                    class="h-7 px-2 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 dark:text-rose-300 border border-rose-200 dark:border-rose-800/60 text-[11px] font-semibold cursor-pointer inline-flex items-center gap-1">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                                <span class="hidden sm:inline">Hapus</span>
                                            </button>
                                            <button type="button" @click="clearSelectedFigure()" title="Tutup Pengaturan Gambar"
                                                    class="h-7 w-7 rounded-lg bg-white hover:bg-slate-50 text-slate-500 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-400 border border-slate-200 dark:border-slate-700 cursor-pointer inline-flex items-center justify-center">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <label class="text-[11px] font-semibold text-slate-600 dark:text-slate-300 shrink-0">Keterangan:</label>
                                        <input type="text"
                                               x-model="selectedCaption"
                                               @input="updateFigureCaption($event.target.value)"
                                               placeholder="Keterangan gambar (muncul di Daftar Gambar)..."
                                               class="flex-1 min-w-0 h-8 px-2.5 rounded-lg border border-orange-200 dark:border-orange-800/60 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 focus:outline-none focus:border-orange-500 focus:ring-1 focus:ring-orange-500/30">
                                    </div>
                                </div>

                                {{-- Editable Area --}}
                                <div x-ref="editor"
                                     contenteditable="true"
                                     @input="markDirty()"
                                     @keyup="saveSelection(); updateActiveFormats()"
                                     @mouseup="saveSelection(); updateActiveFormats()"
                                     @click="handleEditorClick($event)"
                                     @paste="handlePaste($event)"
                                     @dragover.prevent="isDraggingFile = true"
                                     @dragleave.prevent="isDraggingFile = false"
                                     @drop.prevent="handleDrop($event)"
                                     :class="[isDraggingFile ? 'ring-2 ring-inset ring-orange-500 bg-orange-50/40 dark:bg-orange-950/20' : '', isFullscreen ? 'flex-1 min-h-[60vh]' : 'min-h-[380px]']"
                                     class="capstone-prose p-4 sm:p-5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-colors">{!! $initialHtml !!}</div>

                                {{-- Action Buttons --}}
                                <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-100 dark:border-slate-800">
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                        Simpan otomatis 3 detik setelah mengetik. Tip: Paste (Ctrl+V) screenshot atau Drag &amp; Drop gambar langsung ke editor, lalu klik gambar untuk mengatur ukuran, posisi, dan keterangan.
                                    </p>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <button type="button" @click="persist('draft')"
                                                class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">
                                            Simpan Draft
                                        </button>
                                        <button type="button" @click="persist('ready')"
                                                class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">
                                            Tandai Siap Review
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @else
                            {{-- Dosen / Kaprodi Reader View --}}
                            <div class="p-5 sm:p-6 space-y-6">
                                @if(in_array($activeSectionKey, ['abstrak', 'abstract_en'], true) && filled($activeSection?->keywords))
                                    <div class="text-xs text-slate-600 dark:text-slate-300">
                                        <strong>{{ $activeSectionKey === 'abstract_en' ? 'Keywords:' : 'Kata Kunci:' }}</strong> <span class="italic">{{ $activeSection->keywords }}</span>
                                    </div>
                                @endif

                                @if(filled($activeSection?->content))
                                    <div class="capstone-prose text-sm text-slate-800 dark:text-slate-100">
                                        {!! $activeSection->content !!}
                                    </div>
                                @else
                                    <div class="p-8 rounded-xl border border-dashed border-slate-300 dark:border-slate-700 text-center text-xs text-slate-500 dark:text-slate-400">
                                        Bab ini belum diisi oleh tim mahasiswa.
                                    </div>
                                @endif

                                @if($canReview)
                                    <form method="POST" action="{{ $reviewUrl }}" class="pt-5 border-t border-slate-200 dark:border-slate-800 space-y-3">
                                        @csrf
                                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Review Bab {{ $activeSectionMeta['code'] }}</h3>
                                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                            <div>
                                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Status Bab</label>
                                                <select name="status" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-semibold text-slate-700 dark:text-slate-200">
                                                    @foreach(\App\Models\CapstoneReportSection::STATUSES as $stKey => $stLabel)
                                                        <option value="{{ $stKey }}" @selected(($activeSection?->status ?? 'draft') === $stKey)>{{ $stLabel }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="sm:col-span-2">
                                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Catatan Review / Masukan</label>
                                                <textarea name="reviewer_notes" rows="2" maxlength="2000"
                                                          placeholder="Tuliskan masukan atau poin revisi untuk bab ini..."
                                                          class="w-full px-3.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100">{{ old('reviewer_notes', $activeSection?->reviewer_notes) }}</textarea>
                                            </div>
                                        </div>
                                        <div class="flex justify-end">
                                            <button type="submit" class="h-10 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">
                                                Simpan Review Bab
                                            </button>
                                        </div>
                                    </form>
                                @endif
                            </div>
                        @endif
                    </div>
                </section>
            </div>
        @endif
    </div>
</x-app-layout>

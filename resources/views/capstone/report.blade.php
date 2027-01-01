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
        .capstone-prose img { max-width: 100%; height: auto; border-radius: 0.75rem; margin: 0.75rem 0; border: 1px solid rgba(148, 163, 184, 0.3); }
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
                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden"
                         @if($canEdit)
                             x-data="{
                                 saveUrl: @js($saveUrl),
                                 uploadUrl: @js($uploadUrl),
                                 csrfToken: @js(csrf_token()),
                                 keywords: @js($initialKeywords),
                                 expectedUpdatedAt: @js($initialUpdatedAt),
                                 saveState: 'idle',
                                 saveMessage: '',
                                 wordCount: @js((int) ($activeSection?->word_count ?? 0)),
                                 lastEditedBy: @js((string) ($activeSection?->lastEditor?->name ?? '')),
                                 lastEditedAt: @js((string) ($activeSection?->last_edited_at ? $activeSection->last_edited_at->locale('id')->translatedFormat('d M Y H:i') . ' WIB' : '')),
                                 statusLabel: @js((string) ($activeSection?->status_label ?? 'Draft')),
                                 debounceTimer: null,
                                 uploading: false,
                                 showHints: true,
                                 init() {
                                     this.recount();
                                 },
                                 recount() {
                                     const ed = this.$refs.editor;
                                     if (!ed) return;
                                     const text = (ed.innerText || '').trim();
                                     this.wordCount = text === '' ? 0 : text.split(/\s+/).length;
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
                                     this.$refs.editor.focus();
                                     document.execCommand(cmd, false, value);
                                     this.markDirty();
                                 },
                                 insertHtml(html) {
                                     this.$refs.editor.focus();
                                     document.execCommand('insertHTML', false, html);
                                     this.markDirty();
                                 },
                                 insertTable() {
                                     this.insertHtml('<table><thead><tr><th>Kolom 1</th><th>Kolom 2</th><th>Kolom 3</th></tr></thead><tbody><tr><td>Isi 1</td><td>Isi 2</td><td>Isi 3</td></tr></tbody></table><p></p>');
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
                                 async handleImageUpload(event) {
                                     const file = event.target.files?.[0];
                                     if (!file) return;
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
                                             const safeAlt = file.name.replace(/\.[^/.]+$/, '').replace(/[\x22\x27<>]/g, '');
                                             this.insertHtml('<p><img src=\x22' + data.url + '\x22 alt=\x22' + safeAlt + '\x22 /></p><p></p>');
                                             this.saveMessage = 'Gambar berhasil disisipkan.';
                                         }
                                     } catch (e) {
                                         this.saveState = 'error';
                                         this.saveMessage = 'Gagal menghubungi server saat unggah gambar.';
                                     } finally {
                                         this.uploading = false;
                                         event.target.value = '';
                                     }
                                 },
                                 async persist(statusOverride = null) {
                                     clearTimeout(this.debounceTimer);
                                     const ed = this.$refs.editor;
                                     if (!ed) return;
                                     this.saveState = 'saving';
                                     this.saveMessage = 'Menyimpan perubahan...';
                                     try {
                                         const payload = {
                                             content: ed.innerHTML,
                                             keywords: this.keywords,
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
                             }"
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
                            <div class="p-5 space-y-4">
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

                                {{-- Rich Text Toolbar --}}
                                <div class="flex flex-wrap items-center gap-1 p-2 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                                    <button type="button" @click="exec('formatBlock', 'H2')" title="Judul Besar (H2)" class="h-8 px-2.5 rounded-lg text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-white dark:hover:bg-slate-700 cursor-pointer">H2</button>
                                    <button type="button" @click="exec('formatBlock', 'H3')" title="Sub Judul (H3)" class="h-8 px-2.5 rounded-lg text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-white dark:hover:bg-slate-700 cursor-pointer">H3</button>
                                    <button type="button" @click="exec('formatBlock', 'P')" title="Paragraf Normal" class="h-8 px-2.5 rounded-lg text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-white dark:hover:bg-slate-700 cursor-pointer">P</button>
                                    <span class="w-px h-5 bg-slate-300 dark:bg-slate-600 mx-1"></span>
                                    <button type="button" @click="exec('bold')" title="Tebal" class="h-8 w-8 rounded-lg text-xs font-extrabold text-slate-700 dark:text-slate-200 hover:bg-white dark:hover:bg-slate-700 cursor-pointer">B</button>
                                    <button type="button" @click="exec('italic')" title="Miring" class="h-8 w-8 rounded-lg text-xs italic font-semibold text-slate-700 dark:text-slate-200 hover:bg-white dark:hover:bg-slate-700 cursor-pointer">I</button>
                                    <button type="button" @click="exec('underline')" title="Garis Bawah" class="h-8 w-8 rounded-lg text-xs underline font-semibold text-slate-700 dark:text-slate-200 hover:bg-white dark:hover:bg-slate-700 cursor-pointer">U</button>
                                    <span class="w-px h-5 bg-slate-300 dark:bg-slate-600 mx-1"></span>
                                    <button type="button" @click="exec('insertUnorderedList')" title="Daftar Poin" class="h-8 px-2 rounded-lg text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-white dark:hover:bg-slate-700 cursor-pointer inline-flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" /></svg>
                                        <span class="hidden sm:inline">Poin</span>
                                    </button>
                                    <button type="button" @click="exec('insertOrderedList')" title="Daftar Bernomor" class="h-8 px-2 rounded-lg text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-white dark:hover:bg-slate-700 cursor-pointer inline-flex items-center gap-1">
                                        <span>1.</span>
                                        <span class="hidden sm:inline">Nomor</span>
                                    </button>
                                    <button type="button" @click="insertTable()" title="Sisipkan Tabel" class="h-8 px-2 rounded-lg text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-white dark:hover:bg-slate-700 cursor-pointer">Tabel</button>
                                    <button type="button" @click="insertCodeBlock()" title="Sisipkan Blok Kode" class="h-8 px-2 rounded-lg text-xs font-mono font-semibold text-slate-700 dark:text-slate-200 hover:bg-white dark:hover:bg-slate-700 cursor-pointer">&lt;/&gt;</button>
                                    <label class="h-8 px-2.5 rounded-lg text-xs font-semibold text-orange-700 dark:text-orange-300 bg-orange-50 hover:bg-orange-100 dark:bg-orange-950/40 dark:hover:bg-orange-900/50 border border-orange-200 dark:border-orange-800/60 cursor-pointer inline-flex items-center gap-1 ml-auto">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                                        <span x-text="uploading ? 'Mengunggah...' : 'Gambar'"></span>
                                        <input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="handleImageUpload($event)">
                                    </label>
                                </div>

                                {{-- Editable Area --}}
                                <div x-ref="editor"
                                     contenteditable="true"
                                     @input="markDirty()"
                                     class="capstone-prose min-h-[380px] p-4 sm:p-5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20">{!! $initialHtml !!}</div>

                                {{-- Action Buttons --}}
                                <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-100 dark:border-slate-800">
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                        Perubahan disimpan otomatis 3 detik setelah Anda berhenti mengetik.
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

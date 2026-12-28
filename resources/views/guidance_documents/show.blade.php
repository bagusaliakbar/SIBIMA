<x-app-layout>
    <x-slot name="header">
        <div class="w-full print:hidden">
            <x-breadcrumb :items="[
                ['label' => 'Panduan & Dokumen', 'route' => 'guidance-documents.index'],
                ['label' => $guidanceDocument->title, 'route' => null]
            ]" />
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap mb-1.5">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold tracking-wide {{ $guidanceDocument->category_color === 'orange' ? 'bg-orange-50 dark:bg-orange-950/40 text-orange-700 dark:text-orange-300 border border-orange-200 dark:border-orange-800/60' : ($guidanceDocument->category_color === 'indigo' ? 'bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300 border border-indigo-200/60 dark:border-indigo-700/50' : ($guidanceDocument->category_color === 'emerald' ? 'bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-300 border border-emerald-200/60 dark:border-emerald-700/50' : ($guidanceDocument->category_color === 'amber' ? 'bg-amber-50 dark:bg-amber-900/30 text-amber-700 dark:text-amber-300 border border-amber-200/60 dark:border-amber-700/50' : 'bg-slate-100 dark:bg-slate-700/60 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-600'))) }}">
                            {{ $guidanceDocument->category_label }}
                        </span>
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-blue-50 text-blue-700 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                            <span>Baca Online</span>
                        </span>
                        @if(!$guidanceDocument->is_active)
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-600 border border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700">
                                Draf
                            </span>
                        @endif
                    </div>
                    <h2 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white tracking-tight">
                        {{ $guidanceDocument->title }}
                    </h2>
                    @if($guidanceDocument->description)
                        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1 font-medium leading-relaxed max-w-3xl">
                            {{ $guidanceDocument->description }}
                        </p>
                    @endif
                </div>

                <div class="flex items-center gap-2 flex-wrap shrink-0">
                    <a href="{{ route('guidance-documents.index') }}"
                       class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 shadow-xs transition-colors">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                        <span>Kembali</span>
                    </a>

                    @if($guidanceDocument->hasFile())
                        <a href="{{ route('guidance-documents.download', $guidanceDocument->id) }}"
                           class="h-10 px-3.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-800 dark:bg-blue-950/40 dark:hover:bg-blue-900/60 dark:text-blue-300 border border-blue-200 dark:border-blue-800/60 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            <span>Unduh Lampiran ({{ strtoupper($guidanceDocument->file_extension ?: 'FILE') }})</span>
                        </a>
                    @endif

                    <button type="button"
                            onclick="window.print()"
                            class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 cursor-pointer transition-colors">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        <span>Cetak / PDF</span>
                    </button>
                </div>
            </div>
        </div>
    </x-slot>

    <style>
        .sibima-md {
            color: #1e293b;
            font-size: 0.9375rem;
            line-height: 1.75;
        }
        .dark .sibima-md {
            color: #e2e8f0;
        }
        .sibima-md h1 {
            font-size: 1.65rem;
            font-weight: 800;
            line-height: 1.25;
            margin-top: 0.25rem;
            margin-bottom: 1rem;
            color: #0f172a;
        }
        .dark .sibima-md h1 { color: #f8fafc; }
        .sibima-md h2 {
            font-size: 1.3rem;
            font-weight: 800;
            line-height: 1.35;
            margin-top: 2.25rem;
            margin-bottom: 0.85rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid #e2e8f0;
            color: #0f172a;
            scroll-margin-top: 5.5rem;
        }
        .dark .sibima-md h2 {
            color: #f8fafc;
            border-bottom-color: #334155;
        }
        .sibima-md h3 {
            font-size: 1.075rem;
            font-weight: 700;
            line-height: 1.4;
            margin-top: 1.6rem;
            margin-bottom: 0.6rem;
            color: #1e293b;
            scroll-margin-top: 5.5rem;
        }
        .dark .sibima-md h3 { color: #f1f5f9; }
        .sibima-md h4 {
            font-size: 0.975rem;
            font-weight: 700;
            margin-top: 1.25rem;
            margin-bottom: 0.45rem;
            color: #334155;
        }
        .dark .sibima-md h4 { color: #e2e8f0; }
        .sibima-md p {
            margin-top: 0.65rem;
            margin-bottom: 0.85rem;
        }
        .sibima-md ul, .sibima-md ol {
            margin-top: 0.5rem;
            margin-bottom: 0.9rem;
            padding-left: 1.5rem;
        }
        .sibima-md ul { list-style-type: disc; }
        .sibima-md ol { list-style-type: decimal; }
        .sibima-md ul ul { list-style-type: circle; margin-top: 0.25rem; margin-bottom: 0.35rem; }
        .sibima-md li { margin-bottom: 0.3rem; }
        .sibima-md li > p { margin: 0.2rem 0; }
        .sibima-md strong { font-weight: 700; color: #0f172a; }
        .dark .sibima-md strong { color: #f8fafc; }
        .sibima-md a {
            color: #ea580c;
            text-decoration: underline;
            text-underline-offset: 2px;
        }
        .dark .sibima-md a { color: #fb923c; }
        .sibima-md hr {
            border: 0;
            border-top: 1px solid #e2e8f0;
            margin: 1.75rem 0;
        }
        .dark .sibima-md hr { border-top-color: #334155; }
        .sibima-md blockquote {
            margin: 1.25rem 0;
            padding: 1rem 1.25rem;
            border-left: 4px solid #ea580c;
            border-radius: 0.75rem;
            background: #f8fafc;
            color: #334155;
        }
        .dark .sibima-md blockquote {
            background: rgba(30, 41, 59, 0.7);
            color: #cbd5e1;
        }
        .sibima-md code {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 0.85em;
            background: #f1f5f9;
            color: #0f172a;
            padding: 0.12rem 0.4rem;
            border-radius: 0.375rem;
        }
        .dark .sibima-md code {
            background: #1e293b;
            color: #e2e8f0;
        }
        .sibima-md pre {
            overflow-x: auto;
            padding: 1rem;
            border-radius: 0.75rem;
            background: #0f172a;
            color: #e2e8f0;
            margin: 1rem 0;
        }
        .sibima-md pre code {
            background: transparent;
            color: inherit;
            padding: 0;
        }
        .sibima-md table {
            width: 100%;
            border-collapse: collapse;
            margin: 1.25rem 0;
            font-size: 0.84rem;
            display: block;
            overflow-x: auto;
        }
        .sibima-md thead th {
            background: #f1f5f9;
            color: #0f172a;
            font-weight: 700;
            text-align: left;
            padding: 0.65rem 0.75rem;
            border: 1px solid #cbd5e1;
            white-space: nowrap;
        }
        .dark .sibima-md thead th {
            background: #1e293b;
            color: #f8fafc;
            border-color: #475569;
        }
        .sibima-md tbody td {
            padding: 0.6rem 0.75rem;
            border: 1px solid #e2e8f0;
            vertical-align: top;
            min-width: 72px;
        }
        .dark .sibima-md tbody td {
            border-color: #334155;
        }
        .sibima-md tbody tr:nth-child(even) td {
            background: rgba(248, 250, 252, 0.7);
        }
        .dark .sibima-md tbody tr:nth-child(even) td {
            background: rgba(30, 41, 59, 0.35);
        }
        @media print {
            body { background: #fff !important; }
            .sibima-md { font-size: 11pt; line-height: 1.55; color: #000 !important; }
            .sibima-md h1, .sibima-md h2, .sibima-md h3, .sibima-md strong { color: #000 !important; }
            .sibima-md table { display: table; overflow: visible; font-size: 9pt; }
            .sibima-md thead th { background: #f1f5f9 !important; color: #000 !important; border: 1px solid #333 !important; }
            .sibima-md tbody td { border: 1px solid #666 !important; }
            .sibima-md blockquote { background: #f8fafc !important; border-left-color: #333 !important; }
            .sibima-md h2, .sibima-md h3 { page-break-after: avoid; }
            .sibima-md tr { page-break-inside: avoid; }
        }
    </style>

    <div class="flex flex-col lg:flex-row items-start gap-6 pb-16"
         x-data="guidanceReader(@js($toc))">
        <!-- Sticky TOC Sidebar -->
        @if(count($toc) > 0)
        <aside class="w-full lg:w-72 shrink-0 print:hidden space-y-4">
                <div class="lg:sticky lg:top-24 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200 flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-orange-600 dark:text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/></svg>
                            <span>Daftar Isi</span>
                        </h3>
                        <span class="text-[10px] font-bold text-slate-400 dark:text-slate-500 tabular-nums" x-text="filteredToc.length + ' bagian'"></span>
                    </div>

                    <div class="relative">
                        <svg class="w-3.5 h-3.5 text-slate-400 pointer-events-none absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <input type="text"
                               x-model="tocQuery"
                               placeholder="Cari bab atau topik..."
                               aria-label="Cari bab atau topik"
                               class="w-full h-9 pl-8 pr-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs text-slate-800 dark:text-slate-100 placeholder:text-slate-400 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20">
                    </div>

                    <nav class="max-h-[55vh] overflow-y-auto space-y-0.5 pr-1">
                        <template x-for="item in filteredToc" :key="item.id">
                            <a :href="'#' + item.id"
                               @click="activeId = item.id"
                               :class="[
                                   item.level === 3 ? 'pl-5 text-[11px]' : 'pl-2.5 text-xs font-semibold',
                                   activeId === item.id
                                       ? 'bg-orange-50 text-orange-700 dark:bg-orange-950/40 dark:text-orange-300 border-l-2 border-orange-500'
                                       : 'text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 border-l-2 border-transparent'
                               ]"
                               class="block py-1.5 pr-2 rounded-r-lg transition-colors leading-snug"
                               x-text="item.text"></a>
                        </template>
                        <p x-show="filteredToc.length === 0" x-cloak class="text-[11px] text-slate-500 dark:text-slate-400 py-2 px-2">
                            Bagian tidak ditemukan.
                        </p>
                    </nav>

                    @if($relatedMarkdownDocs->isNotEmpty())
                        <div class="pt-3 border-t border-slate-100 dark:border-slate-800 space-y-1.5">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Panduan Lainnya</p>
                            @foreach($relatedMarkdownDocs as $rel)
                                <a href="{{ route('guidance-documents.show', $rel->id) }}"
                                   class="block px-2.5 py-1.5 rounded-lg text-xs font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 hover:text-orange-600 dark:hover:text-orange-400 transition-colors truncate">
                                    {{ $rel->title }}
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
        </aside>
        @endif

        <!-- Document Content -->
        <article class="w-full flex-1 min-w-0 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 sm:p-8 lg:p-10 shadow-sm print:border-0 print:shadow-none print:p-0">
            <!-- Meta Strip -->
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 pb-5 mb-6 border-b border-slate-200 dark:border-slate-800 text-xs text-slate-500 dark:text-slate-400 print:hidden">
                <span class="inline-flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    <span><strong class="text-slate-700 dark:text-slate-200 tabular-nums">{{ number_format($guidanceDocument->view_count, 0, ',', '.') }}</strong>x dibaca</span>
                </span>
                @if($guidanceDocument->hasFile())
                    <span class="inline-flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        <span><strong class="text-slate-700 dark:text-slate-200 tabular-nums">{{ number_format($guidanceDocument->download_count, 0, ',', '.') }}</strong>x unduh lampiran</span>
                    </span>
                @endif
                <span class="inline-flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <span>Diperbarui {{ $guidanceDocument->updated_at->isoFormat('D MMMM Y') }}</span>
                </span>
            </div>

            <div class="sibima-md">
                {!! $renderedHtml !!}
            </div>

            <div class="mt-10 pt-6 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between gap-3 flex-wrap print:hidden">
                <a href="{{ route('guidance-documents.index') }}"
                   class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    <span>Kembali ke Panduan &amp; Dokumen</span>
                </a>
                <button type="button"
                        @click="scrollToTop()"
                        class="h-10 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-200 text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18"/></svg>
                    <span>Ke Atas</span>
                </button>
            </div>
        </article>
    </div>

    <script>
        function guidanceReader(tocItems) {
            return {
                toc: Array.isArray(tocItems) ? tocItems : [],
                tocQuery: '',
                activeId: (Array.isArray(tocItems) && tocItems.length > 0) ? tocItems[0].id : null,
                get filteredToc() {
                    const q = String(this.tocQuery || '').trim().toLowerCase();
                    if (!q) return this.toc;
                    return this.toc.filter((item) => String(item.text || '').toLowerCase().includes(q));
                },
                scrollToTop() {
                    const mainEl = document.getElementById('main-content');
                    if (mainEl) {
                        mainEl.scrollTo({ top: 0, behavior: 'smooth' });
                    }
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                    if (this.toc.length > 0) {
                        this.activeId = this.toc[0].id;
                    }
                },
                init() {
                    if (!('IntersectionObserver' in window) || this.toc.length === 0) return;
                    const scrollRoot = document.getElementById('main-content') || null;
                    const observer = new IntersectionObserver((entries) => {
                        for (const entry of entries) {
                            if (entry.isIntersecting) {
                                this.activeId = entry.target.id;
                                break;
                            }
                        }
                    }, { root: scrollRoot, rootMargin: '-90px 0px -70% 0px', threshold: 0 });
                    for (const item of this.toc) {
                        const el = document.getElementById(item.id);
                        if (el) observer.observe(el);
                    }
                },
            };
        }
    </script>
</x-app-layout>

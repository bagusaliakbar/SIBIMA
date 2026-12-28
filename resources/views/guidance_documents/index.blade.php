<x-app-layout>
    <x-slot name="header">
        <div class="w-full">
            <x-breadcrumb :items="[
                ['label' => 'Panduan & Dokumen', 'route' => null]
            ]" />
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h2 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white tracking-tight flex items-center gap-3">
                        <span>Panduan &amp; Dokumen</span>
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1 font-medium leading-relaxed">
                        Pusat pedoman resmi yang dapat dibaca langsung secara online (Markdown) maupun diunduh dalam bentuk berkas (Skripsi, Capstone Project, template, dan formulir).
                    </p>
                </div>

                @if(in_array(Auth::user()->role, ['admin', 'kaprodi']))
                    <button type="button"
                            @click.stop="$dispatch('open-guidance-upload-modal')"
                            onclick="if(window.guidanceDocumentManagerInstance) { window.guidanceDocumentManagerInstance.openUploadModal(); }"
                            class="h-10 inline-flex items-center justify-center gap-2 px-4 bg-orange-600 hover:bg-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 text-white rounded-xl text-xs font-bold transition-all shadow-sm cursor-pointer shrink-0 whitespace-nowrap">
                        <svg class="w-4 h-4 shrink-0 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                        <span>Tambah / Unggah Dokumen</span>
                    </button>
                @endif
            </div>
        </div>
    </x-slot>

    <style>
        .sibima-md-preview { font-size: 0.85rem; line-height: 1.65; color: #1e293b; }
        .dark .sibima-md-preview { color: #e2e8f0; }
        .sibima-md-preview h1 { font-size: 1.35rem; font-weight: 800; margin: 0.5rem 0 0.75rem; }
        .sibima-md-preview h2 { font-size: 1.15rem; font-weight: 700; margin: 1.25rem 0 0.5rem; padding-bottom: 0.25rem; border-bottom: 1px solid #cbd5e1; }
        .dark .sibima-md-preview h2 { border-bottom-color: #475569; }
        .sibima-md-preview h3 { font-size: 1rem; font-weight: 700; margin: 1rem 0 0.35rem; }
        .sibima-md-preview ul { list-style: disc; padding-left: 1.25rem; margin: 0.4rem 0; }
        .sibima-md-preview ol { list-style: decimal; padding-left: 1.25rem; margin: 0.4rem 0; }
        .sibima-md-preview p { margin: 0.45rem 0; }
        .sibima-md-preview blockquote { border-left: 3px solid #ea580c; padding: 0.5rem 0.75rem; background: #f8fafc; margin: 0.65rem 0; border-radius: 0.5rem; }
        .dark .sibima-md-preview blockquote { background: #1e293b; }
        .sibima-md-preview table { width: 100%; border-collapse: collapse; margin: 0.75rem 0; font-size: 0.78rem; }
        .sibima-md-preview th, .sibima-md-preview td { border: 1px solid #cbd5e1; padding: 0.4rem 0.55rem; text-align: left; }
        .dark .sibima-md-preview th, .dark .sibima-md-preview td { border-color: #475569; }
        .sibima-md-preview th { background: #f1f5f9; font-weight: 700; }
        .dark .sibima-md-preview th { background: #1e293b; }
    </style>

    @php
        $docsPayload = [];
        foreach ($documents as $d) {
            $docsPayload[(string) $d->id] = [
                'id' => (int) $d->id,
                'title' => (string) $d->title,
                'category' => (string) $d->category,
                'description' => (string) ($d->description ?? ''),
                'markdown_content' => (string) ($d->markdown_content ?? ''),
                'has_file' => (bool) $d->hasFile(),
                'original_name' => (string) ($d->original_name ?? ''),
                'is_active' => (bool) $d->is_active,
            ];
        }
    @endphp

    <div x-data="guidanceDocumentManager()"
         @open-guidance-upload-modal.window="openUploadModal()"
         @open-upload-modal.window="openUploadModal()"
         class="space-y-6 pb-16">

        <!-- Filter Bar & Search Toolbar -->
        <div class="bg-white dark:bg-slate-900 rounded-2xl p-3 sm:p-4 border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-3">
            <!-- Category Filter Tabs -->
            <div class="flex items-center gap-2 overflow-x-auto pb-1 lg:pb-0">
                @php
                    $tabs = [
                        ['key' => 'all', 'label' => 'Semua', 'activeCls' => 'bg-orange-600 text-white border-orange-600'],
                        ['key' => 'panduan_capstone', 'label' => 'Panduan Capstone', 'activeCls' => 'bg-orange-600 text-white border-orange-600'],
                        ['key' => 'panduan_skripsi', 'label' => 'Panduan Skripsi', 'activeCls' => 'bg-indigo-600 text-white border-indigo-600'],
                        ['key' => 'panduan_mbkm', 'label' => 'Panduan MBKM', 'activeCls' => 'bg-blue-600 text-white border-blue-600'],
                        ['key' => 'format_template', 'label' => 'Template Dokumen', 'activeCls' => 'bg-emerald-600 text-white border-emerald-600'],
                        ['key' => 'pedoman_bimbingan', 'label' => 'Pedoman Bimbingan', 'activeCls' => 'bg-amber-600 text-white border-amber-600'],
                        ['key' => 'lainnya', 'label' => 'Berkas Pendukung', 'activeCls' => 'bg-slate-700 text-white border-slate-700'],
                    ];
                @endphp
                @foreach($tabs as $tab)
                    @php $isActiveTab = ($category ?? 'all') === $tab['key']; @endphp
                    <a href="{{ route('guidance-documents.index', ['category' => $tab['key'], 'search' => $search]) }}"
                       class="h-10 inline-flex items-center gap-2 px-3.5 rounded-xl text-xs font-bold transition-all whitespace-nowrap border {{ $isActiveTab ? $tab['activeCls'] . ' shadow-sm' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 border-slate-200 dark:border-slate-700' }}">
                        <span>{{ $tab['label'] }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-mono font-bold {{ $isActiveTab ? 'bg-white/20 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300' }}">
                            {{ $categoryCounts[$tab['key']] ?? 0 }}
                        </span>
                    </a>
                @endforeach
            </div>

            <!-- Search Bar -->
            <div class="w-full lg:w-72 shrink-0">
                <x-search-input
                    name="search"
                    :value="$search ?? ''"
                    placeholder="Cari panduan / isi dokumen..."
                    route="guidance-documents.index"
                    :params="['category' => $category ?? 'all']" />
            </div>
        </div>

        <!-- Validation Errors Alert -->
        @if($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 text-xs text-rose-800 dark:text-rose-200">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Document Cards Grid -->
        @if($documents->count() > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach($documents as $doc)
                    @php
                        $isMd = $doc->hasMarkdown();
                        $hasFile = $doc->hasFile();
                        $badgeStyle = match ($doc->category_color) {
                            'orange' => 'bg-orange-50 dark:bg-orange-950/40 text-orange-700 dark:text-orange-300 border-orange-200 dark:border-orange-800/60',
                            'indigo' => 'bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300 border-indigo-200/60 dark:border-indigo-700/50',
                            'blue' => 'bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-300 border-blue-200 dark:border-blue-800/60',
                            'emerald' => 'bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-300 border-emerald-200/60 dark:border-emerald-700/50',
                            'amber' => 'bg-amber-50 dark:bg-amber-900/30 text-amber-700 dark:text-amber-300 border-amber-200/60 dark:border-amber-700/50',
                            default => 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700',
                        };
                        $iconBoxStyle = match ($doc->icon_type) {
                            'markdown' => 'bg-orange-50 dark:bg-orange-950/40 text-orange-600 dark:text-orange-400 border-orange-200 dark:border-orange-800/60',
                            'pdf' => 'bg-rose-50 dark:bg-rose-900/25 text-rose-600 dark:text-rose-400 border-rose-100 dark:border-rose-800/40',
                            'word' => 'bg-blue-50 dark:bg-blue-900/25 text-blue-600 dark:text-blue-400 border-blue-100 dark:border-blue-800/40',
                            'excel' => 'bg-emerald-50 dark:bg-emerald-900/25 text-emerald-600 dark:text-emerald-400 border-emerald-100 dark:border-emerald-800/40',
                            default => 'bg-amber-50 dark:bg-amber-900/25 text-amber-600 dark:text-amber-400 border-amber-100 dark:border-amber-800/40',
                        };
                    @endphp
                    <article class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 shadow-sm hover:border-orange-300 dark:hover:border-orange-700 transition-all flex flex-col justify-between">
                        <div>
                            <!-- Card Header -->
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-11 h-11 rounded-xl flex items-center justify-center shrink-0 border {{ $iconBoxStyle }}">
                                        @if($doc->icon_type === 'markdown')
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                        @elseif($doc->icon_type === 'pdf')
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13h6m-6 4h4"/></svg>
                                        @elseif($doc->icon_type === 'word')
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                        @elseif($doc->icon_type === 'excel')
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                        @else
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $badgeStyle }}">
                                            {{ $doc->category_label }}
                                        </span>
                                        <div class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 mt-1 flex items-center gap-1.5 flex-wrap">
                                            @if($isMd)
                                                <span class="text-blue-700 dark:text-blue-300 font-bold">Baca Online</span>
                                                @if($hasFile)
                                                    <span>•</span>
                                                    <span class="uppercase font-mono">{{ $doc->file_extension }} ({{ $doc->formatted_file_size }})</span>
                                                @endif
                                            @else
                                                <span class="uppercase font-mono font-bold text-slate-700 dark:text-slate-200">{{ $doc->file_extension }}</span>
                                                <span>•</span>
                                                <span class="font-mono">{{ $doc->formatted_file_size }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                @if(in_array(Auth::user()->role, ['admin', 'kaprodi']))
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        @if($doc->is_active)
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/60">
                                                Aktif
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 border border-slate-200 dark:border-slate-700">
                                                Draf
                                            </span>
                                        @endif

                                        <div x-data="{ open: false }" class="relative" @click.away="open = false">
                                            <button @click="open = !open"
                                                    type="button"
                                                    class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer"
                                                    title="Menu Pengaturan" aria-label="Menu Pengaturan">
                                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="5" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="12" cy="19" r="2"/></svg>
                                            </button>
                                            <div x-show="open" x-cloak
                                                 class="absolute right-0 mt-1.5 w-48 bg-white dark:bg-slate-800 rounded-xl shadow-xl border border-slate-200 dark:border-slate-700 p-1.5 z-30 space-y-0.5">
                                                <button type="button"
                                                        @click="open = false; openEditModal({{ (int) $doc->id }})"
                                                        class="flex w-full items-center gap-2 px-2.5 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700 rounded-lg cursor-pointer">
                                                    <svg class="w-3.5 h-3.5 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                                    <span>Edit Dokumen</span>
                                                </button>
                                                <form action="{{ route('guidance-documents.toggle', $doc->id) }}" method="POST">
                                                    @csrf
                                                    <button type="submit"
                                                            class="flex w-full items-center gap-2 px-2.5 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700 rounded-lg cursor-pointer">
                                                        @if($doc->is_active)
                                                            <svg class="w-3.5 h-3.5 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M3 3l18 18"/></svg>
                                                            <span>Sembunyikan</span>
                                                        @else
                                                            <svg class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                                            <span>Aktifkan</span>
                                                        @endif
                                                    </button>
                                                </form>
                                                <div class="my-1 border-t border-slate-100 dark:border-slate-700"></div>
                                                <form action="{{ route('guidance-documents.destroy', $doc->id) }}"
                                                      method="POST"
                                                      data-confirm="Hapus permanen dokumen panduan {{ $doc->title }}?"
                                                      data-confirm-title="Hapus Dokumen Panduan"
                                                      data-confirm-type="danger"
                                                      data-confirm-button="Ya, Hapus">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                            class="flex w-full items-center gap-2 px-2.5 py-2 text-xs font-semibold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 rounded-lg cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                        <span>Hapus</span>
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </div>

                            <!-- Title & Description -->
                            <div class="mt-4">
                                <h3 class="font-bold text-slate-900 dark:text-white text-base leading-snug line-clamp-2" title="{{ $doc->title }}">
                                    {{ $doc->title }}
                                </h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1.5 line-clamp-2 leading-relaxed min-h-[34px]">
                                    {{ $doc->description ?: 'Dokumen pedoman resmi program studi.' }}
                                </p>
                            </div>

                            <!-- Meta Bar -->
                            <div class="mt-4 pt-3 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400 font-medium">
                                <span class="flex items-center gap-1.5">
                                    @if($isMd)
                                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        <span>{{ number_format($doc->view_count ?? 0, 0, ',', '.') }}x dibaca</span>
                                    @else
                                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                        <span>{{ number_format($doc->download_count, 0, ',', '.') }}x diunduh</span>
                                    @endif
                                </span>
                                <span class="flex items-center gap-1">
                                    <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                    <span>{{ $doc->updated_at->isoFormat('D MMM Y') }}</span>
                                </span>
                            </div>
                        </div>

                        <!-- Actions -->
                        <div class="mt-4 pt-4 border-t border-slate-100 dark:border-slate-800 flex items-center gap-2">
                            @if($isMd)
                                <a href="{{ route('guidance-documents.show', $doc->id) }}"
                                   class="flex-1 h-10 px-3.5 rounded-xl bg-orange-600 hover:bg-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 text-white text-xs font-bold inline-flex items-center justify-center gap-1.5 shadow-sm transition-colors">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                    <span>Baca Panduan</span>
                                </a>
                                @if($hasFile)
                                    <a href="{{ route('guidance-documents.download', $doc->id) }}"
                                       class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 transition-colors"
                                       title="Unduh berkas {{ $doc->original_name }}">
                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                        <span>Unduh</span>
                                    </a>
                                @endif
                            @elseif($doc->icon_type === 'pdf')
                                <a href="{{ route('guidance-documents.view', $doc->id) }}"
                                   target="_blank"
                                   class="flex-1 h-10 px-3 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-bold inline-flex items-center justify-center gap-1.5 transition-colors">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    <span>Baca PDF</span>
                                </a>
                                <a href="{{ route('guidance-documents.download', $doc->id) }}"
                                   class="flex-1 h-10 px-3 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold inline-flex items-center justify-center gap-1.5 shadow-sm transition-colors">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                    <span>Unduh</span>
                                </a>
                            @else
                                <a href="{{ route('guidance-documents.download', $doc->id) }}"
                                   class="w-full h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold inline-flex items-center justify-center gap-2 shadow-sm transition-colors">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                    <span>Unduh Berkas ({{ strtoupper($doc->file_extension) }})</span>
                                </a>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="mt-8">
                {{ $documents->links() }}
            </div>
        @else
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-12 text-center shadow-sm">
                <div class="w-14 h-14 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-400 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"></path></svg>
                </div>
                <h3 class="text-base font-bold text-slate-800 dark:text-white">Belum Ada Dokumen Panduan</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 max-w-sm mx-auto mt-1.5 leading-relaxed">
                    @if(!empty($search))
                        Tidak ditemukan dokumen yang cocok dengan kata kunci "{{ $search }}". Silakan reset pencarian.
                    @else
                        Dokumen panduan belum ditambahkan untuk kategori ini.
                    @endif
                </p>
                @if(in_array(Auth::user()->role, ['admin', 'kaprodi']))
                    <button type="button"
                            @click="openUploadModal()"
                            class="mt-5 h-10 inline-flex items-center gap-2 px-4 bg-orange-600 hover:bg-orange-700 text-white rounded-xl text-xs font-bold shadow-sm cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        <span>Tambah Dokumen Pertama</span>
                    </button>
                @endif
            </div>
        @endif

        <!-- Upload & Edit Modal Dialog (Admin & Kaprodi) -->
        @if(in_array(Auth::user()->role, ['admin', 'kaprodi']))
            <div x-show="showModal"
                 x-cloak
                 role="dialog"
                 aria-modal="true"
                 class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
                 @keydown.escape.window="showModal = false">

                <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-800 w-full max-w-3xl overflow-hidden"
                     @click.away="showModal = false">

                    <form :action="isEditing ? '{{ url('guidance-documents') }}/' + editId : '{{ route('guidance-documents.store') }}'"
                          method="POST"
                          enctype="multipart/form-data">
                        @csrf
                        <template x-if="isEditing">
                            <input type="hidden" name="_method" value="PATCH">
                        </template>

                        <!-- Modal Header -->
                        <div class="p-5 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between bg-slate-50/70 dark:bg-slate-800/60">
                            <div class="flex items-center gap-3">
                                <span class="w-10 h-10 rounded-xl bg-orange-50 dark:bg-orange-950/50 border border-orange-200 dark:border-orange-800/60 text-orange-600 dark:text-orange-400 flex items-center justify-center">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                </span>
                                <div>
                                    <h3 class="text-sm font-bold text-slate-900 dark:text-white" x-text="isEditing ? 'Edit Panduan & Dokumen' : 'Tambah / Unggah Dokumen Baru'"></h3>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Dukung dokumen Markdown baca-online, soft file (PDF/DOCX/XLSX/ZIP), atau keduanya.</p>
                                </div>
                            </div>
                            <button @click="showModal = false" type="button" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-500 hover:bg-slate-200/70 dark:hover:bg-slate-700 text-lg font-bold cursor-pointer">&times;</button>
                        </div>

                        <!-- Modal Body -->
                        <div class="p-5 space-y-4 max-h-[72vh] overflow-y-auto">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">
                                        Judul Dokumen <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="text"
                                           name="title"
                                           x-model="formData.title"
                                           required
                                           placeholder="Contoh: Pedoman Pelaksanaan Capstone Project"
                                           class="w-full h-10 px-3.5 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs text-slate-900 dark:text-white focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">
                                        Kategori Dokumen <span class="text-rose-500">*</span>
                                    </label>
                                    <select name="category"
                                            x-model="formData.category"
                                            required
                                            class="w-full h-10 px-3.5 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs text-slate-900 dark:text-white focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500">
                                        <option value="panduan_capstone">Panduan Capstone Project</option>
                                        <option value="panduan_skripsi">Buku Panduan Skripsi</option>
                                        <option value="panduan_mbkm">Panduan Magang MBKM</option>
                                        <option value="format_template">Template Dokumen (Word/LaTeX)</option>
                                        <option value="pedoman_bimbingan">Pedoman Alur Bimbingan &amp; Etika</option>
                                        <option value="lainnya">Berkas Pendukung / Formulir Lainnya</option>
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">
                                    Deskripsi Singkat (Opsional)
                                </label>
                                <textarea name="description"
                                          x-model="formData.description"
                                          rows="2"
                                          placeholder="Ringkasan singkat isi panduan atau dokumen..."
                                          class="w-full px-3.5 py-2.5 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs text-slate-900 dark:text-white focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500"></textarea>
                            </div>

                            <!-- Markdown Editor with Write/Preview + Import .md -->
                            <div class="rounded-xl border border-slate-200 dark:border-slate-700 overflow-hidden bg-slate-50/60 dark:bg-slate-800/40">
                                <div class="px-3.5 py-2 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between gap-2 flex-wrap">
                                    <div class="flex items-center gap-1">
                                        <button type="button"
                                                @click="editorTab = 'write'"
                                                :class="editorTab === 'write' ? 'bg-orange-600 text-white' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-200/70 dark:hover:bg-slate-700'"
                                                class="px-2.5 py-1 rounded-lg text-[11px] font-bold cursor-pointer transition-colors">
                                            Tulis Markdown
                                        </button>
                                        <button type="button"
                                                @click="loadPreview()"
                                                :class="editorTab === 'preview' ? 'bg-orange-600 text-white' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-200/70 dark:hover:bg-slate-700'"
                                                class="px-2.5 py-1 rounded-lg text-[11px] font-bold cursor-pointer transition-colors">
                                            Pratinjau
                                        </button>
                                    </div>
                                    <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-[11px] font-semibold text-slate-700 dark:text-slate-200 hover:border-orange-400 cursor-pointer">
                                        <svg class="w-3.5 h-3.5 text-orange-600 dark:text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                                        <span>Impor File .md</span>
                                        <input type="file" accept=".md,.markdown,.txt" class="sr-only" @change="importMarkdownFile($event)">
                                    </label>
                                </div>

                                <div x-show="editorTab === 'write'" class="p-3">
                                    <textarea name="markdown_content"
                                              x-model="formData.markdown_content"
                                              rows="10"
                                              placeholder="Tulis isi panduan dalam format Markdown (gunakan ## untuk Judul Bab, ### untuk Sub-bab, tabel | A | B |, daftar bernomor, dll.)..."
                                              class="w-full px-3.5 py-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-mono text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 leading-relaxed"></textarea>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1.5">
                                        Opsional jika Anda mengunggah soft file di bawah. Minimal isi salah satu (Markdown atau file lampiran).
                                    </p>
                                </div>

                                <div x-show="editorTab === 'preview'" x-cloak class="p-4 max-h-72 overflow-y-auto bg-white dark:bg-slate-900">
                                    <div x-show="previewLoading" class="text-xs text-slate-500 dark:text-slate-400 py-6 text-center">
                                        Memuat pratinjau...
                                    </div>
                                    <div x-show="!previewLoading && previewHtml" class="sibima-md-preview" x-html="previewHtml"></div>
                                    <div x-show="!previewLoading && !previewHtml" class="text-xs text-slate-500 dark:text-slate-400 py-6 text-center">
                                        Belum ada konten Markdown untuk dipratinjau.
                                    </div>
                                </div>
                            </div>

                            <!-- Optional File Attachment -->
                            <div>
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1.5">
                                    Lampiran Soft File (Opsional jika Markdown diisi)
                                </label>
                                <input type="file"
                                       name="document_file"
                                       accept=".pdf,.doc,.docx,.xls,.xlsx,.zip,.rar,.7z"
                                       class="block w-full text-xs text-slate-500 dark:text-slate-400 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-orange-50 file:text-orange-700 hover:file:bg-orange-100 dark:file:bg-orange-950/60 dark:file:text-orange-300 cursor-pointer border border-slate-200 dark:border-slate-700 rounded-xl p-1.5 bg-white dark:bg-slate-800">
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                                    Format: <strong>PDF, DOC, DOCX, XLS, XLSX, ZIP</strong> (maks. 25 MB).
                                </p>

                                <template x-if="isEditing && formData.has_file">
                                    <label class="mt-2 inline-flex items-center gap-2 text-xs text-rose-600 dark:text-rose-400 cursor-pointer">
                                        <input type="checkbox" name="remove_file" value="1" class="rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                                        <span>Hapus lampiran file saat ini (<span x-text="formData.original_name"></span>)</span>
                                    </label>
                                </template>
                            </div>

                            <!-- Active toggle -->
                            <div class="pt-1">
                                <input type="hidden" name="is_active" value="0">
                                <label class="inline-flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox"
                                           name="is_active"
                                           value="1"
                                           x-model="formData.is_active"
                                           class="w-4 h-4 rounded text-orange-600 focus:ring-orange-500 border-slate-300 dark:border-slate-600">
                                    <span class="text-xs font-bold text-slate-800 dark:text-slate-200">Publikasikan langsung (Aktif)</span>
                                </label>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 pl-6 mt-0.5">Jika tidak dicentang, dokumen berstatus Draf dan hanya terlihat oleh Admin/Kaprodi.</p>
                            </div>
                        </div>

                        <!-- Modal Footer -->
                        <div class="p-4 sm:p-5 bg-slate-50/70 dark:bg-slate-800/60 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-2.5">
                            <button type="button"
                                    @click="showModal = false"
                                    class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">
                                Batal
                            </button>
                            <button type="submit"
                                    class="h-10 px-5 bg-orange-600 hover:bg-orange-700 text-white rounded-xl text-xs font-bold shadow-sm cursor-pointer">
                                <span x-text="isEditing ? 'Simpan Perubahan' : 'Simpan Dokumen'"></span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>

    <script>
        window.__guidanceDocsMap = @js($docsPayload);

        function guidanceDocumentManager() {
            return {
                showModal: false,
                isEditing: false,
                editId: null,
                editorTab: 'write',
                previewHtml: '',
                previewLoading: false,
                formData: {
                    title: '',
                    category: 'panduan_capstone',
                    description: '',
                    markdown_content: '',
                    has_file: false,
                    original_name: '',
                    is_active: true,
                },
                init() {
                    window.guidanceDocumentManagerInstance = this;
                },
                openUploadModal() {
                    this.isEditing = false;
                    this.editId = null;
                    this.editorTab = 'write';
                    this.previewHtml = '';
                    this.formData = {
                        title: '',
                        category: 'panduan_capstone',
                        description: '',
                        markdown_content: '',
                        has_file: false,
                        original_name: '',
                        is_active: true,
                    };
                    this.showModal = true;
                },
                openEditModal(id) {
                    const map = window.__guidanceDocsMap || {};
                    const doc = map[String(id)] || map[id] || null;
                    if (!doc) return;
                    this.isEditing = true;
                    this.editId = doc.id;
                    this.editorTab = 'write';
                    this.previewHtml = '';
                    this.formData = {
                        title: doc.title || '',
                        category: doc.category || 'panduan_capstone',
                        description: doc.description || '',
                        markdown_content: doc.markdown_content || '',
                        has_file: Boolean(doc.has_file),
                        original_name: doc.original_name || '',
                        is_active: Boolean(doc.is_active),
                    };
                    this.showModal = true;
                },
                importMarkdownFile(event) {
                    const file = event.target?.files?.[0];
                    if (!file) return;
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        this.formData.markdown_content = String(e.target?.result || '');
                        if (!this.formData.title) {
                            this.formData.title = file.name.replace(/\.(md|markdown|txt)$/i, '').replace(/[-_]+/g, ' ');
                        }
                        this.editorTab = 'write';
                    };
                    reader.readAsText(file, 'UTF-8');
                    event.target.value = '';
                },
                async loadPreview() {
                    this.editorTab = 'preview';
                    if (!this.formData.markdown_content || !this.formData.markdown_content.trim()) {
                        this.previewHtml = '';
                        return;
                    }
                    this.previewLoading = true;
                    try {
                        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                        const res = await fetch('{{ route('guidance-documents.preview-markdown') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': token,
                            },
                            body: JSON.stringify({ markdown: this.formData.markdown_content }),
                        });
                        if (res.ok) {
                            const data = await res.json();
                            this.previewHtml = data.html || '';
                        } else {
                            this.previewHtml = '<p class="text-rose-600">Gagal memuat pratinjau Markdown.</p>';
                        }
                    } catch (_) {
                        this.previewHtml = '<p class="text-rose-600">Gagal terhubung ke server untuk pratinjau.</p>';
                    } finally {
                        this.previewLoading = false;
                    }
                },
            };
        }
    </script>
</x-app-layout>

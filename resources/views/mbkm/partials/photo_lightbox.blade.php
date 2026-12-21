{{-- Reusable MBKM Attendance Photo Lightbox Modal --}}
<div
    x-data="{
        open: false,
        loading: false,
        url: '',
        title: 'Foto Kehadiran MBKM',
        subtitle: '',
        show(detail) {
            if (!detail || !detail.url) return;
            this.url = detail.url;
            this.title = detail.title || 'Foto Kehadiran MBKM';
            this.subtitle = detail.subtitle || '';
            this.loading = true;
            this.open = true;
            document.body.classList.add('overflow-hidden');
        },
        close() {
            this.open = false;
            document.body.classList.remove('overflow-hidden');
        }
    }"
    @open-photo-preview.window="show($event.detail)"
    @keydown.escape.window="if (open) close()"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-[80] flex items-center justify-center p-4 sm:p-6"
    role="dialog"
    aria-modal="true"
    aria-label="Preview Foto Kehadiran"
>
    {{-- Backdrop --}}
    <div
        x-show="open"
        x-transition:enter="ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="close()"
        class="absolute inset-0 bg-slate-950/80 backdrop-blur-sm"
    ></div>

    {{-- Modal Panel --}}
    <div
        x-show="open"
        x-transition:enter="ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95 translate-y-2"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="ease-in duration-150"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-95 translate-y-2"
        class="relative z-10 w-full max-w-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl overflow-hidden flex flex-col max-h-[92vh]"
    >
        {{-- Header --}}
        <div class="px-5 py-3.5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3">
            <div class="min-w-0">
                <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 truncate" x-text="title"></h3>
                <p x-show="subtitle" class="text-[11px] text-slate-500 dark:text-slate-400 truncate mt-0.5" x-text="subtitle"></p>
            </div>
            <button
                type="button"
                @click="close()"
                aria-label="Tutup preview foto"
                class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 dark:hover:text-white dark:hover:bg-slate-800 flex items-center justify-center transition-colors shrink-0 cursor-pointer"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Image Stage --}}
        <div class="relative bg-slate-950 flex items-center justify-center min-h-[260px] max-h-[70vh] overflow-hidden p-3">
            <div x-show="loading" class="absolute inset-0 flex items-center justify-center">
                <div class="w-8 h-8 rounded-full border-2 border-white/25 border-t-orange-500 animate-spin"></div>
            </div>
            <img
                :src="url"
                :alt="title"
                x-on:load="loading = false"
                x-on:error="loading = false"
                class="max-h-[66vh] w-auto max-w-full object-contain rounded-xl transition-opacity duration-200"
                :class="loading ? 'opacity-0' : 'opacity-100'"
            >
        </div>

        {{-- Footer Actions --}}
        <div class="px-5 py-3 border-t border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 flex flex-wrap items-center justify-between gap-2">
            <span class="text-[11px] text-slate-500 dark:text-slate-400">Tekan <kbd class="px-1.5 py-0.5 rounded bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 font-mono text-[10px]">Esc</kbd> untuk menutup</span>
            <div class="flex items-center gap-2">
                <a
                    :href="url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="h-8 px-3 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors"
                >
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" /></svg>
                    <span>Tab Baru</span>
                </a>
                <a
                    :href="url"
                    download
                    class="h-8 px-3 rounded-lg bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 transition-colors"
                >
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                    <span>Unduh</span>
                </a>
            </div>
        </div>
    </div>
</div>

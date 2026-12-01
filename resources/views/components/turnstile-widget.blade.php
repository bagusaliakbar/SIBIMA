@props([
    'action' => 'auth',
])

@php
    $siteKey = config('services.turnstile.site_key');
@endphp

@if($siteKey)
    <div class="w-full pt-1"
         x-data="{
             siteKey: @js($siteKey),
             action: @js($action),
             status: 'verifying',
             widgetId: null,
             loadTimeout: null,
             themeObserver: null,
             lastTheme: document.documentElement.classList.contains('dark') ? 'dark' : 'light',

             init() {
                 this.notifyParent(false, 'verifying');

                 if (typeof window.turnstile !== 'undefined' && typeof window.turnstile.render === 'function') {
                     this.renderWidget();
                 } else {
                     window.addEventListener('sibima:turnstile-ready', () => this.renderWidget(), { once: true });
                     this.armLoadTimeout();
                 }

                 this.themeObserver = new MutationObserver(() => {
                     const nextTheme = document.documentElement.classList.contains('dark') ? 'dark' : 'light';
                     if (nextTheme !== this.lastTheme) {
                         this.lastTheme = nextTheme;
                         if (this.status === 'interactive' || this.status === 'error' || this.status === 'expired') {
                             this.rerenderWidget();
                         }
                     }
                 });
                 this.themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
             },

             destroy() {
                 this.clearLoadTimeout();
                 if (this.themeObserver) {
                     this.themeObserver.disconnect();
                 }
             },

             notifyParent(ready, nextStatus) {
                 this.status = nextStatus;
                 this.$dispatch('turnstile-change', { ready: Boolean(ready), status: nextStatus });
             },

             armLoadTimeout() {
                 this.clearLoadTimeout();
                 this.loadTimeout = setTimeout(() => {
                     if (this.status === 'verifying' && !this.widgetId) {
                         this.notifyParent(false, 'error');
                     }
                 }, 12000);
             },

             clearLoadTimeout() {
                 if (this.loadTimeout) {
                     clearTimeout(this.loadTimeout);
                     this.loadTimeout = null;
                 }
             },

             renderWidget() {
                 this.clearLoadTimeout();
                 if (typeof window.turnstile === 'undefined' || !this.$refs.turnstileMount) {
                     this.notifyParent(false, 'error');
                     return;
                 }

                 if (this.widgetId !== null) {
                     try {
                         window.turnstile.remove(this.widgetId);
                     } catch (e) {}
                     this.widgetId = null;
                 }

                 this.lastTheme = document.documentElement.classList.contains('dark') ? 'dark' : 'light';
                 this.notifyParent(false, 'verifying');

                 try {
                     this.widgetId = window.turnstile.render(this.$refs.turnstileMount, {
                         sitekey: this.siteKey,
                         action: this.action,
                         theme: this.lastTheme,
                         size: 'flexible',
                         appearance: 'interaction-only',
                         'refresh-expired': 'auto',
                         callback: () => {
                             this.notifyParent(true, 'verified');
                         },
                         'before-interactive-callback': () => {
                             this.notifyParent(false, 'interactive');
                         },
                         'after-interactive-callback': () => {
                             if (this.status === 'interactive') {
                                 this.notifyParent(false, 'verifying');
                             }
                         },
                         'expired-callback': () => {
                             this.notifyParent(false, 'expired');
                         },
                         'timeout-callback': () => {
                             this.notifyParent(false, 'expired');
                         },
                         'error-callback': () => {
                             this.notifyParent(false, 'error');
                             return true;
                         }
                     });
                 } catch (e) {
                     this.notifyParent(false, 'error');
                 }
             },

             rerenderWidget() {
                 if (typeof window.turnstile === 'undefined') {
                     this.retryScriptLoad();
                     return;
                 }
                 this.renderWidget();
             },

             resetWidget() {
                 if (typeof window.turnstile === 'undefined') {
                     this.retryScriptLoad();
                     return;
                 }

                 const currentTheme = document.documentElement.classList.contains('dark') ? 'dark' : 'light';
                 if (this.widgetId !== null && currentTheme === this.lastTheme) {
                     try {
                         this.notifyParent(false, 'verifying');
                         window.turnstile.reset(this.widgetId);
                         return;
                     } catch (e) {}
                 }

                 this.renderWidget();
             },

             retryScriptLoad() {
                 this.notifyParent(false, 'verifying');
                 this.armLoadTimeout();
                 const existing = document.querySelector('script[data-sibima-turnstile-retry]');
                 if (existing) existing.remove();
                 const s = document.createElement('script');
                 s.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=onSibimaTurnstileLoad';
                 s.async = true;
                 s.defer = true;
                 s.setAttribute('data-sibima-turnstile-retry', '1');
                 s.onerror = () => this.notifyParent(false, 'error');
                 window.addEventListener('sibima:turnstile-ready', () => this.renderWidget(), { once: true });
                 document.head.appendChild(s);
             }
         }">

        <!-- Clean Enterprise Security Status Bar -->
        <div class="w-full rounded-xl border transition-all duration-200 overflow-hidden"
             :class="{
                 'bg-slate-50/90 dark:bg-slate-800/70 border-slate-200 dark:border-slate-700/80': status === 'verifying',
                 'bg-emerald-50/75 dark:bg-emerald-950/35 border-emerald-200/90 dark:border-emerald-800/60': status === 'verified',
                 'bg-orange-50/70 dark:bg-orange-950/25 border-orange-200/90 dark:border-orange-800/60': status === 'interactive',
                 'bg-amber-50/85 dark:bg-amber-950/40 border-amber-200 dark:border-amber-800/60': status === 'expired' || status === 'error'
             }">

            <div class="px-3.5 py-2.5 flex items-center justify-between gap-2.5">
                <div class="flex items-center gap-2.5 min-w-0">
                    <!-- Status Icon Box -->
                    <div class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0 transition-colors"
                         :class="{
                             'bg-slate-200/70 dark:bg-slate-700/80 text-slate-600 dark:text-slate-300': status === 'verifying',
                             'bg-emerald-100 dark:bg-emerald-900/60 text-emerald-600 dark:text-emerald-400': status === 'verified',
                             'bg-orange-100 dark:bg-orange-900/60 text-orange-600 dark:text-orange-400': status === 'interactive',
                             'bg-amber-100 dark:bg-amber-900/60 text-amber-700 dark:text-amber-300': status === 'expired' || status === 'error'
                         }">
                        <!-- Verifying Spinner -->
                        <svg x-show="status === 'verifying'" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3.5"></circle>
                            <path class="opacity-80" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <!-- Verified Shield Check -->
                        <svg x-show="status === 'verified'" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                        </svg>
                        <!-- Interactive Action Required Shield -->
                        <svg x-show="status === 'interactive'" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 008 4.07M3 15.364c.64-1.319 1-2.8 1-4.364 0-1.457.39-2.823 1.07-4"></path>
                        </svg>
                        <!-- Expired / Error Warning -->
                        <svg x-show="status === 'expired' || status === 'error'" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                        </svg>
                    </div>

                    <!-- Status Text -->
                    <div class="min-w-0 leading-tight">
                        <p class="text-xs font-bold truncate"
                           :class="{
                               'text-slate-700 dark:text-slate-200': status === 'verifying',
                               'text-emerald-800 dark:text-emerald-200': status === 'verified',
                               'text-orange-900 dark:text-orange-200': status === 'interactive',
                               'text-amber-900 dark:text-amber-200': status === 'expired' || status === 'error'
                           }"
                           x-text="status === 'verified'
                               ? 'Keamanan Terverifikasi'
                               : (status === 'interactive'
                                   ? 'Diperlukan Verifikasi Tambahan'
                                   : (status === 'expired'
                                       ? 'Sesi verifikasi kedaluwarsa'
                                       : (status === 'error'
                                           ? 'Verifikasi keamanan terganggu'
                                           : 'Memverifikasi keamanan perangkat...')))"></p>
                        <p class="text-[11px] truncate mt-0.5"
                           :class="{
                               'text-slate-500 dark:text-slate-400': status === 'verifying',
                               'text-emerald-700/90 dark:text-emerald-300/80': status === 'verified',
                               'text-orange-800/85 dark:text-orange-300/85': status === 'interactive',
                               'text-amber-800/90 dark:text-amber-300/90': status === 'expired' || status === 'error'
                           }"
                           x-text="status === 'verified'
                               ? 'Dilindungi Cloudflare Turnstile'
                               : (status === 'interactive'
                                   ? 'Selesaikan verifikasi di bawah untuk melanjutkan'
                                   : (status === 'expired'
                                       ? 'Klik muat ulang untuk memperbarui token'
                                       : (status === 'error'
                                           ? 'Pastikan koneksi stabil lalu coba lagi'
                                           : 'Perlindungan otomatis Cloudflare Turnstile')))"></p>
                    </div>
                </div>

                <!-- Right Side Badge / Retry Action -->
                <div class="shrink-0 flex items-center">
                    <span x-show="status === 'verifying'"
                          class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[10px] font-bold bg-white/80 dark:bg-slate-900/70 text-slate-600 dark:text-slate-300 border border-slate-200/80 dark:border-slate-700">
                        <span class="w-1.5 h-1.5 rounded-full bg-orange-500 animate-pulse"></span>
                        <span>Memproses</span>
                    </span>

                    <span x-show="status === 'verified'" x-cloak
                          class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-100/80 dark:bg-emerald-900/50 text-emerald-800 dark:text-emerald-200 border border-emerald-200/80 dark:border-emerald-700/60">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        <span>Aman</span>
                    </span>

                    <span x-show="status === 'interactive'" x-cloak
                          class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-orange-100 dark:bg-orange-900/50 text-orange-800 dark:text-orange-200 border border-orange-200 dark:border-orange-700/60">
                        <span>Konfirmasi</span>
                    </span>

                    <button type="button"
                            x-show="status === 'expired' || status === 'error'"
                            x-cloak
                            @click="resetWidget()"
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-white hover:bg-amber-100/70 dark:bg-slate-900 dark:hover:bg-amber-900/40 text-amber-800 dark:text-amber-200 border border-amber-300 dark:border-amber-700 transition-colors cursor-pointer">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                        </svg>
                        <span>Coba Lagi</span>
                    </button>
                </div>
            </div>

            <!-- Official Turnstile Mount Container (Always mounted; Cloudflare collapses to 0px unless interaction is required) -->
            <div class="w-full transition-all duration-200 leading-none"
                 :class="status === 'interactive' ? 'px-3.5 pb-3 pt-2.5 border-t border-orange-200/70 dark:border-orange-800/50' : 'px-3.5'">
                <div x-ref="turnstileMount" class="w-full flex justify-center [&_iframe]:block"></div>
            </div>
        </div>

        <x-input-error :messages="$errors->get('cf-turnstile-response')" class="mt-1.5" />
    </div>
@endif

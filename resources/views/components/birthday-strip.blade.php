@props(['birthdays' => collect(), 'wishedUserIds' => [], 'variant' => 'strip'])

@if(isset($birthdays) && $birthdays->isNotEmpty())
    @php
        $bCount = $birthdays->count();
        $bNames = $birthdays->take(2)->pluck('name')->map(fn ($n) => \Illuminate\Support\Str::title(strtolower($n)))->implode(' & ');
        if ($bCount > 2) {
            $bNames .= ' +' . ($bCount - 2) . ' lainnya';
        }
        $bItems = $birthdays->map(function ($u) {
            $parts = preg_split('/\s+/', trim((string) $u->name)) ?: [];
            $initials = strtoupper(substr($parts[0] ?? 'U', 0, 1) . substr($parts[1] ?? '', 0, 1));
            return [
                'id' => $u->id,
                'name' => $u->name,
                'role' => $u->role,
                'role_label' => $u->birthday_label ?? ucfirst((string) $u->role),
                'is_alumni' => (bool) ($u->is_birthday_alumni ?? false),
                'identifier' => $u->identifier ?? '-',
                'initials' => $initials,
            ];
        })->values();
    @endphp

    <section
        @if($variant === 'pill') class="inline-flex" @endif
        x-data="{
            listOpen: false,
            activeUser: null,
            wishedIds: @js(array_values(array_map('intval', $wishedUserIds))),
            message: '',
            submitting: false,
            feedback: null,
            feedbackError: false,
            users: @js($bItems),
            presets: [
                'Selamat ulang tahun! Semoga sehat selalu, panjang umur, dan sukses selalu.',
                'Barakallahu fiik! Semoga dilancarkan segala urusan akademik dan kariernya.',
                'Happy Birthday! Semoga tahun ini penuh berkah dan pencapaian baru.'
            ],
            openWish(u) {
                this.activeUser = u;
                this.message = this.presets[0];
                this.feedback = null;
                this.feedbackError = false;
            },
            closeAll() {
                this.activeUser = null;
                this.listOpen = false;
                this.feedback = null;
            },
            async sendWish() {
                if (!this.activeUser || !this.message.trim() || this.submitting) return;
                this.submitting = true;
                this.feedback = null;
                this.feedbackError = false;
                try {
                    const token = document.querySelector('meta[name=&quot;csrf-token&quot;]')?.content || '';
                    const res = await fetch(@js(route('birthday-wishes.store')), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': token
                        },
                        body: JSON.stringify({
                            to_user_id: this.activeUser.id,
                            message: this.message.trim()
                        })
                    });
                    const data = await res.json();
                    if (res.ok && data.success) {
                        if (!this.wishedIds.includes(this.activeUser.id)) {
                            this.wishedIds.push(this.activeUser.id);
                        }
                        this.feedback = 'Ucapan berhasil dikirim ke ' + this.activeUser.name + '.';
                        this.activeUser = null;
                    } else {
                        this.feedbackError = true;
                        this.feedback = data.message || 'Gagal mengirim ucapan.';
                    }
                } catch (e) {
                    this.feedbackError = true;
                    this.feedback = 'Terjadi kesalahan jaringan.';
                } finally {
                    this.submitting = false;
                }
            }
        }"
        @keydown.escape.window="closeAll()"
    >
        @if($variant === 'pill')
            {{-- Compact Action Pill --}}
            <button
                type="button"
                @click="listOpen = true; activeUser = null; feedback = null;"
                class="h-9 px-3.5 rounded-full bg-orange-50 hover:bg-orange-100/80 dark:bg-orange-950/50 dark:hover:bg-orange-950/80 border border-orange-200 dark:border-orange-800/70 text-orange-800 dark:text-orange-300 text-xs font-semibold inline-flex items-center gap-2 transition-colors cursor-pointer"
            >
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v13m0-13V6a2 2 0 112 2h-2zm0 0V5.5A2.5 2.5 0 109.5 8H12zm-7 4h14M5 12a2 2 0 110-4h14a2 2 0 110 4M5 12v7a2 2 0 002 2h10a2 2 0 002-2v-7" />
                </svg>
                <span>Ulang Tahun Hari Ini ({{ $bCount }})</span>
            </button>
        @else
            {{-- Compact 1-Row Strip --}}
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl px-4 py-3 sm:px-5 shadow-sm flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="flex -space-x-2 shrink-0">
                        @foreach($bItems->take(3) as $av)
                            <span class="w-8 h-8 rounded-full bg-orange-100 text-orange-700 dark:bg-orange-950/60 dark:text-orange-300 border-2 border-white dark:border-slate-900 flex items-center justify-center text-[11px] font-bold">
                                {{ $av['initials'] }}
                            </span>
                        @endforeach
                        @if($bCount > 3)
                            <span class="w-8 h-8 rounded-full bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300 border-2 border-white dark:border-slate-900 flex items-center justify-center text-[10px] font-bold">
                                +{{ $bCount - 3 }}
                            </span>
                        @endif
                    </div>
                    <p class="text-xs sm:text-sm text-slate-700 dark:text-slate-200 truncate">
                        <span class="font-bold text-slate-800 dark:text-slate-100">Ulang tahun hari ini:</span>
                        {{ $bNames }}
                        <span class="text-slate-500 dark:text-slate-400">({{ $bCount }} orang)</span>
                    </p>
                </div>

                <button
                    type="button"
                    @click="listOpen = true; activeUser = null; feedback = null;"
                    class="h-9 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 cursor-pointer transition-colors shrink-0"
                >
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                    <span>Kirim Ucapan</span>
                </button>
            </div>
        @endif

        {{-- Modal List & Composer --}}
        <div
            x-show="listOpen"
            x-cloak
            x-transition.opacity
            @click.self="closeAll()"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm text-left"
            role="dialog"
            aria-modal="true"
            aria-label="Ulang Tahun Hari Ini"
        >
            <div class="w-full max-w-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100" x-text="activeUser ? ('Ucapan untuk ' + activeUser.name) : 'Ulang Tahun Hari Ini'"></h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Kirim doa &amp; ucapan untuk rekan yang berulang tahun.</p>
                    </div>
                    <button type="button" @click="closeAll()" class="w-8 h-8 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-500 hover:text-slate-800 dark:hover:text-slate-100 flex items-center justify-center cursor-pointer shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="p-4 space-y-3 max-h-[70vh] overflow-y-auto">
                    <template x-if="feedback">
                        <div :class="feedbackError ? 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60' : 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60'"
                             class="px-3.5 py-2.5 rounded-xl border text-xs font-semibold" x-text="feedback"></div>
                    </template>

                    {{-- User List --}}
                    <div x-show="!activeUser" class="space-y-2">
                        <template x-for="u in users" :key="u.id">
                            <div class="border border-slate-200 dark:border-slate-800 rounded-xl p-3 flex items-center justify-between gap-3">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <span :class="u.is_alumni ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-orange-100 text-orange-700 dark:bg-orange-950/60 dark:text-orange-300'"
                                          class="w-9 h-9 rounded-xl flex items-center justify-center text-xs font-bold shrink-0" x-text="u.initials"></span>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5">
                                            <p class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate" x-text="u.name"></p>
                                            <template x-if="u.is_alumni">
                                                <span class="px-1.5 py-0.5 rounded-full text-[9px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60 shrink-0">
                                                    Alumni
                                                </span>
                                            </template>
                                        </div>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">
                                            <span x-text="u.role_label"></span> &middot; <span class="font-mono" x-text="u.identifier"></span>
                                        </p>
                                    </div>
                                </div>
                                <template x-if="wishedIds.includes(u.id)">
                                    <span class="px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60 shrink-0">
                                        Terkirim
                                    </span>
                                </template>
                                <template x-if="!wishedIds.includes(u.id)">
                                    <button type="button" @click="openWish(u)"
                                            class="h-8 px-3 rounded-lg bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold cursor-pointer shrink-0 transition-colors">
                                        Kirim Ucapan
                                    </button>
                                </template>
                            </div>
                        </template>
                    </div>

                    {{-- Wish Composer --}}
                    <div x-show="activeUser" class="space-y-3">
                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="(p, idx) in presets" :key="idx">
                                <button type="button" @click="message = p"
                                        class="px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-[11px] text-slate-700 dark:text-slate-200 hover:border-orange-400 cursor-pointer transition-colors">
                                    Template <span x-text="idx + 1"></span>
                                </button>
                            </template>
                        </div>
                        <textarea x-model="message" rows="3" placeholder="Tulis ucapan dan doa terbaik Anda..."
                                  class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs sm:text-sm text-slate-800 dark:text-slate-100 p-3 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"></textarea>
                        <div class="flex items-center justify-end gap-2">
                            <button type="button" @click="activeUser = null; feedback = null;"
                                    class="h-9 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">
                                Kembali
                            </button>
                            <button type="button" @click="sendWish()" :disabled="submitting || !message.trim()"
                                    class="h-9 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 disabled:opacity-50 text-white text-xs font-semibold shadow-sm cursor-pointer">
                                <span x-text="submitting ? 'Mengirim...' : 'Kirim Sekarang'"></span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endif

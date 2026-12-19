<x-app-layout>
    @section('title', 'Manajemen Sistem')

    <div
        class="space-y-6"
        x-data="{
            snapshot: @js($onlineSnapshot),
            roleFilter: 'all',
            search: '',
            autoRefresh: true,
            loading: false,
            timer: null,
            init() {
                this.startPolling();
            },
            destroy() {
                if (this.timer) clearInterval(this.timer);
            },
            startPolling() {
                if (this.timer) clearInterval(this.timer);
                this.timer = setInterval(() => {
                    if (this.autoRefresh && !document.hidden) {
                        this.refresh(true);
                    }
                }, 15000);
            },
            async refresh(silent = false) {
                if (this.loading) return;
                if (!silent) this.loading = true;
                try {
                    const res = await fetch(@js(route('system-management.online-users')), {
                        headers: {
                            'Accept': 'application/json',
                            'X-SIBIMA-Passive': '1'
                        }
                    });
                    if (res.ok) {
                        this.snapshot = await res.json();
                    }
                } catch (e) {
                    // Keep existing snapshot on transient network error
                } finally {
                    this.loading = false;
                }
            },
            filteredUsers() {
                const q = this.search.trim().toLowerCase();
                return (this.snapshot.users || []).filter((u) => {
                    if (this.roleFilter !== 'all' && u.role !== this.roleFilter) return false;
                    if (!q) return true;
                    return (u.name || '').toLowerCase().includes(q)
                        || (u.identifier || '').toLowerCase().includes(q)
                        || (u.email || '').toLowerCase().includes(q);
                });
            },
            rolePct(role) {
                const total = Number(this.snapshot.total || 0);
                if (!total) return 0;
                const count = Number((this.snapshot.by_role || {})[role] || 0);
                return Math.round((count / total) * 1000) / 10;
            },
            roleBadgeClass(role) {
                return {
                    mahasiswa: 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60',
                    dosen: 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60',
                    mitra: 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
                    kaprodi: 'bg-orange-50 text-orange-800 border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800/60',
                    admin: 'bg-slate-100 text-slate-800 border-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700',
                }[role] || 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700';
            }
        }"
    >
        {{-- Header Card --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-800 border border-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700">
                        <span class="w-1.5 h-1.5 rounded-full bg-slate-500"></span>
                        Khusus Kaprodi &amp; Admin
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $activePeriod ? 'bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $activePeriod ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                        {{ $activePeriod ? 'Periode: ' . $activePeriod->name : 'Periode Belum Aktif' }}
                    </span>
                    @if(!empty($maintenanceConfig['enabled']))
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60">
                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                            Mode Pemeliharaan Aktif
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                            Sistem Berjalan Normal
                        </span>
                    @endif
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                        <span class="relative flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                        </span>
                        <span x-text="(snapshot.total ?? 0) + ' Pengguna Online'"></span>
                    </span>
                </div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                    Manajemen Sistem
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                    Pusat kendali terpadu untuk pengelolaan pengguna, konfigurasi akademik, komunikasi WhatsApp, integrasi data, serta pemeliharaan sistem SIBIMA.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a href="{{ route('users.index') }}"
                   class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-2 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
                    <span>Kelola Pengguna</span>
                </a>
                <a href="{{ route('portal.index') }}"
                   class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-2 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" /></svg>
                    <span>Portal Modul</span>
                </a>
            </div>
        </section>

        {{-- 4 KPI Cards --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Total Pengguna</p>
                    <span class="w-9 h-9 rounded-xl bg-blue-50 text-blue-700 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                    </span>
                </div>
                <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-2 tabular-nums">{{ number_format($userStats['total']) }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1.5">
                    {{ $userStats['mahasiswa'] }} Mhs &middot; {{ $userStats['dosen'] }} Dosen &middot; {{ $userStats['mitra'] }} Mitra &middot; {{ $userStats['kaprodi'] + $userStats['admin'] }} Pengelola
                </p>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Periode Akademik Aktif</p>
                    <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                    </span>
                </div>
                <p class="text-lg font-bold text-slate-800 dark:text-slate-100 mt-2 truncate">{{ $activePeriod?->name ?? 'Belum Aktif' }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1.5 truncate">
                    Gelombang: {{ $activeWave?->name ?? 'Tidak ada gelombang aktif' }}
                </p>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Laporan Bug Terbuka</p>
                    <span class="w-9 h-9 rounded-xl {{ $openBugCount > 0 ? 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60' : 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' }} border flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
                    </span>
                </div>
                <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-2 tabular-nums">{{ $openBugCount }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1.5">
                    {{ $openBugCount > 0 ? 'Perlu tindak lanjut tim pengelola' : 'Semua laporan kendala telah ditangani' }}
                </p>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Mode Pemeliharaan</p>
                    <span class="w-9 h-9 rounded-xl {{ !empty($maintenanceConfig['enabled']) ? 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60' : 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700' }} border flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                    </span>
                </div>
                <p class="text-lg font-bold text-slate-800 dark:text-slate-100 mt-2">
                    {{ !empty($maintenanceConfig['enabled']) ? 'Aktif (' . ucfirst($maintenanceConfig['mode'] ?? 'banner') . ')' : 'Nonaktif' }}
                </p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1.5">
                    {{ $announcementCount }} Pengumuman &middot; {{ $faqCount }} FAQ terdaftar
                </p>
            </div>
        </section>

        {{-- Live Online Users Monitor --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            {{-- Header Tier --}}
            <div class="px-5 py-4 sm:px-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4 border-b border-slate-100 dark:border-slate-800">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 flex items-center justify-center shrink-0 mt-0.5">
                        <span class="relative flex h-3 w-3">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-3 w-3 bg-emerald-500"></span>
                        </span>
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Pengguna Sedang Online</h2>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60 tabular-nums"
                                  x-text="(snapshot.total ?? 0) + ' Aktif'"></span>
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            Pemantauan sesi aktif secara langsung (jendela aktivitas 3 menit terakhir, sinkronisasi otomatis setiap 15 detik).
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <span class="inline-flex items-center gap-1.5 h-9 px-3 rounded-xl text-[11px] font-medium bg-slate-50 dark:bg-slate-800/60 text-slate-500 dark:text-slate-400 border border-slate-200 dark:border-slate-700 tabular-nums">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Diperbarui <span class="font-semibold text-slate-700 dark:text-slate-200" x-text="snapshot.updated_at || '-'"></span></span>
                    </span>

                    <button type="button" @click="autoRefresh = !autoRefresh"
                            :class="autoRefresh ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-white text-slate-600 border-slate-200 dark:bg-slate-900 dark:text-slate-400 dark:border-slate-700'"
                            class="h-9 px-3 rounded-xl border text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer transition-colors">
                        <span class="w-2 h-2 rounded-full" :class="autoRefresh ? 'bg-emerald-500' : 'bg-slate-400'"></span>
                        <span>Auto 15d</span>
                    </button>

                    <button type="button" @click="refresh(false)"
                            class="h-9 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer transition-colors">
                        <svg class="w-3.5 h-3.5" :class="loading ? 'animate-spin text-orange-600' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        <span>Refresh</span>
                    </button>
                </div>
            </div>

            {{-- Role Distribution Bar & Filter Toolbar --}}
            <div class="px-5 py-4 sm:px-6 bg-slate-50/60 dark:bg-slate-800/40 border-b border-slate-100 dark:border-slate-800 space-y-3.5">
                {{-- Multi-segment Role Proportion Bar --}}
                <div x-show="(snapshot.total ?? 0) > 0" class="space-y-1.5">
                    <div class="h-2 w-full rounded-full bg-slate-200 dark:bg-slate-700 overflow-hidden flex">
                        <div class="bg-blue-500 transition-all duration-500" :style="'width: ' + rolePct('mahasiswa') + '%'" title="Mahasiswa"></div>
                        <div class="bg-emerald-500 transition-all duration-500" :style="'width: ' + rolePct('dosen') + '%'" title="Dosen"></div>
                        <div class="bg-amber-500 transition-all duration-500" :style="'width: ' + rolePct('mitra') + '%'" title="Mitra"></div>
                        <div class="bg-orange-500 transition-all duration-500" :style="'width: ' + rolePct('kaprodi') + '%'" title="Kaprodi"></div>
                        <div class="bg-slate-600 dark:bg-slate-400 transition-all duration-500" :style="'width: ' + rolePct('admin') + '%'" title="Admin"></div>
                    </div>
                </div>

                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button type="button" @click="roleFilter = 'all'"
                                :class="roleFilter === 'all' ? 'bg-orange-600 text-white border-orange-600 shadow-sm' : 'bg-white hover:bg-slate-50 text-slate-700 border-slate-200 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 dark:border-slate-700'"
                                class="h-8 px-3 rounded-lg border text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer transition-colors">
                            <span>Semua</span>
                            <span class="px-1.5 py-0.2 rounded-full text-[10px] tabular-nums" :class="roleFilter === 'all' ? 'bg-white/20 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300'" x-text="snapshot.total ?? 0"></span>
                        </button>

                        @foreach(['mahasiswa' => ['label' => 'Mahasiswa', 'dot' => 'bg-blue-500'], 'dosen' => ['label' => 'Dosen', 'dot' => 'bg-emerald-500'], 'mitra' => ['label' => 'Mitra', 'dot' => 'bg-amber-500'], 'kaprodi' => ['label' => 'Kaprodi', 'dot' => 'bg-orange-500'], 'admin' => ['label' => 'Admin', 'dot' => 'bg-slate-600 dark:bg-slate-400']] as $roleKey => $meta)
                            <button type="button" @click="roleFilter = '{{ $roleKey }}'"
                                    :class="roleFilter === '{{ $roleKey }}' ? 'bg-orange-600 text-white border-orange-600 shadow-sm' : 'bg-white hover:bg-slate-50 text-slate-700 border-slate-200 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 dark:border-slate-700'"
                                    class="h-8 px-3 rounded-lg border text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer transition-colors">
                                <span class="w-2 h-2 rounded-full {{ $meta['dot'] }}" :class="roleFilter === '{{ $roleKey }}' ? 'bg-white' : ''"></span>
                                <span>{{ $meta['label'] }}</span>
                                <span class="px-1.5 py-0.2 rounded-full text-[10px] tabular-nums" :class="roleFilter === '{{ $roleKey }}' ? 'bg-white/20 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300'" x-text="(snapshot.by_role || {})['{{ $roleKey }}'] ?? 0"></span>
                            </button>
                        @endforeach
                    </div>

                    <div class="relative w-full lg:w-72">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <input type="text" x-model="search" placeholder="Cari nama, NIM/NIDN, atau email..."
                               class="h-10 w-full pl-9 pr-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-orange-500 box-border">
                    </div>
                </div>
            </div>

            {{-- Online Users Cards Grid --}}
            <div class="p-5 sm:p-6">
                <template x-if="filteredUsers().length > 0">
                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3.5">
                        <template x-for="item in filteredUsers()" :key="item.id">
                            <div class="group rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 hover:border-orange-300 dark:hover:border-orange-700 p-4 transition-all flex flex-col justify-between gap-3 shadow-sm">
                                <div class="flex items-start gap-3">
                                    {{-- Avatar + Live Presence Dot --}}
                                    <div class="relative shrink-0">
                                        <template x-if="item.avatar_url">
                                            <img :src="item.avatar_url" :alt="item.name"
                                                 class="w-11 h-11 rounded-full object-cover border border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-800">
                                        </template>
                                        <template x-if="!item.avatar_url">
                                            <div class="w-11 h-11 rounded-full bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 flex items-center justify-center text-xs font-bold text-slate-700 dark:text-slate-200"
                                                 x-text="item.initials"></div>
                                        </template>
                                        <span class="absolute bottom-0 right-0 w-3 h-3 rounded-full bg-emerald-500 ring-2 ring-white dark:ring-slate-900" title="Online"></span>
                                    </div>

                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 truncate" x-text="item.name"></h3>
                                            <span x-show="item.is_self" class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-orange-50 text-orange-700 border border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800/60">Anda</span>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold border"
                                                  :class="roleBadgeClass(item.role)"
                                                  x-text="item.role_label"></span>
                                            <span x-show="item.identifier" class="text-[11px] font-mono text-slate-500 dark:text-slate-400" x-text="item.identifier"></span>
                                        </div>
                                        <p x-show="item.email" class="text-[11px] text-slate-500 dark:text-slate-400 truncate mt-1" x-text="item.email"></p>
                                    </div>
                                </div>

                                <div class="pt-2.5 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between gap-2 text-[11px]">
                                    <span class="inline-flex items-center gap-1 text-emerald-700 dark:text-emerald-400 font-semibold">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span x-text="item.last_active_label"></span>
                                    </span>
                                    <div class="flex items-center gap-2.5">
                                        <span class="text-slate-400 dark:text-slate-500 hidden sm:inline" x-show="item.last_login_label !== '-'">
                                            Login: <span x-text="item.last_login_label"></span>
                                        </span>
                                        <a :href="item.manage_url"
                                           class="inline-flex items-center gap-1 font-semibold text-orange-600 hover:text-orange-700 dark:text-orange-400 dark:hover:text-orange-300">
                                            <span>Kelola</span>
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </template>

                <template x-if="filteredUsers().length === 0">
                    <div class="py-10 text-center space-y-2">
                        <div class="w-11 h-11 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-400 flex items-center justify-center mx-auto">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        </div>
                        <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">Tidak ada pengguna online yang sesuai</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Coba ubah filter role atau kata kunci pencarian Anda.</p>
                    </div>
                </template>
            </div>
        </section>

        {{-- Section 1: Pengguna & Pusat Informasi --}}
        <section class="space-y-3">
            <div>
                <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Pengguna &amp; Pusat Informasi</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Kelola akun sivitas akademika, pengumuman resmi, dan daftar pertanyaan umum.</p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <a href="{{ route('users.index') }}" class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-orange-300 dark:hover:border-orange-700 rounded-2xl p-5 shadow-sm transition-all flex items-start gap-4">
                    <span class="w-11 h-11 rounded-xl bg-blue-50 text-blue-700 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors">Data Pengguna</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Tambah, import Excel, kelola role, status aktif, dan fitur Login As.</p>
                    </div>
                </a>

                <a href="{{ route('announcements.index') }}" class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-orange-300 dark:hover:border-orange-700 rounded-2xl p-5 shadow-sm transition-all flex items-start gap-4">
                    <span class="w-11 h-11 rounded-xl bg-orange-50 text-orange-700 border border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800/60 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" /></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors">Pengumuman</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Publikasi informasi resmi akademik ke dashboard mahasiswa dan dosen.</p>
                    </div>
                </a>

                <a href="{{ route('faqs.manage') }}" class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-orange-300 dark:hover:border-orange-700 rounded-2xl p-5 shadow-sm transition-all flex items-start gap-4">
                    <span class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors">Kelola FAQ</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Atur pertanyaan dan panduan penggunaan sistem pada Pusat Bantuan.</p>
                    </div>
                </a>
            </div>
        </section>

        {{-- Section 2: Konfigurasi Akademik & Komunikasi --}}
        <section class="space-y-3">
            <div>
                <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Konfigurasi Akademik &amp; Komunikasi</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Pengaturan periode semester, penomoran surat, notifikasi WhatsApp, dan sinkronisasi PDDIKTI.</p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                <a href="{{ route('admin.academic-periods.index') }}" class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-orange-300 dark:hover:border-orange-700 rounded-2xl p-5 shadow-sm transition-all flex items-start gap-4">
                    <span class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors">Periode Akademik</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Atur master semester aktif lintas modul Perwalian, MBKM, dan Skripsi.</p>
                    </div>
                </a>

                <a href="{{ route('waves.index') }}" class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-orange-300 dark:hover:border-orange-700 rounded-2xl p-5 shadow-sm transition-all flex items-start gap-4">
                    <span class="w-11 h-11 rounded-xl bg-blue-50 text-blue-700 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors">Gelombang Pelaksanaan</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Kelola jadwal pembukaan gelombang pendaftaran seminar &amp; sidang.</p>
                    </div>
                </a>

                <a href="{{ route('admin.letter-settings.index') }}" class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-orange-300 dark:hover:border-orange-700 rounded-2xl p-5 shadow-sm transition-all flex items-start gap-4">
                    <span class="w-11 h-11 rounded-xl bg-amber-50 text-amber-700 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors">Pengaturan Nomor Surat</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Konfigurasi format kode dan penomoran otomatis dokumen resmi.</p>
                    </div>
                </a>

                <a href="{{ route('wa-templates.index') }}" class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-orange-300 dark:hover:border-orange-700 rounded-2xl p-5 shadow-sm transition-all flex items-start gap-4">
                    <span class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" /></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors">Template WA</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Atur format pesan notifikasi WhatsApp otomatis dan status gateway.</p>
                    </div>
                </a>

                <a href="{{ route('wa-broadcasts.index') }}" class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-orange-300 dark:hover:border-orange-700 rounded-2xl p-5 shadow-sm transition-all flex items-start gap-4">
                    <span class="w-11 h-11 rounded-xl bg-orange-50 text-orange-700 border border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800/60 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" /></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors">Broadcast WA</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Kirim pesan siaran WhatsApp bertarget ke mahasiswa atau dosen.</p>
                    </div>
                </a>

                <a href="{{ route('perwalian.neo-feeder.index') }}" class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-orange-300 dark:hover:border-orange-700 rounded-2xl p-5 shadow-sm transition-all flex items-start gap-4">
                    <span class="w-11 h-11 rounded-xl bg-blue-50 text-blue-700 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors">Integrasi Neo Feeder</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Sinkronisasi data mahasiswa, riwayat KRS, dan judul tugas akhir.</p>
                    </div>
                </a>

                <a href="{{ route('system-management.lms.index') }}" class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-orange-300 dark:hover:border-orange-700 rounded-2xl p-5 shadow-sm transition-all flex items-start gap-4">
                    <span class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors">Integrasi LMS Unsub</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Koneksi API Moodle Universitas Subang, uji token, dan preview data kelas.</p>
                    </div>
                </a>
            </div>
        </section>

        {{-- Section 3: Pemeliharaan & Keamanan Sistem --}}
        <section class="space-y-3">
            <div>
                <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Pemeliharaan &amp; Keamanan Sistem</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Kontrol mode pemeliharaan, pencadangan basis data, audit log, dan penanganan laporan bug.</p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                <a href="{{ route('admin.maintenance.index') }}" class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-orange-300 dark:hover:border-orange-700 rounded-2xl p-5 shadow-sm transition-all flex items-start gap-4">
                    <span class="w-11 h-11 rounded-xl bg-amber-50 text-amber-700 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors">Mode Pemeliharaan</h3>
                            @if(!empty($maintenanceConfig['enabled']))
                                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-900/60 dark:text-amber-200">ON</span>
                            @endif
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Aktifkan banner pemberitahuan atau kunci akses sementara saat maintenance.</p>
                    </div>
                </a>

                @if(Auth::user()->role === 'admin')
                    <a href="{{ route('admin.backups.index') }}" class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-orange-300 dark:hover:border-orange-700 rounded-2xl p-5 shadow-sm transition-all flex items-start gap-4">
                        <span class="w-11 h-11 rounded-xl bg-slate-100 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4" /></svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors">Backup &amp; Restore</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Unduh cadangan database dan kelola pemulihan data sistem.</p>
                        </div>
                    </a>
                @endif

                <a href="{{ route('admin.logs') }}" class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-orange-300 dark:hover:border-orange-700 rounded-2xl p-5 shadow-sm transition-all flex items-start gap-4">
                    <span class="w-11 h-11 rounded-xl bg-blue-50 text-blue-700 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" /></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors">Log Sistem</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Pantau riwayat aktivitas sistem, error aplikasi, dan jejak audit.</p>
                    </div>
                </a>

                <a href="{{ route('admin.bug-reports.index') }}" class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-orange-300 dark:hover:border-orange-700 rounded-2xl p-5 shadow-sm transition-all flex items-start gap-4">
                    <span class="w-11 h-11 rounded-xl bg-rose-50 text-rose-700 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors">Laporan Bug</h3>
                            @if($openBugCount > 0)
                                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-600 text-white">{{ $openBugCount }}</span>
                            @endif
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Tinjau dan tindak lanjuti laporan kendala teknis dari pengguna.</p>
                    </div>
                </a>

                @if(Auth::user()->role === 'admin')
                    <a href="{{ route('system.clear-cache', ['migrate' => 1]) }}"
                       target="_blank"
                       data-confirm="Bersihkan cache sistem dan jalankan migrasi database sekarang?"
                       data-confirm-title="Bersihkan Cache &amp; Migrasi"
                       data-confirm-type="warning"
                       data-confirm-button="Ya, Jalankan"
                       class="group bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-amber-300 dark:hover:border-amber-700 rounded-2xl p-5 shadow-sm transition-all flex items-start gap-4">
                        <span class="w-11 h-11 rounded-xl bg-amber-50 text-amber-700 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 group-hover:text-amber-600 dark:group-hover:text-amber-400 transition-colors">Bersihkan Cache &amp; Migrasi</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Segarkan cache konfigurasi/tampilan dan jalankan migrasi database terbaru.</p>
                        </div>
                    </a>
                @endif
            </div>
        </section>
    </div>
</x-app-layout>

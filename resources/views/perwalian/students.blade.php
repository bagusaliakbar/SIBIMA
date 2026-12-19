<x-app-layout>
    <x-slot name="header">
        <div class="w-full flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <x-breadcrumb :items="[
                    ['label' => 'Portal Modul', 'route' => route('portal.index')],
                    ['label' => 'Perwalian Akademik', 'route' => route('perwalian.index')],
                    ['label' => 'Mahasiswa Perwalian', 'route' => null],
                ]" />
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                    Mahasiswa Perwalian
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    @if(in_array($user->role, ['admin', 'kaprodi'], true))
                        Daftar seluruh mahasiswa yang telah dipetakan ke Dosen Pembimbing Akademik (PA).
                    @else
                        Daftar mahasiswa bimbingan akademik yang dibimbing oleh <strong class="text-slate-700 dark:text-slate-200">{{ $user->name }}</strong>.
                    @endif
                </p>
            </div>
        </div>
    </x-slot>

    <div x-data="perwalianStudentsPage()" class="w-full space-y-6">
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
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </span>
                <p class="text-xs sm:text-sm font-semibold text-rose-800 dark:text-rose-200">{{ session('error') }}</p>
            </div>
        @endif

        {{-- KPI Cards --}}
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Mahasiswa Perwalian</p>
                    <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-1 tabular-nums" x-text="stats.total">{{ $stats['total'] }}</p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Total bimbingan aktif</p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 text-slate-500 dark:text-slate-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                </span>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Sudah Perwalian</p>
                    <p class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums" x-text="stats.completed">{{ $stats['completed'] }}</p>
                    <p class="text-[11px] text-emerald-700/80 dark:text-emerald-400/80 mt-1 tabular-nums" x-text="(stats.total > 0 ? Math.round((stats.completed / stats.total) * 100) : 0) + '% dari total'">
                        {{ $stats['total'] > 0 ? round($stats['completed'] / $stats['total'] * 100) : 0 }}% dari total
                    </p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </span>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Belum Perwalian</p>
                    <p class="text-2xl font-bold text-rose-600 dark:text-rose-400 mt-1 tabular-nums" x-text="stats.belum">{{ $stats['belum'] }}</p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Perlu tindak lanjut</p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </span>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Sudah Isi KRS</p>
                    <p class="text-2xl font-bold text-blue-600 dark:text-blue-400 mt-1 tabular-nums" x-text="stats.krs_yes">{{ $stats['krs_yes'] }}</p>
                    <p class="text-[11px] text-blue-700/80 dark:text-blue-400/80 mt-1 tabular-nums" x-text="(stats.total > 0 ? Math.round((stats.krs_yes / stats.total) * 100) : 0) + '% sinkron Feeder'">
                        {{ $stats['total'] > 0 ? round($stats['krs_yes'] / $stats['total'] * 100) : 0 }}% sinkron Feeder
                    </p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800/60 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                </span>
            </div>
        </section>

        {{-- 2-Tier Table Card --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            {{-- Tier 1 --}}
            <div class="p-4 sm:px-6 sm:py-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Daftar Mahasiswa Bimbingan PA</h2>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700" x-text="periodName">
                            {{ $selectedPeriod?->name ?? 'Belum ada periode' }}
                        </span>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-orange-50 text-orange-700 border border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800/60 tabular-nums" x-text="total + ' mahasiswa'">
                            {{ $students->total() }} mahasiswa
                        </span>
                        <span x-show="loading" x-cloak class="inline-flex items-center gap-1 text-xs font-semibold text-orange-600 dark:text-orange-400">
                            <svg class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                            Memuat...
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Kelola kehadiran tatap muka, cek status KRS, dan berikan catatan arahan perwalian.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    @if(in_array($user->role, ['dosen', 'kaprodi'], true))
                        <button
                            type="button"
                            @click="openQrModal()"
                            class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-2 cursor-pointer transition-colors"
                        >
                            <span x-show="qrSession.is_active" x-cloak class="w-2 h-2 rounded-full bg-emerald-300 animate-pulse"></span>
                            <svg x-show="!qrSession.is_active" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" /></svg>
                            <span x-text="qrSession.is_active ? 'Absensi QR (Aktif)' : 'Absensi QR / PIN'">Absensi QR / PIN</span>
                        </button>
                    @endif

                    {{-- Unified Export & Print Dropdown --}}
                    <div x-data="{ exportOpen: false }" class="relative">
                        <button
                            type="button"
                            @click="exportOpen = !exportOpen"
                            @click.away="exportOpen = false"
                            class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-2 cursor-pointer transition-colors"
                        >
                            <svg class="w-4 h-4 text-slate-500 dark:text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
                            <span>Cetak &amp; Ekspor</span>
                            <svg class="w-3.5 h-3.5 text-slate-400 transition-transform" :class="{ 'rotate-180': exportOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                        </button>

                        <div
                            x-show="exportOpen"
                            x-cloak
                            x-transition
                            class="absolute right-0 mt-2 w-52 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 shadow-lg py-1.5 z-30"
                        >
                            <a
                                :href="`{{ route('perwalian.attendance.pdf') }}?period_id=${encodeURIComponent(filters.period_id || '')}&entry_year=${encodeURIComponent(filters.entry_year || '')}&advisor_id=${encodeURIComponent(filters.advisor_id || '')}`"
                                target="_blank"
                                @click="exportOpen = false"
                                class="px-3.5 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 flex items-center gap-2.5"
                            >
                                <svg class="w-4 h-4 text-orange-600 dark:text-orange-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" /></svg>
                                Daftar Hadir PDF
                            </a>
                            <a
                                :href="`{{ route('perwalian.export.pdf') }}?period_id=${encodeURIComponent(filters.period_id || '')}&entry_year=${encodeURIComponent(filters.entry_year || '')}&status=${encodeURIComponent(filters.status || '')}&advisor_id=${encodeURIComponent(filters.advisor_id || '')}&search=${encodeURIComponent(filters.search || '')}`"
                                target="_blank"
                                @click="exportOpen = false"
                                class="px-3.5 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 flex items-center gap-2.5"
                            >
                                <svg class="w-4 h-4 text-rose-600 dark:text-rose-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>
                                Rekap Perwalian PDF
                            </a>
                            <a
                                :href="`{{ route('perwalian.export.excel') }}?period_id=${encodeURIComponent(filters.period_id || '')}&entry_year=${encodeURIComponent(filters.entry_year || '')}&status=${encodeURIComponent(filters.status || '')}&advisor_id=${encodeURIComponent(filters.advisor_id || '')}&search=${encodeURIComponent(filters.search || '')}`"
                                @click="exportOpen = false"
                                class="px-3.5 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 flex items-center gap-2.5"
                            >
                                <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                Export Excel
                            </a>
                            @if(in_array($user->role, ['admin', 'kaprodi'], true))
                                <div class="my-1 border-t border-slate-100 dark:border-slate-800"></div>
                                <a
                                    href="{{ route('system-management.lms.index') }}"
                                    class="px-3.5 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 flex items-center gap-2.5"
                                >
                                    <svg class="w-4 h-4 text-blue-600 dark:text-blue-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                                    Sinkronisasi LMS Unsub
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- Tier 2 Live Filters --}}
            <form method="GET" action="{{ route('perwalian.students.index') }}" @submit.prevent="fetchStudents()" class="px-4 sm:px-6 py-3.5 border-t border-b border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40 flex flex-wrap items-center gap-2.5">
                <div class="relative w-full sm:w-64 lg:w-72">
                    <svg class="w-4 h-4 text-slate-400 pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                    <input
                        type="text"
                        name="search"
                        x-model="filters.search"
                        @input.debounce.300ms="fetchStudents()"
                        placeholder="Ketik nama atau NPM..."
                        autocomplete="off"
                        class="w-full h-10 pl-10 pr-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 placeholder:text-slate-400 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-colors"
                    />
                    <button
                        type="button"
                        x-show="filters.search !== ''"
                        x-cloak
                        @click="filters.search = ''; fetchStudents()"
                        aria-label="Hapus pencarian"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 w-5 h-5 rounded-md flex items-center justify-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <select name="period_id" x-model="filters.period_id" @change="fetchStudents()" class="w-full sm:w-auto min-w-[190px] h-10 pl-3.5 pr-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-colors">
                    @foreach($periods as $p)
                        <option value="{{ $p->id }}" @selected($selectedPeriod && $selectedPeriod->id === $p->id)>{{ $p->name }} {{ $p->is_active ? '(Aktif)' : '' }}</option>
                    @endforeach
                </select>

                <select name="entry_year" x-model="filters.entry_year" @change="fetchStudents()" class="w-full sm:w-auto min-w-[155px] h-10 pl-3.5 pr-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-colors">
                    <option value="">Semua Angkatan</option>
                    @foreach($entryYears as $yr)
                        <option value="{{ $yr }}" @selected((string) request('entry_year') === (string) $yr)>Angkatan {{ $yr }}</option>
                    @endforeach
                </select>

                <select name="status" x-model="filters.status" @change="fetchStudents()" class="w-full sm:w-auto min-w-[155px] h-10 pl-3.5 pr-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-colors">
                    <option value="">Semua Status</option>
                    <option value="belum" @selected(request('status') === 'belum')>Belum Perwalian</option>
                    <option value="sudah" @selected(in_array(request('status'), ['sudah', 'approved'], true))>Sudah Perwalian</option>
                </select>

                @if($hasLmsSync)
                    <select name="lms_status" x-model="filters.lms_status" @change="fetchStudents()" class="w-full sm:w-auto min-w-[165px] h-10 pl-3.5 pr-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-colors">
                        <option value="">Semua Aktivitas LMS</option>
                        <option value="active" @selected(request('lms_status') === 'active')>LMS Aktif (&le; 7 hr)</option>
                        <option value="warning" @selected(request('lms_status') === 'warning')>LMS Jarang (7–14 hr)</option>
                        <option value="passive" @selected(request('lms_status') === 'passive')>LMS Pasif (&ge; 14 hr)</option>
                        <option value="never" @selected(request('lms_status') === 'never')>Belum Akses LMS</option>
                        <option value="email_default" @selected(request('lms_status') === 'email_default')>Email LMS Default</option>
                    </select>
                @endif

                @if(in_array($user->role, ['admin', 'kaprodi'], true) && $advisors->isNotEmpty())
                    <select name="advisor_id" x-model="filters.advisor_id" @change="fetchStudents()" class="w-full sm:w-auto min-w-[175px] h-10 pl-3.5 pr-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-colors">
                        <option value="">Semua Dosen PA</option>
                        @foreach($advisors as $adv)
                            <option value="{{ $adv->id }}" @selected((string) request('advisor_id') === (string) $adv->id)>{{ $adv->name }}</option>
                        @endforeach
                    </select>
                @endif

                <button
                    type="button"
                    x-show="hasActiveFilters()"
                    x-cloak
                    @click="resetFilters()"
                    class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 transition-colors cursor-pointer shrink-0"
                >
                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                    Reset
                </button>
            </form>

            {{-- Bulk Attendance Action Bar --}}
            <div x-show="selectedIds.length > 0" x-cloak class="px-4 sm:px-6 py-3 bg-orange-50/80 dark:bg-orange-950/30 border-b border-orange-200 dark:border-orange-800/60 flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="text-xs font-bold text-orange-900 dark:text-orange-200" x-text="selectedIds.length + ' mahasiswa dipilih'"></span>
                    <input
                        type="text"
                        x-model="bulkNotes"
                        placeholder="Catatan umum perwalian (opsional)..."
                        class="h-9 w-64 px-3 rounded-xl border border-orange-200 dark:border-orange-800/60 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 placeholder:text-slate-400"
                    />
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" @click="markBulk('hadir')" :disabled="attSaving" class="h-9 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold cursor-pointer disabled:opacity-60">Tandai Hadir</button>
                    <button type="button" @click="markBulk('izin')" :disabled="attSaving" class="h-9 px-3 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-semibold cursor-pointer disabled:opacity-60">Izin</button>
                    <button type="button" @click="markBulk('tidak_hadir')" :disabled="attSaving" class="h-9 px-3 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold cursor-pointer disabled:opacity-60">Tidak Hadir</button>
                    <button type="button" @click="clearSelection()" class="h-9 px-3 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                </div>
            </div>

            <div x-show="attFeedback" x-cloak class="px-4 sm:px-6 py-2.5 text-xs font-semibold border-b" :class="attFeedbackError ? 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-200 dark:border-rose-800/60' : 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-200 dark:border-emerald-800/60'" x-text="attFeedback"></div>

            {{-- Table Container --}}
            <div x-ref="tableContainer" @click="handleTableClick($event)" @change="handleTableChange($event)" :class="{ 'opacity-60 transition-opacity': loading }">
                @include('perwalian.partials.students_table')
            </div>
        </section>

        {{-- Review Modal --}}
        <div x-show="reviewModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs" role="dialog" aria-modal="true">
            <div @click.away="reviewModalOpen = false" class="w-full max-w-2xl max-h-[90vh] overflow-y-auto bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl">
                <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between sticky top-0 bg-white dark:bg-slate-900 z-10">
                    <div>
                        <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Catatan &amp; Arahan Dosen PA</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400" x-text="reviewData.studentName + ' (' + reviewData.studentIdentifier + ')'"></p>
                    </div>
                    <button type="button" @click="reviewModalOpen = false" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <form :action="reviewAction" method="POST" class="p-5 space-y-4">
                    @csrf
                    <input type="hidden" name="redirect_to" value="students">

                    <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 space-y-1">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400" x-text="reviewData.sessionType"></p>
                        <p class="text-xs text-slate-700 dark:text-slate-200 whitespace-pre-line" x-text="reviewData.studyPlan"></p>
                        <p x-show="reviewData.studentNotes" class="text-xs text-slate-500 dark:text-slate-400 pt-1" x-text="'Catatan: ' + reviewData.studentNotes"></p>
                    </div>

                    @include('perwalian.partials.krs_review_section')

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Catatan / Arahan Dosen PA</label>
                        <textarea name="advisor_notes" x-model="reviewData.advisorNotes" rows="3" required placeholder="Berikan arahan mata kuliah atau catatan perwalian untuk mahasiswa..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100"></textarea>
                    </div>

                    <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-2">
                        <button type="button" @click="reviewModalOpen = false" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                        <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">Simpan Catatan</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Per-Semester KRS History Modal --}}
        <div x-show="krsModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs" role="dialog" aria-modal="true">
            <div @click.away="krsModalOpen = false" class="w-full max-w-3xl max-h-[88vh] overflow-y-auto bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl">
                <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between gap-3 sticky top-0 bg-white dark:bg-slate-900 z-10">
                    <div class="min-w-0">
                        <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Riwayat KRS per Semester (Neo Feeder)</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 truncate" x-text="krsModalData.studentName + ' (' + krsModalData.studentIdentifier + ')'"></p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <button
                            type="button"
                            x-show="krsModalData.syncUrl"
                            @click="syncStudentHistory()"
                            :disabled="krsSyncing"
                            class="h-8 px-3 rounded-lg bg-orange-600 hover:bg-orange-700 disabled:opacity-60 text-white text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer disabled:cursor-not-allowed"
                        >
                            <svg class="w-3.5 h-3.5" :class="{ 'animate-spin': krsSyncing }" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                            <span x-text="krsSyncing ? 'Menarik...' : 'Tarik Riwayat Feeder'"></span>
                        </button>
                        <button type="button" @click="krsModalOpen = false" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    </div>
                </div>

                <div class="p-5 space-y-4">
                    <div x-show="krsFeedback" x-cloak class="p-3 rounded-xl text-xs font-semibold border"
                         :class="krsFeedbackError ? 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-200 dark:border-rose-800/60' : 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-200 dark:border-emerald-800/60'"
                         x-text="krsFeedback"></div>

                    <div x-show="krsLoading" class="py-6 text-center text-xs text-slate-500 dark:text-slate-400">
                        Memuat riwayat KRS mahasiswa...
                    </div>

                    <template x-if="!krsLoading && krsHistory.length > 0">
                        <div class="space-y-4">
                            {{-- Semester Pills --}}
                            <div class="flex flex-wrap items-center gap-2">
                                <template x-for="(sem, idx) in krsHistory" :key="sem.period_id || idx">
                                    <button
                                        type="button"
                                        @click="selectedKrsIndex = idx"
                                        :class="selectedKrsIndex === idx
                                            ? 'bg-orange-600 text-white border-orange-600 shadow-xs'
                                            : 'bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border-slate-200 dark:border-slate-700'"
                                        class="h-8 px-3 rounded-lg border text-xs font-semibold cursor-pointer transition-colors"
                                        x-text="sem.period_name"
                                    ></button>
                                </template>
                            </div>

                            {{-- Active Semester Summary & Table --}}
                            <template x-if="activeKrsSemester()">
                                <div class="space-y-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full font-semibold bg-blue-50 text-blue-800 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60"
                                              x-text="activeKrsSemester().submitted ? (activeKrsSemester().totalSks + ' SKS (' + activeKrsSemester().courseCount + ' Mata Kuliah)') : 'Belum Isi KRS'"></span>
                                        <div class="flex items-center gap-3 font-semibold text-slate-600 dark:text-slate-300 tabular-nums">
                                            <span x-show="activeKrsSemester().ips !== null" x-text="'IPS: ' + activeKrsSemester().ips"></span>
                                            <span x-show="activeKrsSemester().ipk !== null" x-text="'IPK: ' + activeKrsSemester().ipk"></span>
                                        </div>
                                    </div>

                                    <template x-if="activeKrsSemester().courses && activeKrsSemester().courses.length > 0">
                                        <div class="rounded-xl border border-slate-200 dark:border-slate-700 overflow-hidden">
                                            <table class="min-w-full divide-y divide-slate-100 dark:divide-slate-800 text-left text-xs">
                                                <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                                                    <tr>
                                                        <th class="px-3.5 py-2.5 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Kode</th>
                                                        <th class="px-3.5 py-2.5 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Mata Kuliah</th>
                                                        <th class="px-3.5 py-2.5 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-center">Kelas</th>
                                                        <th class="px-3.5 py-2.5 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-right">SKS</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                                    <template x-for="(mk, idx) in activeKrsSemester().courses" :key="idx">
                                                        <tr>
                                                            <td class="px-3.5 py-2.5 font-mono text-slate-600 dark:text-slate-300 whitespace-nowrap" x-text="mk.kode || '-'"></td>
                                                            <td class="px-3.5 py-2.5 text-slate-800 dark:text-slate-100 font-medium" x-text="mk.nama || '-'"></td>
                                                            <td class="px-3.5 py-2.5 text-center text-slate-600 dark:text-slate-300 whitespace-nowrap" x-text="mk.kelas || '-'"></td>
                                                            <td class="px-3.5 py-2.5 text-right font-semibold text-slate-800 dark:text-slate-100 tabular-nums whitespace-nowrap" x-text="mk.sks ?? 0"></td>
                                                        </tr>
                                                    </template>
                                                </tbody>
                                            </table>
                                        </div>
                                    </template>

                                    <template x-if="!activeKrsSemester().courses || activeKrsSemester().courses.length === 0">
                                        <div class="p-5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700 text-center text-xs text-slate-500 dark:text-slate-400">
                                            Belum ada daftar mata kuliah KRS tercatat pada semester ini.
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </template>

                    <template x-if="!krsLoading && krsHistory.length === 0">
                        <div class="p-6 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700 text-center space-y-1.5">
                            <p class="text-sm font-bold text-slate-800 dark:text-slate-100">Belum Ada Riwayat KRS Tersimpan</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400" x-show="krsModalData.syncUrl">Klik tombol <strong>Tarik Riwayat Feeder</strong> di kanan atas untuk mengambil seluruh riwayat KRS per semester dari Neo Feeder.</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400" x-show="!krsModalData.syncUrl">Data riwayat KRS mahasiswa ini belum disinkronkan oleh Admin/Kaprodi melalui menu Integrasi Neo Feeder.</p>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        {{-- Live QR & PIN Attendance Modal --}}
        @if(in_array($user->role, ['dosen', 'kaprodi'], true))
            <div x-show="qrModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs" role="dialog" aria-modal="true">
                <div @click.away="closeQrModal()" class="w-full max-w-2xl max-h-[90vh] overflow-y-auto bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl">
                    <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between sticky top-0 bg-white dark:bg-slate-900 z-10">
                        <div>
                            <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Sesi Absensi QR &amp; PIN Perwalian</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Tampilkan QR atau PIN ke mahasiswa agar langsung tercatat Hadir dan Sudah Perwalian.</p>
                        </div>
                        <button type="button" @click="closeQrModal()" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    </div>

                    <div class="p-5 space-y-5">
                        <template x-if="!qrSession.is_active">
                            <div class="space-y-4">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Durasi Sesi Absensi</label>
                                        <select x-model="qrForm.duration_minutes" class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100">
                                            <option value="30">30 Menit</option>
                                            <option value="60">60 Menit (1 Jam)</option>
                                            <option value="120">120 Menit (2 Jam)</option>
                                            <option value="180">180 Menit (3 Jam)</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Catatan Umum Perwalian (Opsional)</label>
                                        <input type="text" x-model="qrForm.default_notes" placeholder="Misal: Arahan KRS & evaluasi studi" class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100" />
                                    </div>
                                </div>
                                <div class="flex justify-end">
                                    <button type="button" @click="startQrSession()" :disabled="qrLoading" class="h-10 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer disabled:opacity-60">
                                        <span x-text="qrLoading ? 'Membuka Sesi...' : 'Buka Sesi Absensi QR / PIN'"></span>
                                    </button>
                                </div>
                            </div>
                        </template>

                        <template x-if="qrSession.is_active">
                            <div class="space-y-5">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 items-center p-4 rounded-2xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700">
                                    <div class="flex justify-center">
                                        <template x-if="qrSession.qr_svg_base64">
                                            <img :src="'data:image/svg+xml;base64,' + qrSession.qr_svg_base64" alt="QR Absensi Perwalian" class="w-48 h-48 rounded-xl bg-white p-2.5 border border-slate-200 shadow-xs">
                                        </template>
                                    </div>
                                    <div class="space-y-3 text-center sm:text-left">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                            Sesi Aktif
                                        </span>
                                        <div>
                                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">PIN Absensi Mahasiswa</p>
                                            <p class="text-3xl font-black font-mono tracking-widest text-orange-600 dark:text-orange-400 mt-1" x-text="qrSession.pin_code"></p>
                                        </div>
                                        <p class="text-xs text-slate-500 dark:text-slate-400">
                                            Berlaku hingga: <strong class="text-slate-700 dark:text-slate-200" x-text="qrSession.expires_at_label"></strong>
                                        </p>
                                        <button type="button" @click="closeQrSession()" class="h-9 px-3.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 dark:text-rose-300 dark:border-rose-800/60 text-xs font-semibold cursor-pointer">
                                            Tutup Sesi Absensi
                                        </button>
                                    </div>
                                </div>

                                <div class="space-y-2">
                                    <div class="flex items-center justify-between">
                                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                                            Mahasiswa Hadir (<span x-text="qrSession.checked_in_count"></span>)
                                        </h4>
                                        <span class="text-[11px] text-slate-400">Diperbarui otomatis setiap 5 detik</span>
                                    </div>
                                    <div class="max-h-48 overflow-y-auto rounded-xl border border-slate-200 dark:border-slate-800 divide-y divide-slate-100 dark:divide-slate-800">
                                        <template x-for="att in qrSession.attendees" :key="att.id">
                                            <div class="px-3.5 py-2 flex items-center justify-between text-xs">
                                                <div>
                                                    <span class="font-bold text-slate-800 dark:text-slate-100" x-text="att.name"></span>
                                                    <span class="ml-1.5 font-mono text-[11px] text-slate-500 dark:text-slate-400" x-text="att.identifier"></span>
                                                </div>
                                                <span class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400" x-text="att.method + ' · ' + att.checked_in_at"></span>
                                            </div>
                                        </template>
                                        <div x-show="qrSession.attendees.length === 0" class="px-4 py-6 text-center text-xs text-slate-500 dark:text-slate-400">
                                            Menunggu mahasiswa melakukan scan QR atau input PIN...
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        @endif
    </div>

    @push('scripts')
        <script>
            function perwalianStudentsPage() {
                const defaultPeriodId = @js((string) ($selectedPeriod?->id ?? ''));

                return {
                    baseUrl: @js(route('perwalian.students.index')),
                    loading: false,
                    abortController: null,
                    periodName: @js($selectedPeriod?->name ?? 'Belum ada periode'),
                    total: @js($students->total()),
                    stats: @js($stats),
                    selectedIds: [],
                    bulkNotes: '',
                    attSaving: false,
                    attFeedback: '',
                    attFeedbackError: false,
                    qrModalOpen: false,
                    qrLoading: false,
                    qrPollTimer: null,
                    qrForm: { duration_minutes: '60', default_notes: '' },
                    qrSession: @js($activeAttendanceSession ? [
                        'id' => $activeAttendanceSession->id,
                        'is_active' => true,
                        'pin_code' => $activeAttendanceSession->pin_code,
                        'qr_svg_base64' => null,
                        'expires_at_label' => $activeAttendanceSession->expires_at?->locale('id')->translatedFormat('d M Y H:i') . ' WIB',
                        'status_url' => route('perwalian.attendance.session.status', $activeAttendanceSession),
                        'close_url' => route('perwalian.attendance.session.close', $activeAttendanceSession),
                        'checked_in_count' => 0,
                        'attendees' => [],
                    ] : ['is_active' => false, 'attendees' => [], 'checked_in_count' => 0]),
                    filters: {
                        search: @js((string) request('search', '')),
                        period_id: @js((string) request('period_id', $selectedPeriod?->id ?? '')),
                        entry_year: @js((string) request('entry_year', '')),
                        status: @js((string) request('status', '')),
                        lms_status: @js((string) request('lms_status', '')),
                        advisor_id: @js((string) request('advisor_id', '')),
                    },
                    reviewModalOpen: false,
                    reviewAction: '',
                    reviewData: {
                        studentName: '',
                        studentIdentifier: '',
                        sessionType: '',
                        studyPlan: '',
                        studentNotes: '',
                        status: 'approved',
                        advisorNotes: '',
                        krs: { synced: false, submitted: false, totalSks: 0, courseCount: 0, ips: null, ipk: null, courses: [] },
                    },
                    krsModalOpen: false,
                    krsLoading: false,
                    krsSyncing: false,
                    krsFeedback: '',
                    krsFeedbackError: false,
                    krsHistory: [],
                    selectedKrsIndex: 0,
                    krsModalData: {
                        studentName: '',
                        studentIdentifier: '',
                        historyUrl: '',
                        syncUrl: '',
                    },
                    activeKrsSemester() {
                        return this.krsHistory[this.selectedKrsIndex] || null;
                    },
                    async openKrsModal(payload) {
                        this.krsModalData = {
                            studentName: payload.studentName || '-',
                            studentIdentifier: payload.studentIdentifier || '-',
                            historyUrl: payload.historyUrl || '',
                            syncUrl: payload.syncUrl || '',
                        };
                        this.krsFeedback = '';
                        this.krsFeedbackError = false;
                        this.selectedKrsIndex = 0;
                        this.krsHistory = (payload.krs && payload.krs.synced) ? [{
                            period_id: this.filters.period_id || 'current',
                            period_name: this.periodName,
                            submitted: payload.krs.submitted,
                            totalSks: payload.krs.totalSks,
                            courseCount: payload.krs.courseCount,
                            ips: payload.krs.ips,
                            ipk: payload.krs.ipk,
                            courses: payload.krs.courses || [],
                        }] : [];
                        this.krsModalOpen = true;

                        if (!this.krsModalData.historyUrl) {
                            return;
                        }

                        this.krsLoading = true;
                        try {
                            const res = await fetch(this.krsModalData.historyUrl, {
                                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            });
                            if (res.ok) {
                                const data = await res.json();
                                this.krsHistory = data.history || [];
                                const firstWithKrs = this.krsHistory.findIndex((item) => item.submitted);
                                this.selectedKrsIndex = firstWithKrs >= 0 ? firstWithKrs : 0;
                            }
                        } catch (e) {
                            console.error('Gagal memuat riwayat KRS:', e);
                        } finally {
                            this.krsLoading = false;
                        }
                    },
                    async syncStudentHistory() {
                        if (!this.krsModalData.syncUrl || this.krsSyncing) {
                            return;
                        }
                        this.krsSyncing = true;
                        this.krsFeedback = '';
                        this.krsFeedbackError = false;

                        try {
                            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                            const res = await fetch(this.krsModalData.syncUrl, {
                                method: 'POST',
                                headers: {
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': csrf,
                                    'X-Requested-With': 'XMLHttpRequest',
                                },
                            });
                            const data = await res.json();
                            if (!res.ok) {
                                this.krsFeedbackError = true;
                                this.krsFeedback = data.message || 'Gagal menarik riwayat KRS dari Neo Feeder.';
                                return;
                            }
                            this.krsHistory = data.history || [];
                            this.selectedKrsIndex = 0;
                            this.krsFeedback = data.message || 'Riwayat KRS berhasil disinkronkan.';
                            this.fetchStudents();
                        } catch (e) {
                            this.krsFeedbackError = true;
                            this.krsFeedback = 'Terjadi kesalahan jaringan saat menghubungi Neo Feeder.';
                        } finally {
                            this.krsSyncing = false;
                        }
                    },
                    hasActiveFilters() {
                        return (this.filters.search || '').trim() !== ''
                            || (this.filters.entry_year || '') !== ''
                            || (this.filters.status || '') !== ''
                            || (this.filters.lms_status || '') !== ''
                            || (this.filters.advisor_id || '') !== ''
                            || ((this.filters.period_id || '') !== '' && this.filters.period_id !== defaultPeriodId);
                    },
                    buildUrl() {
                        const params = new URLSearchParams();
                        if ((this.filters.search || '').trim() !== '') params.set('search', this.filters.search.trim());
                        if (this.filters.period_id) params.set('period_id', this.filters.period_id);
                        if (this.filters.entry_year) params.set('entry_year', this.filters.entry_year);
                        if (this.filters.status) params.set('status', this.filters.status);
                        if (this.filters.lms_status) params.set('lms_status', this.filters.lms_status);
                        if (this.filters.advisor_id) params.set('advisor_id', this.filters.advisor_id);

                        const qs = params.toString();
                        return qs ? `${this.baseUrl}?${qs}` : this.baseUrl;
                    },
                    async fetchStudents(customUrl = null) {
                        const targetUrl = customUrl || this.buildUrl();

                        if (this.abortController) {
                            this.abortController.abort();
                        }
                        this.abortController = new AbortController();
                        this.loading = true;

                        try {
                            const response = await fetch(targetUrl, {
                                headers: {
                                    'X-Live-Filter': '1',
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'Accept': 'application/json',
                                },
                                signal: this.abortController.signal,
                            });

                            if (!response.ok) {
                                return;
                            }

                            const data = await response.json();
                            if (this.$refs.tableContainer) {
                                this.$refs.tableContainer.innerHTML = data.html;
                            }
                            this.total = data.total ?? 0;
                            this.periodName = data.period_name ?? this.periodName;
                            if (data.stats) {
                                this.stats = data.stats;
                            }

                            window.history.replaceState({}, '', targetUrl);
                        } catch (error) {
                            if (error.name !== 'AbortError') {
                                console.error('Live search perwalian gagal:', error);
                            }
                        } finally {
                            this.loading = false;
                        }
                    },
                    resetFilters() {
                        this.filters.search = '';
                        this.filters.period_id = defaultPeriodId;
                        this.filters.entry_year = '';
                        this.filters.status = '';
                        this.filters.lms_status = '';
                        this.filters.advisor_id = '';
                        this.fetchStudents(this.baseUrl);
                    },
                    handleTableClick(event) {
                        const attBtn = event.target.closest('button[data-att-student]');
                        if (attBtn) {
                            event.preventDefault();
                            const sid = Number(attBtn.getAttribute('data-att-student'));
                            const st = attBtn.getAttribute('data-att-status');
                            if (sid && st) {
                                this.markAttendance([sid], st, '');
                            }
                            return;
                        }

                        const krsBtn = event.target.closest('button[data-krs-payload]');
                        if (krsBtn) {
                            event.preventDefault();
                            try {
                                const payload = JSON.parse(krsBtn.getAttribute('data-krs-payload'));
                                this.openKrsModal(payload);
                            } catch (e) {
                                console.error('Payload KRS tidak valid:', e);
                            }
                            return;
                        }

                        const reviewBtn = event.target.closest('button[data-review-payload]');
                        if (reviewBtn) {
                            event.preventDefault();
                            try {
                                const payload = JSON.parse(reviewBtn.getAttribute('data-review-payload'));
                                this.openReviewModal(payload);
                            } catch (e) {
                                console.error('Payload review tidak valid:', e);
                            }
                            return;
                        }

                        const pageLink = event.target.closest('[data-live-pagination] a[href]');
                        if (pageLink) {
                            event.preventDefault();
                            this.fetchStudents(pageLink.href);
                        }
                    },
                    openReviewModal(item) {
                        this.reviewAction = item.reviewUrl;
                        this.reviewData = {
                            studentName: item.studentName,
                            studentIdentifier: item.studentIdentifier,
                            sessionType: item.sessionType,
                            studyPlan: item.studyPlan,
                            studentNotes: item.studentNotes || '',
                            status: item.status || 'approved',
                            advisorNotes: item.advisorNotes || '',
                            krs: item.krs || { synced: false, submitted: false, totalSks: 0, courseCount: 0, ips: null, ipk: null, courses: [] },
                        };
                        this.reviewModalOpen = true;
                    },
                    handleTableChange(event) {
                        const selectAll = event.target.closest('input[data-select-all-students]');
                        if (selectAll) {
                            const boxes = this.$refs.tableContainer.querySelectorAll('input[data-student-checkbox]');
                            const next = [];
                            boxes.forEach((box) => {
                                box.checked = selectAll.checked;
                                if (selectAll.checked) {
                                    next.push(Number(box.value));
                                }
                            });
                            this.selectedIds = next;
                            return;
                        }

                        const box = event.target.closest('input[data-student-checkbox]');
                        if (box) {
                            const id = Number(box.value);
                            if (box.checked) {
                                if (!this.selectedIds.includes(id)) {
                                    this.selectedIds = [...this.selectedIds, id];
                                }
                            } else {
                                this.selectedIds = this.selectedIds.filter((item) => item !== id);
                            }
                        }
                    },
                    clearSelection() {
                        this.selectedIds = [];
                        this.bulkNotes = '';
                        if (this.$refs.tableContainer) {
                            this.$refs.tableContainer.querySelectorAll('input[data-student-checkbox], input[data-select-all-students]')
                                .forEach((el) => { el.checked = false; });
                        }
                    },
                    async markBulk(status) {
                        if (this.selectedIds.length === 0) return;
                        await this.markAttendance(this.selectedIds, status, this.bulkNotes);
                        this.clearSelection();
                    },
                    async markAttendance(studentIds, status, notes = '') {
                        if (this.attSaving) return;
                        this.attSaving = true;
                        this.attFeedback = '';
                        this.attFeedbackError = false;
                        try {
                            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                            const res = await fetch(@js(route('perwalian.attendance.mark')), {
                                method: 'POST',
                                headers: {
                                    'Accept': 'application/json',
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': csrf,
                                },
                                body: JSON.stringify({
                                    academic_period_id: this.filters.period_id || defaultPeriodId,
                                    student_ids: studentIds,
                                    status,
                                    notes,
                                }),
                            });
                            const data = await res.json().catch(() => ({}));
                            if (!res.ok) {
                                this.attFeedbackError = true;
                                this.attFeedback = data.message || 'Gagal menyimpan absensi.';
                                return;
                            }
                            this.attFeedback = data.message || 'Absensi berhasil disimpan.';
                            this.fetchStudents();
                        } catch (e) {
                            this.attFeedbackError = true;
                            this.attFeedback = 'Terjadi kesalahan jaringan saat menyimpan absensi.';
                        } finally {
                            this.attSaving = false;
                        }
                    },
                    async openQrModal() {
                        this.qrModalOpen = true;
                        if (this.qrSession.is_active && this.qrSession.status_url) {
                            await this.pollQrSession();
                            this.startQrPolling();
                        }
                    },
                    closeQrModal() {
                        this.qrModalOpen = false;
                        this.stopQrPolling();
                    },
                    startQrPolling() {
                        this.stopQrPolling();
                        this.qrPollTimer = setInterval(() => {
                            if (this.qrModalOpen && this.qrSession.is_active) {
                                this.pollQrSession();
                            }
                        }, 5000);
                    },
                    stopQrPolling() {
                        if (this.qrPollTimer) {
                            clearInterval(this.qrPollTimer);
                            this.qrPollTimer = null;
                        }
                    },
                    async startQrSession() {
                        if (this.qrLoading) return;
                        this.qrLoading = true;
                        try {
                            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                            const res = await fetch(@js(route('perwalian.attendance.session.open')), {
                                method: 'POST',
                                headers: {
                                    'Accept': 'application/json',
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': csrf,
                                },
                                body: JSON.stringify({
                                    academic_period_id: this.filters.period_id || defaultPeriodId,
                                    duration_minutes: Number(this.qrForm.duration_minutes || 60),
                                    default_notes: this.qrForm.default_notes || '',
                                }),
                            });
                            if (res.ok) {
                                this.qrSession = await res.json();
                                this.startQrPolling();
                            }
                        } finally {
                            this.qrLoading = false;
                        }
                    },
                    async pollQrSession() {
                        if (!this.qrSession.status_url) return;
                        try {
                            const res = await fetch(this.qrSession.status_url, {
                                headers: { 'Accept': 'application/json' },
                            });
                            if (res.ok) {
                                const data = await res.json();
                                this.qrSession = data;
                                if (!data.is_active) {
                                    this.stopQrPolling();
                                }
                            }
                        } catch (e) {}
                    },
                    async closeQrSession() {
                        if (!this.qrSession.close_url) return;
                        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                        await fetch(this.qrSession.close_url, {
                            method: 'POST',
                            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                        });
                        this.qrSession.is_active = false;
                        this.stopQrPolling();
                        this.fetchStudents();
                    },
                };
            }
        </script>
    @endpush
</x-app-layout>

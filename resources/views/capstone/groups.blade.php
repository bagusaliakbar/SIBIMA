@php
    $roleBadgeClasses = [
        \App\Models\CapstoneStudentPlot::SLOT_PROJECT_MANAGER => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
        \App\Models\CapstoneStudentPlot::SLOT_ANALYST => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60',
        \App\Models\CapstoneStudentPlot::SLOT_PROGRAMMER => 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60',
        \App\Models\CapstoneStudentPlot::SLOT_UIUX => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60',
        \App\Models\CapstoneStudentPlot::SLOT_ADDITIONAL => 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
    ];
    $groupNumbers = $groups->keys()->all();
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="w-full flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <x-breadcrumb :items="[
                    ['label' => 'Portal Modul', 'route' => route('portal.index')],
                    ['label' => 'Bimbingan Capstone Project', 'route' => $isMahasiswa ? route('capstone.role-interest.index') : route('capstone.index')],
                    ['label' => 'Kelompok Capstone', 'route' => null],
                ]" />
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                    Kelompok Capstone
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    @if($isMahasiswa)
                        Informasi kelompok Capstone Project dan anggota tim Anda yang telah diplot oleh Kaprodi.
                    @else
                        Daftar pembagian kelompok Capstone Project beserta peran masing-masing anggota yang telah diplot oleh Kaprodi.
                    @endif
                </p>
            </div>
        </div>
    </x-slot>

    <div x-data="{ viewMode: 'cards' }" class="w-full pb-12 space-y-6">
        {{-- Highlight Card for Mahasiswa (Hanya menampilkan kelompok sendiri) --}}
        @if($isMahasiswa)
            @if($periods->isNotEmpty())
                <form method="GET" action="{{ route('capstone.groups.index') }}" class="flex flex-wrap items-center justify-between gap-3 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl px-4 py-3 shadow-sm">
                    <div class="flex items-center gap-2">
                        <label for="student_group_period_id" class="text-xs font-semibold text-slate-600 dark:text-slate-300">Periode Akademik:</label>
                        <select
                            id="student_group_period_id"
                            name="period_id"
                            onchange="this.form.submit()"
                            class="h-10 min-w-[200px] pl-3.5 pr-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                        >
                            @foreach($periods as $p)
                                <option value="{{ $p->id }}" @selected((int) $selectedPeriodId === (int) $p->id)>
                                    {{ $p->name }}{{ $p->is_active ? ' (Aktif)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </form>
            @endif

            @if($myPlot)
                <section class="bg-white dark:bg-slate-900 border border-orange-200 dark:border-orange-800/60 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-5 py-4 bg-orange-50/70 dark:bg-orange-950/30 border-b border-orange-200/70 dark:border-orange-800/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span class="w-10 h-10 rounded-xl bg-orange-600 text-white flex items-center justify-center shrink-0 shadow-sm">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                            </span>
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">
                                        Kelompok Anda — Kelompok {{ $myPlot->group_number }}
                                    </h2>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $roleBadgeClasses[$myPlot->role_slot] ?? $roleBadgeClasses['additional'] }}">
                                        Peran Anda: {{ $myPlot->role_slot_label }}
                                    </span>
                                </div>
                                <p class="text-xs text-slate-600 dark:text-slate-300 mt-0.5">
                                    Periode {{ $selectedPeriod?->name ?? '-' }} &middot; {{ $myGroupPlots->count() }} anggota terdaftar.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="p-4 sm:p-5 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                        @foreach($myGroupPlots as $memberPlot)
                            @php
                                $isSelf = (int) $memberPlot->student_id === (int) $user->id;
                                $interest = $interestsByStudent->get($memberPlot->student_id);
                                $rawPhone = $interest?->whatsapp ?: $memberPlot->student?->phone_number;
                                $waNumber = $rawPhone ? \App\Helpers\PhoneHelper::formatForWhatsApp($rawPhone) : null;
                            @endphp
                            <div class="p-3.5 rounded-xl border {{ $isSelf ? 'border-orange-300 dark:border-orange-700 bg-orange-50/40 dark:bg-orange-950/20' : 'border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40' }} flex items-start justify-between gap-2.5">
                                <div class="min-w-0">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-semibold border {{ $roleBadgeClasses[$memberPlot->role_slot] ?? $roleBadgeClasses['additional'] }}">
                                        {{ $memberPlot->role_slot_label }}
                                    </span>
                                    <p class="text-xs font-bold text-slate-800 dark:text-slate-100 mt-1.5 break-words">
                                        {{ $memberPlot->student?->name ?? '-' }}
                                        @if($isSelf)
                                            <span class="text-[10px] font-semibold text-orange-600 dark:text-orange-400">(Anda)</span>
                                        @endif
                                    </p>
                                    <p class="text-[11px] font-mono text-slate-500 dark:text-slate-400">
                                        {{ $memberPlot->student?->identifier ?? '-' }}
                                    </p>
                                </div>

                                @if($waNumber && ! $isSelf)
                                    <a
                                        href="https://wa.me/{{ $waNumber }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        title="Hubungi via WhatsApp ({{ $rawPhone }})"
                                        aria-label="Hubungi {{ $memberPlot->student?->name ?? 'anggota' }} via WhatsApp"
                                        class="w-8 h-8 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/40 dark:hover:bg-emerald-900/50 dark:text-emerald-300 dark:border-emerald-800/60 flex items-center justify-center shrink-0 transition-colors"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" /></svg>
                                    </a>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </section>
            @else
                <section class="p-4 sm:p-5 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex items-start gap-3">
                        <span class="w-9 h-9 rounded-xl bg-amber-100 dark:bg-amber-900/60 text-amber-700 dark:text-amber-300 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        </span>
                        <div>
                            <p class="text-sm font-bold text-amber-900 dark:text-amber-200">Anda Belum Terplot ke Kelompok Capstone</p>
                            <p class="text-xs text-amber-800 dark:text-amber-300 mt-0.5">
                                @if($hasFilledInterest)
                                    Data survei minat peran Anda sudah tercatat. Silakan menunggu Kaprodi melakukan pembagian kelompok Capstone Project.
                                @else
                                    Anda belum terdaftar pada kelompok mana pun untuk periode ini. Pastikan Anda sudah mengisi formulir Minat Peran Mahasiswa.
                                @endif
                            </p>
                        </div>
                    </div>

                    @if(! $hasFilledInterest)
                        <a
                            href="{{ route('capstone.role-interest.index') }}"
                            class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center justify-center gap-1.5 shrink-0 transition-colors"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                            <span>Isi Minat Peran</span>
                        </a>
                    @endif
                </section>
            @endif
        @else
        {{-- KPI Cards (Dosen / Kaprodi / Admin) --}}
        <section class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Kelompok</p>
                    <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-1 tabular-nums">{{ $stats['total_groups'] }}</p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 text-slate-500 dark:text-slate-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" /></svg>
                </span>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Mahasiswa Terplot</p>
                    <p class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums">{{ $stats['total_students'] }}</p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                </span>
            </div>

            @if($isMahasiswa)
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Kelompok Anda</p>
                        <p class="text-2xl font-bold {{ $stats['my_group_number'] ? 'text-orange-600 dark:text-orange-400' : 'text-slate-400 dark:text-slate-500' }} mt-1 tabular-nums">
                            {{ $stats['my_group_number'] ? 'Kelompok ' . $stats['my_group_number'] : 'Belum Diplot' }}
                        </p>
                    </div>
                    <span class="w-10 h-10 rounded-xl bg-orange-50 dark:bg-orange-950/40 border border-orange-200 dark:border-orange-800/60 text-orange-600 dark:text-orange-400 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" /></svg>
                    </span>
                </div>
            @else
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Periode Aktif</p>
                        <p class="text-base sm:text-lg font-bold text-slate-800 dark:text-slate-100 mt-1.5 truncate">
                            {{ $selectedPeriod?->name ?? '-' }}
                        </p>
                    </div>
                    <span class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800/60 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                    </span>
                </div>
            @endif
        </section>

        {{-- 2-Tier Groups List Card --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            {{-- Tier 1 --}}
            <div class="p-4 sm:px-6 sm:py-4 flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Daftar Kelompok Capstone</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Menampilkan {{ $groups->count() }} kelompok yang telah diplot untuk periode {{ $selectedPeriod?->name ?? '-' }}.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <div class="inline-flex p-1 rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700" role="group" aria-label="Pilih tampilan">
                        <button
                            type="button"
                            @click="viewMode = 'cards'"
                            :class="viewMode === 'cards' ? 'bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 shadow-xs' : 'text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200'"
                            class="h-8 px-3 rounded-lg text-xs font-semibold inline-flex items-center gap-1.5 transition-colors cursor-pointer"
                        >
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" /></svg>
                            <span>Kartu</span>
                        </button>
                        <button
                            type="button"
                            @click="viewMode = 'matrix'"
                            :class="viewMode === 'matrix' ? 'bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 shadow-xs' : 'text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200'"
                            class="h-8 px-3 rounded-lg text-xs font-semibold inline-flex items-center gap-1.5 transition-colors cursor-pointer"
                        >
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" /></svg>
                            <span>Matriks</span>
                        </button>
                    </div>

                    @if($isManager)
                        <a
                            href="{{ route('capstone.student-plots.index', array_filter(['period_id' => $selectedPeriodId], fn ($v) => $v !== null)) }}"
                            class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 transition-colors"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                            <span>Kelola Plot</span>
                        </a>
                    @endif
                </div>
            </div>

            {{-- Tier 2 Toolbar --}}
            <form method="GET" action="{{ route('capstone.groups.index') }}" class="px-4 sm:px-6 py-3.5 border-t border-b border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40 flex flex-wrap items-center gap-2.5">
                <div class="relative w-full sm:w-64 lg:w-72">
                    <svg class="w-4 h-4 text-slate-400 pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                    <input
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Cari kelompok, nama, atau NPM..."
                        class="w-full h-10 pl-10 pr-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 placeholder:text-slate-400 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                    />
                    @if($search !== '')
                        <button
                            type="button"
                            onclick="this.previousElementSibling.value=''; this.form.submit();"
                            aria-label="Hapus pencarian"
                            class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    @endif
                </div>

                <select
                    name="period_id"
                    onchange="this.form.submit()"
                    class="w-full sm:w-auto min-w-[200px] h-10 pl-3.5 pr-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                >
                    @foreach($periods as $p)
                        <option value="{{ $p->id }}" @selected((int) $selectedPeriodId === (int) $p->id)>
                            {{ $p->name }}{{ $p->is_active ? ' (Aktif)' : '' }}
                        </option>
                    @endforeach
                </select>

                <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">
                    Filter
                </button>

                @if($search !== '')
                    <a href="{{ route('capstone.groups.index', array_filter(['period_id' => $selectedPeriodId], fn ($v) => $v !== null)) }}" class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center">
                        Reset
                    </a>
                @endif
            </form>

            @if($groups->isEmpty())
                <div class="px-6 py-14 text-center space-y-2">
                    <span class="w-12 h-12 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-400 dark:text-slate-500 inline-flex items-center justify-center mx-auto">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                    </span>
                    <p class="text-sm font-bold text-slate-700 dark:text-slate-200">
                        {{ $search !== '' ? 'Kelompok tidak ditemukan' : 'Belum ada kelompok Capstone yang diplot' }}
                    </p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 max-w-md mx-auto">
                        {{ $search !== '' ? 'Coba ubah kata kunci pencarian atau reset filter untuk melihat seluruh kelompok.' : 'Pembagian kelompok Capstone Project untuk periode ini akan ditampilkan di sini setelah diplot oleh Kaprodi.' }}
                    </p>
                </div>
            @else
                {{-- Cards View --}}
                <div x-show="viewMode === 'cards'" class="p-4 sm:p-6 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                    @foreach($groups as $groupNumber => $groupPlots)
                        @php $isMyGroup = $myPlot && (int) $myPlot->group_number === (int) $groupNumber; @endphp
                        <article class="rounded-2xl border {{ $isMyGroup ? 'border-orange-300 dark:border-orange-700 ring-2 ring-orange-500/15' : 'border-slate-200 dark:border-slate-800' }} bg-white dark:bg-slate-900 overflow-hidden flex flex-col">
                            <div class="px-4 py-3 {{ $isMyGroup ? 'bg-orange-50/70 dark:bg-orange-950/30 border-b border-orange-200/70 dark:border-orange-800/50' : 'bg-slate-50/70 dark:bg-slate-800/50 border-b border-slate-100 dark:border-slate-800' }} flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2 min-w-0">
                                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">
                                        Kelompok {{ $groupNumber }}
                                    </h3>
                                    @if($isMyGroup)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-orange-600 text-white">
                                            Kelompok Anda
                                        </span>
                                    @endif
                                </div>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 tabular-nums shrink-0">
                                    {{ $groupPlots->count() }} anggota
                                </span>
                            </div>

                            <ul class="divide-y divide-slate-100 dark:divide-slate-800 flex-1">
                                @foreach($groupPlots as $plot)
                                    @php
                                        $isSelf = (int) $plot->student_id === (int) $user->id;
                                        $interest = $interestsByStudent->get($plot->student_id);
                                        $rawPhone = $interest?->whatsapp ?: $plot->student?->phone_number;
                                        $waNumber = $rawPhone ? \App\Helpers\PhoneHelper::formatForWhatsApp($rawPhone) : null;
                                    @endphp
                                    <li class="px-4 py-3 flex items-center justify-between gap-3 {{ $isSelf ? 'bg-orange-50/30 dark:bg-orange-950/15' : '' }}">
                                        <div class="min-w-0">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-semibold border {{ $roleBadgeClasses[$plot->role_slot] ?? $roleBadgeClasses['additional'] }}">
                                                {{ $plot->role_slot_label }}
                                            </span>
                                            <p class="text-xs font-bold text-slate-800 dark:text-slate-100 mt-1 break-words">
                                                {{ $plot->student?->name ?? '-' }}
                                                @if($isSelf)
                                                    <span class="text-[10px] font-semibold text-orange-600 dark:text-orange-400">(Anda)</span>
                                                @endif
                                            </p>
                                            <p class="text-[11px] font-mono text-slate-500 dark:text-slate-400">
                                                {{ $plot->student?->identifier ?? '-' }}
                                            </p>
                                        </div>

                                        @if($waNumber && ! $isSelf)
                                            <a
                                                href="https://wa.me/{{ $waNumber }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                title="Hubungi via WhatsApp ({{ $rawPhone }})"
                                                aria-label="Hubungi {{ $plot->student?->name ?? 'mahasiswa' }} via WhatsApp"
                                                class="w-8 h-8 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/40 dark:hover:bg-emerald-900/50 dark:text-emerald-300 dark:border-emerald-800/60 flex items-center justify-center shrink-0 transition-colors"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" /></svg>
                                            </a>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </article>
                    @endforeach
                </div>

                {{-- Matrix View (Read-only) --}}
                <div x-show="viewMode === 'matrix'" x-cloak class="overflow-x-auto">
                    <table class="min-w-full border-collapse text-left text-xs">
                        <thead>
                            <tr class="bg-slate-50/90 dark:bg-slate-800/70">
                                <th class="sticky left-0 z-20 min-w-[200px] w-[200px] px-4 py-3.5 border-b border-r border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    Peran / Posisi
                                </th>
                                @foreach($groupNumbers as $g)
                                    @php $isMyGroup = $myPlot && (int) $myPlot->group_number === (int) $g; @endphp
                                    <th class="min-w-[200px] px-3.5 py-3 border-b border-r last:border-r-0 border-slate-200 dark:border-slate-700 text-center {{ $isMyGroup ? 'bg-orange-50/70 dark:bg-orange-950/30' : '' }}">
                                        <span class="text-xs font-bold text-slate-800 dark:text-slate-100">Kelompok {{ $g }}</span>
                                        @if($isMyGroup)
                                            <span class="ml-1 inline-flex items-center px-1.5 py-0.5 rounded-full text-[9px] font-bold bg-orange-600 text-white">Anda</span>
                                        @endif
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                            @foreach($roleSlots as $slotKey => $slotLabel)
                                @php $isAdditional = $slotKey === \App\Models\CapstoneStudentPlot::SLOT_ADDITIONAL; @endphp
                                <tr class="{{ $isAdditional ? 'bg-slate-50/40 dark:bg-slate-800/20' : 'bg-white dark:bg-slate-900' }}">
                                    <th scope="row" class="sticky left-0 z-10 px-4 py-3.5 border-r border-slate-200 dark:border-slate-700 {{ $isAdditional ? 'bg-slate-50 dark:bg-slate-800/80' : 'bg-white dark:bg-slate-900' }}">
                                        <p class="text-xs font-bold {{ $isAdditional ? 'text-slate-500 dark:text-slate-400' : 'text-slate-800 dark:text-slate-100' }}">
                                            {{ $slotLabel }}
                                        </p>
                                    </th>
                                    @foreach($groupNumbers as $g)
                                        @php
                                            $plot = $matrix[$g][$slotKey] ?? null;
                                            $isSelf = $plot && (int) $plot->student_id === (int) $user->id;
                                        @endphp
                                        <td class="p-3 border-r last:border-r-0 border-slate-200 dark:border-slate-800 align-middle {{ $isSelf ? 'bg-orange-50/50 dark:bg-orange-950/20' : '' }}">
                                            @if($plot)
                                                <p class="font-bold text-slate-800 dark:text-slate-100 leading-snug">
                                                    {{ $plot->student?->name ?? '-' }}
                                                    @if($isSelf)
                                                        <span class="text-[10px] font-semibold text-orange-600 dark:text-orange-400">(Anda)</span>
                                                    @endif
                                                </p>
                                                <p class="text-[11px] font-mono text-slate-500 dark:text-slate-400 mt-0.5">
                                                    {{ $plot->student?->identifier ?? '-' }}
                                                </p>
                                            @else
                                                <span class="text-slate-300 dark:text-slate-600">-</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
        @endif
    </div>
</x-app-layout>

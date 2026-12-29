<x-app-layout>
    <x-slot name="header">
        <div class="w-full">
            <x-breadcrumb :items="[
                ['label' => 'Sistem & Konfigurasi', 'route' => null],
                ['label' => 'Periode Akademik', 'route' => null],
            ]" />
            <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                Master Periode Akademik
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                Kelola tahun akademik dan semester aktif global beserta override opsional per modul (Perwalian, Capstone, MBKM, Tracer Study).
            </p>
        </div>
    </x-slot>

    <div
        x-data="academicPeriodsPage()"
        class="w-full space-y-6"
    >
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

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 space-y-1">
                <p class="text-xs font-bold text-rose-800 dark:text-rose-200">Periksa input periode akademik:</p>
                <ul class="list-disc list-inside text-xs text-rose-700 dark:text-rose-300 space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Active Period Banner --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-6 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $activePeriod ? 'bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $activePeriod ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                        {{ $activePeriod ? 'Periode Aktif Global (Default)' : 'Belum Ada Periode Aktif' }}
                    </span>
                    @if($activePeriod)
                        <span class="text-xs font-mono font-semibold text-slate-500 dark:text-slate-400">Kode: {{ $activePeriod->code }}</span>
                    @endif
                </div>
                <h2 class="text-base sm:text-lg font-bold text-slate-800 dark:text-slate-100">
                    {{ $activePeriod ? $activePeriod->name : 'Silakan tambahkan atau aktifkan periode akademik berjalan' }}
                </h2>
                @if($activePeriod)
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Tahun Akademik {{ $activePeriod->academic_year }} &middot; Semester {{ $activePeriod->semester_label }}
                        &middot; {{ $activePeriod->start_date->locale('id')->translatedFormat('d M Y') }} s.d. {{ $activePeriod->end_date->locale('id')->translatedFormat('d M Y') }}
                    </p>
                    <p class="text-xs text-slate-600 dark:text-slate-300">
                        Jadwal Perwalian:
                        @if($activePeriod->hasAdvisingSchedule())
                            <span class="font-semibold">{{ $activePeriod->advising_start_date->locale('id')->translatedFormat('d M Y') }} s.d. {{ $activePeriod->advising_end_date->locale('id')->translatedFormat('d M Y') }}</span>
                            <span class="ml-1 inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $activePeriod->isAdvisingOpen() ? 'bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60' }}">{{ $activePeriod->advising_schedule_label }}</span>
                        @else
                            <span class="font-semibold text-amber-700 dark:text-amber-300">Belum Ditetapkan Kaprodi</span>
                        @endif
                    </p>
                @endif
            </div>

            <button
                type="button"
                @click="openCreate()"
                class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-2 transition-colors cursor-pointer shrink-0"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" /></svg>
                Tambah Periode
            </button>
        </section>

        {{-- Per-Module Active Period Overrides --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="p-4 sm:px-6 sm:py-4 border-b border-slate-200 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Periode Aktif per Modul (Override Opsional)</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Secara default semua modul mengikuti periode global. Pilih semester berbeda hanya jika sebuah modul perlu berjalan lebih awal atau lebih lambat saat transisi semester.
                    </p>
                </div>
                @php
                    $activeOverrideCount = collect($moduleOverrides ?? [])->filter()->count();
                @endphp
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border shrink-0 {{ $activeOverrideCount > 0 ? 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60' : 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700' }}">
                    {{ $activeOverrideCount > 0 ? $activeOverrideCount . ' override aktif' : 'Semua Ikuti Global' }}
                </span>
            </div>

            <form action="{{ route('admin.academic-periods.module-overrides') }}" method="POST">
                @csrf
                @method('PUT')

                <div class="p-4 sm:p-6 grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach(($moduleConfigs ?? []) as $moduleKey => $meta)
                        @php
                            $overrideId = ($moduleOverrides ?? [])[$moduleKey] ?? null;
                            $effectivePeriod = ($effectivePeriods ?? [])[$moduleKey] ?? $activePeriod;
                            $isOverridden = $overrideId !== null && $effectivePeriod && $effectivePeriod->id === $overrideId && (! $activePeriod || $overrideId !== $activePeriod->id);
                        @endphp
                        <div class="p-4 rounded-xl bg-slate-50/60 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ $meta['name'] }}</h3>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 leading-relaxed">{{ $meta['description'] }}</p>
                                </div>
                                @if($isOverridden)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60 shrink-0">
                                        Override Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600 border border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700 shrink-0">
                                        Ikuti Global
                                    </span>
                                @endif
                            </div>

                            <div class="space-y-1">
                                <label for="override_{{ $moduleKey }}" class="sr-only">Periode aktif untuk {{ $meta['name'] }}</label>
                                <select
                                    id="override_{{ $moduleKey }}"
                                    name="overrides[{{ $moduleKey }}]"
                                    class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                                >
                                    <option value="" @selected(!$isOverridden)>
                                        Ikuti Global {{ $activePeriod ? '(' . $activePeriod->name . ')' : '' }}
                                    </option>
                                    @foreach(($allPeriods ?? collect()) as $optPeriod)
                                        <option value="{{ $optPeriod->id }}" @selected($overrideId === $optPeriod->id && $isOverridden)>
                                            {{ $optPeriod->name }} ({{ $optPeriod->code }}){{ $optPeriod->is_active ? ' — Global' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                    Berjalan saat ini: <strong class="text-slate-700 dark:text-slate-200">{{ $effectivePeriod?->name ?? 'Belum ada' }}</strong>
                                </p>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="px-4 sm:px-6 py-3.5 bg-slate-50/60 dark:bg-slate-800/40 border-t border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-end gap-2.5">
                    @if($activeOverrideCount > 0)
                        <button
                            type="submit"
                            name="reset_all"
                            value="1"
                            class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold transition-colors cursor-pointer"
                        >
                            Reset Semua ke Global
                        </button>
                    @endif
                    <button
                        type="submit"
                        class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 text-white text-xs font-semibold shadow-sm transition-colors cursor-pointer"
                    >
                        Simpan Pengaturan Modul
                    </button>
                </div>
            </form>
        </section>

        {{-- Periods Table Card --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="p-4 sm:px-6 sm:py-4 border-b border-slate-200 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Daftar Periode Akademik</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Hanya satu periode yang aktif pada satu waktu sebagai semester berjalan.</p>
                </div>
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 tabular-nums">Total: {{ $periods->total() }} periode</span>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-left">
                    <thead class="bg-slate-50/70 dark:bg-slate-800/50">
                        <tr>
                            <th class="px-4 sm:px-6 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Kode &amp; Nama Periode</th>
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Tahun &amp; Semester</th>
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Rentang &amp; Jadwal Perwalian</th>
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Status</th>
                            <th class="px-4 sm:px-6 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($periods as $period)
                            <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/30 transition-colors">
                                <td class="px-4 sm:px-6 py-3.5">
                                    <div class="flex items-center gap-2.5">
                                        <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-mono text-xs font-bold text-slate-700 dark:text-slate-200">
                                            {{ $period->code }}
                                        </span>
                                        <span class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ $period->name }}</span>
                                    </div>
                                    @if($period->notes)
                                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 line-clamp-1">{{ $period->notes }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-xs text-slate-700 dark:text-slate-200 font-medium whitespace-nowrap">
                                    {{ $period->academic_year }} &middot; {{ $period->semester_label }}
                                </td>
                                <td class="px-4 py-3.5 text-xs text-slate-600 dark:text-slate-300 whitespace-nowrap tabular-nums">
                                    <div>
                                        {{ $period->start_date->locale('id')->translatedFormat('d M Y') }}
                                        &ndash;
                                        {{ $period->end_date->locale('id')->translatedFormat('d M Y') }}
                                    </div>
                                    <div class="text-[11px] mt-0.5 {{ $period->hasAdvisingSchedule() ? 'text-slate-500 dark:text-slate-400' : 'text-amber-700 dark:text-amber-300' }}">
                                        @if($period->hasAdvisingSchedule())
                                            Perwalian: {{ $period->advising_start_date->locale('id')->translatedFormat('d M Y') }} &ndash; {{ $period->advising_end_date->locale('id')->translatedFormat('d M Y') }}
                                        @else
                                            Jadwal perwalian belum diatur
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    @php
                                        $periodOverrideLabels = \App\Models\AcademicPeriod::overrideModuleLabelsFor((int) $period->id);
                                    @endphp
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        @if($period->is_active)
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                Aktif Global
                                            </span>
                                        @elseif(empty($periodOverrideLabels))
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700">
                                                Nonaktif
                                            </span>
                                        @endif

                                        @foreach($periodOverrideLabels as $overrideLabel)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">
                                                Override: {{ $overrideLabel }}
                                            </span>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="px-4 sm:px-6 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        @if(!$period->is_active)
                                            <form action="{{ route('admin.academic-periods.activate', $period) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="h-8 px-3 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:hover:bg-emerald-900/50 dark:text-emerald-300 dark:border-emerald-800/60 text-xs font-semibold transition-colors cursor-pointer">
                                                    Aktifkan
                                                </button>
                                            </form>
                                        @endif

                                        <button
                                            type="button"
                                            @click="openEdit(@js([
                                                'id' => $period->id,
                                                'code' => $period->code,
                                                'name' => $period->name,
                                                'academic_year' => $period->academic_year,
                                                'semester' => $period->semester,
                                                'start_date' => $period->start_date->format('Y-m-d'),
                                                'end_date' => $period->end_date->format('Y-m-d'),
                                                'advising_start_date' => $period->advising_start_date?->format('Y-m-d') ?? '',
                                                'advising_end_date' => $period->advising_end_date?->format('Y-m-d') ?? '',
                                                'advising_notes' => $period->advising_notes ?? '',
                                                'notes' => $period->notes ?? '',
                                                'updateUrl' => route('admin.academic-periods.update', $period),
                                            ]))"
                                            class="h-8 px-2.5 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold transition-colors cursor-pointer"
                                            title="Edit Periode"
                                        >
                                            Edit
                                        </button>

                                        @if(!$period->is_active)
                                            <form
                                                action="{{ route('admin.academic-periods.destroy', $period) }}"
                                                method="POST"
                                                data-confirm="Hapus periode akademik {{ $period->name }}?"
                                                data-confirm-title="Hapus Periode Akademik"
                                                data-confirm-type="danger"
                                                data-confirm-button="Ya, Hapus"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="h-8 px-2.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 dark:text-rose-300 dark:border-rose-800/60 text-xs font-semibold transition-colors cursor-pointer">
                                                    Hapus
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center">
                                    <p class="text-sm font-bold text-slate-800 dark:text-slate-100">Belum Ada Periode Akademik</p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Tambahkan periode semester pertama (misal: 20261 &middot; 2026/2027 Ganjil).</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($periods->hasPages())
                <div class="px-4 sm:px-6 py-3 border-t border-slate-200 dark:border-slate-800">
                    {{ $periods->links() }}
                </div>
            @endif
        </section>

        {{-- Modal Create / Edit Periode --}}
        <div
            x-show="modalOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs"
            role="dialog"
            aria-modal="true"
            aria-labelledby="academic-period-modal-title"
        >
            <div @click.away="modalOpen = false" class="w-full max-w-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                    <h3 id="academic-period-modal-title" class="text-base font-bold text-slate-800 dark:text-slate-100" x-text="isEditing ? 'Edit Periode Akademik' : 'Tambah Periode Akademik'"></h3>
                    <button type="button" @click="modalOpen = false" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <form :action="formAction" method="POST" class="p-5 space-y-4">
                    @csrf
                    <template x-if="isEditing">
                        <input type="hidden" name="_method" value="PUT">
                    </template>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Kode Periode</label>
                            <input type="text" name="code" x-model="form.code" placeholder="20261" required class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-orange-500/40" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Tahun Akademik</label>
                            <input type="text" name="academic_year" x-model="form.academic_year" placeholder="2026/2027" required class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-orange-500/40" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Nama Tampilan</label>
                            <input type="text" name="name" x-model="form.name" placeholder="2026/2027 Ganjil" required class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-orange-500/40" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Semester</label>
                            <select name="semester" x-model="form.semester" required class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-orange-500/40">
                                <option value="ganjil">Ganjil</option>
                                <option value="genap">Genap</option>
                                <option value="pendek">Semester Pendek</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Tanggal Mulai</label>
                            <input type="date" name="start_date" x-model="form.start_date" required class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-orange-500/40" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Tanggal Selesai</label>
                            <input type="date" name="end_date" x-model="form.end_date" required class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-orange-500/40" />
                        </div>
                    </div>

                    <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/80 space-y-3">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">Jadwal Perwalian Akademik (Kaprodi)</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Mulai Perwalian</label>
                                <input type="date" name="advising_start_date" x-model="form.advising_start_date" class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-orange-500/40" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Batas Akhir Perwalian</label>
                                <input type="date" name="advising_end_date" x-model="form.advising_end_date" class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-orange-500/40" />
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Info Jadwal Perwalian (Opsional)</label>
                            <input type="text" name="advising_notes" x-model="form.advising_notes" placeholder="Contoh: Wajib sebelum pengisian KRS SIAKAD bersama Dosen PA masing-masing." class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-orange-500/40" />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Catatan Periode (Opsional)</label>
                        <textarea name="notes" x-model="form.notes" rows="2" placeholder="Catatan kalender akademik umum..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-orange-500/40"></textarea>
                    </div>

                    <template x-if="!isEditing">
                        <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-200 cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" class="rounded border-slate-300 text-orange-600 focus:ring-orange-500" />
                            <span>Langsung aktifkan sebagai periode berjalan</span>
                        </label>
                    </template>

                    <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-2">
                        <button type="button" @click="modalOpen = false" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer" x-text="isEditing ? 'Simpan Perubahan' : 'Simpan Periode'"></button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            function academicPeriodsPage() {
                return {
                    modalOpen: false,
                    isEditing: false,
                    formAction: @js(route('admin.academic-periods.store')),
                    form: {
                        code: '',
                        name: '',
                        academic_year: '',
                        semester: 'ganjil',
                        start_date: '',
                        end_date: '',
                        advising_start_date: '',
                        advising_end_date: '',
                        advising_notes: '',
                        notes: '',
                    },
                    openCreate() {
                        this.isEditing = false;
                        this.formAction = @js(route('admin.academic-periods.store'));
                        this.form = {
                            code: '',
                            name: '',
                            academic_year: '',
                            semester: 'ganjil',
                            start_date: '',
                            end_date: '',
                            advising_start_date: '',
                            advising_end_date: '',
                            advising_notes: '',
                            notes: '',
                        };
                        this.modalOpen = true;
                    },
                    openEdit(item) {
                        this.isEditing = true;
                        this.formAction = item.updateUrl;
                        this.form = {
                            code: item.code,
                            name: item.name,
                            academic_year: item.academic_year,
                            semester: item.semester,
                            start_date: item.start_date,
                            end_date: item.end_date,
                            advising_start_date: item.advising_start_date || '',
                            advising_end_date: item.advising_end_date || '',
                            advising_notes: item.advising_notes || '',
                            notes: item.notes || '',
                        };
                        this.modalOpen = true;
                    },
                };
            }
        </script>
    @endpush
</x-app-layout>

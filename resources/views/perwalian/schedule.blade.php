<x-app-layout>
    <x-slot name="header">
        <div class="w-full flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <x-breadcrumb :items="[
                    ['label' => 'Portal Modul', 'route' => route('portal.index')],
                    ['label' => 'Perwalian Akademik', 'route' => route('perwalian.index')],
                    ['label' => 'Jadwal Perwalian', 'route' => null],
                ]" />
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                    Jadwal Perwalian Akademik
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    Atur rentang tanggal pelaksanaan perwalian wajib mahasiswa pada setiap periode akademik.
                </p>
            </div>
        </div>
    </x-slot>

    <div
        x-data="{
            editModalOpen: false,
            modalPeriod: { id: '', name: '', start_date: '', end_date: '', notes: '' },
            openEditModal(item) {
                this.modalPeriod = {
                    id: item.id,
                    name: item.name,
                    start_date: item.start_date || '',
                    end_date: item.end_date || '',
                    notes: item.notes || '',
                };
                this.editModalOpen = true;
            }
        }"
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

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 space-y-1">
                <p class="text-xs font-bold text-rose-800 dark:text-rose-200">Periksa input jadwal perwalian:</p>
                <ul class="list-disc list-inside text-xs text-rose-700 dark:text-rose-300 space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Active Period Highlight Card --}}
        @if($activePeriod)
            @php
                $activeStatus = $activePeriod->advising_schedule_status;
                $activeBadgeClass = match ($activeStatus) {
                    'open' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60',
                    'upcoming' => 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60',
                    'closed' => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60',
                    default => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
                };
            @endphp
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-5 py-4 sm:px-6 border-b border-slate-200/80 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">
                                Jadwal Periode Aktif: {{ $activePeriod->name }}
                            </h2>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $activeBadgeClass }}">
                                {{ $activePeriod->advising_schedule_label }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            Mahasiswa hanya dapat mengajukan perwalian wajib (1x per semester) selama rentang tanggal yang dibuka.
                        </p>
                    </div>
                </div>

                <form action="{{ route('perwalian.schedule.update') }}" method="POST" class="p-5 sm:p-6 space-y-4">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="academic_period_id" value="{{ $activePeriod->id }}">

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        <div>
                            <label for="active_advising_start_date" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Tanggal Mulai Perwalian</label>
                            <input
                                id="active_advising_start_date"
                                type="date"
                                name="advising_start_date"
                                value="{{ old('advising_start_date', $activePeriod->advising_start_date?->format('Y-m-d')) }}"
                                class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                            />
                        </div>
                        <div>
                            <label for="active_advising_end_date" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Batas Akhir Perwalian</label>
                            <input
                                id="active_advising_end_date"
                                type="date"
                                name="advising_end_date"
                                value="{{ old('advising_end_date', $activePeriod->advising_end_date?->format('Y-m-d')) }}"
                                class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                            />
                        </div>
                        <div class="sm:col-span-2 lg:col-span-1">
                            <label for="active_advising_notes" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Catatan / Pengumuman Jadwal</label>
                            <input
                                id="active_advising_notes"
                                type="text"
                                name="advising_notes"
                                value="{{ old('advising_notes', $activePeriod->advising_notes) }}"
                                placeholder="Misal: Wajib dilaksanakan sebelum pengisian KRS SIAKAD."
                                class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                            />
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">
                            Konsultasi insidental tetap dapat diajukan mahasiswa kapan saja di luar jadwal wajib.
                        </p>
                        <div class="flex items-center gap-2">
                            @if($activePeriod->hasAdvisingSchedule())
                                <button
                                    type="button"
                                    onclick="document.getElementById('resetActiveScheduleForm').submit();"
                                    class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer"
                                >
                                    Kosongkan Jadwal
                                </button>
                            @endif
                            <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                Simpan Jadwal Aktif
                            </button>
                        </div>
                    </div>
                </form>

                @if($activePeriod->hasAdvisingSchedule())
                    <form id="resetActiveScheduleForm" action="{{ route('perwalian.schedule.update') }}" method="POST" class="hidden">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="academic_period_id" value="{{ $activePeriod->id }}">
                        <input type="hidden" name="advising_start_date" value="">
                        <input type="hidden" name="advising_end_date" value="">
                        <input type="hidden" name="advising_notes" value="">
                    </form>
                @endif
            </section>
        @endif

        {{-- All Periods Schedule Table --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-5 py-4 sm:px-6 border-b border-slate-200/80 dark:border-slate-800 flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Daftar Jadwal per Periode Akademik</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Kelola histori dan jadwal perwalian untuk seluruh periode akademik.</p>
                </div>
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">{{ $periods->count() }} periode</span>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-left text-xs">
                    <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                        <tr>
                            <th class="px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Periode Akademik</th>
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Rentang Jadwal</th>
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Status</th>
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Progres Wajib</th>
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Catatan</th>
                            <th class="px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($periods as $period)
                            @php
                                $status = $period->advising_schedule_status;
                                $badgeClass = match ($status) {
                                    'open' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60',
                                    'upcoming' => 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60',
                                    'closed' => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60',
                                    default => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
                                };
                                $counts = $sessionCounts->get($period->id, ['total' => 0, 'approved' => 0]);
                            @endphp
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/20">
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-slate-800 dark:text-slate-100">{{ $period->name }}</span>
                                        @if($period->is_active)
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">Aktif</span>
                                        @endif
                                    </div>
                                    <span class="text-[11px] font-mono text-slate-500 dark:text-slate-400">Kode: {{ $period->code }}</span>
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap text-slate-700 dark:text-slate-200">
                                    @if($period->hasAdvisingSchedule())
                                        {{ $period->advising_start_date->locale('id')->translatedFormat('d M Y') }}
                                        &ndash;
                                        {{ $period->advising_end_date->locale('id')->translatedFormat('d M Y') }}
                                    @else
                                        <span class="text-slate-400 dark:text-slate-500">Belum ditetapkan</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $badgeClass }}">
                                        {{ $period->advising_schedule_label }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap text-slate-700 dark:text-slate-200 tabular-nums">
                                    <strong>{{ $counts['approved'] }}</strong>/{{ $counts['total'] }} ACC
                                </td>
                                <td class="px-4 py-3.5 text-slate-600 dark:text-slate-300 max-w-xs truncate">
                                    {{ $period->advising_notes ?: '-' }}
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <button
                                        type="button"
                                        @click="openEditModal(@js([
                                            'id' => $period->id,
                                            'name' => $period->name,
                                            'start_date' => $period->advising_start_date?->format('Y-m-d'),
                                            'end_date' => $period->advising_end_date?->format('Y-m-d'),
                                            'notes' => $period->advising_notes,
                                        ]))"
                                        class="h-8 px-3 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer"
                                    >
                                        Atur Jadwal
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-8 text-center text-xs text-slate-500 dark:text-slate-400">
                                    Belum ada periode akademik. Silakan tambahkan periode pada menu Periode Akademik.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Edit Modal for Any Period --}}
        <div x-show="editModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs" role="dialog" aria-modal="true">
            <div @click.away="editModalOpen = false" class="w-full max-w-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Atur Jadwal Perwalian</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400" x-text="modalPeriod.name"></p>
                    </div>
                    <button type="button" @click="editModalOpen = false" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <form action="{{ route('perwalian.schedule.update') }}" method="POST" class="p-5 space-y-4">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="academic_period_id" :value="modalPeriod.id">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Tanggal Mulai Perwalian</label>
                            <input type="date" name="advising_start_date" x-model="modalPeriod.start_date" class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Batas Akhir Perwalian</label>
                            <input type="date" name="advising_end_date" x-model="modalPeriod.end_date" class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100" />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Catatan / Pengumuman Jadwal</label>
                        <textarea name="advising_notes" x-model="modalPeriod.notes" rows="2" placeholder="Misal: Perwalian wajib dilaksanakan sebelum pengisian KRS di SIAKAD." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100"></textarea>
                    </div>

                    <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-2">
                        <button type="button" @click="editModalOpen = false" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                        <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">Simpan Jadwal</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>

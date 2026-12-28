<x-app-layout>
    <x-slot name="header">
        <div class="w-full flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <x-breadcrumb :items="[
                    ['label' => 'Portal Modul', 'route' => route('portal.index')],
                    ['label' => 'Bimbingan Capstone Project', 'route' => route('capstone.index')],
                    ['label' => 'Jadwal Presentasi', 'route' => null],
                ]" />
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight mt-1">
                    Jadwal Presentasi Capstone
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    @if($isMahasiswa)
                        Pantau jadwal presentasi UTS (50%) dan UAS (100%) kelompok Anda serta unduh Berita Acara presentasi.
                    @else
                        Kelola jadwal presentasi UTS (50%) &amp; UAS (100%) per kelompok lengkap dengan 3 dosen penguji dan cetak Berita Acara PDF.
                    @endif
                </p>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6 pb-12">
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
                <p class="text-xs font-bold text-rose-800 dark:text-rose-200">Mohon periksa kembali isian:</p>
                <ul class="list-disc list-inside text-xs text-rose-700 dark:text-rose-300 space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- KPI Cards --}}
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Jadwal</p>
                <p class="text-2xl font-extrabold text-slate-800 dark:text-slate-100 mt-1 tabular-nums">{{ $stats['total'] }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-medium text-blue-700 dark:text-blue-400">Presentasi UTS (50%)</p>
                <p class="text-2xl font-extrabold text-blue-600 dark:text-blue-400 mt-1 tabular-nums">{{ $stats['uts'] }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-medium text-orange-700 dark:text-orange-400">Presentasi UAS (100%)</p>
                <p class="text-2xl font-extrabold text-orange-600 dark:text-orange-400 mt-1 tabular-nums">{{ $stats['uas'] }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-medium text-emerald-700 dark:text-emerald-400">Selesai Dilaksanakan</p>
                <p class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums">{{ $stats['completed'] }}</p>
            </div>
        </section>

        {{-- Form Tambah / Perbarui Jadwal (Dosen terplot & Kaprodi/Admin) --}}
        @if($canManage)
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
                <div class="pb-3 border-b border-slate-100 dark:border-slate-800">
                    <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Atur Jadwal Presentasi Kelompok</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Jika jadwal untuk kelompok &amp; tahap yang sama sudah ada, data akan otomatis diperbarui.</p>
                </div>

                <form method="POST" action="{{ route('capstone.presentations.store') }}" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-3.5 items-end">
                    @csrf
                    <input type="hidden" name="redirect_stage" value="{{ $stageFilter }}">

                    <div class="lg:col-span-4">
                        <label for="capstone_project_id" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Kelompok Proyek <span class="text-rose-600">*</span></label>
                        <select id="capstone_project_id" name="capstone_project_id" required
                                class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100">
                            <option value="">-- Pilih Kelompok --</option>
                            @foreach($projects as $pOpt)
                                <option value="{{ $pOpt->id }}" @selected((int) old('capstone_project_id') === (int) $pOpt->id)>
                                    {{ $pOpt->team_name }} — {{ \Illuminate\Support\Str::limit($pOpt->title, 45) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="lg:col-span-2">
                        <label for="stage" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Tahap <span class="text-rose-600">*</span></label>
                        <select id="stage" name="stage" required
                                class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100">
                            <option value="uts" @selected(old('stage') === 'uts')>UTS (50%)</option>
                            <option value="uas" @selected(old('stage') === 'uas')>UAS (100%)</option>
                        </select>
                    </div>

                    <div class="lg:col-span-2">
                        <label for="scheduled_date" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Tanggal <span class="text-rose-600">*</span></label>
                        <input id="scheduled_date" type="date" name="scheduled_date" value="{{ old('scheduled_date') }}" required
                               class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100">
                    </div>

                    <div class="lg:col-span-2">
                        <label for="start_time" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Jam Mulai <span class="text-rose-600">*</span></label>
                        <input id="start_time" type="time" name="start_time" value="{{ old('start_time', '09:00') }}" required
                               class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100">
                    </div>

                    <div class="lg:col-span-2">
                        <label for="end_time" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Jam Selesai</label>
                        <input id="end_time" type="time" name="end_time" value="{{ old('end_time', '10:00') }}"
                               class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100">
                    </div>

                    <div class="lg:col-span-2">
                        <label for="mode" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Pelaksanaan</label>
                        <select id="mode" name="mode"
                                class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100">
                            @foreach(\App\Models\CapstonePresentation::MODES as $mKey => $mLbl)
                                <option value="{{ $mKey }}" @selected(old('mode', 'offline') === $mKey)>{{ $mLbl }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="lg:col-span-4">
                        <label for="location" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Ruang / Tautan Online</label>
                        <input id="location" type="text" name="location" value="{{ old('location') }}" placeholder="Contoh: Lab Komputer 1 atau https://meet.google.com/..."
                               class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100">
                    </div>

                    <div class="lg:col-span-2">
                        <label for="status" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Status</label>
                        <select id="status" name="status"
                                class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100">
                            @foreach(\App\Models\CapstonePresentation::STATUSES as $sKey => $sLbl)
                                <option value="{{ $sKey }}" @selected(old('status', 'scheduled') === $sKey)>{{ $sLbl }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="lg:col-span-4">
                        <label for="minutes_notes" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Catatan Berita Acara (Opsional)</label>
                        <input id="minutes_notes" type="text" name="minutes_notes" value="{{ old('minutes_notes') }}" placeholder="Catatan revisi / arahan penguji..."
                               class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100">
                    </div>

                    <div class="lg:col-span-4">
                        <label for="examiner_capstone_id" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Penguji MK Capstone Project</label>
                        <select id="examiner_capstone_id" name="examiner_capstone_id"
                                class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100">
                            <option value="">-- Pilih Penguji --</option>
                            @foreach($lecturers as $lect)
                                <option value="{{ $lect->id }}" @selected((int) old('examiner_capstone_id', $defaultExaminers['capstone_project'] ?? 0) === (int) $lect->id)>{{ $lect->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="lg:col-span-3">
                        <label for="examiner_apsi_id" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Penguji MK APSI Lanjut</label>
                        <select id="examiner_apsi_id" name="examiner_apsi_id"
                                class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100">
                            <option value="">-- Pilih Penguji --</option>
                            @foreach($lecturers as $lect)
                                <option value="{{ $lect->id }}" @selected((int) old('examiner_apsi_id', $defaultExaminers['apsi_lanjut'] ?? 0) === (int) $lect->id)>{{ $lect->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="lg:col-span-3">
                        <label for="examiner_workshop_id" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Penguji MK Workshop Pemrograman</label>
                        <select id="examiner_workshop_id" name="examiner_workshop_id"
                                class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100">
                            <option value="">-- Pilih Penguji --</option>
                            @foreach($lecturers as $lect)
                                <option value="{{ $lect->id }}" @selected((int) old('examiner_workshop_id', $defaultExaminers['workshop_pemrograman'] ?? 0) === (int) $lect->id)>{{ $lect->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="lg:col-span-2">
                        <button type="submit" class="w-full h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer transition-colors">
                            Simpan Jadwal
                        </button>
                    </div>
                </form>
            </section>
        @endif

        {{-- Table Card (2-Tier Header) --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-5 py-4 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Daftar Jadwal Presentasi</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Menampilkan {{ $presentations->count() }} jadwal presentasi.</p>
                </div>
                <div class="inline-flex items-center gap-1 p-1 rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs">
                    @foreach(['all' => 'Semua', 'uts' => 'UTS (50%)', 'uas' => 'UAS (100%)'] as $stKey => $stLbl)
                        <a href="{{ route('capstone.presentations.index', array_filter(['period_id' => $periodFilter, 'search' => $search, 'stage' => $stKey])) }}"
                           class="h-8 px-3 rounded-lg inline-flex items-center font-semibold transition-colors {{ $stageFilter === $stKey ? 'bg-white dark:bg-slate-900 text-orange-600 dark:text-orange-400 shadow-sm' : 'text-slate-600 dark:text-slate-300' }}">
                            {{ $stLbl }}
                        </a>
                    @endforeach
                </div>
            </div>

            @if(! $isMahasiswa)
                <form method="GET" action="{{ route('capstone.presentations.index') }}" class="px-5 py-3 bg-slate-50/60 dark:bg-slate-800/40 border-y border-slate-100 dark:border-slate-800 flex flex-wrap items-center gap-3">
                    <input type="hidden" name="stage" value="{{ $stageFilter }}">
                    <select name="period_id" onchange="this.form.submit()" class="h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200 px-3 min-w-[180px]">
                        <option value="">Semua Periode</option>
                        @foreach($periods as $p)
                            <option value="{{ $p->id }}" @selected($periodFilter === (string) $p->id)>{{ $p->name }}</option>
                        @endforeach
                    </select>
                    <div class="relative flex-1 min-w-[200px] max-w-sm">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z" /></svg>
                        <input type="search" name="search" value="{{ $search }}" placeholder="Cari kelompok, judul, ruang..."
                               class="w-full h-10 pl-10 pr-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 placeholder:text-slate-400">
                    </div>
                    <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">Terapkan</button>
                </form>
            @endif

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-left text-xs">
                    <thead class="bg-slate-50/70 dark:bg-slate-800/50 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        <tr>
                            <th class="px-5 py-3">Kelompok &amp; Judul</th>
                            <th class="px-4 py-3">Tahap</th>
                            <th class="px-4 py-3">Jadwal &amp; Lokasi</th>
                            <th class="px-4 py-3">Penguji (3 MK)</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($presentations as $pres)
                            @php $badge = $pres->status_badge; @endphp
                            <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/30 align-top">
                                <td class="px-5 py-3.5 max-w-xs">
                                    <p class="font-bold text-slate-800 dark:text-slate-100">{{ $pres->project?->team_name ?? '-' }}</p>
                                    <p class="text-[11px] text-slate-600 dark:text-slate-300 line-clamp-2 mt-0.5">{{ $pres->project?->title ?? '-' }}</p>
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $pres->stage === 'uas' ? 'bg-orange-50 text-orange-700 border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800/60' : 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60' }}">
                                        {{ $pres->stage === 'uas' ? 'UAS (100%)' : 'UTS (50%)' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <p class="font-bold text-slate-800 dark:text-slate-100">{{ $pres->scheduled_date?->locale('id')->translatedFormat('d M Y') ?? '-' }}</p>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">{{ $pres->time_range }}</p>
                                    <p class="text-[11px] text-slate-600 dark:text-slate-300 mt-0.5">
                                        @if($pres->mode === 'online' && filter_var($pres->location, FILTER_VALIDATE_URL))
                                            <a href="{{ $pres->location }}" target="_blank" rel="noopener noreferrer" class="text-blue-600 dark:text-blue-400 font-semibold hover:underline">Tautan Daring &nearr;</a>
                                        @else
                                            {{ $pres->location ?: \App\Models\CapstonePresentation::MODES[$pres->mode] ?? $pres->mode }}
                                        @endif
                                    </p>
                                </td>
                                <td class="px-4 py-3.5 text-[11px] space-y-0.5 min-w-[200px]">
                                    <p><span class="font-semibold text-slate-500 dark:text-slate-400">Capstone:</span> <span class="text-slate-700 dark:text-slate-200">{{ $pres->examinerCapstone?->name ?? '-' }}</span></p>
                                    <p><span class="font-semibold text-slate-500 dark:text-slate-400">APSI:</span> <span class="text-slate-700 dark:text-slate-200">{{ $pres->examinerApsi?->name ?? '-' }}</span></p>
                                    <p><span class="font-semibold text-slate-500 dark:text-slate-400">Workshop:</span> <span class="text-slate-700 dark:text-slate-200">{{ $pres->examinerWorkshop?->name ?? '-' }}</span></p>
                                </td>
                                <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                    <x-status-badge :type="$badge['type']" :label="$badge['label']" />
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('capstone.presentations.berita-acara', $pres) }}"
                                           class="h-8 px-2.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 dark:text-rose-300 dark:border-rose-800/60 text-[11px] font-semibold inline-flex items-center gap-1 transition-colors">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
                                            <span>Berita Acara</span>
                                        </a>
                                        @if($canManage)
                                            <form method="POST" action="{{ route('capstone.presentations.destroy', $pres) }}" class="inline"
                                                  data-confirm="Hapus jadwal presentasi {{ strtoupper($pres->stage) }} untuk {{ $pres->project?->team_name ?? 'kelompok ini' }}?"
                                                  data-confirm-title="Hapus Jadwal Presentasi"
                                                  data-confirm-type="danger"
                                                  data-confirm-button="Ya, Hapus">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="h-8 px-2.5 rounded-lg bg-white hover:bg-rose-50 text-rose-600 border border-slate-200 dark:bg-slate-900 dark:hover:bg-rose-950/40 dark:text-rose-400 dark:border-slate-700 text-[11px] font-semibold cursor-pointer transition-colors">
                                                    Hapus
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-10 text-center text-slate-500 dark:text-slate-400">
                                    Belum ada jadwal presentasi Capstone yang tercatat.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>

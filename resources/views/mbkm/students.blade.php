<x-app-layout>
    @php
        $hasActiveFilter = $filters['period_id'] !== '' || $filters['program_type'] !== '' || $filters['status'] !== '' || $filters['search'] !== '' || !empty($filters['missing_supervisor']);
        $pageTitle = match ($user->role) {
            'mahasiswa' => 'Kegiatan MBKM Saya',
            'mitra' => 'Peserta MBKM',
            default => 'Mahasiswa MBKM',
        };
        $pageSubtitle = match ($user->role) {
            'mahasiswa' => 'Daftar seluruh pengajuan 8 BKP MBKM dan Kerja Praktik yang Anda ikuti.',
            'dosen' => 'Daftar mahasiswa bimbingan MBKM yang Anda dampingi sebagai Pembimbing 1 atau Pembimbing 2.',
            'mitra' => 'Daftar peserta magang / MBKM pada instansi mitra yang Anda bimbing dan nilai.',
            default => 'Kelola pengajuan mahasiswa MBKM & Kerja Praktik, penetapan Pembimbing 1 & 2, penilaian, dan konversi SKS.',
        };
    @endphp

    <x-slot name="header">
        <div class="w-full flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <x-breadcrumb :items="[
                    ['label' => 'Portal Modul', 'route' => route('portal.index')],
                    ['label' => 'MBKM & Praktik Kerja', 'route' => route('mbkm.index')],
                    ['label' => $pageTitle, 'route' => null],
                ]" />
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">{{ $pageTitle }}</h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">{{ $pageSubtitle }}</p>
            </div>
        </div>
    </x-slot>

    <div data-tour="mbkm-students-content" class="w-full space-y-6" x-data="{
        selectedIds: [],
        importModalOpen: false,
        editModalOpen: false,
        editAction: '',
        editForm: {
            student_name: '',
            student_npm: '',
            academic_period_id: '',
            program_type: '',
            activity_title: '',
            mbkm_partner_id: '',
            partner_name: '',
            partner_location: '',
            start_date: '',
            end_date: '',
            supervisor_id: '',
            supervisor2_id: '',
            status: '',
            external_docs_url: '',
            review_notes: ''
        },
        openEditModal(data) {
            this.editAction = data.update_url;
            this.editForm = { ...data };
            this.editModalOpen = true;
        }
    }">
        @if($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 text-xs text-rose-800 dark:text-rose-200 space-y-1">
                @foreach($errors->all() as $err)
                    <p>&bull; {{ $err }}</p>
                @endforeach
            </div>
        @endif
        @if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 flex items-center gap-3">
                <span class="w-8 h-8 rounded-full bg-emerald-100 dark:bg-emerald-900/60 text-emerald-700 dark:text-emerald-300 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                </span>
                <p class="text-xs sm:text-sm font-semibold text-emerald-800 dark:text-emerald-200">{{ session('success') }}</p>
            </div>
        @endif

        @if(session('error'))
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 flex items-center gap-3">
                <span class="w-8 h-8 rounded-full bg-rose-100 dark:bg-rose-900/60 text-rose-700 dark:text-rose-300 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </span>
                <p class="text-xs sm:text-sm font-semibold text-rose-800 dark:text-rose-200">{{ session('error') }}</p>
            </div>
        @endif

        {{-- 2-Tier Management Table Card --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm">
            {{-- Tier 1 --}}
            <div class="px-5 py-4 sm:px-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4 rounded-t-2xl">
                <div>
                    <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Daftar {{ $pageTitle }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Total {{ number_format($stats['total']) }} data &middot; {{ number_format($stats['approved']) }} aktif &middot; {{ number_format($stats['pending']) }} menunggu &middot; {{ number_format($stats['completed']) }} selesai
                    </p>
                </div>

                @if(in_array($user->role, ['admin', 'kaprodi'], true))
                    <div class="flex flex-wrap items-center gap-2.5">
                        <button type="button" @click="importModalOpen = true"
                                class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" /></svg>
                            <span>Import Excel (GForm)</span>
                        </button>
                        <form method="POST" action="{{ route('mbkm.logbooks.remind-overdue') }}" class="inline"
                              data-confirm="Kirim pengingat WhatsApp ke mahasiswa MBKM aktif yang belum mengisi logbook lebih dari 7 hari?"
                              data-confirm-title="Kirim Pengingat Logbook WA"
                              data-confirm-type="warning"
                              data-confirm-button="Ya, Kirim">
                            @csrf
                            <button type="submit"
                                    class="h-10 px-3.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:hover:bg-emerald-900/50 dark:text-emerald-300 dark:border-emerald-800/60 text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" /></svg>
                                <span>Pengingat Logbook WA</span>
                            </button>
                        </form>
                        <div class="relative" x-data="{ exportOpen: false }" @click.away="exportOpen = false" @keydown.escape.window="exportOpen = false">
                            <button type="button"
                                    @click="exportOpen = !exportOpen"
                                    :aria-expanded="exportOpen"
                                    class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer transition-colors">
                                <svg class="w-4 h-4 text-slate-500 dark:text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                                <span>Ekspor</span>
                                <svg class="w-3.5 h-3.5 text-slate-400 transition-transform" :class="exportOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                            </button>
                            <div x-show="exportOpen"
                                 x-cloak
                                 x-transition.opacity.duration.150ms
                                 class="absolute right-0 mt-2 w-52 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 shadow-lg py-1.5 z-30">
                                <a href="{{ route('mbkm.export.excel', request()->query()) }}"
                                   class="flex items-center gap-2.5 px-3.5 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors">
                                    <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                    <span>Export Excel</span>
                                </a>
                                <a href="{{ route('mbkm.export.conversions-excel', request()->query()) }}"
                                   class="flex items-center gap-2.5 px-3.5 py-2 text-xs font-semibold text-blue-700 dark:text-blue-300 hover:bg-blue-50/60 dark:hover:bg-blue-950/40 transition-colors">
                                    <svg class="w-4 h-4 text-blue-600 dark:text-blue-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                                    <span>Konversi SKS (Excel)</span>
                                </a>
                                <div class="my-1 border-t border-slate-100 dark:border-slate-800"></div>
                                <a href="{{ route('mbkm.export.pdf', request()->query()) }}" target="_blank"
                                   class="flex items-center gap-2.5 px-3.5 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors">
                                    <svg class="w-4 h-4 text-rose-600 dark:text-rose-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>
                                    <span>Export PDF</span>
                                </a>
                            </div>
                        </div>
                    </div>
                @elseif($user->role === 'mahasiswa' && ! ($hasActiveSemesterRegistration ?? false))
                    <a href="{{ route('mbkm.create') }}"
                       class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                        <span>Daftar Program Baru</span>
                    </a>
                @endif
            </div>

            {{-- Tier 2: Filter Toolbar --}}
            <div class="px-5 py-3.5 sm:px-6 border-t border-slate-100 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40">
                <form method="GET" action="{{ route('mbkm.students.index') }}" class="flex flex-wrap items-center gap-2.5">
                    @if(!empty($filters['missing_supervisor']))
                        <input type="hidden" name="missing_supervisor" value="1">
                    @endif
                    <div class="relative w-full sm:w-64">
                        <span class="pointer-events-none absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400 dark:text-slate-500">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                        </span>
                        <input type="text" name="search" value="{{ $filters['search'] }}"
                               @input.debounce.400ms="$el.form.submit()"
                               placeholder="Cari nama, NPM, mitra, atau judul..."
                               class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200 pl-9 pr-9 focus:border-orange-500 focus:ring-orange-500">
                        @if($filters['search'] !== '')
                            <button type="button"
                                    @click="$el.previousElementSibling.value = ''; $el.form.submit()"
                                    aria-label="Hapus pencarian"
                                    class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                            </button>
                        @endif
                    </div>

                    <select name="period_id" onchange="this.form.submit()" class="w-full sm:w-44 h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 pl-3.5 pr-9 focus:border-orange-500 focus:ring-orange-500">
                        <option value="">Semua Periode</option>
                        @foreach($periods as $p)
                            <option value="{{ $p->id }}" @selected($filters['period_id'] === (string) $p->id)>{{ $p->name }}</option>
                        @endforeach
                    </select>

                    <select name="program_type" onchange="this.form.submit()" class="w-full sm:w-52 h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 pl-3.5 pr-9 focus:border-orange-500 focus:ring-orange-500">
                        <option value="">Semua 8 BKP</option>
                        @foreach($programs as $prog)
                            <option value="{{ $prog['code'] }}" @selected($filters['program_type'] === $prog['code'])>{{ $prog['name'] }}</option>
                        @endforeach
                    </select>

                    <select name="status" onchange="this.form.submit()" class="w-full sm:w-44 h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 pl-3.5 pr-9 focus:border-orange-500 focus:ring-orange-500">
                        <option value="">Semua Status</option>
                        @foreach(\App\Models\MbkmRegistration::STATUSES as $key => $label)
                            <option value="{{ $key }}" @selected($filters['status'] === $key)>{{ $label }}</option>
                        @endforeach
                    </select>

                    @if(!empty($filters['missing_supervisor']))
                        <a href="{{ route('mbkm.students.index', collect(request()->query())->except('missing_supervisor')->all()) }}"
                           class="h-10 px-3.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 dark:text-rose-300 dark:border-rose-800/60 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors">
                            <span>Filter: P1/P2 Kosong</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </a>
                    @endif

                    @if($hasActiveFilter)
                        <a href="{{ route('mbkm.students.index') }}" class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center">
                            Reset
                        </a>
                    @endif
                </form>
            </div>

            {{-- Bulk Complete Bar (Kaprodi / Admin) --}}
            @if(in_array($user->role, ['admin', 'kaprodi'], true))
                <div x-show="selectedIds.length > 0" x-cloak
                     class="px-5 py-3 sm:px-6 border-t border-emerald-200 dark:border-emerald-800/60 bg-emerald-50/80 dark:bg-emerald-950/30 flex flex-wrap items-center justify-between gap-3">
                    <span class="text-xs font-semibold text-emerald-800 dark:text-emerald-200">
                        <strong x-text="selectedIds.length"></strong> peserta MBKM aktif dipilih untuk diselesaikan &amp; diterbitkan sertifikatnya.
                    </span>
                    <form method="POST" action="{{ route('mbkm.registrations.bulk-complete') }}" class="flex items-center gap-2"
                          data-confirm="Selesaikan peserta terpilih dan buka akses unduh Sertifikat MBKM?"
                          data-confirm-title="Selesaikan Peserta Terpilih"
                          data-confirm-type="warning"
                          data-confirm-button="Ya, Selesaikan">
                        @csrf
                        <template x-for="id in selectedIds" :key="id">
                            <input type="hidden" name="registration_ids[]" :value="id">
                        </template>
                        <button type="button" @click="selectedIds = []" class="h-8 px-3 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-600 dark:text-slate-300 cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" class="h-8 px-3.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-2xs cursor-pointer">
                            Selesaikan &amp; Terbitkan Sertifikat
                        </button>
                    </form>
                </div>
            @endif

            {{-- Table --}}
            <div class="overflow-x-auto border-t border-slate-100 dark:border-slate-800 {{ $registrations->hasPages() ? '' : 'rounded-b-2xl' }}">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-left text-xs">
                    <thead class="bg-slate-50/70 dark:bg-slate-800/50">
                        <tr>
                            @if(in_array($user->role, ['admin', 'kaprodi'], true))
                                <th class="pl-5 pr-2 py-3 w-8">
                                    <input type="checkbox"
                                           @change="selectedIds = $event.target.checked ? @js($registrations->filter(fn ($r) => $r->status === \App\Models\MbkmRegistration::STATUS_APPROVED)->pluck('id')->map(fn ($id) => (string) $id)->values()->all()) : []"
                                           class="rounded border-slate-300 text-orange-600 focus:ring-orange-500 cursor-pointer">
                                </th>
                            @endif
                            @if($user->role !== 'mahasiswa')
                                <th class="px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Mahasiswa</th>
                            @endif
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Program BKP &amp; Mitra</th>
                            @if($user->role === 'dosen')
                                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Peran Anda</th>
                            @else
                                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Pembimbing</th>
                            @endif
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-center">Logbook, Kehadiran &amp; Konversi KRS</th>
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-center">Status</th>
                            <th class="px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($registrations as $reg)
                            @php
                                $badge = $reg->status_badge;
                                $isP1 = (int) $reg->supervisor_id === (int) $user->id;
                                $isP2 = (int) $reg->supervisor2_id === (int) $user->id;
                            @endphp
                            <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/30 transition-colors">
                                @if(in_array($user->role, ['admin', 'kaprodi'], true))
                                    <td class="pl-5 pr-2 py-3.5">
                                        @if($reg->status === \App\Models\MbkmRegistration::STATUS_APPROVED)
                                            <input type="checkbox" value="{{ $reg->id }}" x-model="selectedIds"
                                                   class="rounded border-slate-300 text-orange-600 focus:ring-orange-500 cursor-pointer">
                                        @endif
                                    </td>
                                @endif
                                @if($user->role !== 'mahasiswa')
                                    @php
                                        $stName = $reg->student?->name ?? 'Mahasiswa';
                                        $stInitials = collect(explode(' ', trim($stName)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
                                    @endphp
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        <div class="flex items-center gap-3">
                                            @if($reg->student && ($reg->student->avatar || ($reg->student->has_avatar ?? false)))
                                                <img src="{{ $reg->student->avatar_url }}" alt="{{ $stName }}" loading="lazy"
                                                     class="w-9 h-9 rounded-xl object-cover border border-slate-200 dark:border-slate-700 shrink-0 shadow-2xs">
                                            @else
                                                <span class="w-9 h-9 rounded-xl bg-orange-50 dark:bg-orange-950/50 border border-orange-200/80 dark:border-orange-800/60 text-orange-700 dark:text-orange-300 text-xs font-extrabold flex items-center justify-center shrink-0">
                                                    {{ $stInitials ?: 'M' }}
                                                </span>
                                            @endif
                                            <div>
                                                <div class="font-bold text-slate-800 dark:text-slate-100">{{ $stName }}</div>
                                                <div class="text-[11px] font-mono text-slate-500 dark:text-slate-400">
                                                    {{ $reg->student?->identifier ?? '-' }}
                                                    @if($reg->student?->study_program)
                                                        &middot; {{ $reg->student->study_program }}
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                @endif
                                <td class="px-4 py-3.5 max-w-xs">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 mb-1">
                                        {{ $reg->program_label }}
                                    </span>
                                    <div class="font-semibold text-slate-800 dark:text-slate-100 truncate">{{ $reg->activity_title }}</div>
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400 truncate">
                                        {{ $reg->partner_name }} &middot; {{ $reg->start_date->format('d/m/Y') }} - {{ $reg->end_date->format('d/m/Y') }}
                                    </div>
                                </td>
                                @if($user->role === 'dosen')
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        <div class="flex flex-wrap gap-1.5">
                                            @if($isP1)
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-blue-50 text-blue-800 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60">Pembimbing 1</span>
                                            @endif
                                            @if($isP2)
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">Pembimbing 2</span>
                                            @endif
                                        </div>
                                    </td>
                                @else
                                    <td class="px-4 py-3.5 whitespace-nowrap text-[11px]">
                                        <div class="text-slate-700 dark:text-slate-200 font-semibold">
                                            P1: {{ $reg->supervisor?->name ?? 'Belum ditetapkan' }}
                                        </div>
                                        <div class="text-slate-500 dark:text-slate-400">
                                            P2: {{ $reg->second_supervisor_name !== '-' ? $reg->second_supervisor_name : 'Belum ditetapkan' }}
                                        </div>
                                    </td>
                                @endif
                                <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                    @php
                                        $lbCount = (int) ($reg->logbooks_count ?? 0);
                                        $attCount = (int) ($reg->present_attendances_count ?? 0);
                                        $sksCount = (int) ($reg->total_sks ?? 0);
                                    @endphp
                                    <div class="inline-flex flex-wrap items-center justify-center gap-1.5">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold border tabular-nums {{ $lbCount > 0 ? 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60' : 'bg-slate-50 text-slate-500 border-slate-200 dark:bg-slate-800/60 dark:text-slate-400 dark:border-slate-700' }}"
                                              title="Total entri logbook">
                                            <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                            <span>{{ $lbCount }} Logbook</span>
                                        </span>
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold border tabular-nums {{ $attCount > 0 ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-slate-50 text-slate-500 border-slate-200 dark:bg-slate-800/60 dark:text-slate-400 dark:border-slate-700' }}"
                                              title="Total kehadiran (Hadir / WFH)">
                                            <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                            <span>{{ $attCount }} Hadir</span>
                                        </span>
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold border tabular-nums {{ $sksCount > 0 ? 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60' : 'bg-slate-50 text-slate-500 border-slate-200 dark:bg-slate-800/60 dark:text-slate-400 dark:border-slate-700' }}"
                                              title="Total SKS konversi KRS">
                                            <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                                            <span>{{ $sksCount }} SKS</span>
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                    <x-status-badge :type="$badge['type']" :label="$badge['label']" />
                                    @if($user->role === 'mitra')
                                        <div class="mt-1 text-[11px] font-semibold {{ $reg->mitra_score !== null ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                            {{ $reg->mitra_score !== null ? 'Nilai Mitra: ' . number_format($reg->mitra_score, 1) : 'Belum Dinilai' }}
                                        </div>
                                    @elseif($reg->final_grade)
                                        <div class="mt-1 text-[11px] font-bold text-emerald-700 dark:text-emerald-400">
                                            Nilai: {{ number_format($reg->final_score, 1) }} ({{ $reg->final_grade }})
                                        </div>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        @if(in_array($user->role, ['admin', 'kaprodi'], true))
                                            @php
                                                $editPayload = [
                                                    'update_url' => route('mbkm.registrations.update', $reg),
                                                    'student_name' => $reg->student?->name ?? '-',
                                                    'student_npm' => $reg->student?->identifier ?? '-',
                                                    'academic_period_id' => (string) ($reg->academic_period_id ?? ''),
                                                    'program_type' => (string) $reg->program_type,
                                                    'activity_title' => (string) $reg->activity_title,
                                                    'mbkm_partner_id' => $reg->mbkm_partner_id ? (string) $reg->mbkm_partner_id : '',
                                                    'partner_name' => (string) $reg->partner_name,
                                                    'partner_location' => (string) ($reg->partner_location ?? ''),
                                                    'start_date' => $reg->start_date?->format('Y-m-d') ?? '',
                                                    'end_date' => $reg->end_date?->format('Y-m-d') ?? '',
                                                    'supervisor_id' => (string) ($reg->supervisor_id ?? ''),
                                                    'supervisor2_id' => (string) ($reg->supervisor2_id ?? $reg->mitra_user_id ?? ''),
                                                    'status' => (string) $reg->status,
                                                    'external_docs_url' => (string) ($reg->external_docs_url ?? ''),
                                                    'review_notes' => (string) ($reg->review_notes ?? ''),
                                                ];
                                            @endphp
                                            <button type="button"
                                                    @click='openEditModal(@json($editPayload))'
                                                    class="h-8 px-3 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:hover:bg-amber-900/50 dark:text-amber-300 dark:border-amber-800/60 text-xs font-semibold inline-flex items-center transition-colors cursor-pointer">
                                                Edit
                                            </button>
                                        @endif
                                        <a href="{{ route('mbkm.registrations.show', $reg) }}"
                                           class="h-8 px-3 rounded-lg bg-white hover:bg-orange-50 hover:text-orange-700 hover:border-orange-200 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 dark:hover:text-orange-300 dark:hover:border-orange-800/60 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors">
                                            @if($user->role === 'mitra')
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                                <span>Detail</span>
                                            @elseif($user->role === 'dosen')
                                                Kelola &rarr;
                                            @else
                                                Detail &rarr;
                                            @endif
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center space-y-2">
                                    <p class="text-sm font-bold text-slate-800 dark:text-slate-100">Belum Ada Data {{ $pageTitle }}</p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">
                                        @if($user->role === 'mahasiswa')
                                            Klik <strong>Daftar Program Baru</strong> untuk mengajukan kegiatan MBKM atau Kerja Praktik.
                                        @else
                                            Belum ada data kegiatan MBKM yang sesuai dengan filter saat ini.
                                        @endif
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($registrations->hasPages())
                <div class="px-5 py-3.5 border-t border-slate-100 dark:border-slate-800">
                    {{ $registrations->links() }}
                </div>
            @endif
        </section>

        @if(in_array($user->role, ['admin', 'kaprodi'], true))
            {{-- Edit Modal --}}
            <div x-show="editModalOpen" x-cloak @click.self="editModalOpen = false" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs overflow-y-auto">
                <div class="w-full max-w-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden my-6">
                    <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Edit Data Mahasiswa MBKM</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                <span x-text="editForm.student_name"></span> (<span class="font-mono" x-text="editForm.student_npm"></span>)
                            </p>
                        </div>
                        <button type="button" @click="editModalOpen = false" aria-label="Tutup dialog" class="w-8 h-8 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-100 hover:bg-slate-50 dark:hover:bg-slate-800 flex items-center justify-center shrink-0 transition-colors cursor-pointer"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg></button>
                    </div>

                    <form :action="editAction" method="POST" class="p-6 space-y-4">
                        @csrf
                        @method('PUT')

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Periode Akademik *</label>
                                <select name="academic_period_id" x-model="editForm.academic_period_id" required class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                                    @foreach($periods as $p)
                                        <option value="{{ $p->id }}">{{ $p->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Program BKP *</label>
                                <select name="program_type" x-model="editForm.program_type" required class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                                    @foreach($programs as $prog)
                                        <option value="{{ $prog['code'] }}">{{ $prog['name'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Judul / Posisi Kegiatan *</label>
                            <input type="text" name="activity_title" x-model="editForm.activity_title" required class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Instansi / Mitra *</label>
                                <select name="mbkm_partner_id" x-model="editForm.mbkm_partner_id"
                                        @change="const opt = $event.target.selectedOptions[0]; if (opt && opt.value) { editForm.partner_name = opt.dataset.name || editForm.partner_name; if (opt.dataset.city) editForm.partner_location = opt.dataset.city; }"
                                        class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                                    <option value="">— Lainnya (Input Manual) —</option>
                                    @foreach(($partners ?? collect()) as $pt)
                                        <option value="{{ $pt->id }}" data-name="{{ $pt->name }}" data-city="{{ $pt->city ?? '' }}">
                                            {{ $pt->name }}{{ $pt->hasGeofence() ? ' (Geofence ' . ($pt->geofence_radius_m ?? 200) . ' m)' : ' (Koordinat belum diset)' }}
                                        </option>
                                    @endforeach
                                </select>
                                <input type="text" name="partner_name" x-model="editForm.partner_name" x-show="!editForm.mbkm_partner_id" x-cloak required
                                       placeholder="Ketik nama instansi/mitra..."
                                       class="mt-2 w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                                <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">Pilih dari Data Mitra untuk menautkan geofence absensi, atau pilih Lainnya untuk input manual.</p>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Lokasi Mitra</label>
                                <input type="text" name="partner_location" x-model="editForm.partner_location" class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Tanggal Mulai *</label>
                                <x-date-picker name="start_date" x-model="editForm.start_date" required placeholder="Pilih tanggal mulai..." />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Tanggal Selesai *</label>
                                <x-date-picker name="end_date" x-model="editForm.end_date" required placeholder="Pilih tanggal selesai..." />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Pembimbing 1 (Dosen Prodi)</label>
                                <select name="supervisor_id" x-model="editForm.supervisor_id" class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                                    <option value="">-- Pilih Dosen Prodi --</option>
                                    @foreach($supervisors as $sup)
                                        <option value="{{ $sup->id }}">{{ $sup->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Pembimbing 2 (Dosen Prodi / Mitra)</label>
                                <select name="supervisor2_id" x-model="editForm.supervisor2_id" class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                                    <option value="">-- Pilih Dosen Prodi atau Mitra --</option>
                                    @foreach($secondSupervisors as $sup2)
                                        <option value="{{ $sup2->id }}">{{ $sup2->name }} ({{ $sup2->role === 'mitra' ? 'Mitra' : 'Dosen Prodi' }})</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Status *</label>
                                <select name="status" x-model="editForm.status" required class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                                    @foreach(\App\Models\MbkmRegistration::STATUSES as $k => $lbl)
                                        <option value="{{ $k }}">{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Link Berkas Eksternal (Opsional)</label>
                                <input type="url" name="external_docs_url" x-model="editForm.external_docs_url" placeholder="https://drive.google.com/..." class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Catatan Verifikasi</label>
                            <textarea name="review_notes" x-model="editForm.review_notes" rows="2" class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 p-3"></textarea>
                        </div>

                        <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex justify-end gap-2.5">
                            <button type="button" @click="editModalOpen = false" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                            <button type="submit" class="h-10 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>

            <div x-show="importModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
                <div @click.away="importModalOpen = false" class="w-full max-w-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Import Data MBKM dari Excel / Google Form</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Otomatis melewati data duplikat dan menautkan Pembimbing 1 &amp; Pembimbing 2 jika diisi.</p>
                        </div>
                        <button type="button" @click="importModalOpen = false" aria-label="Tutup dialog" class="w-8 h-8 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-100 hover:bg-slate-50 dark:hover:bg-slate-800 flex items-center justify-center shrink-0 transition-colors cursor-pointer"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg></button>
                    </div>

                    <form action="{{ route('mbkm.import.store') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                        @csrf
                        <div class="p-3.5 rounded-xl bg-blue-50/70 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-800/60 flex items-center justify-between gap-3">
                            <span class="text-xs text-blue-800 dark:text-blue-200">Gunakan format kolom sesuai template resmi:</span>
                            <a href="{{ route('mbkm.import.template') }}" class="h-8 px-3 rounded-lg bg-white dark:bg-slate-900 border border-blue-200 dark:border-blue-700 text-xs font-semibold text-blue-700 dark:text-blue-300 inline-flex items-center shrink-0">
                                Unduh Template
                            </a>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Periode Akademik Target</label>
                            <select name="academic_period_id" required class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs px-3">
                                @foreach($periods as $p)
                                    <option value="{{ $p->id }}" @selected($activePeriod && $activePeriod->id === $p->id)>{{ $p->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Status Default Baris Impor</label>
                            <select name="default_status" required class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs px-3">
                                <option value="approved" selected>Aktif Berjalan (Sudah Berjalan)</option>
                                <option value="pending">Menunggu Verifikasi</option>
                                <option value="completed">Selesai</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Berkas Excel / CSV (.xlsx, .xls, .csv) *</label>
                            <input type="file" name="file" accept=".xlsx,.xls,.csv" required class="w-full text-xs text-slate-600 dark:text-slate-300">
                        </div>

                        <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex justify-end gap-2.5">
                            <button type="button" @click="importModalOpen = false" class="h-10 px-4 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                            <button type="submit" class="h-10 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">Import Data</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>

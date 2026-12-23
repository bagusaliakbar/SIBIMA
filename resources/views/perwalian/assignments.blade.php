<x-app-layout>
    <x-slot name="header">
        <div class="w-full flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <x-breadcrumb :items="[
                    ['label' => 'Portal Modul', 'route' => route('portal.index')],
                    ['label' => 'Perwalian Akademik', 'route' => route('perwalian.index')],
                    ['label' => 'Penetapan Dosen PA', 'route' => null],
                ]" />
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                    Penetapan Dosen Wali (PA)
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    Tetapkan 1 Dosen Pembimbing Akademik tetap per mahasiswa atau lakukan pemetaan massal via Excel (.xlsx/.xls).
                </p>
            </div>
        </div>
    </x-slot>

    <div
        x-data="paAssignmentsPage()"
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

        @if(session('import_errors'))
            <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 space-y-1">
                <p class="text-xs font-bold text-amber-800 dark:text-amber-200">Catatan Baris Import:</p>
                <ul class="list-disc list-inside text-xs text-amber-700 dark:text-amber-300 space-y-0.5">
                    @foreach(session('import_errors') as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 space-y-1">
                <p class="text-xs font-bold text-rose-800 dark:text-rose-200">Periksa input penetapan PA:</p>
                <ul class="list-disc list-inside text-xs text-rose-700 dark:text-rose-300 space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Clickable Stats Row --}}
        @php
            $asgStatus = (string) request('assignment_status', '');
        @endphp
        <section class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <a href="{{ route('perwalian.assignments.index') }}"
               class="bg-white dark:bg-slate-900 border rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3 transition-all hover:border-orange-300 dark:hover:border-orange-700 {{ $asgStatus === '' ? 'border-orange-300 dark:border-orange-700 ring-2 ring-orange-500/15' : 'border-slate-200 dark:border-slate-800' }}">
                <div>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Mahasiswa Aktif</p>
                    <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-1 tabular-nums">{{ $stats['total'] }}</p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Tampilkan semua</p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 text-slate-500 dark:text-slate-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                </span>
            </a>
            <a href="{{ route('perwalian.assignments.index', ['assignment_status' => 'assigned']) }}"
               class="bg-white dark:bg-slate-900 border rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3 transition-all hover:border-emerald-300 dark:hover:border-emerald-700 {{ $asgStatus === 'assigned' ? 'border-emerald-300 dark:border-emerald-700 ring-2 ring-emerald-500/15' : 'border-slate-200 dark:border-slate-800' }}">
                <div>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Sudah Punya Dosen PA</p>
                    <p class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums">{{ $stats['assigned'] }}</p>
                    <p class="text-[11px] text-emerald-700/80 dark:text-emerald-400/80 mt-1 tabular-nums">{{ $stats['total'] > 0 ? round($stats['assigned'] / $stats['total'] * 100) : 0 }}% terpetakan</p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </span>
            </a>
            <a href="{{ route('perwalian.assignments.index', ['assignment_status' => 'unassigned']) }}"
               class="bg-white dark:bg-slate-900 border rounded-2xl p-4 sm:p-5 shadow-sm flex items-start justify-between gap-3 transition-all hover:border-amber-300 dark:hover:border-amber-700 {{ $asgStatus === 'unassigned' ? 'border-amber-300 dark:border-amber-700 ring-2 ring-amber-500/15' : 'border-slate-200 dark:border-slate-800' }}">
                <div>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Belum Punya Dosen PA</p>
                    <p class="text-2xl font-bold text-amber-600 dark:text-amber-400 mt-1 tabular-nums">{{ $stats['unassigned'] }}</p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Filter perlu pemetaan</p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </span>
            </a>
        </section>

        {{-- 2-Tier Table Card --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            {{-- Tier 1 --}}
            <div class="p-4 sm:px-6 sm:py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Pemetaan Mahasiswa &amp; Dosen PA</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Penetapan berlaku berkelanjutan dari Semester 1 hingga Lulus (dapat dipindah sewaktu-waktu).</p>
                </div>
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <a href="{{ route('perwalian.assignments.export', request()->query()) }}" class="h-10 px-3.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:hover:bg-emerald-900/50 dark:text-emerald-300 dark:border-emerald-800/60 text-xs font-semibold inline-flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                        Export Excel
                    </a>
                    <a href="{{ route('perwalian.assignments.template') }}" class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-slate-500 dark:text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                        Template Excel
                    </a>
                    <button type="button" @click="importModalOpen = true" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" /></svg>
                        Import Excel
                    </button>
                </div>
            </div>

            {{-- Tier 2 Filters --}}
            <form method="GET" action="{{ route('perwalian.assignments.index') }}" class="px-4 sm:px-6 py-3.5 border-t border-b border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40 flex flex-wrap items-center gap-2.5">
                <div class="relative w-full sm:w-64 lg:w-72">
                    <svg class="w-4 h-4 text-slate-400 pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama atau NPM..." class="w-full h-10 pl-10 pr-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 placeholder:text-slate-400 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-colors" />
                    @if(request()->filled('search'))
                        <button type="button" onclick="this.previousElementSibling.value=''; this.form.submit();" aria-label="Hapus pencarian" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    @endif
                </div>
                <select name="study_program" onchange="this.form.submit()" class="w-full sm:w-auto min-w-[155px] h-10 pl-3.5 pr-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-colors">
                    <option value="">Semua Prodi</option>
                    @foreach($studyPrograms as $prodi)
                        <option value="{{ $prodi }}" @selected(request('study_program') === $prodi)>{{ $prodi }}</option>
                    @endforeach
                </select>
                <select name="entry_year" onchange="this.form.submit()" class="w-full sm:w-auto min-w-[155px] h-10 pl-3.5 pr-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-colors">
                    <option value="">Semua Angkatan</option>
                    @foreach($entryYears as $yr)
                        <option value="{{ $yr }}" @selected((string) request('entry_year') === (string) $yr)>Angkatan {{ $yr }}</option>
                    @endforeach
                </select>
                <select name="assignment_status" onchange="this.form.submit()" class="w-full sm:w-auto min-w-[155px] h-10 pl-3.5 pr-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 transition-colors">
                    <option value="">Semua Status PA</option>
                    <option value="assigned" @selected(request('assignment_status') === 'assigned')>Sudah Ada PA</option>
                    <option value="unassigned" @selected(request('assignment_status') === 'unassigned')>Belum Ada PA</option>
                </select>

                <div class="flex items-center gap-2 shrink-0">
                    <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 text-white text-xs font-semibold shadow-sm inline-flex items-center justify-center gap-1.5 transition-colors cursor-pointer shrink-0">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" /></svg>
                        Filter
                    </button>
                    @if(request()->hasAny(['search', 'study_program', 'entry_year', 'assignment_status']))
                        <a href="{{ route('perwalian.assignments.index') }}" class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 transition-colors shrink-0">
                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                            Reset
                        </a>
                    @endif
                </div>
            </form>

            {{-- Table --}}
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-left">
                    <thead class="bg-slate-50/70 dark:bg-slate-800/50">
                        <tr>
                            <th class="px-4 sm:px-6 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Mahasiswa</th>
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Prodi &amp; Angkatan</th>
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Dosen Pembimbing Akademik (PA)</th>
                            <th class="px-4 sm:px-6 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($students as $student)
                            @php $pa = $student->academicAdvisorAssignment; @endphp
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30">
                                <td class="px-4 sm:px-6 py-3.5">
                                    <p class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100">{{ $student->name }}</p>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 font-mono">{{ $student->identifier ?? '-' }}</p>
                                </td>
                                <td class="px-4 py-3.5 text-xs text-slate-600 dark:text-slate-300">
                                    {{ $student->study_program ?? '-' }} &middot; {{ $student->entry_year ?? '-' }}
                                </td>
                                <td class="px-4 py-3.5">
                                    @if($pa && $pa->advisor)
                                        <div class="space-y-0.5">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                                                {{ $pa->advisor->name }}
                                            </span>
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400">NIDN: {{ $pa->advisor->identifier ?? '-' }}</p>
                                        </div>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">
                                            Belum Ditetapkan
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 sm:px-6 py-3.5 text-right whitespace-nowrap">
                                    <button
                                        type="button"
                                        @click="openAssignModal(@js([
                                            'student_id' => $student->id,
                                            'student_name' => $student->name,
                                            'student_identifier' => $student->identifier ?? '-',
                                            'advisor_id' => $pa?->advisor_id ?? '',
                                            'notes' => $pa?->notes ?? '',
                                        ]))"
                                        class="h-8 px-3 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer"
                                    >
                                        {{ $pa ? 'Ganti PA' : 'Tetapkan PA' }}
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-10 text-center text-xs text-slate-500 dark:text-slate-400">
                                    Tidak ada mahasiswa yang cocok dengan filter ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($students->hasPages())
                <div class="px-4 sm:px-6 py-3 border-t border-slate-200 dark:border-slate-800">
                    {{ $students->links() }}
                </div>
            @endif
        </section>

        {{-- Assign Modal --}}
        <div x-show="assignModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs" role="dialog" aria-modal="true">
            <div @click.away="assignModalOpen = false" class="w-full max-w-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Tetapkan Dosen PA</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400" x-text="assignForm.student_name + ' (' + assignForm.student_identifier + ')'"></p>
                    </div>
                    <button type="button" @click="assignModalOpen = false" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <form action="{{ route('perwalian.assignments.store') }}" method="POST" class="p-5 space-y-4">
                    @csrf
                    <input type="hidden" name="student_id" :value="assignForm.student_id" />

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Pilih Dosen PA</label>
                        <select name="advisor_id" x-model="assignForm.advisor_id" required class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100">
                            <option value="">-- Pilih Dosen --</option>
                            @foreach($advisors as $adv)
                                <option value="{{ $adv->id }}">{{ $adv->name }} ({{ $adv->identifier ?? '-' }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Catatan (Opsional)</label>
                        <textarea name="notes" x-model="assignForm.notes" rows="2" placeholder="Nomor SK PA atau catatan perpindahan wali..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100"></textarea>
                    </div>

                    <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-2">
                        <button type="button" @click="assignModalOpen = false" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                        <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">Simpan Penetapan</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Import Excel Modal --}}
        <div x-show="importModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs" role="dialog" aria-modal="true">
            <div @click.away="importModalOpen = false" class="w-full max-w-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                    <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Import Pemetaan Dosen PA</h3>
                    <button type="button" @click="importModalOpen = false" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <form action="{{ route('perwalian.assignments.import') }}" method="POST" enctype="multipart/form-data" class="p-5 space-y-4">
                    @csrf
                    <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                        Unggah file Excel (<code class="px-1 py-0.5 rounded bg-slate-100 dark:bg-slate-800 font-mono">.xlsx</code> / <code class="px-1 py-0.5 rounded bg-slate-100 dark:bg-slate-800 font-mono">.xls</code>) dengan header kolom <code class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 font-mono">npm</code> dan <code class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 font-mono">nidn_atau_nama_dosen_pa</code>.
                    </p>
                    <input type="file" name="file" accept=".xlsx,.xls" required class="w-full text-xs text-slate-700 dark:text-slate-200 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-orange-50 file:text-orange-700 hover:file:bg-orange-100" />
                    <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-2">
                        <button type="button" @click="importModalOpen = false" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                        <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">Proses Import</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            function paAssignmentsPage() {
                return {
                    assignModalOpen: false,
                    importModalOpen: false,
                    assignForm: {
                        student_id: '',
                        student_name: '',
                        student_identifier: '',
                        advisor_id: '',
                        notes: '',
                    },
                    openAssignModal(item) {
                        this.assignForm = {
                            student_id: item.student_id,
                            student_name: item.student_name,
                            student_identifier: item.student_identifier,
                            advisor_id: item.advisor_id || '',
                            notes: item.notes || '',
                        };
                        this.assignModalOpen = true;
                    },
                };
            }
        </script>
    @endpush
</x-app-layout>

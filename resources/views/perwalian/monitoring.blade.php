<x-app-layout>
    <x-slot name="header">
        <div class="w-full flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <x-breadcrumb :items="[
                    ['label' => 'Perwalian Akademik', 'route' => route('perwalian.index')],
                    ['label' => 'Rekap & Early Warning', 'route' => null],
                ]" />
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                    Rekap &amp; Early Warning Perwalian
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    Pantau kepatuhan perwalian mahasiswa per semester dan kirim pengingat WhatsApp ke mahasiswa yang belum berkonsultasi.
                </p>
            </div>
        </div>
    </x-slot>

    <div class="w-full space-y-6">
        @if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-xs sm:text-sm font-semibold text-emerald-800 dark:text-emerald-200">
                {{ session('success') }}
            </div>
        @endif
        @if(session('warning'))
            <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 text-xs sm:text-sm font-semibold text-amber-800 dark:text-amber-200">
                {{ session('warning') }}
            </div>
        @endif
        @if(session('error'))
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 text-xs sm:text-sm font-semibold text-rose-800 dark:text-rose-200">
                {{ session('error') }}
            </div>
        @endif

        {{-- KPI Cards --}}
        <section class="grid grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Mahasiswa Aktif</p>
                <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-1 tabular-nums">{{ $stats['total'] }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Belum Perwalian</p>
                <p class="text-2xl font-bold text-rose-600 dark:text-rose-400 mt-1 tabular-nums">{{ $stats['belum'] }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Menunggu ACC PA</p>
                <p class="text-2xl font-bold text-amber-600 dark:text-amber-400 mt-1 tabular-nums">{{ $stats['pending'] }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Sudah ACC PA</p>
                <p class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums">{{ $stats['approved'] }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm col-span-2 lg:col-span-1">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Perlu Revisi</p>
                <p class="text-2xl font-bold text-blue-600 dark:text-blue-400 mt-1 tabular-nums">{{ $stats['revision'] }}</p>
            </div>
        </section>

        {{-- 2-Tier Monitoring Table Card --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="p-4 sm:px-6 sm:py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Status Perwalian Mahasiswa</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Menampilkan kepatuhan <strong>Perwalian Semester (1x Wajib)</strong> pada periode: <strong class="text-slate-700 dark:text-slate-200">{{ $selectedPeriod?->name ?? 'Belum ada periode' }}</strong>
                        @if($selectedPeriod && $selectedPeriod->hasAdvisingSchedule())
                            &middot; Jadwal: <strong class="text-slate-700 dark:text-slate-200">{{ $selectedPeriod->advising_start_date->locale('id')->translatedFormat('d M Y') }} s.d. {{ $selectedPeriod->advising_end_date->locale('id')->translatedFormat('d M Y') }}</strong>
                        @endif
                    </p>
                </div>
            </div>

            <form method="GET" action="{{ route('perwalian.monitoring.index') }}" class="px-4 sm:px-6 py-3.5 border-t border-b border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40 flex flex-col xl:flex-row xl:items-center justify-between gap-3">
                <div class="flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-2.5 flex-1">
                    <select name="period_id" class="h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-semibold text-slate-700 dark:text-slate-200">
                        @foreach($periods as $p)
                            <option value="{{ $p->id }}" @selected($selectedPeriod && $selectedPeriod->id === $p->id)>{{ $p->name }} {{ $p->is_active ? '(Aktif)' : '' }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama / NPM..." class="h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 sm:w-48" />
                    <select name="study_program" class="h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200">
                        <option value="">Semua Prodi</option>
                        @foreach($studyPrograms as $prodi)
                            <option value="{{ $prodi }}" @selected(request('study_program') === $prodi)>{{ $prodi }}</option>
                        @endforeach
                    </select>
                    <select name="entry_year" class="h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200">
                        <option value="">Semua Angkatan</option>
                        @foreach($entryYears as $yr)
                            <option value="{{ $yr }}" @selected((string) request('entry_year') === (string) $yr)>{{ $yr }}</option>
                        @endforeach
                    </select>
                    <select name="advisor_id" class="h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200">
                        <option value="">Semua Dosen PA</option>
                        @foreach($advisors as $adv)
                            <option value="{{ $adv->id }}" @selected((string) request('advisor_id') === (string) $adv->id)>{{ $adv->name }}</option>
                        @endforeach
                    </select>
                    <select name="status" class="h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200">
                        <option value="">Semua Status</option>
                        <option value="belum" @selected(request('status') === 'belum')>Belum Perwalian</option>
                        <option value="pending" @selected(request('status') === 'pending')>Menunggu ACC PA</option>
                        <option value="approved" @selected(request('status') === 'approved')>Disetujui PA</option>
                        <option value="revision" @selected(request('status') === 'revision')>Perlu Revisi</option>
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">Filter</button>
                    @if(request()->hasAny(['search', 'study_program', 'entry_year', 'advisor_id', 'status', 'period_id']))
                        <a href="{{ route('perwalian.monitoring.index') }}" class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center">Reset</a>
                    @endif
                </div>
            </form>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-left">
                    <thead class="bg-slate-50/70 dark:bg-slate-800/50">
                        <tr>
                            <th class="px-4 sm:px-6 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Mahasiswa</th>
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Dosen PA</th>
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Status Perwalian</th>
                            <th class="px-4 sm:px-6 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($students as $student)
                            @php
                                $pa = $student->academicAdvisorAssignment;
                                $mandatorySession = $student->advisingSessions->firstWhere('session_type', \App\Models\AdvisingSession::TYPE_MANDATORY);
                                $consultationCount = $student->advisingSessions->where('session_type', \App\Models\AdvisingSession::TYPE_CONSULTATION)->count();
                            @endphp
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30">
                                <td class="px-4 sm:px-6 py-3.5">
                                    <p class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100">{{ $student->name }}</p>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                        {{ $student->identifier ?? '-' }} &middot; {{ $student->study_program ?? '-' }} ({{ $student->entry_year ?? '-' }})
                                    </p>
                                </td>
                                <td class="px-4 py-3.5 text-xs text-slate-700 dark:text-slate-200">
                                    {{ $pa?->advisor?->name ?? 'Belum Ditetapkan' }}
                                </td>
                                <td class="px-4 py-3.5">
                                    @if($mandatorySession)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $mandatorySession->status_badge_class }}">
                                            {{ $mandatorySession->status_label }}
                                        </span>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                                            {{ $mandatorySession->session_type_label }} &middot; {{ $mandatorySession->session_date->locale('id')->translatedFormat('d M Y') }}
                                            @if($consultationCount > 0)
                                                &middot; +{{ $consultationCount }} konsultasi
                                            @endif
                                        </p>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60">
                                            Belum Perwalian
                                        </span>
                                        @if($consultationCount > 0)
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">+{{ $consultationCount }} konsultasi insidental</p>
                                        @endif
                                    @endif
                                </td>
                                <td class="px-4 sm:px-6 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <a href="{{ route('perwalian.control-card', ['student' => $student->id, 'period_id' => $selectedPeriod?->id]) }}" target="_blank" class="h-8 px-2.5 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center">
                                            Kartu PDF
                                        </a>
                                        @if(!$mandatorySession || $mandatorySession->status !== 'approved')
                                            <form action="{{ route('perwalian.monitoring.remind', $student) }}" method="POST">
                                                @csrf
                                                @if($selectedPeriod)
                                                    <input type="hidden" name="period_id" value="{{ $selectedPeriod->id }}" />
                                                @endif
                                                <button type="submit" class="h-8 px-3 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:hover:bg-emerald-900/50 dark:text-emerald-300 dark:border-emerald-800/60 text-xs font-semibold cursor-pointer">
                                                    Ingatkan WA
                                                </button>
                                            </form>
                                        @endif
                                    </div>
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
    </div>
</x-app-layout>

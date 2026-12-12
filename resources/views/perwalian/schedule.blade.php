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
                    @if($isManager)
                        Kelola jadwal perwalian per Dosen Wali (PA) dan rentang pelaksanaan perwalian wajib per periode.
                    @elseif($user->role === 'dosen')
                        Lihat jadwal perwalian yang telah ditetapkan oleh Kaprodi untuk Anda dan program studi.
                    @else
                        Lihat jadwal perwalian Dosen Pembimbing Akademik (PA) Anda untuk kelas Reguler maupun Karyawan.
                    @endif
                </p>
            </div>
        </div>
    </x-slot>

    <div
        x-data="{
            scheduleTab: @js(request()->hasAny(['advisor_id', 'class_type', 'delivery_mode']) ? 'all' : 'mine'),
            mineClassFilter: 'all',
            slotModalOpen: false,
            slotEditing: false,
            slotAction: @js(route('perwalian.schedule.slots.store')),
            slotForm: {
                academic_period_id: @js((string) ($selectedPeriod?->id ?? $activePeriod?->id ?? '')),
                advisor_id: '',
                schedule_date: @js(now()->format('Y-m-d')),
                start_time: '09:00',
                end_time: '11:00',
                class_type: 'regular',
                delivery_mode: 'offline',
                location_or_link: '',
                notes: '',
            },
            openCreateSlot() {
                this.slotEditing = false;
                this.slotAction = @js(route('perwalian.schedule.slots.store'));
                this.slotForm = {
                    academic_period_id: @js((string) ($selectedPeriod?->id ?? $activePeriod?->id ?? '')),
                    advisor_id: '',
                    schedule_date: @js(now()->format('Y-m-d')),
                    start_time: '09:00',
                    end_time: '11:00',
                    class_type: 'regular',
                    delivery_mode: 'offline',
                    location_or_link: '',
                    notes: '',
                };
                this.slotModalOpen = true;
            },
            openEditSlot(item) {
                this.slotEditing = true;
                this.slotAction = item.updateUrl;
                this.slotForm = {
                    academic_period_id: String(item.academic_period_id),
                    advisor_id: String(item.advisor_id),
                    schedule_date: item.schedule_date,
                    start_time: item.start_time,
                    end_time: item.end_time || '',
                    class_type: item.class_type,
                    delivery_mode: item.delivery_mode,
                    location_or_link: item.location_or_link || '',
                    notes: item.notes || '',
                };
                this.slotModalOpen = true;
            },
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
            },
            adviseesByAdvisor: @js($adviseesByAdvisor ?? []),
            noteModalOpen: false,
            noteAction: '',
            noteSlot: { advisor_id: '', advisor_name: '', date_label: '', time_range: '', class_type: '', delivery_mode: '' },
            noteStudentSearch: '',
            selectedNoteStudent: null,
            noteForm: {
                student_id: '',
                session_type: @js(\App\Models\AdvisingSession::TYPE_MANDATORY),
                study_plan: '',
                advisor_notes: '',
            },
            openNoteModal(slot) {
                this.noteAction = slot.noteUrl;
                this.noteSlot = slot;
                this.noteStudentSearch = '';
                this.selectedNoteStudent = null;
                this.noteForm = {
                    student_id: '',
                    session_type: @js(\App\Models\AdvisingSession::TYPE_MANDATORY),
                    study_plan: `Perwalian terjadwal (${slot.date_label}, ${slot.time_range} - Kelas ${slot.class_type} / ${slot.delivery_mode})`,
                    advisor_notes: '',
                };
                this.noteModalOpen = true;
            },
            selectNoteStudent(st) {
                this.selectedNoteStudent = st;
                this.noteForm.student_id = String(st.id);
                if (st.existing_notes && this.noteForm.session_type === @js(\App\Models\AdvisingSession::TYPE_MANDATORY)) {
                    this.noteForm.advisor_notes = st.existing_notes;
                } else {
                    this.noteForm.advisor_notes = '';
                }
            },
            filteredAdvisees() {
                const list = this.adviseesByAdvisor[String(this.noteSlot.advisor_id)] || [];
                const q = (this.noteStudentSearch || '').trim().toLowerCase();
                if (!q) return list;
                return list.filter((s) =>
                    (s.name || '').toLowerCase().includes(q) ||
                    (s.identifier || '').toLowerCase().includes(q)
                );
            },
            onNoteStudentChange() {
                if (this.selectedNoteStudent && this.selectedNoteStudent.existing_notes && this.noteForm.session_type === @js(\App\Models\AdvisingSession::TYPE_MANDATORY)) {
                    this.noteForm.advisor_notes = this.selectedNoteStudent.existing_notes;
                }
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

        {{-- Unified Hero Summary Card + Tab Switcher (Mahasiswa & Dosen) --}}
        @if(! $isManager)
            @php
                $displayPeriod = $selectedPeriod ?? $activePeriod;
                $windowStatus = $displayPeriod?->advising_schedule_status;
                $windowBadge = match ($windowStatus) {
                    'open' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60',
                    'upcoming' => 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60',
                    'closed' => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60',
                    default => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
                };
                $windowIconWrap = match ($windowStatus) {
                    'open' => 'bg-emerald-50 text-emerald-600 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-400 dark:border-emerald-800/60',
                    'upcoming' => 'bg-blue-50 text-blue-600 border-blue-200 dark:bg-blue-950/40 dark:text-blue-400 dark:border-blue-800/60',
                    'closed' => 'bg-rose-50 text-rose-600 border-rose-200 dark:bg-rose-950/40 dark:text-rose-400 dark:border-rose-800/60',
                    default => 'bg-amber-50 text-amber-600 border-amber-200 dark:bg-amber-950/40 dark:text-amber-400 dark:border-amber-800/60',
                };

                $myAdviseeList = $user->role === 'dosen' ? ($adviseesByAdvisor[$user->id] ?? []) : [];
                $myAdviseeTotal = count($myAdviseeList);
                $myAdviseeDone = collect($myAdviseeList)->where('has_mandatory', true)->count();
                $myAdviseePct = $myAdviseeTotal > 0 ? (int) round($myAdviseeDone / $myAdviseeTotal * 100) : 0;
            @endphp

            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="p-5 sm:p-6 space-y-5">
                    {{-- Top Meta Row --}}
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700">
                                {{ $displayPeriod ? $displayPeriod->name : 'Belum Ada Periode' }}
                            </span>
                            @if($displayPeriod)
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $windowBadge }}">
                                    {{ $displayPeriod->advising_schedule_label }}
                                </span>
                            @endif
                        </div>

                        @if($periods->count() > 1)
                            <form method="GET" action="{{ route('perwalian.schedule.index') }}" class="shrink-0">
                                <select name="period_id" onchange="this.form.submit()" class="h-8 pl-3 pr-8 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20">
                                    @foreach($periods as $p)
                                        <option value="{{ $p->id }}" @selected($displayPeriod?->id === $p->id)>{{ $p->name }} {{ $p->is_active ? '(Aktif)' : '' }}</option>
                                    @endforeach
                                </select>
                            </form>
                        @endif
                    </div>

                    {{-- 2-Column Body --}}
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-0 items-center">
                        {{-- Left: Masa Pelaksanaan Perwalian --}}
                        <div class="lg:col-span-7 lg:pr-6 flex items-start gap-4">
                            <span class="w-12 h-12 rounded-2xl border flex items-center justify-center shrink-0 {{ $windowIconWrap }}">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                            </span>
                            <div class="min-w-0 space-y-1">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Masa Pelaksanaan Perwalian</p>
                                @if($displayPeriod && $displayPeriod->hasAdvisingSchedule())
                                    <h2 class="text-lg sm:text-xl font-bold text-slate-800 dark:text-slate-100">
                                        {{ $displayPeriod->advising_start_date->locale('id')->translatedFormat('d M Y') }}
                                        &ndash;
                                        {{ $displayPeriod->advising_end_date->locale('id')->translatedFormat('d M Y') }}
                                    </h2>
                                @else
                                    <h2 class="text-lg sm:text-xl font-bold text-slate-500 dark:text-slate-400">Belum Ditetapkan</h2>
                                @endif
                                <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                                    @if($displayPeriod?->advising_notes)
                                        {{ $displayPeriod->advising_notes }}
                                    @elseif($displayPeriod && $displayPeriod->hasAdvisingSchedule())
                                        Silakan ikuti jadwal perwalian yang telah ditetapkan oleh Kaprodi/Admin untuk periode {{ $displayPeriod->name }}.
                                    @else
                                        Rentang tanggal perwalian wajib untuk periode ini belum diumumkan oleh Kaprodi.
                                    @endif
                                </p>
                            </div>
                        </div>

                        {{-- Right: Advisor Info (Mahasiswa) or Advisee Progress (Dosen) --}}
                        <div class="lg:col-span-5 pt-4 lg:pt-0 border-t lg:border-t-0 lg:border-l border-slate-100 dark:border-slate-800 lg:pl-6 space-y-2.5">
                            @if($user->role === 'mahasiswa')
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Dosen Pembimbing Akademik (PA)</p>
                                @if($myAdvisorAssignment?->advisor)
                                    <div class="flex items-center gap-3.5">
                                        <img src="{{ $myAdvisorAssignment->advisor->avatar_url }}" alt="{{ $myAdvisorAssignment->advisor->name }}" class="w-11 h-11 rounded-2xl object-cover border border-slate-200 dark:border-slate-700 shrink-0">
                                        <div class="min-w-0">
                                            <p class="text-sm sm:text-base font-bold text-slate-800 dark:text-slate-100 truncate">{{ $myAdvisorAssignment->advisor->name }}</p>
                                            <p class="text-xs text-slate-500 dark:text-slate-400 font-mono mt-0.5">NIDN: {{ $myAdvisorAssignment->advisor->identifier ?? '-' }}</p>
                                        </div>
                                    </div>
                                @else
                                    <div class="p-3 rounded-xl bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/60">
                                        <p class="text-xs font-bold text-amber-800 dark:text-amber-300">Dosen PA Belum Ditetapkan</p>
                                        <p class="text-xs text-amber-700/90 dark:text-amber-300/80 mt-0.5">Silakan hubungi Kaprodi atau Admin Prodi.</p>
                                    </div>
                                @endif
                            @else
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Progres Perwalian Bimbingan</p>
                                <div class="space-y-2">
                                    <div class="flex items-baseline justify-between gap-2">
                                        <p class="text-lg font-bold text-slate-800 dark:text-slate-100 tabular-nums">
                                            {{ $myAdviseeDone }}<span class="text-xs font-medium text-slate-500 dark:text-slate-400">/{{ $myAdviseeTotal }} mahasiswa</span>
                                        </p>
                                        <span class="text-xs font-semibold text-emerald-700 dark:text-emerald-400 tabular-nums">{{ $myAdviseePct }}% selesai</span>
                                    </div>
                                    <div class="h-2 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                                        <div class="h-full rounded-full bg-emerald-600 transition-all" style="width: {{ $myAdviseePct }}%"></div>
                                    </div>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                        {{ $myAdvisorSchedules->count() }} sesi jadwal perwalian Anda pada periode ini
                                    </p>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Unified Footer: Action Links + Segmented Tab Switcher --}}
                <div class="px-5 sm:px-6 py-3.5 bg-slate-50/60 dark:bg-slate-800/40 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <a href="{{ route('perwalian.index') }}" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 text-white text-xs font-semibold shadow-sm inline-flex items-center justify-center gap-1.5 transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" /></svg>
                            Buka Workspace Perwalian
                        </a>
                        @if($user->role === 'mahasiswa' && $myAdvisorAssignment?->advisor)
                            <a href="{{ route('chat.show', $myAdvisorAssignment->advisor) }}" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 transition-colors">
                                <svg class="w-4 h-4 text-slate-500 dark:text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" /></svg>
                                Chat Dosen PA
                            </a>
                        @elseif($user->role === 'dosen')
                            <a href="{{ route('perwalian.students.index') }}" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 transition-colors">
                                <svg class="w-4 h-4 text-slate-500 dark:text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                Mahasiswa Bimbingan
                            </a>
                        @endif
                    </div>

                    {{-- Segmented Tab Switcher --}}
                    <div class="inline-flex items-center gap-1 p-1 rounded-xl bg-slate-200/70 dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700">
                        <button
                            type="button"
                            @click="scheduleTab = 'mine'"
                            :class="scheduleTab === 'mine'
                                ? 'bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 shadow-xs'
                                : 'text-slate-600 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200'"
                            class="h-8 px-3 rounded-lg text-xs font-semibold inline-flex items-center gap-1.5 transition-all cursor-pointer"
                        >
                            <span>{{ $user->role === 'mahasiswa' ? 'Jadwal Dosen PA' : 'Jadwal Anda' }}</span>
                            <span class="px-1.5 py-0.2 rounded-md text-[10px] font-bold bg-orange-100 text-orange-700 dark:bg-orange-950/60 dark:text-orange-300 tabular-nums">{{ $myAdvisorSchedules->count() }}</span>
                        </button>
                        <button
                            type="button"
                            @click="scheduleTab = 'all'"
                            :class="scheduleTab === 'all'
                                ? 'bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 shadow-xs'
                                : 'text-slate-600 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200'"
                            class="h-8 px-3 rounded-lg text-xs font-semibold inline-flex items-center gap-1.5 transition-all cursor-pointer"
                        >
                            <span>Semua Jadwal Prodi</span>
                            <span class="px-1.5 py-0.2 rounded-md text-[10px] font-bold bg-slate-200/80 text-slate-700 dark:bg-slate-700 dark:text-slate-200 tabular-nums">{{ $advisorSchedules->count() }}</span>
                        </button>
                    </div>
                </div>
            </section>

            {{-- Tab 1: Personal Schedule Cards --}}
            <section x-show="scheduleTab === 'mine'" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-5 py-4 sm:px-6 border-b border-slate-200/80 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">
                            {{ $user->role === 'mahasiswa' ? 'Jadwal Perwalian Dosen PA Anda' : 'Jadwal Perwalian Anda' }}
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            @if($user->role === 'mahasiswa')
                                Pilih slot waktu yang sesuai dengan kelas Anda (Reguler / Karyawan).
                            @else
                                Klik <strong>Isi Catatan Perwalian</strong> pada sesi jadwal untuk mencatat hasil bimbingan langsung ke Kartu Kendali mahasiswa.
                            @endif
                        </p>
                    </div>

                    @if($myAdvisorSchedules->count() > 1)
                        <div class="inline-flex items-center gap-1 p-1 rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200/70 dark:border-slate-700 shrink-0 self-start sm:self-auto">
                            <button type="button" @click="mineClassFilter = 'all'" :class="mineClassFilter === 'all' ? 'bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 shadow-xs' : 'text-slate-500 dark:text-slate-400'" class="h-7 px-2.5 rounded-lg text-[11px] font-semibold cursor-pointer transition-all">Semua</button>
                            <button type="button" @click="mineClassFilter = 'regular'" :class="mineClassFilter === 'regular' ? 'bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 shadow-xs' : 'text-slate-500 dark:text-slate-400'" class="h-7 px-2.5 rounded-lg text-[11px] font-semibold cursor-pointer transition-all">Reguler</button>
                            <button type="button" @click="mineClassFilter = 'karyawan'" :class="mineClassFilter === 'karyawan' ? 'bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 shadow-xs' : 'text-slate-500 dark:text-slate-400'" class="h-7 px-2.5 rounded-lg text-[11px] font-semibold cursor-pointer transition-all">Karyawan</button>
                        </div>
                    @endif
                </div>

                @if($myAdvisorSchedules->isNotEmpty())
                    <div class="p-5 sm:p-6 grid grid-cols-1 lg:grid-cols-2 gap-4">
                        @foreach($myAdvisorSchedules as $slot)
                            @php
                                $isToday = $slot->schedule_date->isToday();
                                $isPast = $slot->schedule_date->isPast() && ! $isToday;
                            @endphp
                            <article
                                x-show="mineClassFilter === 'all' || mineClassFilter === '{{ $slot->class_type }}' || '{{ $slot->class_type }}' === 'both'"
                                class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 hover:border-orange-200 dark:hover:border-orange-800/60 transition-colors flex flex-col justify-between overflow-hidden shadow-xs"
                            >
                                <div class="p-4 sm:p-5 flex items-start gap-4">
                                    {{-- Calendar Date Block --}}
                                    <div class="w-16 shrink-0 rounded-xl border border-slate-200 dark:border-slate-700 overflow-hidden text-center bg-slate-50/70 dark:bg-slate-800/40">
                                        <div class="bg-orange-600 text-white text-[10px] font-bold uppercase tracking-wider py-1">
                                            {{ $slot->schedule_date->locale('id')->translatedFormat('M') }}
                                        </div>
                                        <div class="py-1.5">
                                            <p class="text-xl font-bold text-slate-800 dark:text-slate-100 leading-none tabular-nums">{{ $slot->schedule_date->format('d') }}</p>
                                            <p class="text-[10px] font-semibold text-slate-500 dark:text-slate-400 mt-1 truncate px-1">{{ $slot->day_name }}</p>
                                        </div>
                                    </div>

                                    {{-- Slot Details --}}
                                    <div class="min-w-0 flex-1 space-y-2.5">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                @php
                                                    $classBadgeClass = match ($slot->class_type) {
                                                        'karyawan' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
                                                        'both' => 'bg-orange-50 text-orange-800 border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800/60',
                                                        default => 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60',
                                                    };
                                                @endphp
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $classBadgeClass }}">
                                                    {{ $slot->class_type_label }}
                                                </span>
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $slot->delivery_mode === 'online' ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700' }}">
                                                    {{ $slot->delivery_mode_label }}
                                                </span>
                                            </div>

                                            @if($isToday)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                                                    Hari Ini
                                                </span>
                                            @elseif($isPast)
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-500 border border-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700">
                                                    Selesai
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-blue-50 text-blue-700 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60">
                                                    Akan Datang
                                                </span>
                                            @endif
                                        </div>

                                        <div class="space-y-1.5 text-xs text-slate-600 dark:text-slate-300">
                                            <div class="flex items-center gap-2 font-semibold text-slate-800 dark:text-slate-100">
                                                <svg class="w-4 h-4 text-orange-600 dark:text-orange-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                                <span class="tabular-nums">{{ $slot->time_range }}</span>
                                                <span class="text-slate-400 font-normal">&middot; {{ $slot->schedule_date->locale('id')->translatedFormat('d M Y') }}</span>
                                            </div>
                                            @if($slot->location_or_link)
                                                <div class="flex items-center gap-2 min-w-0">
                                                    <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                                    @if(str_starts_with($slot->location_or_link, 'http'))
                                                        <a href="{{ $slot->location_or_link }}" target="_blank" rel="noopener noreferrer" class="text-blue-600 dark:text-blue-400 hover:underline truncate">{{ $slot->location_or_link }}</a>
                                                    @else
                                                        <span class="truncate">{{ $slot->location_or_link }}</span>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>

                                        @if($slot->notes)
                                            <p class="p-2.5 rounded-xl bg-slate-50/80 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-700/80 text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                                                {{ $slot->notes }}
                                            </p>
                                        @endif
                                    </div>
                                </div>

                                @if(($user->role === 'dosen' && (int) $slot->advisor_id === (int) $user->id) || ($user->role === 'mahasiswa' && $slot->location_or_link && str_starts_with($slot->location_or_link, 'http')))
                                    <div class="px-4 sm:px-5 py-3 bg-slate-50/60 dark:bg-slate-800/40 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between gap-2">
                                        @if($user->role === 'dosen' && (int) $slot->advisor_id === (int) $user->id)
                                            <span class="text-[11px] text-slate-500 dark:text-slate-400">Catat hasil bimbingan ke Kartu Kendali</span>
                                            <button
                                                type="button"
                                                @click="openNoteModal(@js([
                                                    'noteUrl' => route('perwalian.schedule.slots.notes.store', $slot),
                                                    'advisor_id' => $slot->advisor_id,
                                                    'advisor_name' => $slot->advisor?->name ?? '-',
                                                    'date_label' => $slot->day_name . ', ' . $slot->schedule_date->locale('id')->translatedFormat('d M Y'),
                                                    'time_range' => $slot->time_range,
                                                    'class_type' => $slot->class_type_label,
                                                    'delivery_mode' => $slot->delivery_mode_label,
                                                ]))"
                                                class="h-9 px-3.5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold inline-flex items-center gap-1.5 shadow-xs cursor-pointer shrink-0 transition-colors"
                                            >
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                                                Isi Catatan Perwalian
                                            </button>
                                        @elseif($user->role === 'mahasiswa' && $slot->location_or_link && str_starts_with($slot->location_or_link, 'http'))
                                            <span class="text-[11px] text-slate-500 dark:text-slate-400">Pertemuan daring</span>
                                            <a href="{{ $slot->location_or_link }}" target="_blank" rel="noopener noreferrer" class="h-9 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors">
                                                <svg class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" /></svg>
                                                Buka Link Pertemuan
                                            </a>
                                        @endif
                                    </div>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="p-10 text-center space-y-2">
                        <span class="w-11 h-11 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-400 inline-flex items-center justify-center mx-auto">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                        </span>
                        <p class="text-sm font-bold text-slate-800 dark:text-slate-100">Belum Ada Jadwal Terdaftar</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400 max-w-md mx-auto">
                            Belum ada jadwal spesifik yang ditetapkan untuk {{ $user->role === 'mahasiswa' ? 'Dosen PA Anda' : 'Anda' }} pada periode ini. Anda tetap dapat memeriksa tab <strong>Semua Jadwal Prodi</strong>.
                        </p>
                    </div>
                @endif
            </section>
        @endif

        {{-- Per-Advisor Schedule Board (All Roles View, CRUD for Kaprodi/Admin) --}}
        <section
            @if(! $isManager)
                x-show="scheduleTab === 'all'"
                @if(! request()->hasAny(['advisor_id', 'class_type', 'delivery_mode'])) x-cloak @endif
            @endif
            class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden"
        >
            {{-- Tier 1 --}}
            <div class="p-4 sm:px-6 sm:py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Jadwal Perwalian per Dosen Wali (PA)</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Periode: <strong class="text-slate-700 dark:text-slate-200">{{ $selectedPeriod?->name ?? 'Semua Periode' }}</strong>
                        &middot; {{ $advisorSchedules->count() }} jadwal tercatat
                    </p>
                </div>

                @if($isManager)
                    <button
                        type="button"
                        @click="openCreateSlot()"
                        class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center justify-center gap-1.5 cursor-pointer shrink-0"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                        Tambah Jadwal Dosen PA
                    </button>
                @endif
            </div>

            {{-- Tier 2 Filters --}}
            <form method="GET" action="{{ route('perwalian.schedule.index') }}" class="px-4 sm:px-6 py-3.5 border-t border-b border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40 flex flex-wrap items-center gap-2.5">
                <select name="period_id" class="w-full sm:w-auto min-w-[175px] h-10 pl-3.5 pr-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200">
                    @foreach($periods as $p)
                        <option value="{{ $p->id }}" @selected($selectedPeriod?->id === $p->id)>{{ $p->name }}</option>
                    @endforeach
                </select>
                <select name="advisor_id" class="w-full sm:w-auto min-w-[190px] h-10 pl-3.5 pr-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200">
                    <option value="">Semua Dosen Wali</option>
                    @foreach($advisors as $adv)
                        <option value="{{ $adv->id }}" @selected((int) request('advisor_id') === $adv->id)>{{ $adv->name }}</option>
                    @endforeach
                </select>
                <select name="class_type" class="w-full sm:w-auto min-w-[150px] h-10 pl-3.5 pr-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200">
                    <option value="">Semua Kelas</option>
                    @foreach(\App\Models\AdvisingSchedule::CLASS_TYPES as $val => $label)
                        <option value="{{ $val }}" @selected(request('class_type') === $val)>{{ $label }}</option>
                    @endforeach
                </select>
                <select name="delivery_mode" class="w-full sm:w-auto min-w-[160px] h-10 pl-3.5 pr-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200">
                    <option value="">Semua Pelaksanaan</option>
                    @foreach(\App\Models\AdvisingSchedule::DELIVERY_MODES as $val => $label)
                        <option value="{{ $val }}" @selected(request('delivery_mode') === $val)>{{ $label }}</option>
                    @endforeach
                </select>
                <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">
                    Filter
                </button>
                @if(request()->hasAny(['advisor_id', 'class_type', 'delivery_mode', 'period_id']))
                    <a href="{{ route('perwalian.schedule.index') }}" class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center">
                        Reset
                    </a>
                @endif
            </form>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-left text-xs">
                    <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                        <tr>
                            <th class="px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Dosen Wali (PA)</th>
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Hari &amp; Tanggal</th>
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Jam</th>
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Jenis Kelas</th>
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Pelaksanaan</th>
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Ruang / Link</th>
                            @if($isManager || $user->role === 'dosen')
                                <th class="px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($advisorSchedules as $slot)
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/20">
                                <td class="px-5 py-3.5">
                                    <p class="font-bold text-slate-800 dark:text-slate-100">{{ $slot->advisor?->name ?? '-' }}</p>
                                    @if($slot->notes)
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate max-w-xs">{{ $slot->notes }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap font-semibold text-slate-700 dark:text-slate-200">
                                    {{ $slot->day_name }}, {{ $slot->schedule_date->locale('id')->translatedFormat('d M Y') }}
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap text-slate-700 dark:text-slate-200 tabular-nums">
                                    {{ $slot->time_range }}
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    @php
                                        $tableClassBadge = match ($slot->class_type) {
                                            'karyawan' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
                                            'both' => 'bg-orange-50 text-orange-800 border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800/60',
                                            default => 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60',
                                        };
                                    @endphp
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $tableClassBadge }}">
                                        {{ $slot->class_type_label }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $slot->delivery_mode === 'online' ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700' }}">
                                        {{ $slot->delivery_mode_label }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-slate-600 dark:text-slate-300 max-w-xs truncate">
                                    @if($slot->location_or_link && str_starts_with($slot->location_or_link, 'http'))
                                        <a href="{{ $slot->location_or_link }}" target="_blank" rel="noopener noreferrer" class="text-blue-600 dark:text-blue-400 hover:underline">
                                            {{ $slot->location_or_link }}
                                        </a>
                                    @else
                                        {{ $slot->location_or_link ?: '-' }}
                                    @endif
                                </td>
                                @if($isManager || $user->role === 'dosen')
                                    <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            @if($isManager || (int) $slot->advisor_id === (int) $user->id)
                                                <button
                                                    type="button"
                                                    @click="openNoteModal(@js([
                                                        'noteUrl' => route('perwalian.schedule.slots.notes.store', $slot),
                                                        'advisor_id' => $slot->advisor_id,
                                                        'advisor_name' => $slot->advisor?->name ?? '-',
                                                        'date_label' => $slot->day_name . ', ' . $slot->schedule_date->locale('id')->translatedFormat('d M Y'),
                                                        'time_range' => $slot->time_range,
                                                        'class_type' => $slot->class_type_label,
                                                        'delivery_mode' => $slot->delivery_mode_label,
                                                    ]))"
                                                    class="h-8 px-2.5 rounded-lg bg-orange-50 hover:bg-orange-100 text-orange-700 border border-orange-200 dark:bg-orange-950/40 dark:hover:bg-orange-900/50 dark:text-orange-300 dark:border-orange-800/60 text-xs font-semibold cursor-pointer"
                                                >
                                                    Isi Catatan
                                                </button>
                                            @endif
                                            @if($isManager)
                                                <button
                                                    type="button"
                                                    @click="openEditSlot(@js([
                                                        'updateUrl' => route('perwalian.schedule.slots.update', $slot),
                                                        'academic_period_id' => $slot->academic_period_id,
                                                        'advisor_id' => $slot->advisor_id,
                                                        'schedule_date' => $slot->schedule_date->format('Y-m-d'),
                                                        'start_time' => $slot->start_time,
                                                        'end_time' => $slot->end_time,
                                                        'class_type' => $slot->class_type,
                                                        'delivery_mode' => $slot->delivery_mode,
                                                        'location_or_link' => $slot->location_or_link,
                                                        'notes' => $slot->notes,
                                                    ]))"
                                                    class="h-8 px-2.5 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer"
                                                >
                                                    Edit
                                                </button>
                                                <form action="{{ route('perwalian.schedule.slots.destroy', $slot) }}" method="POST" onsubmit="return confirm('Hapus jadwal perwalian ini?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="h-8 px-2.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 dark:text-rose-300 dark:border-rose-800/60 text-xs font-semibold cursor-pointer">
                                                        Hapus
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ ($isManager || $user->role === 'dosen') ? 7 : 6 }}" class="px-5 py-8 text-center text-xs text-slate-500 dark:text-slate-400">
                                    Belum ada jadwal perwalian dosen wali pada periode atau filter ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Manager Only: Period Window Management --}}
        @if($isManager)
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
                                    Rentang Periode Perwalian Wajib: {{ $activePeriod->name }}
                                </h2>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $activeBadgeClass }}">
                                    {{ $activePeriod->advising_schedule_label }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                Batas tanggal dibukanya pengajuan perwalian wajib mahasiswa (1x per semester) secara umum.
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
                                <input id="active_advising_start_date" type="date" name="advising_start_date" value="{{ old('advising_start_date', $activePeriod->advising_start_date?->format('Y-m-d')) }}" class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100" />
                            </div>
                            <div>
                                <label for="active_advising_end_date" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Batas Akhir Perwalian</label>
                                <input id="active_advising_end_date" type="date" name="advising_end_date" value="{{ old('advising_end_date', $activePeriod->advising_end_date?->format('Y-m-d')) }}" class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100" />
                            </div>
                            <div class="sm:col-span-2 lg:col-span-1">
                                <label for="active_advising_notes" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Catatan / Pengumuman Jadwal</label>
                                <input id="active_advising_notes" type="text" name="advising_notes" value="{{ old('advising_notes', $activePeriod->advising_notes) }}" placeholder="Misal: Wajib dilaksanakan sebelum pengisian KRS SIAKAD." class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100" />
                            </div>
                        </div>

                        <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
                            <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                Mahasiswa dapat mengajukan perwalian semester 1x pada rentang jadwal yang dibuka.
                            </p>
                            <div class="flex items-center gap-2">
                                @if($activePeriod->hasAdvisingSchedule())
                                    <button type="button" onclick="document.getElementById('resetActiveScheduleForm').submit();" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">
                                        Kosongkan Jadwal
                                    </button>
                                @endif
                                <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 cursor-pointer">
                                    Simpan Rentang Periode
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
                        <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Riwayat Rentang Jadwal per Periode</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Kelola rentang tanggal perwalian wajib untuk seluruh periode akademik.</p>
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
                                <th class="px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach($periods as $period)
                                @php
                                    $status = $period->advising_schedule_status;
                                    $badgeClass = match ($status) {
                                        'open' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60',
                                        'upcoming' => 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60',
                                        'closed' => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60',
                                        default => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
                                    };
                                    $counts = $sessionCounts->get($period->id, ['total' => 0]);
                                @endphp
                                <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/20">
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        <span class="font-bold text-slate-800 dark:text-slate-100">{{ $period->name }}</span>
                                        <span class="ml-1 text-[11px] font-mono text-slate-400">({{ $period->code }})</span>
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap text-slate-700 dark:text-slate-200">
                                        @if($period->hasAdvisingSchedule())
                                            {{ $period->advising_start_date->locale('id')->translatedFormat('d M Y') }} &ndash; {{ $period->advising_end_date->locale('id')->translatedFormat('d M Y') }}
                                        @else
                                            <span class="text-slate-400">Belum ditetapkan</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $badgeClass }}">
                                            {{ $period->advising_schedule_label }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap text-slate-700 dark:text-slate-200 tabular-nums">
                                        <strong>{{ $counts['total'] }}</strong> perwalian tercatat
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
                                            Atur Rentang
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- Create / Edit Advisor Schedule Slot Modal --}}
            <div x-show="slotModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs" role="dialog" aria-modal="true">
                <div @click.away="slotModalOpen = false" class="w-full max-w-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-bold text-slate-800 dark:text-slate-100" x-text="slotEditing ? 'Edit Jadwal Dosen Wali' : 'Tambah Jadwal Dosen Wali'"></h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Jadwal akan langsung tampil pada menu Jadwal Perwalian mahasiswa &amp; dosen terkait.</p>
                        </div>
                        <button type="button" @click="slotModalOpen = false" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    </div>

                    <form :action="slotAction" method="POST" class="p-5 space-y-4">
                        @csrf
                        <template x-if="slotEditing">
                            <input type="hidden" name="_method" value="PUT">
                        </template>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Periode Akademik</label>
                                <select name="academic_period_id" x-model="slotForm.academic_period_id" required class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100">
                                    @foreach($periods as $p)
                                        <option value="{{ $p->id }}">{{ $p->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Dosen Wali (PA)</label>
                                <select name="advisor_id" x-model="slotForm.advisor_id" required class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100">
                                    <option value="">-- Pilih Dosen Wali --</option>
                                    @foreach($advisors as $adv)
                                        <option value="{{ $adv->id }}">{{ $adv->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Tanggal (Hari Otomatis)</label>
                                <input type="date" name="schedule_date" x-model="slotForm.schedule_date" required class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Jam Mulai</label>
                                <input type="time" name="start_time" x-model="slotForm.start_time" required class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Jam Selesai</label>
                                <input type="time" name="end_time" x-model="slotForm.end_time" class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Jenis Kelas</label>
                                <select name="class_type" x-model="slotForm.class_type" required class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100">
                                    @foreach(\App\Models\AdvisingSchedule::CLASS_TYPES as $val => $label)
                                        <option value="{{ $val }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Pelaksanaan</label>
                                <select name="delivery_mode" x-model="slotForm.delivery_mode" required class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100">
                                    @foreach(\App\Models\AdvisingSchedule::DELIVERY_MODES as $val => $label)
                                        <option value="{{ $val }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1" x-text="slotForm.delivery_mode === 'online' ? 'Link Meeting (Zoom / Google Meet)' : 'Ruangan / Lokasi Pertemuan'"></label>
                            <input type="text" name="location_or_link" x-model="slotForm.location_or_link" :placeholder="slotForm.delivery_mode === 'online' ? 'https://meet.google.com/...' : 'Ruang Dosen Fasilkom Lt. 2'" class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100" />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Catatan Tambahan (Opsional)</label>
                            <textarea name="notes" x-model="slotForm.notes" rows="2" placeholder="Misal: Mahasiswa harap membawa draft rencana KRS." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100"></textarea>
                        </div>

                        <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-2">
                            <button type="button" @click="slotModalOpen = false" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                            <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">Simpan Jadwal</button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Edit Modal for Period Window --}}
            <div x-show="editModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs" role="dialog" aria-modal="true">
                <div @click.away="editModalOpen = false" class="w-full max-w-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Atur Rentang Periode Perwalian</h3>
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
                            <textarea name="advising_notes" x-model="modalPeriod.notes" rows="2" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100"></textarea>
                        </div>

                        <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-2">
                            <button type="button" @click="editModalOpen = false" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                            <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">Simpan Jadwal</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        {{-- Isi Catatan Perwalian Modal (Dosen PA & Manager) --}}
        @if($isManager || $user->role === 'dosen')
            <div x-show="noteModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs" role="dialog" aria-modal="true">
                <div @click.away="noteModalOpen = false" class="w-full max-w-2xl max-h-[90vh] flex flex-col bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between shrink-0">
                        <div>
                            <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Isi Catatan Perwalian</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400" x-text="noteSlot.advisor_name + ' · ' + noteSlot.date_label + ' (' + noteSlot.time_range + ')'"></p>
                        </div>
                        <button type="button" @click="noteModalOpen = false" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    </div>

                    {{-- Step 1: Searchable Student List with Direct Action Buttons --}}
                    <div x-show="!selectedNoteStudent" class="p-5 space-y-4 overflow-y-auto">
                        <div class="relative">
                            <svg class="w-4 h-4 text-slate-400 pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                            <input
                                type="text"
                                x-model="noteStudentSearch"
                                placeholder="Cari nama atau NPM mahasiswa bimbingan..."
                                class="w-full h-10 pl-10 pr-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                            />
                        </div>

                        <div class="rounded-xl border border-slate-200 dark:border-slate-800 divide-y divide-slate-100 dark:divide-slate-800 max-h-96 overflow-y-auto">
                            <template x-if="filteredAdvisees().length === 0">
                                <div class="p-6 text-center text-xs text-slate-500 dark:text-slate-400">
                                    Tidak ada mahasiswa bimbingan yang cocok pada Dosen PA ini.
                                </div>
                            </template>
                            <template x-for="st in filteredAdvisees()" :key="st.id">
                                <div class="px-4 py-3 flex items-center justify-between gap-3 hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate" x-text="st.name"></p>
                                            <span
                                                class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold border"
                                                :class="st.has_mandatory
                                                    ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60'
                                                    : 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700'"
                                                x-text="st.has_mandatory ? 'Sudah Perwalian' : 'Belum Perwalian'"
                                            ></span>
                                        </div>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400 font-mono mt-0.5" x-text="st.identifier + ' · Angkatan ' + st.entry_year"></p>
                                    </div>
                                    <button
                                        type="button"
                                        @click="selectNoteStudent(st)"
                                        :class="st.has_mandatory
                                            ? 'bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700'
                                            : 'bg-orange-600 hover:bg-orange-700 text-white shadow-xs'"
                                        class="h-8 px-3 rounded-lg text-xs font-semibold inline-flex items-center gap-1.5 shrink-0 cursor-pointer transition-colors"
                                        x-text="st.has_mandatory ? 'Edit Catatan' : 'Isi Catatan'"
                                    ></button>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Step 2: Fill Note Form for Selected Student --}}
                    <form x-show="selectedNoteStudent" x-cloak :action="noteAction" method="POST" class="p-5 space-y-4 overflow-y-auto">
                        @csrf
                        <input type="hidden" name="student_id" :value="noteForm.student_id">

                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate" x-text="selectedNoteStudent ? selectedNoteStudent.name : ''"></p>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 font-mono" x-text="selectedNoteStudent ? (selectedNoteStudent.identifier + ' · Angkatan ' + selectedNoteStudent.entry_year) : ''"></p>
                            </div>
                            <button
                                type="button"
                                @click="selectedNoteStudent = null"
                                class="h-8 px-3 rounded-lg bg-white hover:bg-slate-100 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold shrink-0 cursor-pointer"
                            >
                                Ganti Mahasiswa
                            </button>
                        </div>

                        <div class="p-3 rounded-xl bg-blue-50/70 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-800/60 text-xs text-blue-800 dark:text-blue-200">
                            Catatan yang disimpan di sini akan langsung masuk ke dalam <strong>Kartu Kendali Perwalian (PDF)</strong> mahasiswa.
                        </div>

                        <input type="hidden" name="session_type" value="{{ \App\Models\AdvisingSession::TYPE_MANDATORY }}">

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Catatan Perwalian</label>
                            <textarea name="advisor_notes" x-model="noteForm.advisor_notes" rows="4" required placeholder="Tuliskan hasil evaluasi studi, arahan KRS, atau catatan penting untuk mahasiswa..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100"></textarea>
                        </div>

                        <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-2">
                            <button type="button" @click="noteModalOpen = false" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                            <button type="submit" :disabled="!noteForm.student_id" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 disabled:opacity-50 text-white text-xs font-semibold shadow-sm cursor-pointer disabled:cursor-not-allowed">Simpan ke Kartu Perwalian</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>

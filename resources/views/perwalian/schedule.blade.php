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

        {{-- Active Period Window Banner (for Mahasiswa & Dosen) --}}
        @if(! $isManager && $activePeriod)
            @php
                $windowStatus = $activePeriod->advising_schedule_status;
                $windowBadge = match ($windowStatus) {
                    'open' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60',
                    'upcoming' => 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60',
                    'closed' => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60',
                    default => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
                };
            @endphp
            <section class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Periode {{ $activePeriod->name }}</span>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $windowBadge }}">
                            {{ $activePeriod->advising_schedule_label }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-600 dark:text-slate-300">
                        @if($activePeriod->hasAdvisingSchedule())
                            Masa pengajuan perwalian wajib:
                            <strong class="text-slate-800 dark:text-slate-100">
                                {{ $activePeriod->advising_start_date->locale('id')->translatedFormat('d M Y') }}
                                &ndash;
                                {{ $activePeriod->advising_end_date->locale('id')->translatedFormat('d M Y') }}
                            </strong>
                        @else
                            Rentang tanggal perwalian wajib untuk periode ini belum diumumkan oleh Kaprodi.
                        @endif
                    </p>
                    @if($activePeriod->advising_notes)
                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ $activePeriod->advising_notes }}</p>
                    @endif
                </div>
                <a href="{{ route('perwalian.index') }}" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center justify-center shrink-0">
                    Buka Workspace Perwalian
                </a>
            </section>
        @endif

        {{-- Highlighted Personal Schedule Card (Mahasiswa's PA / Dosen's Own Schedule) --}}
        @if(! $isManager)
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-5 py-4 sm:px-6 border-b border-slate-200/80 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">
                            @if($user->role === 'mahasiswa')
                                Jadwal Perwalian Dosen PA Anda
                            @else
                                Jadwal Perwalian Anda
                            @endif
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            @if($user->role === 'mahasiswa')
                                @if($myAdvisorAssignment?->advisor)
                                    Dosen Pembimbing Akademik: <strong class="text-slate-700 dark:text-slate-200">{{ $myAdvisorAssignment->advisor->name }}</strong>
                                @else
                                    Dosen PA Anda belum ditetapkan. Silakan hubungi Kaprodi/Admin.
                                @endif
                            @else
                                Daftar jadwal perwalian yang dijadwalkan untuk Anda sebagai Dosen Wali (PA).
                            @endif
                        </p>
                    </div>
                    <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">{{ $myAdvisorSchedules->count() }} jadwal</span>
                </div>

                @if($myAdvisorSchedules->isNotEmpty())
                    <div class="p-5 sm:p-6 grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($myAdvisorSchedules as $slot)
                            <div class="p-4 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 space-y-2.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="text-sm font-bold text-slate-800 dark:text-slate-100">
                                        {{ $slot->day_name }}, {{ $slot->schedule_date->locale('id')->translatedFormat('d M Y') }}
                                    </span>
                                    <div class="flex items-center gap-1.5">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $slot->class_type === 'karyawan' ? 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60' : 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60' }}">
                                            {{ $slot->class_type_label }}
                                        </span>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $slot->delivery_mode === 'online' ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700' }}">
                                            {{ $slot->delivery_mode_label }}
                                        </span>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-4 text-xs text-slate-600 dark:text-slate-300">
                                    <span class="inline-flex items-center gap-1.5 font-semibold">
                                        <svg class="w-4 h-4 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                        {{ $slot->time_range }}
                                    </span>
                                    @if($slot->location_or_link)
                                        <span class="inline-flex items-center gap-1.5 min-w-0">
                                            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                            @if(str_starts_with($slot->location_or_link, 'http'))
                                                <a href="{{ $slot->location_or_link }}" target="_blank" rel="noopener noreferrer" class="text-blue-600 dark:text-blue-400 hover:underline truncate">{{ $slot->location_or_link }}</a>
                                            @else
                                                <span class="truncate">{{ $slot->location_or_link }}</span>
                                            @endif
                                        </span>
                                    @endif
                                </div>

                                @if($slot->notes)
                                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $slot->notes }}</p>
                                @endif

                                @if($user->role === 'dosen' && (int) $slot->advisor_id === (int) $user->id)
                                    <div class="pt-2 border-t border-slate-200/70 dark:border-slate-700/70 flex items-center justify-end">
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
                                            class="h-8 px-3 rounded-lg bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer"
                                        >
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                                            Isi Catatan Perwalian
                                        </button>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="p-6 text-center text-xs text-slate-500 dark:text-slate-400">
                        Belum ada jadwal spesifik yang ditetapkan untuk {{ $user->role === 'mahasiswa' ? 'Dosen PA Anda' : 'Anda' }} pada periode ini.
                    </div>
                @endif
            </section>
        @endif

        {{-- Per-Advisor Schedule Board (All Roles View, CRUD for Kaprodi/Admin) --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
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
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $slot->class_type === 'karyawan' ? 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60' : 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60' }}">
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
                                Konsultasi insidental tetap dapat diajukan mahasiswa kapan saja di luar jadwal wajib.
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
                                    $counts = $sessionCounts->get($period->id, ['total' => 0, 'approved' => 0]);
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
                                        <strong>{{ $counts['approved'] }}</strong>/{{ $counts['total'] }} ACC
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
                                                :class="st.mandatory_status === 'approved'
                                                    ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60'
                                                    : 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700'"
                                                x-text="st.mandatory_status === 'approved' ? 'Sudah ACC' : 'Belum ACC'"
                                            ></span>
                                        </div>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400 font-mono mt-0.5" x-text="st.identifier + ' · Angkatan ' + st.entry_year"></p>
                                    </div>
                                    <button
                                        type="button"
                                        @click="selectNoteStudent(st)"
                                        :class="st.mandatory_status === 'approved'
                                            ? 'bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700'
                                            : 'bg-orange-600 hover:bg-orange-700 text-white shadow-xs'"
                                        class="h-8 px-3 rounded-lg text-xs font-semibold inline-flex items-center gap-1.5 shrink-0 cursor-pointer transition-colors"
                                        x-text="st.mandatory_status === 'approved' ? 'Edit Catatan' : 'Isi Catatan'"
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
                            Catatan yang disimpan di sini akan langsung berstatus <strong>Disetujui PA (ACC)</strong> dan masuk ke dalam <strong>Kartu Kendali Perwalian (PDF)</strong> mahasiswa.
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Jenis Sesi Perwalian</label>
                            <select name="session_type" x-model="noteForm.session_type" @change="onNoteStudentChange()" required class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100">
                                <option value="{{ \App\Models\AdvisingSession::TYPE_MANDATORY }}">Perwalian Semester (Wajib)</option>
                                <option value="{{ \App\Models\AdvisingSession::TYPE_CONSULTATION }}">Konsultasi Insidental</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Ringkasan / Topik Perwalian</label>
                            <textarea name="study_plan" x-model="noteForm.study_plan" rows="2" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100"></textarea>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Catatan / Arahan Dosen PA (Masuk ke Kartu Perwalian)</label>
                            <textarea name="advisor_notes" x-model="noteForm.advisor_notes" rows="3" required placeholder="Tuliskan hasil evaluasi studi, arahan KRS, atau catatan penting untuk mahasiswa..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100"></textarea>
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

<x-app-layout>
    <x-slot name="header">
        <div class="w-full flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <x-breadcrumb :items="[
                    ['label' => 'Portal Modul', 'route' => route('portal.index')],
                    ['label' => 'Perwalian Akademik', 'route' => route('perwalian.index')],
                    ['label' => 'Perwalian', 'route' => null],
                ]" />
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                    Perwalian Semester Aktif
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    Pantau status perwalian berjalan, jadwal Dosen PA, dan lakukan absensi kehadiran perwalian.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a
                    href="{{ route('perwalian.academic-history') }}#riwayat-perwalian"
                    class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors"
                >
                    <svg class="w-4 h-4 text-slate-500 dark:text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    Riwayat Perwalian
                    @if(($totalHistoryCount ?? 0) > 0)
                        <span class="px-1.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200 tabular-nums">{{ $totalHistoryCount }}</span>
                    @endif
                </a>
                <a
                    data-tour="perwalian-student-card-btn"
                    href="{{ route('perwalian.control-card') }}"
                    target="_blank"
                    class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 transition-colors"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                    Cetak Kartu PDF
                </a>
            </div>
        </div>
    </x-slot>

    @php
        $mandatory = $mandatorySessionThisPeriod;
        $hasPa = (bool) ($assignment && $assignment->advisor);
        $hasSchedule = $activePeriod && $activePeriod->hasAdvisingSchedule();
        $submitted = (bool) $mandatory;

        if ($submitted) {
            $statusTitle = 'Sudah Perwalian';
            $statusDesc = 'Perwalian semester ini telah tercatat pada ' . $mandatory->session_date->locale('id')->translatedFormat('d M Y') . '. Kartu Kendali Perwalian siap dicetak.';
            $iconWrapClass = 'bg-emerald-50 text-emerald-600 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-400 dark:border-emerald-800/60';
            $titleClass = 'text-emerald-700 dark:text-emerald-400';
        } else {
            $statusTitle = 'Belum Perwalian';
            $statusDesc = $hasSchedule
                ? 'Jadwal perwalian wajib periode ' . $activePeriod->name . ': ' . $activePeriod->advising_start_date->locale('id')->translatedFormat('d M') . ' - ' . $activePeriod->advising_end_date->locale('id')->translatedFormat('d M Y') . '.'
                : 'Menunggu Kaprodi menetapkan jadwal perwalian untuk periode ' . ($activePeriod?->name ?? 'berjalan') . '.';
            $iconWrapClass = 'bg-rose-50 text-rose-600 border-rose-200 dark:bg-rose-950/40 dark:text-rose-400 dark:border-rose-800/60';
            $titleClass = 'text-rose-700 dark:text-rose-400';
        }

        $schedStatus = $activePeriod?->advising_schedule_status;
        $schedBadgeClass = match($schedStatus) {
            'open' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60',
            'closed' => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60',
            default => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
        };

        $attendanceMethodLabel = match ($attendanceThisPeriod?->check_in_method) {
            'qr' => 'QR Code',
            'pin' => 'PIN 6 Digit',
            'manual' => 'Manual Dosen PA',
            default => $attendanceThisPeriod?->check_in_method ? strtoupper($attendanceThisPeriod->check_in_method) : '-',
        };
    @endphp

    <div x-data="studentPerwalianActive()" class="w-full space-y-6">
        {{-- Flash Alerts --}}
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
                <p class="text-xs font-bold text-rose-800 dark:text-rose-200">Mohon periksa kembali isian berikut:</p>
                <ul class="list-disc list-inside text-xs text-rose-700 dark:text-rose-300 space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Card 1: Status Perwalian Semester Berjalan & Dosen PA --}}
        <section data-tour="perwalian-student-status" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="p-5 sm:p-6 space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $activePeriod ? 'bg-slate-100 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700' : 'bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60' }}">
                            {{ $activePeriod ? $activePeriod->name : 'Belum Ada Periode Aktif' }}
                        </span>
                        @if($activePeriod)
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $schedBadgeClass }}">
                                {{ $activePeriod->advising_schedule_label }}
                            </span>
                        @endif
                        @if($academicSnapshot)
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $academicSnapshot->krs_submitted ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60' }}">
                                {{ $academicSnapshot->krs_submitted ? 'Sudah KRS · ' . $academicSnapshot->krs_total_sks . ' SKS' : 'Belum KRS' }}
                            </span>
                        @endif
                    </div>
                    <span class="text-xs font-mono text-slate-500 dark:text-slate-400">NPM: {{ $user->identifier ?? '-' }}</span>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-0 items-center">
                    <div class="lg:col-span-7 lg:pr-6 flex items-start gap-4">
                        <span class="w-12 h-12 rounded-2xl border flex items-center justify-center shrink-0 {{ $iconWrapClass }}">
                            @if($submitted)
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7" /></svg>
                            @else
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
                            @endif
                        </span>
                        <div class="min-w-0 space-y-1.5">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Status Perwalian Semester Ini</p>
                            <h2 class="text-xl font-bold {{ $titleClass }}">{{ $statusTitle }}</h2>
                            <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">{{ $statusDesc }}</p>
                            @if($activePeriod?->advising_notes)
                                <p class="text-xs text-slate-500 dark:text-slate-400">Info Kaprodi: {{ $activePeriod->advising_notes }}</p>
                            @endif
                            @if($assignment && $activePeriod && !$mandatorySessionThisPeriod && $activePeriod->isAdvisingOpen())
                                <div class="pt-1.5">
                                    <button
                                        type="button"
                                        @click="openCreateSession()"
                                        class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-2 transition-colors cursor-pointer"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" /></svg>
                                        Isi Perwalian Semester
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="lg:col-span-5 pt-4 lg:pt-0 border-t lg:border-t-0 lg:border-l border-slate-100 dark:border-slate-800 lg:pl-6 space-y-3">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Dosen Pembimbing Akademik (PA)</p>

                        @if($hasPa)
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3.5 min-w-0">
                                    <img src="{{ $assignment->advisor->avatar_url }}" alt="{{ $assignment->advisor->name }}" class="w-11 h-11 rounded-2xl object-cover border border-slate-200 dark:border-slate-700 shrink-0">
                                    <div class="min-w-0">
                                        <p class="text-sm sm:text-base font-bold text-slate-800 dark:text-slate-100 truncate">{{ $assignment->advisor->name }}</p>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 font-mono mt-0.5">NIDN: {{ $assignment->advisor->identifier ?? '-' }}</p>
                                    </div>
                                </div>
                                <a
                                    href="{{ route('chat.show', $assignment->advisor) }}"
                                    class="h-9 px-3 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 shrink-0 transition-colors"
                                >
                                    <svg class="w-4 h-4 text-orange-600 dark:text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" /></svg>
                                    Chat Dosen PA
                                </a>
                            </div>
                        @else
                            <div class="p-3 rounded-xl bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/60">
                                <p class="text-xs font-bold text-amber-800 dark:text-amber-300">Dosen PA Belum Ditetapkan</p>
                                <p class="text-xs text-amber-700/90 dark:text-amber-300/80 mt-0.5">Hubungi Kaprodi atau Admin Prodi agar Dosen PA Anda segera dipetakan.</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        {{-- Main 2-Column Layout: Left (Absensi + Jadwal) | Right (Catatan Perwalian Semester Ini) --}}
        <section class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
            {{-- Left Column --}}
            <div class="xl:col-span-5 space-y-6">
                {{-- Absensi Perwalian --}}
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                    <div class="p-5 space-y-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-start gap-3">
                                <span class="w-10 h-10 rounded-xl border flex items-center justify-center shrink-0 {{ $attendanceThisPeriod ? 'bg-emerald-50 text-emerald-600 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-400 dark:border-emerald-800/60' : ($openAttendanceSession ? 'bg-blue-50 text-blue-600 border-blue-200 dark:bg-blue-950/40 dark:text-blue-400 dark:border-blue-800/60' : 'bg-slate-50 text-slate-600 border-slate-200 dark:bg-slate-800/60 dark:text-slate-300 dark:border-slate-700') }}">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" /></svg>
                                </span>
                                <div>
                                    <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Absensi Perwalian</h2>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Presensi QR Code atau 6 digit PIN Dosen PA.</p>
                                </div>
                            </div>

                            @if($attendanceThisPeriod)
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold border shrink-0 {{ $attendanceThisPeriod->status_badge_class }}">
                                    {{ $attendanceThisPeriod->status_label }}
                                </span>
                            @elseif($openAttendanceSession)
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold border shrink-0 bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                    Sesi Dibuka
                                </span>
                            @else
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold border shrink-0 bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700">
                                    Belum Absen
                                </span>
                            @endif
                        </div>

                        @if($attendanceThisPeriod)
                            <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="space-y-1 text-xs text-slate-600 dark:text-slate-300">
                                    <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1">
                                        <span>Waktu: <strong class="text-slate-800 dark:text-slate-100">{{ $attendanceThisPeriod->checked_in_at ? $attendanceThisPeriod->checked_in_at->locale('id')->translatedFormat('d M Y, H:i') . ' WIB' : '-' }}</strong></span>
                                        <span class="text-slate-300 dark:text-slate-600">&middot;</span>
                                        <span>Metode: <strong class="text-slate-800 dark:text-slate-100">{{ $attendanceMethodLabel }}</strong></span>
                                    </div>
                                    @if($attendanceThisPeriod->notes)
                                        <p class="text-xs text-slate-500 dark:text-slate-400">Catatan: {{ $attendanceThisPeriod->notes }}</p>
                                    @endif
                                </div>

                                @if($hasPa && $attendanceThisPeriod->status !== \App\Models\AdvisingAttendance::STATUS_HADIR)
                                    <button
                                        type="button"
                                        @click="showAttendanceForm = !showAttendanceForm"
                                        class="h-9 px-3 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold shrink-0 cursor-pointer transition-colors"
                                    >
                                        <span x-text="showAttendanceForm ? 'Tutup Form' : 'Input PIN Ulang'"></span>
                                    </button>
                                @endif
                            </div>
                        @elseif($openAttendanceSession)
                            <div class="p-3.5 rounded-xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/60 flex items-start gap-2.5">
                                <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                <div class="text-xs text-emerald-800 dark:text-emerald-200 space-y-0.5">
                                    <p class="font-bold">Sesi Absensi Sedang Dibuka oleh Dosen PA</p>
                                    <p>Input 6 digit PIN sebelum pukul <strong>{{ $openAttendanceSession->expires_at->format('H:i') }} WIB</strong> atau pindai QR Code.</p>
                                </div>
                            </div>
                        @elseif(!$hasPa)
                            <div class="p-3.5 rounded-xl bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/60">
                                <p class="text-xs font-semibold text-amber-800 dark:text-amber-300">Absensi tersedia setelah Dosen PA Anda ditetapkan oleh Kaprodi/Admin.</p>
                            </div>
                        @endif

                        @if($hasPa)
                            <form
                                x-show="showAttendanceForm"
                                x-cloak
                                action="{{ route('perwalian.attendance.check-in') }}"
                                method="POST"
                                class="space-y-3 pt-1"
                            >
                                @csrf
                                <input type="hidden" name="return_to" value="perwalian">

                                <div>
                                    <label for="pin_code" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">
                                        PIN Absensi (6 Digit)
                                    </label>
                                    <input
                                        id="pin_code"
                                        type="text"
                                        name="pin_code"
                                        required
                                        maxlength="8"
                                        inputmode="numeric"
                                        autocomplete="one-time-code"
                                        placeholder="482910"
                                        class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-center text-sm font-mono font-bold tracking-widest text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                                    />
                                </div>

                                <div>
                                    <label for="student_notes_att" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">
                                        Catatan / Pertanyaan (Opsional)
                                    </label>
                                    <input
                                        id="student_notes_att"
                                        type="text"
                                        name="student_notes"
                                        maxlength="1000"
                                        placeholder="Kendala KRS atau topik yang ingin dicatat..."
                                        class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                                    />
                                </div>

                                <button
                                    type="submit"
                                    class="w-full h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 text-white text-xs font-semibold shadow-sm inline-flex items-center justify-center gap-1.5 transition-colors cursor-pointer"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7" /></svg>
                                    Konfirmasi Hadir
                                </button>
                            </form>
                        @endif
                    </div>
                </div>

                {{-- Jadwal Perwalian Dosen PA --}}
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-200/80 dark:border-slate-800 flex items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Jadwal Perwalian Dosen PA</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Periode {{ $activePeriod?->name ?? 'berjalan' }}.</p>
                        </div>
                        <a href="{{ route('perwalian.schedule.index') }}" class="text-xs font-semibold text-orange-600 hover:text-orange-700 dark:text-orange-400 dark:hover:text-orange-300 whitespace-nowrap">
                            Lihat Semua
                        </a>
                    </div>

                    <div class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($advisorSchedules as $sched)
                            <div class="p-4 sm:p-5 space-y-2.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <p class="text-sm font-bold text-slate-800 dark:text-slate-100">
                                            {{ $sched->day_name }}, {{ $sched->schedule_date->locale('id')->translatedFormat('d M Y') }}
                                        </p>
                                        <p class="text-xs font-mono text-slate-500 dark:text-slate-400 mt-0.5">{{ $sched->time_range }}</p>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700">
                                            {{ $sched->class_type_label }}
                                        </span>
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold border {{ $sched->delivery_mode === 'online' ? 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60' : 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60' }}">
                                            {{ $sched->delivery_mode_label }}
                                        </span>
                                    </div>
                                </div>

                                @if($sched->location_or_link)
                                    @php
                                        $isLink = str_starts_with(strtolower(trim($sched->location_or_link)), 'http://') || str_starts_with(strtolower(trim($sched->location_or_link)), 'https://');
                                    @endphp
                                    <p class="text-xs text-slate-600 dark:text-slate-300 break-all">
                                        <span class="font-semibold text-slate-500 dark:text-slate-400">{{ $sched->delivery_mode === 'online' ? 'Tautan:' : 'Ruangan:' }}</span>
                                        @if($isLink)
                                            <a href="{{ $sched->location_or_link }}" target="_blank" rel="noopener noreferrer" class="text-blue-600 hover:underline dark:text-blue-400 font-medium">
                                                {{ $sched->location_or_link }}
                                            </a>
                                        @else
                                            {{ $sched->location_or_link }}
                                        @endif
                                    </p>
                                @endif

                                @if($sched->notes)
                                    <p class="text-xs text-slate-500 dark:text-slate-400">Catatan: {{ $sched->notes }}</p>
                                @endif
                            </div>
                        @empty
                            <div class="p-8 text-center space-y-1.5">
                                <p class="text-sm font-bold text-slate-800 dark:text-slate-100">Belum Ada Jadwal Sesi</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    Jadwal tatap muka / online dari Dosen PA untuk periode ini belum tersedia.
                                </p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- Right Column: Catatan Perwalian Semester Ini --}}
            <div class="xl:col-span-7 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200/80 dark:border-slate-800">
                    <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Catatan Perwalian Semester Ini</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Rencana studi dan arahan Dosen PA pada periode aktif.</p>
                </div>

                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($activeSessions as $session)
                        <article class="p-5 space-y-3.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-blue-50 text-blue-800 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60">
                                        {{ $session->session_type_label }}
                                    </span>
                                    <span class="text-xs text-slate-500 dark:text-slate-400">
                                        {{ $session->session_date->locale('id')->translatedFormat('d M Y') }}
                                    </span>
                                </div>

                                <button
                                    type="button"
                                    @click="openEditSession(@js([
                                        'id' => $session->id,
                                        'session_type' => $session->session_type,
                                        'session_date' => $session->session_date->format('Y-m-d'),
                                        'ips_previous' => $session->ips_previous,
                                        'ipk_current' => $session->ipk_current,
                                        'sks_planned' => $session->sks_planned,
                                        'study_plan' => $session->study_plan,
                                        'student_notes' => $session->student_notes ?? '',
                                        'krs_proof_url' => $session->krs_proof_url,
                                        'updateUrl' => route('perwalian.sessions.update', $session),
                                    ]))"
                                    class="h-8 px-3 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer transition-colors"
                                >
                                    Ubah Catatan
                                </button>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <span class="px-2.5 py-1 rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700 text-slate-600 dark:text-slate-300 tabular-nums">
                                    IPS Lalu: <strong class="text-slate-800 dark:text-slate-100">{{ $session->ips_previous ?? '-' }}</strong>
                                </span>
                                <span class="px-2.5 py-1 rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700 text-slate-600 dark:text-slate-300 tabular-nums">
                                    IPK: <strong class="text-slate-800 dark:text-slate-100">{{ $session->ipk_current ?? '-' }}</strong>
                                </span>
                                <span class="px-2.5 py-1 rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700 text-slate-600 dark:text-slate-300 tabular-nums">
                                    Rencana SKS: <strong class="text-slate-800 dark:text-slate-100">{{ $session->sks_planned ?? '-' }}</strong>
                                </span>
                            </div>

                            @if($session->study_plan)
                                <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 space-y-1">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Rencana Studi / Topik Konsultasi</p>
                                    <p class="text-xs sm:text-sm text-slate-700 dark:text-slate-200 leading-relaxed whitespace-pre-line">{{ $session->study_plan }}</p>
                                </div>
                            @endif

                            @if($session->advisor_notes)
                                <div class="p-3.5 rounded-xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/60 space-y-1">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-300">
                                        Catatan Dosen PA ({{ $session->advisor?->name ?? '-' }})
                                    </p>
                                    <p class="text-xs sm:text-sm text-slate-800 dark:text-slate-100 leading-relaxed whitespace-pre-line">{{ $session->advisor_notes }}</p>
                                </div>
                            @endif

                            @if($session->student_notes)
                                <p class="text-xs text-slate-500 dark:text-slate-400">Catatan Anda: {{ $session->student_notes }}</p>
                            @endif

                            @if($session->krs_proof_url)
                                <div>
                                    <a
                                        href="{{ $session->krs_proof_url }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg bg-white hover:bg-slate-50 text-orange-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-orange-300 border border-slate-200 dark:border-slate-700 text-xs font-semibold transition-colors"
                                    >
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" /></svg>
                                        Lihat Bukti KRS SIAKAD
                                    </a>
                                </div>
                            @endif
                        </article>
                    @empty
                        <div class="p-8 text-center space-y-2">
                            <p class="text-sm font-bold text-slate-800 dark:text-slate-100">Belum Ada Catatan Perwalian Semester Ini</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Lakukan absensi kehadiran perwalian atau isi formulir perwalian semester apabila jadwal sudah dibuka oleh Kaprodi.
                            </p>
                        </div>
                    @endforelse
                </div>
            </div>
        </section>

        {{-- Modal Isi / Ubah Perwalian Semester --}}
        <div x-show="sessionModalOpen" x-cloak @click.self="sessionModalOpen = false" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs" role="dialog" aria-modal="true">
            <div class="w-full max-w-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                    <h3 class="text-base font-bold text-slate-800 dark:text-slate-100" x-text="editingSession ? 'Ubah Data Perwalian' : 'Isi Perwalian Semester'"></h3>
                    <button type="button" @click="sessionModalOpen = false" aria-label="Tutup dialog" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <form :action="sessionFormAction" method="POST" enctype="multipart/form-data" class="p-5 space-y-4">
                    @csrf
                    <template x-if="editingSession">
                        <input type="hidden" name="_method" value="PUT">
                    </template>
                    <input type="hidden" name="return_to" value="perwalian">
                    <input type="hidden" name="session_type" :value="sessionForm.session_type">

                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-slate-600 dark:text-slate-300">Jenis Sesi</span>
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold border bg-orange-50 text-orange-800 border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800/60">
                            Perwalian Semester (Wajib 1x)
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <template x-if="!editingSession">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Periode Akademik</label>
                                @if($activePeriod)
                                    <input type="hidden" name="academic_period_id" value="{{ $activePeriod->id }}">
                                    <div class="h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/60 text-xs font-semibold text-slate-700 dark:text-slate-200 flex items-center">
                                        {{ $activePeriod->name }} (Aktif)
                                    </div>
                                @else
                                    <select name="academic_period_id" required class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100">
                                        @foreach($periods as $p)
                                            <option value="{{ $p->id }}">{{ $p->name }}</option>
                                        @endforeach
                                    </select>
                                @endif
                            </div>
                        </template>
                        <div :class="editingSession ? 'sm:col-span-2' : ''">
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Tanggal Konsultasi</label>
                            <x-date-picker name="session_date" x-model="sessionForm.session_date" required placeholder="Pilih tanggal konsultasi..." />
                        </div>
                    </div>

                    @if($academicSnapshot)
                        <div class="p-3.5 rounded-xl bg-blue-50/70 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-800/60 space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-blue-800 dark:text-blue-200">
                                <div>
                                    Data dari Neo Feeder tersedia:
                                    <strong class="font-semibold">
                                        {{ $academicSnapshot->krs_submitted ? 'Sudah KRS (' . $academicSnapshot->krs_total_sks . ' SKS)' : 'Belum KRS' }}
                                    </strong>
                                    @if($academicSnapshot->ipk !== null)
                                        &middot; IPK {{ number_format((float) $academicSnapshot->ipk, 2) }}
                                    @endif
                                </div>
                                @if(! empty($academicSnapshot->krs_courses))
                                    <button
                                        type="button"
                                        @click="fillStudyPlanFromKrs()"
                                        class="px-2.5 py-1 rounded-lg bg-white hover:bg-blue-50 dark:bg-slate-900 dark:hover:bg-slate-800 border border-blue-200 dark:border-blue-700 text-[11px] font-semibold text-blue-700 dark:text-blue-300 transition-colors cursor-pointer"
                                    >
                                        Salin Daftar MK ke Rencana Studi
                                    </button>
                                @endif
                            </div>

                            @if(! empty($academicSnapshot->krs_courses))
                                <div class="max-h-36 overflow-y-auto rounded-lg bg-white/80 dark:bg-slate-900/70 border border-blue-100 dark:border-blue-900/50 divide-y divide-slate-100 dark:divide-slate-800">
                                    @foreach($academicSnapshot->krs_courses as $course)
                                        <div class="px-3 py-1.5 flex items-center justify-between gap-2 text-[11px]">
                                            <span class="text-slate-700 dark:text-slate-200 truncate">
                                                <span class="font-mono font-semibold text-slate-500 dark:text-slate-400">{{ $course['kode'] ?? '-' }}</span>
                                                &mdash; {{ $course['nama'] ?? '-' }}
                                            </span>
                                            <span class="font-semibold text-slate-600 dark:text-slate-300 shrink-0 tabular-nums">{{ $course['sks'] ?? 0 }} SKS</span>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">IPS Semester Lalu</label>
                            <input type="number" step="0.01" min="0" max="4" name="ips_previous" x-model="sessionForm.ips_previous" placeholder="3.55" class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">IPK Kumulatif</label>
                            <input type="number" step="0.01" min="0" max="4" name="ipk_current" x-model="sessionForm.ipk_current" placeholder="3.62" class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100" />
                        </div>
                        <div>
                            <div class="flex items-center justify-between gap-1 mb-1">
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200">Rencana SKS</label>
                                <span class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400" x-text="'Maks. ' + recommendedMaxSks() + ' SKS'"></span>
                            </div>
                            <input type="number" min="0" max="30" name="sks_planned" x-model="sessionForm.sks_planned" placeholder="22" class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100" />
                            <p
                                x-show="Number(sessionForm.sks_planned) > recommendedMaxSks()"
                                x-cloak
                                class="mt-1 text-[11px] font-semibold text-amber-700 dark:text-amber-400"
                            >
                                Melebihi rekomendasi batas SKS (<span x-text="recommendedMaxSks()"></span> SKS). Diskusikan dengan Dosen PA.
                            </p>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Rencana Studi / Topik Konsultasi</label>
                        <textarea name="study_plan" x-model="sessionForm.study_plan" rows="3" required placeholder="Tuliskan ringkasan mata kuliah yang direncanakan pada KRS SIAKAD atau topik evaluasi semester..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100"></textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Kendala / Catatan Tambahan (Opsional)</label>
                        <textarea name="student_notes" x-model="sessionForm.student_notes" rows="2" placeholder="Kendala perkuliahan, prasyarat mata kuliah, atau rencana MBKM/skripsi..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100"></textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Bukti KRS SIAKAD (Opsional)</label>
                        <input
                            type="file"
                            name="krs_proof"
                            accept=".pdf,.jpg,.jpeg,.png"
                            class="block w-full text-xs text-slate-600 dark:text-slate-300 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border file:border-slate-200 dark:file:border-slate-700 file:text-xs file:font-semibold file:bg-slate-50 dark:file:bg-slate-800 file:text-slate-700 dark:file:text-slate-200 hover:file:bg-slate-100 dark:hover:file:bg-slate-700 cursor-pointer"
                        />
                        <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                            Format PDF/JPG/PNG (maks. 3 MB). Berguna bila data KRS Neo Feeder belum disinkronkan di awal semester.
                        </p>
                        <a
                            x-show="sessionForm.krs_proof_url"
                            x-cloak
                            :href="sessionForm.krs_proof_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1 mt-1.5 text-[11px] font-semibold text-orange-600 hover:underline dark:text-orange-400"
                        >
                            Lihat bukti KRS yang sudah diunggah &rarr;
                        </a>
                    </div>

                    <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-2">
                        <button type="button" @click="sessionModalOpen = false" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                        <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">Simpan Perwalian</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            function studentPerwalianActive() {
                const feederPrefill = @js([
                    'ips' => ($previousSnapshot?->ips !== null)
                        ? number_format((float) $previousSnapshot->ips, 2, '.', '')
                        : ($academicSnapshot?->ips !== null ? number_format((float) $academicSnapshot->ips, 2, '.', '') : ''),
                    'ipk' => ($academicSnapshot?->ipk !== null)
                        ? number_format((float) $academicSnapshot->ipk, 2, '.', '')
                        : ($previousSnapshot?->ipk !== null ? number_format((float) $previousSnapshot->ipk, 2, '.', '') : ''),
                    'sks' => ($academicSnapshot?->krs_total_sks ?? 0) > 0 ? (string) $academicSnapshot->krs_total_sks : '',
                    'courses' => array_values($academicSnapshot?->krs_courses ?? []),
                ]);

                return {
                    showAttendanceForm: @js(! ($attendanceThisPeriod && $attendanceThisPeriod->status === \App\Models\AdvisingAttendance::STATUS_HADIR)),
                    sessionModalOpen: false,
                    editingSession: false,
                    sessionFormAction: @js(route('perwalian.sessions.store')),
                    sessionForm: {
                        session_type: @js(\App\Models\AdvisingSession::TYPE_MANDATORY),
                        session_date: @js(now()->format('Y-m-d')),
                        ips_previous: feederPrefill.ips,
                        ipk_current: feederPrefill.ipk,
                        sks_planned: feederPrefill.sks,
                        study_plan: '',
                        student_notes: '',
                        krs_proof_url: null,
                    },
                    recommendedMaxSks() {
                        const raw = parseFloat(this.sessionForm.ips_previous);
                        if (Number.isNaN(raw)) return 24;
                        if (raw >= 3.0) return 24;
                        if (raw >= 2.5) return 21;
                        if (raw >= 2.0) return 18;
                        return 15;
                    },
                    fillStudyPlanFromKrs() {
                        if (!Array.isArray(feederPrefill.courses) || feederPrefill.courses.length === 0) return;
                        const lines = feederPrefill.courses.map((c) => `- ${c.kode || '-'} ${c.nama || '-'} (${c.sks || 0} SKS)`);
                        this.sessionForm.study_plan = `Rencana KRS Semester Aktif (${feederPrefill.sks || 0} SKS):\n` + lines.join('\n');
                    },
                    openCreateSession() {
                        this.editingSession = false;
                        this.sessionFormAction = @js(route('perwalian.sessions.store'));
                        this.sessionForm = {
                            session_type: @js(\App\Models\AdvisingSession::TYPE_MANDATORY),
                            session_date: @js(now()->format('Y-m-d')),
                            ips_previous: feederPrefill.ips,
                            ipk_current: feederPrefill.ipk,
                            sks_planned: feederPrefill.sks,
                            study_plan: '',
                            student_notes: '',
                        };
                        this.sessionModalOpen = true;
                    },
                    openEditSession(item) {
                        this.editingSession = true;
                        this.sessionFormAction = item.updateUrl;
                        this.sessionForm = {
                            session_type: item.session_type,
                            session_date: item.session_date,
                            ips_previous: item.ips_previous ?? '',
                            ipk_current: item.ipk_current ?? '',
                            sks_planned: item.sks_planned ?? '',
                            study_plan: item.study_plan ?? '',
                            student_notes: item.student_notes ?? '',
                            krs_proof_url: item.krs_proof_url ?? null,
                        };
                        this.sessionModalOpen = true;
                    },
                };
            }
        </script>
    @endpush
</x-app-layout>

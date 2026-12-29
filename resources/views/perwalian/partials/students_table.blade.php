<div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-left">
        <thead class="bg-slate-50/80 dark:bg-slate-800/50">
            <tr>
                <th class="pl-4 sm:pl-6 pr-2 py-3 w-9">
                    <input
                        type="checkbox"
                        data-select-all-students
                        class="rounded border-slate-300 dark:border-slate-600 text-orange-600 focus:ring-orange-500 cursor-pointer"
                        aria-label="Pilih semua mahasiswa"
                    />
                </th>
                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Mahasiswa</th>
                @if(in_array($user->role, ['admin', 'kaprodi'], true))
                    <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Dosen PA</th>
                @endif
                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Kehadiran</th>
                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Perwalian &amp; Akademik</th>
                <th class="px-4 sm:px-6 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
            @forelse($students as $student)
                @php
                    $pa = $student->academicAdvisorAssignment;
                    $snapshot = $student->academicSnapshots->first();
                    $lmsSnap = $student->lmsSnapshots->first();
                    $attendance = $student->advisingAttendances->first();
                    $attStatus = $attendance?->status;
                    $mandatorySession = $student->advisingSessions->firstWhere('session_type', \App\Models\AdvisingSession::TYPE_MANDATORY);
                    $latestSession = $mandatorySession ?? $student->advisingSessions->first();
                    $consultationCount = $student->advisingSessions->where('session_type', \App\Models\AdvisingSession::TYPE_CONSULTATION)->count();
                    $hasFeederKrsSync = $hasFeederKrsSync ?? true;
                    $fallback = ($fallbackSnapshots ?? [])[$student->id] ?? null;
                    $displayIpk = $snapshot?->ipk !== null
                        ? (float) $snapshot->ipk
                        : ($fallback['ipk'] ?? null);
                    $maxSks = $fallback['max_sks'] ?? null;
                    $plannedSks = $mandatorySession?->sks_planned;
                    $krsProofUrl = $mandatorySession?->krs_proof_url;
                    $krsCourses = $snapshot
                        ? (! empty($snapshot->krs_courses) ? $snapshot->krs_courses : ($snapshot->khs_courses ?? []))
                        : [];
                    $krsPayload = $snapshot ? [
                        'synced' => true,
                        'submitted' => (bool) $snapshot->krs_submitted,
                        'totalSks' => (int) ($snapshot->krs_total_sks ?? 0),
                        'courseCount' => (int) ($snapshot->krs_course_count ?? 0),
                        'ips' => $snapshot->ips !== null ? number_format((float) $snapshot->ips, 2) : null,
                        'ipk' => $snapshot->ipk !== null ? number_format((float) $snapshot->ipk, 2) : null,
                        'courses' => array_values($krsCourses),
                    ] : [
                        'synced' => false,
                        'submitted' => false,
                        'totalSks' => 0,
                        'courseCount' => 0,
                        'ips' => null,
                        'ipk' => null,
                        'courses' => [],
                    ];
                @endphp
                <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/30 transition-colors">
                    <td class="pl-4 sm:pl-6 pr-2 py-3.5 align-middle">
                        <input
                            type="checkbox"
                            data-student-checkbox="{{ $student->id }}"
                            value="{{ $student->id }}"
                            class="rounded border-slate-300 dark:border-slate-600 text-orange-600 focus:ring-orange-500 cursor-pointer"
                            aria-label="Pilih {{ $student->name }}"
                        />
                    </td>
                    <td class="px-4 py-3.5">
                        <div class="flex items-center gap-3">
                            <img src="{{ $student->avatar_url }}" alt="{{ $student->name }}" class="w-10 h-10 rounded-xl object-cover border border-slate-200 dark:border-slate-700 shrink-0">
                            <div class="min-w-0">
                                <p class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100 truncate">{{ $student->name }}</p>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">
                                    <span class="font-mono font-semibold text-slate-600 dark:text-slate-300">{{ $student->identifier ?? '-' }}</span>
                                    &middot; Angk. {{ $student->entry_year ?? '-' }}
                                    @if($student->study_program)
                                        &middot; {{ $student->study_program }}
                                    @endif
                                </p>
                            </div>
                        </div>
                    </td>
                    @if(in_array($user->role, ['admin', 'kaprodi'], true))
                        <td class="px-4 py-3.5 text-xs text-slate-700 dark:text-slate-200 whitespace-nowrap">
                            {{ $pa?->advisor?->name ?? '-' }}
                        </td>
                    @endif
                    <td class="px-4 py-3.5 whitespace-nowrap">
                        <div class="inline-flex items-center gap-0.5 p-1 rounded-xl bg-slate-100 dark:bg-slate-800/80 border border-slate-200/70 dark:border-slate-700/70" role="group" aria-label="Kehadiran {{ $student->name }}">
                            <button
                                type="button"
                                data-att-student="{{ $student->id }}"
                                data-att-status="hadir"
                                class="h-7 px-2.5 rounded-lg text-[11px] font-semibold cursor-pointer transition-all {{ $attStatus === 'hadir' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-600 hover:text-emerald-700 hover:bg-white/70 dark:text-slate-300 dark:hover:bg-slate-900/60' }}"
                            >
                                Hadir
                            </button>
                            <button
                                type="button"
                                data-att-student="{{ $student->id }}"
                                data-att-status="izin"
                                class="h-7 px-2.5 rounded-lg text-[11px] font-semibold cursor-pointer transition-all {{ $attStatus === 'izin' ? 'bg-amber-500 text-white shadow-xs' : 'text-slate-600 hover:text-amber-700 hover:bg-white/70 dark:text-slate-300 dark:hover:bg-slate-900/60' }}"
                            >
                                Izin
                            </button>
                            <button
                                type="button"
                                data-att-student="{{ $student->id }}"
                                data-att-status="tidak_hadir"
                                class="h-7 px-2.5 rounded-lg text-[11px] font-semibold cursor-pointer transition-all {{ $attStatus === 'tidak_hadir' ? 'bg-rose-600 text-white shadow-xs' : 'text-slate-600 hover:text-rose-700 hover:bg-white/70 dark:text-slate-300 dark:hover:bg-slate-900/60' }}"
                            >
                                Alpha
                            </button>
                        </div>
                        @if($attendance)
                            <p class="text-[10px] text-slate-500 dark:text-slate-400 mt-1 pl-1">
                                {{ strtoupper((string) $attendance->check_in_method) }}
                                @if($attendance->checked_in_at)
                                    &middot; {{ $attendance->checked_in_at->locale('id')->translatedFormat('H:i') }}
                                @endif
                            </p>
                        @endif
                    </td>
                    <td class="px-4 py-3.5 align-top">
                        <div class="space-y-1">
                            {{-- Baris 1: Status Perwalian (pill utama) --}}
                            <div class="flex flex-wrap items-center gap-2">
                                @if($mandatorySession)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $mandatorySession->status_badge_class }}">
                                        {{ $mandatorySession->status_label }}
                                    </span>
                                    <span class="text-[11px] text-slate-500 dark:text-slate-400">
                                        {{ $mandatorySession->session_date->locale('id')->translatedFormat('d M Y') }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60">
                                        Belum Perwalian
                                    </span>
                                @endif
                            </div>

                            {{-- Baris 2: Ringkasan Akademik (inline text dengan fallback awal semester) --}}
                            @php
                                $hasAcademicLine = ($snapshot && $snapshot->krs_submitted)
                                    || ! $hasFeederKrsSync
                                    || $snapshot
                                    || $displayIpk !== null
                                    || $krsProofUrl;
                            @endphp
                            @if($hasAcademicLine)
                                <div class="flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-[11px] leading-snug">
                                    @if($snapshot && $snapshot->krs_submitted)
                                        <span class="font-semibold text-blue-700 dark:text-blue-400">
                                            KRS ({{ $snapshot->krs_total_sks }} SKS)
                                        </span>
                                    @elseif(! $hasFeederKrsSync)
                                        @if($plannedSks)
                                            <span class="font-semibold text-blue-700 dark:text-blue-400">
                                                Rencana {{ $plannedSks }} SKS
                                            </span>
                                            <span class="text-slate-400 dark:text-slate-500">(Menunggu Feeder)</span>
                                        @elseif($maxSks)
                                            <span class="font-semibold text-slate-600 dark:text-slate-300 tabular-nums">
                                                Maks. {{ $maxSks }} SKS
                                            </span>
                                            <span class="text-slate-400 dark:text-slate-500">(Feeder belum sinkron)</span>
                                        @else
                                            <span class="text-slate-500 dark:text-slate-400">Feeder belum sinkron</span>
                                        @endif
                                    @else
                                        <span class="font-semibold text-slate-500 dark:text-slate-400">
                                            KRS: Belum Ada Data
                                        </span>
                                    @endif

                                    @if($displayIpk !== null)
                                        <span class="text-slate-300 dark:text-slate-600" aria-hidden="true">&middot;</span>
                                        <span class="font-semibold text-slate-700 dark:text-slate-200 tabular-nums">
                                            IPK {{ number_format($displayIpk, 2) }}
                                        </span>
                                    @endif

                                    @if($snapshot && ($snapshot->failed_course_count ?? 0) > 0)
                                        <span class="text-slate-300 dark:text-slate-600" aria-hidden="true">&middot;</span>
                                        <span class="inline-flex items-center px-1.5 py-0 rounded-md text-[11px] font-semibold bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60 tabular-nums">
                                            {{ $snapshot->failed_course_count }} MK D/E
                                        </span>
                                    @endif

                                    @if($krsProofUrl)
                                        <span class="text-slate-300 dark:text-slate-600" aria-hidden="true">&middot;</span>
                                        <a
                                            href="{{ $krsProofUrl }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex items-center gap-1 font-semibold text-orange-600 hover:text-orange-700 dark:text-orange-400 dark:hover:text-orange-300 hover:underline"
                                        >
                                            <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" /></svg>
                                            Bukti KRS
                                        </a>
                                    @endif
                                </div>
                            @endif

                            {{-- Baris 3: Aktivitas LMS (dot indicator inline) --}}
                            @if($lmsSnap)
                                @php
                                    $lmsCourseNames = collect($lmsSnap->courses ?? [])->pluck('fullname')->filter()->implode(', ');
                                    $lmsDotClass = match ($lmsSnap->activity_status) {
                                        'active' => 'bg-emerald-500',
                                        'passive' => 'bg-rose-500',
                                        default => 'bg-amber-500',
                                    };
                                    $lmsTextClass = match ($lmsSnap->activity_status) {
                                        'active' => 'text-emerald-700 dark:text-emerald-400',
                                        'passive' => 'text-rose-700 dark:text-rose-400',
                                        default => 'text-amber-700 dark:text-amber-400',
                                    };
                                @endphp
                                <div class="flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-[11px] leading-snug text-slate-500 dark:text-slate-400">
                                    <span
                                        title="{{ $lmsCourseNames ? 'Kelas LMS: ' . $lmsCourseNames : 'Keaktifan LMS' }}"
                                        class="inline-flex items-center gap-1.5 font-medium {{ $lmsTextClass }}"
                                    >
                                        <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ $lmsDotClass }}" aria-hidden="true"></span>
                                        {{ $lmsSnap->activity_label }}
                                    </span>
                                    <span class="text-slate-300 dark:text-slate-600" aria-hidden="true">&middot;</span>
                                    <span class="tabular-nums">{{ $lmsSnap->course_count }} MK LMS</span>
                                    @if($lmsSnap->email_needs_update)
                                        <span class="text-slate-300 dark:text-slate-600" aria-hidden="true">&middot;</span>
                                        <span
                                            title="Email LMS masih default ({{ $lmsSnap->moodle_email }}); ingatkan mahasiswa untuk memperbarui email."
                                            class="inline-flex items-center gap-1 font-semibold text-amber-700 dark:text-amber-400"
                                        >
                                            <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" /></svg>
                                            Email LMS Default
                                        </span>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </td>
                    <td class="px-4 sm:px-6 py-3.5 text-right whitespace-nowrap">
                        <div class="inline-flex items-center justify-end gap-1.5">
                            <button
                                type="button"
                                data-krs-payload="{{ json_encode([
                                    'studentName' => $student->name,
                                    'studentIdentifier' => $student->identifier ?? '-',
                                    'historyUrl' => route('perwalian.students.krs-history', $student),
                                    'syncUrl' => in_array($user->role, ['admin', 'kaprodi'], true) ? route('perwalian.students.sync-krs-history', $student) : '',
                                    'krs' => $krsPayload,
                                ]) }}"
                                title="Lihat Riwayat KRS"
                                class="h-8 px-2.5 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1 cursor-pointer transition-colors"
                            >
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                                KRS
                            </button>
                            <a
                                href="{{ route('perwalian.control-card', ['student' => $student->id, 'period_id' => $selectedPeriod?->id]) }}"
                                target="_blank"
                                title="Cetak Kartu Kendali PDF"
                                class="h-8 px-2.5 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1 transition-colors"
                            >
                                <svg class="w-3.5 h-3.5 text-rose-500 dark:text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>
                                PDF
                            </a>
                            @if($latestSession)
                                <button
                                    type="button"
                                    data-review-payload="{{ json_encode([
                                        'studentName' => $student->name,
                                        'studentIdentifier' => $student->identifier ?? '-',
                                        'sessionType' => $latestSession->session_type_label,
                                        'studyPlan' => $latestSession->study_plan,
                                        'studentNotes' => $latestSession->student_notes ?? '',
                                        'status' => $latestSession->status === 'revision' ? 'revision' : 'approved',
                                        'advisorNotes' => $latestSession->advisor_notes ?? '',
                                        'reviewUrl' => route('perwalian.sessions.review', $latestSession),
                                        'krs' => $krsPayload,
                                    ]) }}"
                                    class="h-8 px-2.5 rounded-lg bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-xs inline-flex items-center gap-1 cursor-pointer transition-colors"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                                    Catatan
                                </button>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ in_array($user->role, ['admin', 'kaprodi'], true) ? 6 : 5 }}" class="px-6 py-12 text-center space-y-1">
                        <p class="text-sm font-bold text-slate-800 dark:text-slate-100">Belum Ada Mahasiswa Perwalian</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Belum ada mahasiswa bimbingan PA yang cocok dengan pencarian atau filter ini.</p>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if($students->hasPages())
    <div class="px-4 sm:px-6 py-3 border-t border-slate-200 dark:border-slate-800" data-live-pagination>
        {{ $students->links() }}
    </div>
@endif

<div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-left">
        <thead class="bg-slate-50/70 dark:bg-slate-800/50">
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
                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Prodi &amp; Angkatan</th>
                @if($user->role === 'admin')
                    <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Dosen PA</th>
                @endif
                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Kehadiran</th>
                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Status Perwalian</th>
                <th class="px-4 sm:px-6 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
            @forelse($students as $student)
                @php
                    $pa = $student->academicAdvisorAssignment;
                    $snapshot = $student->academicSnapshots->first();
                    $attendance = $student->advisingAttendances->first();
                    $attStatus = $attendance?->status;
                    $mandatorySession = $student->advisingSessions->firstWhere('session_type', \App\Models\AdvisingSession::TYPE_MANDATORY);
                    $latestSession = $mandatorySession ?? $student->advisingSessions->first();
                    $consultationCount = $student->advisingSessions->where('session_type', \App\Models\AdvisingSession::TYPE_CONSULTATION)->count();
                    $krsPayload = $snapshot ? [
                        'synced' => true,
                        'submitted' => (bool) $snapshot->krs_submitted,
                        'totalSks' => (int) ($snapshot->krs_total_sks ?? 0),
                        'courseCount' => (int) ($snapshot->krs_course_count ?? 0),
                        'ips' => $snapshot->ips !== null ? number_format((float) $snapshot->ips, 2) : null,
                        'ipk' => $snapshot->ipk !== null ? number_format((float) $snapshot->ipk, 2) : null,
                        'courses' => array_values($snapshot->krs_courses ?? []),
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
                <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition-colors">
                    <td class="pl-4 sm:pl-6 pr-2 py-3.5">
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
                            <img src="{{ $student->avatar_url }}" alt="{{ $student->name }}" class="w-9 h-9 rounded-xl object-cover border border-slate-200 dark:border-slate-700 shrink-0">
                            <div class="min-w-0">
                                <p class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100 truncate">{{ $student->name }}</p>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 font-mono">{{ $student->identifier ?? '-' }}</p>
                            </div>
                        </div>
                    </td>
                    <td class="px-4 py-3.5 text-xs text-slate-600 dark:text-slate-300">
                        <p>{{ $student->study_program ?? '-' }}</p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Angkatan {{ $student->entry_year ?? '-' }}</p>
                    </td>
                    @if($user->role === 'admin')
                        <td class="px-4 py-3.5 text-xs text-slate-700 dark:text-slate-200">
                            {{ $pa?->advisor?->name ?? '-' }}
                        </td>
                    @endif
                    <td class="px-4 py-3.5 whitespace-nowrap">
                        <div class="inline-flex items-center gap-1" role="group" aria-label="Kehadiran {{ $student->name }}">
                            <button
                                type="button"
                                data-att-student="{{ $student->id }}"
                                data-att-status="hadir"
                                class="h-7 px-2 rounded-lg border text-[11px] font-semibold cursor-pointer transition-colors {{ $attStatus === 'hadir' ? 'bg-emerald-600 border-emerald-600 text-white shadow-xs' : 'bg-white hover:bg-emerald-50 text-slate-600 hover:text-emerald-700 border-slate-200 dark:bg-slate-900 dark:hover:bg-emerald-950/40 dark:text-slate-300 dark:border-slate-700' }}"
                            >
                                Hadir
                            </button>
                            <button
                                type="button"
                                data-att-student="{{ $student->id }}"
                                data-att-status="izin"
                                class="h-7 px-2 rounded-lg border text-[11px] font-semibold cursor-pointer transition-colors {{ $attStatus === 'izin' ? 'bg-amber-500 border-amber-500 text-white shadow-xs' : 'bg-white hover:bg-amber-50 text-slate-600 hover:text-amber-700 border-slate-200 dark:bg-slate-900 dark:hover:bg-amber-950/40 dark:text-slate-300 dark:border-slate-700' }}"
                            >
                                Izin
                            </button>
                            <button
                                type="button"
                                data-att-student="{{ $student->id }}"
                                data-att-status="tidak_hadir"
                                class="h-7 px-2 rounded-lg border text-[11px] font-semibold cursor-pointer transition-colors {{ $attStatus === 'tidak_hadir' ? 'bg-rose-600 border-rose-600 text-white shadow-xs' : 'bg-white hover:bg-rose-50 text-slate-600 hover:text-rose-700 border-slate-200 dark:bg-slate-900 dark:hover:bg-rose-950/40 dark:text-slate-300 dark:border-slate-700' }}"
                            >
                                Alpha
                            </button>
                        </div>
                        @if($attendance)
                            <p class="text-[10px] text-slate-500 dark:text-slate-400 mt-1">
                                {{ strtoupper((string) $attendance->check_in_method) }}
                                @if($attendance->checked_in_at)
                                    &middot; {{ $attendance->checked_in_at->locale('id')->translatedFormat('H:i') }}
                                @endif
                            </p>
                        @endif
                    </td>
                    <td class="px-4 py-3.5">
                        @if($mandatorySession)
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $mandatorySession->status_badge_class }}">
                                {{ $mandatorySession->status_label }}
                            </span>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                                {{ $mandatorySession->session_date->locale('id')->translatedFormat('d M Y') }}
                                @if($consultationCount > 0)
                                    &middot; +{{ $consultationCount }} konsultasi
                                @endif
                            </p>
                        @else
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60">
                                Belum Perwalian
                            </span>
                        @endif
                        @if($snapshot)
                            <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold border {{ $snapshot->krs_submitted ? 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60' : 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700' }}">
                                    {{ $snapshot->krs_submitted ? 'KRS (' . $snapshot->krs_total_sks . ' SKS)' : 'KRS: Belum Ada Data' }}
                                </span>
                                @if($snapshot->ipk !== null)
                                    <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">IPK {{ number_format((float) $snapshot->ipk, 2) }}</span>
                                @endif
                            </div>
                        @endif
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
                                class="h-8 px-2.5 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer"
                            >
                                Riwayat KRS
                            </button>
                            <a href="{{ route('perwalian.control-card', ['student' => $student->id, 'period_id' => $selectedPeriod?->id]) }}" target="_blank" class="h-8 px-2.5 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center">
                                Kartu PDF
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
                                    class="h-8 px-3 rounded-lg bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer"
                                >
                                    Catatan PA
                                </button>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $user->role === 'admin' ? 7 : 6 }}" class="px-6 py-12 text-center space-y-1">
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

<div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-left">
        <thead class="bg-slate-50/70 dark:bg-slate-800/50">
            <tr>
                <th class="px-4 sm:px-6 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Mahasiswa</th>
                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Prodi &amp; Angkatan</th>
                @if($user->role === 'admin')
                    <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Dosen PA</th>
                @endif
                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Kontak</th>
                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Status Perwalian</th>
                <th class="px-4 sm:px-6 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
            @forelse($students as $student)
                @php
                    $pa = $student->academicAdvisorAssignment;
                    $snapshot = $student->academicSnapshots->first();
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
                    <td class="px-4 sm:px-6 py-3.5">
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
                    <td class="px-4 py-3.5 text-xs text-slate-600 dark:text-slate-300">
                        <p class="truncate max-w-[180px]">{{ $student->email ?? '-' }}</p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $student->phone_number ?: '-' }}</p>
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
                            @if($consultationCount > 0)
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">+{{ $consultationCount }} konsultasi insidental</p>
                            @endif
                        @endif
                        @if($snapshot)
                            <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                @if($snapshot->krs_submitted && ! empty($snapshot->krs_courses))
                                    <button
                                        type="button"
                                        data-krs-payload="{{ json_encode([
                                            'studentName' => $student->name,
                                            'studentIdentifier' => $student->identifier ?? '-',
                                            'historyUrl' => route('perwalian.students.krs-history', $student),
                                            'syncUrl' => in_array($user->role, ['admin', 'kaprodi'], true) ? route('perwalian.students.sync-krs-history', $student) : '',
                                            'krs' => $krsPayload,
                                        ]) }}"
                                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-semibold border bg-blue-50 hover:bg-blue-100 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:hover:bg-blue-900/50 dark:text-blue-300 dark:border-blue-800/60 cursor-pointer transition-colors"
                                        title="Klik untuk melihat riwayat KRS per semester"
                                    >
                                        <span>KRS ({{ $snapshot->krs_total_sks }} SKS)</span>
                                        <span class="underline">Detail</span>
                                    </button>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold border {{ $snapshot->krs_submitted ? 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60' : 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700' }}">
                                        {{ $snapshot->krs_submitted ? 'KRS (' . $snapshot->krs_total_sks . ' SKS)' : 'KRS: Belum Ada Data' }}
                                    </span>
                                @endif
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
                                    Tinjau / ACC
                                </button>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $user->role === 'admin' ? 6 : 5 }}" class="px-6 py-12 text-center space-y-1">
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

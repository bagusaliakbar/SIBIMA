@if($user->role === 'mahasiswa')
    <div class="divide-y divide-slate-100 dark:divide-slate-800">
        @forelse($sessions as $session)
            <article class="p-5 sm:p-6 space-y-3.5 hover:bg-slate-50/40 dark:hover:bg-slate-800/20 transition-colors">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $session->status_badge_class }}">
                            {{ $session->status_label }}
                        </span>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-blue-50 text-blue-800 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60">
                            {{ $session->academicPeriod?->name ?? '-' }}
                        </span>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700">
                            {{ $session->session_type_label }}
                        </span>
                        <span class="text-xs text-slate-500 dark:text-slate-400">
                            {{ $session->session_date->locale('id')->translatedFormat('d M Y') }} &middot; Dosen PA: <strong class="text-slate-700 dark:text-slate-200">{{ $session->advisor?->name ?? '-' }}</strong>
                        </span>
                    </div>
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

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-3">
                    @if($session->study_plan)
                        <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 space-y-1">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Rencana Studi / Topik</p>
                            <p class="text-xs text-slate-700 dark:text-slate-200 leading-relaxed whitespace-pre-line">{{ $session->study_plan }}</p>
                        </div>
                    @endif
                    @if($session->advisor_notes)
                        <div class="p-3.5 rounded-xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/60 space-y-1">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-300">Catatan Dosen PA</p>
                            <p class="text-xs text-slate-800 dark:text-slate-100 leading-relaxed whitespace-pre-line">{{ $session->advisor_notes }}</p>
                        </div>
                    @endif
                </div>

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
            <div class="p-10 text-center space-y-1.5">
                <p class="text-sm font-bold text-slate-800 dark:text-slate-100">Belum Ada Riwayat Perwalian</p>
                <p class="text-xs text-slate-500 dark:text-slate-400">Catatan perwalian yang Anda isi atau dicatat oleh Dosen PA akan tersimpan di sini.</p>
            </div>
        @endforelse
    </div>
@else
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-left text-xs">
            <thead class="bg-slate-50/70 dark:bg-slate-800/50">
                <tr>
                    <th class="px-4 sm:px-6 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Tanggal &amp; Periode</th>
                    <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Mahasiswa</th>
                    @if(in_array($user->role, ['admin', 'kaprodi'], true))
                        <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Dosen PA</th>
                    @endif
                    <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Ringkasan &amp; Catatan PA</th>
                    @if(in_array($user->role, ['admin', 'kaprodi'], true))
                        <th class="px-4 sm:px-6 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-right">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse($sessions as $session)
                    <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition-colors">
                        <td class="px-4 sm:px-6 py-3.5 whitespace-nowrap">
                            <p class="font-bold text-slate-800 dark:text-slate-100">{{ $session->session_date->locale('id')->translatedFormat('d M Y') }}</p>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $session->academicPeriod?->name ?? '-' }}</p>
                        </td>
                        <td class="px-4 py-3.5">
                            <div class="flex items-center gap-3">
                                @if($session->student)
                                    <img src="{{ $session->student->avatar_url }}" alt="{{ $session->student->name }}" class="w-8 h-8 rounded-xl object-cover border border-slate-200 dark:border-slate-700 shrink-0">
                                @endif
                                <div class="min-w-0">
                                    <p class="font-bold text-slate-800 dark:text-slate-100 truncate">{{ $session->student?->name ?? '-' }}</p>
                                    <p class="text-[11px] font-mono text-slate-500 dark:text-slate-400">
                                        {{ $session->student?->identifier ?? '-' }} &middot; {{ $session->student?->entry_year ?? '-' }}
                                    </p>
                                </div>
                            </div>
                        </td>
                        @if(in_array($user->role, ['admin', 'kaprodi'], true))
                            <td class="px-4 py-3.5 text-slate-700 dark:text-slate-200 whitespace-nowrap">
                                {{ $session->advisor?->name ?? '-' }}
                            </td>
                        @endif
                        <td class="px-4 py-3.5 max-w-md">
                            <p class="text-slate-700 dark:text-slate-200 line-clamp-2">{{ $session->advisor_notes ?: $session->study_plan }}</p>
                            <div class="mt-1 flex flex-wrap items-center gap-2 text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">
                                <span>IPS {{ $session->ips_previous ?? '-' }}</span>
                                <span>&middot;</span>
                                <span>IPK {{ $session->ipk_current ?? '-' }}</span>
                                <span>&middot;</span>
                                <span>{{ $session->sks_planned ?? '-' }} SKS</span>
                            </div>
                        </td>
                        @if(in_array($user->role, ['admin', 'kaprodi'], true))
                            <td class="px-4 sm:px-6 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <button
                                        type="button"
                                        @click="openDetail(@js([
                                            'studentName' => $session->student?->name ?? '-',
                                            'studentIdentifier' => $session->student?->identifier ?? '-',
                                            'studentProgram' => ($session->student?->study_program ?? '-') . ' (' . ($session->student?->entry_year ?? '-') . ')',
                                            'advisorName' => $session->advisor?->name ?? '-',
                                            'periodName' => $session->academicPeriod?->name ?? '-',
                                            'sessionDate' => $session->session_date->locale('id')->translatedFormat('d M Y'),
                                            'sessionType' => $session->session_type_label,
                                            'ips' => $session->ips_previous ?? '-',
                                            'ipk' => $session->ipk_current ?? '-',
                                            'sks' => $session->sks_planned ?? '-',
                                            'studyPlan' => $session->study_plan ?? '',
                                            'advisorNotes' => $session->advisor_notes ?? '',
                                            'studentNotes' => $session->student_notes ?? '',
                                            'pdfUrl' => $session->student ? route('perwalian.control-card', ['student' => $session->student_id, 'period_id' => $session->academic_period_id]) : '#',
                                        ]))"
                                        class="h-8 px-2.5 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer"
                                    >
                                        Detail
                                    </button>
                                    <form
                                        action="{{ route('perwalian.sessions.destroy', $session) }}"
                                        method="POST"
                                        data-confirm="Yakin ingin menghapus riwayat perwalian ini secara permanen?"
                                        data-confirm-title="Hapus Riwayat Perwalian"
                                        data-confirm-type="danger"
                                        data-confirm-button="Ya, Hapus"
                                        class="inline"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="h-8 px-2.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 dark:text-rose-300 dark:border-rose-800/60 text-xs font-semibold cursor-pointer transition-colors"
                                        >
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ in_array($user->role, ['admin', 'kaprodi'], true) ? 5 : 3 }}" class="px-6 py-12 text-center space-y-1">
                            <p class="text-sm font-bold text-slate-800 dark:text-slate-100">Belum Ada Riwayat Perwalian</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Belum ada catatan perwalian yang cocok dengan filter ini.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endif

@if($sessions->hasPages())
    <div class="px-4 sm:px-6 py-3 border-t border-slate-200 dark:border-slate-800">
        {{ $sessions->links() }}
    </div>
@endif

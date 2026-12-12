@php
    $mandatory = $mandatorySessionThisPeriod;
    $hasPa = (bool) ($assignment && $assignment->advisor);
    $hasSchedule = $activePeriod && $activePeriod->hasAdvisingSchedule();
    $scheduleOpen = $activePeriod && $activePeriod->isAdvisingOpen();
    $submitted = (bool) $mandatory;
    $approved = $mandatory && $mandatory->status === 'approved';
    $needsRevision = $mandatory && $mandatory->status === 'revision';

    $steps = [
        [
            'title' => 'Dosen PA Ditetapkan',
            'desc' => $hasPa ? $assignment->advisor->name : 'Menunggu penetapan Kaprodi',
            'state' => $hasPa ? 'done' : 'pending',
        ],
        [
            'title' => 'Jadwal Perwalian',
            'desc' => $hasSchedule
                ? $activePeriod->advising_start_date->locale('id')->translatedFormat('d M') . ' - ' . $activePeriod->advising_end_date->locale('id')->translatedFormat('d M Y')
                : 'Belum ditetapkan Kaprodi',
            'state' => ! $hasSchedule ? 'pending' : (($scheduleOpen || $submitted) ? 'done' : 'pending'),
        ],
        [
            'title' => 'Pengajuan Perwalian',
            'desc' => $submitted ? 'Diajukan ' . $mandatory->session_date->locale('id')->translatedFormat('d M Y') : ($scheduleOpen ? 'Silakan ajukan sekarang' : 'Menunggu jadwal dibuka'),
            'state' => $submitted ? 'done' : 'pending',
        ],
        [
            'title' => 'ACC Dosen PA',
            'desc' => $approved ? 'Disetujui' : ($needsRevision ? 'Perlu revisi, cek catatan PA' : ($submitted ? 'Menunggu review PA' : 'Setelah pengajuan')),
            'state' => $approved ? 'done' : ($needsRevision ? 'warn' : 'pending'),
        ],
        [
            'title' => 'Kartu Kendali',
            'desc' => $approved ? 'Siap dicetak' : 'Tersedia setelah ACC',
            'state' => $approved ? 'done' : 'pending',
        ],
    ];

    $currentIdx = null;
    foreach ($steps as $i => $step) {
        if ($step['state'] !== 'done') {
            $currentIdx = $i;
            break;
        }
    }
    $doneCount = collect($steps)->where('state', 'done')->count();
    $progress = (int) round($doneCount / count($steps) * 100);
@endphp

<section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
    <div class="p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 dark:border-slate-800">
        <div>
            <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Perjalanan Perwalian Semester Ini</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $activePeriod?->name ?? 'Belum ada periode aktif' }} &middot; {{ $doneCount }} dari {{ count($steps) }} tahap selesai</p>
        </div>
        <div class="flex items-center gap-3 sm:w-64">
            <div class="flex-1 h-2 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden" role="progressbar" aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100">
                <div class="h-full rounded-full bg-orange-600" style="width: {{ $progress }}%"></div>
            </div>
            <span class="text-xs font-bold text-slate-700 dark:text-slate-200 tabular-nums">{{ $progress }}%</span>
        </div>
    </div>

    <ol class="p-5 sm:p-6 grid grid-cols-1 md:grid-cols-5 gap-4 md:gap-3">
        @foreach($steps as $i => $step)
            @php
                $isCurrent = $currentIdx === $i;
                $circle = match (true) {
                    $step['state'] === 'done' => 'bg-emerald-600 text-white border-emerald-600',
                    $step['state'] === 'warn' => 'bg-rose-600 text-white border-rose-600',
                    $isCurrent => 'bg-orange-600 text-white border-orange-600 ring-4 ring-orange-500/20',
                    default => 'bg-white text-slate-500 border-slate-300 dark:bg-slate-900 dark:text-slate-400 dark:border-slate-700',
                };
            @endphp
            <li class="relative flex md:flex-col items-start md:items-center gap-3 md:gap-2 md:text-center">
                @if(! $loop->last)
                    <span class="hidden md:block absolute top-4 left-[calc(50%+1.25rem)] right-[calc(-50%+1.25rem)] h-0.5 {{ $step['state'] === 'done' ? 'bg-emerald-500' : 'bg-slate-200 dark:bg-slate-700' }}" aria-hidden="true"></span>
                @endif
                <span class="relative z-10 w-8 h-8 rounded-full border-2 flex items-center justify-center text-xs font-bold shrink-0 {{ $circle }}">
                    @if($step['state'] === 'done')
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" /></svg>
                    @elseif($step['state'] === 'warn')
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M12 8v4m0 4h.01" /></svg>
                    @else
                        {{ $i + 1 }}
                    @endif
                </span>
                <div class="min-w-0">
                    <p class="text-xs font-bold {{ $isCurrent || $step['state'] !== 'pending' ? 'text-slate-800 dark:text-slate-100' : 'text-slate-500 dark:text-slate-400' }}">{{ $step['title'] }}</p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 leading-snug">{{ $step['desc'] }}</p>
                </div>
            </li>
        @endforeach
    </ol>
</section>

<section class="grid grid-cols-1 md:grid-cols-3 gap-4">
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Status KRS (SIAKAD/Feeder)</p>
        @if($academicSnapshot)
            <p class="text-xl font-bold mt-1 {{ $academicSnapshot->krs_submitted ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                {{ $academicSnapshot->krs_submitted ? 'Sudah Isi KRS' : 'Belum Isi KRS' }}
            </p>
            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">{{ $academicSnapshot->krs_total_sks }} SKS &middot; {{ $academicSnapshot->krs_course_count }} mata kuliah</p>
        @else
            <p class="text-sm font-semibold text-slate-500 dark:text-slate-400 mt-2">Belum tersinkron</p>
        @endif
    </div>
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">IPS &middot; IPK Terakhir</p>
        <p class="text-xl font-bold text-slate-800 dark:text-slate-100 mt-1 tabular-nums">
            {{ $academicSnapshot?->ips !== null ? number_format((float) $academicSnapshot->ips, 2) : '-' }}
            <span class="text-slate-400">&middot;</span>
            {{ $academicSnapshot?->ipk !== null ? number_format((float) $academicSnapshot->ipk, 2) : '-' }}
        </p>
        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Sumber: Neo Feeder PDDIKTI</p>
    </div>
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Riwayat Sesi Anda</p>
        <p class="text-xl font-bold text-slate-800 dark:text-slate-100 mt-1 tabular-nums">{{ $stats['total'] }} <span class="text-xs font-medium text-slate-500 dark:text-slate-400">sesi</span></p>
        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">{{ $stats['approved'] }} disetujui &middot; {{ $stats['pending'] }} menunggu &middot; {{ $stats['revision'] }} revisi</p>
    </div>
</section>

@if($academicSnapshot && $academicSnapshot->krs_submitted && ! empty($academicSnapshot->krs_courses))
    <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Mata Kuliah KRS Semester Ini</h3>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">Tersinkron dari Neo Feeder PDDIKTI &middot; {{ $academicSnapshot->krs_course_count }} mata kuliah</p>
            </div>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-800 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60">
                Total {{ $academicSnapshot->krs_total_sks }} SKS
            </span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 dark:divide-slate-800 text-left text-xs">
                <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                    <tr>
                        <th class="px-5 py-2.5 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Kode</th>
                        <th class="px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Nama Mata Kuliah</th>
                        <th class="px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-center">Kelas</th>
                        <th class="px-5 py-2.5 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-right">SKS</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach($academicSnapshot->krs_courses as $course)
                        <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/20">
                            <td class="px-5 py-2.5 font-mono text-slate-600 dark:text-slate-300 whitespace-nowrap">{{ $course['kode'] ?? '-' }}</td>
                            <td class="px-4 py-2.5 font-medium text-slate-800 dark:text-slate-100">{{ $course['nama'] ?? '-' }}</td>
                            <td class="px-4 py-2.5 text-center text-slate-600 dark:text-slate-300 whitespace-nowrap">{{ $course['kelas'] ?? '-' }}</td>
                            <td class="px-5 py-2.5 text-right font-semibold text-slate-800 dark:text-slate-100 tabular-nums whitespace-nowrap">{{ $course['sks'] ?? 0 }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endif

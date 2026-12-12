@php
    $mandatory = $mandatorySessionThisPeriod;
    $hasPa = (bool) ($assignment && $assignment->advisor);
    $hasSchedule = $activePeriod && $activePeriod->hasAdvisingSchedule();
    $submitted = (bool) $mandatory;
    $approved = $mandatory && $mandatory->status === 'approved';
    $needsRevision = $mandatory && $mandatory->status === 'revision';

    if ($approved) {
        $statusTitle = 'Sudah Perwalian';
        $statusDesc = 'Perwalian semester ini telah disetujui oleh Dosen PA' . ($mandatory->reviewed_at ? ' pada ' . $mandatory->reviewed_at->locale('id')->translatedFormat('d M Y') : '') . '. Kartu Kendali Perwalian siap dicetak.';
        $statusPill = 'Disetujui PA';
        $pillClass = 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60';
        $iconWrapClass = 'bg-emerald-50 text-emerald-600 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-400 dark:border-emerald-800/60';
        $titleClass = 'text-emerald-700 dark:text-emerald-400';
    } elseif ($needsRevision) {
        $statusTitle = 'Belum Perwalian (Perlu Revisi)';
        $statusDesc = 'Pengajuan perwalian Anda memerlukan perbaikan. Silakan periksa catatan Dosen PA di bawah dan ajukan ulang.';
        $statusPill = 'Perlu Revisi';
        $pillClass = 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60';
        $iconWrapClass = 'bg-rose-50 text-rose-600 border-rose-200 dark:bg-rose-950/40 dark:text-rose-400 dark:border-rose-800/60';
        $titleClass = 'text-rose-700 dark:text-rose-400';
    } elseif ($submitted) {
        $statusTitle = 'Menunggu ACC PA';
        $statusDesc = 'Pengajuan perwalian telah dikirim pada ' . $mandatory->session_date->locale('id')->translatedFormat('d M Y') . ' dan sedang menunggu persetujuan Dosen PA.';
        $statusPill = 'Menunggu ACC PA';
        $pillClass = 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60';
        $iconWrapClass = 'bg-amber-50 text-amber-600 border-amber-200 dark:bg-amber-950/40 dark:text-amber-400 dark:border-amber-800/60';
        $titleClass = 'text-amber-700 dark:text-amber-400';
    } else {
        $statusTitle = 'Belum Perwalian';
        $statusDesc = $hasSchedule
            ? 'Anda belum melaksanakan perwalian pada periode ' . $activePeriod->name . ' (jadwal: ' . $activePeriod->advising_start_date->locale('id')->translatedFormat('d M') . ' - ' . $activePeriod->advising_end_date->locale('id')->translatedFormat('d M Y') . ').'
            : 'Anda belum melaksanakan perwalian pada periode ' . ($activePeriod?->name ?? 'berjalan') . '. Pantau jadwal perwalian dari Kaprodi atau Dosen PA.';
        $statusPill = 'Belum Perwalian';
        $pillClass = 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60';
        $iconWrapClass = 'bg-rose-50 text-rose-600 border-rose-200 dark:bg-rose-950/40 dark:text-rose-400 dark:border-rose-800/60';
        $titleClass = 'text-rose-700 dark:text-rose-400';
    }
@endphp

<section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div class="flex items-start gap-4 min-w-0">
        <span class="w-11 h-11 rounded-2xl border flex items-center justify-center shrink-0 {{ $iconWrapClass }}">
            @if($approved)
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7" /></svg>
            @elseif($submitted && ! $needsRevision)
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            @else
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
            @endif
        </span>
        <div class="min-w-0 space-y-1">
            <div class="flex flex-wrap items-center gap-2">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Status Perwalian Semester Ini</p>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $pillClass }}">
                    {{ $statusPill }}
                </span>
            </div>
            <h2 class="text-lg sm:text-xl font-bold {{ $titleClass }}">{{ $statusTitle }}</h2>
            <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">{{ $statusDesc }}</p>
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-2 shrink-0">
        @if($approved)
            <a href="{{ route('perwalian.control-card') }}" target="_blank" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                Cetak Kartu PDF
            </a>
        @else
            <a href="{{ route('perwalian.schedule.index') }}" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                Lihat Jadwal Perwalian
            </a>
        @endif
    </div>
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

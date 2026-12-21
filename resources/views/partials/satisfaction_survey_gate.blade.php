@php
    $completedCount = (int) ($surveyGate['completed_count'] ?? 0);
    $totalCount = (int) ($surveyGate['total_count'] ?? 2);
    $percent = $totalCount > 0 ? (int) round(($completedCount / $totalCount) * 100) : 0;
    $stageLabel = $stageLabel ?? 'Seminar / Sidang';
@endphp

<div class="bg-white dark:bg-slate-900 rounded-2xl border border-amber-200 dark:border-amber-800/60 shadow-sm overflow-hidden">
    {{-- Header --}}
    <div class="px-5 py-4 sm:px-6 sm:py-5 bg-amber-50/70 dark:bg-amber-950/30 border-b border-amber-200/80 dark:border-amber-800/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-start gap-3.5 min-w-0">
            <span class="w-10 h-10 rounded-xl bg-amber-100 dark:bg-amber-900/60 text-amber-700 dark:text-amber-300 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                </svg>
            </span>
            <div class="min-w-0">
                <h3 class="text-sm sm:text-base font-bold text-slate-800 dark:text-slate-100">
                    Prasyarat Wajib: Survei Kepuasan Mahasiswa
                </h3>
                <p class="text-xs text-slate-600 dark:text-slate-300 mt-0.5 leading-relaxed">
                    Sebelum formulir pendaftaran <strong>{{ $stageLabel }}</strong> dibuka, silakan lengkapi kedua survei kepuasan berikut untuk periode <strong>{{ $surveyGate['period_name'] ?? '-' }}</strong>.
                </p>
            </div>
        </div>
        <span class="inline-flex items-center px-3 py-1.5 rounded-xl text-xs font-bold bg-white dark:bg-slate-900 border border-amber-200 dark:border-amber-800/60 text-amber-800 dark:text-amber-300 tabular-nums shrink-0 self-start sm:self-center">
            {{ $completedCount }} / {{ $totalCount }} Selesai
        </span>
    </div>

    <div class="p-5 sm:p-6 space-y-5">
        {{-- Progress Bar --}}
        <div class="space-y-1.5">
            <div class="flex items-center justify-between text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                <span>Progres Pengisian Survei</span>
                <span class="tabular-nums">{{ $percent }}%</span>
            </div>
            <div class="w-full h-2 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                <div class="h-full rounded-full bg-orange-600 dark:bg-orange-500 transition-all duration-300" style="width: {{ $percent }}%"></div>
            </div>
        </div>

        {{-- Survey Checklist --}}
        <div class="space-y-3">
            @foreach($surveyGate['items'] ?? [] as $item)
                <div class="p-4 rounded-xl border flex flex-col sm:flex-row sm:items-center justify-between gap-3 {{ $item['is_completed'] ? 'bg-emerald-50/50 dark:bg-emerald-950/20 border-emerald-200/80 dark:border-emerald-800/50' : 'bg-slate-50/70 dark:bg-slate-800/40 border-slate-200/80 dark:border-slate-700/80' }}">
                    <div class="flex items-start gap-3 min-w-0">
                        @if($item['is_completed'])
                            <span class="w-7 h-7 rounded-lg bg-emerald-100 dark:bg-emerald-900/60 text-emerald-700 dark:text-emerald-300 flex items-center justify-center shrink-0 mt-0.5">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                            </span>
                        @else
                            <span class="w-7 h-7 rounded-lg bg-amber-100 dark:bg-amber-900/60 text-amber-700 dark:text-amber-300 flex items-center justify-center shrink-0 mt-0.5">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            </span>
                        @endif
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100">{{ $item['short_label'] }}</p>
                                @if($item['is_completed'])
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">Sudah Diisi</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300">Belum Diisi</span>
                                @endif
                            </div>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 leading-relaxed">{{ $item['title'] }}</p>
                        </div>
                    </div>

                    @if(! $item['is_completed'])
                        <a href="{{ $item['url'] }}"
                           class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center justify-center gap-1.5 shrink-0 transition-colors">
                            <span>Isi Survei Sekarang</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" /></svg>
                        </a>
                    @else
                        <span class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-300 shrink-0">
                            @if($item['submitted_at'])
                                {{ $item['submitted_at']->translatedFormat('d M Y') }}
                            @else
                                Terpenuhi
                            @endif
                        </span>
                    @endif
                </div>
            @endforeach
        </div>

        {{-- Info Footer --}}
        <div class="p-3.5 rounded-xl bg-blue-50/70 dark:bg-blue-950/30 border border-blue-200/70 dark:border-blue-800/50 flex items-start gap-2.5 text-xs text-blue-800 dark:text-blue-300">
            <svg class="w-4 h-4 shrink-0 mt-0.5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            <p class="leading-relaxed">
                Cukup isi <strong>1 kali per periode akademik</strong>. Setelah kedua survei selesai, Anda akan otomatis diarahkan kembali ke sini dan statusnya berlaku untuk pendaftaran Seminar Proposal maupun Sidang Skripsi di periode yang sama.
            </p>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <!-- Left Widget: Status ACC Pembimbing & Gelombang Pendaftaran Aktif -->
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden flex flex-col justify-between">
        <div>
            <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="w-7 h-7 rounded-lg bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h3 class="text-xs font-black uppercase tracking-wider text-slate-800 dark:text-slate-100 truncate">Status ACC &amp; Gelombang Ujian</h3>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">Kesiapan persetujuan pembimbing &amp; periode pendaftaran.</p>
                    </div>
                </div>
            </div>

            <div class="p-5 space-y-4">
                @if($thesis)
                    @php
                        $hasP2 = !empty($thesis->pembimbing2_id);
                        $accUpReady = $thesis->isAccUpFinal();
                        $accSidangReady = $thesis->isAccSidangFinal();
                    @endphp
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <!-- ACC Seminar Proposal -->
                        <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/70 dark:border-slate-700/70 space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-slate-800 dark:text-slate-100">ACC Seminar UP</span>
                                @if($accUpReady)
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800/60">Lengkap</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800/60">Menunggu</span>
                                @endif
                            </div>
                            <div class="space-y-1.5 text-[11px]">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-slate-600 dark:text-slate-400">Pembimbing 1</span>
                                    <span class="inline-flex items-center gap-1 font-bold {{ $thesis->acc_up_p1 ? 'text-emerald-700 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400' }}">
                                        @if($thesis->acc_up_p1)
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                                            <span>Sudah ACC</span>
                                        @else
                                            <span>Belum ACC</span>
                                        @endif
                                    </span>
                                </div>
                                @if($hasP2)
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-slate-600 dark:text-slate-400">Pembimbing 2</span>
                                        <span class="inline-flex items-center gap-1 font-bold {{ $thesis->acc_up_p2 ? 'text-emerald-700 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400' }}">
                                            @if($thesis->acc_up_p2)
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                                                <span>Sudah ACC</span>
                                            @else
                                                <span>Belum ACC</span>
                                            @endif
                                        </span>
                                    </div>
                                @endif
                            </div>
                            @if($accUpReady && (!$seminar || $seminar->status === 'rejected') && !$progress['seminarDone'])
                                <a href="{{ route('seminar-applications.index') }}" class="mt-1 w-full inline-flex items-center justify-center gap-1 h-8 px-3 rounded-lg bg-orange-600 hover:bg-orange-700 text-white text-[11px] font-bold transition-colors">
                                    <span>Daftar Seminar</span>
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"></path></svg>
                                </a>
                            @endif
                        </div>

                        <!-- ACC Sidang Akhir -->
                        <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/70 dark:border-slate-700/70 space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-slate-800 dark:text-slate-100">ACC Sidang Akhir</span>
                                @if($accSidangReady)
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800/60">Lengkap</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-600 border border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700">Belum</span>
                                @endif
                            </div>
                            <div class="space-y-1.5 text-[11px]">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-slate-600 dark:text-slate-400">Pembimbing 1</span>
                                    <span class="inline-flex items-center gap-1 font-bold {{ $thesis->acc_sidang_p1 ? 'text-emerald-700 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400' }}">
                                        @if($thesis->acc_sidang_p1)
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                                            <span>Sudah ACC</span>
                                        @else
                                            <span>Belum ACC</span>
                                        @endif
                                    </span>
                                </div>
                                @if($hasP2)
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-slate-600 dark:text-slate-400">Pembimbing 2</span>
                                        <span class="inline-flex items-center gap-1 font-bold {{ $thesis->acc_sidang_p2 ? 'text-emerald-700 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400' }}">
                                            @if($thesis->acc_sidang_p2)
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                                                <span>Sudah ACC</span>
                                            @else
                                                <span>Belum ACC</span>
                                            @endif
                                        </span>
                                    </div>
                                @endif
                            </div>
                            @if($accSidangReady && (!$defense || $defense->status === 'rejected') && !$progress['defenseDone'])
                                <a href="{{ route('thesis-defense-applications.index') }}" class="mt-1 w-full inline-flex items-center justify-center gap-1 h-8 px-3 rounded-lg bg-orange-600 hover:bg-orange-700 text-white text-[11px] font-bold transition-colors">
                                    <span>Daftar Sidang</span>
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"></path></svg>
                                </a>
                            @endif
                        </div>
                    </div>
                @else
                    <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200/70 dark:border-slate-700/70 text-xs text-slate-500 dark:text-slate-400">
                        Status ACC pembimbing akan tampil otomatis setelah pengajuan judul skripsi Anda disetujui.
                    </div>
                @endif

                <!-- Active Wave Countdown -->
                @if(!empty($activeWaveInfo))
                    @php
                        $waveStart = !empty($activeWaveInfo['start_date']) ? \Carbon\Carbon::parse($activeWaveInfo['start_date'])->locale('id')->translatedFormat('d M Y') : null;
                        $waveEnd = !empty($activeWaveInfo['end_date']) ? \Carbon\Carbon::parse($activeWaveInfo['end_date'])->locale('id')->translatedFormat('d M Y') : null;
                        $waveExpired = !empty($activeWaveInfo['is_expired']);
                        $waveDays = $activeWaveInfo['days_remaining'];
                    @endphp
                    <div class="p-3.5 rounded-xl bg-blue-50/70 dark:bg-blue-950/30 border border-blue-200/80 dark:border-blue-800/60 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full {{ $waveExpired ? 'bg-slate-400' : 'bg-blue-600 animate-pulse' }} shrink-0"></span>
                                <span class="text-[11px] font-black uppercase tracking-wider text-blue-700 dark:text-blue-300">Gelombang Aktif</span>
                            </div>
                            <p class="text-xs font-bold text-slate-800 dark:text-slate-100 mt-0.5 truncate">{{ $activeWaveInfo['name'] }}</p>
                            @if($waveStart && $waveEnd)
                                <p class="text-[11px] text-slate-600 dark:text-slate-400 mt-0.5">{{ $waveStart }} &ndash; {{ $waveEnd }}</p>
                            @endif
                        </div>
                        <div class="shrink-0">
                            @if($waveExpired)
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-slate-100 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700">
                                    Pendaftaran Berakhir
                                </span>
                            @elseif($waveDays !== null && $waveDays === 0)
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-950/50 dark:text-rose-300 dark:border-rose-800/60">
                                    Hari Terakhir!
                                </span>
                            @elseif($waveDays !== null && $waveDays > 0)
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-blue-100 text-blue-800 border border-blue-200 dark:bg-blue-950/70 dark:text-blue-200 dark:border-blue-800">
                                    {{ $waveDays }} Hari Tersisa
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800/60">
                                    Dibuka
                                </span>
                            @endif
                        </div>
                    </div>
                @else
                    <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200/70 dark:border-slate-700/70 flex items-center justify-between gap-2 text-[11px] text-slate-500 dark:text-slate-400">
                        <span>Belum ada gelombang pendaftaran Seminar/Sidang yang dibuka saat ini.</span>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Right Widget: Referensi Riset AI & Kelengkapan Profil -->
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden flex flex-col justify-between">
        <div>
            <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="w-7 h-7 rounded-lg bg-blue-50 dark:bg-blue-950/50 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h3 class="text-xs font-black uppercase tracking-wider text-slate-800 dark:text-slate-100 truncate">Pustaka Riset &amp; Kelengkapan Profil</h3>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">Kata kunci jurnal otomatis &amp; kesiapan biodata akun.</p>
                    </div>
                </div>
            </div>

            <div class="p-5 space-y-4">
                <!-- AI Journal Keywords Block -->
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold text-slate-800 dark:text-slate-100">Referensi Jurnal untuk Judul Anda</span>
                        <a href="{{ route('repositories.journals', !empty($studentResearchKeywords['query']) ? ['q' => $studentResearchKeywords['query']] : []) }}" class="text-[11px] font-bold text-orange-600 dark:text-orange-400 hover:underline shrink-0">
                            Buka Pustaka &rarr;
                        </a>
                    </div>

                    @if(!empty($studentResearchKeywords['chips']))
                        <div class="flex flex-wrap gap-1.5">
                            @foreach($studentResearchKeywords['chips'] as $chip)
                                <a href="{{ route('repositories.journals', ['q' => $chip]) }}" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-slate-50 hover:bg-orange-50 text-slate-700 hover:text-orange-700 border border-slate-200 hover:border-orange-200 dark:bg-slate-800/70 dark:hover:bg-orange-950/40 dark:text-slate-200 dark:hover:text-orange-300 dark:border-slate-700 dark:hover:border-orange-800/60 transition-colors">
                                    <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                                    <span>{{ $chip }}</span>
                                </a>
                            @endforeach
                        </div>
                    @else
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">
                            Ajukan judul skripsi agar sistem dapat menyarankan kata kunci pencarian jurnal ilmiah secara otomatis.
                        </p>
                    @endif

                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        <a href="{{ route('repositories.bookmarks') }}" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-slate-50 hover:bg-slate-100 dark:bg-slate-800/60 dark:hover:bg-slate-800 border border-slate-200 dark:border-slate-700 text-[11px] font-semibold text-slate-700 dark:text-slate-200 transition-colors">
                            <svg class="w-3.5 h-3.5 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z"></path></svg>
                            <span>Bookmark Saya ({{ $studentBookmarksCount ?? 0 }})</span>
                        </a>
                        <a href="{{ route('guidance-documents.index') }}" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-slate-50 hover:bg-slate-100 dark:bg-slate-800/60 dark:hover:bg-slate-800 border border-slate-200 dark:border-slate-700 text-[11px] font-semibold text-slate-700 dark:text-slate-200 transition-colors">
                            <svg class="w-3.5 h-3.5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                            <span>Dokumen Panduan</span>
                        </a>
                        <a href="{{ route('repositories.index') }}" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-slate-50 hover:bg-slate-100 dark:bg-slate-800/60 dark:hover:bg-slate-800 border border-slate-200 dark:border-slate-700 text-[11px] font-semibold text-slate-700 dark:text-slate-200 transition-colors">
                            <svg class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                            <span>Repositori Skripsi</span>
                        </a>
                    </div>
                </div>

                <!-- Profile Completeness Checklist -->
                <div class="pt-3.5 border-t border-slate-100 dark:border-slate-800 space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold text-slate-800 dark:text-slate-100">Kelengkapan Profil Akun</span>
                        @if(!empty($studentProfileChecklist['is_complete']))
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800/60">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                                <span>Lengkap ({{ $studentProfileChecklist['completed_count'] }}/{{ $studentProfileChecklist['total_count'] }})</span>
                            </span>
                        @else
                            <span class="text-[11px] font-bold text-amber-700 dark:text-amber-300">
                                {{ $studentProfileChecklist['completed_count'] ?? 0 }}/{{ $studentProfileChecklist['total_count'] ?? 5 }} ({{ $studentProfileChecklist['percent'] ?? 0 }}%)
                            </span>
                        @endif
                    </div>

                    <div class="w-full h-1.5 rounded-full bg-slate-200 dark:bg-slate-700 overflow-hidden" role="progressbar" aria-valuenow="{{ $studentProfileChecklist['percent'] ?? 0 }}" aria-valuemin="0" aria-valuemax="100" aria-label="Kelengkapan profil akun">
                        <div class="h-full rounded-full transition-all duration-700 {{ !empty($studentProfileChecklist['is_complete']) ? 'bg-emerald-500' : 'bg-amber-500' }}" style="width: {{ $studentProfileChecklist['percent'] ?? 0 }}%"></div>
                    </div>

                    @if(empty($studentProfileChecklist['is_complete']) && !empty($studentProfileChecklist['missing_labels']))
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <p class="text-[11px] text-slate-600 dark:text-slate-400">
                                Belum diisi: <strong class="text-slate-800 dark:text-slate-200">{{ implode(', ', $studentProfileChecklist['missing_labels']) }}</strong>.
                            </p>
                            <a href="{{ route('profile.edit') }}" class="inline-flex items-center gap-1 text-[11px] font-bold text-orange-600 dark:text-orange-400 hover:underline shrink-0">
                                <span>Lengkapi Profil</span>
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"></path></svg>
                            </a>
                        </div>
                    @else
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">
                            Profil, kontak WhatsApp, dan tanda tangan digital Anda siap digunakan untuk Kartu Bimbingan &amp; pendaftaran ujian.
                        </p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

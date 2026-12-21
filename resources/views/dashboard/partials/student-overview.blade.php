            @php
                $isGraduated = $progress['isGraduated'];
                $progressPercent = $progress['percent'];
                $seminarDone = $progress['seminarDone'];
                $defenseDone = $progress['defenseDone'];
                $currentStage = $progress['currentStage'];
                $stages = $progress['stages'];
                $activeStageItem = collect($stages)->firstWhere('is_current', true) ?? collect($stages)->firstWhere('is_completed', false) ?? ($stages[0] ?? null);
                $sessionTarget = 8;
                $sessionProgressPct = min(100, (int) round((($pastSessionsCount ?? 0) / $sessionTarget) * 100));
                $healthBadge = $thesis ? $thesis->mentoring_health_badge : null;
            @endphp

            @if($isStale)
                <div class="{{ $isCriticalStale ? 'bg-rose-50 dark:bg-rose-950/40 border-rose-200 dark:border-rose-800/60' : 'bg-amber-50 dark:bg-amber-950/40 border-amber-200 dark:border-amber-800/60' }} border p-4 sm:p-5 rounded-2xl mb-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 sm:gap-4 shadow-xs">
                    <div class="flex items-start gap-3.5 min-w-0">
                        <div class="w-10 h-10 sm:w-11 sm:h-11 {{ $isCriticalStale ? 'bg-rose-600 text-white shadow-rose-600/20 animate-pulse' : 'bg-amber-500 text-white shadow-amber-500/20' }} rounded-xl sm:rounded-2xl flex items-center justify-center shrink-0 shadow-md mt-0.5">
                            <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between sm:justify-start gap-2 flex-wrap">
                                <h4 class="text-xs font-black {{ $isCriticalStale ? 'text-rose-950 dark:text-rose-100' : 'text-amber-950 dark:text-amber-100' }} uppercase tracking-wider">
                                    {{ $isCriticalStale ? 'Peringatan Bimbingan Macet (> 2 Minggu)' : 'Peringatan Dini Bimbingan (> 1 Minggu)' }}
                                </h4>
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-black uppercase shrink-0 {{ $isCriticalStale ? 'bg-rose-200 text-rose-900 dark:bg-rose-900 dark:text-rose-200' : 'bg-amber-200 text-amber-900 dark:bg-amber-900 dark:text-amber-200' }}">
                                    {{ $daysSinceLastSession }} Hari Belum Bimbingan
                                </span>
                            </div>
                            <p class="text-xs {{ $isCriticalStale ? 'text-rose-800 dark:text-rose-300' : 'text-amber-800 dark:text-amber-300' }} font-medium mt-1 leading-relaxed">
                                Sesuai standar prodi, mahasiswa dianjurkan bimbingan minimal 1x per minggu. Segera jadwalkan bimbingan dengan dosen pembimbing Anda agar skripsi berjalan lancar!
                            </p>
                        </div>
                    </div>
                    <div class="w-full sm:w-auto shrink-0">
                        <a href="{{ route('mentoring-sessions.create') }}" class="w-full sm:w-auto min-h-[38px] px-4 py-2 {{ $isCriticalStale ? 'bg-rose-600 hover:bg-rose-700 shadow-rose-600/20' : 'bg-amber-600 hover:bg-amber-700 shadow-amber-600/20' }} text-white text-xs font-black uppercase tracking-wider rounded-xl transition-all shadow-md hover:scale-[1.02] active:scale-95 flex items-center justify-center cursor-pointer">
                            Jadwalkan Bimbingan
                        </a>
                    </div>
                </div>
            @endif

            @if(Auth::user()->is_critical_semester)
                <div class="bg-rose-50/90 dark:bg-rose-950/40 border border-rose-200/90 dark:border-rose-800/60 rounded-2xl p-4 sm:p-5 shadow-xs mb-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 sm:gap-4">
                    <div class="flex items-start gap-3.5 min-w-0">
                        <div class="w-10 h-10 sm:w-11 sm:h-11 bg-rose-600 dark:bg-rose-500 text-white rounded-xl sm:rounded-2xl flex items-center justify-center shrink-0 shadow-md shadow-rose-600/20 mt-0.5">
                            <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between sm:justify-start gap-2 flex-wrap">
                                <h4 class="text-xs font-black uppercase tracking-wider text-rose-950 dark:text-rose-100">Peringatan Masa Studi Kritikal</h4>
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-black uppercase tracking-wider bg-rose-200/80 text-rose-900 dark:bg-rose-900/60 dark:text-rose-200 border border-rose-300/80 dark:border-rose-700/60 shrink-0">Semester {{ Auth::user()->current_semester }}</span>
                            </div>
                            <p class="text-xs text-rose-800 dark:text-rose-300/90 font-medium mt-1 leading-relaxed">
                                Anda telah memasuki semester batas akhir. Harap prioritaskan penyelesaian skripsi untuk menghindari sanksi Drop Out (DO). Hubungi Koordinator Prodi jika butuh asistensi khusus.
                            </p>
                        </div>
                    </div>
                    <div class="w-full sm:w-auto shrink-0 flex justify-end">
                        <span class="w-full sm:w-auto text-center px-3 py-1.5 bg-rose-200/60 dark:bg-rose-900/40 text-rose-900 dark:text-rose-200 text-[11px] font-black uppercase tracking-widest rounded-xl border border-rose-300/60 dark:border-rose-700/60">
                            Perhatian Khusus
                        </span>
                    </div>
                </div>
            @endif

            <!-- Student Action Center (Hanya tampil jika ada tugas mendesak) -->
            @if(!empty($studentActionCenter['items']))
                <div class="bg-white dark:bg-slate-900 border border-orange-200/90 dark:border-orange-800/50 rounded-2xl shadow-sm overflow-hidden mb-6">
                    <div class="px-5 py-3.5 bg-orange-50/70 dark:bg-orange-950/30 border-b border-orange-100 dark:border-orange-800/50 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <span class="w-7 h-7 rounded-lg bg-orange-600 text-white flex items-center justify-center shrink-0 shadow-xs">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                                </svg>
                            </span>
                            <div>
                                <h3 class="text-xs font-black uppercase tracking-wider text-slate-800 dark:text-slate-100">Perlu Tindakan Anda</h3>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">Selesaikan item prioritas berikut agar progres skripsi Anda tidak tertunda.</p>
                            </div>
                        </div>
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-black bg-orange-100 text-orange-800 border border-orange-200 dark:bg-orange-950/80 dark:text-orange-300 dark:border-orange-800">
                            {{ $studentActionCenter['total_actions'] }} Tugas Prioritas
                        </span>
                    </div>
                    <div class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($studentActionCenter['items'] as $action)
                            @php
                                $toneClasses = match ($action['tone']) {
                                    'rose' => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/50 dark:text-rose-300 dark:border-rose-800/70',
                                    'blue' => 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/50 dark:text-blue-300 dark:border-blue-800/70',
                                    default => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800/70',
                                };
                                $btnClasses = match ($action['tone']) {
                                    'rose' => 'bg-rose-600 hover:bg-rose-700 text-white',
                                    'blue' => 'bg-blue-600 hover:bg-blue-700 text-white',
                                    default => 'bg-orange-600 hover:bg-orange-700 text-white',
                                };
                            @endphp
                            <div class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition-colors">
                                <div class="min-w-0 space-y-1">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold border {{ $toneClasses }}">
                                            {{ $action['badge'] }}
                                        </span>
                                        <p class="text-xs font-bold text-slate-800 dark:text-slate-100">{{ $action['title'] }}</p>
                                    </div>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 leading-relaxed">{{ $action['subtitle'] }}</p>
                                </div>
                                <a href="{{ $action['url'] }}" class="inline-flex items-center justify-center gap-1.5 h-9 px-3.5 rounded-xl text-xs font-bold shadow-xs transition-colors shrink-0 whitespace-nowrap {{ $btnClasses }}">
                                    <span>{{ $action['cta'] }}</span>
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"></path>
                                    </svg>
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Roadmap Akademik Mahasiswa (Hero Section - 6 Tahap) -->
            <div class="bg-white dark:bg-slate-800/50 dark:backdrop-blur-xl p-6 sm:p-8 rounded-3xl shadow-xl shadow-slate-200/40 dark:shadow-none border border-slate-200/80 dark:border-slate-700/50 mb-6 relative overflow-hidden group">
                <!-- Decorative Ambient Glows -->
                <div class="absolute -top-24 -right-24 w-64 h-64 bg-orange-500/5 rounded-full blur-3xl group-hover:bg-orange-500/10 transition-colors duration-700 pointer-events-none"></div>
                <div class="absolute -bottom-24 -left-24 w-64 h-64 bg-indigo-500/5 rounded-full blur-3xl group-hover:bg-indigo-500/10 transition-colors duration-700 pointer-events-none"></div>

                <!-- Hero Section Header: Title, Pembimbing, and Progress Gauge -->
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 mb-8 relative z-10">
                    <div class="min-w-0">
                        @if($thesis)
                            <h3 class="text-lg sm:text-xl font-black text-slate-800 dark:text-slate-100 uppercase tracking-tight mb-1 max-w-2xl leading-snug">
                                {{ $thesis->final_title ?? $thesis->title }}
                            </h3>
                            <p class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-4">
                                Pembimbing: {{ $thesis->pembimbing1->name ?? 'Belum Ditentukan' }} &amp; {{ $thesis->pembimbing2->name ?? 'Belum Ditentukan' }}
                            </p>
                            <!-- Quick Actions Bar -->
                            <div class="flex flex-wrap items-center gap-2">
                                @if(!$isGraduated && $thesis->status === 'active')
                                    <a href="{{ route('mentoring-sessions.create') }}" class="inline-flex items-center gap-1.5 h-9 px-3.5 bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold rounded-xl shadow-sm transition-colors cursor-pointer">
                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4"></path></svg>
                                        <span>Ajukan Bimbingan</span>
                                    </a>
                                @endif
                                @if($thesis->status !== 'completed' && !$thesis->isAccSidangFinal())
                                    <button type="button" @click="$dispatch('open-edit-thesis-modal')" onclick="document.getElementById('edit-thesis-modal').classList.remove('hidden'); if(document.getElementById('edit-thesis-modal').__x) { document.getElementById('edit-thesis-modal').__x.$data.open = true; }" class="inline-flex items-center gap-1.5 h-9 px-3.5 bg-white hover:bg-slate-50 dark:bg-slate-900 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-bold rounded-xl transition-colors border border-slate-200 dark:border-slate-700 shadow-2xs cursor-pointer">
                                        <svg class="w-3.5 h-3.5 text-orange-600 dark:text-orange-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                        <span>Revisi Judul</span>
                                    </button>
                                @endif
                                <a href="{{ route('profile.edit') }}#printable-mentoring-card-area" class="inline-flex items-center gap-1.5 h-9 px-3.5 bg-white hover:bg-slate-50 dark:bg-slate-900 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-bold rounded-xl transition-colors border border-slate-200 dark:border-slate-700 shadow-2xs cursor-pointer">
                                    <svg class="w-3.5 h-3.5 text-blue-600 dark:text-blue-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"></path></svg>
                                    <span>Kartu Bimbingan</span>
                                </a>
                                <a href="{{ route('logbooks.export-pdf') }}" target="_blank" class="inline-flex items-center gap-1.5 h-9 px-3.5 bg-white hover:bg-slate-50 dark:bg-slate-900 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-bold rounded-xl transition-colors border border-slate-200 dark:border-slate-700 shadow-2xs cursor-pointer">
                                    <svg class="w-3.5 h-3.5 text-rose-600 dark:text-rose-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                    <span>Logbook PDF</span>
                                </a>
                            </div>
                        @else
                            <h3 class="text-lg sm:text-xl font-black text-slate-800 dark:text-slate-100 tracking-tight mb-1">
                                Selamat Datang di SIBIMA FASILKOM
                            </h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mb-3.5">
                                Mulai perjalanan tugas akhir Anda dengan mengajukan judul skripsi melalui tombol di bawah atau klik tahap Judul.
                            </p>
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('theses.create') }}" class="inline-flex items-center h-9 px-4 bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold rounded-xl transition-all shadow-sm cursor-pointer">
                                    <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                                    Ajukan Judul Skripsi Sekarang
                                </a>
                                <a href="{{ route('repositories.journals') }}" class="inline-flex items-center gap-1.5 h-9 px-3.5 bg-white hover:bg-slate-50 dark:bg-slate-900 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-bold rounded-xl border border-slate-200 dark:border-slate-700 transition-colors cursor-pointer">
                                    <svg class="w-3.5 h-3.5 text-orange-600 dark:text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                                    <span>Eksplor Pustaka Jurnal</span>
                                </a>
                            </div>
                        @endif
                    </div>

                    <div class="w-full md:w-auto shrink-0">
                        <div class="w-full sm:w-auto min-w-[240px] bg-slate-50 dark:bg-slate-900/60 rounded-2xl border border-slate-200/70 dark:border-slate-700/60 shadow-xs overflow-hidden divide-y divide-slate-200/70 dark:divide-slate-700/60">
                            <!-- Progress Metric Row -->
                            <div class="flex items-center justify-between gap-5 p-4">
                                <div>
                                    <p class="text-[11px] font-black text-slate-500 dark:text-slate-400 uppercase tracking-widest leading-none mb-1.5">Capaian Saat Ini</p>
                                    <p class="text-2xl font-black text-slate-800 dark:text-slate-100 tracking-tighter">{{ round($progressPercent) }}%</p>
                                </div>
                                <div class="w-px h-10 bg-slate-200 dark:bg-slate-700"></div>
                                <div class="relative w-14 h-14 shrink-0">
                                    <svg class="w-14 h-14 transform -rotate-90" viewBox="0 0 56 56">
                                        <circle cx="28" cy="28" r="24" stroke="currentColor" stroke-width="4" fill="transparent" class="text-slate-200 dark:text-slate-800" />
                                        <circle cx="28" cy="28" r="24" stroke="currentColor" stroke-width="4" fill="transparent" stroke-dasharray="150.7" stroke-dashoffset="{{ 150.7 - (150.7 * $progressPercent / 100) }}" class="text-orange-600 transition-all duration-1000 ease-out" />
                                    </svg>
                                    <div class="absolute inset-0 flex items-center justify-center">
                                        <svg class="w-5 h-5 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg>
                                    </div>
                                </div>
                            </div>

                            <!-- Integrated Action: Lihat Histori -->
                            <a href="{{ route('student.history') }}" class="flex items-center justify-between gap-2 px-4 py-2.5 bg-white/70 dark:bg-slate-800/50 hover:bg-orange-50/80 dark:hover:bg-orange-950/40 text-[11px] font-bold text-slate-600 dark:text-slate-300 hover:text-orange-600 dark:hover:text-orange-400 transition-all group/hist cursor-pointer">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-slate-400 group-hover/hist:text-orange-600 dark:group-hover/hist:text-orange-400 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                    <span>Lihat Histori Perjalanan</span>
                                </span>
                                <svg class="w-3.5 h-3.5 text-slate-400 group-hover/hist:text-orange-600 dark:group-hover/hist:text-orange-400 group-hover/hist:translate-x-0.5 transition-all" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"></path></svg>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Animated Winding Academic Journey Stepper -->
                <div class="relative z-10">
                    <x-mentoring-3d-process
                        role="mahasiswa"
                        :progress="$progress"
                        :pastSessionsCount="$pastSessionsCount ?? 0"
                        :embedded="true"
                    />
                </div>

                <!-- Footer Stage Insight -->
                <div class="mt-4 pt-4 border-t border-slate-100 dark:border-slate-700/50 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-xl bg-orange-50 dark:bg-orange-950/40 text-orange-600 dark:text-orange-400 flex items-center justify-center shrink-0 shadow-xs">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </div>
                        <p class="text-[11px] font-medium text-slate-600 dark:text-slate-300">
                            @if($currentStage == 1)
                                Judul skripsi Anda sedang dalam tahap pengajuan. Pastikan proposal awal dipersiapkan dan pantau persetujuan dari Koordinator Skripsi / Pembimbing.
                            @elseif($currentStage == 2)
                                Tahap Pendaftaran Seminar. Lakukan bimbingan rutin (minimal 8 sesi bimbingan logbook) dan daftarkan diri untuk pelaksanaan Seminar Proposal jika kuota &amp; syarat telah terpenuhi.
                            @elseif($currentStage == 3)
                                Tahap Revisi Seminar. Silakan diskusikan dan tuntaskan seluruh catatan revisi dari tim dosen penguji seminar hingga mendapatkan persetujuan (ACC).
                            @elseif($currentStage == 4)
                                Tahap Pendaftaran Sidang. Selesaikan naskah skripsi lengkap (Bab 4-5) serta konsultasikan dengan pembimbing untuk pendaftaran Sidang Akhir Skripsi.
                            @elseif($currentStage == 5)
                                Tahap Revisi Sidang. Tuntaskan catatan perbaikan naskah dari penguji sidang skripsi dan minta persetujuan revisi dari seluruh dosen penguji.
                            @elseif($currentStage == 6)
                                Tahap Yudisium &amp; SKL. Lengkapi berkas bebas tanggungan (hardcover skripsi, bebas perpus, bebas lab, dan repositori) untuk menerbitkan <span class="text-emerald-600 dark:text-emerald-400 font-bold">Surat Keterangan Lulus (SKL) Resmi</span>.
                            @else
                                Silakan ajukan judul skripsi untuk memulai perjalanan akademik skripsi Anda di SIBIMA.
                            @endif
                        </p>
                    </div>
                </div>
            </div>

            @if($isGraduated)
                @php
                    $yudisiumDateLabel = $graduation?->formatted_graduation_date
                        ?? ($graduation?->approved_at ? $graduation->approved_at->locale('id')->translatedFormat('d F Y') : null)
                        ?? ($thesis?->updated_at ? $thesis->updated_at->locale('id')->translatedFormat('d F Y') : now()->locale('id')->translatedFormat('d F Y'));
                @endphp
                <div class="bg-slate-900 dark:bg-slate-800/90 rounded-3xl p-6 sm:p-8 text-white shadow-xl relative overflow-hidden mb-6 border border-slate-800 dark:border-slate-700">
                    <div class="absolute top-0 right-0 w-64 h-64 bg-emerald-500/10 rounded-full -mr-32 -mt-32 blur-3xl pointer-events-none"></div>
                    <div class="absolute bottom-0 left-0 w-48 h-48 bg-orange-500/10 rounded-full -ml-24 -mb-24 blur-3xl pointer-events-none"></div>
                    
                    <div class="relative z-10 flex flex-col md:flex-row items-center justify-between gap-6">
                        <div class="flex-1 text-center md:text-left">
                            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-500/20 border border-emerald-400/30 text-emerald-300 text-[11px] font-bold uppercase tracking-wider mb-3">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                                <span>Dinyatakan Lulus{{ $graduation?->predicate ? ' • ' . $graduation->predicate : '' }}</span>
                            </div>
                            <h2 class="text-2xl sm:text-3xl font-black tracking-tight mb-2 text-white">Selamat, {{ Auth::user()->name }}!</h2>
                            <p class="text-slate-300 font-medium text-sm leading-relaxed max-w-2xl">
                                Seluruh tahapan skripsi telah Anda selesaikan dengan baik.
                                @if($graduation?->skl_number)
                                    Nomor SKL resmi Anda: <span class="font-mono font-bold text-amber-300">{{ $graduation->skl_number }}</span>.
                                @endif
                            </p>
                        </div>

                        <div class="hidden lg:block w-px h-24 bg-slate-700"></div>

                        <div class="flex flex-col items-center md:items-end gap-3 shrink-0">
                            <div class="text-center md:text-right">
                                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-widest mb-0.5">Tanggal Yudisium</p>
                                <p class="text-lg font-black text-white tracking-tight">{{ $yudisiumDateLabel }}</p>
                                @if($graduation?->gpa)
                                    <p class="text-xs font-bold text-emerald-300 mt-0.5">IPK {{ number_format((float) $graduation->gpa, 2) }}</p>
                                @endif
                            </div>
                            @if($graduation && $graduation->status === 'approved')
                                <a href="{{ route('graduations.download-skl', $graduation) }}" target="_blank" class="inline-flex items-center gap-2 h-10 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold shadow-sm transition-colors cursor-pointer">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                    <span>Unduh SKL Digital (PDF)</span>
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            @endif

            <!-- Stats Row Mahasiswa -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                <!-- 1. Status Skripsi & Kesehatan Bimbingan -->
                <x-stat-card title="Status Skripsi" :value="$thesis ? ($thesis->status === 'completed' ? 'Lulus' : ($thesis->status === 'active' ? 'Aktif' : 'Menunggu')) : 'Belum Ada'" color="emerald">
                    <x-slot name="icon">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </x-slot>
                    <x-slot name="subtitle">
                        <div class="flex items-center flex-wrap gap-1.5 mt-1">
                            @if($healthBadge)
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold {{ $healthBadge['bg_class'] }}">
                                    {{ $healthBadge['label'] }}
                                </span>
                            @endif
                            @if(Auth::user()->current_semester)
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700">
                                    Sem {{ Auth::user()->current_semester }}
                                </span>
                            @endif
                        </div>
                    </x-slot>
                </x-stat-card>

                <!-- 2. Dosen Pembimbing (Interaktif: Online Dot + Chat Langsung) -->
                <x-stat-card title="Pembimbing" :value="$thesis && ($thesis->pembimbing1 || $thesis->pembimbing2) ? '' : 'Belum Ada'" color="orange">
                    <x-slot name="icon">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                    </x-slot>
                    @if($thesis && ($thesis->pembimbing1 || $thesis->pembimbing2))
                        <x-slot name="subtitle">
                            <div class="space-y-1.5 mt-0.5">
                                @if($thesis->pembimbing1)
                                    <div class="flex items-center justify-between gap-2 min-w-0">
                                        <div class="flex items-center gap-1.5 min-w-0">
                                            <span class="w-2 h-2 rounded-full shrink-0 {{ $thesis->pembimbing1->is_online ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600' }}" title="{{ $thesis->pembimbing1->is_online ? 'Online' : 'Offline' }}"></span>
                                            <p class="text-[11px] font-bold text-slate-700 dark:text-slate-300 truncate" title="P1: {{ $thesis->pembimbing1->name }}">1. {{ $thesis->pembimbing1->name }}</p>
                                        </div>
                                        <a href="{{ route('chat.show', $thesis->pembimbing1->id) }}" class="p-1 rounded-lg bg-orange-50 hover:bg-orange-600 text-orange-600 hover:text-white dark:bg-orange-950/50 dark:text-orange-400 dark:hover:bg-orange-600 dark:hover:text-white transition-colors shrink-0" title="Chat Pembimbing 1" aria-label="Chat Pembimbing 1">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path></svg>
                                        </a>
                                    </div>
                                @endif
                                @if($thesis->pembimbing2)
                                    <div class="flex items-center justify-between gap-2 min-w-0">
                                        <div class="flex items-center gap-1.5 min-w-0">
                                            <span class="w-2 h-2 rounded-full shrink-0 {{ $thesis->pembimbing2->is_online ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600' }}" title="{{ $thesis->pembimbing2->is_online ? 'Online' : 'Offline' }}"></span>
                                            <p class="text-[11px] font-bold text-slate-700 dark:text-slate-300 truncate" title="P2: {{ $thesis->pembimbing2->name }}">2. {{ $thesis->pembimbing2->name }}</p>
                                        </div>
                                        <a href="{{ route('chat.show', $thesis->pembimbing2->id) }}" class="p-1 rounded-lg bg-orange-50 hover:bg-orange-600 text-orange-600 hover:text-white dark:bg-orange-950/50 dark:text-orange-400 dark:hover:bg-orange-600 dark:hover:text-white transition-colors shrink-0" title="Chat Pembimbing 2" aria-label="Chat Pembimbing 2">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path></svg>
                                        </a>
                                    </div>
                                @endif
                            </div>
                        </x-slot>
                    @endif
                </x-stat-card>

                <!-- 3. Sesi Selesai + Mini Progress Bar Target 8 Sesi -->
                <x-stat-card title="Sesi Selesai" color="blue">
                    <x-slot name="icon">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                    </x-slot>
                    <div class="flex items-baseline justify-between gap-2 mt-1">
                        <h2 class="text-lg font-extrabold text-slate-800 dark:text-slate-100">{{ $pastSessionsCount ?? 0 }} <span class="text-xs font-medium text-slate-500 dark:text-slate-400 lowercase tracking-normal">Sesi</span></h2>
                        <span class="text-[11px] font-bold {{ ($pastSessionsCount ?? 0) >= $sessionTarget ? 'text-emerald-600 dark:text-emerald-400' : 'text-blue-600 dark:text-blue-400' }}">
                            {{ min($pastSessionsCount ?? 0, $sessionTarget) }}/{{ $sessionTarget }} target
                        </span>
                    </div>
                    <x-slot name="subtitle">
                        <div class="mt-1.5 space-y-1.5">
                            <div class="w-full h-1.5 rounded-full bg-slate-200 dark:bg-slate-700 overflow-hidden" role="progressbar" aria-valuenow="{{ $sessionProgressPct }}" aria-valuemin="0" aria-valuemax="100" aria-label="Progres target minimal 8 sesi bimbingan">
                                <div class="h-full rounded-full transition-all duration-700 {{ ($pastSessionsCount ?? 0) >= $sessionTarget ? 'bg-emerald-500' : 'bg-blue-500' }}" style="width: {{ $sessionProgressPct }}%"></div>
                            </div>
                            @if($thesis && ($thesis->pembimbing1 || $thesis->pembimbing2))
                                <div class="flex items-center justify-between text-[11px] font-medium text-slate-500 dark:text-slate-400">
                                    <span>P1: <strong class="text-slate-700 dark:text-slate-200">{{ $pastSessionsCountP1 }}</strong></span>
                                    @if($thesis->pembimbing2)
                                        <span>P2: <strong class="text-slate-700 dark:text-slate-200">{{ $pastSessionsCountP2 }}</strong></span>
                                    @endif
                                </div>
                            @else
                                <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400 italic">Belum ada pembimbing</p>
                            @endif
                        </div>
                    </x-slot>
                </x-stat-card>

                <!-- 4. Progres Keseluruhan -->
                <x-stat-card title="Progres Keseluruhan" :value="round($progressPercent) . '%'" color="indigo">
                    <x-slot name="icon">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                    </x-slot>
                    @if($activeStageItem)
                        <x-slot name="subtitle">
                            <p class="text-[11px] font-semibold text-slate-600 dark:text-slate-300 truncate mt-1">
                                {{ $isGraduated ? 'Semua tahap selesai' : ('Tahap ' . $activeStageItem['number'] . '/6 • ' . ($activeStageItem['short_name'] ?? $activeStageItem['name'])) }}
                            </p>
                        </x-slot>
                    @endif
                </x-stat-card>
            </div>

            <!-- Modular Student Dashboard Widgets (ACC Status, Active Wave, Research AI & Profile Checklist) -->
            @include('dashboard.partials.student-widgets')

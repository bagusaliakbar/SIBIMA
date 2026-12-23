        {{-- Tab 1: Overview & Kaprodi Review --}}
        <section x-show="tab === 'overview'" class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6 items-start">
            {{-- Left Column: Informasi Program & Mitra --}}
            <div class="lg:col-span-7 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-5 py-4 sm:px-6 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-9 h-9 rounded-xl bg-orange-50 dark:bg-orange-950/40 border border-orange-200/70 dark:border-orange-800/60 text-orange-600 dark:text-orange-400 flex items-center justify-center shrink-0">
                            <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>
                        </span>
                        <div class="min-w-0">
                            <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100 truncate">Informasi Program &amp; Mitra</h2>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">Ringkasan pelaksanaan, instansi tujuan, dan pembimbing</p>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-[11px] font-mono font-semibold text-slate-600 dark:text-slate-300 shrink-0">ID #{{ $registration->id }}</span>
                </div>

                <div class="p-5 sm:p-6 space-y-5">
                    {{-- Timeline Progress Masa Pelaksanaan --}}
                    <div class="p-4 rounded-xl bg-slate-50/80 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-700/80 space-y-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                            <span class="inline-flex items-center gap-1.5 font-semibold text-slate-700 dark:text-slate-200">
                                <svg class="w-4 h-4 text-orange-600 dark:text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                                Progres Masa Pelaksanaan
                            </span>
                            <span class="text-[11px] font-semibold text-slate-600 dark:text-slate-300 tabular-nums">{{ $periodStateText }} &middot; {{ $periodProgress }}%</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-slate-200/80 dark:bg-slate-700 overflow-hidden">
                            <div class="h-full rounded-full {{ $periodProgress >= 100 ? 'bg-emerald-500' : 'bg-orange-600 dark:bg-orange-500' }} transition-all duration-500"
                                 style="width: {{ $periodProgress }}%"></div>
                        </div>
                        <div class="flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">
                            <span>{{ $registration->start_date->format('d M Y') }}</span>
                            <span class="hidden sm:inline font-medium text-slate-600 dark:text-slate-300">{{ $elapsedDays }} / {{ $totalDays }} hari</span>
                            <span>{{ $registration->end_date->format('d M Y') }}</span>
                        </div>
                    </div>

                    {{-- Metadata Grid --}}
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 text-xs">
                        <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-700/70">
                            <dt class="text-[11px] font-medium text-slate-500 dark:text-slate-400 flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                                Periode Akademik
                            </dt>
                            <dd class="font-bold text-slate-800 dark:text-slate-100 mt-1">{{ $registration->academicPeriod?->name ?? '-' }}</dd>
                        </div>

                        <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-700/70">
                            <dt class="text-[11px] font-medium text-slate-500 dark:text-slate-400 flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                Mode Kehadiran
                            </dt>
                            <dd class="font-bold text-slate-800 dark:text-slate-100 mt-1">
                                {{ $registration->usesGeofenceAttendance() ? 'Presensi Lokasi (Geofence)' : 'Fleksibel / Mandiri' }}
                            </dd>
                        </div>

                        <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-700/70 sm:col-span-2">
                            <dt class="text-[11px] font-medium text-slate-500 dark:text-slate-400 flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5" /></svg>
                                Instansi &amp; Lokasi Mitra
                            </dt>
                            <dd class="font-bold text-slate-800 dark:text-slate-100 mt-1">{{ $registration->partner_name }}</dd>
                            @if($registration->partner_location)
                                <dd class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/></svg>
                                    {{ $registration->partner_location }}
                                </dd>
                            @endif
                            @if($registration->partner_mentor_name)
                                <dd class="text-[11px] text-slate-600 dark:text-slate-300 mt-1.5 pt-1.5 border-t border-slate-200/70 dark:border-slate-700/70">
                                    Mentor Lapangan: <span class="font-semibold">{{ $registration->partner_mentor_name }}</span>
                                    @if($registration->partner_mentor_contact)
                                        <span class="text-slate-400">&middot; {{ $registration->partner_mentor_contact }}</span>
                                    @endif
                                </dd>
                            @endif
                        </div>
                    </dl>

                    {{-- Tim Pembimbing Cards --}}
                    <div class="space-y-2.5">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Tim Pembimbing</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="p-3.5 rounded-xl bg-white dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 flex items-center gap-3">
                                <span class="w-9 h-9 rounded-xl bg-blue-50 dark:bg-blue-950/50 text-blue-700 dark:text-blue-300 border border-blue-200/80 dark:border-blue-800/60 text-xs font-bold flex items-center justify-center shrink-0">
                                    {{ $p1Initials }}
                                </span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-[10px] font-bold uppercase text-blue-700 dark:text-blue-300">Pembimbing 1</span>
                                        <span class="text-[10px] text-slate-400">&middot; Dosen</span>
                                    </div>
                                    <p class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate mt-0.5">{{ $p1Name ?? 'Belum ditetapkan' }}</p>
                                </div>
                            </div>

                            <div class="p-3.5 rounded-xl bg-white dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 flex items-center gap-3">
                                <span class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border border-emerald-200/80 dark:border-emerald-800/60 text-xs font-bold flex items-center justify-center shrink-0">
                                    {{ $p2Initials }}
                                </span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-[10px] font-bold uppercase text-emerald-700 dark:text-emerald-300">Pembimbing 2</span>
                                        <span class="text-[10px] text-slate-400">&middot; Mitra/Dosen</span>
                                    </div>
                                    <p class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate mt-0.5">{{ $p2Name ?? 'Belum ditetapkan' }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    @if($registration->description)
                        <div class="pt-4 border-t border-slate-100 dark:border-slate-800 space-y-1.5">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Deskripsi Kegiatan</p>
                            <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-700/70">
                                <p class="text-xs text-slate-700 dark:text-slate-300 leading-relaxed whitespace-pre-line">{{ $registration->description }}</p>
                            </div>
                        </div>
                    @endif

                    {{-- Berkas Pendaftaran & Luaran --}}
                    <div class="pt-4 border-t border-slate-100 dark:border-slate-800 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Berkas Pendaftaran &amp; Luaran</p>
                            <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400 tabular-nums">{{ count($docLinks) }} berkas</span>
                        </div>

                        @if(count($docLinks) > 0)
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                @foreach($docLinks as $doc)
                                    <a href="{{ $doc['url'] }}" target="_blank" @if($doc['external']) rel="noopener noreferrer" @endif
                                       class="group p-3 rounded-xl border transition-colors flex items-center gap-3 min-h-[52px] {{ $docToneClasses[$doc['tone']] ?? $docToneClasses['slate'] }}">
                                        <span class="w-8 h-8 rounded-lg border flex items-center justify-center shrink-0 {{ $docIconClasses[$doc['tone']] ?? $docIconClasses['slate'] }}">
                                            @if($doc['external'])
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" /></svg>
                                            @else
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>
                                            @endif
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <p class="text-xs font-semibold truncate">{{ $doc['label'] }}</p>
                                            <p class="text-[10px] opacity-75 truncate">{{ $doc['meta'] }} &middot; {{ $doc['external'] ? 'Buka tautan' : 'Unduh berkas' }}</p>
                                        </div>
                                        <svg class="w-4 h-4 opacity-50 group-hover:opacity-100 group-hover:translate-x-0.5 transition-all shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                                    </a>
                                @endforeach
                            </div>
                        @else
                            <div class="p-4 rounded-xl bg-slate-50/70 dark:bg-slate-800/30 border border-dashed border-slate-200 dark:border-slate-700 flex items-center gap-3 text-xs text-slate-500 dark:text-slate-400">
                                <span class="w-8 h-8 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                </span>
                                <span>Belum ada berkas pendaftaran atau luaran yang dilampirkan.</span>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Right Column: Verifikasi & Penetapan Pembimbing --}}
            <div class="lg:col-span-5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-5 py-4 sm:px-6 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200/70 dark:border-emerald-800/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                            <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" /></svg>
                        </span>
                        <div class="min-w-0">
                            <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100 truncate">Verifikasi &amp; Pembimbing</h2>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">Status persetujuan &amp; tahapan kegiatan</p>
                        </div>
                    </div>
                </div>

                <div class="p-5 sm:p-6 space-y-5">
                    @if($isManager)
                        @if($reviewerName)
                            <div class="p-3.5 rounded-xl border {{ $statusPanelClass }} flex items-center gap-3 text-xs">
                                <span class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 {{ $statusPanelIconClass }}">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                </span>
                                <div class="min-w-0">
                                    <p class="font-semibold truncate">Terakhir diverifikasi oleh {{ $reviewerName }}</p>
                                    @if($registration->reviewed_at)
                                        <p class="text-[11px] opacity-80">{{ $registration->reviewed_at->translatedFormat('d M Y, H:i') }}</p>
                                    @endif
                                </div>
                            </div>
                        @endif

                        <form action="{{ route('mbkm.registrations.review', $registration) }}" method="POST" class="space-y-4">
                            @csrf
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Status Pengajuan</label>
                                <select name="status" class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3 focus:border-orange-500 focus:ring-orange-500">
                                    @foreach(\App\Models\MbkmRegistration::STATUSES as $k => $lbl)
                                        <option value="{{ $k }}" @selected($registration->status === $k)>{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Pembimbing 1 (Dosen Prodi)</label>
                                <select name="supervisor_id" class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3 focus:border-orange-500 focus:ring-orange-500">
                                    <option value="">-- Pilih Dosen Prodi --</option>
                                    @foreach($supervisors as $sup)
                                        <option value="{{ $sup->id }}" @selected((int) $registration->supervisor_id === (int) $sup->id)>{{ $sup->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Pembimbing 2 (Dosen Prodi / Mitra)</label>
                                <select name="supervisor2_id" class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3 focus:border-orange-500 focus:ring-orange-500">
                                    <option value="">-- Pilih Dosen Prodi atau Mitra --</option>
                                    @foreach($secondSupervisors as $sup2)
                                        <option value="{{ $sup2->id }}" @selected((int) ($registration->supervisor2_id ?? $registration->mitra_user_id) === (int) $sup2->id)>{{ $sup2->name }} ({{ $sup2->role === 'mitra' ? 'Mitra' : 'Dosen Prodi' }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Catatan Verifikasi</label>
                                <textarea name="review_notes" rows="3" placeholder="Tambahkan catatan untuk mahasiswa atau pembimbing..." class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 p-3 focus:border-orange-500 focus:ring-orange-500">{{ old('review_notes', $registration->review_notes) }}</textarea>
                            </div>
                            <button type="submit" class="w-full h-10 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center justify-center gap-2 transition-colors cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                <span>Simpan Verifikasi &amp; Pembimbing</span>
                            </button>
                        </form>
                    @else
                        {{-- Status Summary Banner --}}
                        <div class="p-4 rounded-xl border {{ $statusPanelClass }} flex items-start gap-3">
                            <span class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 {{ $statusPanelIconClass }}">
                                @if($isVerified)
                                    <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7" /></svg>
                                @elseif($isRejectedOrRev)
                                    <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.65 18.5h16.7a1 1 0 00.86-1.5l-7.5-13a1 1 0 00-1.72 0z" /></svg>
                                @else
                                    <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                @endif
                            </span>
                            <div class="min-w-0">
                                <p class="text-xs font-bold">{{ $badge['label'] }}</p>
                                <p class="text-[11px] opacity-85 mt-0.5 leading-relaxed">{{ $statusSummaryText }}</p>
                            </div>
                        </div>

                        {{-- Verifier Card --}}
                        <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-700/70 flex items-center gap-3">
                            <span class="w-9 h-9 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold flex items-center justify-center shrink-0">
                                {{ $reviewerInitials }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Diverifikasi Oleh</p>
                                <p class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate mt-0.5">{{ $reviewerName ?? 'Menunggu Verifikasi Kaprodi' }}</p>
                                @if($registration->reviewed_at)
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">{{ $registration->reviewed_at->translatedFormat('d M Y, H:i') }} WIB</p>
                                @endif
                            </div>
                        </div>

                        {{-- Review Notes --}}
                        @if($registration->review_notes)
                            <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border-l-4 border-orange-500 text-xs space-y-1">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Catatan Kaprodi</p>
                                <p class="text-slate-700 dark:text-slate-200 leading-relaxed whitespace-pre-line">{{ $registration->review_notes }}</p>
                            </div>
                        @endif

                        {{-- Milestone Timeline --}}
                        <div class="pt-1 space-y-2.5">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Tahapan Kegiatan</p>
                            <ol class="relative border-l border-slate-200 dark:border-slate-700 ml-2.5 space-y-3.5 text-xs">
                                <li class="pl-5 relative">
                                    <span class="absolute -left-[7px] top-0.5 w-3.5 h-3.5 rounded-full bg-emerald-500 ring-4 ring-white dark:ring-slate-900"></span>
                                    <p class="font-semibold text-slate-800 dark:text-slate-100">Pendaftaran Diajukan</p>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $registration->created_at ? $registration->created_at->translatedFormat('d M Y') : '-' }}</p>
                                </li>
                                <li class="pl-5 relative">
                                    <span class="absolute -left-[7px] top-0.5 w-3.5 h-3.5 rounded-full {{ $isVerified ? 'bg-emerald-500' : ($isRejectedOrRev ? 'bg-rose-500' : 'bg-amber-400') }} ring-4 ring-white dark:ring-slate-900"></span>
                                    <p class="font-semibold text-slate-800 dark:text-slate-100">Verifikasi &amp; Penetapan Pembimbing</p>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                        @if($p1Name && $p2Name)
                                            P1 &amp; P2 telah ditetapkan
                                        @elseif($p1Name || $p2Name)
                                            Sebagian pembimbing ditetapkan
                                        @else
                                            Menunggu penetapan pembimbing
                                        @endif
                                    </p>
                                </li>
                                <li class="pl-5 relative">
                                    <span class="absolute -left-[7px] top-0.5 w-3.5 h-3.5 rounded-full {{ $registration->logbooks->count() > 0 ? ($registration->status === \App\Models\MbkmRegistration::STATUS_COMPLETED ? 'bg-emerald-500' : 'bg-orange-500') : 'bg-slate-300 dark:bg-slate-600' }} ring-4 ring-white dark:ring-slate-900"></span>
                                    <p class="font-semibold text-slate-800 dark:text-slate-100">Pelaksanaan &amp; Logbook</p>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">{{ $registration->logbooks->count() }} logbook &middot; {{ number_format($totalLogbookHours, 1) }} jam tercatat</p>
                                </li>
                                <li class="pl-5 relative">
                                    <span class="absolute -left-[7px] top-0.5 w-3.5 h-3.5 rounded-full {{ $registration->final_score !== null ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600' }} ring-4 ring-white dark:ring-slate-900"></span>
                                    <p class="font-semibold text-slate-800 dark:text-slate-100">Penilaian &amp; Konversi SKS</p>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">
                                        {{ $registration->final_score !== null ? 'Nilai ' . number_format($registration->final_score, 2) . ' (' . $registration->final_grade . ')' : 'Menunggu penilaian' }}
                                        &middot; {{ $totalConvertedSks }} SKS
                                    </p>
                                </li>
                            </ol>
                        </div>
                    @endif
                </div>
            </div>
        </section>

        {{-- Tab 3: Final Report & Evaluation --}}
        <section x-show="tab === 'evaluation'" x-cloak class="grid grid-cols-1 {{ $user->role === 'mahasiswa' ? '' : 'lg:grid-cols-2' }} gap-6">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm space-y-4">
                <div class="border-b border-slate-100 dark:border-slate-800 pb-3">
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Dokumen Laporan Akhir &amp; Luaran MBKM (Link Google Drive)</h2>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Pastikan akses tautan Google Drive diatur agar dapat dilihat oleh dosen pembimbing &amp; kaprodi.</p>
                </div>

                @if($user->role === 'mahasiswa')
                    <form action="{{ route('mbkm.registrations.final-submission', $registration) }}" method="POST" class="space-y-3.5">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">1. Laporan Akhir MBKM Final (Link Google Drive)</label>
                            <input type="url" name="final_report_url"
                                   value="{{ old('final_report_url', preg_match('#^https?://#i', (string) $registration->final_report_path) ? $registration->final_report_path : '') }}"
                                   placeholder="https://drive.google.com/..."
                                   class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">2. Video Dokumentasi (Link Google Drive)</label>
                            <input type="url" name="video_doc_url"
                                   value="{{ old('video_doc_url', $registration->video_doc_url) }}"
                                   placeholder="https://drive.google.com/..."
                                   class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">3. Foto Dokumentasi (Link Google Drive)</label>
                            <input type="url" name="photo_doc_url"
                                   value="{{ old('photo_doc_url', $registration->photo_doc_url) }}"
                                   placeholder="https://drive.google.com/..."
                                   class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                        </div>
                        @if(in_array($registration->program_type, ['studi_independen', 'proyek_independen'], true))
                            <div>
                                <label class="block text-xs font-semibold text-orange-700 dark:text-orange-300 mb-1">4. Aplikasi / Prototype (Khusus Studi Independen &amp; Proyek Independen — Link Google Drive)</label>
                                <input type="url" name="prototype_url"
                                       value="{{ old('prototype_url', $registration->prototype_url) }}"
                                       placeholder="https://drive.google.com/..."
                                       class="w-full h-10 rounded-xl border border-orange-200 dark:border-orange-800/60 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                            </div>
                        @endif
                        <button type="submit" class="h-10 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">
                            Simpan Tautan Dokumen Akhir
                        </button>
                    </form>
                @endif

                @php
                    $finalDocs = [
                        ['label' => 'Laporan Akhir MBKM Final', 'val' => $registration->final_report_path],
                        ['label' => 'Video Dokumentasi', 'val' => $registration->video_doc_url],
                        ['label' => 'Foto Dokumentasi', 'val' => $registration->photo_doc_url],
                    ];
                    if (in_array($registration->program_type, ['studi_independen', 'proyek_independen'], true)) {
                        $finalDocs[] = ['label' => 'Aplikasi / Prototype', 'val' => $registration->prototype_url];
                    }
                @endphp

                <div class="pt-3 border-t border-slate-100 dark:border-slate-800 space-y-2">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Status Tautan Dokumen Akhir</p>
                    <div class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                        @foreach($finalDocs as $fDoc)
                            @php
                                $hasVal = ! empty($fDoc['val']);
                                $isUrl = $hasVal && preg_match('#^https?://#i', (string) $fDoc['val']);
                            @endphp
                            <div class="py-2 flex items-center justify-between gap-2">
                                <span class="font-medium text-slate-700 dark:text-slate-200">{{ $fDoc['label'] }}</span>
                                @if($hasVal)
                                    <a href="{{ $isUrl ? $fDoc['val'] : route('download.private', ['path' => $fDoc['val']]) }}"
                                       target="_blank" @if($isUrl) rel="noopener noreferrer" @endif
                                       class="font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400 shrink-0">
                                        Buka Tautan &nearr;
                                    </a>
                                @else
                                    <span class="text-[11px] text-slate-400">Belum diisi</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            @if($user->role !== 'mahasiswa')
            @php
                $isP2Mitra = $registration->isSupervisor2Mitra();
                $uasExaminer = $registration->uasSeminar?->examiner;
                $canEditP1 = $isManager || (int) $registration->supervisor_id === (int) $user->id;
                $canEditP2 = $isManager || (int) $registration->supervisor2_id === (int) $user->id || (int) $registration->mitra_user_id === (int) $user->id;
                $canEditExaminer = $isManager || $registration->isUasExaminer($user);
                $mitraCriteriaMap = \App\Models\MbkmRegistration::MITRA_EVALUATION_CRITERIA;
                $savedMitraCriteria = is_array($registration->mitra_evaluation_criteria) ? $registration->mitra_evaluation_criteria : [];
            @endphp
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm space-y-5">
                <div class="border-b border-slate-100 dark:border-slate-800 pb-3 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">
                            {{ $isP2Mitra ? 'Penilaian Pembimbing 1, Mitra & Penguji 1' : 'Penilaian Pembimbing 1, Pembimbing 2 & Penguji 1' }}
                        </h2>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                            Bobot gabungan: <strong>30% Pembimbing 1</strong>, <strong>40% {{ $isP2Mitra ? 'Mitra (5 Kriteria)' : 'Pembimbing 2' }}</strong>, dan <strong>30% Penguji 1</strong> (otomatis tersinkron ke Berita Acara Seminar UAS).
                        </p>
                        @if($uasExaminer)
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                                Penguji 1 (UAS): <strong class="text-slate-700 dark:text-slate-200">{{ $uasExaminer->name }}</strong>
                            </p>
                        @endif
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        @if($isP2Mitra)
                            <a href="{{ route('mbkm.registrations.mitra-evaluation-pdf', $registration) }}" target="_blank"
                               class="h-9 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors">
                                <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
                                <span>Cetak Penilaian Mitra (PDF)</span>
                            </a>
                        @endif

                        @if($isManager)
                            <div class="relative" x-data="{ resetMenuOpen: false }" @click.outside="resetMenuOpen = false">
                                <button type="button" @click="resetMenuOpen = !resetMenuOpen"
                                        class="h-9 px-3.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 dark:text-rose-300 dark:border-rose-800/60 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors cursor-pointer">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                                    <span>Reset Nilai</span>
                                    <svg class="w-3.5 h-3.5 opacity-70 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                                </button>

                                <div x-show="resetMenuOpen" x-cloak x-transition.origin.top.right
                                     class="absolute right-0 mt-1.5 w-60 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl shadow-lg py-1.5 z-30">
                                    <p class="px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">Pilih Cakupan Reset</p>
                                    <form method="POST" action="{{ route('mbkm.registrations.reset-evaluation', $registration) }}"
                                          data-confirm="Reset seluruh nilai Pembimbing 1 pada mata kuliah konversi dan hitung ulang nilai akhir?"
                                          data-confirm-title="Reset Nilai MBKM"
                                          data-confirm-type="danger"
                                          data-confirm-button="Ya, Reset">
                                        @csrf
                                        <input type="hidden" name="scope" value="p1">
                                        <button type="submit" class="w-full text-left px-3 py-2 text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer transition-colors">
                                            Reset Nilai Pembimbing 1
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('mbkm.registrations.reset-evaluation', $registration) }}"
                                          data-confirm="Reset nilai {{ $isP2Mitra ? 'Mitra (termasuk 5 kriteria & saran)' : 'Pembimbing 2' }} dan hitung ulang nilai akhir?"
                                          data-confirm-title="Reset Nilai MBKM"
                                          data-confirm-type="danger"
                                          data-confirm-button="Ya, Reset">
                                        @csrf
                                        <input type="hidden" name="scope" value="mitra">
                                        <button type="submit" class="w-full text-left px-3 py-2 text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer transition-colors">
                                            Reset Nilai {{ $isP2Mitra ? 'Mitra' : 'Pembimbing 2' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('mbkm.registrations.reset-evaluation', $registration) }}"
                                          data-confirm="Reset seluruh nilai Penguji 1 pada mata kuliah konversi dan hitung ulang nilai akhir?"
                                          data-confirm-title="Reset Nilai MBKM"
                                          data-confirm-type="danger"
                                          data-confirm-button="Ya, Reset">
                                        @csrf
                                        <input type="hidden" name="scope" value="examiner">
                                        <button type="submit" class="w-full text-left px-3 py-2 text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer transition-colors">
                                            Reset Nilai Penguji 1
                                        </button>
                                    </form>
                                    <div class="my-1 border-t border-slate-100 dark:border-slate-800"></div>
                                    <form method="POST" action="{{ route('mbkm.registrations.reset-evaluation', $registration) }}"
                                          data-confirm="Reset SEMUA nilai (Pembimbing 1, {{ $isP2Mitra ? 'Mitra' : 'Pembimbing 2' }}, Penguji 1), rubrik mitra, catatan evaluasi, nilai konversi SKS, dan nilai Seminar UAS?"
                                          data-confirm-title="Reset Nilai MBKM"
                                          data-confirm-type="danger"
                                          data-confirm-button="Ya, Reset">
                                        @csrf
                                        <input type="hidden" name="scope" value="all">
                                        <button type="submit" class="w-full text-left px-3 py-2 text-xs font-bold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 cursor-pointer transition-colors">
                                            Reset Semua Nilai
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Score Summary Strip --}}
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 text-center text-xs">
                    <div>
                        <p class="text-[10px] font-medium text-slate-500 dark:text-slate-400">P1 (30%)</p>
                        <p class="font-bold text-slate-800 dark:text-slate-100 tabular-nums mt-0.5">{{ $registration->supervisor_score ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-medium text-slate-500 dark:text-slate-400">{{ $isP2Mitra ? 'Mitra (40%)' : 'P2 (40%)' }}</p>
                        <p class="font-bold text-slate-800 dark:text-slate-100 tabular-nums mt-0.5">{{ $registration->mitra_score ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-medium text-slate-500 dark:text-slate-400">Penguji 1 (30%)</p>
                        <p class="font-bold text-slate-800 dark:text-slate-100 tabular-nums mt-0.5">{{ $registration->examiner_score ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-medium text-slate-500 dark:text-slate-400">Nilai Akhir</p>
                        <p class="font-bold text-emerald-600 dark:text-emerald-400 tabular-nums mt-0.5">{{ $registration->final_score !== null ? number_format($registration->final_score, 2) : '-' }}</p>
                    </div>
                    <div class="col-span-2 sm:col-span-1">
                        <p class="text-[10px] font-medium text-slate-500 dark:text-slate-400">Huruf</p>
                        <p class="font-bold text-emerald-600 dark:text-emerald-400 mt-0.5">{{ $registration->final_grade ?? '-' }}</p>
                    </div>
                </div>

                @if(in_array($user->role, ['admin', 'kaprodi', 'dosen', 'mitra'], true))
                    <form action="{{ route('mbkm.registrations.evaluate', $registration) }}" method="POST" class="space-y-5">
                        @csrf

                        {{-- A. RUBRIK KHUSUS MITRA (5 KRITERIA + SARAN) --}}
                        @if($isP2Mitra && $canEditP2)
                            <div class="rounded-xl border border-slate-200 dark:border-slate-700 overflow-hidden"
                                 x-data="{
                                     scores: {
                                         @foreach($mitraCriteriaMap as $k => $lbl)
                                             '{{ $k }}': @js(old('mitra_criteria.' . $k, $savedMitraCriteria[$k] ?? '')),
                                         @endforeach
                                     },
                                     get avgScore() {
                                         const vals = Object.values(this.scores).map(v => parseFloat(v)).filter(v => !isNaN(v) && v > 0);
                                         if (!vals.length) return '-';
                                         return (vals.reduce((a, b) => a + b, 0) / vals.length).toFixed(2);
                                     }
                                 }">
                                <div class="px-4 py-3 bg-slate-50/80 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between">
                                    <div>
                                        <h3 class="text-xs font-bold text-slate-800 dark:text-slate-100">Form Penilaian Pembimbing Lapangan (Mitra)</h3>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Isi nilai skala 1–100 pada setiap kriteria penilaian di bawah ini.</p>
                                    </div>
                                    <span class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60 text-[11px] font-bold tabular-nums">
                                        Rata-rata: <span x-text="avgScore">-</span>
                                    </span>
                                </div>
                                <div class="overflow-x-auto">
                                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                                        <thead class="bg-slate-50/60 dark:bg-slate-800/40 text-slate-500 dark:text-slate-400">
                                            <tr>
                                                <th class="px-4 py-2.5 text-center w-12 font-bold">No</th>
                                                <th class="px-4 py-2.5 text-left font-bold">Kriteria Penilaian</th>
                                                <th class="px-4 py-2.5 text-center w-40 font-bold">Nilai (1–100)</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                            @foreach($mitraCriteriaMap as $cKey => $cLabel)
                                                <tr>
                                                    <td class="px-4 py-2.5 text-center font-semibold text-slate-500 dark:text-slate-400">{{ $loop->iteration }}</td>
                                                    <td class="px-4 py-2.5 font-medium text-slate-800 dark:text-slate-100">{{ $cLabel }}</td>
                                                    <td class="px-4 py-2.5 text-center">
                                                        <input type="number" step="0.01" min="1" max="100"
                                                               name="mitra_criteria[{{ $cKey }}]"
                                                               x-model="scores['{{ $cKey }}']"
                                                               placeholder="1–100"
                                                               class="w-28 h-9 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-center font-semibold tabular-nums px-2.5">
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                <div class="p-4 bg-slate-50/50 dark:bg-slate-800/30 border-t border-slate-200 dark:border-slate-700">
                                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Saran dari Mitra</label>
                                    <textarea name="mitra_suggestion" rows="2" placeholder="Tuliskan saran atau masukan untuk mahasiswa/prodi..."
                                              class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs p-3">{{ old('mitra_suggestion', $registration->mitra_suggestion) }}</textarea>
                                </div>
                            </div>
                        @elseif($isP2Mitra && ! empty($savedMitraCriteria))
                            <div class="rounded-xl border border-slate-200 dark:border-slate-700 p-4 bg-slate-50/50 dark:bg-slate-800/30 space-y-2 text-xs">
                                <div class="font-bold text-slate-800 dark:text-slate-100">Rincian Penilaian Mitra (Rata-rata: {{ $registration->mitra_score ?? '-' }})</div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5">
                                    @foreach($mitraCriteriaMap as $cKey => $cLabel)
                                        <div class="flex items-center justify-between px-3 py-1.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-700">
                                            <span class="text-slate-600 dark:text-slate-300">{{ $loop->iteration }}. {{ $cLabel }}</span>
                                            <span class="font-bold text-slate-800 dark:text-slate-100 tabular-nums">{{ $savedMitraCriteria[$cKey] ?? '-' }}</span>
                                        </div>
                                    @endforeach
                                </div>
                                @if($registration->mitra_suggestion)
                                    <p class="text-slate-600 dark:text-slate-300 pt-1"><strong>Saran Mitra:</strong> {{ $registration->mitra_suggestion }}</p>
                                @endif
                            </div>
                        @endif

                        {{-- B. PENILAIAN DOSEN PRODI & PENGUJI 1 BERDASARKAN MATA KULIAH KONVERSI --}}
                        @if($canEditP1 || ($canEditP2 && ! $isP2Mitra) || $canEditExaminer)
                            @if($registration->conversions->isNotEmpty())
                                <div class="rounded-xl border border-slate-200 dark:border-slate-700 overflow-hidden">
                                    <div class="px-4 py-3 bg-slate-50/80 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-700 flex flex-wrap items-center justify-between gap-2">
                                        <div>
                                            <h3 class="text-xs font-bold text-slate-800 dark:text-slate-100">Penilaian per Mata Kuliah Konversi</h3>
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                                Nilai Akhir tiap MK otomatis dihitung <strong>30% P1 + 40% {{ $isP2Mitra ? 'Mitra' : 'P2' }} + 30% Penguji 1</strong>.
                                                @if($isManager) Kaprodi/Admin dapat menyesuaikan nilai akhir tiap MK secara manual. @endif
                                            </p>
                                        </div>
                                    </div>
                                    <div class="overflow-x-auto">
                                        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                                            <thead class="bg-slate-50/60 dark:bg-slate-800/40 text-slate-500 dark:text-slate-400">
                                                <tr>
                                                    <th class="px-4 py-2.5 text-left font-bold">Mata Kuliah Konversi</th>
                                                    <th class="px-3 py-2.5 text-center font-bold w-14">SKS</th>
                                                    <th class="px-2.5 py-2.5 text-center font-bold w-24">P1 (30%)</th>
                                                    <th class="px-2.5 py-2.5 text-center font-bold w-24">{{ $isP2Mitra ? 'Mitra (40%)' : 'P2 (40%)' }}</th>
                                                    <th class="px-2.5 py-2.5 text-center font-bold w-28">Penguji 1 (30%)</th>
                                                    <th class="px-3 py-2.5 text-center font-bold w-32">Nilai Akhir MK</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                                @foreach($registration->conversions as $conv)
                                                    <tr>
                                                        <td class="px-4 py-2.5">
                                                            <span class="font-mono text-[11px] text-slate-500 dark:text-slate-400">{{ $conv->course_code }}</span>
                                                            <div class="font-semibold text-slate-800 dark:text-slate-100">{{ $conv->course_name }}</div>
                                                        </td>
                                                        <td class="px-3 py-2.5 text-center tabular-nums">{{ $conv->sks }}</td>
                                                        <td class="px-2.5 py-2.5 text-center">
                                                            @if($canEditP1)
                                                                <input type="number" step="0.01" min="0" max="100"
                                                                       name="conversion_p1[{{ $conv->id }}]"
                                                                       value="{{ old('conversion_p1.' . $conv->id, $conv->supervisor1_score) }}"
                                                                       placeholder="0–100"
                                                                       class="w-20 h-9 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-center font-semibold tabular-nums px-2">
                                                            @else
                                                                <span class="font-semibold tabular-nums">{{ $conv->supervisor1_score ?? '-' }}</span>
                                                            @endif
                                                        </td>
                                                        <td class="px-2.5 py-2.5 text-center">
                                                            @if(! $isP2Mitra && $canEditP2)
                                                                <input type="number" step="0.01" min="0" max="100"
                                                                       name="conversion_p2[{{ $conv->id }}]"
                                                                       value="{{ old('conversion_p2.' . $conv->id, $conv->supervisor2_score) }}"
                                                                       placeholder="0–100"
                                                                       class="w-20 h-9 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-center font-semibold tabular-nums px-2">
                                                            @elseif($isP2Mitra)
                                                                <span class="font-semibold text-blue-700 dark:text-blue-300 tabular-nums">{{ $registration->mitra_score ?? '-' }}</span>
                                                            @else
                                                                <span class="font-semibold tabular-nums">{{ $conv->supervisor2_score ?? '-' }}</span>
                                                            @endif
                                                        </td>
                                                        <td class="px-2.5 py-2.5 text-center">
                                                            @if($canEditExaminer)
                                                                <input type="number" step="0.01" min="0" max="100"
                                                                       name="conversion_examiner[{{ $conv->id }}]"
                                                                       value="{{ old('conversion_examiner.' . $conv->id, $conv->examiner_score) }}"
                                                                       placeholder="0–100"
                                                                       class="w-20 h-9 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-center font-semibold tabular-nums px-2">
                                                            @else
                                                                <span class="font-semibold tabular-nums">{{ $conv->examiner_score ?? '-' }}</span>
                                                            @endif
                                                        </td>
                                                        <td class="px-3 py-2.5 text-center">
                                                            @if($isManager)
                                                                <div class="inline-flex items-center gap-1.5">
                                                                    <input type="number" step="0.01" min="0" max="100"
                                                                           name="conversion_final[{{ $conv->id }}]"
                                                                           value="{{ old('conversion_final.' . $conv->id, $conv->numeric_score) }}"
                                                                           title="Kosongkan untuk hitung otomatis 30%+40%+30%, atau isi untuk penyesuaian Kaprodi"
                                                                           class="w-20 h-9 rounded-lg border border-orange-200 dark:border-orange-800/60 bg-orange-50/40 dark:bg-orange-950/20 text-xs text-center font-bold tabular-nums px-2">
                                                                    <span class="font-bold text-emerald-700 dark:text-emerald-300">{{ $conv->grade_letter ?? '-' }}</span>
                                                                </div>
                                                            @else
                                                                <span class="font-bold text-emerald-700 dark:text-emerald-300 tabular-nums">
                                                                    {{ $conv->numeric_score !== null ? number_format($conv->numeric_score, 2) : '-' }} ({{ $conv->grade_letter ?? '-' }})
                                                                </span>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @else
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                    @if($canEditP1)
                                        <div>
                                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Nilai Pembimbing 1 (30%)</label>
                                            <input type="number" step="0.01" min="0" max="100" name="supervisor_score" value="{{ old('supervisor_score', $registration->supervisor_score) }}"
                                                   class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs px-3.5">
                                        </div>
                                    @endif
                                    @if(! $isP2Mitra && $canEditP2)
                                        <div>
                                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Nilai Pembimbing 2 (40%)</label>
                                            <input type="number" step="0.01" min="0" max="100" name="mitra_score" value="{{ old('mitra_score', $registration->mitra_score) }}"
                                                   class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs px-3.5">
                                        </div>
                                    @endif
                                    @if($canEditExaminer)
                                        <div>
                                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Nilai Penguji 1 (30%)</label>
                                            <input type="number" step="0.01" min="0" max="100" name="examiner_score" value="{{ old('examiner_score', $registration->examiner_score) }}"
                                                   class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs px-3.5">
                                        </div>
                                    @endif
                                </div>
                            @endif
                        @endif

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Catatan Evaluasi</label>
                            <textarea name="evaluation_notes" rows="2" class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs p-3">{{ old('evaluation_notes', $registration->evaluation_notes) }}</textarea>
                        </div>
                        @if($isManager)
                            <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 dark:text-slate-200 cursor-pointer">
                                <input type="checkbox" name="mark_completed" value="1" @checked($registration->status === \App\Models\MbkmRegistration::STATUS_COMPLETED) class="rounded border-slate-300 text-orange-600 focus:ring-orange-500">
                                <span>Tandai Kegiatan Selesai</span>
                            </label>
                        @endif
                        <button type="submit" class="w-full h-10 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">
                            Simpan Penilaian
                        </button>
                    </form>
                @else
                    <p class="text-xs text-slate-600 dark:text-slate-300">
                        Nilai Akhir Anda: <strong>{{ $registration->final_score ?? '-' }} ({{ $registration->final_grade ?? '-' }})</strong>
                        @if($registration->evaluation_notes)
                            <span class="block mt-1.5 text-slate-500 dark:text-slate-400">Catatan evaluasi: {{ $registration->evaluation_notes }}</span>
                        @endif
                    </p>
                @endif
            </div>
            @endif
        </section>

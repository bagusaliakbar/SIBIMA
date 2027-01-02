        {{-- Tab 4: Course Conversions --}}
        <section x-show="tab === 'conversions'" x-cloak class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-5 py-4 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 dark:border-slate-800">
                <div>
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Daftar Mata Kuliah Konversi SKS</h2>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Total {{ $registration->conversions->count() }} mata kuliah &middot; {{ $totalConvertedSks }} SKS diakui</p>
                </div>
                @if($isManager)
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <a href="{{ route('mbkm.registrations.conversion-pdf', $registration) }}" target="_blank"
                           class="h-9 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 w-fit">
                            <span>Cetak Lembar Konversi PDF</span>
                        </a>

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
                                    <input type="hidden" name="redirect_tab" value="conversions">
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
                                    <input type="hidden" name="redirect_tab" value="conversions">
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
                                    <input type="hidden" name="redirect_tab" value="conversions">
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
                                    <input type="hidden" name="redirect_tab" value="conversions">
                                    <button type="submit" class="w-full text-left px-3 py-2 text-xs font-bold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 cursor-pointer transition-colors">
                                        Reset Semua Nilai
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            @if($isManager)
                <div class="px-5 py-4 sm:px-6 bg-slate-50/60 dark:bg-slate-800/40 border-b border-slate-100 dark:border-slate-800">
                    <form action="{{ route('mbkm.conversions.store', $registration) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-6 gap-3">
                        @csrf
                        <input type="text" name="course_code" required placeholder="Kode MK (cth: IF701)" class="h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs px-3">
                        <input type="text" name="course_name" required placeholder="Nama Mata Kuliah" class="sm:col-span-2 h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs px-3">
                        <input type="number" name="sks" min="1" max="24" value="3" required placeholder="SKS" class="h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs px-3">
                        <input type="number" step="0.01" min="0" max="100" name="numeric_score" value="{{ $registration->final_score }}" placeholder="Nilai (0-100)" class="h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs px-3">
                        <button type="submit" class="h-10 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">
                            + Tambah MK
                        </button>
                    </form>
                </div>
            @endif

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-left text-xs">
                    <thead class="bg-slate-50/70 dark:bg-slate-800/50">
                        <tr>
                            <th class="px-5 py-3 font-bold uppercase text-[11px] text-slate-500 dark:text-slate-400">Kode MK</th>
                            <th class="px-4 py-3 font-bold uppercase text-[11px] text-slate-500 dark:text-slate-400">Mata Kuliah</th>
                            <th class="px-4 py-3 font-bold uppercase text-[11px] text-slate-500 dark:text-slate-400 text-center">SKS</th>
                            <th class="px-4 py-3 font-bold uppercase text-[11px] text-slate-500 dark:text-slate-400 text-center">Pembimbing 1</th>
                            <th class="px-4 py-3 font-bold uppercase text-[11px] text-slate-500 dark:text-slate-400 text-center">Pembimbing 2/Mitra</th>
                            <th class="px-4 py-3 font-bold uppercase text-[11px] text-slate-500 dark:text-slate-400 text-center">Penguji 1</th>
                            <th class="px-4 py-3 font-bold uppercase text-[11px] text-slate-500 dark:text-slate-400 text-center">Nilai Akhir</th>
                            @if($isManager)
                                <th class="px-5 py-3 font-bold uppercase text-[11px] text-slate-500 dark:text-slate-400 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($registration->conversions as $conv)
                            <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/30 transition-colors">
                                <td class="px-5 py-3 font-mono text-slate-700 dark:text-slate-200">{{ $conv->course_code }}</td>
                                <td class="px-4 py-3 font-semibold text-slate-800 dark:text-slate-100">{{ $conv->course_name }}</td>
                                <td class="px-4 py-3 text-center tabular-nums">{{ $conv->sks }}</td>
                                <td class="px-4 py-3 text-center tabular-nums text-slate-600 dark:text-slate-300">{{ $conv->supervisor1_score ?? '-' }}</td>
                                <td class="px-4 py-3 text-center tabular-nums text-slate-600 dark:text-slate-300">{{ $isP2Mitra ? ($registration->mitra_score ?? '-') : ($conv->supervisor2_score ?? '-') }}</td>
                                <td class="px-4 py-3 text-center tabular-nums text-slate-600 dark:text-slate-300">{{ $conv->examiner_score ?? '-' }}</td>
                                <td class="px-4 py-3 text-center font-bold tabular-nums">
                                    @if($isManager)
                                        <form action="{{ route('mbkm.conversions.update', $conv) }}" method="POST" class="inline-flex items-center gap-1.5">
                                            @csrf
                                            @method('PUT')
                                            <input type="number" step="0.01" min="0" max="100" name="numeric_score" value="{{ $conv->numeric_score }}"
                                                   class="w-20 h-8 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-center font-bold tabular-nums px-1.5">
                                            <span class="text-emerald-700 dark:text-emerald-300">({{ $conv->grade_letter ?? '-' }})</span>
                                            <button type="submit" class="h-8 px-2.5 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-[11px] font-semibold cursor-pointer">
                                                Simpan
                                            </button>
                                        </form>
                                    @else
                                        {{ $conv->numeric_score ?? '-' }} ({{ $conv->grade_letter ?? '-' }})
                                    @endif
                                </td>
                                @if($isManager)
                                    <td class="px-5 py-3 text-right whitespace-nowrap">
                                        <form action="{{ route('mbkm.conversions.destroy', $conv) }}" method="POST" class="inline"
                                              data-confirm="Hapus mata kuliah {{ $conv->course_code }} ({{ $conv->course_name }}) dari daftar konversi SKS?"
                                              data-confirm-title="Hapus Mata Kuliah Konversi"
                                              data-confirm-type="danger"
                                              data-confirm-button="Ya, Hapus MK">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-rose-600 hover:text-rose-700 text-xs font-semibold cursor-pointer">Hapus MK</button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $isManager ? 8 : 7 }}" class="px-6 py-8 text-center text-xs text-slate-500 dark:text-slate-400">Belum ada mata kuliah konversi SKS.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if($registration->conversions->isNotEmpty())
                        <tfoot class="bg-slate-50/70 dark:bg-slate-800/50 border-t border-slate-200 dark:border-slate-700">
                            <tr>
                                <td colspan="2" class="px-5 py-3 font-bold text-slate-700 dark:text-slate-200 text-right">Total SKS Diakui</td>
                                <td class="px-4 py-3 text-center font-bold text-blue-600 dark:text-blue-400 tabular-nums">{{ $totalConvertedSks }}</td>
                                <td colspan="{{ $isManager ? 5 : 4 }}"></td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </section>

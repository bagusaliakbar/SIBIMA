        {{-- Tab 4: Course Conversions --}}
        <section x-show="tab === 'conversions'" x-cloak class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-5 py-4 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 dark:border-slate-800">
                <div>
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Daftar Mata Kuliah Konversi SKS</h2>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Total {{ $registration->conversions->count() }} mata kuliah &middot; {{ $totalConvertedSks }} SKS diakui</p>
                </div>
                @if($isManager)
                    <a href="{{ route('mbkm.registrations.conversion-pdf', $registration) }}" target="_blank"
                       class="h-9 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 w-fit">
                        <span>Cetak Lembar Konversi PDF</span>
                    </a>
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
                            <th class="px-4 py-3 font-bold uppercase text-[11px] text-slate-500 dark:text-slate-400 text-center">P1</th>
                            <th class="px-4 py-3 font-bold uppercase text-[11px] text-slate-500 dark:text-slate-400 text-center">{{ $isP2Mitra ? 'Mitra' : 'P2' }}</th>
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
                                    <td class="px-5 py-3 text-right">
                                        <form action="{{ route('mbkm.conversions.destroy', $conv) }}" method="POST" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-rose-600 hover:text-rose-700 text-xs font-semibold cursor-pointer">Hapus</button>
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

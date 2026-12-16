<x-app-layout>
    @section('title', 'Survei Kepuasan Layanan Manajemen')

    <div
        class="space-y-6"
        x-data="{
            surveyModalOpen: false,
            activeCategory: '',
            activeTitle: '',
            activeAction: '',
            copiedKey: '',
            openSurveyModal(card) {
                this.activeCategory = card.key;
                this.activeTitle = card.title;
                this.activeAction = '{{ url('/tracer-study/survei-kepuasan') }}/' + card.key;
                this.surveyModalOpen = true;
            },
            copyLink(key, url) {
                navigator.clipboard.writeText(url);
                this.copiedKey = key;
                setTimeout(() => this.copiedKey = '', 2000);
            }
        }"
    >
        @if(session('success'))
            <div class="rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-200 flex items-center gap-2.5">
                <svg class="w-5 h-5 shrink-0 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if(session('info'))
            <div class="rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 px-4 py-3 text-sm text-amber-800 dark:text-amber-200 flex items-center gap-2.5">
                <svg class="w-5 h-5 shrink-0 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>{{ session('info') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 px-4 py-3 text-xs text-rose-800 dark:text-rose-200">
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Header --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2 mb-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                        Survei Kepuasan Pemangku Kepentingan
                    </span>
                    @if($activePeriod)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                            Periode Aktif: {{ $activePeriod->name }}
                        </span>
                    @endif
                </div>
                <h1 class="text-lg sm:text-xl font-bold text-slate-800 dark:text-slate-100">Survei Kepuasan Layanan Manajemen Fakultas</h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Setiap pemangku kepentingan hanya dapat mengisi instrumen survei sesuai perannya masing-masing (per semester).
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                @if($periods->isNotEmpty())
                    <form method="GET" action="{{ route('tracer-study.employer-surveys') }}">
                        <select name="academic_period_id" onchange="this.form.submit()" class="h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-semibold text-slate-700 dark:text-slate-200">
                            <option value="all" @selected($selectedPeriodId === null)>Semua Periode</option>
                            @foreach($periods as $period)
                                <option value="{{ $period->id }}" @selected((int) $selectedPeriodId === (int) $period->id)>{{ $period->name }}</option>
                            @endforeach
                        </select>
                    </form>
                @endif
                @if($canManage)
                    <a href="{{ route('tracer-study.index') }}" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center">
                        Kembali ke Rekap Tracer
                    </a>
                @elseif($user->role === 'mahasiswa' && $user->isAlumniEligible())
                    <a href="{{ route('tracer-study.questionnaire') }}" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center">
                        Isi Kuesioner Tracer Study
                    </a>
                @endif
            </div>
        </section>

        {{-- 6 Survey Cards Grid --}}
        <section class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            @foreach($surveyCards as $card)
                <article class="bg-white dark:bg-slate-900 border {{ $card['can_fill'] ? 'border-orange-300 dark:border-orange-700 ring-1 ring-orange-500/10' : 'border-slate-200 dark:border-slate-800' }} rounded-2xl p-5 shadow-sm flex flex-col justify-between gap-5">
                    <div class="space-y-3.5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="w-10 h-10 rounded-xl {{ $card['can_fill'] ? 'bg-orange-50 text-orange-600 border-orange-200 dark:bg-orange-950/40 dark:text-orange-400 dark:border-orange-800/60' : 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700' }} border flex items-center justify-center font-bold text-sm shrink-0">
                                {{ $card['number'] }}
                            </div>

                            <div class="flex flex-wrap items-center justify-end gap-1.5">
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700">
                                    {{ $card['target_label'] }}
                                </span>
                                @if($card['already_submitted'])
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                                        Sudah Diisi
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div>
                            <h2 class="text-sm sm:text-base font-bold text-slate-800 dark:text-slate-100 leading-snug">
                                {{ $card['title'] }}
                            </h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1.5 leading-relaxed">
                                {{ $card['description'] }}
                            </p>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-slate-100 dark:border-slate-800 space-y-3">
                        <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                            <span>Responden: <strong class="text-slate-700 dark:text-slate-200">{{ number_format($card['count']) }}</strong></span>
                            <span>Skor Rata-rata: <strong class="text-slate-700 dark:text-slate-200">{{ number_format($card['avg_score'], 2) }} / 4.00</strong></span>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            @if($card['can_fill'])
                                <button
                                    type="button"
                                    @click='openSurveyModal(@json($card))'
                                    class="w-full h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center justify-center gap-1.5 cursor-pointer"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    <span>{{ $card['already_submitted'] ? 'Perbarui Jawaban Survei' : 'Isi Survei Sekarang' }}</span>
                                </button>
                            @elseif($canManage && $card['public_url'])
                                <button
                                    type="button"
                                    @click="copyLink('{{ $card['key'] }}', '{{ $card['public_url'] }}')"
                                    class="w-full h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 cursor-pointer"
                                >
                                    <svg class="w-4 h-4 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                    <span x-text="copiedKey === '{{ $card['key'] }}' ? 'Tautan Publik Disalin!' : 'Salin Link Form Publik'"></span>
                                </button>
                            @else
                                <div class="w-full h-10 px-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700/80 text-xs font-medium text-slate-500 dark:text-slate-400 flex items-center justify-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                    <span>Khusus {{ $card['target_label'] }}</span>
                                </div>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </section>

        {{-- Admin / Kaprodi LKPS & Responses Tables --}}
        @if($canManage)
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800">
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Rekapitulasi Kepuasan Pengguna Lulusan (Tabel 8.e.2 LKPS)</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Total {{ number_format($totalSurveys) }} penilaian dari perusahaan/instansi pengguna lulusan.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50/80 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                <th class="px-5 py-3">Aspek Penilaian Kemampuan</th>
                                <th class="px-4 py-3 text-center">Sangat Baik (%)</th>
                                <th class="px-4 py-3 text-center">Baik (%)</th>
                                <th class="px-4 py-3 text-center">Cukup (%)</th>
                                <th class="px-4 py-3 text-center">Kurang (%)</th>
                                <th class="px-4 py-3 text-center">Rata-rata (1-4)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach($lkpsTable as $row)
                                <tr>
                                    <td class="px-5 py-3 font-semibold text-slate-800 dark:text-slate-100">{{ $row['label'] }}</td>
                                    <td class="px-4 py-3 text-center text-emerald-700 dark:text-emerald-400 font-semibold">{{ $row['pct_4'] }}%</td>
                                    <td class="px-4 py-3 text-center text-blue-700 dark:text-blue-400 font-semibold">{{ $row['pct_3'] }}%</td>
                                    <td class="px-4 py-3 text-center text-amber-700 dark:text-amber-400">{{ $row['pct_2'] }}%</td>
                                    <td class="px-4 py-3 text-center text-rose-700 dark:text-rose-400">{{ $row['pct_1'] }}%</td>
                                    <td class="px-4 py-3 text-center font-bold text-slate-800 dark:text-slate-100">{{ number_format($row['avg'], 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800">
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Respon Survei Kepuasan Layanan Manajemen (Kategori 1&ndash;5)</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50/80 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                <th class="px-5 py-3">Kategori</th>
                                <th class="px-5 py-3">Responden</th>
                                <th class="px-5 py-3 text-center">Skor Rata-rata</th>
                                <th class="px-5 py-3">Masukan / Saran</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($categoryResponses as $resp)
                                <tr>
                                    <td class="px-5 py-3 font-semibold text-slate-800 dark:text-slate-100">
                                        {{ \App\Models\SatisfactionSurvey::CATEGORIES[$resp->category]['target_label'] ?? $resp->category }}
                                    </td>
                                    <td class="px-5 py-3">
                                        <div class="font-semibold text-slate-800 dark:text-slate-200">{{ $resp->respondent_name }}</div>
                                        <div class="text-slate-500 dark:text-slate-400">{{ $resp->respondent_unit ?? '-' }}</div>
                                    </td>
                                    <td class="px-5 py-3 text-center font-bold text-orange-600 dark:text-orange-400">{{ number_format($resp->averageScore(), 2) }} / 4.00</td>
                                    <td class="px-5 py-3 text-slate-600 dark:text-slate-300">{{ $resp->feedback ?: '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-5 py-8 text-center text-slate-500 dark:text-slate-400">Belum ada respon survei kepuasan layanan manajemen.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800">
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Daftar Penilaian Pengguna Lulusan (Kategori 6)</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50/80 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                <th class="px-5 py-3">Perusahaan / Penilai</th>
                                <th class="px-5 py-3">Alumni yang Dinilai</th>
                                <th class="px-5 py-3 text-center">Skor Rata-rata</th>
                                <th class="px-5 py-3">Masukan / Saran</th>
                                <th class="px-5 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($surveys as $survey)
                                <tr>
                                    <td class="px-5 py-3.5">
                                        <div class="font-bold text-slate-800 dark:text-slate-100">{{ $survey->company_name }}</div>
                                        <div class="text-slate-500 dark:text-slate-400">{{ $survey->respondent_name }} ({{ $survey->respondent_position }})</div>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <div class="font-semibold text-slate-800 dark:text-slate-200">{{ $survey->alumni_name }}</div>
                                        <div class="text-slate-500 dark:text-slate-400">{{ $survey->study_program ?? '-' }} @if($survey->graduation_year) &middot; {{ $survey->graduation_year }} @endif</div>
                                    </td>
                                    <td class="px-5 py-3.5 text-center font-bold text-indigo-700 dark:text-indigo-400">
                                        {{ number_format($survey->averageScore(), 2) }} / 4.00
                                    </td>
                                    <td class="px-5 py-3.5 text-slate-600 dark:text-slate-300">{{ $survey->feedback ?: '-' }}</td>
                                    <td class="px-5 py-3.5 text-right">
                                        <form action="{{ route('tracer-study.employer-surveys.destroy', $survey) }}" method="POST" onsubmit="return confirm('Hapus penilaian ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="h-8 px-3 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60 font-semibold cursor-pointer">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-8 text-center text-slate-500 dark:text-slate-400">Belum ada penilaian pengguna lulusan yang masuk.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($surveys->hasPages())
                    <div class="px-5 py-4 border-t border-slate-100 dark:border-slate-800">{{ $surveys->links() }}</div>
                @endif
            </section>
        @endif

        {{-- Modal Pengisian Survei Kepuasan --}}
        <div
            x-show="surveyModalOpen"
            x-cloak
            @keydown.escape.window="surveyModalOpen = false"
            class="fixed inset-0 !mt-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm"
            role="dialog"
            aria-modal="true"
        >
            <div @click.away="surveyModalOpen = false" class="w-full max-w-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden max-h-[90vh] flex flex-col">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-orange-600 dark:text-orange-400">
                            Formulir Survei Kepuasan @if($activePeriod) &middot; {{ $activePeriod->name }} @endif
                        </p>
                        <h3 class="text-sm sm:text-base font-bold text-slate-800 dark:text-slate-100 mt-0.5" x-text="activeTitle"></h3>
                    </div>
                    <button type="button" @click="surveyModalOpen = false" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer">&times;</button>
                </div>

                <form :action="activeAction" method="POST" class="p-6 overflow-y-auto space-y-4">
                    @csrf
                    <div class="space-y-3">
                        @foreach(\App\Models\SatisfactionSurvey::ASPECTS as $col => $label)
                            <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200/80 dark:border-slate-700/80 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <span class="text-xs font-semibold text-slate-700 dark:text-slate-200">{{ $label }} *</span>
                                <select name="{{ $col }}" required class="h-9 px-3 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-700 dark:text-slate-200 shrink-0">
                                    @foreach(\App\Models\SatisfactionSurvey::RATING_LABELS as $score => $ratingLabel)
                                        <option value="{{ $score }}" @selected($score === 4)>{{ $score }} - {{ $ratingLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endforeach
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Saran / Masukan Perbaikan Layanan</label>
                        <textarea name="feedback" rows="3" placeholder="Tuliskan masukan Anda untuk peningkatan layanan manajemen fakultas..." class="w-full p-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100"></textarea>
                    </div>

                    <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex justify-end gap-2">
                        <button type="button" @click="surveyModalOpen = false" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                        <button type="submit" class="h-10 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold cursor-pointer">Kirim Penilaian</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>

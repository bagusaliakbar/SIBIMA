<x-app-layout>
    @section('title', $meta['title'])

    @php
        $savedAnswers = old('answers', $existing?->answers ?? []);
        $allQuestions = $questionSections->flatten(1);
        $initialAnswers = [];
        foreach ($allQuestions as $qItem) {
            $val = $savedAnswers[$qItem->question_key] ?? ($existing?->{$qItem->question_key} ?? null);
            $initialAnswers[$qItem->question_key] = ($val !== null && (int) $val > 0)
                ? (string) (int) $val
                : '';
        }
        $totalQuestions = $allQuestions->count();
    @endphp

    <div class="space-y-5 sm:space-y-6">
        @if(!empty($returnTo))
            <div class="rounded-2xl bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800/60 px-4 py-3.5 flex items-start gap-3 text-xs text-blue-800 dark:text-blue-200">
                <svg class="w-4 h-4 shrink-0 mt-0.5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <p class="leading-relaxed">
                    Anda sedang melengkapi prasyarat wajib pendaftaran <strong>{{ $returnTo === 'seminar' ? 'Seminar Proposal' : 'Sidang Skripsi' }}</strong>. Setelah survei selesai dikirim, sistem akan otomatis melanjutkan ke survei berikutnya atau membuka formulir pendaftaran Anda.
                </p>
            </div>
        @endif
        @if($errors->any())
            <div class="rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 px-4 py-3 text-xs text-rose-800 dark:text-rose-200">
                <p class="font-semibold mb-1">Mohon lengkapi seluruh butir penilaian berikut:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            {{-- Header --}}
            <div class="p-4 sm:px-6 sm:py-5 border-b border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">
                            {{ $meta['target_label'] }}
                        </span>
                        @if($activePeriod)
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                                Periode: {{ $activePeriod->name }}
                            </span>
                        @endif
                    </div>
                    <h1 class="text-base sm:text-xl font-bold text-slate-800 dark:text-slate-100 leading-snug">{{ $meta['title'] }}</h1>
                    <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">{{ $meta['description'] }}</p>
                </div>
                <a href="{{ route('tracer-study.employer-surveys') }}"
                   class="w-full sm:w-auto h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 shrink-0">
                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    <span>Kembali ke Daftar Survei</span>
                </a>
            </div>

            <form
                action="{{ route('tracer-study.satisfaction.submit', $category) }}"
                method="POST"
                class="p-4 sm:p-6 space-y-5 sm:space-y-6"
                x-data="{
                    answers: @js((object) $initialAnswers),
                    total: {{ $totalQuestions }},
                    answeredCount() {
                        return Object.values(this.answers).filter(v => v !== null && v !== '' && Number(v) > 0).length;
                    },
                    progressPct() {
                        return this.total > 0 ? Math.round((this.answeredCount() / this.total) * 100) : 0;
                    }
                }"
            >
                @csrf
                @if(!empty($returnTo))
                    <input type="hidden" name="return_to" value="{{ $returnTo }}">
                @endif

                {{-- Identitas Responden --}}
                @if($category === 'mitra')
                    <div class="p-4 rounded-2xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pb-3 border-b border-slate-200/80 dark:border-slate-700/80">
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Fakultas</p>
                                <p class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100 mt-0.5">Fakultas Ilmu Komputer</p>
                            </div>
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Program Studi yang Dinilai</p>
                                <p class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100 mt-0.5">Program Studi Sistem Informasi</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Nama Pengisi <span class="text-rose-500">*</span></label>
                                <input type="text" name="respondent_name" value="{{ old('respondent_name', $existing?->respondent_name ?? $user->name) }}" required placeholder="Nama lengkap Anda" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Lembaga Pengisi / Asal Perusahaan <span class="text-rose-500">*</span></label>
                                <input type="text" name="respondent_unit" value="{{ old('respondent_unit', $existing?->respondent_unit ?? '') }}" required placeholder="Nama instansi / perusahaan" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Jabatan Pengisi (Opsional)</label>
                                <input type="text" name="respondent_identifier" value="{{ old('respondent_identifier', $existing?->respondent_identifier ?? '') }}" placeholder="Contoh: Kepala Bagian / HRD" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100">
                            </div>
                        </div>
                    </div>
                @else
                    <div class="p-4 rounded-2xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5 sm:gap-4">
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Nama Lengkap</p>
                                <p class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100 mt-0.5">{{ $user->name }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Fakultas</p>
                                <p class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100 mt-0.5">Fakultas Ilmu Komputer</p>
                            </div>
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Program Studi</p>
                                <p class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100 mt-0.5">Program Studi Sistem Informasi</p>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- Sticky Progress Strip --}}
                @if($totalQuestions > 0)
                    <div class="sticky top-16 sm:top-20 z-10 rounded-2xl bg-white/95 dark:bg-slate-900/95 backdrop-blur-sm border border-slate-200 dark:border-slate-800 px-4 py-3 shadow-sm space-y-2">
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="font-semibold text-slate-700 dark:text-slate-200">
                                Progres Pengisian:
                                <strong class="text-orange-600 dark:text-orange-400" x-text="answeredCount()"></strong> / {{ $totalQuestions }} butir
                            </span>
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-orange-50 text-orange-700 border border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800/60"
                                  x-text="progressPct() + '%'"></span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                            <div class="h-full rounded-full bg-orange-600 transition-all duration-200" :style="'width: ' + progressPct() + '%'"></div>
                        </div>
                    </div>
                @endif

                {{-- Pertanyaan Dinamis per Bagian (Responsif Mobile Card Tiles & Desktop Matrix) --}}
                @forelse($questionSections as $sectionTitle => $questions)
                    @php
                        $secIndex = $loop->iteration;
                        $firstScale = $questions->first()?->effectiveScaleOptions() ?? \App\Models\SatisfactionSurveyQuestion::DEFAULT_SCALE_OPTIONS;
                        $uniformScale = $questions->every(fn ($q) => $q->effectiveScaleOptions() === $firstScale);
                    @endphp

                    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 overflow-hidden">
                        <div class="px-4 sm:px-5 py-3.5 bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between gap-2">
                            <h2 class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100">
                                {{ $secIndex }}. {{ $sectionTitle }}
                            </h2>
                            <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 shrink-0">{{ $questions->count() }} butir</span>
                        </div>

                        @if($uniformScale)
                            {{-- Desktop-Only Column Headers --}}
                            <div class="hidden md:grid md:grid-cols-[minmax(0,1fr)_auto] md:items-center gap-4 px-5 py-3 border-b border-slate-200 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-900 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                <span>Aspek / Indikator Penilaian</span>
                                <div class="flex items-center gap-2 shrink-0">
                                    @foreach($firstScale as $opt)
                                        <div class="w-[5.75rem] text-center leading-tight">
                                            {{ $opt['label'] }}
                                            <span class="block text-[10px] font-normal text-slate-400">({{ $opt['score'] }} Poin)</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <div class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach($questions as $q)
                                @php
                                    $fallbackScore = $existing?->{$q->question_key} ?? 0;
                                    $currentVal = (int) ($savedAnswers[$q->question_key] ?? $fallbackScore);
                                    $options = $q->effectiveScaleOptions();
                                @endphp

                                <div class="p-4 sm:px-5 sm:py-3.5 {{ $uniformScale ? 'grid grid-cols-1 md:grid-cols-[minmax(0,1fr)_auto] md:items-center gap-3 md:gap-4' : 'flex flex-col gap-3' }} hover:bg-slate-50/50 dark:hover:bg-slate-800/30">
                                    <div class="flex items-start gap-2.5">
                                        <span class="w-6 h-6 rounded-lg bg-slate-100 dark:bg-slate-800 text-[11px] font-bold text-slate-600 dark:text-slate-300 inline-flex items-center justify-center shrink-0 mt-0.5">
                                            {{ $loop->iteration }}
                                        </span>
                                        <p class="text-xs sm:text-sm font-medium text-slate-800 dark:text-slate-100 leading-relaxed">
                                            {{ $q->question_text }} <span class="text-rose-500">*</span>
                                        </p>
                                    </div>

                                    <div class="{{ $uniformScale ? 'grid grid-cols-2 gap-2 md:flex md:items-center md:gap-2 shrink-0' : 'flex flex-wrap items-center gap-2' }}">
                                        @foreach($options as $opt)
                                            <label
                                                class="min-h-[44px] md:min-h-0 px-3 py-2 {{ $uniformScale ? 'md:w-[5.75rem] md:px-2 md:py-2 md:justify-center' : '' }} rounded-xl border text-xs font-medium inline-flex items-center gap-2 transition cursor-pointer select-none"
                                                :class="String(answers[@js($q->question_key)] || '') === '{{ $opt['score'] }}'
                                                    ? 'border-orange-500 bg-orange-50/90 text-orange-900 dark:border-orange-500 dark:bg-orange-950/40 dark:text-orange-100 ring-1 ring-orange-500/20'
                                                    : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800'"
                                            >
                                                <input
                                                    type="radio"
                                                    name="answers[{{ $q->question_key }}]"
                                                    value="{{ $opt['score'] }}"
                                                    @checked($currentVal === (int) $opt['score'])
                                                    @change="answers[@js($q->question_key)] = '{{ $opt['score'] }}'"
                                                    required
                                                    class="w-4 h-4 text-orange-600 border-slate-300 dark:border-slate-600 focus:ring-orange-500 shrink-0 cursor-pointer"
                                                >
                                                <span class="leading-tight {{ $uniformScale ? 'md:hidden' : '' }}">
                                                    {{ $opt['label'] }}
                                                    <span class="block text-[10px] text-slate-400 dark:text-slate-400 font-normal">({{ $opt['score'] }} Poin)</span>
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <div class="p-6 rounded-2xl border border-dashed border-slate-200 dark:border-slate-700 text-center text-xs text-slate-500 dark:text-slate-400">
                        Belum ada pertanyaan aktif pada instrumen survei ini.
                    </div>
                @endforelse

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Saran / Masukan Perbaikan Layanan</label>
                    <textarea name="feedback" rows="3" placeholder="Tuliskan masukan Anda untuk peningkatan layanan manajemen fakultas..." class="w-full p-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">{{ old('feedback', $existing?->feedback) }}</textarea>
                </div>

                <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5">
                    <a href="{{ route('tracer-study.employer-surveys') }}" class="w-full sm:w-auto h-11 sm:h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center justify-center">
                        Batal
                    </a>
                    <button type="submit" class="w-full sm:w-auto h-11 sm:h-10 px-6 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">
                        {{ $existing ? 'Perbarui Penilaian Survei' : 'Kirim Penilaian Survei' }}
                    </button>
                </div>
            </form>
        </section>
    </div>
</x-app-layout>

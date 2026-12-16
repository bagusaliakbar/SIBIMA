<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Survei Kepuasan Pengguna Lulusan - Fasilkom UNSUB</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if(config('services.turnstile.site_key'))
        <script>
            window.__sibimaTurnstileReady = false;
            window.onSibimaTurnstileLoad = function () {
                window.__sibimaTurnstileReady = true;
                window.dispatchEvent(new CustomEvent('sibima:turnstile-ready'));
            };
        </script>
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=onSibimaTurnstileLoad" async defer></script>
    @endif
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen py-6 sm:py-8 px-4">
    @php
        $savedAnswers = old('answers', []);
        $allQuestions = $questionSections->flatten(1);
        $initialAnswers = [];
        foreach ($allQuestions as $qItem) {
            $val = $savedAnswers[$qItem->question_key] ?? null;
            $initialAnswers[$qItem->question_key] = ($val !== null && (int) $val > 0)
                ? (string) (int) $val
                : '';
        }
        $totalQuestions = $allQuestions->count();
    @endphp

    <div class="max-w-5xl mx-auto space-y-5 sm:space-y-6">
        {{-- Header Card --}}
        <section class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-6 shadow-sm flex flex-col sm:flex-row sm:items-center gap-4">
            <img src="{{ asset('logo_unsub.png') }}" alt="Logo UNSUB" class="w-12 h-12 object-contain shrink-0">
            <div class="space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                        Pengguna Lulusan &middot; Tabel 8.e.2 LKPS
                    </span>
                    @if($activePeriod ?? null)
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
                            Periode: {{ $activePeriod->name }}
                        </span>
                    @endif
                </div>
                <h1 class="text-base sm:text-xl font-bold text-slate-800 leading-snug">Survei Kepuasan Pengguna Lulusan</h1>
                <p class="text-xs text-slate-500 leading-relaxed">Bagaimana penilaian Anda tentang kompetensi dan kinerja lulusan Fakultas Ilmu Komputer di tempat kerja?</p>
            </div>
        </section>

        @if(session('success'))
            <div class="rounded-2xl bg-emerald-50 border border-emerald-200 px-5 py-4 text-sm text-emerald-800 font-medium flex items-center gap-2.5">
                <svg class="w-5 h-5 shrink-0 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-2xl bg-rose-50 border border-rose-200 px-5 py-4 text-xs text-rose-800">
                <p class="font-semibold mb-1">Mohon lengkapi seluruh data dan butir penilaian berikut:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('tracer-study.employer-survey.submit') }}"
              method="POST"
              class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-6 shadow-sm space-y-5 sm:space-y-6"
              x-data="{
                  answers: @js((object) $initialAnswers),
                  total: {{ $totalQuestions }},
                  turnstileReady: {{ config('services.turnstile.site_key') ? 'false' : 'true' }},
                  turnstileStatus: '{{ config('services.turnstile.site_key') ? 'verifying' : 'verified' }}',
                  answeredCount() {
                      return Object.values(this.answers).filter(v => v !== null && v !== '' && Number(v) > 0).length;
                  },
                  progressPct() {
                      return this.total > 0 ? Math.round((this.answeredCount() / this.total) * 100) : 0;
                  }
              }"
              @turnstile-change="turnstileReady = $event.detail.ready; turnstileStatus = $event.detail.status">
            @csrf

            {{-- Identitas Penilai & Alumni --}}
            <div class="p-4 rounded-2xl bg-slate-50/80 border border-slate-200/80 space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pb-3 border-b border-slate-200/80">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Fakultas</p>
                        <p class="text-xs sm:text-sm font-bold text-slate-800 mt-0.5">Fakultas Ilmu Komputer</p>
                    </div>
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Program Studi</p>
                        <p class="text-xs sm:text-sm font-bold text-slate-800 mt-0.5">Program Studi Sistem Informasi</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Penilai / Atasan *</label>
                        <input type="text" name="respondent_name" value="{{ old('respondent_name') }}" required class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-white text-xs text-slate-800">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Jabatan Penilai *</label>
                        <input type="text" name="respondent_position" value="{{ old('respondent_position') }}" required class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-white text-xs text-slate-800">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Perusahaan / Instansi *</label>
                        <input type="text" name="company_name" value="{{ old('company_name') }}" required class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-white text-xs text-slate-800">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Bidang / Sektor Usaha</label>
                        <input type="text" name="company_sector" value="{{ old('company_sector') }}" class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-white text-xs text-slate-800">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Email Penilai</label>
                        <input type="email" name="respondent_email" value="{{ old('respondent_email') }}" class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-white text-xs text-slate-800">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">No. Telepon / WhatsApp</label>
                        <input type="text" name="respondent_phone" value="{{ old('respondent_phone') }}" class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-white text-xs text-slate-800">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Alumni *</label>
                        <input type="text" name="alumni_name" value="{{ old('alumni_name') }}" required class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-white text-xs text-slate-800">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">NPM (jika diketahui)</label>
                        <input type="text" name="alumni_nim" value="{{ old('alumni_nim') }}" class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-white text-xs text-slate-800">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tahun Lulus</label>
                        <input type="number" name="graduation_year" value="{{ old('graduation_year') }}" min="1990" max="2100" class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-white text-xs text-slate-800">
                    </div>
                </div>
            </div>

            {{-- Sticky Progress Strip --}}
            @if($totalQuestions > 0)
                <div class="sticky top-3 z-10 rounded-2xl bg-white/95 backdrop-blur-sm border border-slate-200 px-4 py-3 shadow-sm space-y-2">
                    <div class="flex items-center justify-between gap-2 text-xs">
                        <span class="font-semibold text-slate-700">
                            Progres Pengisian:
                            <strong class="text-orange-600" x-text="answeredCount()"></strong> / {{ $totalQuestions }} butir
                        </span>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-orange-50 text-orange-700 border border-orange-200"
                              x-text="progressPct() + '%'"></span>
                    </div>
                    <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden">
                        <div class="h-full rounded-full bg-orange-600 transition-all duration-200" :style="'width: ' + progressPct() + '%'"></div>
                    </div>
                </div>
            @endif

            {{-- Pertanyaan Dinamis Kompetensi Lulusan --}}
            @forelse($questionSections as $sectionTitle => $questions)
                @php
                    $secIndex = $loop->iteration;
                    $firstScale = $questions->first()?->effectiveScaleOptions() ?? \App\Models\SatisfactionSurveyQuestion::EMPLOYER_SCALE_OPTIONS;
                    $uniformScale = $questions->every(fn ($q) => $q->effectiveScaleOptions() === $firstScale);
                @endphp

                <div class="rounded-2xl border border-slate-200 overflow-hidden">
                    <div class="px-4 sm:px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-2">
                        <h2 class="text-xs sm:text-sm font-bold text-slate-800">
                            {{ $secIndex }}. {{ $sectionTitle }}
                        </h2>
                        <span class="text-[11px] font-semibold text-slate-500 shrink-0">{{ $questions->count() }} butir</span>
                    </div>

                    @if($uniformScale)
                        <div class="hidden md:grid md:grid-cols-[minmax(0,1fr)_auto] md:items-center gap-4 px-5 py-3 border-b border-slate-200 bg-slate-50/40 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <span>Aspek Penilaian Lulusan</span>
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

                    <div class="divide-y divide-slate-100">
                        @foreach($questions as $q)
                            @php
                                $currentVal = (int) ($savedAnswers[$q->question_key] ?? 0);
                                $options = $q->effectiveScaleOptions();
                            @endphp

                            <div class="p-4 sm:px-5 sm:py-3.5 {{ $uniformScale ? 'grid grid-cols-1 md:grid-cols-[minmax(0,1fr)_auto] md:items-center gap-3 md:gap-4' : 'flex flex-col gap-3' }} hover:bg-slate-50/50">
                                <div class="flex items-start gap-2.5">
                                    <span class="w-6 h-6 rounded-lg bg-slate-100 text-[11px] font-bold text-slate-600 inline-flex items-center justify-center shrink-0 mt-0.5">
                                        {{ $loop->iteration }}
                                    </span>
                                    <p class="text-xs sm:text-sm font-medium text-slate-800 leading-relaxed">
                                        {{ $q->question_text }} <span class="text-rose-500">*</span>
                                    </p>
                                </div>

                                <div class="{{ $uniformScale ? 'grid grid-cols-2 gap-2 md:flex md:items-center md:gap-2 shrink-0' : 'flex flex-wrap items-center gap-2' }}">
                                    @foreach($options as $opt)
                                        <label
                                            class="min-h-[44px] md:min-h-0 px-3 py-2 {{ $uniformScale ? 'md:w-[5.75rem] md:px-2 md:py-2 md:justify-center' : '' }} rounded-xl border text-xs font-medium inline-flex items-center gap-2 transition cursor-pointer select-none"
                                            :class="String(answers[@js($q->question_key)] || '') === '{{ $opt['score'] }}'
                                                ? 'border-orange-500 bg-orange-50/90 text-orange-900 ring-1 ring-orange-500/20'
                                                : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'"
                                        >
                                            <input
                                                type="radio"
                                                name="answers[{{ $q->question_key }}]"
                                                value="{{ $opt['score'] }}"
                                                @checked($currentVal === (int) $opt['score'])
                                                @change="answers[@js($q->question_key)] = '{{ $opt['score'] }}'"
                                                required
                                                class="w-4 h-4 text-orange-600 border-slate-300 focus:ring-orange-500 shrink-0 cursor-pointer"
                                            >
                                            <span class="leading-tight {{ $uniformScale ? 'md:hidden' : '' }}">
                                                {{ $opt['label'] }}
                                                <span class="block text-[10px] text-slate-400 font-normal">({{ $opt['score'] }} Poin)</span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="p-6 rounded-2xl border border-dashed border-slate-200 text-center text-xs text-slate-500">
                    Belum ada pertanyaan aktif pada instrumen survei ini.
                </div>
            @endforelse

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Saran / Masukan untuk Kompetensi Lulusan</label>
                <textarea name="feedback" rows="3" placeholder="Tuliskan masukan Anda..." class="w-full p-3 rounded-xl border border-slate-200 text-xs text-slate-800">{{ old('feedback') }}</textarea>
            </div>

            <x-turnstile-widget action="public_employer_survey" />

            <div class="pt-3 border-t border-slate-100 flex justify-end">
                <button type="submit"
                        :disabled="!turnstileReady"
                        :class="!turnstileReady ? 'opacity-60 cursor-not-allowed' : 'hover:bg-orange-700 cursor-pointer'"
                        class="w-full sm:w-auto h-11 px-6 rounded-xl bg-orange-600 text-white text-xs font-semibold shadow-sm transition">
                    <span x-text="!turnstileReady && turnstileStatus === 'verifying' ? 'Memverifikasi Keamanan...' : 'Kirim Penilaian Pengguna Lulusan'">Kirim Penilaian Pengguna Lulusan</span>
                </button>
            </div>
        </form>
    </div>
</body>
</html>

<x-app-layout>
    @section('title', $meta['title'])

    <div class="space-y-6">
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
            <div class="px-5 py-5 sm:px-6 border-b border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2 mb-1.5">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">
                            {{ $meta['target_label'] }}
                        </span>
                        @if($activePeriod)
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                                Periode: {{ $activePeriod->name }}
                            </span>
                        @endif
                    </div>
                    <h1 class="text-lg sm:text-xl font-bold text-slate-800 dark:text-slate-100">{{ $meta['title'] }}</h1>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ $meta['description'] }}</p>
                </div>
                <a href="{{ route('tracer-study.employer-surveys') }}" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center shrink-0">
                    Kembali ke Daftar Survei
                </a>
            </div>

            <form action="{{ route('tracer-study.satisfaction.submit', $category) }}" method="POST" class="p-5 sm:p-6 space-y-6">
                @csrf

                @php
                    $savedAnswers = old('answers', $existing?->answers ?? []);
                @endphp

                {{-- Identitas Responden (Otomatis dari Akun) --}}
                <div class="p-4 rounded-2xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Nama Lengkap</p>
                            <p class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100 mt-1">{{ $user->name }}</p>
                        </div>
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Fakultas</p>
                            <p class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100 mt-1">Fakultas Ilmu Komputer</p>
                        </div>
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Program Studi</p>
                            <p class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100 mt-1">Program Studi Sistem Informasi</p>
                        </div>
                    </div>
                </div>

                {{-- Pertanyaan Dinamis per Bagian --}}
                @forelse($questionSections as $sectionTitle => $questions)
                    @php
                        $secIndex = $loop->iteration;
                        $firstScale = $questions->first()?->effectiveScaleOptions() ?? \App\Models\SatisfactionSurveyQuestion::DEFAULT_SCALE_OPTIONS;
                        $uniformScale = $questions->every(fn ($q) => $q->effectiveScaleOptions() === $firstScale);
                    @endphp

                    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 overflow-hidden">
                        <div class="px-4 py-3.5 bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800">
                            <h2 class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100">
                                {{ $secIndex }}. {{ $sectionTitle }}
                            </h2>
                        </div>

                        @if($uniformScale)
                            <div class="overflow-x-auto">
                                <table class="w-full text-left border-collapse text-xs">
                                    <thead>
                                        <tr class="border-b border-slate-200 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-900 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                            <th class="px-4 py-3 min-w-[260px]">Aspek / Indikator Penilaian</th>
                                            @foreach($firstScale as $opt)
                                                <th class="px-3 py-3 text-center whitespace-nowrap">
                                                    {{ $opt['label'] }}
                                                    <span class="block text-[10px] font-normal text-slate-400">({{ $opt['score'] }} Poin)</span>
                                                </th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                        @foreach($questions as $q)
                                            @php
                                                $fallbackScore = $existing?->{$q->question_key} ?? 0;
                                                $currentVal = (int) ($savedAnswers[$q->question_key] ?? $fallbackScore);
                                            @endphp
                                            <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                                                <td class="px-4 py-3 font-medium text-slate-700 dark:text-slate-200 leading-relaxed">
                                                    {{ $q->question_text }}
                                                </td>
                                                @foreach($q->effectiveScaleOptions() as $opt)
                                                    <td class="px-3 py-3 text-center">
                                                        <label class="inline-flex items-center justify-center p-1.5 rounded-lg hover:bg-orange-50 dark:hover:bg-orange-950/40 cursor-pointer">
                                                            <input
                                                                type="radio"
                                                                name="answers[{{ $q->question_key }}]"
                                                                value="{{ $opt['score'] }}"
                                                                @checked($currentVal === (int) $opt['score'])
                                                                required
                                                                class="w-4 h-4 text-orange-600 border-slate-300 dark:border-slate-600 focus:ring-orange-500 cursor-pointer"
                                                            >
                                                        </label>
                                                    </td>
                                                @endforeach
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach($questions as $q)
                                    @php
                                        $fallbackScore = $existing?->{$q->question_key} ?? 0;
                                        $currentVal = (int) ($savedAnswers[$q->question_key] ?? $fallbackScore);
                                    @endphp
                                    <div class="p-4 flex flex-col md:flex-row md:items-center justify-between gap-3">
                                        <span class="text-xs sm:text-sm font-medium text-slate-700 dark:text-slate-200">{{ $q->question_text }} *</span>
                                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                                            @foreach($q->effectiveScaleOptions() as $opt)
                                                <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200 cursor-pointer">
                                                    <input
                                                        type="radio"
                                                        name="answers[{{ $q->question_key }}]"
                                                        value="{{ $opt['score'] }}"
                                                        @checked($currentVal === (int) $opt['score'])
                                                        required
                                                        class="text-orange-600 focus:ring-orange-500"
                                                    >
                                                    <span>{{ $opt['label'] }} ({{ $opt['score'] }})</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="p-6 rounded-2xl border border-dashed border-slate-200 dark:border-slate-700 text-center text-xs text-slate-500 dark:text-slate-400">
                        Belum ada pertanyaan aktif pada instrumen survei ini.
                    </div>
                @endforelse

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Saran / Masukan Perbaikan Layanan</label>
                    <textarea name="feedback" rows="3" placeholder="Tuliskan masukan Anda untuk peningkatan layanan manajemen fakultas..." class="w-full p-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">{{ old('feedback', $existing?->feedback) }}</textarea>
                </div>

                <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex items-center justify-end gap-2.5">
                    <a href="{{ route('tracer-study.employer-surveys') }}" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center">
                        Batal
                    </a>
                    <button type="submit" class="h-10 px-6 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">
                        {{ $existing ? 'Perbarui Penilaian Survei' : 'Kirim Penilaian Survei' }}
                    </button>
                </div>
            </form>
        </section>
    </div>
</x-app-layout>

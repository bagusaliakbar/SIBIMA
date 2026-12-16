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

                @if($category === 'dosen')
                    @php
                        $faculties = [
                            'Fakultas Ilmu Komputer',
                            'Fakultas Ilmu Administrasi',
                            'Fakultas Teknik',
                            'Fakultas Hukum',
                            'Fakultas Ilmu Komunikasi',
                            'Fakultas Agrobisnis dan Rekayasa Pertanian',
                            'Fakultas Keguruan dan Ilmu Pendidikan',
                            'Pascasarjana (S2)',
                        ];
                        $programs = [
                            'Sistem Informasi',
                            'Teknik Informatika',
                            'Ilmu Administrasi (S2)',
                            'Administrasi Bisnis',
                            'Administrasi Publik',
                            'Administrasi Keuangan (D3)',
                            'Arsitektur',
                            'Teknik Elektro',
                            'Teknik Mesin',
                            'Teknik Sipil',
                            'Ilmu Hukum',
                            'Ilmu Komunikasi',
                            'Agribisnis',
                            'Agroteknologi',
                            'Pendidikan Bahasa Inggris',
                            'PJKR',
                            'Pendidikan Matematika',
                        ];
                        $savedAnswers = old('answers', $existing?->answers ?? []);
                    @endphp

                    {{-- Identitas Dosen --}}
                    <div class="p-4 rounded-2xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 space-y-4">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">Identitas Responden</h2>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Nama Lengkap *</label>
                                <input type="text" name="respondent_name" value="{{ old('respondent_name', $existing?->respondent_name ?: $user->name) }}" required class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Fakultas *</label>
                                <select name="faculty" required class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                                    @foreach($faculties as $fac)
                                        <option value="{{ $fac }}" @selected(old('faculty', $existing?->faculty ?: 'Fakultas Ilmu Komputer') === $fac)>{{ $fac }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Prodi *</label>
                                <select name="respondent_unit" required class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                                    @foreach($programs as $prodi)
                                        <option value="{{ $prodi }}" @selected(old('respondent_unit', $existing?->respondent_unit ?: ($user->study_program ?: 'Sistem Informasi')) === $prodi)>{{ $prodi }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    {{-- 3 Bagian Kuesioner UNSUB --}}
                    @foreach(\App\Models\SatisfactionSurvey::DOSEN_SECTIONS as $secIndex => $section)
                        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 overflow-hidden">
                            <div class="px-4 py-3.5 bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800">
                                <h2 class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100">
                                    {{ $secIndex + 1 }}. {{ $section['title'] }}
                                </h2>
                            </div>

                            <div class="overflow-x-auto">
                                <table class="w-full text-left border-collapse text-xs">
                                    <thead>
                                        <tr class="border-b border-slate-200 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-900 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                            <th class="px-4 py-3 min-w-[260px]">Aspek / Indikator Penilaian</th>
                                            @foreach(\App\Models\SatisfactionSurvey::RATING_LABELS as $score => $ratingLabel)
                                                <th class="px-3 py-3 text-center whitespace-nowrap">{{ $ratingLabel }}</th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                        @foreach($section['items'] as $itemKey => $itemLabel)
                                            @php $currentVal = (int) ($savedAnswers[$itemKey] ?? 0); @endphp
                                            <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                                                <td class="px-4 py-3 font-medium text-slate-700 dark:text-slate-200 leading-relaxed">
                                                    {{ $itemLabel }}
                                                </td>
                                                @foreach(\App\Models\SatisfactionSurvey::RATING_LABELS as $score => $ratingLabel)
                                                    <td class="px-3 py-3 text-center">
                                                        <label class="inline-flex items-center justify-center p-1.5 rounded-lg hover:bg-orange-50 dark:hover:bg-orange-950/40 cursor-pointer">
                                                            <input
                                                                type="radio"
                                                                name="answers[{{ $itemKey }}]"
                                                                value="{{ $score }}"
                                                                @checked($currentVal === $score)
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
                        </div>
                    @endforeach
                @else
                    <div class="space-y-3">
                        @foreach(\App\Models\SatisfactionSurvey::ASPECTS as $col => $label)
                            @php $currentVal = (int) old($col, $existing?->{$col} ?? 4); @endphp
                            <div class="p-4 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 flex flex-col md:flex-row md:items-center justify-between gap-3">
                                <span class="text-xs sm:text-sm font-semibold text-slate-700 dark:text-slate-200">{{ $label }} *</span>
                                <div class="flex flex-wrap items-center gap-2 shrink-0">
                                    @foreach(\App\Models\SatisfactionSurvey::RATING_LABELS as $score => $ratingLabel)
                                        <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200 cursor-pointer">
                                            <input type="radio" name="{{ $col }}" value="{{ $score }}" @checked($currentVal === $score) required class="text-orange-600 focus:ring-orange-500">
                                            <span>{{ $ratingLabel }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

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

<x-app-layout>
    @php
        $isAdminEdit = (bool) ($isAdminEdit ?? false);
        $extra = old('extra_answers', is_array($response->extra_answers ?? null) ? $response->extra_answers : []);
        $competencyValues = old('competencies', is_array($response->competencies ?? null) ? $response->competencies : []);
        $initialF8 = (string) old('f8', $response->f8 ?: 1);
        $initialF1201 = (string) ($extra['f1201'] ?? '');
        $initialF1101 = (string) old('f1101', $response->f1101 ?? '');
        $initialF301 = (string) ($extra['f301'] ?? '');
        $initialF1001 = (string) ($extra['f1001'] ?? '');
        $hasF415 = ! empty($extra['f415']);
        $hasF905 = ! empty($extra['f905']);
        $hasF1613 = ! empty($extra['f1613']);
    @endphp
    @section('title', $isAdminEdit ? 'Edit Data Tracer Study' : 'Kuesioner Tracer Study')

    <div
        class="w-full space-y-6"
        x-data="{
            f8: @js($initialF8),
            f1201: @js($initialF1201),
            f1101: @js($initialF1101),
            f301: @js($initialF301),
            f1001: @js($initialF1001),
            f415: @js($hasF415),
            f905: @js($hasF905),
            f1613: @js($hasF1613),
            isWorking() { return ['1', '3'].includes(String(this.f8)); }
        }"
    >
        {{-- Header Card --}}
        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm p-5 sm:p-6">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div class="space-y-1.5">
                    <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full text-xs font-semibold bg-orange-50 text-orange-700 border border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800/60">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span>Standar Nasional Kemdiktisaintek (IKU 1)</span>
                    </div>
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-slate-100 tracking-tight">
                        {{ $isAdminEdit ? 'Edit Data Tracer Study' : 'Kuesioner Tracer Study' }}
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                        Pertanyaan &amp; skala penilaian disusun sesuai instrumen resmi
                        <span class="font-medium text-slate-700 dark:text-slate-300">tracerstudy.kemdiktisaintek.go.id</span>.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    @if (! empty($activePeriod))
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700">
                            <svg class="w-3.5 h-3.5 text-orange-600 dark:text-orange-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                            <span>{{ $activePeriod->name ?? $activePeriod->code }}</span>
                        </span>
                    @endif
                    @if ($isAdminEdit)
                        <a href="{{ $backUrl ?? route('tracer-study.index') }}"
                           class="inline-flex items-center gap-1.5 h-10 px-4 rounded-xl text-xs font-semibold bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 transition">
                            <span>&larr; Kembali ke Rekap</span>
                        </a>
                    @else
                        <a href="{{ route('tracer-study.employer-surveys') }}"
                           class="inline-flex items-center gap-1.5 h-10 px-4 rounded-xl text-xs font-semibold bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 transition">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                            </svg>
                            <span>Survei Kepuasan</span>
                        </a>
                    @endif
                </div>
            </div>

            {{-- Quick Section Navigation --}}
            <div class="mt-4 pt-4 border-t border-slate-100 dark:border-slate-800 flex flex-wrap gap-1.5">
                <a href="#bagian-identitas" class="px-2.5 py-1 rounded-lg text-[11px] font-medium bg-slate-100 hover:bg-slate-200 text-slate-700 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-300 transition">Identitas</a>
                <a href="#pertanyaan-1" class="px-2.5 py-1 rounded-lg text-[11px] font-medium bg-slate-100 hover:bg-slate-200 text-slate-700 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-300 transition">1. Status (F8)</a>
                <a href="#pertanyaan-pekerjaan" x-show="isWorking()" class="px-2.5 py-1 rounded-lg text-[11px] font-medium bg-slate-100 hover:bg-slate-200 text-slate-700 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-300 transition">2–7, 10–11. Pekerjaan</a>
                <a href="#pertanyaan-8" x-show="String(f8) === '4'" class="px-2.5 py-1 rounded-lg text-[11px] font-medium bg-slate-100 hover:bg-slate-200 text-slate-700 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-300 transition">8. Studi Lanjut</a>
                <a href="#pertanyaan-12" class="px-2.5 py-1 rounded-lg text-[11px] font-medium bg-slate-100 hover:bg-slate-200 text-slate-700 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-300 transition">12. Kompetensi (F17)</a>
                <a href="#pertanyaan-13" class="px-2.5 py-1 rounded-lg text-[11px] font-medium bg-slate-100 hover:bg-slate-200 text-slate-700 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-300 transition">13. Pembelajaran (F2)</a>
                <a href="#pertanyaan-14" class="px-2.5 py-1 rounded-lg text-[11px] font-medium bg-slate-100 hover:bg-slate-200 text-slate-700 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-300 transition">14–21. Pencarian Kerja</a>
            </div>
        </div>

        @if (session('success'))
            <div class="rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 p-4 flex items-start gap-3">
                <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <div class="text-sm text-emerald-800 dark:text-emerald-200 font-medium">
                    {{ session('success') }}
                </div>
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 p-4 space-y-1">
                <div class="flex items-center gap-2 text-sm font-semibold text-rose-800 dark:text-rose-200">
                    <svg class="w-5 h-5 text-rose-600 dark:text-rose-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Periksa kembali isian formulir berikut:</span>
                </div>
                <ul class="list-disc pl-7 text-xs text-rose-700 dark:text-rose-300 space-y-0.5">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ $formAction ?? route('tracer-study.questionnaire.submit') }}" method="POST" class="space-y-6">
            @csrf
            @if (($formMethod ?? 'POST') === 'PUT')
                @method('PUT')
            @endif

            {{-- IDENTITAS LULUSAN --}}
            <section id="bagian-identitas" class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between bg-slate-50/60 dark:bg-slate-800/40">
                    <div>
                        <h2 class="text-sm sm:text-base font-bold text-slate-900 dark:text-slate-100">Identitas Mahasiswa / Lulusan</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Sesuai data verifikasi pangkalan Tracer Study Kemdiktisaintek</p>
                    </div>
                    <span class="hidden sm:inline-flex px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300">Identitas</span>
                </div>

                <div class="p-5 sm:p-6 space-y-5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-700/80">
                        <div>
                            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">NIM</div>
                            <div class="text-sm font-semibold text-slate-800 dark:text-slate-100 mt-0.5">{{ $response->nim }}</div>
                        </div>
                        <div>
                            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Nama Mahasiswa</div>
                            <div class="text-sm font-semibold text-slate-800 dark:text-slate-100 mt-0.5">{{ old('name', $response->name) }}</div>
                        </div>
                        <div>
                            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Perguruan Tinggi</div>
                            <div class="text-sm font-semibold text-slate-800 dark:text-slate-100 mt-0.5">Universitas Subang</div>
                        </div>
                        <div>
                            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Program Studi</div>
                            <div class="text-sm font-semibold text-slate-800 dark:text-slate-100 mt-0.5">{{ old('study_program', $response->study_program ?: 'Sistem Informasi') }}</div>
                        </div>
                        <div>
                            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">Tahun Lulus Keluar</div>
                            <div class="text-sm font-semibold text-slate-800 dark:text-slate-100 mt-0.5">{{ old('graduation_year', $response->graduation_year ?: '-') }}</div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        @if ($isAdminEdit)
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                    NIM <span class="text-rose-500">*</span>
                                </label>
                                <input type="text" name="nim" value="{{ old('nim', $response->nim) }}" required
                                    class="w-full h-10 px-3 rounded-xl text-sm bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-orange-500 font-mono">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                    Status Validasi
                                </label>
                                <select name="status"
                                    class="w-full h-10 px-3 rounded-xl text-sm bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-orange-500">
                                    <option value="submitted" @selected(old('status', $response->status) === 'submitted')>Menunggu Verifikasi</option>
                                    <option value="approved" @selected(old('status', $response->status) === 'approved')>Disetujui (Approved)</option>
                                </select>
                            </div>
                        @endif
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                Nama Mahasiswa <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="name" value="{{ old('name', $response->name) }}" required
                                class="w-full h-10 px-3 rounded-xl text-sm bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-orange-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                Program Studi
                            </label>
                            <input type="text" name="study_program" value="{{ old('study_program', $response->study_program ?: 'Sistem Informasi') }}"
                                class="w-full h-10 px-3 rounded-xl text-sm bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-orange-500">
                        </div>
                        @php
                            $taOptions = $academicYearOptions ?? \App\Models\TracerStudyResponse::academicYearOptions();
                            $selectedTa = old('academic_year', $response->academic_year ?: ($defaultAcademicYear ?? \App\Models\TracerStudyResponse::defaultAcademicYear($activePeriod ?? null)));
                            if ($selectedTa && ! in_array($selectedTa, $taOptions, true)) {
                                array_unshift($taOptions, $selectedTa);
                            }
                        @endphp
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                    Tahun Lulus Keluar
                                </label>
                                <input type="number" name="graduation_year" min="1990" max="2100" value="{{ old('graduation_year', $response->graduation_year) }}"
                                    placeholder="{{ date('Y') }}"
                                    class="w-full h-10 px-3 rounded-xl text-sm bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-orange-500">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                    Tahun Survei <span class="text-rose-500">*</span>
                                </label>
                                <input type="number" name="survey_year" min="2015" max="2100" value="{{ old('survey_year', $response->survey_year) }}" required
                                    class="w-full h-10 px-3 rounded-xl text-sm bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-orange-500">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                    Periode / TA <span class="text-rose-500">*</span>
                                </label>
                                <select name="academic_year" required
                                    class="w-full h-10 px-3 rounded-xl text-sm bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-orange-500">
                                    @foreach ($taOptions as $taOpt)
                                        <option value="{{ $taOpt }}" @selected($selectedTa === $taOpt)>{{ $taOpt }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                Nomor HP
                            </label>
                            <input type="text" name="phone_number" value="{{ old('phone_number', $response->phone_number) }}" placeholder="08xxxxxxxxxx"
                                class="w-full h-10 px-3 rounded-xl text-sm bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-orange-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                Email
                            </label>
                            <input type="email" name="email" value="{{ old('email', $response->email) }}" placeholder="alumni@email.com"
                                class="w-full h-10 px-3 rounded-xl text-sm bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-orange-500">
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                    NIK <span class="text-[11px] font-normal text-slate-400">(16 digit)</span>
                                </label>
                                <input type="text" name="nik" maxlength="20" value="{{ old('nik', $response->nik) }}" placeholder="32xxxxxxxxxxxxxx"
                                    class="w-full h-10 px-3 rounded-xl text-sm bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-orange-500">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                    NPWP <span class="text-[11px] font-normal text-slate-400">(Opsional)</span>
                                </label>
                                <input type="text" name="npwp" maxlength="30" value="{{ old('npwp', $response->npwp) }}" placeholder="Nomor NPWP"
                                    class="w-full h-10 px-3 rounded-xl text-sm bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-orange-500">
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- KUESIONER UTAMA (PERTANYAAN 1 - 21) --}}
            <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm divide-y divide-slate-100 dark:divide-slate-800">

                {{-- 1. [F8] --}}
                <section id="pertanyaan-1" class="p-5 sm:p-6 space-y-3">
                    <label class="block text-sm font-semibold text-slate-900 dark:text-slate-100">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-orange-50 text-orange-700 dark:bg-orange-950/50 dark:text-orange-300 mr-1.5">1 · F8</span>
                        Jelaskan status Anda saat ini? <span class="text-rose-500">*</span>
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-2.5">
                        @foreach (\App\Models\TracerStudyResponse::F8_OPTIONS as $code => $label)
                            <label
                                :class="String(f8) === '{{ $code }}' ? 'border-orange-500 bg-orange-50/70 dark:bg-orange-950/30 ring-1 ring-orange-500' : 'border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800/60'"
                                class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition">
                                <input type="radio" name="f8" value="{{ $code }}" x-model="f8" required
                                    class="mt-0.5 text-orange-600 focus:ring-orange-500 border-slate-300 dark:border-slate-600">
                                <span class="text-xs sm:text-sm font-medium text-slate-800 dark:text-slate-100 leading-snug">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </section>

                {{-- 2-7. PEKERJAAN & WIRASWASTA (Kondisional F8 = 1 atau 3) --}}
                <div id="pertanyaan-pekerjaan" x-show="isWorking()" x-cloak class="divide-y divide-slate-100 dark:divide-slate-800">
                    {{-- 2. [F504, F502, F505] --}}
                    <section class="p-5 sm:p-6 space-y-4">
                        <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 mr-1.5">2 · F504 / F502 / F505</span>
                            <span x-text="String(f8) === '3' ? 'Apakah Anda memulai wiraswasta ≤ 6 bulan / termasuk berwiraswasta sebelum lulus?' : 'Apakah Anda telah mendapatkan pekerjaan ≤ 6 bulan / termasuk bekerja sebelum lulus?'">Apakah Anda telah mendapatkan pekerjaan ≤ 6 bulan / termasuk bekerja sebelum lulus?</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            @foreach (\App\Models\TracerStudyResponse::F504_OPTIONS as $code => $label)
                                <label class="flex items-center gap-2.5 p-3 rounded-xl border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800/60 cursor-pointer">
                                    <input type="radio" name="extra_answers[f504]" value="{{ $code }}"
                                        {{ (string) ($extra['f504'] ?? '') === (string) $code ? 'checked' : '' }}
                                        class="text-orange-600 focus:ring-orange-500 border-slate-300 dark:border-slate-600">
                                    <span class="text-xs sm:text-sm font-medium text-slate-700 dark:text-slate-200">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                    <span class="font-bold text-orange-600 dark:text-orange-400">[F502]</span>
                                    <span x-text="String(f8) === '3' ? 'Dalam berapa bulan setelah lulus Anda memulai wiraswasta?' : 'Dalam berapa bulan Anda mendapatkan pekerjaan?'">Dalam berapa bulan Anda mendapatkan pekerjaan?</span>
                                </label>
                                <div class="relative">
                                    <input type="number" name="f502" min="0" max="120" value="{{ old('f502', $response->f502) }}" placeholder="0"
                                        class="w-full h-10 pl-3 pr-16 rounded-xl text-sm bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-orange-500">
                                    <span class="absolute inset-y-0 right-3 flex items-center text-xs font-medium text-slate-400">Bulan</span>
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                    <span class="font-bold text-orange-600 dark:text-orange-400">[F505]</span> Berapa rata-rata pendapatan Anda per bulan? (take home pay)
                                </label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-3 flex items-center text-xs font-semibold text-slate-400">Rp</span>
                                    <input type="number" name="f505" min="0" step="50000" value="{{ old('f505', $response->f505) }}" placeholder="4500000"
                                        class="w-full h-10 pl-9 pr-3 rounded-xl text-sm bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-orange-500">
                                </div>
                            </div>
                        </div>
                    </section>

                    {{-- 3. [F5a1 / F5a2] --}}
                    <section class="p-5 sm:p-6 space-y-3">
                        <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 mr-1.5">3 · F5a1 / F5a2</span>
                            Dimana lokasi tempat Anda bekerja?
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">[F5a1] Provinsi</label>
                                <input type="text" name="f5a1" value="{{ old('f5a1', $response->f5a1) }}" placeholder="Contoh: Jawa Barat"
                                    class="w-full h-10 px-3 rounded-xl text-sm bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-orange-500">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">[F5a2] Kota / Kabupaten</label>
                                <input type="text" name="f5a2" value="{{ old('f5a2', $response->f5a2) }}" placeholder="Contoh: Kabupaten Subang"
                                    class="w-full h-10 px-3 rounded-xl text-sm bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-orange-500">
                            </div>
                        </div>
                    </section>

                    {{-- 4. [F1101] --}}
                    <section class="p-5 sm:p-6 space-y-3">
                        <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 mr-1.5">4 · F1101</span>
                            Apa jenis perusahaan/instansi/institusi tempat Anda bekerja sekarang?
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
                            @foreach (\App\Models\TracerStudyResponse::F1101_OPTIONS as $code => $label)
                                <label
                                    :class="String(f1101) === '{{ $code }}' ? 'border-orange-500 bg-orange-50/70 dark:bg-orange-950/30 ring-1 ring-orange-500' : 'border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800/60'"
                                    class="flex items-start gap-2.5 p-3 rounded-xl border cursor-pointer transition">
                                    <input type="radio" name="f1101" value="{{ $code }}" x-model="f1101"
                                        class="mt-0.5 text-orange-600 focus:ring-orange-500 border-slate-300 dark:border-slate-600">
                                    <span class="text-xs font-medium text-slate-700 dark:text-slate-200 leading-snug">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                        <div x-show="String(f1101) === '7'" x-cloak class="max-w-md">
                            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">[F1102] Tuliskan jenis perusahaan/instansi lainnya</label>
                            <input type="text" name="extra_answers[f1102]" value="{{ $extra['f1102'] ?? '' }}" placeholder="Sebutkan jenis instansi"
                                class="w-full h-10 px-3 rounded-xl text-sm bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-orange-500">
                        </div>
                    </section>

                    {{-- 5. [F5b] --}}
                    <section class="p-5 sm:p-6 space-y-3">
                        <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 mr-1.5">5 · F5b</span>
                            Apa nama perusahaan/kantor tempat Anda bekerja?
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Nama Perusahaan / Kantor</label>
                                <input type="text" name="company_name" value="{{ old('company_name', $response->company_name) }}" placeholder="Nama perusahaan / instansi"
                                    class="w-full h-10 px-3 rounded-xl text-sm bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-orange-500">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Jabatan / Posisi Saat Ini</label>
                                <input type="text" name="job_title" value="{{ old('job_title', $response->job_title) }}" placeholder="Contoh: System Analyst / Software Engineer"
                                    class="w-full h-10 px-3 rounded-xl text-sm bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-orange-500">
                            </div>
                        </div>
                    </section>

                    {{-- 6. [F5c] (Khusus Wiraswasta) --}}
                    <section x-show="String(f8) === '3'" x-cloak class="p-5 sm:p-6 space-y-3">
                        <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 mr-1.5">6 · F5c</span>
                            Bila berwiraswasta, apa posisi/jabatan Anda saat ini?
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
                            @foreach (\App\Models\TracerStudyResponse::F5C_OPTIONS as $code => $label)
                                <label class="flex items-center gap-2.5 p-3 rounded-xl border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800/60 cursor-pointer">
                                    <input type="radio" name="extra_answers[f5c]" value="{{ $code }}"
                                        {{ (string) ($extra['f5c'] ?? '') === (string) $code ? 'checked' : '' }}
                                        class="text-orange-600 focus:ring-orange-500 border-slate-300 dark:border-slate-600">
                                    <span class="text-xs sm:text-sm font-medium text-slate-700 dark:text-slate-200">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </section>

                    {{-- 7. [F5d] --}}
                    <section class="p-5 sm:p-6 space-y-3">
                        <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 mr-1.5">7 · F5d</span>
                            Apa tingkat tempat kerja Anda?
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                            @foreach (\App\Models\TracerStudyResponse::F5D_OPTIONS as $code => $label)
                                <label class="flex items-start gap-2.5 p-3 rounded-xl border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800/60 cursor-pointer">
                                    <input type="radio" name="extra_answers[f5d]" value="{{ $code }}"
                                        {{ (string) ($extra['f5d'] ?? '') === (string) $code ? 'checked' : '' }}
                                        class="mt-0.5 text-orange-600 focus:ring-orange-500 border-slate-300 dark:border-slate-600">
                                    <span class="text-xs font-medium text-slate-700 dark:text-slate-200 leading-snug">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </section>
                </div>

                {{-- 8. [F18a-F18d] STUDI LANJUT (Kondisional F8 = 4) --}}
                <section id="pertanyaan-8" x-show="String(f8) === '4'" x-cloak class="p-5 sm:p-6 space-y-4">
                    <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-blue-50 text-blue-700 dark:bg-blue-950/50 dark:text-blue-300 mr-1.5">8 · F18a–F18d</span>
                        Pertanyaan studi lanjut:
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">[F18a] Sumber biaya</label>
                            <div class="grid grid-cols-2 gap-2.5">
                                @foreach (\App\Models\TracerStudyResponse::F18A_OPTIONS as $code => $label)
                                    <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800/60 cursor-pointer">
                                        <input type="radio" name="extra_answers[f18a]" value="{{ $code }}"
                                            {{ (string) ($extra['f18a'] ?? '') === (string) $code ? 'checked' : '' }}
                                            class="text-orange-600 focus:ring-orange-500 border-slate-300 dark:border-slate-600">
                                        <span class="text-xs font-medium text-slate-700 dark:text-slate-200">{{ $label }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">[F18d] Tanggal Masuk</label>
                            <input type="date" name="extra_answers[f18d]" value="{{ $extra['f18d'] ?? '' }}"
                                class="w-full h-10 px-3 rounded-xl text-sm bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-orange-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">[F18b] Perguruan Tinggi</label>
                            <input type="text" name="extra_answers[f18b]" value="{{ $extra['f18b'] ?? '' }}" placeholder="Nama Perguruan Tinggi tujuan"
                                class="w-full h-10 px-3 rounded-xl text-sm bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-orange-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">[F18c] Program Studi</label>
                            <input type="text" name="extra_answers[f18c]" value="{{ $extra['f18c'] ?? '' }}" placeholder="Nama Program Studi (S2/Profesi)"
                                class="w-full h-10 px-3 rounded-xl text-sm bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-orange-500">
                        </div>
                    </div>
                </section>

                {{-- 9. [F1201] --}}
                <section id="pertanyaan-9" class="p-5 sm:p-6 space-y-3">
                    <label class="block text-sm font-semibold text-slate-900 dark:text-slate-100">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 mr-1.5">9 · F1201</span>
                        Sebutkan sumber dana dalam pembiayaan kuliah? <span class="text-xs font-normal text-slate-400">(bukan ketika Studi Lanjut)</span>
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
                        @foreach (\App\Models\TracerStudyResponse::F1201_OPTIONS as $code => $label)
                            <label
                                :class="String(f1201) === '{{ $code }}' ? 'border-orange-500 bg-orange-50/70 dark:bg-orange-950/30 ring-1 ring-orange-500' : 'border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800/60'"
                                class="flex items-start gap-2.5 p-3 rounded-xl border cursor-pointer transition">
                                <input type="radio" name="extra_answers[f1201]" value="{{ $code }}" x-model="f1201"
                                    class="mt-0.5 text-orange-600 focus:ring-orange-500 border-slate-300 dark:border-slate-600">
                                <span class="text-xs font-medium text-slate-700 dark:text-slate-200 leading-snug">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    <div x-show="String(f1201) === '7'" x-cloak class="max-w-md">
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">[F1202] Tuliskan sumber dana pembiayaan lainnya</label>
                        <input type="text" name="extra_answers[f1202]" value="{{ $extra['f1202'] ?? '' }}" placeholder="Sebutkan sumber biaya kuliah lainnya"
                            class="w-full h-10 px-3 rounded-xl text-sm bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-orange-500">
                    </div>
                </section>

                {{-- 10 & 11. [F14 & F15] (Kondisional F8 = 1 atau 3) --}}
                <div x-show="isWorking()" x-cloak class="divide-y divide-slate-100 dark:divide-slate-800">
                    {{-- 10. [F14] --}}
                    <section class="p-5 sm:p-6 space-y-3">
                        <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 mr-1.5">10 · F14</span>
                            Seberapa erat hubungan bidang studi dengan pekerjaan Anda?
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-5 gap-2.5">
                            @foreach (\App\Models\TracerStudyResponse::F14_OPTIONS as $code => $label)
                                <label class="flex items-center gap-2.5 p-3 rounded-xl border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800/60 cursor-pointer">
                                    <input type="radio" name="f14" value="{{ $code }}"
                                        {{ (string) old('f14', $response->f14) === (string) $code ? 'checked' : '' }}
                                        class="text-orange-600 focus:ring-orange-500 border-slate-300 dark:border-slate-600">
                                    <span class="text-xs font-medium text-slate-700 dark:text-slate-200">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </section>

                    {{-- 11. [F15] --}}
                    <section class="p-5 sm:p-6 space-y-3">
                        <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 mr-1.5">11 · F15</span>
                            Tingkat pendidikan apa yang paling tepat/sesuai untuk pekerjaan Anda saat ini?
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
                            @foreach (\App\Models\TracerStudyResponse::F15_OPTIONS as $code => $label)
                                <label class="flex items-center gap-2.5 p-3 rounded-xl border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800/60 cursor-pointer">
                                    <input type="radio" name="f15" value="{{ $code }}"
                                        {{ (string) old('f15', $response->f15) === (string) $code ? 'checked' : '' }}
                                        class="text-orange-600 focus:ring-orange-500 border-slate-300 dark:border-slate-600">
                                    <span class="text-xs font-medium text-slate-700 dark:text-slate-200">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </section>
                </div>

                {{-- 12. [F1761 - F1774] --}}
                <section id="pertanyaan-12" class="p-5 sm:p-6 space-y-4">
                    <div class="space-y-1">
                        <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 mr-1.5">12 · F1761–F1774</span>
                            Pada saat lulus, pada tingkat mana kompetensi di bawah ini Anda kuasai? (A) &amp; Pada saat ini, pada tingkat mana kompetensi di bawah ini diperlukan dalam pekerjaan? (B)
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Skala: <span class="font-semibold">1 = Sangat Rendah</span>, 2 = Rendah, 3 = Cukup, 4 = Tinggi, <span class="font-semibold">5 = Sangat Tinggi</span>.
                        </p>
                    </div>

                    <div class="rounded-xl border border-slate-200 dark:border-slate-800 divide-y divide-slate-100 dark:divide-slate-800 overflow-hidden">
                        <div class="hidden lg:grid lg:grid-cols-12 gap-4 px-4 py-2.5 bg-slate-50/70 dark:bg-slate-800/50 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <div class="lg:col-span-4">Aspek Kompetensi</div>
                            <div class="lg:col-span-4">(A) Dikuasai Saat Lulus</div>
                            <div class="lg:col-span-4">(B) Diperlukan dalam Pekerjaan</div>
                        </div>
                        @foreach (\App\Models\TracerStudyResponse::F17_COMPETENCIES as $key => $meta)
                            @php
                                $lulusVal = (string) ($competencyValues[$key] ?? ($extra[$meta['lulus_code']] ?? ''));
                                $kerjaVal = (string) ($extra[$meta['kerja_code']] ?? '');
                            @endphp
                            <div class="p-4 grid grid-cols-1 lg:grid-cols-12 gap-4 items-center">
                                <div class="lg:col-span-4">
                                    <div class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ $meta['label'] }}</div>
                                    <div class="text-[11px] text-slate-400 dark:text-slate-500 mt-0.5">
                                        {{ strtoupper($meta['lulus_code']) }} &amp; {{ strtoupper($meta['kerja_code']) }}
                                    </div>
                                </div>

                                <div class="lg:col-span-4">
                                    <div class="lg:hidden text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1.5">
                                        (A) Dikuasai Saat Lulus ({{ strtoupper($meta['lulus_code']) }})
                                    </div>
                                    <div class="grid grid-cols-5 gap-1.5">
                                        @for ($score = 1; $score <= 5; $score++)
                                            <label class="cursor-pointer">
                                                <input type="radio" name="competencies[{{ $key }}]" value="{{ $score }}"
                                                    {{ $lulusVal === (string) $score ? 'checked' : '' }}
                                                    class="peer sr-only">
                                                <span class="flex items-center justify-center h-9 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-600 dark:text-slate-300 bg-white dark:bg-slate-900 peer-checked:bg-orange-600 peer-checked:text-white peer-checked:border-orange-600 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                                                    {{ $score }}
                                                </span>
                                            </label>
                                        @endfor
                                    </div>
                                </div>

                                <div class="lg:col-span-4">
                                    <div class="lg:hidden text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1.5">
                                        (B) Diperlukan dalam Pekerjaan ({{ strtoupper($meta['kerja_code']) }})
                                    </div>
                                    <div class="grid grid-cols-5 gap-1.5">
                                        @for ($score = 1; $score <= 5; $score++)
                                            <label class="cursor-pointer">
                                                <input type="radio" name="extra_answers[{{ $meta['kerja_code'] }}]" value="{{ $score }}"
                                                    {{ $kerjaVal === (string) $score ? 'checked' : '' }}
                                                    class="peer sr-only">
                                                <span class="flex items-center justify-center h-9 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-600 dark:text-slate-300 bg-white dark:bg-slate-900 peer-checked:bg-slate-800 dark:peer-checked:bg-orange-500 peer-checked:text-white peer-checked:border-slate-800 dark:peer-checked:border-orange-500 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                                                    {{ $score }}
                                                </span>
                                            </label>
                                        @endfor
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>

                {{-- 13. [F21 - F27] --}}
                <section id="pertanyaan-13" class="p-5 sm:p-6 space-y-4">
                    <div class="space-y-1">
                        <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 mr-1.5">13 · F21–F27</span>
                            Menurut Anda seberapa besar penekanan pada metode pembelajaran di bawah ini dilaksanakan di program studi Anda?
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-200 dark:border-slate-800 divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach (\App\Models\TracerStudyResponse::F2_LEARNING_METHODS as $code => $label)
                            @php $methodVal = (string) ($extra[$code] ?? ''); @endphp
                            <div class="p-4 grid grid-cols-1 lg:grid-cols-12 items-center gap-3">
                                <div class="lg:col-span-4 flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300 uppercase">{{ $code }}</span>
                                    <span class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ $label }}</span>
                                </div>
                                <div class="lg:col-span-8 grid grid-cols-2 sm:grid-cols-5 gap-2">
                                    @foreach (\App\Models\TracerStudyResponse::F2_SCALE_OPTIONS as $score => $scaleLabel)
                                        <label class="cursor-pointer">
                                            <input type="radio" name="extra_answers[{{ $code }}]" value="{{ $score }}"
                                                {{ $methodVal === (string) $score ? 'checked' : '' }}
                                                class="peer sr-only">
                                            <span class="flex items-center justify-center text-center h-9 px-2 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-600 dark:text-slate-300 bg-white dark:bg-slate-900 peer-checked:bg-orange-600 peer-checked:text-white peer-checked:border-orange-600 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                                                {{ $scaleLabel }}
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>

                {{-- 14. [F301] --}}
                <section id="pertanyaan-14" class="p-5 sm:p-6 space-y-3">
                    <label class="block text-sm font-semibold text-slate-900 dark:text-slate-100">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 mr-1.5">14 · F301</span>
                        Kapan Anda mulai mencari pekerjaan? <span class="text-xs font-normal text-slate-400">Mohon pekerjaan sambilan tidak dimasukkan.</span>
                    </label>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-2.5">
                        @foreach (\App\Models\TracerStudyResponse::F301_OPTIONS as $code => $label)
                            <label
                                :class="String(f301) === '{{ $code }}' ? 'border-orange-500 bg-orange-50/70 dark:bg-orange-950/30 ring-1 ring-orange-500' : 'border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800/60'"
                                class="flex items-start gap-2.5 p-3 rounded-xl border cursor-pointer transition">
                                <input type="radio" name="extra_answers[f301]" value="{{ $code }}" x-model="f301"
                                    class="mt-0.5 text-orange-600 focus:ring-orange-500 border-slate-300 dark:border-slate-600">
                                <span class="text-xs font-medium text-slate-700 dark:text-slate-200 leading-snug">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    <div x-show="String(f301) === '1'" x-cloak class="max-w-xs">
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">[F302] Kira-kira berapa bulan sebelum lulus?</label>
                        <input type="number" min="0" max="60" name="extra_answers[f302]" value="{{ $extra['f302'] ?? '' }}" placeholder="Jumlah bulan"
                            class="w-full h-10 px-3 rounded-xl text-sm bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-orange-500">
                    </div>
                    <div x-show="String(f301) === '2'" x-cloak class="max-w-xs">
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">[F303] Kira-kira berapa bulan sesudah lulus?</label>
                        <input type="number" min="0" max="60" name="extra_answers[f303]" value="{{ $extra['f303'] ?? '' }}" placeholder="Jumlah bulan"
                            class="w-full h-10 px-3 rounded-xl text-sm bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-orange-500">
                    </div>
                </section>

                {{-- 15. [F401 - F415] --}}
                <section id="pertanyaan-15" class="p-5 sm:p-6 space-y-3">
                    <label class="block text-sm font-semibold text-slate-900 dark:text-slate-100">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 mr-1.5">15 · F401–F415</span>
                        Bagaimana Anda mencari pekerjaan tersebut? <span class="text-xs font-normal text-slate-400">Jawaban bisa lebih dari satu.</span>
                    </label>
                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-2">
                        @foreach (\App\Models\TracerStudyResponse::F4_JOB_SEARCH_METHODS as $code => $label)
                            <label class="flex items-start gap-2.5 p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800/60 cursor-pointer transition">
                                <input type="checkbox" name="extra_answers[{{ $code }}]" value="1"
                                    @if ($code === 'f415') x-model="f415" @endif
                                    {{ ! empty($extra[$code]) ? 'checked' : '' }}
                                    class="mt-0.5 rounded text-orange-600 focus:ring-orange-500 border-slate-300 dark:border-slate-600">
                                <span class="text-xs text-slate-700 dark:text-slate-200 leading-snug">
                                    <span class="font-semibold text-slate-500 dark:text-slate-400 uppercase mr-1">[{{ $code }}]</span>{{ $label }}
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <div x-show="f415" x-cloak class="max-w-md">
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">[F416] Sebutkan cara mencari pekerjaan lainnya</label>
                        <input type="text" name="extra_answers[f416]" value="{{ $extra['f416'] ?? '' }}" placeholder="Tuliskan cara mencari kerja lainnya"
                            class="w-full h-10 px-3 rounded-xl text-sm bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-orange-500">
                    </div>
                </section>

                {{-- 16, 17, 18. [F6, F7, F7a] --}}
                <section id="pertanyaan-16" class="p-5 sm:p-6 space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="flex flex-col justify-between gap-2">
                            <label class="block text-xs font-semibold text-slate-800 dark:text-slate-100">
                                <span class="font-bold text-orange-600 dark:text-orange-400">16 · [F6]</span> Berapa perusahaan/instansi/institusi yang sudah Anda lamar (lewat surat atau e-mail) sebelum Anda memeroleh pekerjaan pertama?
                            </label>
                            <div class="relative">
                                <input type="number" min="0" name="extra_answers[f6]" value="{{ $extra['f6'] ?? '' }}" placeholder="0"
                                    class="w-full h-10 pl-3 pr-24 rounded-xl text-sm bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-orange-500">
                                <span class="absolute inset-y-0 right-3 flex items-center text-xs font-medium text-slate-400">Perusahaan</span>
                            </div>
                        </div>
                        <div class="flex flex-col justify-between gap-2">
                            <label class="block text-xs font-semibold text-slate-800 dark:text-slate-100">
                                <span class="font-bold text-orange-600 dark:text-orange-400">17 · [F7]</span> Berapa banyak perusahaan/instansi/institusi yang merespons lamaran Anda?
                            </label>
                            <div class="relative">
                                <input type="number" min="0" name="extra_answers[f7]" value="{{ $extra['f7'] ?? '' }}" placeholder="0"
                                    class="w-full h-10 pl-3 pr-24 rounded-xl text-sm bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-orange-500">
                                <span class="absolute inset-y-0 right-3 flex items-center text-xs font-medium text-slate-400">Perusahaan</span>
                            </div>
                        </div>
                        <div class="flex flex-col justify-between gap-2">
                            <label class="block text-xs font-semibold text-slate-800 dark:text-slate-100">
                                <span class="font-bold text-orange-600 dark:text-orange-400">18 · [F7a]</span> Berapa banyak perusahaan/instansi/institusi yang mengundang Anda untuk wawancara?
                            </label>
                            <div class="relative">
                                <input type="number" min="0" name="extra_answers[f7a]" value="{{ $extra['f7a'] ?? '' }}" placeholder="0"
                                    class="w-full h-10 pl-3 pr-24 rounded-xl text-sm bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-orange-500">
                                <span class="absolute inset-y-0 right-3 flex items-center text-xs font-medium text-slate-400">Perusahaan</span>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- 19. [F901 - F905] --}}
                <section id="pertanyaan-19" class="p-5 sm:p-6 space-y-3">
                    <label class="block text-sm font-semibold text-slate-900 dark:text-slate-100">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 mr-1.5">19 · F901–F905</span>
                        Bagaimana Anda menggambarkan situasi Anda saat ini? <span class="text-xs font-normal text-slate-400">Jawaban bisa lebih dari satu.</span>
                    </label>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                        @foreach (\App\Models\TracerStudyResponse::F9_SITUATION_OPTIONS as $code => $label)
                            <label class="flex items-start gap-2.5 p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800/60 cursor-pointer transition">
                                <input type="checkbox" name="extra_answers[{{ $code }}]" value="1"
                                    @if ($code === 'f905') x-model="f905" @endif
                                    {{ ! empty($extra[$code]) ? 'checked' : '' }}
                                    class="mt-0.5 rounded text-orange-600 focus:ring-orange-500 border-slate-300 dark:border-slate-600">
                                <span class="text-xs text-slate-700 dark:text-slate-200 leading-snug">
                                    <span class="font-semibold text-slate-500 dark:text-slate-400 uppercase mr-1">[{{ $code }}]</span>{{ $label }}
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <div x-show="f905" x-cloak class="max-w-md">
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">[F906] Tuliskan situasi Anda lainnya</label>
                        <input type="text" name="extra_answers[f906]" value="{{ $extra['f906'] ?? '' }}" placeholder="Tuliskan situasi saat ini"
                            class="w-full h-10 px-3 rounded-xl text-sm bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-orange-500">
                    </div>
                </section>

                {{-- 20. [F1001] --}}
                <section id="pertanyaan-20" class="p-5 sm:p-6 space-y-3">
                    <label class="block text-sm font-semibold text-slate-900 dark:text-slate-100">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 mr-1.5">20 · F1001</span>
                        Apakah Anda aktif mencari pekerjaan dalam 4 minggu terakhir? <span class="text-xs font-normal text-slate-400">Pilihlah satu jawaban.</span>
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        @foreach (\App\Models\TracerStudyResponse::F1001_OPTIONS as $code => $label)
                            <label
                                :class="String(f1001) === '{{ $code }}' ? 'border-orange-500 bg-orange-50/70 dark:bg-orange-950/30 ring-1 ring-orange-500' : 'border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800/60'"
                                class="flex items-start gap-2.5 p-3 rounded-xl border cursor-pointer transition">
                                <input type="radio" name="extra_answers[f1001]" value="{{ $code }}" x-model="f1001"
                                    class="mt-0.5 text-orange-600 focus:ring-orange-500 border-slate-300 dark:border-slate-600">
                                <span class="text-xs font-medium text-slate-700 dark:text-slate-200 leading-snug">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    <div x-show="String(f1001) === '5'" x-cloak class="max-w-md">
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">[F1002] Keterangan lainnya</label>
                        <input type="text" name="extra_answers[f1002]" value="{{ $extra['f1002'] ?? '' }}" placeholder="Tuliskan keterangan lainnya"
                            class="w-full h-10 px-3 rounded-xl text-sm bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-orange-500">
                    </div>
                </section>

                {{-- 21. [F1601 - F1613] --}}
                <section id="pertanyaan-21" class="p-5 sm:p-6 space-y-3">
                    <label class="block text-sm font-semibold text-slate-900 dark:text-slate-100">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 mr-1.5">21 · F1601–F1613</span>
                        Jika menurut Anda pekerjaan Anda saat ini tidak sesuai dengan pendidikan Anda, mengapa Anda mengambilnya? <span class="text-xs font-normal text-slate-400">Jawaban bisa lebih dari satu.</span>
                    </label>
                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-2">
                        @foreach (\App\Models\TracerStudyResponse::F16_MISMATCH_REASONS as $code => $label)
                            <label class="flex items-start gap-2.5 p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800/60 cursor-pointer transition">
                                <input type="checkbox" name="extra_answers[{{ $code }}]" value="1"
                                    @if ($code === 'f1613') x-model="f1613" @endif
                                    {{ ! empty($extra[$code]) ? 'checked' : '' }}
                                    class="mt-0.5 rounded text-orange-600 focus:ring-orange-500 border-slate-300 dark:border-slate-600">
                                <span class="text-xs text-slate-700 dark:text-slate-200 leading-snug">
                                    <span class="font-semibold text-slate-500 dark:text-slate-400 uppercase mr-1">[{{ $code }}]</span>{{ $label }}
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <div x-show="f1613" x-cloak class="max-w-md">
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">[F1614] Tuliskan alasan lainnya</label>
                        <input type="text" name="extra_answers[f1614]" value="{{ $extra['f1614'] ?? '' }}" placeholder="Tuliskan alasan lainnya"
                            class="w-full h-10 px-3 rounded-xl text-sm bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-orange-500">
                    </div>
                </section>
            </div>

            {{-- SARAN & SUBMIT --}}
            <section class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40">
                    <h2 class="text-sm sm:text-base font-bold text-slate-900 dark:text-slate-100">Saran &amp; Masukan untuk Program Studi</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Masukan konstruktif untuk pengembangan kurikulum dan layanan fakultas</p>
                </div>

                <div class="p-5 sm:p-6 space-y-5">
                    <textarea name="suggestions" rows="4" placeholder="Tuliskan saran atau masukan bagi Program Studi Sistem Informasi..."
                        class="w-full p-3.5 rounded-xl text-sm bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-orange-500">{{ old('suggestions', $response->suggestions) }}</textarea>

                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-2">
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Data akan tersimpan dan otomatis disinkronkan ke profil alumni Anda.
                        </p>
                        <button type="submit"
                            class="inline-flex items-center justify-center gap-2 h-11 px-6 rounded-xl text-sm font-semibold bg-orange-600 hover:bg-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 text-white shadow-sm transition">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            <span>{{ $isAdminEdit ? 'Simpan Perubahan Tracer Study' : 'Simpan Kuesioner Tracer Study' }}</span>
                        </button>
                    </div>
                </div>
            </section>
        </form>
    </div>
</x-app-layout>

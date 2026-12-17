<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kuesioner Publik Tracer Study - Fasilkom UNSUB</title>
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
<body class="bg-slate-50 text-slate-800 min-h-screen py-6 sm:py-8 px-4 sm:px-6 lg:px-8">
    @php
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

    <script>
        window.publicTracerForm = function () {
            return {
                f8: @js($initialF8),
                f1201: @js($initialF1201),
                f1101: @js($initialF1101),
                f301: @js($initialF301),
                f1001: @js($initialF1001),
                f415: @js($hasF415),
                f905: @js($hasF905),
                f1613: @js($hasF1613),
                lookupNim: @js((string) old('nim', '')),
                formName: @js((string) old('name', '')),
                formProdi: @js((string) old('study_program', 'Sistem Informasi')),
                formGradYear: @js((string) old('graduation_year', '')),
                lookupLoading: false,
                lookupError: '',
                lookupResult: null,
                showForm: @js($errors->any() || old('nim') !== null),
                async checkNim() {
                    const cleaned = (this.lookupNim || '').replace(/\s+/g, '').toUpperCase();
                    this.lookupError = '';
                    if (cleaned.length < 4) {
                        this.lookupError = 'Masukkan NPM / NIM yang valid (minimal 4 karakter).';
                        return;
                    }
                    this.lookupNim = cleaned;
                    this.lookupLoading = true;
                    try {
                        const url = @js(route('tracer-study.public.lookup')) + '?nim=' + encodeURIComponent(cleaned);
                        const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                        const data = await res.json();
                        if (!res.ok) {
                            this.lookupError = data.message || 'Gagal memeriksa NPM.';
                            return;
                        }
                        this.lookupResult = data;
                        this.lookupNim = data.nim || cleaned;
                        if (data.name) this.formName = data.name;
                        if (data.study_program) this.formProdi = data.study_program;
                        if (data.graduation_year) this.formGradYear = String(data.graduation_year);
                        if (data.answers) {
                            this.applyAnswerState(data.answers);
                            this.$nextTick(() => this.prefillAnswers(data.answers));
                        } else {
                            this.$nextTick(() => this.resetAnswers());
                        }
                        this.showForm = data.status !== 'already_filled';
                    } catch (e) {
                        this.lookupError = 'Terjadi gangguan jaringan saat memeriksa NPM. Silakan coba lagi.';
                    } finally {
                        this.lookupLoading = false;
                    }
                },
                isWorking() { return ['1', '3'].includes(String(this.f8)); },
                applyAnswerState(answers) {
                    const extra = answers.extra_answers || {};
                    this.f8 = String(answers.f8 ?? '1');
                    this.f1101 = String(answers.f1101 ?? '');
                    this.f1201 = String(extra.f1201 ?? '');
                    this.f301 = String(extra.f301 ?? '');
                    this.f1001 = String(extra.f1001 ?? '');
                    this.f415 = Boolean(extra.f415);
                    this.f905 = Boolean(extra.f905);
                    this.f1613 = Boolean(extra.f1613);
                },
                resetAnswers() {
                    const form = this.$refs.tracerForm;
                    if (!form) return;
                    this.f8 = '1';
                    this.f1101 = '';
                    this.f1201 = '';
                    this.f301 = '';
                    this.f1001 = '';
                    this.f415 = false;
                    this.f905 = false;
                    this.f1613 = false;
                    form.querySelectorAll('input[name^="competencies["], input[name^="extra_answers["], input[name="f1101"], input[name="f14"], input[name="f15"]').forEach((el) => {
                        if (el.type === 'radio' || el.type === 'checkbox') {
                            el.checked = false;
                        } else {
                            el.value = '';
                        }
                    });
                    ['f502', 'f505', 'f5a1', 'f5a2', 'company_name', 'job_title', 'suggestions'].forEach((name) => {
                        const el = form.querySelector(`[name="${name}"]`);
                        if (el) el.value = '';
                    });
                },
                prefillAnswers(answers) {
                    const form = this.$refs.tracerForm;
                    if (!form || !answers) return;
                    this.resetAnswers();
                    this.applyAnswerState(answers);

                    const setScalar = (name, val) => {
                        if (val === null || val === undefined || val === '') return;
                        const els = form.querySelectorAll(`[name="${name}"]`);
                        els.forEach((el) => {
                            if (el.type === 'radio') {
                                el.checked = String(el.value) === String(val);
                            } else if (el.type === 'checkbox') {
                                el.checked = Boolean(val);
                            } else {
                                el.value = String(val);
                            }
                        });
                    };

                    ['survey_year', 'academic_year', 'f8', 'f502', 'f5a1', 'f5a2', 'f1101', 'company_name', 'job_title', 'f14', 'f15', 'suggestions'].forEach((field) => {
                        setScalar(field, answers[field]);
                    });

                    const competencies = answers.competencies || {};
                    Object.entries(competencies).forEach(([key, val]) => {
                        setScalar(`competencies[${key}]`, val);
                    });

                    const extra = answers.extra_answers || {};
                    Object.entries(extra).forEach(([code, val]) => {
                        setScalar(`extra_answers[${code}]`, val);
                    });
                }
            };
        };
    </script>

    <div
        class="max-w-6xl mx-auto space-y-6"
        x-data="publicTracerForm()"
    >
        {{-- Header Card --}}
        <section class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-sm flex flex-col sm:flex-row sm:items-center gap-4">
            <img src="{{ asset('logo_unsub.png') }}" alt="Logo UNSUB" class="w-12 h-12 object-contain shrink-0">
            <div class="space-y-1.5 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-orange-50 text-orange-700 border border-orange-200">
                        Formulir Publik Alumni (Semua Angkatan)
                    </span>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                        Standar Kemdiktisaintek (IKU 1)
                    </span>
                    @if($activePeriod ?? null)
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
                            Periode: {{ $activePeriod->name }}
                        </span>
                    @endif
                </div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">
                    Kuesioner Tracer Study Alumni — Fakultas Ilmu Komputer
                </h1>
                <p class="text-xs sm:text-sm text-slate-500">
                    Diperuntukkan bagi seluruh alumni Program Studi Sistem Informasi Universitas Subang (termasuk angkatan sebelum tahun 2020) tanpa perlu login ke SIBIMA.
                </p>
            </div>
        </section>

        @if(session('success'))
            <div class="rounded-2xl bg-emerald-50 border border-emerald-200 p-4 flex items-start gap-3">
                <svg class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <div class="text-sm text-emerald-800 font-medium">{{ session('success') }}</div>
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-2xl bg-rose-50 border border-rose-200 p-4 space-y-1">
                <div class="flex items-center gap-2 text-sm font-semibold text-rose-800">
                    <svg class="w-5 h-5 text-rose-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Periksa kembali isian formulir berikut:</span>
                </div>
                <ul class="list-disc pl-7 text-xs text-rose-700 space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Langkah 1: Cek NPM / NIM (Anti-Duplikasi) --}}
        <section class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm sm:text-base font-bold text-slate-900">Langkah 1: Cek Data Alumni dengan NPM / NIM</h2>
                    <p class="text-xs text-slate-500">Masukkan NPM Anda terlebih dahulu untuk mengecek apakah data sudah tercatat atau mengisi identitas secara otomatis.</p>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                <div class="relative flex-1">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input type="text" x-model="lookupNim" @keydown.enter.prevent="checkNim()" placeholder="Masukkan NPM / NIM Anda (contoh: D1A180001)"
                           class="w-full h-11 pl-10 pr-4 rounded-xl text-sm font-mono uppercase bg-white border border-slate-200 text-slate-800 focus:border-orange-500 focus:ring-orange-500">
                </div>
                <button type="button" @click="checkNim()" :disabled="lookupLoading"
                        class="h-11 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 disabled:opacity-60 text-white text-xs sm:text-sm font-semibold shadow-sm inline-flex items-center justify-center gap-2 cursor-pointer transition shrink-0">
                    <svg x-show="lookupLoading" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                    <span x-text="lookupLoading ? 'Mencari...' : 'Cari Data NPM'"></span>
                </button>
            </div>

            <div x-show="lookupError" x-cloak class="rounded-xl bg-rose-50 border border-rose-200 px-3.5 py-2.5 text-xs font-medium text-rose-700" x-text="lookupError"></div>

            {{-- Status: Sudah Mengisi --}}
            <template x-if="lookupResult && lookupResult.status === 'already_filled'">
                <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="space-y-1 text-xs text-emerald-900">
                        <div class="font-bold text-sm">Data Tracer Study Sudah Tercatat</div>
                        <p>
                            Atas nama <strong x-text="lookupResult.name"></strong> (NIM <span class="font-mono font-semibold" x-text="lookupResult.nim"></span>)
                            sudah mengisi untuk tahun survei <strong x-text="lookupResult.existing_meta?.survey_year"></strong><template x-if="lookupResult.existing_meta?.academic_year"><span> (TA <strong x-text="lookupResult.existing_meta.academic_year"></strong>)</span></template>.
                        </p>
                        <p class="text-[11px] text-emerald-700">
                            Status: <strong x-text="lookupResult.existing_meta?.status_label"></strong>
                            &middot; Jawaban Utama: <strong x-text="lookupResult.existing_meta?.f8_label"></strong>
                            <template x-if="lookupResult.existing_meta?.updated_at">
                                <span>&middot; Diperbarui: <span x-text="lookupResult.existing_meta.updated_at"></span></span>
                            </template>
                        </p>
                    </div>
                    <button type="button" @click="showForm = true"
                            class="h-9 px-4 rounded-xl bg-white hover:bg-emerald-100 text-emerald-800 border border-emerald-300 text-xs font-semibold cursor-pointer transition shrink-0">
                        Perbarui Data Saya
                    </button>
                </div>
            </template>

            {{-- Status: Alumni Ditemukan --}}
            <template x-if="lookupResult && lookupResult.status === 'found_alumni'">
                <div class="rounded-xl bg-blue-50 border border-blue-200 p-3.5 text-xs text-blue-900 space-y-1">
                    <div class="font-bold">Data Alumni Ditemukan — Identitas Diisi Otomatis</div>
                    <p>
                        Selamat datang, <strong x-text="lookupResult.name"></strong>
                        (<span x-text="lookupResult.study_program"></span><template x-if="lookupResult.graduation_year"><span>, Lulus <span x-text="lookupResult.graduation_year"></span></span></template>).
                        Silakan lengkapi kontak aktif dan kuesioner di bawah.
                    </p>
                </div>
            </template>

            {{-- Status: Belum Terdaftar --}}
            <template x-if="lookupResult && lookupResult.status === 'not_found'">
                <div class="rounded-xl bg-amber-50 border border-amber-200 p-3.5 text-xs text-amber-900 space-y-1">
                    <div class="font-bold">NPM Belum Terdaftar di Database Alumni</div>
                    <p>
                        NPM <span class="font-mono font-semibold" x-text="lookupResult.nim"></span> belum tercatat (kemungkinan alumni angkatan lama).
                        Silakan lengkapi formulir di bawah — data Anda akan otomatis masuk ke Rekap Tracer Study &amp; Direktori Alumni.
                    </p>
                </div>
            </template>
        </section>

        <form x-ref="tracerForm" x-show="showForm" x-cloak action="{{ route('tracer-study.public.submit') }}" method="POST" class="space-y-6">
            @csrf

            {{-- IDENTITAS ALUMNI --}}
            <section class="rounded-2xl bg-white border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 bg-slate-50/70">
                    <h2 class="text-sm sm:text-base font-bold text-slate-900">Identitas Mahasiswa / Alumni</h2>
                    <p class="text-xs text-slate-500">Lengkapi NIM, Tahun Lulus, dan kontak aktif Anda</p>
                </div>

                <div class="p-5 sm:p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">NIM <span class="text-rose-500">*</span></label>
                        <input type="text" name="nim" x-model="lookupNim" required placeholder="Contoh: D1A180001"
                            class="w-full h-10 px-3 rounded-xl text-sm font-mono uppercase bg-white border border-slate-200 text-slate-800 focus:border-orange-500 focus:ring-orange-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Lengkap <span class="text-rose-500">*</span></label>
                        <input type="text" name="name" x-model="formName" required placeholder="Nama lengkap sesuai ijazah"
                            class="w-full h-10 px-3 rounded-xl text-sm bg-white border border-slate-200 text-slate-800 focus:border-orange-500 focus:ring-orange-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Program Studi</label>
                        <input type="text" name="study_program" x-model="formProdi"
                            class="w-full h-10 px-3 rounded-xl text-sm bg-white border border-slate-200 text-slate-800 focus:border-orange-500 focus:ring-orange-500">
                    </div>
                    @php
                        $taOptions = $academicYearOptions ?? \App\Models\TracerStudyResponse::academicYearOptions();
                        $selectedTa = old('academic_year', $response->academic_year ?: ($defaultAcademicYear ?? \App\Models\TracerStudyResponse::defaultAcademicYear($activePeriod ?? null)));
                    @endphp
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tahun Lulus <span class="text-rose-500">*</span></label>
                            <input type="number" name="graduation_year" min="1990" max="2100" x-model="formGradYear" required placeholder="2019"
                                class="w-full h-10 px-3 rounded-xl text-sm bg-white border border-slate-200 text-slate-800 focus:border-orange-500 focus:ring-orange-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tahun Survei <span class="text-rose-500">*</span></label>
                            <input type="number" name="survey_year" min="2015" max="2100" value="{{ old('survey_year', date('Y')) }}" required
                                class="w-full h-10 px-3 rounded-xl text-sm bg-white border border-slate-200 text-slate-800 focus:border-orange-500 focus:ring-orange-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Periode / TA <span class="text-rose-500">*</span></label>
                            <select name="academic_year" required
                                class="w-full h-10 px-3 rounded-xl text-sm bg-white border border-slate-200 text-slate-800 focus:border-orange-500 focus:ring-orange-500">
                                @foreach ($taOptions as $taOpt)
                                    <option value="{{ $taOpt }}" @selected($selectedTa === $taOpt)>{{ $taOpt }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nomor HP / WhatsApp <span x-show="!(lookupResult && lookupResult.status === 'already_filled')" class="text-rose-500">*</span></label>
                        <input type="text" name="phone_number" value="{{ old('phone_number') }}" :required="!(lookupResult && lookupResult.status === 'already_filled')" placeholder="08xxxxxxxxxx"
                            class="w-full h-10 px-3 rounded-xl text-sm bg-white border border-slate-200 text-slate-800 focus:border-orange-500 focus:ring-orange-500">
                        <p x-show="lookupResult && lookupResult.status === 'already_filled' && lookupResult.masked_phone" x-cloak class="mt-1 text-[11px] text-slate-500">
                            Tersimpan: <span class="font-mono font-semibold" x-text="lookupResult?.masked_phone"></span> (kosongkan jika tidak diubah)
                        </p>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Email Aktif <span x-show="!(lookupResult && lookupResult.status === 'already_filled')" class="text-rose-500">*</span></label>
                        <input type="email" name="email" value="{{ old('email') }}" :required="!(lookupResult && lookupResult.status === 'already_filled')" placeholder="alumni@email.com"
                            class="w-full h-10 px-3 rounded-xl text-sm bg-white border border-slate-200 text-slate-800 focus:border-orange-500 focus:ring-orange-500">
                        <p x-show="lookupResult && lookupResult.status === 'already_filled' && lookupResult.masked_email" x-cloak class="mt-1 text-[11px] text-slate-500">
                            Tersimpan: <span class="font-mono font-semibold" x-text="lookupResult?.masked_email"></span> (kosongkan jika tidak diubah)
                        </p>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">NIK <span class="text-[11px] font-normal text-slate-400">(16 digit, Opsional)</span></label>
                        <input type="text" name="nik" maxlength="20" value="{{ old('nik') }}" placeholder="32xxxxxxxxxxxxxx"
                            class="w-full h-10 px-3 rounded-xl text-sm bg-white border border-slate-200 text-slate-800 focus:border-orange-500 focus:ring-orange-500">
                        <p x-show="lookupResult && lookupResult.status === 'already_filled'" x-cloak class="mt-1 text-[11px] text-slate-400">
                            Disembunyikan demi privasi (kosongkan jika tidak diubah)
                        </p>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">NPWP <span class="text-[11px] font-normal text-slate-400">(Opsional)</span></label>
                        <input type="text" name="npwp" maxlength="30" value="{{ old('npwp') }}" placeholder="Nomor NPWP"
                            class="w-full h-10 px-3 rounded-xl text-sm bg-white border border-slate-200 text-slate-800 focus:border-orange-500 focus:ring-orange-500">
                        <p x-show="lookupResult && lookupResult.status === 'already_filled'" x-cloak class="mt-1 text-[11px] text-slate-400">
                            Disembunyikan demi privasi (kosongkan jika tidak diubah)
                        </p>
                    </div>
                </div>
            </section>

            {{-- KUESIONER UTAMA (PERTANYAAN 1 - 21) --}}
            <div class="rounded-2xl bg-white border border-slate-200 shadow-sm divide-y divide-slate-100">
                {{-- 1. [F8] --}}
                <section class="p-5 sm:p-6 space-y-3">
                    <label class="block text-sm font-semibold text-slate-900">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-orange-50 text-orange-700 mr-1.5">1 · F8</span>
                        Jelaskan status Anda saat ini? <span class="text-rose-500">*</span>
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-2.5">
                        @foreach (\App\Models\TracerStudyResponse::F8_OPTIONS as $code => $label)
                            <label
                                :class="String(f8) === '{{ $code }}' ? 'border-orange-500 bg-orange-50/70 ring-1 ring-orange-500' : 'border-slate-200 hover:bg-slate-50'"
                                class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition">
                                <input type="radio" name="f8" value="{{ $code }}" x-model="f8" required class="mt-0.5 text-orange-600 focus:ring-orange-500 border-slate-300">
                                <span class="text-xs sm:text-sm font-medium text-slate-800 leading-snug">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </section>

                {{-- 2-7. PEKERJAAN & WIRASWASTA --}}
                <div x-show="isWorking()" x-cloak class="divide-y divide-slate-100">
                    <section class="p-5 sm:p-6 space-y-4">
                        <div class="text-sm font-semibold text-slate-900">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 mr-1.5">2 · F504 / F502 / F505</span>
                            <span x-text="String(f8) === '3' ? 'Apakah Anda memulai wiraswasta ≤ 6 bulan / termasuk berwiraswasta sebelum lulus?' : 'Apakah Anda telah mendapatkan pekerjaan ≤ 6 bulan / termasuk bekerja sebelum lulus?'">Apakah Anda telah mendapatkan pekerjaan ≤ 6 bulan / termasuk bekerja sebelum lulus?</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            @foreach (\App\Models\TracerStudyResponse::F504_OPTIONS as $code => $label)
                                <label class="flex items-center gap-2.5 p-3 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer">
                                    <input type="radio" name="extra_answers[f504]" value="{{ $code }}" {{ (string) ($extra['f504'] ?? '') === (string) $code ? 'checked' : '' }} class="text-orange-600 focus:ring-orange-500 border-slate-300">
                                    <span class="text-xs sm:text-sm font-medium text-slate-700">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                    <span class="font-bold text-orange-600">[F502]</span>
                                    <span x-text="String(f8) === '3' ? 'Dalam berapa bulan setelah lulus Anda memulai wiraswasta?' : 'Dalam berapa bulan Anda mendapatkan pekerjaan?'">Dalam berapa bulan Anda mendapatkan pekerjaan?</span>
                                </label>
                                <div class="relative">
                                    <input type="number" name="f502" min="0" max="120" value="{{ old('f502') }}" placeholder="0"
                                        class="w-full h-10 pl-3 pr-16 rounded-xl text-sm bg-white border border-slate-200 text-slate-800 focus:border-orange-500 focus:ring-orange-500">
                                    <span class="absolute inset-y-0 right-3 flex items-center text-xs font-medium text-slate-400">Bulan</span>
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                    <span class="font-bold text-orange-600">[F505]</span> Berapa rata-rata pendapatan Anda per bulan? (take home pay)
                                </label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-3 flex items-center text-xs font-semibold text-slate-400">Rp</span>
                                    <input type="number" name="f505" min="0" step="50000" value="{{ old('f505') }}" placeholder="4500000"
                                        class="w-full h-10 pl-9 pr-3 rounded-xl text-sm bg-white border border-slate-200 text-slate-800 focus:border-orange-500 focus:ring-orange-500">
                                </div>
                                <p x-show="lookupResult && lookupResult.status === 'already_filled'" x-cloak class="mt-1 text-[11px] text-slate-400">
                                    Disembunyikan demi privasi (kosongkan jika tidak diubah)
                                </p>
                            </div>
                        </div>
                    </section>

                    <section class="p-5 sm:p-6 space-y-3">
                        <div class="text-sm font-semibold text-slate-900">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 mr-1.5">3 · F5a1 / F5a2</span>
                            Dimana lokasi tempat Anda bekerja?
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">[F5a1] Provinsi</label>
                                <input type="text" name="f5a1" value="{{ old('f5a1') }}" placeholder="Contoh: Jawa Barat" class="w-full h-10 px-3 rounded-xl text-sm bg-white border border-slate-200 text-slate-800 focus:border-orange-500 focus:ring-orange-500">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">[F5a2] Kota / Kabupaten</label>
                                <input type="text" name="f5a2" value="{{ old('f5a2') }}" placeholder="Contoh: Kabupaten Subang" class="w-full h-10 px-3 rounded-xl text-sm bg-white border border-slate-200 text-slate-800 focus:border-orange-500 focus:ring-orange-500">
                            </div>
                        </div>
                    </section>

                    <section class="p-5 sm:p-6 space-y-3">
                        <div class="text-sm font-semibold text-slate-900">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 mr-1.5">4 · F1101</span>
                            Apa jenis perusahaan/instansi/institusi tempat Anda bekerja sekarang?
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
                            @foreach (\App\Models\TracerStudyResponse::F1101_OPTIONS as $code => $label)
                                <label :class="String(f1101) === '{{ $code }}' ? 'border-orange-500 bg-orange-50/70 ring-1 ring-orange-500' : 'border-slate-200 hover:bg-slate-50'" class="flex items-start gap-2.5 p-3 rounded-xl border cursor-pointer transition">
                                    <input type="radio" name="f1101" value="{{ $code }}" x-model="f1101" class="mt-0.5 text-orange-600 focus:ring-orange-500 border-slate-300">
                                    <span class="text-xs font-medium text-slate-700 leading-snug">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                        <div x-show="String(f1101) === '7'" x-cloak class="max-w-md">
                            <label class="block text-xs font-semibold text-slate-600 mb-1">[F1102] Tuliskan jenis perusahaan/instansi lainnya</label>
                            <input type="text" name="extra_answers[f1102]" value="{{ $extra['f1102'] ?? '' }}" placeholder="Sebutkan jenis instansi" class="w-full h-10 px-3 rounded-xl text-sm bg-white border border-slate-200 text-slate-800 focus:border-orange-500 focus:ring-orange-500">
                        </div>
                    </section>

                    <section class="p-5 sm:p-6 space-y-3">
                        <div class="text-sm font-semibold text-slate-900">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 mr-1.5">5 · F5b</span>
                            Apa nama perusahaan/kantor tempat Anda bekerja?
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Perusahaan / Kantor</label>
                                <input type="text" name="company_name" value="{{ old('company_name') }}" placeholder="Nama perusahaan / instansi" class="w-full h-10 px-3 rounded-xl text-sm bg-white border border-slate-200 text-slate-800 focus:border-orange-500 focus:ring-orange-500">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Jabatan / Posisi Saat Ini</label>
                                <input type="text" name="job_title" value="{{ old('job_title') }}" placeholder="Contoh: System Analyst / Software Engineer" class="w-full h-10 px-3 rounded-xl text-sm bg-white border border-slate-200 text-slate-800 focus:border-orange-500 focus:ring-orange-500">
                            </div>
                        </div>
                    </section>

                    <section x-show="String(f8) === '3'" x-cloak class="p-5 sm:p-6 space-y-3">
                        <div class="text-sm font-semibold text-slate-900">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 mr-1.5">6 · F5c</span>
                            Bila berwiraswasta, apa posisi/jabatan Anda saat ini?
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
                            @foreach (\App\Models\TracerStudyResponse::F5C_OPTIONS as $code => $label)
                                <label class="flex items-center gap-2.5 p-3 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer">
                                    <input type="radio" name="extra_answers[f5c]" value="{{ $code }}" {{ (string) ($extra['f5c'] ?? '') === (string) $code ? 'checked' : '' }} class="text-orange-600 focus:ring-orange-500 border-slate-300">
                                    <span class="text-xs sm:text-sm font-medium text-slate-700">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </section>

                    <section class="p-5 sm:p-6 space-y-3">
                        <div class="text-sm font-semibold text-slate-900">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 mr-1.5">7 · F5d</span>
                            Apa tingkat tempat kerja Anda?
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                            @foreach (\App\Models\TracerStudyResponse::F5D_OPTIONS as $code => $label)
                                <label class="flex items-start gap-2.5 p-3 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer">
                                    <input type="radio" name="extra_answers[f5d]" value="{{ $code }}" {{ (string) ($extra['f5d'] ?? '') === (string) $code ? 'checked' : '' }} class="mt-0.5 text-orange-600 focus:ring-orange-500 border-slate-300">
                                    <span class="text-xs font-medium text-slate-700 leading-snug">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </section>
                </div>

                {{-- 8. [F18a-F18d] --}}
                <section x-show="String(f8) === '4'" x-cloak class="p-5 sm:p-6 space-y-4">
                    <div class="text-sm font-semibold text-slate-900">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-blue-50 text-blue-700 mr-1.5">8 · F18a–F18d</span>
                        Pertanyaan studi lanjut:
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">[F18a] Sumber biaya</label>
                            <div class="grid grid-cols-2 gap-2.5">
                                @foreach (\App\Models\TracerStudyResponse::F18A_OPTIONS as $code => $label)
                                    <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer">
                                        <input type="radio" name="extra_answers[f18a]" value="{{ $code }}" {{ (string) ($extra['f18a'] ?? '') === (string) $code ? 'checked' : '' }} class="text-orange-600 focus:ring-orange-500 border-slate-300">
                                        <span class="text-xs font-medium text-slate-700">{{ $label }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">[F18d] Tanggal Masuk</label>
                            <input type="date" name="extra_answers[f18d]" value="{{ $extra['f18d'] ?? '' }}" class="w-full h-10 px-3 rounded-xl text-sm bg-white border border-slate-200 text-slate-800 focus:border-orange-500 focus:ring-orange-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">[F18b] Perguruan Tinggi</label>
                            <input type="text" name="extra_answers[f18b]" value="{{ $extra['f18b'] ?? '' }}" placeholder="Nama Perguruan Tinggi tujuan" class="w-full h-10 px-3 rounded-xl text-sm bg-white border border-slate-200 text-slate-800 focus:border-orange-500 focus:ring-orange-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">[F18c] Program Studi</label>
                            <input type="text" name="extra_answers[f18c]" value="{{ $extra['f18c'] ?? '' }}" placeholder="Nama Program Studi (S2/Profesi)" class="w-full h-10 px-3 rounded-xl text-sm bg-white border border-slate-200 text-slate-800 focus:border-orange-500 focus:ring-orange-500">
                        </div>
                    </div>
                </section>

                {{-- 9. [F1201] --}}
                <section class="p-5 sm:p-6 space-y-3">
                    <label class="block text-sm font-semibold text-slate-900">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 mr-1.5">9 · F1201</span>
                        Sebutkan sumber dana dalam pembiayaan kuliah? <span class="text-xs font-normal text-slate-400">(bukan ketika Studi Lanjut)</span>
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
                        @foreach (\App\Models\TracerStudyResponse::F1201_OPTIONS as $code => $label)
                            <label :class="String(f1201) === '{{ $code }}' ? 'border-orange-500 bg-orange-50/70 ring-1 ring-orange-500' : 'border-slate-200 hover:bg-slate-50'" class="flex items-start gap-2.5 p-3 rounded-xl border cursor-pointer transition">
                                <input type="radio" name="extra_answers[f1201]" value="{{ $code }}" x-model="f1201" class="mt-0.5 text-orange-600 focus:ring-orange-500 border-slate-300">
                                <span class="text-xs font-medium text-slate-700 leading-snug">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    <div x-show="String(f1201) === '7'" x-cloak class="max-w-md">
                        <label class="block text-xs font-semibold text-slate-600 mb-1">[F1202] Tuliskan sumber dana pembiayaan lainnya</label>
                        <input type="text" name="extra_answers[f1202]" value="{{ $extra['f1202'] ?? '' }}" placeholder="Sebutkan sumber biaya kuliah lainnya" class="w-full h-10 px-3 rounded-xl text-sm bg-white border border-slate-200 text-slate-800 focus:border-orange-500 focus:ring-orange-500">
                    </div>
                </section>

                {{-- 10 & 11. [F14 & F15] --}}
                <div x-show="isWorking()" x-cloak class="divide-y divide-slate-100">
                    <section class="p-5 sm:p-6 space-y-3">
                        <div class="text-sm font-semibold text-slate-900">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 mr-1.5">10 · F14</span>
                            Seberapa erat hubungan bidang studi dengan pekerjaan Anda?
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-5 gap-2.5">
                            @foreach (\App\Models\TracerStudyResponse::F14_OPTIONS as $code => $label)
                                <label class="flex items-center gap-2.5 p-3 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer">
                                    <input type="radio" name="f14" value="{{ $code }}" {{ (string) old('f14') === (string) $code ? 'checked' : '' }} class="text-orange-600 focus:ring-orange-500 border-slate-300">
                                    <span class="text-xs font-medium text-slate-700">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </section>
                    <section class="p-5 sm:p-6 space-y-3">
                        <div class="text-sm font-semibold text-slate-900">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 mr-1.5">11 · F15</span>
                            Tingkat pendidikan apa yang paling tepat/sesuai untuk pekerjaan Anda saat ini?
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
                            @foreach (\App\Models\TracerStudyResponse::F15_OPTIONS as $code => $label)
                                <label class="flex items-center gap-2.5 p-3 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer">
                                    <input type="radio" name="f15" value="{{ $code }}" {{ (string) old('f15') === (string) $code ? 'checked' : '' }} class="text-orange-600 focus:ring-orange-500 border-slate-300">
                                    <span class="text-xs font-medium text-slate-700">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </section>
                </div>

                {{-- 12. [F1761 - F1774] --}}
                <section class="p-5 sm:p-6 space-y-4">
                    <div class="space-y-1">
                        <div class="text-sm font-semibold text-slate-900">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 mr-1.5">12 · F1761–F1774</span>
                            Pada saat lulus, pada tingkat mana kompetensi di bawah ini Anda kuasai? (A) &amp; Pada saat ini, pada tingkat mana kompetensi di bawah ini diperlukan dalam pekerjaan? (B)
                        </div>
                        <p class="text-xs text-slate-500">Skala: <strong>1 = Sangat Rendah</strong> s.d. <strong>5 = Sangat Tinggi</strong>.</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 divide-y divide-slate-100 overflow-hidden">
                        <div class="hidden lg:grid lg:grid-cols-12 gap-4 px-4 py-2.5 bg-slate-50/70 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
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
                                    <div class="text-sm font-semibold text-slate-800">{{ $meta['label'] }}</div>
                                    <div class="text-[11px] text-slate-400 mt-0.5">{{ strtoupper($meta['lulus_code']) }} &amp; {{ strtoupper($meta['kerja_code']) }}</div>
                                </div>
                                <div class="lg:col-span-4">
                                    <div class="lg:hidden text-[11px] font-semibold text-slate-500 mb-1.5">(A) Dikuasai Saat Lulus</div>
                                    <div class="grid grid-cols-5 gap-1.5">
                                        @for ($score = 1; $score <= 5; $score++)
                                            <label class="cursor-pointer">
                                                <input type="radio" name="competencies[{{ $key }}]" value="{{ $score }}" {{ $lulusVal === (string) $score ? 'checked' : '' }} class="peer sr-only">
                                                <span class="flex items-center justify-center h-9 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600 bg-white peer-checked:bg-orange-600 peer-checked:text-white peer-checked:border-orange-600 hover:bg-slate-50 transition">{{ $score }}</span>
                                            </label>
                                        @endfor
                                    </div>
                                </div>
                                <div class="lg:col-span-4">
                                    <div class="lg:hidden text-[11px] font-semibold text-slate-500 mb-1.5">(B) Diperlukan dalam Pekerjaan</div>
                                    <div class="grid grid-cols-5 gap-1.5">
                                        @for ($score = 1; $score <= 5; $score++)
                                            <label class="cursor-pointer">
                                                <input type="radio" name="extra_answers[{{ $meta['kerja_code'] }}]" value="{{ $score }}" {{ $kerjaVal === (string) $score ? 'checked' : '' }} class="peer sr-only">
                                                <span class="flex items-center justify-center h-9 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600 bg-white peer-checked:bg-slate-800 peer-checked:text-white peer-checked:border-slate-800 hover:bg-slate-50 transition">{{ $score }}</span>
                                            </label>
                                        @endfor
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>

                {{-- 13. [F21 - F27] --}}
                <section class="p-5 sm:p-6 space-y-4">
                    <div class="text-sm font-semibold text-slate-900">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 mr-1.5">13 · F21–F27</span>
                        Menurut Anda seberapa besar penekanan pada metode pembelajaran di bawah ini dilaksanakan di program studi Anda?
                    </div>
                    <div class="rounded-xl border border-slate-200 divide-y divide-slate-100">
                        @foreach (\App\Models\TracerStudyResponse::F2_LEARNING_METHODS as $code => $label)
                            @php $methodVal = (string) ($extra[$code] ?? ''); @endphp
                            <div class="p-4 grid grid-cols-1 lg:grid-cols-12 items-center gap-3">
                                <div class="lg:col-span-4 flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-slate-100 text-slate-600 uppercase">{{ $code }}</span>
                                    <span class="text-sm font-semibold text-slate-800">{{ $label }}</span>
                                </div>
                                <div class="lg:col-span-8 grid grid-cols-2 sm:grid-cols-5 gap-2">
                                    @foreach (\App\Models\TracerStudyResponse::F2_SCALE_OPTIONS as $score => $scaleLabel)
                                        <label class="cursor-pointer">
                                            <input type="radio" name="extra_answers[{{ $code }}]" value="{{ $score }}" {{ $methodVal === (string) $score ? 'checked' : '' }} class="peer sr-only">
                                            <span class="flex items-center justify-center text-center h-9 px-2 rounded-lg border border-slate-200 text-xs font-medium text-slate-600 bg-white peer-checked:bg-orange-600 peer-checked:text-white peer-checked:border-orange-600 hover:bg-slate-50 transition">{{ $scaleLabel }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>

                {{-- 14. [F301] --}}
                <section class="p-5 sm:p-6 space-y-3">
                    <label class="block text-sm font-semibold text-slate-900">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 mr-1.5">14 · F301</span>
                        Kapan Anda mulai mencari pekerjaan? <span class="text-xs font-normal text-slate-400">Mohon pekerjaan sambilan tidak dimasukkan.</span>
                    </label>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-2.5">
                        @foreach (\App\Models\TracerStudyResponse::F301_OPTIONS as $code => $label)
                            <label :class="String(f301) === '{{ $code }}' ? 'border-orange-500 bg-orange-50/70 ring-1 ring-orange-500' : 'border-slate-200 hover:bg-slate-50'" class="flex items-start gap-2.5 p-3 rounded-xl border cursor-pointer transition">
                                <input type="radio" name="extra_answers[f301]" value="{{ $code }}" x-model="f301" class="mt-0.5 text-orange-600 focus:ring-orange-500 border-slate-300">
                                <span class="text-xs font-medium text-slate-700 leading-snug">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    <div x-show="String(f301) === '1'" x-cloak class="max-w-xs">
                        <label class="block text-xs font-semibold text-slate-600 mb-1">[F302] Kira-kira berapa bulan sebelum lulus?</label>
                        <input type="number" min="0" max="60" name="extra_answers[f302]" value="{{ $extra['f302'] ?? '' }}" placeholder="Jumlah bulan" class="w-full h-10 px-3 rounded-xl text-sm bg-white border border-slate-200 text-slate-800">
                    </div>
                    <div x-show="String(f301) === '2'" x-cloak class="max-w-xs">
                        <label class="block text-xs font-semibold text-slate-600 mb-1">[F303] Kira-kira berapa bulan sesudah lulus?</label>
                        <input type="number" min="0" max="60" name="extra_answers[f303]" value="{{ $extra['f303'] ?? '' }}" placeholder="Jumlah bulan" class="w-full h-10 px-3 rounded-xl text-sm bg-white border border-slate-200 text-slate-800">
                    </div>
                </section>

                {{-- 15. [F401 - F415] --}}
                <section class="p-5 sm:p-6 space-y-3">
                    <label class="block text-sm font-semibold text-slate-900">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 mr-1.5">15 · F401–F415</span>
                        Bagaimana Anda mencari pekerjaan tersebut? <span class="text-xs font-normal text-slate-400">Jawaban bisa lebih dari satu.</span>
                    </label>
                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-2">
                        @foreach (\App\Models\TracerStudyResponse::F4_JOB_SEARCH_METHODS as $code => $label)
                            <label class="flex items-start gap-2.5 p-2.5 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer transition">
                                <input type="checkbox" name="extra_answers[{{ $code }}]" value="1" @if ($code === 'f415') x-model="f415" @endif {{ ! empty($extra[$code]) ? 'checked' : '' }} class="mt-0.5 rounded text-orange-600 focus:ring-orange-500 border-slate-300">
                                <span class="text-xs text-slate-700 leading-snug"><span class="font-semibold text-slate-500 uppercase mr-1">[{{ $code }}]</span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    <div x-show="f415" x-cloak class="max-w-md">
                        <label class="block text-xs font-semibold text-slate-600 mb-1">[F416] Sebutkan cara mencari pekerjaan lainnya</label>
                        <input type="text" name="extra_answers[f416]" value="{{ $extra['f416'] ?? '' }}" placeholder="Tuliskan cara mencari kerja lainnya" class="w-full h-10 px-3 rounded-xl text-sm bg-white border border-slate-200 text-slate-800">
                    </div>
                </section>

                {{-- 16, 17, 18. [F6, F7, F7a] --}}
                <section class="p-5 sm:p-6">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="flex flex-col justify-between gap-2">
                            <label class="block text-xs font-semibold text-slate-800">
                                <span class="font-bold text-orange-600">16 · [F6]</span> Berapa perusahaan/instansi/institusi yang sudah Anda lamar (lewat surat atau e-mail) sebelum Anda memeroleh pekerjaan pertama?
                            </label>
                            <div class="relative">
                                <input type="number" min="0" name="extra_answers[f6]" value="{{ $extra['f6'] ?? '' }}" placeholder="0" class="w-full h-10 pl-3 pr-24 rounded-xl text-sm bg-white border border-slate-200 text-slate-800">
                                <span class="absolute inset-y-0 right-3 flex items-center text-xs font-medium text-slate-400">Perusahaan</span>
                            </div>
                        </div>
                        <div class="flex flex-col justify-between gap-2">
                            <label class="block text-xs font-semibold text-slate-800">
                                <span class="font-bold text-orange-600">17 · [F7]</span> Berapa banyak perusahaan/instansi/institusi yang merespons lamaran Anda?
                            </label>
                            <div class="relative">
                                <input type="number" min="0" name="extra_answers[f7]" value="{{ $extra['f7'] ?? '' }}" placeholder="0" class="w-full h-10 pl-3 pr-24 rounded-xl text-sm bg-white border border-slate-200 text-slate-800">
                                <span class="absolute inset-y-0 right-3 flex items-center text-xs font-medium text-slate-400">Perusahaan</span>
                            </div>
                        </div>
                        <div class="flex flex-col justify-between gap-2">
                            <label class="block text-xs font-semibold text-slate-800">
                                <span class="font-bold text-orange-600">18 · [F7a]</span> Berapa banyak perusahaan/instansi/institusi yang mengundang Anda untuk wawancara?
                            </label>
                            <div class="relative">
                                <input type="number" min="0" name="extra_answers[f7a]" value="{{ $extra['f7a'] ?? '' }}" placeholder="0" class="w-full h-10 pl-3 pr-24 rounded-xl text-sm bg-white border border-slate-200 text-slate-800">
                                <span class="absolute inset-y-0 right-3 flex items-center text-xs font-medium text-slate-400">Perusahaan</span>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- 19. [F901 - F905] --}}
                <section class="p-5 sm:p-6 space-y-3">
                    <label class="block text-sm font-semibold text-slate-900">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 mr-1.5">19 · F901–F905</span>
                        Bagaimana Anda menggambarkan situasi Anda saat ini? <span class="text-xs font-normal text-slate-400">Jawaban bisa lebih dari satu.</span>
                    </label>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                        @foreach (\App\Models\TracerStudyResponse::F9_SITUATION_OPTIONS as $code => $label)
                            <label class="flex items-start gap-2.5 p-2.5 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer transition">
                                <input type="checkbox" name="extra_answers[{{ $code }}]" value="1" @if ($code === 'f905') x-model="f905" @endif {{ ! empty($extra[$code]) ? 'checked' : '' }} class="mt-0.5 rounded text-orange-600 focus:ring-orange-500 border-slate-300">
                                <span class="text-xs text-slate-700 leading-snug"><span class="font-semibold text-slate-500 uppercase mr-1">[{{ $code }}]</span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    <div x-show="f905" x-cloak class="max-w-md">
                        <label class="block text-xs font-semibold text-slate-600 mb-1">[F906] Tuliskan situasi Anda lainnya</label>
                        <input type="text" name="extra_answers[f906]" value="{{ $extra['f906'] ?? '' }}" placeholder="Tuliskan situasi saat ini" class="w-full h-10 px-3 rounded-xl text-sm bg-white border border-slate-200 text-slate-800">
                    </div>
                </section>

                {{-- 20. [F1001] --}}
                <section class="p-5 sm:p-6 space-y-3">
                    <label class="block text-sm font-semibold text-slate-900">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 mr-1.5">20 · F1001</span>
                        Apakah Anda aktif mencari pekerjaan dalam 4 minggu terakhir? <span class="text-xs font-normal text-slate-400">Pilihlah satu jawaban.</span>
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        @foreach (\App\Models\TracerStudyResponse::F1001_OPTIONS as $code => $label)
                            <label :class="String(f1001) === '{{ $code }}' ? 'border-orange-500 bg-orange-50/70 ring-1 ring-orange-500' : 'border-slate-200 hover:bg-slate-50'" class="flex items-start gap-2.5 p-3 rounded-xl border cursor-pointer transition">
                                <input type="radio" name="extra_answers[f1001]" value="{{ $code }}" x-model="f1001" class="mt-0.5 text-orange-600 focus:ring-orange-500 border-slate-300">
                                <span class="text-xs font-medium text-slate-700 leading-snug">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    <div x-show="String(f1001) === '5'" x-cloak class="max-w-md">
                        <label class="block text-xs font-semibold text-slate-600 mb-1">[F1002] Keterangan lainnya</label>
                        <input type="text" name="extra_answers[f1002]" value="{{ $extra['f1002'] ?? '' }}" placeholder="Tuliskan keterangan lainnya" class="w-full h-10 px-3 rounded-xl text-sm bg-white border border-slate-200 text-slate-800">
                    </div>
                </section>

                {{-- 21. [F1601 - F1613] --}}
                <section class="p-5 sm:p-6 space-y-3">
                    <label class="block text-sm font-semibold text-slate-900">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 mr-1.5">21 · F1601–F1613</span>
                        Jika menurut Anda pekerjaan Anda saat ini tidak sesuai dengan pendidikan Anda, mengapa Anda mengambilnya? <span class="text-xs font-normal text-slate-400">Jawaban bisa lebih dari satu.</span>
                    </label>
                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-2">
                        @foreach (\App\Models\TracerStudyResponse::F16_MISMATCH_REASONS as $code => $label)
                            <label class="flex items-start gap-2.5 p-2.5 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer transition">
                                <input type="checkbox" name="extra_answers[{{ $code }}]" value="1" @if ($code === 'f1613') x-model="f1613" @endif {{ ! empty($extra[$code]) ? 'checked' : '' }} class="mt-0.5 rounded text-orange-600 focus:ring-orange-500 border-slate-300">
                                <span class="text-xs text-slate-700 leading-snug"><span class="font-semibold text-slate-500 uppercase mr-1">[{{ $code }}]</span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    <div x-show="f1613" x-cloak class="max-w-md">
                        <label class="block text-xs font-semibold text-slate-600 mb-1">[F1614] Tuliskan alasan lainnya</label>
                        <input type="text" name="extra_answers[f1614]" value="{{ $extra['f1614'] ?? '' }}" placeholder="Tuliskan alasan lainnya" class="w-full h-10 px-3 rounded-xl text-sm bg-white border border-slate-200 text-slate-800">
                    </div>
                </section>
            </div>

            {{-- SARAN, TURNSTILE & SUBMIT --}}
            <section class="rounded-2xl bg-white border border-slate-200 shadow-sm p-5 sm:p-6 space-y-5">
                <div>
                    <label class="block text-sm font-bold text-slate-900 mb-1.5">Saran &amp; Masukan untuk Program Studi</label>
                    <textarea name="suggestions" rows="3" placeholder="Tuliskan saran atau masukan bagi Program Studi Sistem Informasi..."
                        class="w-full p-3.5 rounded-xl text-sm bg-white border border-slate-200 text-slate-800 focus:border-orange-500 focus:ring-orange-500">{{ old('suggestions') }}</textarea>
                </div>

                @if(config('services.turnstile.site_key'))
                    <div>
                        <x-turnstile-widget />
                    </div>
                @endif

                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-2 border-t border-slate-100">
                    <p class="text-xs text-slate-500">Data akan tersimpan ke Rekap Tracer Study &amp; Direktori Alumni Fakultas Ilmu Komputer UNSUB.</p>
                    <button type="submit"
                        class="inline-flex items-center justify-center gap-2 h-11 px-6 rounded-xl text-sm font-semibold bg-orange-600 hover:bg-orange-700 text-white shadow-sm transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Kirim Kuesioner Tracer Study</span>
                    </button>
                </div>
            </section>
        </form>
    </div>
</body>
</html>

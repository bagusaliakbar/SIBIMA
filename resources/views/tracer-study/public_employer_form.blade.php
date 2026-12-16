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
<body class="bg-slate-50 text-slate-800 min-h-screen py-8 px-4">
    <div class="max-w-3xl mx-auto space-y-6">
        <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm flex items-center gap-4">
            <img src="{{ asset('logo_unsub.png') }}" alt="Logo UNSUB" class="w-12 h-12 object-contain shrink-0">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-orange-600">Fasilkom Universitas Subang</p>
                <h1 class="text-xl font-bold text-slate-800">Survei Kepuasan Pengguna Lulusan</h1>
                <p class="text-xs text-slate-500 mt-0.5">Penilaian kinerja alumni di tempat kerja sebagai umpan balik peningkatan mutu lulusan.</p>
            </div>
        </div>

        @if(session('success'))
            <div class="rounded-2xl bg-emerald-50 border border-emerald-200 px-5 py-4 text-sm text-emerald-800 font-medium">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-2xl bg-rose-50 border border-rose-200 px-5 py-4 text-xs text-rose-800">
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('tracer-study.employer-survey.submit') }}"
              method="POST"
              class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm space-y-6"
              x-data="{
                  turnstileReady: {{ config('services.turnstile.site_key') ? 'false' : 'true' }},
                  turnstileStatus: '{{ config('services.turnstile.site_key') ? 'verifying' : 'verified' }}'
              }"
              @turnstile-change="turnstileReady = $event.detail.ready; turnstileStatus = $event.detail.status">
            @csrf

            <div class="space-y-3">
                <h2 class="text-sm font-bold text-slate-800 border-b border-slate-100 pb-2">1. Identitas Penilai &amp; Instansi</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Penilai / Atasan *</label>
                        <input type="text" name="respondent_name" value="{{ old('respondent_name') }}" required class="w-full h-10 px-3 rounded-xl border border-slate-200 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Jabatan Penilai *</label>
                        <input type="text" name="respondent_position" value="{{ old('respondent_position') }}" required class="w-full h-10 px-3 rounded-xl border border-slate-200 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Perusahaan / Instansi *</label>
                        <input type="text" name="company_name" value="{{ old('company_name') }}" required class="w-full h-10 px-3 rounded-xl border border-slate-200 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Bidang / Sektor Usaha</label>
                        <input type="text" name="company_sector" value="{{ old('company_sector') }}" class="w-full h-10 px-3 rounded-xl border border-slate-200 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Email Penilai</label>
                        <input type="email" name="respondent_email" value="{{ old('respondent_email') }}" class="w-full h-10 px-3 rounded-xl border border-slate-200 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">No. Telepon / WhatsApp</label>
                        <input type="text" name="respondent_phone" value="{{ old('respondent_phone') }}" class="w-full h-10 px-3 rounded-xl border border-slate-200 text-xs">
                    </div>
                </div>
            </div>

            <div class="space-y-3">
                <h2 class="text-sm font-bold text-slate-800 border-b border-slate-100 pb-2">2. Identitas Lulusan / Alumni yang Dinilai</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Alumni *</label>
                        <input type="text" name="alumni_name" value="{{ old('alumni_name') }}" required class="w-full h-10 px-3 rounded-xl border border-slate-200 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">NIM Alumni (jika diketahui)</label>
                        <input type="text" name="alumni_nim" value="{{ old('alumni_nim') }}" class="w-full h-10 px-3 rounded-xl border border-slate-200 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Program Studi</label>
                        <input type="text" name="study_program" value="{{ old('study_program', 'Sistem Informasi') }}" class="w-full h-10 px-3 rounded-xl border border-slate-200 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tahun Lulus</label>
                        <input type="number" name="graduation_year" value="{{ old('graduation_year') }}" class="w-full h-10 px-3 rounded-xl border border-slate-200 text-xs">
                    </div>
                </div>
            </div>

            <div class="space-y-3">
                <h2 class="text-sm font-bold text-slate-800 border-b border-slate-100 pb-2">3. Penilaian 7 Aspek Kemampuan Lulusan (Standar Akreditasi)</h2>
                <div class="space-y-3">
                    @foreach(\App\Models\EmployerSatisfactionSurvey::ASPECTS as $col => $label)
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <span class="text-xs font-semibold text-slate-800">{{ $label }} *</span>
                            <select name="{{ $col }}" required class="h-9 px-3 rounded-lg border border-slate-200 bg-white text-xs text-slate-700">
                                @foreach(\App\Models\EmployerSatisfactionSurvey::RATING_LABELS as $score => $ratingLabel)
                                    <option value="{{ $score }}" @selected((int) old($col, 4) === $score)>{{ $score }} - {{ $ratingLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endforeach
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Saran / Masukan untuk Kompetensi Lulusan</label>
                <textarea name="feedback" rows="3" class="w-full p-3 rounded-xl border border-slate-200 text-xs">{{ old('feedback') }}</textarea>
            </div>

            <x-turnstile-widget action="public_employer_survey" />

            <div class="flex justify-end">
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

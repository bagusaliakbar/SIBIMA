<x-app-layout>
    @section('title', 'Kuesioner Tracer Study Alumni')

    <div class="space-y-6">
        @if(session('success'))
            <div class="rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-200 flex items-center gap-2.5">
                <svg class="w-5 h-5 shrink-0 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 px-4 py-3 text-sm text-rose-800 dark:text-rose-200">
                <ul class="list-disc list-inside text-xs space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-5 py-5 sm:px-6 border-b border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    @if($activePeriod)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60 mb-1.5">
                            Periode Aktif: {{ $activePeriod->name }}
                        </span>
                    @endif
                    <h1 class="text-lg font-bold text-slate-800 dark:text-slate-100">Kuesioner Tracer Study (Standar Kemdiktisaintek)</h1>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Pengisian ini otomatis menyinkronkan data karier Anda di Direktori Alumni dan mendukung pelaporan IKU Program Studi.
                    </p>
                </div>
                <a href="{{ route('tracer-study.employer-surveys') }}" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center shrink-0">
                    Survei Kepuasan
                </a>
            </div>

            <form action="{{ route('tracer-study.questionnaire.submit') }}" method="POST" class="p-5 sm:p-6 space-y-6">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Tahun Survei *</label>
                        <input type="number" name="survey_year" value="{{ old('survey_year', $response->survey_year ?: date('Y')) }}" required class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">NIM</label>
                        <input type="text" value="{{ $response->nim }}" disabled class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 text-xs text-slate-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Nama Lengkap *</label>
                        <input type="text" name="name" value="{{ old('name', $response->name) }}" required class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Program Studi</label>
                        <input type="text" name="study_program" value="{{ old('study_program', $response->study_program) }}" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Tahun Lulus</label>
                        <input type="number" name="graduation_year" value="{{ old('graduation_year', $response->graduation_year) }}" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Email Aktif</label>
                        <input type="email" name="email" value="{{ old('email', $response->email) }}" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">No. HP / WhatsApp</label>
                        <input type="text" name="phone_number" value="{{ old('phone_number', $response->phone_number) }}" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">[F8] Jelaskan Status Anda Saat Ini *</label>
                        <select name="f8" required class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                            @foreach(\App\Models\TracerStudyResponse::F8_OPTIONS as $code => $label)
                                <option value="{{ $code }}" @selected((int) old('f8', $response->f8) === $code)>[{{ $code }}] {{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">[F502] Masa Tunggu Kerja / Usaha (Bulan)</label>
                        <input type="number" min="0" name="f502" value="{{ old('f502', $response->f502) }}" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">[F505] Rata-rata Penghasilan per Bulan (Rp)</label>
                        <input type="number" min="0" name="f505" value="{{ old('f505', $response->f505) }}" placeholder="6500000" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">[F5a1] Provinsi Tempat Kerja</label>
                        <input type="text" name="f5a1" value="{{ old('f5a1', $response->f5a1) }}" placeholder="Jawa Barat" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">[F5a2] Kabupaten / Kota Tempat Kerja</label>
                        <input type="text" name="f5a2" value="{{ old('f5a2', $response->f5a2) }}" placeholder="Subang / Bandung" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">[F1101] Jenis Perusahaan / Instansi</label>
                        <select name="f1101" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                            <option value="">-- Pilih Jenis --</option>
                            @foreach(\App\Models\TracerStudyResponse::F1101_OPTIONS as $code => $label)
                                <option value="{{ $code }}" @selected((int) old('f1101', $response->f1101) === $code)>[{{ $code }}] {{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Nama Perusahaan / Instansi</label>
                        <input type="text" name="company_name" value="{{ old('company_name', $response->company_name) }}" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Jabatan / Posisi</label>
                        <input type="text" name="job_title" value="{{ old('job_title', $response->job_title) }}" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">[F14] Hubungan Bidang Studi &amp; Pekerjaan</label>
                        <select name="f14" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                            <option value="">-- Pilih --</option>
                            @foreach(\App\Models\TracerStudyResponse::F14_OPTIONS as $code => $label)
                                <option value="{{ $code }}" @selected((int) old('f14', $response->f14) === $code)>[{{ $code }}] {{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">[F15] Tingkat Pendidikan yang Paling Tepat</label>
                        <select name="f15" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                            <option value="">-- Pilih --</option>
                            @foreach(\App\Models\TracerStudyResponse::F15_OPTIONS as $code => $label)
                                <option value="{{ $code }}" @selected((int) old('f15', $response->f15) === $code)>[{{ $code }}] {{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Competencies --}}
                <div class="p-4 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 space-y-3">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">Penilaian Kompetensi Lulusan (Skala 1 = Sangat Rendah s.d. 5 = Sangat Tinggi)</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                        @foreach(\App\Models\TracerStudyResponse::COMPETENCY_KEYS as $key => $label)
                            <div>
                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ $label }}</label>
                                <select name="competencies[{{ $key }}]" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                                    <option value="">-- Pilih --</option>
                                    @for($i = 5; $i >= 1; $i--)
                                        <option value="{{ $i }}" @selected((int) old("competencies.{$key}", $response->competencies[$key] ?? 0) === $i)>{{ $i }}</option>
                                    @endfor
                                </select>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Saran / Masukan untuk Kurikulum Program Studi</label>
                    <textarea name="suggestions" rows="3" class="w-full p-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">{{ old('suggestions', $response->suggestions) }}</textarea>
                </div>

                <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex justify-end">
                    <button type="submit" class="h-10 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">
                        Simpan Kuesioner Tracer Study
                    </button>
                </div>
            </form>
        </section>
    </div>
</x-app-layout>

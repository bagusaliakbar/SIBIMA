<x-app-layout>
    @section('title', 'Profil Karier Alumni Saya')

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
                    <h1 class="text-lg font-bold text-slate-800 dark:text-slate-100">Profil Alumni &amp; Status Karier</h1>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Perbarui informasi kontak, status pekerjaan, dan riwayat karier Anda untuk jejaring alumni &amp; akreditasi program studi.
                    </p>
                </div>
                <a href="{{ route('alumni.index') }}"
                   class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 shrink-0">
                    <span>Lihat Direktori Alumni</span>
                </a>
            </div>

            <form action="{{ route('alumni.my-profile.update') }}" method="POST" class="p-5 sm:p-6 space-y-5">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">NIM</label>
                        <input type="text" value="{{ $profile->nim }}" disabled class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 text-xs text-slate-500 dark:text-slate-400">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Nama Lengkap *</label>
                        <input type="text" name="name" value="{{ old('name', $profile->name) }}" required class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Program Studi</label>
                        <input type="text" name="study_program" value="{{ old('study_program', $profile->study_program) }}" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Angkatan</label>
                        <input type="number" name="entry_year" value="{{ old('entry_year', $profile->entry_year) }}" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Tahun Lulus</label>
                        <input type="number" name="graduation_year" value="{{ old('graduation_year', $profile->graduation_year) }}" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Kota Domisili Saat Ini</label>
                        <input type="text" name="current_city" value="{{ old('current_city', $profile->current_city) }}" placeholder="Contoh: Bandung / Subang" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Status Karier *</label>
                        <select name="employment_status" required class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                            @foreach(\App\Models\AlumniProfile::EMPLOYMENT_STATUSES as $key => $label)
                                <option value="{{ $key }}" @selected(old('employment_status', $profile->employment_status) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Perusahaan / Instansi / Kampus</label>
                        <input type="text" name="company_name" value="{{ old('company_name', $profile->company_name) }}" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Jabatan / Posisi</label>
                        <input type="text" name="job_title" value="{{ old('job_title', $profile->job_title) }}" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Sektor Industri</label>
                        <input type="text" name="industry_sector" value="{{ old('industry_sector', $profile->industry_sector) }}" placeholder="Teknologi Informasi, Pendidikan, dll." class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Skala Perusahaan</label>
                        <select name="company_scale" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                            <option value="">-- Pilih Skala --</option>
                            @foreach(\App\Models\AlumniProfile::COMPANY_SCALES as $key => $label)
                                <option value="{{ $key }}" @selected(old('company_scale', $profile->company_scale) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Kesesuaian Bidang Ilmu</label>
                        <select name="field_relevance" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                            <option value="">-- Pilih Kesesuaian --</option>
                            @foreach(\App\Models\AlumniProfile::FIELD_RELEVANCES as $key => $label)
                                <option value="{{ $key }}" @selected(old('field_relevance', $profile->field_relevance) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Masa Tunggu Kerja (Bulan)</label>
                        <input type="number" min="0" name="waiting_period_months" value="{{ old('waiting_period_months', $profile->waiting_period_months) }}" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Email Aktif</label>
                        <input type="email" name="email" value="{{ old('email', $profile->email) }}" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">No. WhatsApp / HP</label>
                        <input type="text" name="phone_number" value="{{ old('phone_number', $profile->phone_number) }}" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">URL LinkedIn</label>
                        <input type="url" name="linkedin_url" value="{{ old('linkedin_url', $profile->linkedin_url) }}" placeholder="https://linkedin.com/in/..." class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">URL Portofolio / Website</label>
                        <input type="url" name="portfolio_url" value="{{ old('portfolio_url', $profile->portfolio_url) }}" placeholder="https://..." class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                    </div>
                </div>

                <label class="inline-flex items-center gap-2.5 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                    <input type="checkbox" name="is_public_contact" value="1" @checked(old('is_public_contact', $profile->is_public_contact)) class="rounded border-slate-300 text-orange-600 focus:ring-orange-500">
                    <span>Izinkan sesama civitas/alumni melihat email &amp; nomor HP saya di Direktori Alumni (secara default hanya Admin &amp; Kaprodi yang dapat melihat)</span>
                </label>

                <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex justify-end">
                    <button type="submit" class="h-10 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">
                        Simpan Profil Alumni
                    </button>
                </div>
            </form>
        </section>

        {{-- Career History Section --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-5 py-4 sm:px-6 border-b border-slate-100 dark:border-slate-800">
                <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Riwayat Karier</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Catat pengalaman kerja, wirausaha, atau studi lanjut Anda.</p>
            </div>

            <div class="p-5 sm:p-6 space-y-6">
                <form action="{{ route('alumni.careers.store') }}" method="POST" class="p-4 rounded-xl bg-slate-50/60 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-700/80 space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Perusahaan / Instansi *</label>
                            <input type="text" name="company_name" required class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Jabatan / Posisi *</label>
                            <input type="text" name="job_title" required class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Kota</label>
                            <input type="text" name="city" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Tahun Mulai *</label>
                            <input type="number" name="start_year" required value="{{ date('Y') }}" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Tahun Selesai</label>
                            <input type="number" name="end_year" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-800 dark:text-slate-100">
                        </div>
                        <div class="flex items-end pb-2">
                            <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 dark:text-slate-300 cursor-pointer">
                                <input type="checkbox" name="is_current" value="1" class="rounded border-slate-300 text-orange-600 focus:ring-orange-500">
                                <span>Masih bekerja di sini</span>
                            </label>
                        </div>
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold cursor-pointer">
                            + Tambah Riwayat Karier
                        </button>
                    </div>
                </form>

                <div class="space-y-3">
                    @forelse($careers as $career)
                        <div class="p-4 rounded-xl border border-slate-200 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-bold text-sm text-slate-800 dark:text-slate-100">{{ $career->job_title }}</span>
                                    @if($career->is_current)
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">Saat Ini</span>
                                    @endif
                                </div>
                                <p class="text-xs text-slate-600 dark:text-slate-300 mt-0.5">
                                    {{ $career->company_name }}
                                    @if($career->city) &middot; {{ $career->city }} @endif
                                </p>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                                    {{ $career->start_year }} &ndash; {{ $career->is_current ? 'Sekarang' : ($career->end_year ?? '-') }}
                                </p>
                            </div>
                            <form action="{{ route('alumni.careers.destroy', $career) }}" method="POST" onsubmit="return confirm('Hapus riwayat karier ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="h-8 px-3 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 dark:bg-rose-950/40 dark:hover:bg-rose-950/60 dark:text-rose-300 dark:border-rose-800/60 text-xs font-semibold cursor-pointer">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500 dark:text-slate-400 text-center py-4">Belum ada riwayat karier yang ditambahkan.</p>
                    @endforelse
                </div>
            </div>
        </section>
    </div>
</x-app-layout>

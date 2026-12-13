<x-app-layout>
    <x-slot name="header">
        <div class="w-full flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <x-breadcrumb :items="[
                    ['label' => 'Portal Modul', 'route' => route('portal.index')],
                    ['label' => 'MBKM & Praktik Kerja', 'route' => route('mbkm.index')],
                    ['label' => 'Pendaftaran MBKM', 'route' => null],
                ]" />
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                    Pendaftaran MBKM &amp; Kerja Praktik
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    Daftarkan program BKP Kemendikbudristek atau Kerja Praktik Anda untuk diverifikasi Kaprodi dan ditetapkan Dosen Pembimbing Lapangan (DPL).
                </p>
            </div>

            <a href="{{ route('mbkm.index') }}" class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-2 shrink-0">
                &larr; Daftar Kegiatan Saya
            </a>
        </div>
    </x-slot>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 pb-12" x-data="{
        programType: @js(old('program_type', $programs[0]['code'] ?? 'magang')),
        partnerName: @js(old('partner_name', '')),
        partnerLocation: @js(old('partner_location', '')),
        mentorName: @js(old('partner_mentor_name', '')),
        mentorContact: @js(old('partner_mentor_contact', '')),
        onPartnerSelect(e) {
            const opt = e.target.selectedOptions[0];
            if (opt && opt.value) {
                this.partnerName = opt.dataset.name || '';
                this.partnerLocation = opt.dataset.city || '';
                if (opt.dataset.pic) this.mentorName = opt.dataset.pic;
                if (opt.dataset.phone) this.mentorContact = opt.dataset.phone;
            }
        }
    }">
        {{-- Left: Registration Form --}}
        <section class="lg:col-span-8 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800">
                <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Formulir Pengajuan Program</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Lengkapi seluruh data kegiatan dan unggah Letter of Acceptance (LoA) jika sudah tersedia.</p>
            </div>

            <form action="{{ route('mbkm.registrations.store') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-5">
                @csrf

                @if($errors->any())
                    <div class="p-4 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 text-xs text-rose-700 dark:text-rose-300 space-y-1">
                        @foreach($errors->all() as $err)
                            <p>&bull; {{ $err }}</p>
                        @endforeach
                    </div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Periode Akademik</label>
                        <select name="academic_period_id" class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                            @foreach($periods as $p)
                                <option value="{{ $p->id }}" @selected((int) old('academic_period_id', $activePeriod?->id) === (int) $p->id)>{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Jenis Program BKP <span class="text-rose-600">*</span></label>
                        <select name="program_type" x-model="programType" required class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                            @foreach($programs as $prog)
                                <option value="{{ $prog['code'] }}">{{ $prog['name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Judul / Posisi Kegiatan <span class="text-rose-600">*</span></label>
                    <input type="text" name="activity_title" value="{{ old('activity_title') }}" required placeholder="Contoh: Backend Developer Intern - Sistem Informasi ERP"
                           class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                </div>

                <div class="p-4 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-700/80 space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Pilih Mitra Terdaftar (Opsional)</label>
                        <select name="mbkm_partner_id" @change="onPartnerSelect($event)"
                                class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                            <option value="">-- Input Manual Data Mitra di Bawah --</option>
                            @foreach($partners as $pt)
                                <option value="{{ $pt->id }}"
                                        data-name="{{ $pt->name }}"
                                        data-city="{{ $pt->city }}"
                                        data-pic="{{ $pt->contact_person }}"
                                        data-phone="{{ $pt->contact_phone }}"
                                        @selected((string) old('mbkm_partner_id') === (string) $pt->id)>
                                    {{ $pt->name }}{{ $pt->city ? ' (' . $pt->city . ')' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Nama Instansi / Mitra <span class="text-rose-600">*</span></label>
                            <input type="text" name="partner_name" x-model="partnerName" required placeholder="PT / Dinas / Sekolah / Desa Mitra"
                                   class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Lokasi Mitra</label>
                            <input type="text" name="partner_location" x-model="partnerLocation" placeholder="Kab. Subang / Bandung / Remote"
                                   class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Nama Pembimbing Lapangan</label>
                            <input type="text" name="partner_mentor_name" x-model="mentorName" placeholder="Nama mentor dari instansi mitra"
                                   class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Kontak Pembimbing Lapangan</label>
                            <input type="text" name="partner_mentor_contact" x-model="mentorContact" placeholder="No. HP / Email mentor"
                                   class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Tanggal Mulai <span class="text-rose-600">*</span></label>
                        <input type="date" name="start_date" value="{{ old('start_date') }}" required
                               class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Tanggal Selesai <span class="text-rose-600">*</span></label>
                        <input type="date" name="end_date" value="{{ old('end_date') }}" required
                               class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Deskripsi Singkat Kegiatan</label>
                    <textarea name="description" rows="3" placeholder="Uraikan ruang lingkup pekerjaan, proyek, atau kompetensi yang akan dicapai..."
                              class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 p-3.5">{{ old('description') }}</textarea>
                </div>

                <div class="p-4 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-700/80 space-y-4">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">Berkas Persyaratan Pendaftaran</p>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Surat Penerimaan / LoA (PDF/JPG/PNG, maks 5MB)</label>
                            <input type="file" name="loa_file" accept=".pdf,.jpg,.jpeg,.png"
                                   class="w-full text-xs text-slate-600 dark:text-slate-300 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-white dark:file:bg-slate-900 file:text-slate-700 dark:file:text-slate-200">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Curriculum Vitae / CV (PDF/JPG/PNG, maks 5MB)</label>
                            <input type="file" name="cv_file" accept=".pdf,.jpg,.jpeg,.png"
                                   class="w-full text-xs text-slate-600 dark:text-slate-300 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-white dark:file:bg-slate-900 file:text-slate-700 dark:file:text-slate-200">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Surat Kesanggupan (PDF/JPG/PNG, maks 5MB)</label>
                            <input type="file" name="commitment_letter_file" accept=".pdf,.jpg,.jpeg,.png"
                                   class="w-full text-xs text-slate-600 dark:text-slate-300 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-white dark:file:bg-slate-900 file:text-slate-700 dark:file:text-slate-200">
                        </div>

                        <div x-show="programType === 'wirausaha' || programType === 'studi_independen'" x-cloak>
                            <label class="block text-xs font-semibold text-orange-700 dark:text-orange-300 mb-1">Proposal Rencana (Khusus Kewirausahaan &amp; Proyek Independen, PDF/DOC/DOCX, maks 10MB)</label>
                            <input type="file" name="proposal_file" accept=".pdf,.doc,.docx"
                                   class="w-full text-xs text-slate-600 dark:text-slate-300 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-orange-50 dark:file:bg-orange-950/60 file:text-orange-700 dark:file:text-orange-300">
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 dark:border-slate-800 flex items-center justify-end gap-2.5">
                    <a href="{{ route('mbkm.index') }}"
                       class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center">
                        Batal
                    </a>
                    <button type="submit"
                            class="h-10 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">
                        Kirim Pendaftaran MBKM
                    </button>
                </div>
            </form>
        </section>

        {{-- Right: Workflow Guide --}}
        <aside class="lg:col-span-4 space-y-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm space-y-4">
                <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Alur Pelaksanaan MBKM &amp; KP</h3>
                <ol class="space-y-3 text-xs">
                    <li class="flex gap-3">
                        <span class="w-6 h-6 rounded-lg bg-orange-50 dark:bg-orange-950/50 text-orange-700 dark:text-orange-300 font-bold flex items-center justify-center shrink-0">1</span>
                        <div>
                            <p class="font-semibold text-slate-800 dark:text-slate-100">Ajukan Pendaftaran</p>
                            <p class="text-slate-500 dark:text-slate-400">Isi formulir ini dan lampirkan LoA / surat penerimaan dari mitra.</p>
                        </div>
                    </li>
                    <li class="flex gap-3">
                        <span class="w-6 h-6 rounded-lg bg-blue-50 dark:bg-blue-950/50 text-blue-700 dark:text-blue-300 font-bold flex items-center justify-center shrink-0">2</span>
                        <div>
                            <p class="font-semibold text-slate-800 dark:text-slate-100">Verifikasi &amp; Penetapan DPL</p>
                            <p class="text-slate-500 dark:text-slate-400">Kaprodi memverifikasi berkas dan menetapkan Dosen Pembimbing Lapangan.</p>
                        </div>
                    </li>
                    <li class="flex gap-3">
                        <span class="w-6 h-6 rounded-lg bg-amber-50 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300 font-bold flex items-center justify-center shrink-0">3</span>
                        <div>
                            <p class="font-semibold text-slate-800 dark:text-slate-100">Pengisian Logbook Kegiatan</p>
                            <p class="text-slate-500 dark:text-slate-400">Catat aktivitas harian/mingguan selama program berlangsung untuk divalidasi DPL &amp; Mitra.</p>
                        </div>
                    </li>
                    <li class="flex gap-3">
                        <span class="w-6 h-6 rounded-lg bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 font-bold flex items-center justify-center shrink-0">4</span>
                        <div>
                            <p class="font-semibold text-slate-800 dark:text-slate-100">Laporan Akhir &amp; Konversi SKS</p>
                            <p class="text-slate-500 dark:text-slate-400">Unggah laporan akhir &amp; sertifikat, lalu unduh Lembar Konversi SKS PDF.</p>
                        </div>
                    </li>
                </ol>
            </div>
        </aside>
    </div>
</x-app-layout>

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
                    Daftarkan program BKP Kemendikbudristek atau Kerja Praktik Anda untuk diverifikasi Kaprodi dan ditetapkan Pembimbing 1 &amp; Pembimbing 2.
                </p>
            </div>
        </div>
    </x-slot>

    <div class="w-full pb-12 space-y-5" x-data="{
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
        @if(session('error'))
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 flex items-center gap-3">
                <span class="w-8 h-8 rounded-full bg-rose-100 dark:bg-rose-900/60 text-rose-700 dark:text-rose-300 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </span>
                <p class="text-xs sm:text-sm font-semibold text-rose-800 dark:text-rose-200">{{ session('error') }}</p>
            </div>
        @endif

        @if($existingActiveRegistration)
            @php $activeBadge = $existingActiveRegistration->status_badge; @endphp
            <section class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 border-l-4 border-l-amber-500 rounded-2xl p-6 shadow-sm space-y-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="space-y-1">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-amber-50 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60">
                            Pendaftaran Dibatasi (1 Program per Semester)
                        </span>
                        <h2 class="text-lg font-bold text-slate-800 dark:text-slate-100">Anda Sudah Terdaftar / Sedang Mengikuti MBKM di Semester Ini</h2>
                        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                            Mahasiswa yang sedang mengikuti atau memiliki pengajuan aktif pada periode berjalan tidak dapat melakukan pendaftaran MBKM lagi di semester yang sama.
                        </p>
                    </div>
                    <x-status-badge :type="$activeBadge['type']" :label="$activeBadge['label']" />
                </div>

                <div class="p-4 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
                    <div>
                        <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Periode Akademik</p>
                        <p class="font-bold text-slate-800 dark:text-slate-100 mt-0.5">{{ $existingActiveRegistration->academicPeriod?->name ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Program BKP</p>
                        <p class="font-bold text-slate-800 dark:text-slate-100 mt-0.5">{{ $existingActiveRegistration->program_label }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Kegiatan</p>
                        <p class="font-bold text-slate-800 dark:text-slate-100 mt-0.5">{{ $existingActiveRegistration->activity_title }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Instansi / Mitra</p>
                        <p class="font-bold text-slate-800 dark:text-slate-100 mt-0.5">{{ $existingActiveRegistration->partner_name }}</p>
                    </div>
                </div>

                <div class="pt-2 flex flex-wrap items-center gap-3">
                    <a href="{{ route('mbkm.registrations.show', $existingActiveRegistration) }}"
                       class="h-10 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-2 transition-colors">
                        <span>Buka Workspace Kegiatan Saya &rarr;</span>
                    </a>
                    <a href="{{ route('mbkm.index') }}"
                       class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center transition-colors">
                        Kembali ke Dashboard MBKM
                    </a>
                </div>
            </section>
        @else
        <section class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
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
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Nama PIC Mitra (Opsional)</label>
                            <input type="text" name="partner_mentor_name" x-model="mentorName" placeholder="Nama penanggung jawab dari instansi mitra"
                                   class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3.5">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Kontak PIC Mitra (Opsional)</label>
                            <input type="text" name="partner_mentor_contact" x-model="mentorContact" placeholder="No. HP / Email PIC mitra"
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
        @endif
    </div>
</x-app-layout>

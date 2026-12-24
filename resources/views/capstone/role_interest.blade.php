<x-app-layout>
    @php
        $pageTitle = $user->role === 'mahasiswa' ? 'Minat Peran Mahasiswa' : 'Hasil Minat Peran Mahasiswa';
    @endphp
    <x-slot name="header">
        <div class="w-full flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <x-breadcrumb :items="[
                    ['label' => 'Portal Modul', 'route' => route('portal.index')],
                    ['label' => 'Bimbingan Capstone Project', 'route' => route('capstone.index')],
                    ['label' => $pageTitle, 'route' => null],
                ]" />
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                    {{ $pageTitle }}
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    @if($user->role === 'mahasiswa')
                        Lengkapi form kesesuaian minat, tingkat keahlian teknis, dan pengalaman proyek IT untuk pemetaan tim Capstone Project.
                    @else
                        Rekap minat peran, profil keahlian teknis (skala 1&ndash;5), dan pengalaman proyek IT mahasiswa untuk pembentukan tim Capstone Project.
                    @endif
                </p>
            </div>
            @if($activePeriod)
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 shadow-2xs shrink-0 w-fit">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                    Periode: {{ $activePeriod->name }}
                </span>
            @endif
        </div>
    </x-slot>

    <div class="w-full pb-12 space-y-6">
        @if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 flex items-center gap-3">
                <span class="w-8 h-8 rounded-full bg-emerald-100 dark:bg-emerald-900/60 text-emerald-700 dark:text-emerald-300 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                </span>
                <p class="text-xs sm:text-sm font-semibold text-emerald-800 dark:text-emerald-200">{{ session('success') }}</p>
            </div>
        @endif

        @if(session('error'))
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 flex items-center gap-3">
                <span class="w-8 h-8 rounded-full bg-rose-100 dark:bg-rose-900/60 text-rose-700 dark:text-rose-300 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z" /></svg>
                </span>
                <p class="text-xs sm:text-sm font-semibold text-rose-800 dark:text-rose-200">{{ session('error') }}</p>
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 space-y-1">
                <p class="text-xs font-bold text-rose-800 dark:text-rose-200">Mohon periksa kembali isian form:</p>
                <ul class="list-disc list-inside text-xs text-rose-700 dark:text-rose-300 space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if($user->role === 'mahasiswa')
            @php
                $selectedRole = old('preferred_role', $interest?->preferred_role ?? '');
                $hasExpValue = old('has_it_experience', $interest ? ($interest->has_it_experience ? '1' : '0') : '0');
                $isLocked = $interest !== null && ! $interest->is_unlocked;
                $skillScaleLabels = [
                    1 => 'Tidak Bisa',
                    2 => 'Kurang Mahir',
                    3 => 'Cukup Mahir',
                    4 => 'Mahir',
                    5 => 'Sangat Mahir',
                ];
            @endphp

            @if($isLocked)
                {{-- Status Terkunci --}}
                <div class="p-4 sm:p-5 rounded-2xl bg-blue-50/70 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-800/60 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-start gap-3 min-w-0">
                        <span class="w-10 h-10 rounded-xl bg-blue-100 dark:bg-blue-900/50 text-blue-700 dark:text-blue-300 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                        </span>
                        <div class="min-w-0 space-y-0.5">
                            <p class="text-xs sm:text-sm font-bold text-blue-900 dark:text-blue-100">Formulir Minat Peran Sudah Terisi &amp; Terkunci</p>
                            <p class="text-xs text-blue-800/90 dark:text-blue-300 leading-relaxed">
                                Terakhir disimpan: {{ $interest->submitted_at?->locale('id')->translatedFormat('d M Y H:i') ?? $interest->updated_at->locale('id')->translatedFormat('d M Y H:i') }} WIB.
                                Karena formulir hanya dapat diisi <strong>1 kali</strong>, Anda tidak dapat mengubah minat dan peran secara mandiri. Ajukan buka kunci kepada <strong>Dosen Pembimbing</strong> atau <strong>Kaprodi/Admin</strong> apabila diperlukan perubahan.
                            </p>
                        </div>
                    </div>
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border {{ $interest->role_badge_class }} shrink-0">
                        {{ $interest->role_label }}
                    </span>
                </div>

                {{-- Card Pengajuan Buka Kunci Perubahan --}}
                <section class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100 dark:border-slate-800">
                        <div>
                            <h2 class="text-sm sm:text-base font-bold text-slate-800 dark:text-slate-100">Pengajuan Buka Kunci Perubahan</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Sampaikan alasan perubahan agar dapat ditinjau oleh Dosen Pembimbing atau Kaprodi/Admin.</p>
                        </div>
                        @if($interest->reopen_requested_at)
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60 shrink-0">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                Menunggu Persetujuan
                            </span>
                        @endif
                    </div>

                    @if($interest->reopen_requested_at)
                        <div class="p-4 rounded-xl bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/60 space-y-1.5">
                            <p class="text-xs font-bold text-amber-900 dark:text-amber-200">
                                Pengajuan terkirim pada {{ $interest->reopen_requested_at->locale('id')->translatedFormat('d M Y H:i') }} WIB
                            </p>
                            <p class="text-xs text-amber-800 dark:text-amber-300 leading-relaxed">
                                <span class="font-semibold">Alasan:</span> {{ $interest->reopen_reason }}
                            </p>
                            <p class="text-[11px] text-amber-700 dark:text-amber-400 pt-1">
                                Mohon tunggu hingga Dosen Pembimbing atau Kaprodi/Admin menyetujui dan membuka kunci formulir Anda.
                            </p>
                        </div>
                    @else
                        <form method="POST" action="{{ route('capstone.role-interest.request-reopen') }}" class="space-y-3">
                            @csrf
                            <div>
                                <label for="reopen_reason" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">
                                    Alasan Pengajuan Buka Kunci <span class="text-rose-600">*</span>
                                </label>
                                <textarea
                                    id="reopen_reason"
                                    name="reopen_reason"
                                    rows="3"
                                    required
                                    minlength="5"
                                    maxlength="500"
                                    placeholder="Jelaskan secara singkat alasan Anda perlu mengubah minat peran atau keahlian teknis..."
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs sm:text-sm text-slate-800 dark:text-slate-100 placeholder:text-slate-400 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                                >{{ old('reopen_reason') }}</textarea>
                            </div>
                            <div class="flex justify-end">
                                <button
                                    type="submit"
                                    class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-2 transition-colors cursor-pointer"
                                >
                                    <svg class="w-4 h-4 text-orange-600 dark:text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z" /></svg>
                                    <span>Ajukan Buka Kunci ke Dosen / Kaprodi</span>
                                </button>
                            </div>
                        </form>
                    @endif
                </section>

                {{-- Ringkasan Isian Anda (Terkunci / Read-Only) --}}
                <section class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm space-y-5">
                    <div class="pb-3 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-sm sm:text-base font-bold text-slate-800 dark:text-slate-100">Ringkasan Isian Anda</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Data berikut tersimpan secara permanen (mode baca saja).</p>
                        </div>
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                            Terkunci
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                        <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-700/80">
                            <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Nama Lengkap</p>
                            <p class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100 mt-0.5">{{ $interest->full_name }}</p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-700/80">
                            <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">NPM</p>
                            <p class="text-xs sm:text-sm font-mono font-bold text-slate-800 dark:text-slate-100 mt-0.5">{{ $interest->npm }}</p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-700/80">
                            <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Email</p>
                            <p class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100 mt-0.5 break-all">{{ $interest->email }}</p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-700/80">
                            <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Nomor WhatsApp</p>
                            <p class="text-xs sm:text-sm font-mono font-bold text-slate-800 dark:text-slate-100 mt-0.5">{{ $interest->whatsapp }}</p>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Minat Peran Utama</p>
                        <div class="p-4 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 flex flex-wrap items-center justify-between gap-3">
                            <div class="space-y-1">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border {{ $interest->role_badge_class }}">
                                    {{ $interest->role_label }}
                                </span>
                                <p class="text-xs text-slate-600 dark:text-slate-300">{{ $roleDescriptions[$interest->preferred_role] ?? '' }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Skor Keahlian Teknis (Skala 1&ndash;5)</p>
                        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                            @php
                                $skillSummary = [
                                    ['code' => 'K', 'label' => 'Koding', 'value' => $interest->skill_coding, 'box' => 'bg-blue-50/70 dark:bg-blue-950/30 border-blue-200 dark:border-blue-800/60', 'text' => 'text-blue-800 dark:text-blue-200', 'sub' => 'text-blue-700 dark:text-blue-300'],
                                    ['code' => 'PM', 'label' => 'Project Manager', 'value' => $interest->skill_project_manager, 'box' => 'bg-amber-50/70 dark:bg-amber-950/30 border-amber-200 dark:border-amber-800/60', 'text' => 'text-amber-800 dark:text-amber-200', 'sub' => 'text-amber-700 dark:text-amber-300'],
                                    ['code' => 'SA', 'label' => 'System / Business Analyst', 'value' => $interest->skill_analyst, 'box' => 'bg-emerald-50/70 dark:bg-emerald-950/30 border-emerald-200 dark:border-emerald-800/60', 'text' => 'text-emerald-800 dark:text-emerald-200', 'sub' => 'text-emerald-700 dark:text-emerald-300'],
                                    ['code' => 'UX', 'label' => 'UI/UX Designer', 'value' => $interest->skill_uiux, 'box' => 'bg-rose-50/70 dark:bg-rose-950/30 border-rose-200 dark:border-rose-800/60', 'text' => 'text-rose-800 dark:text-rose-200', 'sub' => 'text-rose-700 dark:text-rose-300'],
                                ];
                            @endphp
                            @foreach($skillSummary as $sk)
                                <div class="p-3.5 rounded-xl border {{ $sk['box'] }} space-y-1">
                                    <p class="text-[11px] font-semibold {{ $sk['sub'] }}">{{ $sk['label'] }} ({{ $sk['code'] }})</p>
                                    <p class="text-xl font-extrabold {{ $sk['text'] }} tabular-nums">
                                        {{ $sk['value'] }}<span class="text-xs font-semibold opacity-75">/5</span>
                                    </p>
                                    <p class="text-[11px] font-medium {{ $sk['sub'] }}">{{ $skillScaleLabels[$sk['value']] ?? '-' }}</p>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="space-y-2">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Pengalaman Proyek IT</p>
                        <div class="p-4 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 space-y-1">
                            @if($interest->has_it_experience)
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">Pernah (Ya)</span>
                                @if($interest->experience_role)
                                    <p class="text-xs sm:text-sm text-slate-700 dark:text-slate-200 pt-1">{{ $interest->experience_role }}</p>
                                @endif
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700">Belum Pernah (Tidak)</span>
                            @endif
                        </div>
                    </div>
                </section>
            @else
                @if($interest && $interest->is_unlocked)
                    <div class="p-4 sm:p-5 rounded-2xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/60 flex items-start gap-3">
                        <span class="w-10 h-10 rounded-xl bg-emerald-100 dark:bg-emerald-900/50 text-emerald-700 dark:text-emerald-300 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z" /></svg>
                        </span>
                        <div class="min-w-0 space-y-0.5">
                            <p class="text-xs sm:text-sm font-bold text-emerald-900 dark:text-emerald-100">Akses Perubahan Dibuka</p>
                            <p class="text-xs text-emerald-800/90 dark:text-emerald-300 leading-relaxed">
                                Dibuka oleh <strong>{{ $interest->unlockedBy?->name ?? 'Dosen Pembimbing / Kaprodi' }}</strong>
                                @if($interest->unlocked_at)
                                    pada {{ $interest->unlocked_at->locale('id')->translatedFormat('d M Y H:i') }} WIB.
                                @endif
                                Setelah Anda menyimpan perubahan di bawah, formulir akan otomatis <strong>dikunci kembali</strong>.
                            </p>
                        </div>
                    </div>
                @else
                    <div class="p-4 sm:p-5 rounded-2xl bg-amber-50/80 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/60 flex items-start gap-3">
                        <span class="w-10 h-10 rounded-xl bg-amber-100 dark:bg-amber-900/50 text-amber-700 dark:text-amber-300 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z" /></svg>
                        </span>
                        <div class="min-w-0 space-y-0.5">
                            <p class="text-xs sm:text-sm font-bold text-amber-900 dark:text-amber-100">Perhatian: Formulir ini hanya dapat diisi 1 kali.</p>
                            <p class="text-xs text-amber-800/90 dark:text-amber-300 leading-relaxed">
                                Pastikan seluruh data identitas, pilihan minat peran, dan skor keahlian teknis sudah benar sebelum mengirim. Setelah disimpan, data akan <strong>terkunci otomatis</strong> dan tidak dapat diubah sendiri kecuali melalui pengajuan buka kunci ke <strong>Dosen Pembimbing</strong> atau <strong>Kaprodi/Admin</strong>.
                            </p>
                        </div>
                    </div>
                @endif

                {{-- Petunjuk Pengisian & Keterangan Skala --}}
                <section class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
                    <div class="flex items-start gap-3">
                        <span class="w-10 h-10 rounded-xl bg-orange-50 dark:bg-orange-950/40 border border-orange-200/80 dark:border-orange-800/60 text-orange-600 dark:text-orange-400 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        </span>
                        <div class="space-y-2 min-w-0">
                            <h2 class="text-sm sm:text-base font-bold text-slate-800 dark:text-slate-100">Petunjuk Pengisian Formulir</h2>
                            <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                                Formulir ini bertujuan untuk memetakan minat dan keahlian mahasiswa sebagai dasar penentuan peran dalam Capstone Project. Data yang dikumpulkan akan digunakan untuk membantu pembentukan tim yang seimbang dan sesuai kompetensi, meliputi peran:
                            </p>
                            <div class="flex flex-wrap gap-2 pt-0.5">
                                @foreach($roles as $roleLabel)
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-50 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700">
                                        {{ $roleLabel }}
                                    </span>
                                @endforeach
                            </div>
                            <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                                Mahasiswa diminta mengisi formulir ini dengan jujur dan sesuai kemampuan agar pembagian peran dan tim Capstone Project dapat berjalan optimal. Seluruh data yang diberikan hanya digunakan untuk keperluan akademik dan tidak disebarluaskan di luar kepentingan Capstone Project.
                            </p>
                            <p class="text-xs sm:text-sm font-medium text-slate-700 dark:text-slate-200 leading-relaxed">
                                Mohon pastikan seluruh pertanyaan diisi dengan lengkap sebelum mengirimkan formulir. <strong>Pengisian hanya dapat dilakukan 1 kali</strong> dan akan dikunci setelah dikirim. Terima kasih atas partisipasi dan kerja samanya.
                            </p>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-slate-100 dark:border-slate-800 space-y-2.5">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            Keterangan Skala Linear Pengukuran Keahlian Teknis
                        </p>
                        <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
                            @foreach([1 => 'Tidak Bisa', 2 => 'Kurang Mahir', 3 => 'Cukup Mahir', 4 => 'Mahir', 5 => 'Sangat Mahir'] as $scaleVal => $scaleText)
                                <div class="px-3 py-2 rounded-xl bg-slate-50/80 dark:bg-slate-800/50 border border-slate-200/80 dark:border-slate-700/80 flex items-center gap-2 text-xs">
                                    <span class="w-6 h-6 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-orange-600 dark:text-orange-400 font-bold flex items-center justify-center shrink-0 tabular-nums">{{ $scaleVal }}</span>
                                    <span class="font-semibold text-slate-700 dark:text-slate-200 leading-tight">{{ $scaleText }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>

                <form
                    method="POST"
                    action="{{ route('capstone.role-interest.store') }}"
                    class="w-full space-y-5"
                    x-data="{
                        preferredRole: @js((string) $selectedRole),
                        hasExp: @js((string) $hasExpValue),
                        skills: {
                            skill_coding: @js((string) old('skill_coding', $interest?->skill_coding ?? '')),
                            skill_project_manager: @js((string) old('skill_project_manager', $interest?->skill_project_manager ?? '')),
                            skill_analyst: @js((string) old('skill_analyst', $interest?->skill_analyst ?? '')),
                            skill_uiux: @js((string) old('skill_uiux', $interest?->skill_uiux ?? '')),
                        }
                    }"
                >
                    @csrf

                    {{-- Section 1: Identitas Mahasiswa --}}
                    <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
                        <div class="pb-3 border-b border-slate-100 dark:border-slate-800">
                            <h2 class="text-sm sm:text-base font-bold text-slate-800 dark:text-slate-100">Data Identitas Mahasiswa</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Pastikan informasi kontak berikut aktif dan benar untuk keperluan koordinasi tim.</p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="full_name" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">
                                    Nama Lengkap <span class="text-rose-600">*</span>
                                </label>
                                <input
                                    id="full_name"
                                    type="text"
                                    name="full_name"
                                    value="{{ old('full_name', $interest?->full_name ?? $user->name) }}"
                                    required
                                    class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs sm:text-sm text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                                />
                            </div>

                            <div>
                                <label for="npm" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">
                                    NPM <span class="text-rose-600">*</span>
                                </label>
                                <input
                                    id="npm"
                                    type="text"
                                    name="npm"
                                    value="{{ old('npm', $interest?->npm ?? $user->identifier) }}"
                                    required
                                    class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs sm:text-sm font-mono text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                                />
                            </div>

                            <div>
                                <label for="email" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">
                                    Email <span class="text-rose-600">*</span>
                                </label>
                                <input
                                    id="email"
                                    type="email"
                                    name="email"
                                    value="{{ old('email', $interest?->email ?? $user->email) }}"
                                    required
                                    class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs sm:text-sm text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                                />
                            </div>

                            <div>
                                <label for="whatsapp" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">
                                    Nomor WhatsApp <span class="text-rose-600">*</span>
                                </label>
                                <input
                                    id="whatsapp"
                                    type="text"
                                    name="whatsapp"
                                    value="{{ old('whatsapp', $interest?->whatsapp ?? $user->phone) }}"
                                    placeholder="Contoh: 081234567890"
                                    required
                                    class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs sm:text-sm font-mono text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                                />
                            </div>
                        </div>
                    </section>

                    {{-- Section 2: Minat Peran --}}
                    <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
                        <div class="pb-3 border-b border-slate-100 dark:border-slate-800">
                            <h2 class="text-sm sm:text-base font-bold text-slate-800 dark:text-slate-100">
                                Minat Peran <span class="text-rose-600">*</span>
                            </h2>
                            <p class="text-xs italic text-slate-500 dark:text-slate-400 mt-0.5">Peran apa yang paling ingin Anda ambil dalam Capstone Project?</p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @foreach($roles as $roleKey => $roleLabel)
                                <label
                                    :class="preferredRole === @js($roleKey) ? 'border-orange-500 bg-orange-50/60 dark:bg-orange-950/30 ring-2 ring-orange-500/15' : 'border-slate-200 dark:border-slate-700 hover:border-slate-300 dark:hover:border-slate-600 bg-white dark:bg-slate-900'"
                                    class="relative flex items-start gap-3 p-4 rounded-xl border cursor-pointer transition-all"
                                >
                                    <input
                                        type="radio"
                                        name="preferred_role"
                                        value="{{ $roleKey }}"
                                        x-model="preferredRole"
                                        required
                                        class="mt-0.5 text-orange-600 border-slate-300 dark:border-slate-600 focus:ring-orange-500"
                                    />
                                    <div class="min-w-0">
                                        <span class="block text-sm font-bold text-slate-800 dark:text-slate-100">{{ $roleLabel }}</span>
                                        <span class="block text-xs text-slate-500 dark:text-slate-400 mt-0.5 leading-relaxed">{{ $roleDescriptions[$roleKey] ?? '' }}</span>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </section>

                    {{-- Section 3: Keahlian Teknis (Skala 1-5) --}}
                    <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm space-y-5">
                        <div class="pb-3 border-b border-slate-100 dark:border-slate-800">
                            <h2 class="text-sm sm:text-base font-bold text-slate-800 dark:text-slate-100">Penilaian Keahlian Teknis</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Nilai kemampuan Anda pada setiap peran menggunakan skala 1 (Tidak Bisa) hingga 5 (Sangat Mahir).</p>
                        </div>

                        <div class="space-y-4">
                            @foreach($skillFields as $fieldKey => $fieldLabel)
                                <div class="p-4 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 space-y-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <p class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100">
                                            {{ $fieldLabel }} <span class="text-rose-600">*</span>
                                        </p>
                                        <span x-show="skills.{{ $fieldKey }}" x-cloak class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-orange-50 text-orange-700 border border-orange-200 dark:bg-orange-950/50 dark:text-orange-300 dark:border-orange-800/60 tabular-nums">
                                            Skor: <span x-text="skills.{{ $fieldKey }}"></span>/5
                                        </span>
                                    </div>

                                    <div class="grid grid-cols-5 gap-2 sm:gap-3">
                                        @foreach($skillScaleLabels as $score => $scoreLabel)
                                            <label
                                                :class="skills.{{ $fieldKey }} === '{{ $score }}' ? 'bg-orange-600 border-orange-600 text-white shadow-sm' : 'bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:border-orange-400 dark:hover:border-orange-500'"
                                                class="py-2.5 px-2 rounded-xl border flex flex-col items-center justify-center text-center gap-0.5 cursor-pointer transition-all"
                                            >
                                                <input
                                                    type="radio"
                                                    name="{{ $fieldKey }}"
                                                    value="{{ $score }}"
                                                    x-model="skills.{{ $fieldKey }}"
                                                    required
                                                    class="sr-only"
                                                />
                                                <span class="text-sm font-bold tabular-nums">{{ $score }}</span>
                                                <span :class="skills.{{ $fieldKey }} === '{{ $score }}' ? 'text-orange-100' : 'text-slate-500 dark:text-slate-400'" class="hidden sm:block text-[11px] font-medium leading-tight">{{ $scoreLabel }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                    <div class="flex sm:hidden items-center justify-between text-[11px] text-slate-500 dark:text-slate-400">
                                        <span>1 = Tidak Bisa</span>
                                        <span>5 = Sangat Mahir</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </section>

                    {{-- Section 4: Pengalaman Proyek IT --}}
                    <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
                        <div class="pb-3 border-b border-slate-100 dark:border-slate-800">
                            <h2 class="text-sm sm:text-base font-bold text-slate-800 dark:text-slate-100">
                                Pengalaman <span class="text-rose-600">*</span>
                            </h2>
                            <p class="text-xs italic text-slate-500 dark:text-slate-400 mt-0.5">Pernah ikut proyek IT?</p>
                        </div>

                        <div class="flex flex-wrap gap-3">
                            <label
                                :class="hasExp === '1' ? 'border-orange-500 bg-orange-50/60 dark:bg-orange-950/30 text-orange-800 dark:text-orange-200 ring-2 ring-orange-500/15' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200'"
                                class="h-10 px-4 rounded-xl border inline-flex items-center gap-2 text-xs sm:text-sm font-semibold cursor-pointer transition-all"
                            >
                                <input type="radio" name="has_it_experience" value="1" x-model="hasExp" required class="text-orange-600 focus:ring-orange-500" />
                                <span>Ya</span>
                            </label>

                            <label
                                :class="hasExp === '0' ? 'border-orange-500 bg-orange-50/60 dark:bg-orange-950/30 text-orange-800 dark:text-orange-200 ring-2 ring-orange-500/15' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200'"
                                class="h-10 px-4 rounded-xl border inline-flex items-center gap-2 text-xs sm:text-sm font-semibold cursor-pointer transition-all"
                            >
                                <input type="radio" name="has_it_experience" value="0" x-model="hasExp" required class="text-orange-600 focus:ring-orange-500" />
                                <span>Tidak</span>
                            </label>
                        </div>

                        <div x-show="hasExp === '1'" x-cloak x-transition.opacity class="pt-1">
                            <label for="experience_role" class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">
                                Jika Ya, sebagai apa? <span class="text-rose-600">*</span>
                            </label>
                            <input
                                id="experience_role"
                                type="text"
                                name="experience_role"
                                value="{{ old('experience_role', $interest?->experience_role) }}"
                                :required="hasExp === '1'"
                                placeholder="Jelaskan peran Anda (mis. Backend Developer di proyek sistem informasi klinik)"
                                class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs sm:text-sm text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                            />
                        </div>
                    </section>

                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1">
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            @if($interest)
                                Setelah disimpan, formulir akan otomatis dikunci kembali.
                            @else
                                Pastikan semua data benar — formulir hanya bisa diisi 1 kali.
                            @endif
                        </p>
                        <button
                            type="submit"
                            class="h-11 px-6 rounded-xl bg-orange-600 hover:bg-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 text-white text-sm font-semibold shadow-sm inline-flex items-center justify-center gap-2 transition-colors cursor-pointer shrink-0"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                            <span>{{ $interest ? 'Simpan Perubahan & Kunci Kembali' : 'Simpan Minat Peran' }}</span>
                        </button>
                    </div>
                </form>
            @endif
        @else
            {{-- Recap View for Kaprodi / Admin / Dosen --}}
            @if(($pendingReopenCount ?? 0) > 0)
                <div class="p-4 rounded-2xl bg-amber-50/80 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/60 flex items-center gap-3">
                    <span class="w-9 h-9 rounded-xl bg-amber-100 dark:bg-amber-900/50 text-amber-700 dark:text-amber-300 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z" /></svg>
                    </span>
                    <p class="text-xs sm:text-sm font-semibold text-amber-900 dark:text-amber-200">
                        Terdapat {{ $pendingReopenCount }} pengajuan buka kunci minat peran mahasiswa yang menunggu persetujuan.
                    </p>
                </div>
            @endif

            <section class="grid grid-cols-2 lg:grid-cols-5 gap-4">
                <a href="{{ route('capstone.role-interest.index', array_filter(['period_id' => $filters['period_id']])) }}"
                   class="bg-white dark:bg-slate-900 border rounded-2xl p-4 shadow-sm transition-colors hover:border-orange-300 dark:hover:border-orange-700 {{ $filters['role'] === '' ? 'border-orange-300 dark:border-orange-700 ring-2 ring-orange-500/15' : 'border-slate-200 dark:border-slate-800' }}">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Responden</p>
                    <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-1 tabular-nums">{{ $roleStats['total'] }}</p>
                </a>
                @foreach($roles as $roleKey => $roleLabel)
                    <a href="{{ route('capstone.role-interest.index', array_filter(['period_id' => $filters['period_id'], 'role' => $roleKey])) }}"
                       class="bg-white dark:bg-slate-900 border rounded-2xl p-4 shadow-sm transition-colors hover:border-orange-300 dark:hover:border-orange-700 {{ $filters['role'] === $roleKey ? 'border-orange-300 dark:border-orange-700 ring-2 ring-orange-500/15' : 'border-slate-200 dark:border-slate-800' }}">
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400 truncate">{{ $roleLabel }}</p>
                        <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-1 tabular-nums">{{ $roleStats[$roleKey] ?? 0 }}</p>
                    </a>
                @endforeach
            </section>

            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="p-4 sm:px-6 sm:py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Daftar Isian Minat Peran Mahasiswa</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Gunakan data ini untuk memetakan komposisi tim Capstone Project yang seimbang.</p>
                    </div>
                    <a href="{{ route('capstone.role-interest.export', request()->query()) }}"
                       class="h-10 px-4 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:hover:bg-emerald-900/50 dark:text-emerald-300 dark:border-emerald-800/60 text-xs font-semibold inline-flex items-center justify-center gap-1.5 shrink-0 transition-colors">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                        <span>Export Excel (CSV)</span>
                    </a>
                </div>

                <form method="GET" action="{{ route('capstone.role-interest.index') }}" class="px-4 sm:px-6 py-3.5 border-t border-b border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40 flex flex-wrap items-center gap-2.5">
                    <div class="relative w-full sm:w-64 lg:w-72">
                        <svg class="w-4 h-4 text-slate-400 pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                        <input type="text" name="search" value="{{ $filters['search'] }}" placeholder="Cari nama, NPM, atau email..." class="w-full h-10 pl-10 pr-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 placeholder:text-slate-400 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20" />
                        @if($filters['search'] !== '')
                            <button type="button" onclick="this.previousElementSibling.value=''; this.form.submit();" aria-label="Hapus pencarian" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                            </button>
                        @endif
                    </div>
                    <select name="period_id" onchange="this.form.submit()" class="w-full sm:w-auto min-w-[180px] h-10 pl-3.5 pr-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200">
                        <option value="">Semua Periode</option>
                        @foreach($periods as $p)
                            <option value="{{ $p->id }}" @selected($filters['period_id'] === (string) $p->id)>{{ $p->name }}</option>
                        @endforeach
                    </select>
                    <select name="role" onchange="this.form.submit()" class="w-full sm:w-auto min-w-[190px] h-10 pl-3.5 pr-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200">
                        <option value="">Semua Minat Peran</option>
                        @foreach($roles as $roleKey => $roleLabel)
                            <option value="{{ $roleKey }}" @selected($filters['role'] === $roleKey)>{{ $roleLabel }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">Filter</button>
                    @if($filters['search'] !== '' || $filters['period_id'] !== '' || $filters['role'] !== '')
                        <a href="{{ route('capstone.role-interest.index') }}" class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center">Reset</a>
                    @endif
                </form>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-left text-xs">
                        <thead class="bg-slate-50/70 dark:bg-slate-800/50">
                            <tr>
                                <th class="px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Mahasiswa</th>
                                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Kontak</th>
                                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Minat Peran</th>
                                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-center">Skor Keahlian (K / PM / SA / UX)</th>
                                <th class="px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Pengalaman Proyek IT</th>
                                <th class="px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($interests as $item)
                                @php $waNumber = \App\Helpers\PhoneHelper::formatForWhatsApp($item->whatsapp); @endphp
                                <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/30">
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        <p class="font-bold text-slate-800 dark:text-slate-100">{{ $item->full_name }}</p>
                                        <p class="text-[11px] font-mono text-slate-500 dark:text-slate-400">{{ $item->npm }}</p>
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        <p class="text-slate-700 dark:text-slate-200">{{ $item->email }}</p>
                                        @if($waNumber)
                                            <a href="https://wa.me/{{ $waNumber }}" target="_blank" rel="noopener noreferrer" class="text-[11px] font-mono font-semibold text-emerald-700 dark:text-emerald-400 hover:underline">
                                                {{ $item->whatsapp }}
                                            </a>
                                        @else
                                            <p class="text-[11px] font-mono text-slate-500 dark:text-slate-400">{{ $item->whatsapp }}</p>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <div class="flex flex-col items-start gap-1">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border whitespace-nowrap {{ $item->role_badge_class }}">
                                                {{ $item->role_label }}
                                            </span>
                                            @if($item->is_unlocked)
                                                <span title="Dibuka oleh {{ $item->unlockedBy?->name ?? 'Dosen / Kaprodi' }}"
                                                      class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60 whitespace-nowrap">
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z" /></svg>
                                                    Terbuka (Edit)
                                                </span>
                                            @elseif($item->reopen_requested_at)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60 whitespace-nowrap">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                                    Ajukan Buka Kunci
                                                </span>
                                                @if($item->reopen_reason)
                                                    <p class="text-[11px] italic text-slate-500 dark:text-slate-400 max-w-[220px] leading-snug">
                                                        &ldquo;{{ $item->reopen_reason }}&rdquo;
                                                    </p>
                                                @endif
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5 font-mono text-[11px] font-bold">
                                            <span title="Koding" class="px-2 py-0.5 rounded bg-blue-50 text-blue-800 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60">{{ $item->skill_coding }}</span>
                                            <span title="Project Manager" class="px-2 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">{{ $item->skill_project_manager }}</span>
                                            <span title="System / Business Analyst" class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">{{ $item->skill_analyst }}</span>
                                            <span title="UI/UX Designer" class="px-2 py-0.5 rounded bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60">{{ $item->skill_uiux }}</span>
                                        </div>
                                    </td>
                                    <td class="px-5 py-3.5 max-w-xs">
                                        @if($item->has_it_experience)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">Ya</span>
                                            @if($item->experience_role)
                                                <p class="text-[11px] text-slate-600 dark:text-slate-300 mt-0.5">{{ $item->experience_role }}</p>
                                            @endif
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-semibold bg-slate-100 text-slate-600 border border-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700">Tidak</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                        <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                            @if(! $item->is_unlocked)
                                                <form method="POST"
                                                      action="{{ route('capstone.role-interest.unlock', $item) }}"
                                                      data-confirm="Buka kunci formulir minat peran milik {{ $item->full_name }} ({{ $item->npm }}) untuk 1 kali perubahan?"
                                                      data-confirm-title="{{ $item->reopen_requested_at ? 'Setujui Buka Kunci' : 'Buka Kunci Formulir' }}"
                                                      data-confirm-button="Ya, Buka Kunci"
                                                      class="inline">
                                                    @csrf
                                                    <button type="submit"
                                                            class="h-8 px-3 rounded-lg text-xs font-semibold inline-flex items-center gap-1 transition-colors cursor-pointer {{ $item->reopen_requested_at ? 'bg-orange-600 hover:bg-orange-700 text-white shadow-sm' : 'bg-blue-50 hover:bg-blue-100 text-blue-800 border border-blue-200 dark:bg-blue-950/40 dark:hover:bg-blue-900/50 dark:text-blue-300 dark:border-blue-800/60' }}">
                                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z" /></svg>
                                                        <span>{{ $item->reopen_requested_at ? 'Setujui Buka' : 'Buka Kunci' }}</span>
                                                    </button>
                                                </form>
                                                @if($item->reopen_requested_at)
                                                    <form method="POST"
                                                          action="{{ route('capstone.role-interest.reject-reopen', $item) }}"
                                                          data-confirm="Tolak pengajuan buka kunci minat peran milik {{ $item->full_name }}?"
                                                          data-confirm-title="Tolak Pengajuan"
                                                          data-confirm-type="danger"
                                                          data-confirm-button="Ya, Tolak"
                                                          class="inline">
                                                        @csrf
                                                        <button type="submit"
                                                                class="h-8 px-2.5 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center transition-colors cursor-pointer">
                                                            Tolak
                                                        </button>
                                                    </form>
                                                @endif
                                            @else
                                                <form method="POST"
                                                      action="{{ route('capstone.role-interest.lock', $item) }}"
                                                      data-confirm="Kunci kembali formulir minat peran milik {{ $item->full_name }}?"
                                                      data-confirm-title="Kunci Kembali Formulir"
                                                      data-confirm-button="Ya, Kunci"
                                                      class="inline">
                                                    @csrf
                                                    <button type="submit"
                                                            class="h-8 px-3 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1 transition-colors cursor-pointer">
                                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                                                        <span>Kunci</span>
                                                    </button>
                                                </form>
                                            @endif
                                            @if($isManager)
                                                <form method="POST"
                                                      action="{{ route('capstone.role-interest.destroy', $item) }}"
                                                      data-confirm="Hapus data isian minat peran milik {{ $item->full_name }} ({{ $item->npm }})?"
                                                      data-confirm-title="Hapus Data Minat Peran"
                                                      data-confirm-type="danger"
                                                      data-confirm-button="Ya, Hapus"
                                                      class="inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                            class="h-8 px-3 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 dark:text-rose-300 dark:border-rose-800/60 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors cursor-pointer">
                                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                                        <span>Hapus</span>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-10 text-center text-xs text-slate-500 dark:text-slate-400">
                                        Belum ada data minat peran mahasiswa yang tercatat.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($interests->hasPages())
                    <div class="px-5 py-3.5 border-t border-slate-100 dark:border-slate-800">
                        {{ $interests->links() }}
                    </div>
                @endif
            </section>
        @endif
    </div>
</x-app-layout>

<section>
    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data">
        @csrf
        @method('patch')

        <div class="divide-y divide-slate-100 dark:divide-slate-800/80">
            <!-- Row 1: Foto Profil -->
            <div x-data="{ photoName: null, photoPreview: null }"
                 class="p-6 sm:p-8 grid grid-cols-1 md:grid-cols-12 gap-5 md:gap-8 items-start">
                <div class="md:col-span-4">
                    <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">
                        Foto Profil
                    </h3>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                        Ditampilkan pada kartu bimbingan digital, chat pembimbing, dan header akun.
                    </p>
                </div>

                <div class="md:col-span-8 flex flex-col sm:flex-row sm:items-center gap-4">
                    <div class="shrink-0">
                        <div x-show="! photoPreview">
                            <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}"
                                 class="rounded-2xl h-16 w-16 object-cover ring-1 ring-slate-200 dark:ring-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                        <div x-show="photoPreview" style="display: none;">
                            <span class="block rounded-2xl h-16 w-16 bg-cover bg-no-repeat bg-center ring-2 ring-orange-500 shadow-xs"
                                  x-bind:style="'background-image: url(\'' + photoPreview + '\');'">
                            </span>
                        </div>
                    </div>

                    <div class="flex-1 min-w-0 space-y-1.5">
                        <input type="file" id="avatar" name="avatar" class="hidden"
                               x-ref="avatar"
                               x-on:change="
                                    photoName = $refs.avatar.files[0]?.name || null;
                                    if ($refs.avatar.files[0]) {
                                        const reader = new FileReader();
                                        reader.onload = (e) => { photoPreview = e.target.result; };
                                        reader.readAsDataURL($refs.avatar.files[0]);
                                    }
                               " />
                        <div class="flex flex-wrap items-center gap-2.5">
                            <button type="button"
                                    x-on:click.prevent="$refs.avatar.click()"
                                    class="h-9 px-3.5 rounded-xl bg-white hover:bg-slate-50 dark:bg-slate-800 dark:hover:bg-slate-700/80 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold shadow-2xs transition-colors cursor-pointer">
                                Pilih Foto
                            </button>
                            <span x-show="photoName" x-cloak class="text-xs font-medium text-slate-600 dark:text-slate-300 truncate max-w-[220px]" x-text="photoName"></span>
                        </div>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">
                            JPG, PNG, atau WebP &middot; Maksimal 2 MB.
                        </p>
                        <x-input-error class="mt-1" :messages="$errors->get('avatar')" />
                    </div>
                </div>
            </div>

            <!-- Row 2: Identitas Akun -->
            <div class="p-6 sm:p-8 grid grid-cols-1 md:grid-cols-12 gap-5 md:gap-8 items-start">
                <div class="md:col-span-4">
                    <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">
                        Identitas Akun
                    </h3>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                        Nama lengkap beserta gelar untuk dokumen resmi serta alamat email utama akun.
                    </p>
                </div>

                <div class="md:col-span-8 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="name" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                Nama Lengkap
                            </label>
                            <input id="name" name="name" type="text"
                                   value="{{ old('name', $user->name) }}"
                                   required autofocus autocomplete="name"
                                   class="w-full h-10 px-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-950/60 border border-slate-200 dark:border-slate-700/80 text-sm text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:bg-white dark:focus:bg-slate-900 focus:border-orange-500 focus:ring-4 focus:ring-orange-500/10 focus:outline-none transition-all">
                            <x-input-error class="mt-1.5" :messages="$errors->get('name')" />
                        </div>

                        <div>
                            <label for="email" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                Alamat Email
                            </label>
                            <input id="email" name="email" type="email"
                                   value="{{ old('email', $user->email) }}"
                                   required autocomplete="username"
                                   class="w-full h-10 px-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-950/60 border border-slate-200 dark:border-slate-700/80 text-sm text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:bg-white dark:focus:bg-slate-900 focus:border-orange-500 focus:ring-4 focus:ring-orange-500/10 focus:outline-none transition-all">
                            <x-input-error class="mt-1.5" :messages="$errors->get('email')" />
                        </div>
                    </div>

                    @if($user->role === 'mahasiswa')
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 text-xs">
                            <div>
                                <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">NPM</p>
                                <p class="font-mono font-bold text-slate-800 dark:text-slate-100 mt-0.5">{{ $user->identifier ?? '-' }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Program Studi</p>
                                <p class="font-semibold text-slate-800 dark:text-slate-100 mt-0.5">{{ $user->study_program ?? '-' }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Angkatan</p>
                                <p class="font-semibold text-slate-800 dark:text-slate-100 mt-0.5 tabular-nums">{{ $user->entry_year ?? '-' }}</p>
                            </div>
                        </div>
                    @endif

                    @if($user->role === 'mitra')
                        <div>
                            <label for="identifier" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                NIP / NIK <span class="font-normal text-slate-400">(Opsional)</span>
                            </label>
                            <input id="identifier" name="identifier" type="text"
                                   value="{{ old('identifier', $user->identifier) }}"
                                   placeholder="Masukkan NIP atau NIK (ditampilkan di dokumen penilaian MBKM)"
                                   class="w-full h-10 px-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-950/60 border border-slate-200 dark:border-slate-700/80 text-sm font-mono text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:bg-white dark:focus:bg-slate-900 focus:border-orange-500 focus:ring-4 focus:ring-orange-500/10 focus:outline-none transition-all">
                            <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                Nomor ini otomatis dicetak pada bagian tanda tangan Form Penilaian Pembimbing Lapangan MBKM.
                            </p>
                            <x-input-error class="mt-1.5" :messages="$errors->get('identifier')" />
                        </div>
                    @endif

                    @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                        <div class="p-3 rounded-xl bg-amber-50/80 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/60 text-xs text-amber-900 dark:text-amber-200">
                            <p>
                                Alamat email Anda belum terverifikasi.
                                <button type="submit" form="send-verification" class="underline font-semibold hover:text-orange-600 dark:hover:text-orange-400 cursor-pointer">
                                    Kirim ulang tautan verifikasi.
                                </button>
                            </p>
                            @if (session('status') === 'verification-link-sent')
                                <p class="mt-1 font-semibold text-emerald-700 dark:text-emerald-400">
                                    Tautan verifikasi baru telah dikirim ke alamat email Anda.
                                </p>
                            @endif
                        </div>
                    @endif
                </div>
            </div>

            <!-- Row 3: Kontak & Biodata -->
            <div class="p-6 sm:p-8 grid grid-cols-1 md:grid-cols-12 gap-5 md:gap-8 items-start">
                <div class="md:col-span-4">
                    <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">
                        Kontak &amp; Biodata
                    </h3>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                        Nomor WhatsApp aktif, tempat &amp; tanggal lahir, serta alamat domisili Anda.
                    </p>
                </div>

                <div class="md:col-span-8 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="phone_number" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                Nomor WhatsApp
                            </label>
                            <input id="phone_number" name="phone_number" type="text"
                                   value="{{ old('phone_number', $user->phone_number) }}"
                                   placeholder="Contoh: 08123456789"
                                   class="w-full h-10 px-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-950/60 border border-slate-200 dark:border-slate-700/80 text-sm text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:bg-white dark:focus:bg-slate-900 focus:border-orange-500 focus:ring-4 focus:ring-orange-500/10 focus:outline-none transition-all">
                            <x-input-error class="mt-1.5" :messages="$errors->get('phone_number')" />
                        </div>

                        <div>
                            <label for="home_phone" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                Telepon Rumah / Alternatif
                            </label>
                            <input id="home_phone" name="home_phone" type="text"
                                   value="{{ old('home_phone', $user->home_phone) }}"
                                   placeholder="Opsional"
                                   class="w-full h-10 px-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-950/60 border border-slate-200 dark:border-slate-700/80 text-sm text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:bg-white dark:focus:bg-slate-900 focus:border-orange-500 focus:ring-4 focus:ring-orange-500/10 focus:outline-none transition-all">
                            <x-input-error class="mt-1.5" :messages="$errors->get('home_phone')" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="birth_place" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                Tempat Lahir
                            </label>
                            <input id="birth_place" name="birth_place" type="text"
                                   value="{{ old('birth_place', $user->birth_place) }}"
                                   placeholder="Contoh: Subang"
                                   class="w-full h-10 px-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-950/60 border border-slate-200 dark:border-slate-700/80 text-sm text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:bg-white dark:focus:bg-slate-900 focus:border-orange-500 focus:ring-4 focus:ring-orange-500/10 focus:outline-none transition-all">
                            <x-input-error class="mt-1.5" :messages="$errors->get('birth_place')" />
                        </div>

                        <div>
                            <label for="birth_date" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                Tanggal Lahir
                            </label>
                            <x-date-picker id="birth_date"
                                           name="birth_date"
                                           :max="date('Y-m-d')"
                                           :value="old('birth_date', $user->birth_date?->format('Y-m-d'))"
                                           placeholder="Pilih tanggal lahir"
                                           class="w-full"
                                           input-class="w-full h-10 px-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-950/60 border border-slate-200 dark:border-slate-700/80 text-sm text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:bg-white dark:focus:bg-slate-900 focus:border-orange-500 focus:ring-4 focus:ring-orange-500/10 focus:outline-none transition-all" />
                            <x-input-error class="mt-1.5" :messages="$errors->get('birth_date')" />
                        </div>
                    </div>

                    <div>
                        <label for="address" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Alamat Lengkap
                        </label>
                        <textarea id="address" name="address" rows="3"
                                  placeholder="Jalan, Dusun, RT/RW, Kelurahan/Desa, Kecamatan, Kabupaten/Kota, Kode Pos"
                                  class="w-full p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-950/60 border border-slate-200 dark:border-slate-700/80 text-sm text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:bg-white dark:focus:bg-slate-900 focus:border-orange-500 focus:ring-4 focus:ring-orange-500/10 focus:outline-none transition-all leading-relaxed">{{ old('address', $user->address) }}</textarea>
                        <x-input-error class="mt-1.5" :messages="$errors->get('address')" />
                    </div>

                    @if($user->role === 'dosen')
                        <div>
                            <label for="research_interests" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                Bidang Keahlian / Research Interest
                            </label>
                            <textarea id="research_interests" name="research_interests" rows="3"
                                      placeholder="Contoh: AI, Web Development, Mobile Apps, Cybersecurity (Pisahkan dengan koma)"
                                      class="w-full p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-950/60 border border-slate-200 dark:border-slate-700/80 text-sm text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:bg-white dark:focus:bg-slate-900 focus:border-orange-500 focus:ring-4 focus:ring-orange-500/10 focus:outline-none transition-all leading-relaxed">{{ old('research_interests', $user->research_interests) }}</textarea>
                            <p class="mt-1.5 text-[11px] text-slate-500 dark:text-slate-400">
                                Gunakan kata kunci singkat dipisahkan koma untuk memudahkan pencocokan topik skripsi mahasiswa.
                            </p>
                            <x-input-error class="mt-1.5" :messages="$errors->get('research_interests')" />
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Clean Footer Action Bar -->
        <div class="px-6 sm:px-8 py-4 bg-slate-50/70 dark:bg-slate-950/40 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between gap-4">
            <div class="min-h-[1.25rem]">
                @if (session('status') === 'profile-updated')
                    <p x-data="{ show: true }"
                       x-show="show"
                       x-transition
                       x-init="setTimeout(() => show = false, 2500)"
                       class="text-xs font-semibold text-emerald-700 dark:text-emerald-400">
                        Perubahan profil berhasil disimpan.
                    </p>
                @endif
            </div>

            <button type="submit"
                    class="h-10 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 text-white text-sm font-semibold shadow-sm transition-colors cursor-pointer">
                Simpan Perubahan
            </button>
        </div>
    </form>
</section>

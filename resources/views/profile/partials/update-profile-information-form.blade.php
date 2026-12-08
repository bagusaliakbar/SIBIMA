<section>
    <header class="pb-4 border-b border-slate-100 dark:border-slate-800">
        <h2 class="text-lg font-bold text-slate-900 dark:text-slate-100">
            Informasi Profil
        </h2>
        <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">
            Perbarui foto profil, nama lengkap, alamat email, nomor WhatsApp, dan data biodata akun Anda.
        </p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-6" enctype="multipart/form-data">
        @csrf
        @method('patch')

        <!-- Foto Profil (Horizontal Card Row) -->
        <div x-data="{ photoName: null, photoPreview: null }"
             class="p-4 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80">
            <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                <div class="shrink-0">
                    <div x-show="! photoPreview">
                        <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}"
                             class="rounded-2xl h-20 w-20 object-cover border-2 border-orange-100 dark:border-slate-700 shadow-xs bg-white dark:bg-slate-800">
                    </div>
                    <div x-show="photoPreview" style="display: none;">
                        <span class="block rounded-2xl h-20 w-20 bg-cover bg-no-repeat bg-center border-2 border-orange-500 shadow-md"
                              x-bind:style="'background-image: url(\'' + photoPreview + '\');'">
                        </span>
                    </div>
                </div>

                <div class="flex-1 min-w-0 space-y-1.5">
                    <x-input-label for="avatar" :value="__('Foto Profil')" />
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
                        <x-secondary-button type="button" x-on:click.prevent="$refs.avatar.click()">
                            {{ __('Pilih Foto Baru') }}
                        </x-secondary-button>
                        <span x-show="photoName" x-cloak class="text-xs font-medium text-slate-600 dark:text-slate-300 truncate max-w-[200px]" x-text="photoName"></span>
                    </div>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                        Format JPG/PNG/WebP. Maksimal ukuran file foto adalah 2 MB.
                    </p>
                    <x-input-error class="mt-1" :messages="$errors->get('avatar')" />
                </div>
            </div>
        </div>

        <!-- Nama & Email -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <x-input-label for="name" :value="__('Nama Lengkap')" />
                <x-text-input id="name" name="name" type="text" class="mt-1.5 block w-full" :value="old('name', $user->name)" required autofocus autocomplete="name" />
                <x-input-error class="mt-1.5" :messages="$errors->get('name')" />
            </div>

            <div>
                <x-input-label for="email" :value="__('Alamat Email')" />
                <x-text-input id="email" name="email" type="email" class="mt-1.5 block w-full" :value="old('email', $user->email)" required autocomplete="username" />
                <x-input-error class="mt-1.5" :messages="$errors->get('email')" />

                @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                    <div class="mt-2">
                        <p class="text-xs text-slate-700 dark:text-slate-300">
                            Email Anda belum terverifikasi.
                            <button type="submit" form="send-verification" class="underline font-semibold text-orange-600 dark:text-orange-400 hover:text-orange-700 dark:hover:text-orange-300 cursor-pointer">
                                Kirim ulang tautan verifikasi.
                            </button>
                        </p>

                        @if (session('status') === 'verification-link-sent')
                            <p class="mt-1.5 font-medium text-xs text-emerald-600 dark:text-emerald-400">
                                Tautan verifikasi baru telah dikirim ke alamat email Anda.
                            </p>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        <!-- WhatsApp & Tanggal Lahir -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <x-input-label for="phone_number" :value="__('Nomor WhatsApp')" />
                <x-text-input id="phone_number" name="phone_number" type="text" class="mt-1.5 block w-full" :value="old('phone_number', $user->phone_number)" placeholder="Contoh: 08123456789" />
                <p class="mt-1.5 text-[11px] text-slate-500 dark:text-slate-400">
                    Digunakan untuk OTP login, reset password, serta notifikasi bimbingan.
                </p>
                <x-input-error class="mt-1.5" :messages="$errors->get('phone_number')" />
            </div>

            <div>
                <x-input-label for="birth_date" :value="__('Tanggal Lahir')" />
                <x-date-picker id="birth_date"
                               name="birth_date"
                               :max="date('Y-m-d')"
                               :value="old('birth_date', $user->birth_date?->format('Y-m-d'))"
                               placeholder="Pilih tanggal lahir"
                               class="mt-1.5 w-full"
                               input-class="w-full h-10 px-3 rounded-md border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 shadow-sm sm:text-sm hover:border-slate-400 dark:hover:border-slate-600 focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20" />
                <p class="mt-1.5 text-[11px] text-slate-500 dark:text-slate-400">
                    Digunakan untuk ucapan &amp; kejutan spesial dari civitas akademika SIBIMA.
                </p>
                <x-input-error class="mt-1.5" :messages="$errors->get('birth_date')" />
            </div>
        </div>

        @if($user->role === 'dosen')
            <div>
                <x-input-label for="research_interests" :value="__('Bidang Keahlian / Research Interest')" />
                <textarea id="research_interests" name="research_interests" class="mt-1.5 block w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-xl text-xs font-bold text-slate-800 dark:text-slate-100 focus:ring-4 focus:ring-orange-500/10 focus:border-orange-500 transition-all leading-relaxed p-4" rows="3" placeholder="Contoh: AI, Web Development, Mobile Apps, Cybersecurity (Pisahkan dengan koma)">{{ old('research_interests', $user->research_interests) }}</textarea>
                <p class="mt-1.5 text-[11px] text-slate-500 dark:text-slate-400">Gunakan kata kunci singkat dipisahkan koma untuk memudahkan sistem mencocokkan dengan topik mahasiswa.</p>
                <x-input-error class="mt-1.5" :messages="$errors->get('research_interests')" />
            </div>
        @endif

        <div class="flex items-center gap-4 pt-2 border-t border-slate-100 dark:border-slate-800">
            <x-primary-button>{{ __('Simpan Perubahan') }}</x-primary-button>

            @if (session('status') === 'profile-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2500)"
                    class="text-xs font-semibold text-emerald-700 dark:text-emerald-400"
                >Perubahan profil tersimpan.</p>
            @endif
        </div>
    </form>
</section>

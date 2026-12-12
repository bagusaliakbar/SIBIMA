<x-app-layout>
    <x-slot name="header">
        <div class="w-full flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <x-breadcrumb :items="[
                    ['label' => 'Perwalian Akademik', 'route' => route('perwalian.index')],
                    ['label' => 'Integrasi Neo Feeder', 'route' => null],
                ]" />
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                    Integrasi Neo Feeder PDDIKTI
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    Hubungkan Web Service Neo Feeder kampus untuk menarik status KRS, nilai KHS (deteksi MK D/E), IPS/IPK, dan status mahasiswa PDDIKTI secara otomatis.
                </p>
            </div>
        </div>
    </x-slot>

    <div class="w-full space-y-6">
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
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </span>
                <p class="text-xs sm:text-sm font-semibold text-rose-800 dark:text-rose-200">{{ session('error') }}</p>
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 space-y-1">
                <p class="text-xs font-bold text-rose-800 dark:text-rose-200">Periksa input konfigurasi Neo Feeder:</p>
                <ul class="list-disc list-inside text-xs text-rose-700 dark:text-rose-300 space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- KPI Cards for Active Period Snapshot --}}
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Mahasiswa Lokal Aktif</p>
                <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-1 tabular-nums">{{ $snapshotStats['total_local'] }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Sudah Isi KRS (Feeder)</p>
                <p class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums">{{ $snapshotStats['krs_submitted'] }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Belum Terdeteksi KRS</p>
                <p class="text-2xl font-bold text-amber-600 dark:text-amber-400 mt-1 tabular-nums">{{ $snapshotStats['krs_not_submitted'] }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Status Koneksi</p>
                <div class="mt-2">
                    @if($setting->last_test_status === 'ok')
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            Terhubung
                        </span>
                    @elseif($setting->last_test_status === 'error')
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60">
                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                            Gagal Koneksi
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">
                            Belum Diuji
                        </span>
                    @endif
                </div>
            </div>
        </section>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            {{-- Connection Config Card --}}
            <section class="lg:col-span-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="p-4 sm:px-6 sm:py-4 border-b border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Konfigurasi Web Service Neo Feeder</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Password dienkripsi di database. Hanya method baca (read-only) yang digunakan.</p>
                    </div>
                    <form action="{{ route('perwalian.neo-feeder.test') }}" method="POST">
                        @csrf
                        <button type="submit" class="h-9 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer">
                            <svg class="w-4 h-4 text-orange-600 dark:text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                            Test Koneksi
                        </button>
                    </form>
                </div>

                <form action="{{ route('perwalian.neo-feeder.update') }}" method="POST" class="p-5 sm:p-6 space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Endpoint URL Web Service (live2.php)</label>
                        <input
                            type="url"
                            name="ws_url"
                            value="{{ old('ws_url', $setting->ws_url) }}"
                            placeholder="http://feeder.unsub.ac.id:8100/ws/live2.php"
                            required
                            class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-mono text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                        />
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                            Umumnya berakhiran <code class="px-1 py-0.5 rounded bg-slate-100 dark:bg-slate-800 font-mono">/ws/live2.php</code> pada server Neo Feeder kampus.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Username Neo Feeder</label>
                            <input
                                type="text"
                                name="username"
                                value="{{ old('username', $setting->username) }}"
                                autocomplete="off"
                                placeholder="Kode PT / Username operator Feeder"
                                class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                            />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Password Neo Feeder</label>
                            <input
                                type="password"
                                name="password"
                                autocomplete="new-password"
                                placeholder="{{ $setting->password ? '•••••••• (tersimpan, kosongkan jika tetap)' : 'Masukkan password Neo Feeder' }}"
                                class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                            />
                        </div>
                    </div>

                    @if(! empty($prodiOptions))
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Pilih Program Studi yang Disinkronkan (Opsional)</label>
                            <div class="max-h-44 overflow-y-auto p-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/40 grid grid-cols-1 sm:grid-cols-2 gap-2">
                                @foreach($prodiOptions as $prodi)
                                    <label class="inline-flex items-start gap-2 text-xs text-slate-700 dark:text-slate-200 cursor-pointer">
                                        <input
                                            type="checkbox"
                                            name="prodi_ids[]"
                                            value="{{ $prodi['id_prodi'] }}"
                                            @checked(in_array($prodi['id_prodi'], $setting->prodi_ids ?? [], true))
                                            class="mt-0.5 rounded border-slate-300 text-orange-600 focus:ring-orange-500"
                                        />
                                        <span>
                                            <strong class="font-semibold">{{ $prodi['nama_jenjang_pendidikan'] }} {{ $prodi['nama_program_studi'] }}</strong>
                                            <span class="block text-[11px] text-slate-500 dark:text-slate-400 font-mono">{{ $prodi['kode_program_studi'] }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Jika tidak ada yang dicentang, sistem tetap memfilter otomatis hanya berdasarkan NPM mahasiswa Fasilkom yang terdaftar di SIBIMA.</p>
                        </div>
                    @else
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Filter ID Prodi Neo Feeder (Opsional, pisahkan koma/baris baru)</label>
                            <textarea
                                name="prodi_ids_text"
                                rows="2"
                                placeholder="Kosongkan untuk mencocokkan semua NPM mahasiswa aktif Fasilkom di SIBIMA, atau jalankan Test Koneksi untuk memilih Prodi."
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-mono text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                            >{{ old('prodi_ids_text', implode(', ', $setting->prodi_ids ?? [])) }}</textarea>
                        </div>
                    @endif

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-200 dark:border-slate-800">
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 dark:text-slate-200 cursor-pointer">
                            <input type="checkbox" name="is_enabled" value="1" @checked(old('is_enabled', $setting->is_enabled)) class="rounded border-slate-300 text-orange-600 focus:ring-orange-500" />
                            <span>Aktifkan Integrasi Neo Feeder</span>
                        </label>

                        <button type="submit" class="h-10 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 text-white text-xs font-semibold shadow-sm cursor-pointer">
                            Simpan Pengaturan
                        </button>
                    </div>
                </form>

                @if($setting->last_tested_at)
                    <div class="px-5 py-3 bg-slate-50/70 dark:bg-slate-800/40 border-t border-slate-200 dark:border-slate-800 text-xs text-slate-600 dark:text-slate-300">
                        Uji koneksi terakhir ({{ $setting->last_tested_at->locale('id')->translatedFormat('d M Y H:i') }}):
                        <span class="font-semibold {{ $setting->last_test_status === 'ok' ? 'text-emerald-700 dark:text-emerald-300' : 'text-rose-700 dark:text-rose-300' }}">
                            {{ $setting->last_test_message }}
                        </span>
                    </div>
                @endif
            </section>

            {{-- Manual Sync Panel --}}
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="p-4 sm:px-6 sm:py-4 border-b border-slate-200 dark:border-slate-800">
                    <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Sinkronisasi KRS, KHS &amp; AKM</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Tarik status KRS, nilai mata kuliah KHS, total SKS, IPS, dan IPK terbaru dari Neo Feeder.</p>
                </div>

                <form action="{{ route('perwalian.neo-feeder.sync') }}" method="POST" class="p-5 sm:p-6 space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">Periode Akademik Target</label>
                        <select name="academic_period_id" required class="w-full h-10 pl-3.5 pr-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-semibold text-slate-700 dark:text-slate-200 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20">
                            @forelse($periods as $period)
                                <option value="{{ $period->id }}" @selected($activePeriod && $activePeriod->id === $period->id)>
                                    {{ $period->name }} ({{ $period->code }})
                                </option>
                            @empty
                                <option value="">Belum ada periode akademik</option>
                            @endforelse
                        </select>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Pastikan kode periode pada Master Periode Akademik sama dengan kode semester PDDIKTI (misal <code class="font-mono">20261</code>).</p>
                    </div>

                    <button
                        type="submit"
                        @disabled(! $setting->hasCredentials() || $periods->isEmpty())
                        class="w-full h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 disabled:bg-slate-200 disabled:text-slate-500 dark:disabled:bg-slate-800 dark:disabled:text-slate-500 text-white text-xs font-semibold shadow-sm inline-flex items-center justify-center gap-2 transition-colors cursor-pointer disabled:cursor-not-allowed"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                        Sinkronisasi Sekarang
                    </button>

                    @if($setting->last_synced_at)
                        <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/80 space-y-1 text-xs">
                            <p class="font-bold text-slate-700 dark:text-slate-200">
                                Sinkronisasi Terakhir: {{ $setting->last_synced_at->locale('id')->translatedFormat('d M Y H:i') }}
                            </p>
                            <p class="text-slate-600 dark:text-slate-300 leading-relaxed">{{ $setting->last_sync_summary }}</p>
                        </div>
                    @endif
                </form>

                {{-- Multi-Semester History Sync --}}
                <form action="{{ route('perwalian.neo-feeder.sync-history') }}" method="POST" class="p-5 sm:p-6 border-t border-slate-200 dark:border-slate-800 space-y-3 bg-slate-50/40 dark:bg-slate-800/20">
                    @csrf
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">Sinkronisasi Riwayat Multi-Semester</h3>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                            Masukkan beberapa kode semester PDDIKTI (maks. 10 periode, pisahkan koma) untuk menarik history KRS &amp; IPS/IPK lintas semester sekaligus.
                        </p>
                    </div>
                    <input
                        type="text"
                        name="period_codes_text"
                        value="{{ old('period_codes_text', '20241, 20242, 20251, 20252, 20261') }}"
                        placeholder="20241, 20242, 20251, 20252, 20261"
                        required
                        class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-mono text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                    />
                    <button
                        type="submit"
                        @disabled(! $setting->hasCredentials())
                        class="w-full h-10 px-4 rounded-xl bg-white hover:bg-slate-50 disabled:opacity-60 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-2 transition-colors cursor-pointer disabled:cursor-not-allowed"
                    >
                        Tarik Riwayat Multi-Semester
                    </button>
                </form>

                {{-- Student Status Sync (GetListMahasiswa) --}}
                <form action="{{ route('perwalian.neo-feeder.sync-students') }}" method="POST" class="p-5 sm:p-6 border-t border-slate-200 dark:border-slate-800 space-y-3">
                    @csrf
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">Sinkronisasi Status Mahasiswa (PDDIKTI)</h3>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                            Otomatis menonaktifkan mahasiswa berstatus <strong>Lulus / DO / Mengundurkan Diri</strong> dan melengkapi prodi/angkatan dari Feeder.
                        </p>
                    </div>
                    <button
                        type="submit"
                        @disabled(! $setting->hasCredentials())
                        class="w-full h-10 px-4 rounded-xl bg-white hover:bg-slate-50 disabled:opacity-60 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-2 transition-colors cursor-pointer disabled:cursor-not-allowed"
                    >
                        Sinkronkan Status Mahasiswa
                    </button>
                </form>
            </section>
        </div>
    </div>
</x-app-layout>

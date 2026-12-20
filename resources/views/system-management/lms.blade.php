<x-app-layout>
    @section('title', 'Integrasi LMS Unsub')

    <div
        class="space-y-6"
        x-data="{
            hasToken: @js((bool) $config['has_token']),
            siteInfo: @js($config['last_site_info']),
            lastTestedAt: @js($config['last_tested_at']),
            showTokenGen: false,
            testing: false,
            testError: null,
            testSuccess: null,

            // Explorer state
            exploring: false,
            exploredOnce: false,
            categoriesLoading: false,
            categories: [],
            categoriesError: null,
            selectedCategory: @js((string) ($config['category_id'] ?? '')),
            searchQuery: '',
            courses: [],
            coursesSource: null,
            coursesError: null,

            // Detail modal state
            detailOpen: false,
            detailLoading: false,
            detailCourse: null,
            detailData: null,
            detailTab: 'participants',

            // Sync to Perwalian state
            syncPeriodId: @js((string) ($activePeriod?->id ?? '')),
            syncingPerwalian: false,
            syncPerwalianError: null,
            syncSummary: @js($config['last_sync_summary']),

            init() {
                if (this.hasToken) {
                    this.fetchCategories();
                }
            },

            selectedCategoryName() {
                if (!this.selectedCategory) return '';
                const found = (this.categories || []).find(c => String(c.id) === String(this.selectedCategory));
                return found ? found.name : ('Kategori #' + this.selectedCategory);
            },

            async runSyncPerwalian() {
                if (this.syncingPerwalian || !this.selectedCategory || !this.syncPeriodId) return;
                this.syncingPerwalian = true;
                this.syncPerwalianError = null;

                try {
                    const res = await fetch(@js(route('system-management.lms.sync-perwalian')), {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken(),
                        },
                        body: JSON.stringify({
                            academic_period_id: Number(this.syncPeriodId),
                            category_id: Number(this.selectedCategory),
                            category_name: this.selectedCategoryName() || null,
                        })
                    });
                    const json = await res.json();
                    if (!res.ok || !json.ok) {
                        this.syncPerwalianError = json.message || 'Sinkronisasi ke Perwalian gagal.';
                    } else {
                        this.syncSummary = json.stats;
                    }
                } catch (e) {
                    this.syncPerwalianError = 'Terjadi kesalahan jaringan saat menyinkronkan data ke Perwalian.';
                } finally {
                    this.syncingPerwalian = false;
                }
            },

            csrfToken() {
                return document.querySelector('meta[name=csrf-token]')?.content || '';
            },

            async runTestConnection() {
                if (this.testing) return;
                this.testing = true;
                this.testError = null;
                this.testSuccess = null;

                try {
                    const res = await fetch(@js(route('system-management.lms.test')), {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken(),
                        },
                        body: JSON.stringify({})
                    });
                    const json = await res.json();
                    if (!res.ok || !json.ok) {
                        this.testError = json.message || 'Uji koneksi LMS gagal.';
                    } else {
                        this.siteInfo = json.data;
                        this.lastTestedAt = json.data?.tested_at || null;
                        this.testSuccess = 'Terhubung ke ' + (json.data?.sitename || 'LMS Moodle') + ' sebagai ' + (json.data?.fullname || json.data?.username || '-');
                    }
                } catch (e) {
                    this.testError = 'Terjadi kesalahan jaringan saat menghubungi server SIBIMA.';
                } finally {
                    this.testing = false;
                }
            },

            async loadExplorerData() {
                await Promise.all([
                    this.fetchCategories(),
                    this.fetchCourses(),
                ]);
            },

            async fetchCategories() {
                this.categoriesLoading = true;
                this.categoriesError = null;
                try {
                    const res = await fetch(@js(route('system-management.lms.explore.categories')), {
                        headers: { 'Accept': 'application/json' }
                    });
                    const json = await res.json();
                    if (json.ok) {
                        this.categories = json.items || [];
                    } else {
                        this.categoriesError = json.error || 'Gagal memuat kategori.';
                    }
                } catch (e) {
                    this.categoriesError = 'Gagal memuat kategori dari LMS.';
                } finally {
                    this.categoriesLoading = false;
                }
            },

            async fetchCourses() {
                if (this.exploring) return;
                this.exploring = true;
                this.exploredOnce = true;
                this.coursesError = null;

                try {
                    const params = new URLSearchParams();
                    if (this.selectedCategory) params.set('category_id', this.selectedCategory);
                    if (this.searchQuery.trim() !== '') params.set('search', this.searchQuery.trim());

                    const url = @js(route('system-management.lms.explore.courses')) + (params.toString() ? ('?' + params.toString()) : '');
                    const res = await fetch(url, {
                        headers: { 'Accept': 'application/json' }
                    });
                    const json = await res.json();
                    if (json.ok) {
                        this.courses = json.items || [];
                        this.coursesSource = json.source || null;
                    } else {
                        this.courses = [];
                        this.coursesError = json.error || 'Gagal memuat daftar mata kuliah.';
                    }
                } catch (e) {
                    this.courses = [];
                    this.coursesError = 'Terjadi kesalahan jaringan saat memuat daftar mata kuliah.';
                } finally {
                    this.exploring = false;
                }
            },

            async openCourseDetail(course) {
                this.detailCourse = course;
                this.detailData = null;
                this.detailTab = 'participants';
                this.detailOpen = true;
                this.detailLoading = true;

                try {
                    const base = @js(url('/manajemen-sistem/integrasi-lms/explore/courses'));
                    const res = await fetch(base + '/' + course.id, {
                        headers: { 'Accept': 'application/json' }
                    });
                    this.detailData = await res.json();
                } catch (e) {
                    this.detailData = {
                        enrolled_error: 'Gagal memuat detail kelas dari server.',
                        contents_error: 'Gagal memuat materi kelas.',
                        assignments_error: 'Gagal memuat daftar tugas.',
                        teachers: [],
                        students: [],
                        sections: [],
                        assignments: [],
                        module_type_counts: {}
                    };
                } finally {
                    this.detailLoading = false;
                }
            },

            capabilityLabel(key) {
                return {
                    categories: 'Daftar Kategori / Fakultas',
                    courses: 'Daftar Mata Kuliah / Kelas',
                    enrolled_users: 'Peserta & Terakhir Akses',
                    course_contents: 'Materi & Aktivitas Pertemuan',
                    assignments: 'Daftar Tugas (Assignment)',
                    grades: 'Nilai / Gradebook',
                    completion: 'Progres Penyelesaian Aktivitas'
                }[key] || key;
            },

            moduleTypeLabel(modname) {
                return {
                    assign: 'Tugas',
                    quiz: 'Kuis',
                    resource: 'File Materi',
                    url: 'Tautan',
                    forum: 'Forum',
                    page: 'Halaman',
                    folder: 'Folder',
                    attendance: 'Absensi',
                    lti: 'External Tool',
                    label: 'Label'
                }[modname] || modname;
            }
        }"
    >
        {{-- Header Card --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-800 border border-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700">
                        <span class="w-1.5 h-1.5 rounded-full bg-slate-500"></span>
                        Khusus Kaprodi &amp; Admin
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $config['enabled'] && $config['has_token'] ? 'bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $config['enabled'] && $config['has_token'] ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                        {{ $config['enabled'] && $config['has_token'] ? 'Integrasi Aktif' : ($config['has_token'] ? 'Token Tersimpan (Nonaktif)' : 'Belum Dikonfigurasi') }}
                    </span>
                </div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                    Integrasi LMS Universitas Subang
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                    Hubungkan SIBIMA dengan Moodle REST API (<span class="font-mono text-xs">lms.unsub.ac.id</span>) untuk menguji kapabilitas token dan meninjau data pembelajaran secara langsung.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <button type="button"
                        @click="runTestConnection()"
                        :disabled="testing || !hasToken"
                        class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs font-semibold shadow-sm inline-flex items-center gap-2 cursor-pointer transition-colors">
                    <svg class="w-4 h-4" :class="testing ? 'animate-spin' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                    <span x-text="testing ? 'Menguji Koneksi...' : 'Uji Koneksi LMS'"></span>
                </button>
                <a href="{{ route('system-management.index') }}"
                   class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-2 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" /></svg>
                    <span>Kembali</span>
                </a>
            </div>
        </section>

        {{-- Flash Messages --}}
        @if(session('success'))
            <div class="rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 px-4 py-3 text-xs sm:text-sm text-emerald-800 dark:text-emerald-200 flex items-start gap-3">
                <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div class="rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 px-4 py-3 text-xs sm:text-sm text-rose-800 dark:text-rose-200 flex items-start gap-3">
                <svg class="w-5 h-5 text-rose-600 dark:text-rose-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 px-4 py-3 text-xs sm:text-sm text-rose-800 dark:text-rose-200">
                <p class="font-semibold mb-1">Periksa kembali input Anda:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Top 2-Column Grid --}}
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Left Column: Config & Token Generator --}}
            <div class="lg:col-span-7 space-y-5">
                {{-- Card 1: Manual Config Form --}}
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3">
                        <div>
                            <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Konfigurasi Koneksi &amp; Token API</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Token disimpan terenkripsi menggunakan Laravel Crypt di database SIBIMA.</p>
                        </div>
                        @if($config['has_token'])
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60 shrink-0">
                                Token: <span class="font-mono">{{ $config['token_masked'] }}</span>
                            </span>
                        @endif
                    </div>

                    <form method="POST" action="{{ route('system-management.lms.update') }}" class="p-6 space-y-4">
                        @csrf
                        @method('PUT')

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="lms_url" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">URL LMS Moodle</label>
                                <input id="lms_url" name="lms_url" type="url" required
                                       value="{{ old('lms_url', $config['url']) }}"
                                       placeholder="https://lms.unsub.ac.id"
                                       class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20">
                            </div>

                            <div>
                                <label for="lms_service" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Nama Web Service</label>
                                <input id="lms_service" name="lms_service" type="text" required
                                       value="{{ old('lms_service', $config['service']) }}"
                                       placeholder="moodle_mobile_app"
                                       class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm font-mono text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="lms_token" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                    Token API Moodle
                                    @if($config['has_token'])
                                        <span class="font-normal text-slate-500 dark:text-slate-400">(kosongkan jika tidak diubah)</span>
                                    @endif
                                </label>
                                <input id="lms_token" name="lms_token" type="password" autocomplete="new-password"
                                       placeholder="{{ $config['has_token'] ? 'Tersimpan terenkripsi (' . $config['token_masked'] . ')' : 'Tempel 32 karakter token Moodle...' }}"
                                       class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm font-mono text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20">
                            </div>

                            <div>
                                <label for="lms_category_id" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">ID Kategori Default <span class="font-normal text-slate-500 dark:text-slate-400">(Opsional)</span></label>
                                <input id="lms_category_id" name="lms_category_id" type="number" min="1"
                                       value="{{ old('lms_category_id', $config['category_id']) }}"
                                       placeholder="Misal ID kategori Fasilkom / Prodi SI"
                                       class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20">
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-4 pt-1">
                            <div class="flex flex-wrap items-center gap-5">
                                <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-300 cursor-pointer">
                                    <input type="checkbox" name="lms_enabled" value="1"
                                           {{ old('lms_enabled', $config['enabled']) ? 'checked' : '' }}
                                           class="w-4 h-4 rounded border-slate-300 dark:border-slate-600 text-orange-600 focus:ring-orange-500">
                                    <span>Aktifkan Integrasi LMS</span>
                                </label>

                                @if($config['has_token'])
                                    <label class="inline-flex items-center gap-2 text-xs font-medium text-rose-700 dark:text-rose-400 cursor-pointer">
                                        <input type="checkbox" name="clear_token" value="1"
                                               class="w-4 h-4 rounded border-slate-300 dark:border-slate-600 text-rose-600 focus:ring-rose-500">
                                        <span>Hapus token tersimpan</span>
                                    </label>
                                @endif
                            </div>

                            <button type="submit"
                                    class="h-10 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-2 cursor-pointer transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                <span>Simpan Konfigurasi</span>
                            </button>
                        </div>
                    </form>
                </div>

                {{-- Card 2: Collapsible Token Generator --}}
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                    <button type="button"
                            @click="showTokenGen = !showTokenGen"
                            class="w-full px-6 py-4 flex items-center justify-between gap-3 text-left hover:bg-slate-50/70 dark:hover:bg-slate-800/40 cursor-pointer transition-colors">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-9 h-9 rounded-xl bg-blue-50 text-blue-700 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60 flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" /></svg>
                            </span>
                            <div class="min-w-0">
                                <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Ambil Token Otomatis via Login Moodle</h2>
                                <p class="text-xs text-slate-500 dark:text-slate-400 truncate">Tidak perlu klik Reset di Security Keys — cukup login sekali untuk mengambil token aktif.</p>
                            </div>
                        </div>
                        <svg class="w-4 h-4 text-slate-400 transition-transform shrink-0" :class="showTokenGen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                    </button>

                    <div x-show="showTokenGen" x-collapse class="border-t border-slate-100 dark:border-slate-800">
                        <form method="POST" action="{{ route('system-management.lms.generate-token') }}" class="p-6 space-y-4">
                            @csrf
                            <input type="hidden" name="lms_url" value="{{ $config['url'] }}">
                            <input type="hidden" name="lms_service" value="{{ $config['service'] }}">

                            <div class="rounded-xl bg-blue-50/80 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-800/60 px-3.5 py-2.5 text-xs text-blue-800 dark:text-blue-200">
                                Username &amp; password hanya dipakai sekali untuk meminta token ke <span class="font-mono">/login/token.php</span> dan <strong>tidak disimpan</strong> di database SIBIMA.
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="moodle_username" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Username Akun Manager Fasilkom</label>
                                    <input id="moodle_username" name="moodle_username" type="text" required autocomplete="off"
                                           placeholder="Username LMS Moodle"
                                           class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20">
                                </div>
                                <div>
                                    <label for="moodle_password" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Password Akun LMS</label>
                                    <input id="moodle_password" name="moodle_password" type="password" required autocomplete="new-password"
                                           placeholder="Password LMS Moodle"
                                           class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20">
                                </div>
                            </div>

                            <div class="flex justify-end">
                                <button type="submit"
                                        class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-100 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-2 cursor-pointer transition-colors">
                                    <svg class="w-4 h-4 text-orange-600 dark:text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" /></svg>
                                    <span>Ambil &amp; Simpan Token</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Right Column: Status & API Capabilities --}}
            <div class="lg:col-span-5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Status Koneksi &amp; Kapabilitas API</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Hak akses fungsi REST yang tersedia pada token aktif.</p>
                    </div>
                    <button type="button"
                            @click="runTestConnection()"
                            :disabled="testing || !hasToken"
                            class="h-9 px-3 rounded-xl bg-white hover:bg-slate-50 disabled:opacity-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer transition-colors shrink-0">
                        <svg class="w-3.5 h-3.5" :class="testing ? 'animate-spin text-orange-600' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                        <span>Uji Ulang</span>
                    </button>
                </div>

                <div class="p-6 space-y-4">
                    <template x-if="testSuccess">
                        <div class="rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 px-3.5 py-2.5 text-xs text-emerald-800 dark:text-emerald-200" x-text="testSuccess"></div>
                    </template>
                    <template x-if="testError">
                        <div class="rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 px-3.5 py-2.5 text-xs text-rose-800 dark:text-rose-200" x-text="testError"></div>
                    </template>

                    <template x-if="siteInfo">
                        <div class="space-y-4">
                            <div class="rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200/80 dark:border-slate-700/80 p-4 space-y-2.5 text-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-slate-500 dark:text-slate-400">Nama Situs</span>
                                    <span class="font-bold text-slate-800 dark:text-slate-100 text-right" x-text="siteInfo.sitename || '-'"></span>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-slate-500 dark:text-slate-400">Akun Terhubung</span>
                                    <span class="font-semibold text-slate-800 dark:text-slate-100 text-right">
                                        <span x-text="siteInfo.fullname || '-'"></span>
                                        <span class="text-slate-500 dark:text-slate-400 font-mono" x-text="siteInfo.username ? ' (' + siteInfo.username + ')' : ''"></span>
                                    </span>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-slate-500 dark:text-slate-400">Versi Moodle</span>
                                    <span class="font-mono text-slate-700 dark:text-slate-200" x-text="siteInfo.release || '-'"></span>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-slate-500 dark:text-slate-400">Total Fungsi API</span>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-blue-50 text-blue-800 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60 tabular-nums"
                                          x-text="(siteInfo.functions_count ?? 0) + ' fungsi'"></span>
                                </div>
                            </div>

                            <div class="space-y-2">
                                <p class="text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider">Cek Kapabilitas Data</p>
                                <div class="divide-y divide-slate-100 dark:divide-slate-800 border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden">
                                    <template x-for="(available, key) in (siteInfo.capabilities || {})" :key="key">
                                        <div class="px-3.5 py-2.5 flex items-center justify-between gap-2 bg-white dark:bg-slate-900 text-xs">
                                            <span class="text-slate-700 dark:text-slate-300 font-medium" x-text="capabilityLabel(key)"></span>
                                            <span x-show="available" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                                                Tersedia
                                            </span>
                                            <span x-show="!available" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">
                                                Terbatas
                                            </span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </template>

                    <template x-if="!siteInfo">
                        <div class="rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-dashed border-slate-200 dark:border-slate-700 p-6 text-center space-y-2">
                            <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">Belum ada hasil uji koneksi</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Simpan token API atau gunakan formulir Ambil Token Otomatis, lalu klik <strong>Uji Koneksi LMS</strong>.
                            </p>
                        </div>
                    </template>
                </div>
            </div>
        </section>

        {{-- Sync LMS Activity to Perwalian (PA) --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-5 py-4 sm:px-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4 border-b border-slate-100 dark:border-slate-800">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Sinkronisasi Keaktifan LMS ke Modul Perwalian</h2>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-blue-50 text-blue-800 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60">
                            Cocok Otomatis via NPM
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Tarik waktu terakhir akses LMS, jumlah mata kuliah LMS, dan deteksi email default (<span class="font-mono">@tolong.diganti.emailnya</span>) ke daftar Mahasiswa Perwalian &amp; Early Warning.
                    </p>
                </div>

                <a href="{{ route('perwalian.students.index') }}"
                   class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-2 transition-colors shrink-0">
                    <svg class="w-4 h-4 text-orange-600 dark:text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                    <span>Buka Mahasiswa Perwalian</span>
                </a>
            </div>

            <div class="p-5 sm:px-6 space-y-4">
                <div class="flex flex-col md:flex-row md:items-end gap-3">
                    <div class="w-full md:w-64">
                        <label for="sync_period_id" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Periode Akademik SIBIMA</label>
                        <select id="sync_period_id" x-model="syncPeriodId"
                                class="w-full h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs sm:text-sm text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20">
                            @forelse($periods as $period)
                                <option value="{{ $period->id }}">{{ $period->name }} {{ $period->is_active ? '(Aktif)' : '' }}</option>
                            @empty
                                <option value="">Belum ada periode akademik</option>
                            @endforelse
                        </select>
                    </div>

                    <div class="flex-1">
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Kategori LMS yang Disinkronkan</label>
                        <div class="h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/40 flex items-center justify-between gap-2 text-xs">
                            <span x-show="selectedCategory" class="font-semibold text-slate-800 dark:text-slate-100 truncate" x-text="selectedCategoryName()"></span>
                            <span x-show="!selectedCategory" class="text-amber-700 dark:text-amber-300">Pilih kategori di Explorer bawah (atau klik Muat Data LMS dulu)</span>
                            <span x-show="selectedCategory" class="font-mono text-[11px] text-slate-500 dark:text-slate-400 shrink-0" x-text="'ID #' + selectedCategory"></span>
                        </div>
                    </div>

                    <button type="button"
                            @click="runSyncPerwalian()"
                            :disabled="syncingPerwalian || !hasToken || !selectedCategory || !syncPeriodId"
                            class="h-10 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs font-semibold shadow-sm inline-flex items-center justify-center gap-2 cursor-pointer transition-colors shrink-0">
                        <svg class="w-4 h-4" :class="syncingPerwalian ? 'animate-spin' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                        <span x-text="syncingPerwalian ? 'Menyinkronkan...' : 'Sinkronkan ke Perwalian'"></span>
                    </button>
                </div>

                <template x-if="syncPerwalianError">
                    <div class="rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 px-4 py-3 text-xs text-rose-800 dark:text-rose-200" x-text="syncPerwalianError"></div>
                </template>

                <template x-if="syncSummary">
                    <div class="rounded-xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/60 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="space-y-1">
                            <p class="text-xs font-bold text-emerald-900 dark:text-emerald-200">
                                Ringkasan Sinkronisasi Terakhir (<span x-text="syncSummary.category_name || '-'"></span>)
                            </p>
                            <p class="text-xs text-emerald-800/90 dark:text-emerald-300">
                                <strong x-text="syncSummary.courses_scanned ?? 0"></strong> kelas dipindai &middot;
                                <strong x-text="syncSummary.matched_students ?? 0"></strong> mahasiswa cocok NPM &middot;
                                <strong x-text="syncSummary.passive_count ?? 0"></strong> pasif/belum akses (&ge;14 hr) &middot;
                                <strong x-text="syncSummary.email_default_count ?? 0"></strong> email LMS default
                            </p>
                        </div>
                        <span class="text-[11px] text-emerald-700 dark:text-emerald-400 font-mono shrink-0" x-text="syncSummary.unmatched_students ? (syncSummary.unmatched_students + ' NPM tidak ada di SIBIMA') : '100% cocok'"></span>
                    </div>
                </template>
            </div>
        </section>

        {{-- Bottom Section: Explorer Data LMS (Live Preview) --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            {{-- Tier 1 Header --}}
            <div class="px-5 py-4 sm:px-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Explorer Data LMS (Live Preview)</h2>
                        <span x-show="exploredOnce"
                              class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-50 text-blue-800 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60 tabular-nums"
                              x-text="courses.length + ' Kelas'"></span>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Tinjau daftar kategori, mata kuliah, peserta (termasuk terakhir akses LMS), materi pertemuan, dan tugas langsung dari <span class="font-mono">lms.unsub.ac.id</span>.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <button type="button"
                            @click="loadExplorerData()"
                            :disabled="exploring || !hasToken"
                            class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs font-semibold shadow-sm inline-flex items-center gap-2 cursor-pointer transition-colors">
                        <svg class="w-4 h-4" :class="exploring ? 'animate-spin' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                        <span x-text="exploring ? 'Memuat Data LMS...' : 'Muat Data LMS'"></span>
                    </button>
                </div>
            </div>

            {{-- Tier 2 Toolbar --}}
            <div class="px-5 py-3.5 sm:px-6 bg-slate-50/60 dark:bg-slate-800/40 border-y border-slate-100 dark:border-slate-800 flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div class="flex flex-col sm:flex-row sm:items-center gap-3 flex-1">
                    <select x-model="selectedCategory"
                            @change="if (exploredOnce) fetchCourses()"
                            class="h-10 px-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs sm:text-sm text-slate-700 dark:text-slate-200 sm:w-72 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20">
                        <option value="">Semua Kategori / Prodi</option>
                        <template x-for="cat in categories" :key="cat.id">
                            <option :value="String(cat.id)" x-text="'— '.repeat(Math.max(0, (cat.depth || 1) - 1)) + cat.name + ' (' + cat.coursecount + ')'"></option>
                        </template>
                    </select>

                    <div class="relative flex-1 max-w-md">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <input type="text"
                               x-model="searchQuery"
                               @keydown.enter.prevent="fetchCourses()"
                               placeholder="Cari nama mata kuliah atau kode kelas..."
                               class="w-full h-10 pl-10 pr-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs sm:text-sm text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20">
                    </div>

                    <button type="button"
                            @click="fetchCourses()"
                            :disabled="exploring || !hasToken"
                            class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 disabled:opacity-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer transition-colors shrink-0">
                        Filter / Cari
                    </button>
                </div>

                <div class="text-xs text-slate-500 dark:text-slate-400 shrink-0" x-show="coursesSource">
                    Sumber: <span class="font-semibold text-slate-700 dark:text-slate-200" x-text="coursesSource === 'user_enrolled' ? 'Kelas Terdaftar Akun Token' : (coursesSource === 'category' ? 'Filter Kategori' : 'Katalog Global')"></span>
                </div>
            </div>

            {{-- Error Banner --}}
            <div x-show="coursesError" class="m-5 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 px-4 py-3 text-xs text-rose-800 dark:text-rose-200" x-text="coursesError"></div>
            <div x-show="categoriesError && !coursesError" class="mx-5 mt-4 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 px-4 py-2.5 text-xs text-amber-800 dark:text-amber-200" x-text="'Catatan Kategori: ' + categoriesError"></div>

            {{-- Table / Empty / Loading --}}
            <div x-show="!exploredOnce" class="p-10 text-center space-y-2">
                <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">Siap Menarik Data dari LMS Universitas Subang</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 max-w-lg mx-auto">
                    Klik tombol <strong>Muat Data LMS</strong> di kanan atas untuk memuat daftar kategori Fasilkom dan kelas perkuliahan yang dapat diakses oleh token Anda.
                </p>
            </div>

            <div x-show="exploring" class="p-6 space-y-3">
                <div class="h-10 rounded-xl bg-slate-100 dark:bg-slate-800 animate-pulse"></div>
                <div class="h-10 rounded-xl bg-slate-100 dark:bg-slate-800 animate-pulse"></div>
                <div class="h-10 rounded-xl bg-slate-100 dark:bg-slate-800 animate-pulse"></div>
            </div>

            <div x-show="exploredOnce && !exploring && courses.length === 0 && !coursesError" class="p-10 text-center space-y-1">
                <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">Tidak ada mata kuliah ditemukan</p>
                <p class="text-xs text-slate-500 dark:text-slate-400">Coba ubah filter kategori atau kata kunci pencarian.</p>
            </div>

            <div x-show="exploredOnce && !exploring && courses.length > 0" class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-sm">
                    <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                        <tr class="text-left text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <th class="px-6 py-3.5">Mata Kuliah / Kelas</th>
                            <th class="px-4 py-3.5">Kategori</th>
                            <th class="px-4 py-3.5">Peserta</th>
                            <th class="px-4 py-3.5">Status</th>
                            <th class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        <template x-for="course in courses" :key="course.id">
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30 transition-colors">
                                <td class="px-6 py-3.5">
                                    <p class="font-semibold text-slate-800 dark:text-slate-100" x-text="course.fullname"></p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 font-mono mt-0.5" x-text="(course.shortname || '-') + ' · ID #' + course.id"></p>
                                </td>
                                <td class="px-4 py-3.5 text-xs text-slate-600 dark:text-slate-300" x-text="course.categoryname || ('Kategori #' + course.categoryid)"></td>
                                <td class="px-4 py-3.5 text-xs text-slate-700 dark:text-slate-200 tabular-nums" x-text="course.enrolledusercount !== null ? (course.enrolledusercount + ' user') : '-'"></td>
                                <td class="px-4 py-3.5">
                                    <span x-show="course.visible" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                                        Aktif / Terlihat
                                    </span>
                                    <span x-show="!course.visible" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60">
                                        Tersembunyi
                                    </span>
                                </td>
                                <td class="px-6 py-3.5 text-right">
                                    <button type="button"
                                            @click="openCourseDetail(course)"
                                            class="h-8 px-3 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer transition-colors">
                                        <svg class="w-3.5 h-3.5 text-orange-600 dark:text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                        <span>Inspeksi Detail</span>
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Course Detail Modal --}}
        <div x-show="detailOpen"
             x-cloak
             @keydown.escape.window="detailOpen = false"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-sm">
            <div @click.outside="detailOpen = false"
                 class="w-full max-w-4xl max-h-[88vh] bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl flex flex-col overflow-hidden">
                {{-- Modal Header --}}
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-orange-600 dark:text-orange-400">Inspeksi Kelas LMS</p>
                        <h3 class="text-base sm:text-lg font-bold text-slate-800 dark:text-slate-100 truncate" x-text="detailCourse?.fullname || '-'"></h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 font-mono" x-text="detailCourse ? ((detailCourse.shortname || '-') + ' · Course ID #' + detailCourse.id) : ''"></p>
                    </div>
                    <button type="button" @click="detailOpen = false"
                            class="w-9 h-9 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 flex items-center justify-center cursor-pointer shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                {{-- Tabs --}}
                <div class="px-6 pt-3 border-b border-slate-100 dark:border-slate-800 flex flex-wrap gap-2 bg-slate-50/50 dark:bg-slate-800/30">
                    <button type="button" @click="detailTab = 'participants'"
                            :class="detailTab === 'participants' ? 'border-orange-600 text-orange-600 dark:text-orange-400 font-bold' : 'border-transparent text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 font-medium'"
                            class="pb-3 px-2 border-b-2 text-xs sm:text-sm cursor-pointer transition-colors">
                        Peserta &amp; Keaktifan
                        <span x-show="detailData" class="ml-1 px-1.5 py-0.5 rounded-full text-[10px] bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 tabular-nums"
                              x-text="((detailData?.teachers?.length || 0) + (detailData?.students?.length || 0))"></span>
                    </button>
                    <button type="button" @click="detailTab = 'contents'"
                            :class="detailTab === 'contents' ? 'border-orange-600 text-orange-600 dark:text-orange-400 font-bold' : 'border-transparent text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 font-medium'"
                            class="pb-3 px-2 border-b-2 text-xs sm:text-sm cursor-pointer transition-colors">
                        Materi &amp; Pertemuan
                        <span x-show="detailData" class="ml-1 px-1.5 py-0.5 rounded-full text-[10px] bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 tabular-nums"
                              x-text="detailData?.sections?.length || 0"></span>
                    </button>
                    <button type="button" @click="detailTab = 'assignments'"
                            :class="detailTab === 'assignments' ? 'border-orange-600 text-orange-600 dark:text-orange-400 font-bold' : 'border-transparent text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 font-medium'"
                            class="pb-3 px-2 border-b-2 text-xs sm:text-sm cursor-pointer transition-colors">
                        Tugas (Assignment)
                        <span x-show="detailData" class="ml-1 px-1.5 py-0.5 rounded-full text-[10px] bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 tabular-nums"
                              x-text="detailData?.assignments?.length || 0"></span>
                    </button>
                </div>

                {{-- Modal Body --}}
                <div class="p-6 overflow-y-auto flex-1 space-y-5">
                    <div x-show="detailLoading" class="space-y-3">
                        <div class="h-10 rounded-xl bg-slate-100 dark:bg-slate-800 animate-pulse"></div>
                        <div class="h-24 rounded-xl bg-slate-100 dark:bg-slate-800 animate-pulse"></div>
                        <div class="h-24 rounded-xl bg-slate-100 dark:bg-slate-800 animate-pulse"></div>
                    </div>

                    {{-- Tab 1: Participants --}}
                    <div x-show="!detailLoading && detailTab === 'participants'" class="space-y-5">
                        <template x-if="detailData?.enrolled_error">
                            <div class="rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 px-4 py-3 text-xs text-rose-800 dark:text-rose-200" x-text="detailData.enrolled_error"></div>
                        </template>

                        <div>
                            <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-2">
                                Dosen Pengampu / Pengajar (<span x-text="detailData?.teachers?.length || 0"></span>)
                            </h4>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <template x-for="t in (detailData?.teachers || [])" :key="t.id">
                                    <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 p-3 flex items-center justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate" x-text="t.fullname"></p>
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate" x-text="(t.username || '-') + (t.email ? ' · ' + t.email : '')"></p>
                                        </div>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60 shrink-0"
                                              x-text="t.lastaccess_human"></span>
                                    </div>
                                </template>
                                <div x-show="!detailData?.teachers?.length" class="col-span-full text-xs text-slate-500 dark:text-slate-400">
                                    Belum ada data pengajar.
                                </div>
                            </div>
                        </div>

                        <div>
                            <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-2">
                                Mahasiswa Terdaftar (<span x-text="detailData?.students?.length || 0"></span>)
                            </h4>
                            <div class="border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden">
                                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                                    <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                                        <tr class="text-left font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider text-[10px]">
                                            <th class="px-4 py-2.5">Nama Mahasiswa</th>
                                            <th class="px-4 py-2.5">Username / NPM</th>
                                            <th class="px-4 py-2.5">Terakhir Akses LMS</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                        <template x-for="s in (detailData?.students || [])" :key="s.id">
                                            <tr>
                                                <td class="px-4 py-2.5">
                                                    <p class="font-semibold text-slate-800 dark:text-slate-100" x-text="s.fullname"></p>
                                                    <p class="text-[11px] text-slate-500 dark:text-slate-400" x-text="s.email || '-'"></p>
                                                </td>
                                                <td class="px-4 py-2.5 font-mono text-slate-600 dark:text-slate-300" x-text="s.username || '-'"></td>
                                                <td class="px-4 py-2.5">
                                                    <span :class="s.lastaccess > 0 ? 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60' : 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60'"
                                                          class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold border"
                                                          x-text="s.lastaccess_human"></span>
                                                </td>
                                            </tr>
                                        </template>
                                        <tr x-show="!detailData?.students?.length">
                                            <td colspan="3" class="px-4 py-6 text-center text-slate-500 dark:text-slate-400">Belum ada mahasiswa terdaftar.</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    {{-- Tab 2: Contents --}}
                    <div x-show="!detailLoading && detailTab === 'contents'" class="space-y-4">
                        <template x-if="detailData?.contents_error">
                            <div class="rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 px-4 py-3 text-xs text-rose-800 dark:text-rose-200" x-text="detailData.contents_error"></div>
                        </template>

                        <div x-show="detailData && Object.keys(detailData.module_type_counts || {}).length > 0" class="flex flex-wrap gap-2">
                            <template x-for="(count, modname) in (detailData?.module_type_counts || {})" :key="modname">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700">
                                    <span x-text="moduleTypeLabel(modname)"></span>
                                    <span class="font-bold tabular-nums" x-text="count"></span>
                                </span>
                            </template>
                        </div>

                        <div class="space-y-2.5">
                            <template x-for="sec in (detailData?.sections || [])" :key="sec.id">
                                <div class="border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden">
                                    <div class="px-4 py-2.5 bg-slate-50/70 dark:bg-slate-800/40 flex items-center justify-between gap-2">
                                        <span class="text-xs font-bold text-slate-800 dark:text-slate-100" x-text="sec.name"></span>
                                        <span class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums" x-text="sec.modules_count + ' item'"></span>
                                    </div>
                                    <div x-show="sec.modules_count > 0" class="divide-y divide-slate-100 dark:divide-slate-800">
                                        <template x-for="mod in sec.modules" :key="mod.id">
                                            <div class="px-4 py-2 flex items-center justify-between gap-3 text-xs">
                                                <span class="text-slate-700 dark:text-slate-200" x-text="mod.name"></span>
                                                <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 shrink-0"
                                                      x-text="moduleTypeLabel(mod.modname)"></span>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Tab 3: Assignments --}}
                    <div x-show="!detailLoading && detailTab === 'assignments'" class="space-y-3">
                        <template x-if="detailData?.assignments_error">
                            <div class="rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 px-4 py-3 text-xs text-rose-800 dark:text-rose-200" x-text="detailData.assignments_error"></div>
                        </template>

                        <div class="border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden">
                            <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                                <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                                    <tr class="text-left font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider text-[10px]">
                                        <th class="px-4 py-2.5">Nama Tugas</th>
                                        <th class="px-4 py-2.5">Batas Waktu</th>
                                        <th class="px-4 py-2.5 text-right">Nilai Maksimal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                    <template x-for="a in (detailData?.assignments || [])" :key="a.id">
                                        <tr>
                                            <td class="px-4 py-2.5 font-semibold text-slate-800 dark:text-slate-100" x-text="a.name"></td>
                                            <td class="px-4 py-2.5 text-slate-600 dark:text-slate-300" x-text="a.duedate_formatted"></td>
                                            <td class="px-4 py-2.5 text-right font-mono text-slate-700 dark:text-slate-200" x-text="a.grade ?? '-'"></td>
                                        </tr>
                                    </template>
                                    <tr x-show="!detailData?.assignments?.length">
                                        <td colspan="3" class="px-4 py-6 text-center text-slate-500 dark:text-slate-400">Tidak ada tugas pada kelas ini.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

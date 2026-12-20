<x-app-layout>
    @php
        $sectionMeta = [
            'audit-kelas' => ['title' => 'Audit Kelengkapan Kelas (PBM)', 'desc' => 'Audit struktur pertemuan, materi ajar, evaluasi, dan skor kelengkapan kelas di LMS Unsub untuk kebutuhan AMI.'],
            'dosen' => ['title' => 'Keaktifan Dosen Pengampu LMS', 'desc' => 'Daftar dosen pengampu per mata kuliah beserta waktu terakhir akses dan aktivitas kelas di LMS.'],
            'mahasiswa' => ['title' => 'Keaktifan Mahasiswa di LMS', 'desc' => 'Pemantauan mahasiswa aktif vs pasif >= 14 hari vs belum pernah akses serta deteksi email default LMS.'],
            'evaluasi' => ['title' => 'Monitoring Tugas, Kuis & Evaluasi', 'desc' => 'Sebaran jumlah tugas (Assignment), kuis, forum diskusi, dan total modul aktivitas per mata kuliah.'],
            'progres' => ['title' => 'Kepatuhan Standar PBM (AMI)', 'desc' => 'Ringkasan pemenuhan indikator mutu perkuliahan daring lintas seluruh kelas teraudit.'],
            'feeder-vs-lms' => ['title' => 'Perbandingan Realisasi Tatap Muka (Feeder vs LMS)', 'desc' => 'Menyandingkan GetListAktivitasAjarDosen (Neo Feeder) dengan topik pertemuan terisi di LMS Unsub untuk audit AMI.'],
            'export' => ['title' => 'Export Laporan Audit PBM (AMI)', 'desc' => 'Unduh laporan hasil audit perkuliahan LMS dalam format Excel maupun PDF formal untuk borang AMI/Akreditasi.'],
        ];
        $meta = $sectionMeta[$section] ?? $sectionMeta['audit-kelas'];
    @endphp
    @section('title', $meta['title'] . ' — Dashboard Eksekutif')

    <div class="space-y-6"
         x-data="{
            syncing: false,
            syncError: null,
            syncSuccess: null,
            periodId: @js((string) ($selectedPeriod?->id ?? '')),
            categoryId: @js((string) ($lmsConfig['category_id'] ?? '')),
            categories: [],
            categoriesLoading: false,
            init() {
                this.loadCategories();
            },
            async loadCategories() {
                this.categoriesLoading = true;
                try {
                    const res = await fetch(@js(route('system-management.lms.explore.categories')), {
                        headers: { 'Accept': 'application/json' }
                    });
                    const json = await res.json();
                    if (json.ok && Array.isArray(json.items)) {
                        this.categories = json.items;
                        if (!this.categoryId && this.categories.length === 1) {
                            this.categoryId = String(this.categories[0].id);
                        }
                    }
                } catch (e) {} finally {
                    this.categoriesLoading = false;
                }
            },
            async runAuditSync() {
                if (this.syncing || !this.periodId || !this.categoryId) return;
                this.syncing = true;
                this.syncError = null;
                this.syncSuccess = null;
                try {
                    const res = await fetch(@js(route('executive.pbm.sync-audit')), {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''
                        },
                        body: JSON.stringify({
                            academic_period_id: Number(this.periodId),
                            category_id: Number(this.categoryId),
                        })
                    });
                    const json = await res.json();
                    if (!res.ok || !json.ok) {
                        this.syncError = json.message || 'Audit PBM LMS gagal.';
                    } else {
                        this.syncSuccess = 'Audit selesai: ' + json.stats.courses_audited + ' kelas diaudit (rata-rata skor ' + json.stats.avg_score + '%). Memuat ulang halaman...';
                        setTimeout(() => window.location.reload(), 900);
                    }
                } catch (e) {
                    this.syncError = 'Terjadi kesalahan jaringan saat menghubungi server.';
                } finally {
                    this.syncing = false;
                }
            }
         }">
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-5 py-5 sm:px-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2 mb-1.5">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-orange-50 text-orange-800 border border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800/60">
                            <span class="w-1.5 h-1.5 rounded-full bg-orange-500"></span>
                            Monitoring Perkuliahan (LMS Unsub)
                        </span>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700">
                            {{ $selectedPeriod ? 'Periode: ' . $selectedPeriod->name : 'Semua Periode' }}
                        </span>
                    </div>
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">{{ $meta['title'] }}</h1>
                    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">{{ $meta['desc'] }}</p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <a href="{{ route('executive.pbm.export-excel', request()->query()) }}"
                       class="h-10 px-3.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60 text-xs font-semibold inline-flex items-center gap-1.5">
                        <span>Export Excel</span>
                    </a>
                    <a href="{{ route('executive.pbm.export-pdf', request()->query()) }}" target="_blank"
                       class="h-10 px-3.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60 text-xs font-semibold inline-flex items-center gap-1.5">
                        <span>Cetak PDF</span>
                    </a>
                    <a href="{{ route('executive.index', request()->query()) }}"
                       class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5">
                        <span>Ringkasan</span>
                    </a>
                </div>
            </div>

            <div class="px-5 py-3.5 sm:px-6 border-t border-slate-100 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40 space-y-3">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                    <div class="flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-2.5">
                        <form method="GET" action="{{ route('executive.pbm.index', $section) }}" class="shrink-0">
                            <select name="period_id" onchange="this.form.submit()"
                                    style="padding-left: 0.875rem !important; padding-right: 2.25rem !important;"
                                    class="w-full sm:w-auto h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-800 dark:text-slate-100 cursor-pointer">
                                @foreach($periods as $p)
                                    <option value="{{ $p->id }}" @selected((int) ($filters['period_id'] ?? 0) === (int) $p->id)>{{ $p->name }}</option>
                                @endforeach
                            </select>
                        </form>

                        <select x-model="categoryId"
                                style="padding-left: 0.875rem !important; padding-right: 2.25rem !important;"
                                class="h-10 sm:min-w-[260px] sm:max-w-sm rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-800 dark:text-slate-100 cursor-pointer">
                            <option value="" x-text="categoriesLoading ? 'Memuat kategori Fasilkom & SI...' : 'Pilih Kategori / Prodi LMS'"></option>
                            <template x-for="cat in categories" :key="cat.id">
                                <option :value="String(cat.id)" x-text="cat.name + ' (ID #' + cat.id + ')'"></option>
                            </template>
                        </select>
                    </div>

                    <button type="button"
                            @click="runAuditSync()"
                            :disabled="syncing || !categoryId || !periodId"
                            class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs font-semibold shadow-sm inline-flex items-center justify-center gap-2 cursor-pointer transition-colors shrink-0 whitespace-nowrap">
                        <svg class="w-4 h-4 shrink-0" :class="syncing ? 'animate-spin' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                        <span x-text="syncing ? 'Mengaudit Kelas LMS...' : 'Tarik Audit Kelas LMS'"></span>
                    </button>
                </div>

                <template x-if="syncSuccess">
                    <div class="rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 px-3.5 py-2 text-xs text-emerald-800 dark:text-emerald-200" x-text="syncSuccess"></div>
                </template>
                <template x-if="syncError">
                    <div class="rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 px-3.5 py-2 text-xs text-rose-800 dark:text-rose-200" x-text="syncError"></div>
                </template>

                @php
                    $tabLabels = [
                        'audit-kelas' => 'Kelengkapan Kelas',
                        'dosen' => 'Dosen Pengampu',
                        'mahasiswa' => 'Mahasiswa LMS',
                        'evaluasi' => 'Tugas & Kuis',
                        'progres' => 'Rekap & Grafik AMI',
                        'feeder-vs-lms' => 'Feeder vs LMS',
                        'export' => 'Unduh Laporan',
                    ];
                @endphp
                <div class="flex flex-wrap items-center gap-1.5 pt-1 border-t border-slate-200/70 dark:border-slate-700/70">
                    @foreach($sectionMeta as $key => $info)
                        <a href="{{ route('executive.pbm.index', array_merge(['section' => $key], request()->query())) }}"
                           class="h-9 px-3.5 rounded-lg text-xs font-semibold inline-flex items-center transition-colors border whitespace-nowrap {{ $section === $key ? 'bg-orange-600 text-white border-orange-600 shadow-sm' : 'bg-white hover:bg-slate-50 text-slate-700 border-slate-200 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 dark:border-slate-700' }}">
                            {{ $tabLabels[$key] ?? $info['title'] }}
                        </a>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- 4 KPI Cards --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Kelas LMS Teraudit</p>
                <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-1.5 tabular-nums">{{ number_format($kpis['courses_audited']) }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">{{ $kpis['complete_courses'] }} lengkap &middot; {{ $kpis['needs_attention_courses'] }} perlu lengkapi</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Rata-rata Skor Kelengkapan</p>
                <p class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-1.5 tabular-nums">{{ $kpis['avg_completeness'] }}%</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Pertemuan, materi, evaluasi &amp; dosen</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Total Tugas &amp; Kuis</p>
                <p class="text-2xl font-bold text-blue-600 dark:text-blue-400 mt-1.5 tabular-nums">{{ number_format($kpis['total_assignments_quizzes']) }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Aktivitas evaluasi terdata di LMS</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Mahasiswa Pasif LMS</p>
                <p class="text-2xl font-bold text-rose-600 dark:text-rose-400 mt-1.5 tabular-nums">{{ number_format($kpis['students_passive']) }}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Dari {{ $kpis['students_synced'] }} sinkron &middot; {{ $kpis['students_email_default'] }} email default</p>
            </div>
        </section>

        @if($section === 'audit-kelas' || $section === 'evaluasi')
            @php $list = $section === 'evaluasi' ? $evalAudits : $audits; @endphp
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800">
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ $meta['title'] }}</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                        <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                            <tr class="text-left font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider text-[10px]">
                                <th class="px-6 py-3">Mata Kuliah</th>
                                <th class="px-4 py-3 text-center">Pertemuan Terisi</th>
                                <th class="px-4 py-3 text-center">Materi / Tugas / Kuis</th>
                                <th class="px-4 py-3 text-center">Mhs Aktif</th>
                                <th class="px-6 py-3 text-right">Skor &amp; Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($list as $a)
                                <tr>
                                    <td class="px-6 py-3.5">
                                        <p class="font-bold text-slate-800 dark:text-slate-100">{{ $a->fullname }}</p>
                                        <p class="text-[11px] text-slate-500 font-mono">{{ $a->shortname ?: '-' }}</p>
                                    </td>
                                    <td class="px-4 py-3.5 text-center tabular-nums">{{ $a->filled_section_count }}/{{ $a->section_count }}</td>
                                    <td class="px-4 py-3.5 text-center tabular-nums">{{ $a->resource_count }} / {{ $a->assignment_count }} / {{ $a->quiz_count }}</td>
                                    <td class="px-4 py-3.5 text-center tabular-nums">{{ $a->active_student_count }}/{{ $a->student_count }}</td>
                                    <td class="px-6 py-3.5 text-right">
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $a->status_badge_class }}">
                                            {{ $a->completeness_score }}% &middot; {{ $a->status_label }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-6 py-8 text-center text-slate-500">Belum ada data audit LMS. Masukkan ID Kategori LMS di atas lalu klik <strong>Tarik Audit Kelas LMS</strong>.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

        @elseif($section === 'dosen')
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800">
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Keaktifan Dosen Pengampu di LMS</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                        <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                            <tr class="text-left font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider text-[10px]">
                                <th class="px-6 py-3">Dosen Pengampu</th>
                                <th class="px-4 py-3">Mata Kuliah</th>
                                <th class="px-4 py-3 text-center">Pertemuan / Modul</th>
                                <th class="px-6 py-3 text-right">Akses Terakhir LMS</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($teacherRows as $t)
                                <tr>
                                    <td class="px-6 py-3.5">
                                        <p class="font-bold text-slate-800 dark:text-slate-100">{{ $t['teacher_name'] }}</p>
                                        <p class="text-[11px] text-slate-500 font-mono">{{ $t['teacher_nidn'] }}</p>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <p class="font-semibold text-slate-800 dark:text-slate-100">{{ $t['course_fullname'] }}</p>
                                        <p class="text-[11px] text-slate-500 font-mono">{{ $t['course_shortname'] }}</p>
                                    </td>
                                    <td class="px-4 py-3.5 text-center tabular-nums">{{ $t['filled_sections'] }} pert. &middot; {{ $t['total_modules'] }} item</td>
                                    <td class="px-6 py-3.5 text-right">
                                        @if($t['last_access_at'])
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $t['last_access_at']->diffInDays(now()) <= 30 ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300' : 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300' }}">
                                                {{ $t['last_access_at']->locale('id')->diffForHumans() }}
                                            </span>
                                        @else
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300">Belum Pernah Akses</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-6 py-8 text-center text-slate-500">Belum ada data dosen pengampu teraudit.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

        @elseif($section === 'mahasiswa')
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Keaktifan Mahasiswa di LMS (Diurutkan dari Pasif)</h2>
                    <span class="text-xs text-slate-500">{{ $studentSnaps->count() }} mahasiswa</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                        <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                            <tr class="text-left font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider text-[10px]">
                                <th class="px-6 py-3">Mahasiswa</th>
                                <th class="px-4 py-3 text-center">Kelas LMS</th>
                                <th class="px-4 py-3">Status Email LMS</th>
                                <th class="px-6 py-3 text-right">Aktivitas LMS</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($studentSnaps->take(60) as $s)
                                <tr>
                                    <td class="px-6 py-3">
                                        <p class="font-bold text-slate-800 dark:text-slate-100">{{ $s->student?->name ?? $s->moodle_username }}</p>
                                        <p class="text-[11px] text-slate-500 font-mono">{{ $s->student?->identifier ?? $s->moodle_username }}</p>
                                    </td>
                                    <td class="px-4 py-3 text-center tabular-nums">{{ $s->course_count }} MK</td>
                                    <td class="px-4 py-3">
                                        @if($s->email_needs_update)
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300">Email Default</span>
                                        @else
                                            <span class="text-slate-600 dark:text-slate-300">{{ $s->moodle_email ?? '-' }}</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-3 text-right">
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $s->activity_badge_class }}">{{ $s->activity_label }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-6 py-8 text-center text-slate-500">Belum ada data sinkronisasi mahasiswa LMS pada periode ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

        @elseif($section === 'feeder-vs-lms')
            <section x-data="{
                        fStatus: 'all',
                        fSearch: '',
                        syncingFeeder: false,
                        feederMsg: null,
                        feederErr: null,
                        async syncFeeder() {
                            if (this.syncingFeeder || !periodId) return;
                            this.syncingFeeder = true;
                            this.feederMsg = null;
                            this.feederErr = null;
                            try {
                                const res = await fetch(@js(route('executive.pbm.sync-feeder')), {
                                    method: 'POST',
                                    headers: {
                                        'Accept': 'application/json',
                                        'Content-Type': 'application/json',
                                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''
                                    },
                                    body: JSON.stringify({ academic_period_id: Number(periodId) })
                                });
                                const json = await res.json();
                                if (!res.ok || !json.ok) {
                                    this.feederErr = json.message || 'Gagal menarik data Neo Feeder.';
                                } else {
                                    this.feederMsg = 'Sinkronisasi berhasil: ' + json.stats.synced + ' kelas ditarik dari Neo Feeder. Memuat ulang...';
                                    setTimeout(() => window.location.reload(), 900);
                                }
                            } catch (e) {
                                this.feederErr = 'Terjadi kesalahan jaringan saat menghubungi server.';
                            } finally {
                                this.syncingFeeder = false;
                            }
                        }
                     }"
                     class="space-y-4">
                {{-- Sub KPI Bar --}}
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                        <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Total Kelas Feeder</p>
                        <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-1 tabular-nums">{{ number_format($feederStats['total_classes'] ?? 0) }}</p>
                    </div>
                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                        <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Rata-rata Realisasi Feeder</p>
                        <p class="text-2xl font-bold text-blue-600 dark:text-blue-400 mt-1 tabular-nums">{{ $feederStats['avg_feeder'] ?? 0 }} <span class="text-xs font-medium text-slate-400">/ 16</span></p>
                    </div>
                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                        <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Rata-rata Topik Terisi LMS</p>
                        <p class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums">{{ $feederStats['avg_lms'] ?? 0 }} <span class="text-xs font-medium text-slate-400">/ 16</span></p>
                    </div>
                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
                        <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Perlu Audit / Belum di LMS</p>
                        <p class="text-2xl font-bold text-rose-600 dark:text-rose-400 mt-1 tabular-nums">{{ number_format($feederStats['needs_audit_count'] ?? 0) }}</p>
                    </div>
                </div>

                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-1.5">
                            @foreach([
                                'all' => 'Semua (' . ($feederVsLmsRows->count()) . ')',
                                'ok' => 'Selaras (' . ($feederVsLmsRows->where('status_key', 'ok')->count()) . ')',
                                'warn' => 'Selisih Ringan (' . ($feederVsLmsRows->where('status_key', 'warn')->count()) . ')',
                                'bad' => 'Perlu Audit (' . ($feederVsLmsRows->where('status_key', 'bad')->count()) . ')',
                                'unmatched' => 'Belum di LMS (' . ($feederVsLmsRows->where('status_key', 'unmatched')->count()) . ')',
                            ] as $fk => $flabel)
                                <button type="button" @click="fStatus = '{{ $fk }}'"
                                        :class="fStatus === '{{ $fk }}' ? 'bg-orange-600 text-white border-orange-600' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800'"
                                        class="h-8 px-3 rounded-lg text-xs font-semibold border transition-colors cursor-pointer whitespace-nowrap">
                                    {{ $flabel }}
                                </button>
                            @endforeach
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <input type="search" x-model="fSearch" placeholder="Cari mata kuliah / dosen..."
                                   class="h-9 w-full sm:w-56 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs text-slate-800 dark:text-slate-100">
                            <button type="button" @click="syncFeeder()" :disabled="syncingFeeder || !periodId"
                                    class="h-9 px-3.5 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 cursor-pointer whitespace-nowrap">
                                <svg class="w-3.5 h-3.5" :class="syncingFeeder ? 'animate-spin' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                                <span x-text="syncingFeeder ? 'Menarik Feeder...' : 'Tarik Rekap Feeder'"></span>
                            </button>
                        </div>
                    </div>

                    <template x-if="feederMsg">
                        <div class="mx-5 mt-3 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 px-3.5 py-2 text-xs text-emerald-800 dark:text-emerald-200" x-text="feederMsg"></div>
                    </template>
                    <template x-if="feederErr">
                        <div class="mx-5 mt-3 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 px-3.5 py-2 text-xs text-rose-800 dark:text-rose-200" x-text="feederErr"></div>
                    </template>

                    <div class="px-5 py-2.5 border-b border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/30 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-600 dark:text-slate-400">
                        <div class="flex flex-wrap items-center gap-4">
                            <span class="inline-flex items-center gap-1.5 font-semibold"><span class="w-3 h-2 rounded-sm bg-blue-600"></span>Realisasi Neo Feeder</span>
                            <span class="inline-flex items-center gap-1.5 font-semibold"><span class="w-3 h-2 rounded-sm bg-emerald-600"></span>Topik Terisi LMS Unsub</span>
                        </div>
                        <span>Delta = Pertemuan LMS &minus; Realisasi Feeder</span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                            <thead class="bg-slate-50/70 dark:bg-slate-800/40">
                                <tr class="text-left font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider text-[10px]">
                                    <th class="px-5 py-3">Mata Kuliah &amp; Kelas</th>
                                    <th class="px-4 py-3">Dosen Pengampu</th>
                                    <th class="px-4 py-3 min-w-[260px]">Perbandingan Tatap Muka</th>
                                    <th class="px-4 py-3 text-center">Selisih</th>
                                    <th class="px-5 py-3 text-right">Status Audit</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @forelse($feederVsLmsRows as $row)
                                    @php
                                        $blob = mb_strtolower($row['course_name'] . ' ' . $row['teacher_name'] . ' ' . $row['course_code']);
                                        $fp = min(100, round(($row['feeder_realisasi'] / $row['rencana']) * 100));
                                        $lp = $row['lms_filled'] !== null ? min(100, round(($row['lms_filled'] / $row['rencana']) * 100)) : 0;
                                        $badgeCls = match($row['status_key']) {
                                            'ok' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60',
                                            'warn' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
                                            'bad' => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60',
                                            default => 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
                                        };
                                    @endphp
                                    <tr x-show="(fStatus === 'all' || fStatus === '{{ $row['status_key'] }}') && (!fSearch.trim() || @js($blob).includes(fSearch.trim().toLowerCase()))"
                                        class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition-colors">
                                        <td class="px-5 py-3.5">
                                            <p class="font-bold text-slate-800 dark:text-slate-100">{{ $row['course_name'] }}</p>
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400">Kelas {{ $row['class_name'] }}{{ $row['sks'] ? ' · ' . $row['sks'] . ' SKS' : '' }}</p>
                                        </td>
                                        <td class="px-4 py-3.5 font-medium text-slate-700 dark:text-slate-200">{{ $row['teacher_name'] }}</td>
                                        <td class="px-4 py-3.5">
                                            <div class="space-y-1.5">
                                                <div class="grid grid-cols-[46px_1fr_42px] items-center gap-2 text-[11px]">
                                                    <span class="font-bold text-blue-700 dark:text-blue-400">Feeder</span>
                                                    <div class="h-2 rounded-full bg-slate-200 dark:bg-slate-700 overflow-hidden">
                                                        <div class="h-full rounded-full bg-blue-600" style="width: {{ $fp }}%"></div>
                                                    </div>
                                                    <span class="text-right font-bold tabular-nums text-slate-700 dark:text-slate-200">{{ $row['feeder_realisasi'] }}/{{ $row['rencana'] }}</span>
                                                </div>
                                                <div class="grid grid-cols-[46px_1fr_42px] items-center gap-2 text-[11px]">
                                                    <span class="font-bold text-emerald-700 dark:text-emerald-400">LMS</span>
                                                    <div class="h-2 rounded-full bg-slate-200 dark:bg-slate-700 overflow-hidden">
                                                        <div class="h-full rounded-full bg-emerald-600" style="width: {{ $lp }}%"></div>
                                                    </div>
                                                    <span class="text-right font-bold tabular-nums text-slate-700 dark:text-slate-200">{{ $row['lms_filled'] !== null ? ($row['lms_filled'] . '/' . $row['rencana']) : '-' }}</span>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3.5 text-center">
                                            @if($row['delta'] !== null)
                                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold border tabular-nums {{ $badgeCls }}">
                                                    {{ $row['delta'] > 0 ? '+' . $row['delta'] : $row['delta'] }} pert.
                                                </span>
                                            @else
                                                <span class="text-slate-400">-</span>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3.5 text-right">
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border whitespace-nowrap {{ $badgeCls }}">{{ $row['status_label'] }}</span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-6 py-10 text-center text-slate-500 dark:text-slate-400">
                                            Belum ada data realisasi tatap muka dari Neo Feeder pada periode ini. Klik <strong>Tarik Rekap Feeder</strong> di kanan atas untuk memulai sinkronisasi.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

        @elseif($section === 'progres' || $section === 'export')
            @php
                $scaleGroups = [
                    4 => [
                        'label' => 'Sangat Lengkap',
                        'short' => 'Sangat Lengkap (4)',
                        'range' => '>= 85%',
                        'desc' => 'Indikator terpenuhi secara menyeluruh, rinci, dan melampaui standar.',
                        'bar' => 'bg-emerald-500 dark:bg-emerald-400',
                        'badge' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60',
                        'dot' => 'bg-emerald-500',
                        'items' => $audits->filter(fn ($a) => $a->completeness_score >= 85)->sortBy('fullname')->values(),
                    ],
                    3 => [
                        'label' => 'Lengkap',
                        'short' => 'Lengkap (3)',
                        'range' => '70–84%',
                        'desc' => 'Indikator terpenuhi sesuai standar.',
                        'bar' => 'bg-amber-400 dark:bg-amber-400',
                        'badge' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
                        'dot' => 'bg-amber-400',
                        'items' => $audits->filter(fn ($a) => $a->completeness_score >= 70 && $a->completeness_score < 85)->sortBy('fullname')->values(),
                    ],
                    2 => [
                        'label' => 'Cukup Lengkap',
                        'short' => 'Cukup Lengkap (2)',
                        'range' => '45–69%',
                        'desc' => 'Indikator ada, tetapi masih terbatas / belum konsisten.',
                        'bar' => 'bg-orange-500 dark:bg-orange-400',
                        'badge' => 'bg-orange-50 text-orange-800 border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800/60',
                        'dot' => 'bg-orange-500',
                        'items' => $audits->filter(fn ($a) => $a->completeness_score >= 45 && $a->completeness_score < 70)->sortBy('fullname')->values(),
                    ],
                    1 => [
                        'label' => 'Kurang Lengkap',
                        'short' => 'Kurang Lengkap (1)',
                        'range' => '< 45%',
                        'desc' => 'Indikator hampir tidak ada atau tidak terpenuhi.',
                        'bar' => 'bg-rose-500 dark:bg-rose-400',
                        'badge' => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60',
                        'dot' => 'bg-rose-500',
                        'items' => $audits->filter(fn ($a) => $a->completeness_score < 45)->sortBy('fullname')->values(),
                    ],
                ];
            @endphp

            @if($section === 'progres')
                {{-- Grouped Horizontal Bar Chart: Rekap Pembelajaran LMS (Skala 1-4) --}}
                <section x-data="{ scaleFilter: 'all' }"
                         class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
                    <div class="grid grid-cols-1 lg:grid-cols-12">
                        {{-- Left Explanation Panel --}}
                        <div class="lg:col-span-4 p-6 border-b lg:border-b-0 lg:border-r border-slate-200 dark:border-slate-800 flex flex-col justify-between gap-5 bg-slate-50/50 dark:bg-slate-800/30">
                            <div class="space-y-4">
                                <div>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60 mb-2">
                                        Skala 1–4
                                    </span>
                                    <h2 class="text-xl font-extrabold text-slate-900 dark:text-white tracking-tight leading-tight uppercase">
                                        Rekap Pembelajaran LMS
                                    </h2>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1.5 leading-relaxed">
                                        Rekap berdasarkan pemantauan otomatis pada LMS Unsub. Nilai skala 1–4 diturunkan dari skor kelengkapan kelas:
                                    </p>
                                </div>

                                <ul class="space-y-2.5 text-xs">
                                    @foreach($scaleGroups as $score => $grp)
                                        <li class="flex items-start gap-2.5">
                                            <span class="w-2.5 h-2.5 rounded-full {{ $grp['dot'] }} shrink-0 mt-1"></span>
                                            <div class="min-w-0">
                                                <p class="font-bold text-slate-800 dark:text-slate-100">
                                                    {{ $grp['label'] }} ({{ $score }})
                                                    <span class="font-medium text-slate-500 dark:text-slate-400">&middot; {{ $grp['items']->count() }} MK</span>
                                                </p>
                                                <p class="text-[11px] text-slate-500 dark:text-slate-400 leading-relaxed">{{ $grp['desc'] }} ({{ $grp['range'] }})</p>
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>

                            <div class="pt-4 border-t border-slate-200/80 dark:border-slate-700/80">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">Indikator Audit</p>
                                <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                                    Struktur pertemuan, Materi pembelajaran, Tugas/Kuis, Forum diskusi, Keaktifan dosen, dan Partisipasi mahasiswa.
                                </p>
                            </div>
                        </div>

                        {{-- Right Grouped Horizontal Bar Chart --}}
                        <div class="lg:col-span-8 p-5 sm:p-6 space-y-4 min-w-0">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <button type="button" @click="scaleFilter = 'all'"
                                            :class="scaleFilter === 'all' ? 'bg-orange-600 text-white border-orange-600' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800'"
                                            class="h-8 px-3 rounded-lg text-[11px] font-semibold border transition-colors cursor-pointer">
                                        Semua ({{ $audits->count() }})
                                    </button>
                                    @foreach($scaleGroups as $score => $grp)
                                        <button type="button" @click="scaleFilter = '{{ $score }}'"
                                                :class="scaleFilter === '{{ $score }}' ? 'bg-orange-600 text-white border-orange-600' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800'"
                                                class="h-8 px-3 rounded-lg text-[11px] font-semibold border transition-colors cursor-pointer">
                                            Skala {{ $score }} ({{ $grp['items']->count() }})
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            @if($audits->isEmpty())
                                <div class="py-12 text-center text-xs text-slate-500 dark:text-slate-400">
                                    Belum ada data audit LMS pada periode ini. Silakan klik <strong>Tarik Audit Kelas LMS</strong> di atas.
                                </div>
                            @else
                                <div class="overflow-x-auto">
                                    <div class="min-w-[540px] border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden">
                                        @foreach($scaleGroups as $score => $grp)
                                            @if($grp['items']->isNotEmpty())
                                                <div x-show="scaleFilter === 'all' || scaleFilter === '{{ $score }}'"
                                                     class="grid grid-cols-12 border-b border-slate-200 dark:border-slate-800 last:border-b-0">
                                                    {{-- Vertical Group Header --}}
                                                    <div class="col-span-2 bg-slate-50/80 dark:bg-slate-800/50 border-r border-slate-200 dark:border-slate-800 px-2 py-3 flex items-center justify-center">
                                                        <span class="text-[11px] font-bold text-slate-700 dark:text-slate-200 text-center leading-tight">
                                                            {{ $grp['label'] }}
                                                            <span class="block text-[10px] font-semibold text-slate-500 dark:text-slate-400 mt-0.5">({{ $grp['items']->count() }} MK)</span>
                                                        </span>
                                                    </div>

                                                    {{-- Bars --}}
                                                    <div class="col-span-10 divide-y divide-slate-100 dark:divide-slate-800/70">
                                                        @foreach($grp['items'] as $a)
                                                            <div class="grid grid-cols-12 items-center gap-2 px-3 py-2 hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-colors"
                                                                 title="{{ $a->fullname }} — Skor {{ $a->completeness_score }}% ({{ $a->filled_section_count }}/{{ $a->section_count }} pert., {{ $a->resource_count }} materi, {{ $a->assignment_count }} tugas, {{ $a->quiz_count }} kuis)">
                                                                <div class="col-span-5 text-right pr-2 min-w-0">
                                                                    <p class="text-[11px] font-medium text-slate-700 dark:text-slate-200 truncate">{{ $a->fullname }}</p>
                                                                </div>
                                                                <div class="col-span-7 relative h-5 flex items-center">
                                                                    {{-- Subtle vertical grid lines at 0, 1, 2, 3, 4 --}}
                                                                    <div class="absolute inset-0 grid grid-cols-4 pointer-events-none">
                                                                        <div class="border-l border-slate-200/80 dark:border-slate-700/70"></div>
                                                                        <div class="border-l border-slate-200/80 dark:border-slate-700/70"></div>
                                                                        <div class="border-l border-slate-200/80 dark:border-slate-700/70"></div>
                                                                        <div class="border-l border-r border-slate-200/80 dark:border-slate-700/70"></div>
                                                                    </div>
                                                                    <div class="relative h-3.5 rounded-r-md {{ $grp['bar'] }} flex items-center justify-end pr-1.5 transition-all"
                                                                         style="width: {{ ($score / 4) * 100 }}%">
                                                                        <span class="text-[10px] font-extrabold text-slate-900 leading-none">{{ $score }}</span>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            @endif
                                        @endforeach

                                        {{-- X-Axis Labels --}}
                                        <div class="grid grid-cols-12 bg-slate-50/70 dark:bg-slate-800/40 border-t border-slate-200 dark:border-slate-800 px-3 py-1.5">
                                            <div class="col-span-2"></div>
                                            <div class="col-span-10 grid grid-cols-12">
                                                <div class="col-span-5"></div>
                                                <div class="col-span-7 flex justify-between text-[10px] font-semibold text-slate-500 dark:text-slate-400 tabular-nums">
                                                    <span>0</span>
                                                    <span>1</span>
                                                    <span>2</span>
                                                    <span>3</span>
                                                    <span>4</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </section>
            @endif

            <section class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm space-y-4">
                    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Pemenuhan Indikator Mutu PBM (AMI)</h2>
                    @php $totalAud = max(1, $kpis['courses_audited']); @endphp
                    @foreach([
                        ['label' => 'Pertemuan Terisi >= 8 Topik', 'val' => $amiCompliance['sections_ok']],
                        ['label' => 'Memiliki Tugas atau Kuis', 'val' => $amiCompliance['eval_ok']],
                        ['label' => 'Dosen Aktif <= 30 Hari Terakhir', 'val' => $amiCompliance['teacher_active']],
                        ['label' => 'Partisipasi Mahasiswa Aktif >= 70%', 'val' => $amiCompliance['students_active_70']],
                    ] as $ind)
                        @php $pct = $kpis['courses_audited'] > 0 ? round(($ind['val'] / $totalAud) * 100) : 0; @endphp
                        <div>
                            <div class="flex justify-between text-xs mb-1">
                                <span class="font-semibold text-slate-700 dark:text-slate-200">{{ $ind['label'] }}</span>
                                <span class="font-bold tabular-nums">{{ $ind['val'] }}/{{ $kpis['courses_audited'] }} ({{ $pct }}%)</span>
                            </div>
                            <div class="h-2.5 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                                <div class="h-full rounded-full bg-emerald-600" style="width: {{ $pct }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm flex flex-col justify-between gap-4">
                    <div>
                        <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Unduh Paket Bukti Audit PBM (AMI)</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Gunakan berkas Excel atau PDF berikut sebagai lampiran bukti dukung Audit Mutu Internal (AMI) dan Borang Akreditasi Program Studi.</p>
                    </div>
                    <div class="flex flex-wrap gap-3">
                        <a href="{{ route('executive.pbm.export-excel', request()->query()) }}"
                           class="h-10 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-2">
                            <span>Download Excel (.xlsx)</span>
                        </a>
                        <a href="{{ route('executive.pbm.export-pdf', request()->query()) }}" target="_blank"
                           class="h-10 px-4 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-2">
                            <span>Cetak Laporan PDF</span>
                        </a>
                    </div>
                </div>
            </section>
        @endif
    </div>
</x-app-layout>

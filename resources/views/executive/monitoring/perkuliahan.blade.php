<x-app-layout>
    @php
        $sectionMeta = [
            'audit-kelas' => ['title' => 'Audit Kelengkapan Kelas (PBM)', 'desc' => 'Audit struktur pertemuan, materi ajar, evaluasi, dan skor kelengkapan kelas di LMS Unsub untuk kebutuhan AMI.'],
            'dosen' => ['title' => 'Keaktifan Dosen Pengampu LMS', 'desc' => 'Daftar dosen pengampu per mata kuliah beserta waktu terakhir akses dan aktivitas kelas di LMS.'],
            'mahasiswa' => ['title' => 'Keaktifan Mahasiswa di LMS', 'desc' => 'Pemantauan mahasiswa aktif vs pasif >= 14 hari vs belum pernah akses serta deteksi email default LMS.'],
            'evaluasi' => ['title' => 'Monitoring Tugas, Kuis & Evaluasi', 'desc' => 'Sebaran jumlah tugas (Assignment), kuis, forum diskusi, dan total modul aktivitas per mata kuliah.'],
            'progres' => ['title' => 'Kepatuhan Standar PBM (AMI)', 'desc' => 'Ringkasan pemenuhan indikator mutu perkuliahan daring lintas seluruh kelas teraudit.'],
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
                    <form method="GET" action="{{ route('executive.pbm.index', $section) }}" class="flex flex-wrap items-center gap-2.5">
                        <select name="period_id" onchange="this.form.submit()" class="h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 px-3">
                            @foreach($periods as $p)
                                <option value="{{ $p->id }}" @selected((int) ($filters['period_id'] ?? 0) === (int) $p->id)>{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </form>

                    <div class="flex flex-wrap items-center gap-2">
                        <input type="number" x-model="categoryId" min="1" placeholder="ID Kategori LMS (mis. 25)"
                               class="h-10 w-48 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100">
                        <button type="button"
                                @click="runAuditSync()"
                                :disabled="syncing || !categoryId || !periodId"
                                class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 disabled:opacity-50 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-2 cursor-pointer transition-colors">
                            <svg class="w-4 h-4" :class="syncing ? 'animate-spin' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                            <span x-text="syncing ? 'Mengaudit Kelas LMS...' : 'Tarik Audit Kelas LMS'"></span>
                        </button>
                    </div>
                </div>

                <template x-if="syncSuccess">
                    <div class="rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 px-3.5 py-2 text-xs text-emerald-800 dark:text-emerald-200" x-text="syncSuccess"></div>
                </template>
                <template x-if="syncError">
                    <div class="rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 px-3.5 py-2 text-xs text-rose-800 dark:text-rose-200" x-text="syncError"></div>
                </template>

                <div class="flex flex-wrap items-center gap-1.5">
                    @foreach($sectionMeta as $key => $info)
                        <a href="{{ route('executive.pbm.index', array_merge(['section' => $key], request()->query())) }}"
                           class="h-8 px-3 rounded-lg text-xs font-semibold inline-flex items-center transition-colors border {{ $section === $key ? 'bg-orange-600 text-white border-orange-600 shadow-sm' : 'bg-white hover:bg-slate-50 text-slate-700 border-slate-200 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 dark:border-slate-700' }}">
                            {{ str_replace(['Audit ', 'Keaktifan ', 'Monitoring ', 'Kepatuhan ', 'Export Laporan '], '', $info['title']) }}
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

        @elseif($section === 'progres' || $section === 'export')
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

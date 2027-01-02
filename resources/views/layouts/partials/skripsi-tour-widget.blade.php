@php
    $tourActiveModule = $topbarActiveModuleKey ?? ($resolvedActiveModule ?? 'skripsi');
    $tourUserRole = $topbarUser->role ?? (Auth::user()?->role ?? null);
    $allowedTourRoles = $tourActiveModule === 'mbkm'
        ? ['mahasiswa', 'dosen', 'mitra']
        : ['mahasiswa', 'dosen'];
    $showTourWidget = in_array($tourActiveModule, ['skripsi', 'perwalian', 'mbkm'], true)
        && in_array($tourUserRole, $allowedTourRoles, true);
@endphp

@if($showTourWidget)
    @php
        $tourModuleLabel = match ($tourActiveModule) {
            'perwalian' => 'Perwalian Akademik',
            'mbkm' => 'MBKM',
            default => 'Tugas Akhir',
        };
        $tourRoleLabel = match ($tourUserRole) {
            'dosen' => 'Dosen',
            'mitra' => 'Mitra',
            default => 'Mahasiswa',
        };
        $tourCatalog = [];

        if ($tourActiveModule === 'mbkm') {
            $tourCatalog = match ($tourUserRole) {
                'mitra' => [
                    [
                        'id' => 'mbkm-mitra-dashboard',
                        'title' => 'Dashboard & Menu Mitra MBKM',
                        'description' => 'Kenali menu peserta, seminar UTS/UAS, dan verifikasi absensi.',
                        'url' => route('mbkm.index'),
                        'matches' => request()->routeIs('mbkm.index'),
                    ],
                    [
                        'id' => 'mbkm-mitra-peserta',
                        'title' => 'Peserta MBKM, Logbook & Nilai',
                        'description' => 'Validasi logbook harian dan isi penilaian DPL Mitra.',
                        'url' => route('mbkm.students.index'),
                        'matches' => request()->routeIs('mbkm.students.*') || request()->routeIs('mbkm.registrations.*'),
                    ],
                    [
                        'id' => 'mbkm-mitra-seminar',
                        'title' => 'Seminar MBKM (UTS & UAS)',
                        'description' => 'Lihat jadwal, slide presentasi, revisi, dan evaluasi seminar.',
                        'url' => route('mbkm.seminars.index'),
                        'matches' => request()->routeIs('mbkm.seminars.*'),
                    ],
                    [
                        'id' => 'mbkm-mitra-absensi',
                        'title' => 'Monitoring & Verifikasi Absensi',
                        'description' => 'Pantau kehadiran harian dan verifikasi foto/lokasi peserta.',
                        'url' => route('mbkm.attendances.index'),
                        'matches' => request()->routeIs('mbkm.attendances.*'),
                    ],
                ],
                'dosen' => [
                    [
                        'id' => 'mbkm-dosen-dashboard',
                        'title' => 'Dashboard & Menu Dosen MBKM',
                        'description' => 'Kenali menu mahasiswa, bimbingan, seminar, dan absensi.',
                        'url' => route('mbkm.index'),
                        'matches' => request()->routeIs('mbkm.index'),
                    ],
                    [
                        'id' => 'mbkm-dosen-mahasiswa',
                        'title' => 'Mahasiswa MBKM, Logbook & Nilai',
                        'description' => 'Validasi logbook, cek absensi, nilai & konversi SKS.',
                        'url' => route('mbkm.students.index'),
                        'matches' => request()->routeIs('mbkm.students.*') || request()->routeIs('mbkm.registrations.*'),
                    ],
                    [
                        'id' => 'mbkm-dosen-bimbingan',
                        'title' => 'Kelola Bimbingan MBKM',
                        'description' => 'Jadwal konsultasi, tinjau catatan, dan arahan pembimbing.',
                        'url' => route('mbkm.mentoring.index'),
                        'matches' => request()->routeIs('mbkm.mentoring.*'),
                    ],
                    [
                        'id' => 'mbkm-dosen-seminar',
                        'title' => 'Seminar MBKM (UTS & UAS)',
                        'description' => 'Jadwal seminar, catatan revisi UTS, dan nilai/revisi UAS.',
                        'url' => route('mbkm.seminars.index'),
                        'matches' => request()->routeIs('mbkm.seminars.*'),
                    ],
                    [
                        'id' => 'mbkm-dosen-absensi',
                        'title' => 'Monitoring Absensi MBKM',
                        'description' => 'Pantau kehadiran harian dan verifikasi absensi peserta.',
                        'url' => route('mbkm.attendances.index'),
                        'matches' => request()->routeIs('mbkm.attendances.*'),
                    ],
                ],
                default => [
                    [
                        'id' => 'mbkm-mhs-dashboard',
                        'title' => 'Dashboard & Menu MBKM',
                        'description' => 'Kenali alur pendaftaran, logbook, absensi, dan seminar.',
                        'url' => route('mbkm.index'),
                        'matches' => request()->routeIs('mbkm.index'),
                    ],
                    [
                        'id' => 'mbkm-mhs-daftar',
                        'title' => 'Pendaftaran Program MBKM',
                        'description' => 'Pilih BKP, isi mitra & jadwal, dan unggah dokumen daftar.',
                        'url' => route('mbkm.create'),
                        'matches' => request()->routeIs('mbkm.create'),
                    ],
                    [
                        'id' => 'mbkm-mhs-kegiatan',
                        'title' => 'Kegiatan, Logbook & Sertifikat',
                        'description' => 'Isi logbook, absensi harian, berkas akhir, dan unduh sertifikat.',
                        'url' => route('mbkm.students.index'),
                        'matches' => request()->routeIs('mbkm.students.*') || request()->routeIs('mbkm.registrations.*'),
                    ],
                    [
                        'id' => 'mbkm-mhs-bimbingan',
                        'title' => 'Bimbingan MBKM',
                        'description' => 'Pantau jadwal konsultasi dan catatan progres bersama dosen.',
                        'url' => route('mbkm.mentoring.index'),
                        'matches' => request()->routeIs('mbkm.mentoring.*'),
                    ],
                    [
                        'id' => 'mbkm-mhs-seminar',
                        'title' => 'Seminar MBKM (UTS & UAS)',
                        'description' => 'Cek jadwal seminar, unggah slide, revisi, dan nilai.',
                        'url' => route('mbkm.seminars.index'),
                        'matches' => request()->routeIs('mbkm.seminars.*'),
                    ],
                ],
            };
        } elseif ($tourActiveModule === 'perwalian') {
            $tourCatalog = $tourUserRole === 'dosen'
                ? [
                    [
                        'id' => 'perwalian-dosen-dashboard',
                        'title' => 'Dashboard & Menu Dosen PA',
                        'description' => 'Kenali seluruh menu perwalian, absensi QR, dan peta sebaran.',
                        'url' => route('perwalian.index'),
                        'matches' => request()->routeIs('perwalian.index'),
                    ],
                    [
                        'id' => 'perwalian-dosen-jadwal',
                        'title' => 'Jadwal Perwalian Anda',
                        'description' => 'Lihat slot jadwal, kelas Reguler/Karyawan, dan catatan.',
                        'url' => route('perwalian.schedule.index'),
                        'matches' => request()->routeIs('perwalian.schedule.*'),
                    ],
                    [
                        'id' => 'perwalian-dosen-mahasiswa',
                        'title' => 'Mahasiswa Perwalian & Catatan',
                        'description' => 'Pantau KRS/IPK, kehadiran, dan tulis arahan perwalian.',
                        'url' => route('perwalian.students.index'),
                        'matches' => request()->routeIs('perwalian.students.*'),
                    ],
                    [
                        'id' => 'perwalian-dosen-absensi-qr',
                        'title' => 'Membuka Absensi QR / PIN',
                        'description' => 'Buat QR Code & PIN sementara lalu cetak Daftar Hadir PDF.',
                        'url' => route('perwalian.students.index'),
                        'matches' => request()->routeIs('perwalian.students.*'),
                    ],
                    [
                        'id' => 'perwalian-dosen-riwayat',
                        'title' => 'Riwayat Perwalian',
                        'description' => 'Arsip catatan perwalian mahasiswa lintas semester.',
                        'url' => route('perwalian.history.index'),
                        'matches' => request()->routeIs('perwalian.history.*'),
                    ],
                    [
                        'id' => 'perwalian-dosen-peta',
                        'title' => 'Peta Sebaran Domisili',
                        'description' => 'Visualisasi geografis domisili mahasiswa bimbingan PA.',
                        'url' => route('perwalian.map.index'),
                        'matches' => request()->routeIs('perwalian.map.*'),
                    ],
                ]
                : [
                    [
                        'id' => 'perwalian-mhs-dashboard',
                        'title' => 'Dashboard & Menu Perwalian',
                        'description' => 'Kenali jadwal, perwalian aktif, dan riwayat akademik.',
                        'url' => route('perwalian.index'),
                        'matches' => request()->routeIs('perwalian.index'),
                    ],
                    [
                        'id' => 'perwalian-mhs-jadwal',
                        'title' => 'Jadwal Perwalian Dosen PA',
                        'description' => 'Cek tanggal, jam, dan lokasi perwalian Reguler/Karyawan.',
                        'url' => route('perwalian.schedule.index'),
                        'matches' => request()->routeIs('perwalian.schedule.*'),
                    ],
                    [
                        'id' => 'perwalian-mhs-aktif',
                        'title' => 'Perwalian Semester & Cetak Kartu',
                        'description' => 'Isi/absen perwalian aktif dan cetak Kartu Kendali PDF.',
                        'url' => route('perwalian.history.index'),
                        'matches' => request()->routeIs('perwalian.history.*'),
                    ],
                    [
                        'id' => 'perwalian-mhs-riwayat-akademik',
                        'title' => 'Riwayat Akademik, KRS & IPK',
                        'description' => 'Pantau IPK, IPS, SKS, dan arsip perwalian lintas semester.',
                        'url' => route('perwalian.academic-history'),
                        'matches' => request()->routeIs('perwalian.academic-history'),
                    ],
                ];
        } else {
            $mhsHasThesis = $tourUserRole === 'mahasiswa'
                ? (bool) cache()->remember('u_' . Auth::id() . '_thesis_sidebar', 30, fn () => \App\Models\Thesis::where('student_id', Auth::id())->first())
                : false;

            $tourSeminarWaveId = null;
            $tourDefenseWaveId = null;
            if ($tourUserRole === 'dosen' && Auth::id()) {
                $tourExaminerWaves = cache()->remember('u_' . Auth::id() . '_tour_examiner_waves', 60, function () {
                    $uid = Auth::id();
                    $seminarWaveId = null;
                    $defenseWaveId = null;

                    try {
                        $activeWaveId = \App\Models\Wave::getCurrentActive()?->id;

                        $seminarBase = fn () => \App\Models\SeminarScheduleDetail::has('thesis.student')
                            ->join('seminar_schedules', 'seminar_schedule_details.seminar_schedule_id', '=', 'seminar_schedules.id')
                            ->where(function ($q) use ($uid) {
                                $q->where('seminar_schedule_details.examiner1_id', $uid)
                                    ->orWhere('seminar_schedule_details.examiner2_id', $uid);
                            });

                        if ($activeWaveId && $seminarBase()->where('seminar_schedules.wave_id', $activeWaveId)->exists()) {
                            $seminarWaveId = $activeWaveId;
                        } else {
                            $seminarWaveId = $seminarBase()
                                ->whereNotNull('seminar_schedules.wave_id')
                                ->orderByDesc('seminar_schedules.date')
                                ->value('seminar_schedules.wave_id');
                        }

                        $defenseBase = fn () => \App\Models\ThesisDefenseScheduleDetail::has('thesis.student')
                            ->join('thesis_defense_schedules', 'thesis_defense_schedule_details.thesis_defense_schedule_id', '=', 'thesis_defense_schedules.id')
                            ->where(function ($q) use ($uid) {
                                $q->where('thesis_defense_schedule_details.examiner1_id', $uid)
                                    ->orWhere('thesis_defense_schedule_details.examiner2_id', $uid)
                                    ->orWhereHas('thesis', function ($t) use ($uid) {
                                        $t->where('pembimbing1_id', $uid);
                                    });
                            });

                        if ($activeWaveId && $defenseBase()->where('thesis_defense_schedules.wave_id', $activeWaveId)->exists()) {
                            $defenseWaveId = $activeWaveId;
                        } else {
                            $defenseWaveId = $defenseBase()
                                ->whereNotNull('thesis_defense_schedules.wave_id')
                                ->orderByDesc('thesis_defense_schedules.date')
                                ->value('thesis_defense_schedules.wave_id');
                        }
                    } catch (\Throwable $e) {
                        $seminarWaveId = null;
                        $defenseWaveId = null;
                    }

                    return [
                        'seminar' => $seminarWaveId,
                        'defense' => $defenseWaveId,
                    ];
                });

                $tourSeminarWaveId = $tourExaminerWaves['seminar'] ?? null;
                $tourDefenseWaveId = $tourExaminerWaves['defense'] ?? null;
            }

            $tourCatalog = $tourUserRole === 'dosen'
                ? [
                    [
                        'id' => 'dosen-dashboard',
                        'title' => 'Dashboard & Navigasi Dosen',
                        'description' => 'Kenali seluruh menu bimbingan, surat tugas, dan ujian.',
                        'url' => route('dashboard'),
                        'matches' => request()->routeIs('dashboard'),
                    ],
                    [
                        'id' => 'dosen-acc-seminar-sidang',
                        'title' => 'Mahasiswa Bimbingan & ACC',
                        'description' => 'Filter, pratinjau cepat, logbook & ACC Seminar/Sidang.',
                        'url' => route('theses.index'),
                        'matches' => request()->routeIs('theses.index') || request()->routeIs('theses.logbooks'),
                    ],
                    [
                        'id' => 'dosen-jadwal-bimbingan',
                        'title' => 'Membuat Jadwal Bimbingan',
                        'description' => 'Atur jadwal sesi bimbingan individu atau kelompok.',
                        'url' => route('mentoring-sessions.index'),
                        'matches' => request()->routeIs('mentoring-sessions.*'),
                    ],
                    [
                        'id' => 'dosen-surat-tugas',
                        'title' => 'Surat Tugas Pembimbing (BKD)',
                        'description' => 'Pilih periode/SK dan cetak PDF untuk BKD atau SISTER.',
                        'url' => route('advisor-decrees.surat-tugas'),
                        'matches' => request()->routeIs('advisor-decrees.*'),
                    ],
                    [
                        'id' => 'dosen-jadwal-seminar',
                        'title' => 'Jadwal Ujian Seminar',
                        'description' => 'Cek jadwal, ruangan/Meet, peran, dan ekspor PDF.',
                        'url' => route('seminar-schedules.index'),
                        'matches' => request()->routeIs('seminar-schedules.*'),
                    ],
                    [
                        'id' => 'dosen-jadwal-sidang',
                        'title' => 'Jadwal Ujian Sidang',
                        'description' => 'Cek jadwal sidang, dewan penguji, dan berita acara.',
                        'url' => route('thesis-defense-schedules.index'),
                        'matches' => request()->routeIs('thesis-defense-schedules.*'),
                    ],
                    [
                        'id' => 'dosen-penguji-seminar',
                        'title' => 'Memberikan Revisi Seminar',
                        'description' => 'Tulis poin revisi, pantau perbaikan, dan ACC revisi seminar.',
                        'url' => $tourSeminarWaveId ? route('seminar-examiner.index', ['wave_id' => $tourSeminarWaveId]) : route('seminar-examiner.index'),
                        'matches' => request()->routeIs('seminar-examiner.show') || (request()->routeIs('seminar-examiner.index') && ($tourSeminarWaveId === null || (string) request('wave_id') === (string) $tourSeminarWaveId)),
                    ],
                    [
                        'id' => 'dosen-nilai-sidang',
                        'title' => 'Input Nilai Sidang Skripsi',
                        'description' => 'Buka formulir nilai sidang dan isi 3 komponen penilaian.',
                        'url' => $tourDefenseWaveId ? route('defense-examiner.index', ['wave_id' => $tourDefenseWaveId]) : route('defense-examiner.index'),
                        'matches' => request()->routeIs('defense-examiner.grading') || (request()->routeIs('defense-examiner.index') && ($tourDefenseWaveId === null || (string) request('wave_id') === (string) $tourDefenseWaveId)),
                    ],
                    [
                        'id' => 'dosen-revisi-sidang',
                        'title' => 'Memberikan Revisi Sidang',
                        'description' => 'Catat poin revisi pasca-sidang, feedback, dan ACC akhir.',
                        'url' => $tourDefenseWaveId ? route('defense-examiner.index', ['wave_id' => $tourDefenseWaveId]) : route('defense-examiner.index'),
                        'matches' => request()->routeIs('defense-examiner.show') || (request()->routeIs('defense-examiner.index') && ($tourDefenseWaveId === null || (string) request('wave_id') === (string) $tourDefenseWaveId)),
                    ],
                ]
                : [
                    [
                        'id' => 'mhs-alur-skripsi',
                        'title' => 'Dashboard & 6 Tahap Skripsi',
                        'description' => 'Peta alur lengkap dari pengajuan judul hingga Yudisium.',
                        'url' => route('dashboard'),
                        'matches' => request()->routeIs('dashboard'),
                    ],
                    [
                        'id' => 'mhs-pengajuan-judul',
                        'title' => '1. Pengajuan Judul Skripsi',
                        'description' => $mhsHasThesis
                            ? 'Tahap selesai — lihat ringkasan status pengajuan judul.'
                            : 'Ajukan rencana judul & cek kemiripan otomatis.',
                        'url' => $mhsHasThesis ? route('logbooks.index') : route('theses.create'),
                        'matches' => $mhsHasThesis ? true : request()->routeIs('theses.create'),
                    ],
                    [
                        'id' => 'mhs-jadwal-bimbingan',
                        'title' => 'Jadwal & Presensi Bimbingan',
                        'description' => 'Lihat jadwal dosen, presensi hadir, atau ajukan izin.',
                        'url' => route('mentoring-sessions.index'),
                        'matches' => request()->routeIs('mentoring-sessions.*') || request()->routeIs('mentoring.student_index'),
                    ],
                    [
                        'id' => 'mhs-logbook-acc',
                        'title' => 'Logbook & Status ACC',
                        'description' => 'Cek jumlah bimbingan P1/P2 dan kesiapan Seminar/Sidang.',
                        'url' => route('logbooks.index'),
                        'matches' => request()->routeIs('logbooks.*'),
                    ],
                    [
                        'id' => 'mhs-daftar-seminar',
                        'title' => '2. Pendaftaran Seminar Proposal',
                        'description' => 'Syarat kelayakan, unggah dokumen, dan cetak formulir PDF.',
                        'url' => route('seminar-applications.index'),
                        'matches' => request()->routeIs('seminar-applications.*'),
                    ],
                    [
                        'id' => 'mhs-revisi-seminar',
                        'title' => '3. Revisi Hasil Seminar',
                        'description' => 'Tindak lanjuti catatan penguji & cetak lembar revisi.',
                        'url' => route('student-seminar-revisions.index'),
                        'matches' => request()->routeIs('student-seminar-revisions.*'),
                    ],
                    [
                        'id' => 'mhs-daftar-sidang',
                        'title' => '4. Pendaftaran Sidang Skripsi',
                        'description' => 'Syarat, berkas fisik (termasuk 4 buku) & formulir PDF.',
                        'url' => route('thesis-defense-applications.index'),
                        'matches' => request()->routeIs('thesis-defense-applications.*'),
                    ],
                    [
                        'id' => 'mhs-revisi-sidang',
                        'title' => '5. Revisi Hasil Sidang',
                        'description' => 'Perbaiki catatan sidang & pantau ACC dewan penguji.',
                        'url' => route('student-defense-revisions.index'),
                        'matches' => request()->routeIs('student-defense-revisions.*'),
                    ],
                    [
                        'id' => 'mhs-yudisium-skl',
                        'title' => '6. Yudisium & SKL Digital',
                        'description' => 'Bebas tanggungan, berkas yudisium, dan unduh SKL PDF.',
                        'url' => route('student.graduation'),
                        'matches' => request()->routeIs('student.graduation'),
                    ],
                ];
        }

        $currentTourItem = collect($tourCatalog)->first(fn ($item) => $item['matches'] && $item['id'] !== 'mhs-pengajuan-judul')
            ?? collect($tourCatalog)->firstWhere('matches', true);
    @endphp

    <div class="relative"
         x-data="{
             open: false,
             completed: [],
             catalog: @js($tourCatalog),
             currentTour: @js($currentTourItem),
             syncCompleted() {
                 if (typeof window.sibimaGetCompletedTours === 'function') {
                     this.completed = window.sibimaGetCompletedTours();
                 }
             },
             isDone(id) {
                 return this.completed.includes(id);
             },
             get completedCount() {
                 return this.catalog.filter(t => this.isDone(t.id)).length;
             },
             launch(item) {
                 this.open = false;
                 if (!item) return;
                 if (item.matches && typeof window.sibimaStartTour === 'function') {
                     setTimeout(() => window.sibimaStartTour(item.id), 120);
                 } else {
                     const sep = item.url.includes('?') ? '&' : '?';
                     window.location.href = item.url + sep + 'tour=' + encodeURIComponent(item.id);
                 }
             },
             init() {
                 this.syncCompleted();
                 window.addEventListener('sibima-tour-updated', () => this.syncCompleted());
             }
         }">
        <button type="button"
                data-tour="topbar-help-btn"
                @click="open = !open; if (open) syncCompleted();"
                @keydown.escape.window="open = false"
                :aria-expanded="open"
                aria-label="Buka Panduan Interaktif {{ $tourModuleLabel }}"
                title="Panduan Interaktif"
                class="w-10 h-10 rounded-xl flex items-center justify-center text-slate-500 dark:text-slate-400 hover:text-orange-600 dark:hover:text-orange-400 hover:bg-orange-50 dark:hover:bg-slate-700 transition-all relative cursor-pointer">
            <svg aria-hidden="true" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <span x-show="completedCount === 0"
                  x-cloak
                  class="absolute top-2 right-2 w-2 h-2 rounded-full bg-orange-500 ring-2 ring-white dark:ring-slate-800"></span>
        </button>

        <div x-show="open"
             x-cloak
             @click.away="open = false"
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
             x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
             class="fixed sm:absolute right-3 sm:right-0 left-3 sm:left-auto top-16 sm:top-auto sm:mt-2 w-auto sm:w-96 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 shadow-xl overflow-hidden z-50">
            {{-- Header --}}
            <div class="px-4 py-3.5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <h3 class="text-xs font-bold text-slate-800 dark:text-slate-100">Panduan Interaktif</h3>
                        <span class="px-2 py-0.5 rounded-md bg-orange-50 dark:bg-orange-950/40 text-orange-700 dark:text-orange-300 border border-orange-200/80 dark:border-orange-800/60 text-[10px] font-bold uppercase tracking-wide">
                            {{ $tourRoleLabel }}
                        </span>
                    </div>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                        Tutorial langkah demi langkah modul {{ $tourModuleLabel }}
                    </p>
                </div>
                <span class="px-2 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-[11px] font-bold text-slate-600 dark:text-slate-300 tabular-nums shrink-0"
                      x-text="completedCount + '/' + catalog.length"></span>
            </div>

            {{-- Highlighted Current Page Tour --}}
            <template x-if="currentTour">
                <div class="p-3 bg-orange-50/70 dark:bg-orange-950/30 border-b border-orange-100 dark:border-orange-900/50">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-orange-700 dark:text-orange-400">Tutorial Halaman Ini</p>
                            <p class="text-xs font-bold text-slate-800 dark:text-slate-100 mt-0.5" x-text="currentTour.title"></p>
                            <p class="text-[11px] text-slate-600 dark:text-slate-300 mt-0.5 leading-snug" x-text="currentTour.description"></p>
                        </div>
                    </div>
                    <button type="button"
                            @click="launch(currentTour)"
                            class="mt-2.5 w-full h-9 inline-flex items-center justify-center gap-1.5 rounded-xl bg-orange-600 hover:bg-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 text-white text-xs font-bold shadow-sm transition-colors cursor-pointer">
                        <svg aria-hidden="true" class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <span x-text="isDone(currentTour.id) ? 'Putar Ulang Tur Halaman Ini' : 'Mulai Tur Sekarang'"></span>
                    </button>
                </div>
            </template>

            {{-- All Role Tutorials --}}
            <div class="p-2 max-h-72 overflow-y-auto space-y-1">
                <p class="px-2.5 pt-1 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                    Daftar Tutorial
                </p>
                <template x-for="item in catalog" :key="item.id">
                    <button type="button"
                            @click="launch(item)"
                            class="w-full text-left px-2.5 py-2 rounded-xl flex items-start gap-2.5 transition-colors cursor-pointer"
                            :class="item.matches && item.id !== 'mhs-pengajuan-judul' ? 'bg-slate-50 dark:bg-slate-800/80' : 'hover:bg-slate-50 dark:hover:bg-slate-800'">
                        <span class="w-5 h-5 rounded-full flex items-center justify-center shrink-0 mt-0.5 border transition-colors"
                              :class="isDone(item.id) ? 'bg-emerald-50 border-emerald-200 text-emerald-600 dark:bg-emerald-950/50 dark:border-emerald-800 dark:text-emerald-400' : 'bg-white border-slate-200 text-slate-400 dark:bg-slate-900 dark:border-slate-700 dark:text-slate-500'">
                            <template x-if="isDone(item.id)">
                                <svg aria-hidden="true" class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path>
                                </svg>
                            </template>
                            <template x-if="!isDone(item.id)">
                                <svg aria-hidden="true" class="w-2.5 h-2.5" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M8 5v14l11-7z"></path>
                                </svg>
                            </template>
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate" x-text="item.title"></span>
                                <span x-show="item.matches && item.id !== 'mhs-pengajuan-judul'"
                                      class="text-[10px] font-semibold text-orange-600 dark:text-orange-400 shrink-0">Halaman ini</span>
                            </div>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 leading-snug mt-0.5" x-text="item.description"></p>
                        </div>
                    </button>
                </template>
            </div>

            {{-- Footer --}}
            <div class="px-4 py-2.5 bg-slate-50/80 dark:bg-slate-800/40 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between">
                <a href="{{ route('faqs.index') }}" class="text-[11px] font-semibold text-orange-600 dark:text-orange-400 hover:underline">
                    Lihat FAQ Lengkap
                </a>
                <button type="button"
                        @click="open = false"
                        class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 cursor-pointer">
                    Tutup
                </button>
            </div>
        </div>
    </div>
@endif

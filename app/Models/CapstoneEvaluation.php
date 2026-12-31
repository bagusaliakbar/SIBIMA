<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CapstoneEvaluation extends Model
{
    public const COURSE_CAPSTONE = 'capstone_project';
    public const COURSE_APSI = 'apsi_lanjut';
    public const COURSE_WORKSHOP = 'workshop_pemrograman';

    public const COURSES = [
        self::COURSE_CAPSTONE => 'Capstone Project',
        self::COURSE_APSI => 'APSI Lanjut',
        self::COURSE_WORKSHOP => 'Workshop Pemrograman',
    ];

    public const STAGE_UTS = 'uts';
    public const STAGE_UAS = 'uas';

    public const WEIGHT_UTS = 0.40;
    public const WEIGHT_UAS = 0.55;
    public const WEIGHT_ATTENDANCE = 0.05;
    public const TARGET_GUIDANCE_SESSIONS = 8;

    public const STAGES = [
        self::STAGE_UTS => 'UTS (Presentasi Progres ±50%)',
        self::STAGE_UAS => 'UAS (Presentasi & Demo Final 100%)',
    ];

    public const SCORE_LABELS = [
        4 => 'Sangat Baik',
        3 => 'Baik',
        2 => 'Cukup',
        1 => 'Kurang',
    ];

    protected $fillable = [
        'capstone_project_id',
        'capstone_member_id',
        'course_key',
        'stage',
        'evaluator_id',
        'scores',
        'total_points',
        'score_100',
        'grade',
        'notes',
        'evaluated_at',
    ];

    protected $casts = [
        'scores' => 'array',
        'total_points' => 'integer',
        'score_100' => 'float',
        'evaluated_at' => 'datetime',
    ];

    public static function rubricFor(string $courseKey, string $stage): array
    {
        $rubrics = [
            self::STAGE_UTS => [
                self::COURSE_CAPSTONE => [
                    'focus' => 'Rencana dan capaian milestone, pengendalian dan integrasi awal, etika dan kerja tim, serta presentasi progres',
                    'aspects' => [
                        [
                            'key' => 'rencana_capaian_milestone',
                            'label' => 'Rencana dan capaian milestone (15.1)',
                            'indicator' => 'Capaian milestone',
                            'cpl' => 'CPL-2',
                            'cpmk' => 'CPMK-15',
                            'weight' => 15,
                            'levels' => [
                                4 => 'Rencana lengkap, progres di atas 50% terbukti',
                                3 => 'Rencana lengkap, progres sekitar 50%',
                                2 => 'Rencana kurang lengkap, progres di bawah 50%',
                                1 => 'Rencana dan progres tidak jelas',
                            ],
                        ],
                        [
                            'key' => 'pengendalian_integrasi_awal',
                            'label' => 'Pengendalian dan integrasi awal (15.2)',
                            'indicator' => 'APSI & implementasi',
                            'cpl' => 'CPL-2',
                            'cpmk' => 'CPMK-15',
                            'weight' => 10,
                            'levels' => [
                                4 => 'Risiko dan perubahan terkendali, analisis dan prototype selaras',
                                3 => 'Terpantau, sebagian besar selaras',
                                2 => 'Pemantauan tidak rutin, integrasi minim',
                                1 => 'Tidak ada pengendalian dan integrasi',
                            ],
                        ],
                        [
                            'key' => 'etika_kerja_tim',
                            'label' => 'Etika dan kerja tim (16.1)',
                            'indicator' => 'Kolaborasi & tanggung jawab',
                            'cpl' => 'CPL-2',
                            'cpmk' => 'CPMK-16',
                            'weight' => 8,
                            'levels' => [
                                4 => 'Peran jelas, kontribusi merata, izin data lengkap',
                                3 => 'Peran jelas, kontribusi cukup merata',
                                2 => 'Kontribusi timpang, izin belum lengkap',
                                1 => 'Tidak ada pembagian peran atau izin',
                            ],
                        ],
                        [
                            'key' => 'presentasi_progres',
                            'label' => 'Presentasi progres (16.2)',
                            'indicator' => 'Kejelasan penyampaian',
                            'cpl' => 'CPL-2',
                            'cpmk' => 'CPMK-16',
                            'weight' => 7,
                            'levels' => [
                                4 => 'Sistematis dan meyakinkan',
                                3 => 'Jelas',
                                2 => 'Kurang jelas',
                                1 => 'Tidak jelas',
                            ],
                        ],
                    ],
                ],
                self::COURSE_APSI => [
                    'focus' => 'Identifikasi kebutuhan, analisis proses bisnis, pemodelan awal UML/BPMN, dan draf SRS',
                    'aspects' => [
                        [
                            'key' => 'identifikasi_kebutuhan',
                            'label' => 'Identifikasi kebutuhan (07.1)',
                            'indicator' => 'Stakeholder & kebutuhan',
                            'cpl' => 'CPL-3',
                            'cpmk' => 'CPMK-07',
                            'weight' => 8,
                            'levels' => [
                                4 => 'Stakeholder dan kebutuhan lengkap, tervalidasi, terprioritas',
                                3 => 'Lengkap, validasi sebagian',
                                2 => 'Banyak kebutuhan terlewat',
                                1 => 'Tidak jelas',
                            ],
                        ],
                        [
                            'key' => 'analisis_proses_bisnis',
                            'label' => 'Analisis proses bisnis (07.2)',
                            'indicator' => 'Alur bisnis',
                            'cpl' => 'CPL-3',
                            'cpmk' => 'CPMK-07',
                            'weight' => 10,
                            'levels' => [
                                4 => 'Proses berjalan dan usulan akurat, akar masalah jelas',
                                3 => 'Alur logis, analisis cukup',
                                2 => 'Alur kurang logis',
                                1 => 'Tidak ada analisis',
                            ],
                        ],
                        [
                            'key' => 'pemodelan_awal_uml_bpmn',
                            'label' => 'Pemodelan awal UML/BPMN (07.3)',
                            'indicator' => 'UML/BPMN',
                            'cpl' => 'CPL-3',
                            'cpmk' => 'CPMK-07',
                            'weight' => 12,
                            'levels' => [
                                4 => 'Lengkap, konsisten, notasi benar',
                                3 => 'Kesalahan kecil',
                                2 => 'Banyak kesalahan',
                                1 => 'Tidak sesuai',
                            ],
                        ],
                        [
                            'key' => 'draf_srs',
                            'label' => 'Draf SRS (08.1)',
                            'indicator' => 'Draft SRS',
                            'cpl' => 'CPL-3',
                            'cpmk' => 'CPMK-08',
                            'weight' => 10,
                            'levels' => [
                                4 => 'Sistematis, kebutuhan dapat diuji',
                                3 => 'Cukup sistematis',
                                2 => 'Tidak runtut',
                                1 => 'Tidak ada',
                            ],
                        ],
                    ],
                ],
                self::COURSE_WORKSHOP => [
                    'focus' => 'Logika, struktur & penguasaan kode, lingkungan, arsitektur & Git, serta prototype & modul dasar',
                    'aspects' => [
                        [
                            'key' => 'logika_struktur_penguasaan_kode',
                            'label' => 'Logika, struktur & penguasaan kode (09.1)',
                            'indicator' => 'Logika & struktur kode',
                            'cpl' => 'CPL-3',
                            'cpmk' => 'CPMK-09',
                            'weight' => 10,
                            'levels' => [
                                4 => 'Kode rapi, modular, sesuai standar clean code, serta logika program dapat dijelaskan dengan tepat.',
                                3 => 'Kode cukup rapi dan logika utama dapat dipahami serta dijelaskan.',
                                2 => 'Kode sulit dipelihara atau penjelasan logika program terbatas.',
                                1 => 'Kode tidak terstruktur dan tidak dapat dijelaskan.',
                            ],
                        ],
                        [
                            'key' => 'lingkungan_arsitektur_git',
                            'label' => 'Lingkungan, arsitektur & Git (10.1)',
                            'indicator' => 'Environment & Git',
                            'cpl' => 'CPL-3',
                            'cpmk' => 'CPMK-10',
                            'weight' => 5,
                            'levels' => [
                                4 => 'Environment siap, arsitektur MVC terdokumentasi rapi, README jelas, dan riwayat commit/branch Git tertib.',
                                3 => 'Siap digunakan, struktur arsitektur jelas, Git berjalan meski dokumentasi minim.',
                                2 => 'Kurang siap, beberapa konfigurasi belum stabil atau Git tidak tertib.',
                                1 => 'Tidak siap / tidak dapat dijalankan di lingkungan pengembangan.',
                            ],
                        ],
                        [
                            'key' => 'prototype_modul_dasar',
                            'label' => 'Prototype & modul dasar (10.2)',
                            'indicator' => 'OOP, CRUD & autentikasi',
                            'cpl' => 'CPL-3',
                            'cpmk' => 'CPMK-10',
                            'weight' => 10,
                            'levels' => [
                                4 => 'Seluruh modul dasar (OOP, CRUD, autentikasi) berfungsi baik dan sesuai rancangan.',
                                3 => 'Sebagian besar modul dasar berfungsi dengan sedikit kekurangan minor.',
                                2 => 'Banyak error atau hanya sebagian kecil modul yang berjalan.',
                                1 => 'Tidak berjalan.',
                            ],
                        ],
                    ],
                ],
            ],
            self::STAGE_UAS => [
                self::COURSE_CAPSTONE => [
                    'focus' => 'Integrasi dan kesiapan produk, evaluasi dan nilai solusi, laporan dan presentasi akhir, artikel ilmiah, serta orisinalitas dan kontribusi individu',
                    'aspects' => [
                        [
                            'key' => 'integrasi_kesiapan_produk',
                            'label' => 'Integrasi dan kesiapan produk (15.2)',
                            'indicator' => 'APSI–Implementasi & kesiapan sistem',
                            'cpl' => 'CPL-2',
                            'cpmk' => 'CPMK-15',
                            'weight' => 18,
                            'levels' => [
                                4 => 'Terintegrasi penuh, stabil, siap pakai',
                                3 => 'Terintegrasi, ada kendala kecil',
                                2 => 'Sebagian belum terintegrasi',
                                1 => 'Tidak terintegrasi',
                            ],
                        ],
                        [
                            'key' => 'evaluasi_nilai_solusi',
                            'label' => 'Evaluasi dan nilai solusi (15.3)',
                            'indicator' => 'Manfaat, evaluasi & dampak',
                            'cpl' => 'CPL-2',
                            'cpmk' => 'CPMK-15',
                            'weight' => 7,
                            'levels' => [
                                4 => 'Manfaat terukur dan divalidasi pengguna',
                                3 => 'Manfaat jelas, ada umpan balik pengguna',
                                2 => 'Evaluasi terbatas',
                                1 => 'Tidak ada evaluasi',
                            ],
                        ],
                        [
                            'key' => 'laporan_presentasi_akhir',
                            'label' => 'Laporan dan presentasi akhir (16.2)',
                            'indicator' => 'Kelengkapan laporan & demo',
                            'cpl' => 'CPL-2',
                            'cpmk' => 'CPMK-16',
                            'weight' => 5,
                            'levels' => [
                                4 => 'Lengkap sesuai format, presentasi profesional',
                                3 => 'Lengkap dengan kekurangan kecil',
                                2 => 'Banyak bagian kurang',
                                1 => 'Tidak sesuai format',
                            ],
                        ],
                        [
                            'key' => 'artikel_ilmiah',
                            'label' => 'Artikel ilmiah (14.1)',
                            'indicator' => 'Draft, submit & LoA Jurnal SINTA',
                            'cpl' => 'CPL-2',
                            'cpmk' => 'CPMK-14',
                            'weight' => 15,
                            'levels' => [
                                4 => 'Sesuai template, sudah submit ke jurnal SINTA, bukti lengkap',
                                3 => 'Sudah submit, perlu perbaikan isi',
                                2 => 'Draf lengkap, belum submit',
                                1 => 'Draf tidak lengkap',
                            ],
                        ],
                        [
                            'key' => 'orisinalitas_kontribusi_individu',
                            'label' => 'Orisinalitas dan kontribusi individu (16.1)',
                            'indicator' => 'Keaslian & peran nyata individu',
                            'cpl' => 'CPL-2',
                            'cpmk' => 'CPMK-16',
                            'weight' => 5,
                            'levels' => [
                                4 => 'Sumber lengkap, kontribusi nyata dan terbukti',
                                3 => 'Sumber cukup, kontribusi baik',
                                2 => 'Sumber atau kontribusi lemah',
                                1 => 'Tidak dapat menjelaskan kontribusi',
                            ],
                        ],
                    ],
                ],
                self::COURSE_APSI => [
                    'focus' => 'Konsistensi model sistem, arsitektur, basis data & UI, kelengkapan SRS & SDD, ketertelusuran & kesesuaian implementasi, serta argumentasi & kolaborasi',
                    'aspects' => [
                        [
                            'key' => 'konsistensi_model_sistem',
                            'label' => 'Konsistensi model sistem (07.3)',
                            'indicator' => 'Konsistensi model',
                            'cpl' => 'CPL-2',
                            'cpmk' => 'CPMK-07',
                            'weight' => 15,
                            'levels' => [
                                4 => 'Semua model valid dan saling merujuk',
                                3 => 'Cukup konsisten',
                                2 => 'Banyak kesalahan',
                                1 => 'Tidak sesuai',
                            ],
                        ],
                        [
                            'key' => 'arsitektur_basis_data_ui',
                            'label' => 'Arsitektur, basis data, UI (07.4)',
                            'indicator' => 'Arsitektur, DB & UI',
                            'cpl' => 'CPL-2',
                            'cpmk' => 'CPMK-07',
                            'weight' => 15,
                            'levels' => [
                                4 => 'Tepat kebutuhan, data ternormalisasi, UI teruji pengguna',
                                3 => 'Sesuai, ada kekurangan kecil',
                                2 => 'Desain lemah',
                                1 => 'Tidak ada desain yang layak',
                            ],
                        ],
                        [
                            'key' => 'kelengkapan_srs_sdd',
                            'label' => 'Kelengkapan SRS dan SDD (08.1)',
                            'indicator' => 'Dokumen SRS & SDD',
                            'cpl' => 'CPL-2',
                            'cpmk' => 'CPMK-08',
                            'weight' => 5,
                            'levels' => [
                                4 => 'Sangat lengkap dan konsisten',
                                3 => 'Lengkap',
                                2 => 'Kurang lengkap',
                                1 => 'Sangat tidak lengkap',
                            ],
                        ],
                        [
                            'key' => 'ketertelusuran_kesesuaian_implementasi',
                            'label' => 'Ketertelusuran dan kesesuaian implementasi (08.2)',
                            'indicator' => 'Matriks & kesesuaian',
                            'cpl' => 'CPL-2',
                            'cpmk' => 'CPMK-08',
                            'weight' => 10,
                            'levels' => [
                                4 => 'Matriks lengkap, desain sesuai sistem',
                                3 => 'Sebagian besar tertelusur',
                                2 => 'Banyak yang tidak sesuai',
                                1 => 'Tidak dapat ditelusuri',
                            ],
                        ],
                        [
                            'key' => 'argumentasi_kolaborasi',
                            'label' => 'Argumentasi dan kolaborasi (16.1)',
                            'indicator' => 'Argumen & etika tim',
                            'cpl' => 'CPL-2',
                            'cpmk' => 'CPMK-16',
                            'weight' => 10,
                            'levels' => [
                                4 => 'Argumen kuat, etis, aktif dalam tim',
                                3 => 'Argumen cukup kuat',
                                2 => 'Argumen lemah',
                                1 => 'Tidak mampu menjelaskan',
                            ],
                        ],
                    ],
                ],
                self::COURSE_WORKSHOP => [
                    'focus' => 'Kualitas & keamanan kode, fungsionalitas sistem & API, pengujian STD/STR & perbaikan bug, deployment & dokumentasi teknis, serta fitur pendukung AI/IoT',
                    'aspects' => [
                        [
                            'key' => 'kualitas_keamanan_kode',
                            'label' => 'Kualitas & keamanan kode (09.1)',
                            'indicator' => 'Kualitas & keamanan',
                            'cpl' => 'CPL-2',
                            'cpmk' => 'CPMK-09',
                            'weight' => 15,
                            'levels' => [
                                4 => 'Bersih, modular, minim duplikasi, dan menerapkan praktik penulisan kode yang aman.',
                                3 => 'Baik dan cukup modular, masih ada kekurangan kecil.',
                                2 => 'Banyak duplikasi kode atau struktur kurang rapi.',
                                1 => 'Buruk / tidak terstruktur.',
                            ],
                        ],
                        [
                            'key' => 'fungsionalitas_sistem_api',
                            'label' => 'Fungsionalitas sistem & API (10.2)',
                            'indicator' => 'Fitur & integrasi API',
                            'cpl' => 'CPL-2',
                            'cpmk' => 'CPMK-10',
                            'weight' => 20,
                            'levels' => [
                                4 => 'Semua fitur utama dan integrasi API berjalan penuh tanpa galat kritis.',
                                3 => 'Hampir semua fitur utama berjalan dengan kendala minor.',
                                2 => 'Banyak fitur gagal atau belum terintegrasi dengan baik.',
                                1 => 'Sistem tidak berjalan.',
                            ],
                        ],
                        [
                            'key' => 'pengujian_std_str_bug',
                            'label' => 'Pengujian STD/STR & perbaikan bug (10.3)',
                            'indicator' => 'STD/STR & perbaikan bug',
                            'cpl' => 'CPL-2',
                            'cpmk' => 'CPMK-10',
                            'weight' => 10,
                            'levels' => [
                                4 => 'STD/STR lengkap dan valid; seluruh bug serta celah keamanan utama telah diperbaiki.',
                                3 => 'Ada pengujian STD/STR dan hasil uji, sebagian temuan telah diperbaiki.',
                                2 => 'Pengujian minim atau dokumentasi hasil uji belum lengkap.',
                                1 => 'Tidak ada pengujian.',
                            ],
                        ],
                        [
                            'key' => 'deployment_dokumentasi_teknis',
                            'label' => 'Deployment & dokumentasi teknis (10.3)',
                            'indicator' => 'Deployment & manual',
                            'cpl' => 'CPL-2',
                            'cpmk' => 'CPMK-10',
                            'weight' => 15,
                            'levels' => [
                                4 => 'Aplikasi ter-deploy lancar, manual teknis dan penggunaan lengkap, serta demo berjalan mulus.',
                                3 => 'Aplikasi ter-deploy, demo lancar, namun dokumentasi cukup/kurang rinci.',
                                2 => 'Deployment bermasalah atau demo tersendat; manual minim.',
                                1 => 'Gagal deploy / demo gagal tanpa penjelasan teknis.',
                            ],
                        ],
                        [
                            'key' => 'fitur_pendukung_ai_iot',
                            'label' => 'Fitur pendukung AI/IoT (11.1)',
                            'indicator' => 'AI/IoT pendukung',
                            'cpl' => 'CPL-2',
                            'cpmk' => 'CPMK-11',
                            'weight' => 10,
                            'levels' => [
                                4 => 'Berfungsi stabil, relevan dengan masalah proyek, dan memiliki evaluasi dasar.',
                                3 => 'Berfungsi dan relevan meski belum dievaluasi mendalam.',
                                2 => 'Sekadar tempelan / kurang relevan dengan kebutuhan sistem.',
                                1 => 'Tidak ada.',
                            ],
                        ],
                    ],
                ],
            ],
        ];

        return $rubrics[$stage][$courseKey] ?? ['focus' => '', 'aspects' => []];
    }

    public static function calculateScore100(array $scores, ?array $aspects = null): array
    {
        $totalPoints = array_sum(array_map('intval', $scores));
        $maxPoints = max(1, count($scores) * 4);
        $score100 = round(($totalPoints / $maxPoints) * 100, 2);

        if ($aspects !== null) {
            $totalWeight = 0.0;
            $weightedSum = 0.0;

            foreach ($aspects as $aspect) {
                $weight = (float) ($aspect['weight'] ?? 0);
                if ($weight <= 0) {
                    continue;
                }

                $key = $aspect['key'] ?? '';
                $val = (int) ($scores[$key] ?? 0);
                $weightedSum += ($val / 4.0) * $weight;
                $totalWeight += $weight;
            }

            if ($totalWeight > 0) {
                $score100 = round(($weightedSum / $totalWeight) * 100, 2);
            }
        }

        return [
            'total_points' => $totalPoints,
            'score_100' => $score100,
            'grade' => (string) CapstoneProject::scoreToGrade($score100),
        ];
    }

    /**
     * Hitung capaian OBE per CPMK untuk mata kuliah Capstone Project, Workshop Pemrograman, maupun APSI Lanjut.
     * - Capstone Project: CPL-2 (CPMK-14: 15, CPMK-15: 50, CPMK-16: 30; total bobot SIBIMA 95 termasuk Kehadiran /8 sesi bobot 5).
     * - Workshop Pemrograman: CPL-3/CPL-2 (CPMK-09: 25, CPMK-10: 60, CPMK-11: 10; total bobot SIBIMA 95: UTS 25 + UAS 70, tanpa kehadiran).
     * - APSI Lanjut: CPMK-07: 60, CPMK-08: 25, CPMK-16: 10 (total bobot SIBIMA 95: UTS 40 + UAS 55, tanpa kehadiran).
     */
    public static function computeCourseCpmkBreakdown(string $courseKey, ?self $utsEval, ?self $uasEval, int $presentCount = 0): ?array
    {
        if ($courseKey === self::COURSE_CAPSTONE) {
            $buckets = [
                'CPMK-14' => ['code' => 'CPMK-14', 'cpl' => 'CPL-2', 'weight' => 0.0, 'points' => 0.0, 'has_all' => true],
                'CPMK-15' => ['code' => 'CPMK-15', 'cpl' => 'CPL-2', 'weight' => 0.0, 'points' => 0.0, 'has_all' => true],
                'CPMK-16' => ['code' => 'CPMK-16', 'cpl' => 'CPL-2', 'weight' => 0.0, 'points' => 0.0, 'has_all' => true],
            ];
            $hasAttendance = true;
        } elseif ($courseKey === self::COURSE_WORKSHOP) {
            $buckets = [
                'CPMK-09' => ['code' => 'CPMK-09', 'cpl' => 'CPL-3 / CPL-2', 'weight' => 0.0, 'points' => 0.0, 'has_all' => true],
                'CPMK-10' => ['code' => 'CPMK-10', 'cpl' => 'CPL-3 / CPL-2', 'weight' => 0.0, 'points' => 0.0, 'has_all' => true],
                'CPMK-11' => ['code' => 'CPMK-11', 'cpl' => 'CPL-2', 'weight' => 0.0, 'points' => 0.0, 'has_all' => true],
            ];
            $hasAttendance = false;
        } elseif ($courseKey === self::COURSE_APSI) {
            $buckets = [
                'CPMK-07' => ['code' => 'CPMK-07', 'cpl' => 'CPL-3 / CPL-2', 'weight' => 0.0, 'points' => 0.0, 'has_all' => true],
                'CPMK-08' => ['code' => 'CPMK-08', 'cpl' => 'CPL-3 / CPL-2', 'weight' => 0.0, 'points' => 0.0, 'has_all' => true],
                'CPMK-16' => ['code' => 'CPMK-16', 'cpl' => 'CPL-2', 'weight' => 0.0, 'points' => 0.0, 'has_all' => true],
            ];
            $hasAttendance = false;
        } else {
            return null;
        }

        $present = max(0, $presentCount);
        $attPct = (min(self::TARGET_GUIDANCE_SESSIONS, $present) * 100.0) / self::TARGET_GUIDANCE_SESSIONS;
        $utsScores = is_array($utsEval?->scores) ? $utsEval->scores : [];
        $uasScores = is_array($uasEval?->scores) ? $uasEval->scores : [];
        $isComplete = $utsEval !== null && $uasEval !== null;

        $stagePairs = [
            [self::rubricFor($courseKey, self::STAGE_UTS)['aspects'] ?? [], $utsScores, $utsEval !== null],
            [self::rubricFor($courseKey, self::STAGE_UAS)['aspects'] ?? [], $uasScores, $uasEval !== null],
        ];

        foreach ($stagePairs as [$aspects, $scores, $stagePresent]) {
            foreach ($aspects as $aspect) {
                $code = $aspect['cpmk'] ?? null;
                $weight = (float) ($aspect['weight'] ?? 0);
                if (! $code || $weight <= 0 || ! isset($buckets[$code])) {
                    continue;
                }
                $buckets[$code]['weight'] += $weight;
                if ($stagePresent && isset($scores[$aspect['key']])) {
                    $buckets[$code]['points'] += (((int) $scores[$aspect['key']]) / 4.0) * $weight;
                } else {
                    $buckets[$code]['has_all'] = false;
                }
            }
        }

        if ($hasAttendance) {
            // Kehadiran Bimbingan (CPL-2 · CPMK-16, bobot 5) dihitung dari (min(hadir, 8) * 100 / 8) * 5%
            $buckets['CPMK-16']['weight'] += 5.0;
            if ($isComplete) {
                $buckets['CPMK-16']['points'] += ($attPct / 100.0) * 5.0;
            } else {
                $buckets['CPMK-16']['has_all'] = false;
            }
        }

        $cpmk = [];
        $totalWeight = 0.0;
        $totalPoints = 0.0;
        $allComplete = true;

        foreach ($buckets as $code => $bucket) {
            $w = round($bucket['weight'], 2);
            $totalWeight += $w;
            if ($bucket['has_all'] && $w > 0) {
                $pts = round($bucket['points'], 2);
                $totalPoints += $bucket['points'];
                $cpmk[$code] = [
                    'code' => $code,
                    'cpl' => $bucket['cpl'],
                    'weight' => $w,
                    'points' => $pts,
                    'score_100' => round(($bucket['points'] / $w) * 100, 2),
                    'is_complete' => true,
                ];
            } else {
                $allComplete = false;
                $cpmk[$code] = [
                    'code' => $code,
                    'cpl' => $bucket['cpl'],
                    'weight' => $w,
                    'points' => null,
                    'score_100' => null,
                    'is_complete' => false,
                ];
            }
        }

        return [
            'course_key' => $courseKey,
            'has_attendance' => $hasAttendance,
            'cpmk' => $cpmk,
            'attendance_present' => $present,
            'attendance_target' => self::TARGET_GUIDANCE_SESSIONS,
            'total_weight' => round($totalWeight, 2),
            'total_points' => $allComplete ? round($totalPoints, 2) : null,
            'is_complete' => $allComplete,
        ];
    }

    /**
     * Hitung capaian OBE per CPMK untuk mata kuliah Capstone Project (total bobot SIBIMA 95:
     * UTS 40 + UAS rubrik 50 + Kehadiran Bimbingan 5 dengan pembagi tetap 8 sesi sesuai rumus Excel).
     */
    public static function computeCapstoneCpmkBreakdown(?self $utsEval, ?self $uasEval, int $presentCount = 0): array
    {
        return self::computeCourseCpmkBreakdown(self::COURSE_CAPSTONE, $utsEval, $uasEval, $presentCount) ?? [];
    }

    /**
     * Hitung skor kehadiran (0–100) per mahasiswa berdasarkan sesi absensi yang
     * berstatus Hadir & Tervalidasi pada periode akademik tertentu.
     *
     * @param  array<int, int>  $studentIds
     * @return array<int, array{present: int, total: int, score_100: float}>
     */
    public static function attendanceScoresForStudents(?int $periodId, array $studentIds): array
    {
        $uniqueIds = array_values(array_unique(array_map('intval', array_filter($studentIds))));
        if (empty($uniqueIds)) {
            return [];
        }

        $sessionIds = CapstoneAttendanceSession::query()
            ->when(
                $periodId !== null,
                fn ($q) => $q->where('academic_period_id', $periodId),
                fn ($q) => $q->whereNull('academic_period_id')
            )
            ->pluck('id')
            ->all();

        $totalSessions = count($sessionIds);
        $presentCounts = [];

        if ($totalSessions > 0) {
            $presentCounts = CapstoneAttendance::query()
                ->whereIn('capstone_attendance_session_id', $sessionIds)
                ->whereIn('student_id', $uniqueIds)
                ->where('status', CapstoneAttendance::STATUS_HADIR)
                ->where('validation_status', CapstoneAttendance::VAL_APPROVED)
                ->selectRaw('student_id, COUNT(*) as cnt')
                ->groupBy('student_id')
                ->pluck('cnt', 'student_id')
                ->all();
        }

        $result = [];
        foreach ($uniqueIds as $sid) {
            $present = (int) ($presentCounts[$sid] ?? 0);
            $score100 = $totalSessions > 0
                ? min(100.0, round(($present / $totalSessions) * 100, 2))
                : 0.0;

            $result[$sid] = [
                'present' => $present,
                'total' => $totalSessions,
                'score_100' => $score100,
            ];
        }

        return $result;
    }

    public static function stageWeightsFor(?string $courseKey = null): array
    {
        if ($courseKey === self::COURSE_WORKSHOP) {
            return [
                'uts' => 0.25,
                'uas' => 0.70,
                'attendance' => self::WEIGHT_ATTENDANCE,
            ];
        }

        return [
            'uts' => self::WEIGHT_UTS,
            'uas' => self::WEIGHT_UAS,
            'attendance' => self::WEIGHT_ATTENDANCE,
        ];
    }

    public static function combineCourseScore(?float $uts, ?float $uas, float $attendanceScore = 0.0, ?string $courseKey = null): array
    {
        $att = max(0.0, min(100.0, $attendanceScore));
        $weights = self::stageWeightsFor($courseKey);

        if ($uts !== null && $uas !== null) {
            $final = round(
                ($uts * $weights['uts'])
                + ($uas * $weights['uas'])
                + ($att * $weights['attendance']),
                2
            );

            return [
                'uts' => $uts,
                'uas' => $uas,
                'attendance' => round($att, 2),
                'score' => $final,
                'grade' => CapstoneProject::scoreToGrade($final),
                'partial_score' => null,
                'is_complete' => true,
            ];
        }

        return [
            'uts' => $uts,
            'uas' => $uas,
            'attendance' => round($att, 2),
            'score' => null,
            'grade' => ($uts !== null || $uas !== null) ? 'T' : null,
            'partial_score' => $uts ?? $uas,
            'is_complete' => false,
        ];
    }

    public function project()
    {
        return $this->belongsTo(CapstoneProject::class, 'capstone_project_id');
    }

    public function member()
    {
        return $this->belongsTo(CapstoneMember::class, 'capstone_member_id');
    }

    public function evaluator()
    {
        return $this->belongsTo(User::class, 'evaluator_id');
    }
}

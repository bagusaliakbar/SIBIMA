<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SatisfactionSurvey extends Model
{
    use HasFactory;

    public const CATEGORIES = [
        'mahasiswa' => [
            'number' => 1,
            'short_label' => 'Mahasiswa — Layanan Kemahasiswaan',
            'title' => 'Survei Kepuasan Mahasiswa Terhadap Manajemen dari Segi Layanan Kemahasiswaan',
            'target_label' => 'Mahasiswa Aktif',
            'description' => 'Evaluasi kepuasan mahasiswa aktif terhadap kualitas layanan kemahasiswaan (bimbingan konseling, minat bakat, karir, beasiswa, kesehatan, dan kewirausahaan).',
        ],
        'dosen' => [
            'number' => 2,
            'short_label' => 'Dosen — Tata Pamong & Manajemen',
            'title' => 'Survei Kepuasan Dosen Terhadap Layanan Manajemen Fakultas',
            'target_label' => 'Dosen',
            'description' => 'Evaluasi dukungan manajemen fakultas dalam tridharma perguruan tinggi, SDM, dan tata kelola bagi dosen.',
        ],
        'tendik' => [
            'number' => 3,
            'short_label' => 'Tenaga Pendidikan',
            'title' => 'Survei Kepuasan Tenaga Pendidikan Terhadap Layanan Manajemen Fakultas',
            'target_label' => 'Tenaga Kependidikan',
            'description' => 'Evaluasi lingkungan kerja, layanan kepegawaian, serta sistem kerja manajemen fakultas bagi tendik.',
        ],
        'mitra' => [
            'number' => 4,
            'short_label' => 'Mitra Kerja Sama',
            'title' => 'Survei Kepuasan Mitra Terhadap Manajemen Fakultas',
            'target_label' => 'Mitra Kerja Sama',
            'description' => 'Evaluasi efektivitas komunikasi, pelaksanaan MoU/MBKM, dan kolaborasi bersama mitra instansi/industri.',
        ],
        'alumni' => [
            'number' => 5,
            'short_label' => 'Lulusan / Alumni',
            'title' => 'Survei Kepuasan Lulusan Terhadap Manajemen Fakultas',
            'target_label' => 'Alumni / Lulusan',
            'description' => 'Evaluasi kepuasan lulusan terhadap manajemen fakultas dari segi input (SDM/dana/sarpras/informasi), proses, dan hasil/manfaat yang didapatkan.',
        ],
        'pengguna_lulusan' => [
            'number' => 6,
            'short_label' => 'Pengguna Lulusan — Manajemen Fakultas',
            'title' => 'Survei Kepuasan Pengguna Lulusan Terhadap Manajemen Fakultas',
            'target_label' => 'Pengguna Lulusan',
            'description' => 'Penilaian instansi/perusahaan pengguna lulusan terhadap manajemen input, proses, hasil/manfaat, dan tata pamong fakultas.',
        ],
        'mahasiswa_pendidikan' => [
            'number' => 7,
            'short_label' => 'Mahasiswa — Proses Pendidikan',
            'title' => 'Survey Kepuasan Mahasiswa Terhadap Proses Pendidikan',
            'target_label' => 'Mahasiswa Aktif',
            'description' => 'Evaluasi kepuasan mahasiswa terhadap proses pendidikan dari aspek keandalan, daya tanggap, kepastian, empati, dan sarana prasarana (tangible).',
        ],
        'pengguna_lulusan_kompetensi' => [
            'number' => 8,
            'short_label' => 'Pengguna Lulusan — Kompetensi Lulusan',
            'title' => 'Survei Kepuasan Pengguna Lulusan',
            'target_label' => 'Pengguna Lulusan',
            'description' => 'Penilaian instansi/perusahaan pengguna lulusan terhadap 9 aspek kompetensi lulusan (Etika, Keahlian Bidang Ilmu, Bahasa Asing, TI, Komunikasi, Kerjasama, Pengembangan Diri, Berfikir Kritis, dan Kreatifitas).',
        ],
    ];

    public const STUDENT_REQUIRED_CATEGORIES = [
        'mahasiswa',
        'mahasiswa_pendidikan',
    ];

    public const PENGGUNA_LULUSAN_KOMPETENSI_ITEMS = [
        'score_ethics' => 'Etika',
        'score_expertise' => 'Keahlian pada bidang ilmu (kompetensi utama)',
        'score_english' => 'Kemampuan berbahasa asing',
        'score_it' => 'Penggunaan teknologi informasi',
        'score_communication' => 'Kemampuan berkomunikasi',
        'score_teamwork' => 'Kerjasama',
        'score_development' => 'Pengembangan diri',
        'score_critical_thinking' => 'Berfikir Kritis',
        'score_creativity' => 'Kreatifitas',
    ];

    public const MITRA_ITEMS = [
        'mitra_input' => 'Input (SDM / dana / sarpras / informasi)',
        'mitra_proses' => 'Proses',
        'mitra_hasil_manfaat' => 'Hasil / Manfaat',
    ];

    public const ALUMNI_ITEMS = [
        'alumni_input' => 'Input (SDM/ dana/ sarpras/ informasi)',
        'alumni_proses' => 'Proses',
        'alumni_hasil_manfaat' => 'Hasil/Manfaat',
    ];

    public const MAHASISWA_ITEMS = [
        'mhs_bimbingan_konseling' => 'Layanan bimbingan dan konseling.',
        'mhs_penalaran_minat_bakat' => 'Layanan penalaran, minat dan bakat.',
        'mhs_bimbingan_karir' => 'Layanan bimbingan karir.',
        'mhs_beasiswa' => 'Layanan beasiswa.',
        'mhs_kesehatan' => 'Layanan kesehatan.',
        'mhs_kewirausahaan' => 'Layanan kewirausahaan.',
    ];

    public const TENDIK_SECTIONS = [
        [
            'title' => 'SEGI TATA PAMONG, TATA KELOLA, DAN KEPEMIMPINAN',
            'items' => [
                'tp_kredibilitas' => 'Kredibilitas - dapat dipercaya, amanah, profesional dan menjunjung tinggi aturan & etika',
                'tp_transparansi' => 'Transparansi - terbuka dalam mengelola perguruan tinggi',
                'tp_responsibilitas' => 'Responsibilitas - bertanggungjawab atas kinerjanya',
                'tp_akuntabilitas' => 'Akuntabilitas - manajemen mempertanggungjawabkan kinerjanya kepada para pemangku kepentingan',
                'tp_fairness' => 'Fairness - adil dalam setiap keputusan yang dibuatnya',
                'tp_perencanaan' => 'Perencanaan - menetapkan tujuan, strategi, dan anggaran untuk perguruan tinggi di tahun-tahun mendatang',
                'tp_implementasi' => 'Implementasi - rencana strategis dan rencana operasional dilaksanakan setiap tahun',
                'tp_pengendalian' => 'Pengendalian - implementasi rencana dievaluasi sehingga tujuan tercapai, strategi efektif, dan anggaran terserap',
                'tp_gaya_memimpin' => 'Gaya memimpinnya',
                'tp_gaya_komunikasi' => 'Gaya komunikasinya',
                'tp_gaya_interaksi' => 'Gaya interaksinya',
            ],
        ],
        [
            'title' => 'SEGI KEBIJAKAN SDM, KETERSEDIAAN SARANA-PRASARANA (TERMASUK IT), KEBIJAKAN KEUANGAN, DAN KESEJAHTERAAN PEGAWAI',
            'items' => [
                'sdm_kepegawaian' => 'Kebijakan kepegawaian (SDM)',
                'sdm_kecukupan_sarpras' => 'Kecukupan sarana-prasarana',
                'sdm_akses_sarpras' => 'Kemudahan akses sarana-prasarana',
                'sdm_kualitas_sarpras' => 'Kualitas sarana-prasarana',
                'sdm_keuangan' => 'Kebijakan Keuangan',
                'sdm_kesejahteraan' => 'Kesejahteraan Pegawai',
            ],
        ],
    ];

    public const PENGGUNA_LULUSAN_SECTIONS = [
        [
            'title' => 'SEGI INPUT, PROSES, DAN HASIL/MANFAAT',
            'items' => [
                'pl_input' => 'Input (SDM / dana / sarpras / informasi)',
                'pl_proses' => 'Proses',
                'pl_hasil_manfaat' => 'Hasil / Manfaat',
            ],
        ],
        [
            'title' => 'SEGI TATA PAMONG DAN TATA KELOLA FAKULTAS',
            'items' => [
                'pl_kredibilitas' => 'Kredibilitas (Kedapatdipercayaan)',
                'pl_transparansi' => 'Transparansi (Keterbukaan)',
                'pl_akuntabilitas' => 'Akuntabilitas (Bertanggung Jawab atas Segala Keputusan yang dibuatnya)',
                'pl_responsibilitas' => 'Responsibilitas (Patuh Aturan, Etika, dan Melindungi hak-hak Mahasiswa)',
                'pl_adil' => 'Adil (Memperlakukan secara adil dan sepantasnya terhadap seluruh pemangku kepentingan internal dan eksternal)',
                'pl_kualitas_mutu' => 'Berorientasi pada Kualitas / Mutu',
                'pl_efisiensi_efektivitas' => 'Efisiensi dan Efektivitas',
            ],
        ],
    ];

    public const MAHASISWA_PENDIDIKAN_SECTIONS = [
        [
            'title' => 'I. Keandalan (Reliability)',
            'items' => [
                'pp_keandalan' => 'Kemampuan dosen, tendik (staf) dalam memberikan pelayanan.',
            ],
        ],
        [
            'title' => 'II. Daya Tanggap (Responsiveness)',
            'items' => [
                'pp_daya_tanggap' => 'Kemauan dari dosen, tendik (staf) dalam membantu mahasiswa memberikan layanan yang cepat.',
            ],
        ],
        [
            'title' => 'III. Kepastian (Assurance)',
            'items' => [
                'pp_kepastian' => 'Kemampuan dosen, tendik untuk meyakinkan mahasiswa bahwa pelayanan yang diberikan telah sesuai dengan ketentuan.',
            ],
        ],
        [
            'title' => 'IV. Empati (Empathy)',
            'items' => [
                'pp_empati' => 'Kesediaan/kepedulian dosen, tendik untuk memberi perhatian kepada mahasiswa.',
            ],
        ],
        [
            'title' => 'V. Tangible',
            'items' => [
                'pp_tangible' => 'Penilaian mahasiswa terhadap kecukupan, aksesibilitas, kualitas sarana dan prasarana.',
            ],
        ],
    ];

    public const ASPECTS = [
        'score_reliability' => 'Keandalan (Reliability) Layanan Manajemen',
        'score_responsiveness' => 'Daya Tanggap (Responsiveness) & Kecepatan Layanan',
        'score_assurance' => 'Kepastian (Assurance) & Profesionalisme',
        'score_empathy' => 'Empati & Kemudahan Komunikasi',
        'score_tangibles' => 'Sarana, Prasarana & Sistem Informasi',
    ];

    public const RATING_LABELS = [
        4 => 'Sangat Puas',
        3 => 'Puas',
        2 => 'Cukup Puas',
        1 => 'Kurang Puas',
    ];

    public const DOSEN_SECTIONS = [
        [
            'title' => 'SEGI TATA PAMONG, TATA KELOLA, DAN KEPEMIMPINAN',
            'items' => [
                'tp_kredibilitas' => 'Kredibilitas — dapat dipercaya, amanah, profesional, dan menjunjung tinggi aturan & etika',
                'tp_transparansi' => 'Transparansi — terbuka dalam mengelola perguruan tinggi',
                'tp_responsibilitas' => 'Responsibilitas — bertanggung jawab atas kinerjanya',
                'tp_akuntabilitas' => 'Akuntabilitas — manajemen mempertanggungjawabkan kinerjanya kepada para pemangku kepentingan',
                'tp_fairness' => 'Fairness — adil dalam setiap keputusan yang dibuatnya',
                'tp_perencanaan' => 'Perencanaan — menetapkan tujuan, strategi, dan anggaran untuk perguruan tinggi di tahun mendatang',
                'tp_implementasi' => 'Implementasi — rencana strategis dan rencana operasional dilaksanakan setiap tahun',
                'tp_pengendalian' => 'Pengendalian — implementasi rencana dievaluasi sehingga tujuan tercapai, strategi efektif, dan anggaran terserap',
                'tp_gaya_memimpin' => 'Gaya memimpinnya',
                'tp_gaya_komunikasi' => 'Gaya komunikasinya',
                'tp_gaya_interaksi' => 'Gaya interaksinya',
            ],
        ],
        [
            'title' => 'SEGI DUKUNGANNYA PADA KEGIATAN TRI-DHARMA PT',
            'items' => [
                'td_pendidikan' => 'Dharma Pendidikan (Pengajaran)',
                'td_penelitian' => 'Dharma Penelitian',
                'td_pengabdian' => 'Dharma Pengabdian kepada Masyarakat',
            ],
        ],
        [
            'title' => 'SEGI KEBIJAKAN SDM, KETERSEDIAAN SARANA-PRASARANA (TERMASUK IT), KEBIJAKAN KEUANGAN, DAN KESEJAHTERAAN PEGAWAI',
            'items' => [
                'sdm_kebijakan' => 'Kebijakan kepegawaian (SDM)',
                'sdm_kecukupan_sarpras' => 'Kecukupan sarana-prasarana',
                'sdm_akses_sarpras' => 'Kemudahan akses sarana-prasarana',
                'sdm_kualitas_sarpras' => 'Kualitas sarana-prasarana',
                'sdm_keuangan' => 'Kebijakan Keuangan',
                'sdm_kesejahteraan' => 'Kesejahteraan Pegawai',
            ],
        ],
    ];

    protected $fillable = [
        'category',
        'survey_year',
        'academic_period_id',
        'user_id',
        'respondent_name',
        'respondent_identifier',
        'faculty',
        'respondent_unit',
        'score_reliability',
        'score_responsiveness',
        'score_assurance',
        'score_empathy',
        'score_tangibles',
        'answers',
        'feedback',
        'submitted_at',
    ];

    protected $casts = [
        'survey_year' => 'integer',
        'score_reliability' => 'integer',
        'score_responsiveness' => 'integer',
        'score_assurance' => 'integer',
        'score_empathy' => 'integer',
        'score_tangibles' => 'integer',
        'answers' => 'array',
        'submitted_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }

    public function averageScore(): float
    {
        if (is_array($this->answers) && count($this->answers) > 0) {
            $values = array_map('intval', array_values($this->answers));

            return round(array_sum($values) / count($values), 2);
        }

        $scores = array_map(fn ($col) => (int) $this->{$col}, array_keys(self::ASPECTS));

        return round(array_sum($scores) / count($scores), 2);
    }

    public static function isSeminarDefenseGateEnabled(): bool
    {
        try {
            return (string) Setting::get('require_survey_before_seminar_defense', '1') === '1';
        } catch (\Throwable $e) {
            return true;
        }
    }

    public static function getStudentSurveyGateStatus(User $student, ?AcademicPeriod $activePeriod = null, ?string $returnTo = null): array
    {
        $enabled = self::isSeminarDefenseGateEnabled();
        $period = $activePeriod;
        if (! $period) {
            try {
                $period = AcademicPeriod::activeFor('tracer');
            } catch (\Throwable $e) {
                $period = null;
            }
        }
        $currentYear = (int) date('Y');

        $submittedMap = [];
        try {
            $rows = self::query()
                ->where('user_id', $student->id)
                ->whereIn('category', self::STUDENT_REQUIRED_CATEGORIES)
                ->when(
                    $period,
                    fn ($q) => $q->where('academic_period_id', $period->id),
                    fn ($q) => $q->where('survey_year', $currentYear)
                )
                ->get(['category', 'submitted_at', 'created_at']);

            foreach ($rows as $row) {
                $submittedMap[$row->category] = $row->submitted_at ?? $row->created_at;
            }
        } catch (\Throwable $e) {
            $submittedMap = [];
        }

        $items = [];
        $completedCount = 0;
        $nextPendingCategory = null;
        $nextPendingUrl = null;

        foreach (self::STUDENT_REQUIRED_CATEGORIES as $cat) {
            $meta = self::CATEGORIES[$cat] ?? [];
            $isCompleted = array_key_exists($cat, $submittedMap);
            if ($isCompleted) {
                $completedCount++;
            }

            $routeParams = ['category' => $cat];
            if ($returnTo) {
                $routeParams['return_to'] = $returnTo;
            }
            $url = route('tracer-study.satisfaction.form', $routeParams);

            if (! $isCompleted && $nextPendingCategory === null) {
                $nextPendingCategory = $cat;
                $nextPendingUrl = $url;
            }

            $items[] = [
                'key' => $cat,
                'short_label' => $meta['short_label'] ?? $cat,
                'title' => $meta['title'] ?? $cat,
                'is_completed' => $isCompleted,
                'submitted_at' => $submittedMap[$cat] ?? null,
                'url' => $url,
            ];
        }

        $totalCount = count(self::STUDENT_REQUIRED_CATEGORIES);

        return [
            'enabled' => $enabled,
            'completed_count' => $completedCount,
            'total_count' => $totalCount,
            'is_complete' => ! $enabled || $completedCount >= $totalCount,
            'next_pending_category' => $nextPendingCategory,
            'next_pending_url' => $nextPendingUrl,
            'period_name' => $period?->name ?? (string) $currentYear,
            'items' => $items,
        ];
    }

    public static function getStudentSurveyCountsForUsers(array $userIds, ?AcademicPeriod $activePeriod = null): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $userIds))));
        if (empty($ids)) {
            return [];
        }

        $period = $activePeriod;
        if (! $period) {
            try {
                $period = AcademicPeriod::activeFor('tracer');
            } catch (\Throwable $e) {
                $period = null;
            }
        }
        $currentYear = (int) date('Y');

        $counts = [];
        try {
            $rows = self::query()
                ->selectRaw('user_id, COUNT(DISTINCT category) as completed_total')
                ->whereIn('user_id', $ids)
                ->whereIn('category', self::STUDENT_REQUIRED_CATEGORIES)
                ->when(
                    $period,
                    fn ($q) => $q->where('academic_period_id', $period->id),
                    fn ($q) => $q->where('survey_year', $currentYear)
                )
                ->groupBy('user_id')
                ->get();

            foreach ($rows as $row) {
                $counts[(int) $row->user_id] = (int) $row->completed_total;
            }
        } catch (\Throwable $e) {
            $counts = [];
        }

        return $counts;
    }
}

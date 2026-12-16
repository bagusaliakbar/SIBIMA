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
            'title' => 'Survei Kepuasan Mahasiswa Terhadap Manajemen',
            'target_label' => 'Mahasiswa Aktif',
            'description' => 'Evaluasi kualitas layanan akademik, administrasi, dan fasilitas manajemen fakultas oleh mahasiswa aktif.',
        ],
        'dosen' => [
            'number' => 2,
            'title' => 'Survei Kepuasan Dosen Terhadap Layanan Manajemen Fakultas',
            'target_label' => 'Dosen',
            'description' => 'Evaluasi dukungan manajemen fakultas dalam tridharma perguruan tinggi, SDM, dan tata kelola bagi dosen.',
        ],
        'tendik' => [
            'number' => 3,
            'title' => 'Survei Kepuasan Tenaga Pendidikan Terhadap Layanan Manajemen Fakultas',
            'target_label' => 'Tenaga Kependidikan',
            'description' => 'Evaluasi lingkungan kerja, layanan kepegawaian, serta sistem kerja manajemen fakultas bagi tendik.',
        ],
        'mitra' => [
            'number' => 4,
            'title' => 'Survei Kepuasan Mitra Terhadap Manajemen Fakultas',
            'target_label' => 'Mitra Kerja Sama',
            'description' => 'Evaluasi efektivitas komunikasi, pelaksanaan MoU/MBKM, dan kolaborasi bersama mitra instansi/industri.',
        ],
        'alumni' => [
            'number' => 5,
            'title' => 'Survei Kepuasan Lulusan Terhadap Manajemen Fakultas',
            'target_label' => 'Alumni / Lulusan',
            'description' => 'Evaluasi kepuasan lulusan terhadap layanan karier, legalisir, dan jejaring alumni oleh manajemen fakultas.',
        ],
        'pengguna_lulusan' => [
            'number' => 6,
            'title' => 'Survei Kepuasan Pengguna Lulusan Terhadap Manajemen Fakultas',
            'target_label' => 'Pengguna Lulusan',
            'description' => 'Penilaian instansi/perusahaan pengguna lulusan terhadap kualitas kompetensi alumni & koordinasi fakultas.',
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

    protected $fillable = [
        'category',
        'survey_year',
        'academic_period_id',
        'user_id',
        'respondent_name',
        'respondent_identifier',
        'respondent_unit',
        'score_reliability',
        'score_responsiveness',
        'score_assurance',
        'score_empathy',
        'score_tangibles',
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
        $scores = array_map(fn ($col) => (int) $this->{$col}, array_keys(self::ASPECTS));

        return round(array_sum($scores) / count($scores), 2);
    }
}

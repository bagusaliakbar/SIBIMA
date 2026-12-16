<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployerSatisfactionSurvey extends Model
{
    use HasFactory;

    public const ASPECTS = [
        'score_ethics' => 'Etika / Integritas',
        'score_expertise' => 'Keahlian Bidang Ilmu',
        'score_english' => 'Kemampuan Bahasa Asing',
        'score_it' => 'Penggunaan Teknologi Informasi',
        'score_communication' => 'Kemampuan Berkomunikasi',
        'score_teamwork' => 'Kerja Sama Tim',
        'score_development' => 'Pengembangan Diri',
    ];

    public const RATING_LABELS = [
        4 => 'Sangat Baik',
        3 => 'Baik',
        2 => 'Cukup',
        1 => 'Kurang',
    ];

    protected $fillable = [
        'token',
        'academic_period_id',
        'alumni_profile_id',
        'alumni_name',
        'alumni_nim',
        'study_program',
        'graduation_year',
        'respondent_name',
        'respondent_position',
        'company_name',
        'company_sector',
        'respondent_email',
        'respondent_phone',
        'score_ethics',
        'score_expertise',
        'score_english',
        'score_it',
        'score_communication',
        'score_teamwork',
        'score_development',
        'answers',
        'feedback',
        'submitted_at',
    ];

    protected $casts = [
        'graduation_year' => 'integer',
        'score_ethics' => 'integer',
        'score_expertise' => 'integer',
        'score_english' => 'integer',
        'score_it' => 'integer',
        'score_communication' => 'integer',
        'score_teamwork' => 'integer',
        'score_development' => 'integer',
        'answers' => 'array',
        'submitted_at' => 'datetime',
    ];

    public function alumniProfile(): BelongsTo
    {
        return $this->belongsTo(AlumniProfile::class, 'alumni_profile_id');
    }

    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }

    public function averageScore(): float
    {
        if (is_array($this->answers) && count($this->answers) > 0) {
            $scores = array_map('intval', array_values($this->answers));

            return round(array_sum($scores) / count($scores), 2);
        }

        $scores = array_map(fn ($col) => (int) $this->{$col}, array_keys(self::ASPECTS));

        return round(array_sum($scores) / count($scores), 2);
    }
}

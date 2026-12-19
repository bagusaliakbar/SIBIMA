<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LmsCourseAudit extends Model
{
    protected $fillable = [
        'academic_period_id',
        'lms_category_id',
        'lms_category_name',
        'moodle_course_id',
        'shortname',
        'fullname',
        'teachers',
        'teacher_last_access_at',
        'student_count',
        'active_student_count',
        'passive_student_count',
        'section_count',
        'filled_section_count',
        'resource_count',
        'assignment_count',
        'quiz_count',
        'forum_count',
        'total_modules',
        'completeness_score',
        'synced_at',
    ];

    protected $casts = [
        'teachers' => 'array',
        'teacher_last_access_at' => 'datetime',
        'synced_at' => 'datetime',
        'student_count' => 'integer',
        'active_student_count' => 'integer',
        'passive_student_count' => 'integer',
        'section_count' => 'integer',
        'filled_section_count' => 'integer',
        'resource_count' => 'integer',
        'assignment_count' => 'integer',
        'quiz_count' => 'integer',
        'forum_count' => 'integer',
        'total_modules' => 'integer',
        'completeness_score' => 'integer',
    ];

    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }

    public function getStatusLabelAttribute(): string
    {
        if ($this->completeness_score >= 75) {
            return 'Lengkap';
        }
        if ($this->completeness_score >= 50) {
            return 'Cukup';
        }

        return 'Perlu Lengkapi';
    }

    public function getStatusBadgeClassAttribute(): string
    {
        if ($this->completeness_score >= 75) {
            return 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60';
        }
        if ($this->completeness_score >= 50) {
            return 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60';
        }

        return 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60';
    }
}

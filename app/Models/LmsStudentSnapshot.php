<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LmsStudentSnapshot extends Model
{
    protected $fillable = [
        'academic_period_id',
        'student_id',
        'moodle_user_id',
        'moodle_username',
        'moodle_email',
        'email_needs_update',
        'lms_category_id',
        'lms_category_name',
        'course_count',
        'courses',
        'last_access_at',
        'synced_at',
    ];

    protected $casts = [
        'email_needs_update' => 'boolean',
        'course_count' => 'integer',
        'courses' => 'array',
        'last_access_at' => 'datetime',
        'synced_at' => 'datetime',
    ];

    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function getInactiveDaysAttribute(): ?int
    {
        return $this->last_access_at ? (int) $this->last_access_at->diffInDays(now()) : null;
    }

    public function getActivityStatusAttribute(): string
    {
        if (! $this->last_access_at) {
            return 'never';
        }

        $days = $this->inactive_days;
        if ($days >= 14) {
            return 'passive';
        }
        if ($days >= 7) {
            return 'warning';
        }

        return 'active';
    }

    public function getActivityLabelAttribute(): string
    {
        return match ($this->activity_status) {
            'never' => 'Belum Akses LMS',
            'passive' => 'Pasif LMS (' . $this->inactive_days . ' hr)',
            default => 'LMS ' . $this->last_access_at->locale('id')->diffForHumans(),
        };
    }

    public function getActivityBadgeClassAttribute(): string
    {
        return match ($this->activity_status) {
            'active' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60',
            'passive' => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60',
            default => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
        };
    }
}

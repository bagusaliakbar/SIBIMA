<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MbkmRegistration extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_REVISION = 'revision';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_COMPLETED = 'completed';

    public const STATUSES = [
        self::STATUS_PENDING => 'Menunggu Verifikasi',
        self::STATUS_REVISION => 'Perlu Revisi',
        self::STATUS_APPROVED => 'Aktif Berjalan',
        self::STATUS_REJECTED => 'Ditolak',
        self::STATUS_COMPLETED => 'Selesai',
    ];

    public const MITRA_EVALUATION_CRITERIA = [
        'integritas' => 'Integritas (Etika dan moral)',
        'kedisiplinan' => 'Kedisiplinan, Sikap, tanggung jawab',
        'kerjasama' => 'Kerjasama dan komunikasi',
        'analisis_masalah' => 'Identifikasi dan analisis masalah',
        'penyelesaian_ti' => 'Penyelesaian masalah berbasis Teknologi Informasi',
    ];

    public const FLEXIBLE_ATTENDANCE_PROGRAMS = [
        'studi_independen',
        'proyek_independen',
        'wirausaha',
        'riset',
    ];

    protected $fillable = [
        'academic_period_id',
        'student_id',
        'supervisor_id',
        'supervisor2_id',
        'mitra_user_id',
        'mbkm_partner_id',
        'program_type',
        'attendance_mode',
        'partner_name',
        'partner_location',
        'partner_mentor_name',
        'partner_mentor_contact',
        'activity_title',
        'description',
        'start_date',
        'end_date',
        'loa_path',
        'cv_path',
        'commitment_letter_path',
        'proposal_path',
        'external_docs_url',
        'final_report_path',
        'certificate_path',
        'video_doc_url',
        'photo_doc_url',
        'prototype_url',
        'field_score_doc_url',
        'status',
        'review_notes',
        'reviewed_by',
        'reviewed_at',
        'supervisor_score',
        'mitra_score',
        'mitra_evaluation_criteria',
        'mitra_suggestion',
        'final_score',
        'final_grade',
        'evaluation_notes',
        'completed_at',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'reviewed_at' => 'datetime',
        'completed_at' => 'datetime',
        'supervisor_score' => 'float',
        'mitra_score' => 'float',
        'mitra_evaluation_criteria' => 'array',
        'final_score' => 'float',
    ];

    public function academicPeriod()
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function supervisor()
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    public function supervisor2()
    {
        return $this->belongsTo(User::class, 'supervisor2_id');
    }

    public function getSecondSupervisorNameAttribute(): string
    {
        return $this->supervisor2?->name ?? $this->mitraUser?->name ?? '-';
    }

    public function mitraUser()
    {
        return $this->belongsTo(User::class, 'mitra_user_id');
    }

    public function partner()
    {
        return $this->belongsTo(MbkmPartner::class, 'mbkm_partner_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function logbooks()
    {
        return $this->hasMany(MbkmLogbook::class, 'mbkm_registration_id')->orderByDesc('log_date')->orderByDesc('id');
    }

    public function attendances()
    {
        return $this->hasMany(MbkmAttendance::class, 'mbkm_registration_id')->orderByDesc('attendance_date')->orderByDesc('id');
    }

    public function conversions()
    {
        return $this->hasMany(MbkmCourseConversion::class, 'mbkm_registration_id')->orderBy('course_code');
    }

    public function mentoringSessions()
    {
        return $this->hasMany(MbkmMentoringSession::class, 'mbkm_registration_id')->orderByDesc('session_date')->orderByDesc('id');
    }

    public function seminars()
    {
        return $this->hasMany(MbkmSeminar::class, 'mbkm_registration_id')->orderBy('stage');
    }

    public function getProgramLabelAttribute(): string
    {
        $programs = collect(config('modules.mbkm_programs', []))->keyBy('code');

        return $programs->get($this->program_type)['name'] ?? ucfirst(str_replace('_', ' ', (string) $this->program_type));
    }

    public function getStatusBadgeAttribute(): array
    {
        return match ($this->status) {
            self::STATUS_APPROVED => ['label' => self::STATUSES[self::STATUS_APPROVED], 'type' => 'blue'],
            self::STATUS_COMPLETED => ['label' => self::STATUSES[self::STATUS_COMPLETED], 'type' => 'emerald'],
            self::STATUS_REVISION => ['label' => self::STATUSES[self::STATUS_REVISION], 'type' => 'amber'],
            self::STATUS_REJECTED => ['label' => self::STATUSES[self::STATUS_REJECTED], 'type' => 'rose'],
            default => ['label' => self::STATUSES[self::STATUS_PENDING], 'type' => 'amber'],
        };
    }

    public function recalculateFinalScore(): void
    {
        $sup = $this->supervisor_score;
        $mitra = $this->mitra_score;

        if ($sup !== null && $mitra !== null) {
            $final = round(($sup * 0.5) + ($mitra * 0.5), 2);
        } elseif ($sup !== null) {
            $final = round($sup, 2);
        } elseif ($mitra !== null) {
            $final = round($mitra, 2);
        } else {
            $this->final_score = null;
            $this->final_grade = null;
            return;
        }

        $this->final_score = $final;
        $this->final_grade = self::scoreToGrade($final);
    }

    public function isSupervisor2Mitra(): bool
    {
        return (bool) $this->mitra_user_id || $this->supervisor2?->role === 'mitra';
    }

    public function effectiveAttendanceMode(): string
    {
        if (in_array($this->attendance_mode, ['geofence', 'flexible'], true)) {
            return $this->attendance_mode;
        }

        return in_array($this->program_type, self::FLEXIBLE_ATTENDANCE_PROGRAMS, true)
            ? 'flexible'
            : 'geofence';
    }

    public function usesGeofenceAttendance(): bool
    {
        return $this->effectiveAttendanceMode() === 'geofence';
    }

    public static function scoreToGrade(float $score): string
    {
        return match (true) {
            $score >= 85 => 'A',
            $score >= 80 => 'B+',
            $score >= 75 => 'B',
            $score >= 70 => 'C+',
            $score >= 60 => 'C',
            $score >= 50 => 'D',
            default => 'E',
        };
    }
}

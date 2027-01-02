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
        'examiner_score',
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
        'examiner_score' => 'float',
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

    public function uasSeminar()
    {
        return $this->hasOne(MbkmSeminar::class, 'mbkm_registration_id')
            ->where('stage', MbkmSeminar::STAGE_UAS)
            ->latestOfMany();
    }

    public function isUasExaminer(User $user): bool
    {
        if (! in_array($user->role, ['dosen', 'kaprodi', 'admin'], true)) {
            return false;
        }

        if ($this->relationLoaded('uasSeminar')) {
            return (int) ($this->uasSeminar?->examiner_id ?? 0) === (int) $user->id;
        }

        return $this->seminars()
            ->where('stage', MbkmSeminar::STAGE_UAS)
            ->where('examiner_id', $user->id)
            ->exists();
    }

    /**
     * Compute weighted score for 3 evaluators:
     * 30% Pembimbing 1 + 40% Mitra / Pembimbing 2 + 30% Penguji 1.
     * Proportionally normalizes weights when some scores are still null.
     */
    public static function computeWeightedScore(?float $p1, ?float $p2, ?float $examiner = null): ?float
    {
        $weightedSum = 0.0;
        $totalWeight = 0.0;

        if ($p1 !== null) {
            $weightedSum += ((float) $p1) * 0.30;
            $totalWeight += 0.30;
        }
        if ($p2 !== null) {
            $weightedSum += ((float) $p2) * 0.40;
            $totalWeight += 0.40;
        }
        if ($examiner !== null) {
            $weightedSum += ((float) $examiner) * 0.30;
            $totalWeight += 0.30;
        }

        if ($totalWeight <= 0.0) {
            return null;
        }

        return round($weightedSum / $totalWeight, 2);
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
        $final = self::computeWeightedScore(
            $this->supervisor_score,
            $this->mitra_score,
            $this->examiner_score
        );

        if ($final === null) {
            $this->final_score = null;
            $this->final_grade = null;
            return;
        }

        $this->final_score = $final;
        $this->final_grade = self::scoreToGrade($final);
    }

    /**
     * Mirror average P1, P2/Mitra, and Penguji 1 scores to the latest UAS seminar record
     * so Berita Acara Seminar UAS (PDF) stays automatically in sync without double-entry.
     */
    public function syncScoresToUasSeminar(bool $syncNulls = false): void
    {
        $uas = $this->seminars()
            ->where('stage', MbkmSeminar::STAGE_UAS)
            ->orderByDesc('id')
            ->first();

        if (! $uas) {
            return;
        }

        $changed = false;
        if ($syncNulls || $this->supervisor_score !== null) {
            $nextP1 = $this->supervisor_score !== null ? round((float) $this->supervisor_score, 2) : null;
            if ($uas->supervisor1_score !== $nextP1 && ($nextP1 === null || $uas->supervisor1_score === null || (float) $uas->supervisor1_score !== $nextP1)) {
                $uas->supervisor1_score = $nextP1;
                $changed = true;
            }
        }
        if ($syncNulls || $this->mitra_score !== null) {
            $nextP2 = $this->mitra_score !== null ? round((float) $this->mitra_score, 2) : null;
            if ($uas->supervisor2_score !== $nextP2 && ($nextP2 === null || $uas->supervisor2_score === null || (float) $uas->supervisor2_score !== $nextP2)) {
                $uas->supervisor2_score = $nextP2;
                $changed = true;
            }
        }
        if ($syncNulls || $this->examiner_score !== null) {
            $nextEx = $this->examiner_score !== null ? round((float) $this->examiner_score, 2) : null;
            if ($uas->examiner_score !== $nextEx && ($nextEx === null || $uas->examiner_score === null || (float) $uas->examiner_score !== $nextEx)) {
                $uas->examiner_score = $nextEx;
                $changed = true;
            }
        }

        if ($changed) {
            $uas->recalculateScore();
            $uas->save();
        }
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
            $score >= 80 => 'A',
            $score >= 70 => 'B',
            $score >= 60 => 'C',
            $score >= 50 => 'D',
            default => 'E',
        };
    }
}

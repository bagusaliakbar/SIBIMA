<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class AdvisingSession extends Model
{
    public const TYPE_MANDATORY = 'pra_krs';
    public const TYPE_CONSULTATION = 'konsultasi';

    public const TYPES = [
        self::TYPE_MANDATORY => 'Perwalian Semester',
        self::TYPE_CONSULTATION => 'Konsultasi Insidental',
    ];

    protected $fillable = [
        'academic_period_id',
        'student_id',
        'advisor_id',
        'session_type',
        'session_date',
        'ips_previous',
        'ipk_current',
        'sks_planned',
        'study_plan',
        'student_notes',
        'advisor_notes',
        'status',
        'reviewed_at',
        'verification_token',
    ];

    protected $casts = [
        'session_date' => 'date',
        'reviewed_at' => 'datetime',
        'ips_previous' => 'decimal:2',
        'ipk_current' => 'decimal:2',
        'sks_planned' => 'integer',
    ];

    public function academicPeriod()
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function advisor()
    {
        return $this->belongsTo(User::class, 'advisor_id');
    }

    public function getSessionTypeLabelAttribute(): string
    {
        if (isset(self::TYPES[$this->session_type])) {
            return self::TYPES[$this->session_type];
        }

        return match ($this->session_type) {
            'tengah_semester' => 'Evaluasi Tengah Semester',
            'akhir_semester' => 'Evaluasi Akhir Semester',
            default => ucfirst(str_replace('_', ' ', (string) $this->session_type)),
        };
    }

    public function isMandatory(): bool
    {
        return $this->session_type !== self::TYPE_CONSULTATION;
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'approved' => 'Disetujui PA',
            'revision' => 'Perlu Revisi',
            default => 'Menunggu ACC',
        };
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            'approved' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60',
            'revision' => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60',
            default => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
        };
    }

    public function ensureVerificationToken(): string
    {
        if (empty($this->verification_token)) {
            $this->verification_token = hash('sha256', Str::uuid()->toString() . '|' . $this->id . '|' . microtime(true));
            $this->save();
        }

        return $this->verification_token;
    }
}

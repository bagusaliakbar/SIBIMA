<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MbkmSeminar extends Model
{
    use HasFactory;

    public const STAGE_UTS = 'uts';
    public const STAGE_UAS = 'uas';

    public const STAGES = [
        self::STAGE_UTS => 'Seminar UTS (Kemajuan)',
        self::STAGE_UAS => 'Seminar UAS (Hasil)',
    ];

    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_REVISION = 'revision';
    public const STATUS_COMPLETED = 'completed';

    public const STATUSES = [
        self::STATUS_SCHEDULED => 'Terjadwal',
        self::STATUS_REVISION => 'Perlu Revisi',
        self::STATUS_COMPLETED => 'Selesai',
    ];

    public const DELIVERY_MODES = [
        'luring' => 'Tatap Muka (Luring)',
        'daring' => 'Online (Daring)',
    ];

    protected $fillable = [
        'mbkm_registration_id',
        'student_id',
        'stage',
        'seminar_date',
        'start_time',
        'end_time',
        'delivery_mode',
        'room_or_link',
        'examiner_id',
        'presentation_url',
        'status',
        'supervisor1_notes',
        'supervisor2_notes',
        'examiner_notes',
        'supervisor1_score',
        'supervisor2_score',
        'examiner_score',
        'final_score',
        'final_grade',
        'scheduled_by',
    ];

    protected $casts = [
        'seminar_date' => 'date',
        'supervisor1_score' => 'decimal:2',
        'supervisor2_score' => 'decimal:2',
        'examiner_score' => 'decimal:2',
        'final_score' => 'decimal:2',
    ];

    public function registration(): BelongsTo
    {
        return $this->belongsTo(MbkmRegistration::class, 'mbkm_registration_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function examiner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'examiner_id');
    }

    public function scheduler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'scheduled_by');
    }

    public function getStageLabelAttribute(): string
    {
        return self::STAGES[$this->stage] ?? strtoupper((string) $this->stage);
    }

    public function getStatusBadgeAttribute(): array
    {
        return match ($this->status) {
            self::STATUS_COMPLETED => ['label' => self::STATUSES[self::STATUS_COMPLETED], 'type' => 'emerald'],
            self::STATUS_REVISION => ['label' => self::STATUSES[self::STATUS_REVISION], 'type' => 'amber'],
            default => ['label' => self::STATUSES[self::STATUS_SCHEDULED], 'type' => 'blue'],
        };
    }

    /**
     * Recompute final score/grade for UAS; enforce null scores for UTS (revision-only).
     */
    public function recalculateScore(): void
    {
        if ($this->stage !== self::STAGE_UAS) {
            $this->supervisor1_score = null;
            $this->supervisor2_score = null;
            $this->examiner_score = null;
            $this->final_score = null;
            $this->final_grade = null;

            return;
        }

        $scores = collect([
            $this->supervisor1_score,
            $this->supervisor2_score,
            $this->examiner_score,
        ])->filter(fn ($v) => $v !== null)->map(fn ($v) => (float) $v);

        if ($scores->isEmpty()) {
            $this->final_score = null;
            $this->final_grade = null;

            return;
        }

        $avg = round($scores->avg(), 2);
        $this->final_score = $avg;
        $this->final_grade = MbkmRegistration::scoreToGrade($avg);
    }
}

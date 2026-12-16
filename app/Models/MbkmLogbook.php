<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MbkmLogbook extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REVISION = 'revision';

    protected $fillable = [
        'mbkm_registration_id',
        'student_id',
        'log_date',
        'start_time',
        'end_time',
        'week_number',
        'hours',
        'activity_summary',
        'output_notes',
        'attachment_path',
        'status',
        'reviewer_notes',
        'reviewed_by',
        'reviewed_at',
        'supervisor1_status',
        'supervisor1_notes',
        'supervisor1_reviewed_by',
        'supervisor1_reviewed_at',
        'supervisor2_status',
        'supervisor2_notes',
        'supervisor2_reviewed_by',
        'supervisor2_reviewed_at',
    ];

    protected $casts = [
        'log_date' => 'date',
        'hours' => 'float',
        'reviewed_at' => 'datetime',
        'supervisor1_reviewed_at' => 'datetime',
        'supervisor2_reviewed_at' => 'datetime',
    ];

    public function registration()
    {
        return $this->belongsTo(MbkmRegistration::class, 'mbkm_registration_id');
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function supervisor1Reviewer()
    {
        return $this->belongsTo(User::class, 'supervisor1_reviewed_by');
    }

    public function supervisor2Reviewer()
    {
        return $this->belongsTo(User::class, 'supervisor2_reviewed_by');
    }

    public function syncAggregateStatus(?MbkmRegistration $registration = null): string
    {
        $reg = $registration ?? $this->registration;
        $hasSup2 = (bool) ($reg && ($reg->supervisor2_id || $reg->mitra_user_id));

        $s1 = $this->supervisor1_status ?: self::STATUS_PENDING;
        $s2 = $this->supervisor2_status ?: self::STATUS_PENDING;

        if ($s1 === self::STATUS_REVISION || ($hasSup2 && $s2 === self::STATUS_REVISION)) {
            $this->status = self::STATUS_REVISION;
        } elseif ($s1 === self::STATUS_APPROVED && (! $hasSup2 || $s2 === self::STATUS_APPROVED)) {
            $this->status = self::STATUS_APPROVED;
        } else {
            $this->status = self::STATUS_PENDING;
        }

        return $this->status;
    }
}

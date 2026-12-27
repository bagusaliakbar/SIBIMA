<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CapstoneMentoringLog extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REVISION = 'revision';

    public const STATUSES = [
        self::STATUS_PENDING => 'Menunggu Review',
        self::STATUS_APPROVED => 'Disetujui',
        self::STATUS_REVISION => 'Perlu Revisi',
    ];

    protected $fillable = [
        'capstone_project_id',
        'capstone_attendance_session_id',
        'submitted_by',
        'session_date',
        'milestone',
        'topic',
        'progress_notes',
        'next_plan',
        'attachment_url',
        'status',
        'supervisor_feedback',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $casts = [
        'session_date' => 'date',
        'reviewed_at' => 'datetime',
    ];

    public function getMilestoneLabelAttribute(): string
    {
        return CapstoneProject::allMilestoneLabels()[$this->milestone] ?? ucfirst((string) $this->milestone);
    }

    public function getStatusBadgeAttribute(): array
    {
        return match ($this->status) {
            self::STATUS_APPROVED => ['type' => 'success', 'label' => self::STATUSES[self::STATUS_APPROVED]],
            self::STATUS_REVISION => ['type' => 'warning', 'label' => self::STATUSES[self::STATUS_REVISION]],
            default => ['type' => 'info', 'label' => self::STATUSES[self::STATUS_PENDING]],
        };
    }

    public function project()
    {
        return $this->belongsTo(CapstoneProject::class, 'capstone_project_id');
    }

    public function attendanceSession()
    {
        return $this->belongsTo(CapstoneAttendanceSession::class, 'capstone_attendance_session_id');
    }

    public function submitter()
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}

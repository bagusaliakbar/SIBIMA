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
    ];

    protected $casts = [
        'log_date' => 'date',
        'hours' => 'float',
        'reviewed_at' => 'datetime',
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
}

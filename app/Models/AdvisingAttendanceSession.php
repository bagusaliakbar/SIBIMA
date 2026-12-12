<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdvisingAttendanceSession extends Model
{
    protected $fillable = [
        'academic_period_id',
        'advisor_id',
        'pin_code',
        'token',
        'default_notes',
        'expires_at',
        'closed_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public function academicPeriod()
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }

    public function advisor()
    {
        return $this->belongsTo(User::class, 'advisor_id');
    }

    public function attendances()
    {
        return $this->hasMany(AdvisingAttendance::class, 'attendance_session_id');
    }

    public function isActive(): bool
    {
        return $this->closed_at === null && $this->expires_at && $this->expires_at->isFuture();
    }
}

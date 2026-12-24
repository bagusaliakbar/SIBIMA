<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CapstoneAttendanceSession extends Model
{
    protected $fillable = [
        'academic_period_id',
        'title',
        'session_date',
        'sort_order',
        'is_open',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'session_date' => 'date',
        'sort_order' => 'integer',
        'is_open' => 'boolean',
    ];

    public function academicPeriod()
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function attendances()
    {
        return $this->hasMany(CapstoneAttendance::class, 'capstone_attendance_session_id');
    }

    public function mentoringLogs()
    {
        return $this->hasMany(CapstoneMentoringLog::class, 'capstone_attendance_session_id');
    }
}

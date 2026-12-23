<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CapstoneStudentPlot extends Model
{
    public const SLOT_PROJECT_MANAGER = 'project_manager';
    public const SLOT_ANALYST = 'analyst';
    public const SLOT_PROGRAMMER = 'programmer';
    public const SLOT_UIUX = 'uiux';
    public const SLOT_ADDITIONAL = 'additional';

    public const ROLE_SLOTS = [
        self::SLOT_PROJECT_MANAGER => 'Project Manager',
        self::SLOT_ANALYST => 'System / Business Analyst',
        self::SLOT_PROGRAMMER => 'Programmer / Developer',
        self::SLOT_UIUX => 'UI/UX',
        self::SLOT_ADDITIONAL => 'Anggota Tambahan',
    ];

    public const CORE_SLOTS = [
        self::SLOT_PROJECT_MANAGER,
        self::SLOT_ANALYST,
        self::SLOT_PROGRAMMER,
        self::SLOT_UIUX,
    ];

    protected $fillable = [
        'academic_period_id',
        'group_number',
        'role_slot',
        'student_id',
        'assigned_by',
        'notes',
    ];

    protected $casts = [
        'group_number' => 'integer',
    ];

    public function getRoleSlotLabelAttribute(): string
    {
        return self::ROLE_SLOTS[$this->role_slot] ?? $this->role_slot;
    }

    public function academicPeriod()
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function assigner()
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}

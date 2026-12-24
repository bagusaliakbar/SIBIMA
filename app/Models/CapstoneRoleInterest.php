<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CapstoneRoleInterest extends Model
{
    public const ROLE_PROGRAMMER = 'programmer';
    public const ROLE_PROJECT_MANAGER = 'project_manager';
    public const ROLE_ANALYST = 'analyst';
    public const ROLE_UIUX = 'uiux';

    public const ROLES = [
        self::ROLE_PROGRAMMER => 'Programmer / Developer',
        self::ROLE_PROJECT_MANAGER => 'Project Manager',
        self::ROLE_ANALYST => 'System / Business Analyst',
        self::ROLE_UIUX => 'UI/UX Designer',
    ];

    public const ROLE_DESCRIPTIONS = [
        self::ROLE_PROGRAMMER => 'Implementasi kode frontend/backend, API, dan integrasi sistem.',
        self::ROLE_PROJECT_MANAGER => 'Perencanaan jadwal, koordinasi tim, milestone, dan manajemen risiko.',
        self::ROLE_ANALYST => 'Analisis kebutuhan, alur bisnis, pemodelan UML/ERD, dan dokumentasi.',
        self::ROLE_UIUX => 'Riset pengguna, wireframe, desain antarmuka, dan prototype interaktif.',
    ];

    public const SKILL_FIELDS = [
        'skill_coding' => 'Keahlian Teknis Koding',
        'skill_project_manager' => 'Keahlian Teknis Project Manager',
        'skill_analyst' => 'Keahlian Teknis System / Business Analyst',
        'skill_uiux' => 'Keahlian Teknis UI/UX Designer',
    ];

    protected $fillable = [
        'academic_period_id',
        'student_id',
        'full_name',
        'npm',
        'email',
        'whatsapp',
        'preferred_role',
        'skill_coding',
        'skill_project_manager',
        'skill_analyst',
        'skill_uiux',
        'has_it_experience',
        'experience_role',
        'submitted_at',
        'is_unlocked',
        'reopen_requested_at',
        'reopen_reason',
        'unlocked_by',
        'unlocked_at',
    ];

    protected $casts = [
        'skill_coding' => 'integer',
        'skill_project_manager' => 'integer',
        'skill_analyst' => 'integer',
        'skill_uiux' => 'integer',
        'has_it_experience' => 'boolean',
        'submitted_at' => 'datetime',
        'is_unlocked' => 'boolean',
        'reopen_requested_at' => 'datetime',
        'unlocked_at' => 'datetime',
    ];

    public function getRoleLabelAttribute(): string
    {
        return self::ROLES[$this->preferred_role] ?? ucfirst((string) $this->preferred_role);
    }

    public function getRoleBadgeClassAttribute(): string
    {
        return match ($this->preferred_role) {
            self::ROLE_PROGRAMMER => 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60',
            self::ROLE_PROJECT_MANAGER => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
            self::ROLE_ANALYST => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60',
            self::ROLE_UIUX => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60',
            default => 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
        };
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function academicPeriod()
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }

    public function unlockedBy()
    {
        return $this->belongsTo(User::class, 'unlocked_by');
    }
}

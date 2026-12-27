<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CapstoneMilestone extends Model
{
    public const STATUS_TODO = 'todo';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_DONE = 'done';
    public const STATUS_BLOCKED = 'blocked';

    public const PHASES = [
        'persiapan' => '1. Persiapan',
        'analisis_perancangan' => '2. Analisis & Perancangan',
        'implementasi_awal' => '3. Implementasi Awal',
        'uts' => '4. UTS',
        'pengembangan_lanjutan' => '5. Pengembangan Lanjutan',
        'pengujian_evaluasi' => '6. Pengujian & Evaluasi',
        'uas' => '7. UAS',
        'finalisasi' => '8. Finalisasi',
    ];

    public const STATUSES = [
        self::STATUS_TODO => 'Belum Mulai',
        self::STATUS_IN_PROGRESS => 'Berjalan',
        self::STATUS_DONE => 'Selesai',
        self::STATUS_BLOCKED => 'Terhambat',
    ];

    protected $fillable = [
        'capstone_project_id',
        'phase',
        'title',
        'description',
        'pic_student_id',
        'start_date',
        'end_date',
        'progress',
        'status',
        'sort_order',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'progress' => 'integer',
        'sort_order' => 'integer',
    ];

    public function getIsOverdueAttribute(): bool
    {
        return $this->status !== self::STATUS_DONE
            && $this->progress < 100
            && $this->end_date !== null
            && $this->end_date->isBefore(now()->startOfDay());
    }

    public static function allPhaseLabels(): array
    {
        return array_merge(self::PHASES, CapstoneProject::LEGACY_MILESTONES);
    }

    public function getPhaseLabelAttribute(): string
    {
        $labels = self::allPhaseLabels();

        return $labels[$this->phase] ?? ucfirst((string) $this->phase);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    public function getStatusBadgeClassAttribute(): string
    {
        if ($this->is_overdue) {
            return 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60';
        }

        return match ($this->status) {
            self::STATUS_DONE => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60',
            self::STATUS_IN_PROGRESS => 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60',
            self::STATUS_BLOCKED => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60',
            default => 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
        };
    }

    public function project()
    {
        return $this->belongsTo(CapstoneProject::class, 'capstone_project_id');
    }

    public function pic()
    {
        return $this->belongsTo(User::class, 'pic_student_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}

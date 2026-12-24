<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CapstoneAttendance extends Model
{
    public const STATUS_HADIR = 'hadir';
    public const STATUS_IZIN = 'izin';
    public const STATUS_SAKIT = 'sakit';
    public const STATUS_TIDAK_HADIR = 'tidak_hadir';

    public const STATUSES = [
        self::STATUS_HADIR => 'Hadir',
        self::STATUS_IZIN => 'Izin',
        self::STATUS_SAKIT => 'Sakit',
        self::STATUS_TIDAK_HADIR => 'Tidak Hadir',
    ];

    public const STUDENT_STATUSES = [
        self::STATUS_HADIR => 'Hadir',
        self::STATUS_IZIN => 'Izin',
        self::STATUS_SAKIT => 'Sakit',
    ];

    public const VAL_PENDING = 'pending';
    public const VAL_APPROVED = 'approved';
    public const VAL_REJECTED = 'rejected';

    public const VALIDATION_STATUSES = [
        self::VAL_PENDING => 'Menunggu Validasi',
        self::VAL_APPROVED => 'Tervalidasi',
        self::VAL_REJECTED => 'Ditolak',
    ];

    protected $fillable = [
        'capstone_attendance_session_id',
        'student_id',
        'status',
        'notes',
        'validation_status',
        'submitted_at',
        'validated_by',
        'validated_at',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'validated_at' => 'datetime',
    ];

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    public function getValidationLabelAttribute(): string
    {
        return self::VALIDATION_STATUSES[$this->validation_status] ?? ucfirst((string) $this->validation_status);
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_HADIR => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60',
            self::STATUS_IZIN => 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60',
            self::STATUS_SAKIT => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
            default => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60',
        };
    }

    public function session()
    {
        return $this->belongsTo(CapstoneAttendanceSession::class, 'capstone_attendance_session_id');
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function validator()
    {
        return $this->belongsTo(User::class, 'validated_by');
    }
}

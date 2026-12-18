<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MbkmAttendance extends Model
{
    public const STATUS_PRESENT = 'present';
    public const STATUS_WFH = 'wfh';
    public const STATUS_PERMISSION = 'permission';
    public const STATUS_SICK = 'sick';
    public const STATUS_ABSENT = 'absent';

    public const STATUSES = [
        self::STATUS_PRESENT => 'Hadir',
        self::STATUS_WFH => 'WFH / Dinas Luar',
        self::STATUS_PERMISSION => 'Izin',
        self::STATUS_SICK => 'Sakit',
        self::STATUS_ABSENT => 'Alpha',
    ];

    public const VERIFICATION_APPROVED = 'approved';
    public const VERIFICATION_PENDING = 'pending';
    public const VERIFICATION_REJECTED = 'rejected';

    public const VERIFICATION_STATUSES = [
        self::VERIFICATION_APPROVED => 'Terverifikasi',
        self::VERIFICATION_PENDING => 'Perlu Verifikasi',
        self::VERIFICATION_REJECTED => 'Ditolak',
    ];

    protected $fillable = [
        'mbkm_registration_id',
        'student_id',
        'attendance_date',
        'status',
        'check_in_at',
        'check_in_lat',
        'check_in_lng',
        'check_in_distance_m',
        'check_in_photo_path',
        'check_in_location_note',
        'check_out_at',
        'check_out_lat',
        'check_out_lng',
        'check_out_distance_m',
        'check_out_photo_path',
        'work_hours',
        'notes',
        'proof_path',
        'verification_status',
        'verified_by',
        'verified_at',
        'verification_notes',
    ];

    protected $casts = [
        'attendance_date' => 'date',
        'check_in_at' => 'datetime',
        'check_out_at' => 'datetime',
        'verified_at' => 'datetime',
        'check_in_lat' => 'float',
        'check_in_lng' => 'float',
        'check_in_distance_m' => 'integer',
        'check_out_lat' => 'float',
        'check_out_lng' => 'float',
        'check_out_distance_m' => 'integer',
        'work_hours' => 'float',
    ];

    public function registration()
    {
        return $this->belongsTo(MbkmRegistration::class, 'mbkm_registration_id');
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function getStatusBadgeAttribute(): array
    {
        return match ($this->status) {
            self::STATUS_PRESENT => ['label' => self::STATUSES[self::STATUS_PRESENT], 'type' => 'emerald'],
            self::STATUS_WFH => ['label' => self::STATUSES[self::STATUS_WFH], 'type' => 'blue'],
            self::STATUS_PERMISSION => ['label' => self::STATUSES[self::STATUS_PERMISSION], 'type' => 'amber'],
            self::STATUS_SICK => ['label' => self::STATUSES[self::STATUS_SICK], 'type' => 'amber'],
            default => ['label' => self::STATUSES[self::STATUS_ABSENT], 'type' => 'rose'],
        };
    }

    public function getVerificationBadgeAttribute(): array
    {
        return match ($this->verification_status) {
            self::VERIFICATION_APPROVED => ['label' => 'Terverifikasi', 'type' => 'emerald'],
            self::VERIFICATION_REJECTED => ['label' => 'Ditolak', 'type' => 'rose'],
            default => ['label' => 'Perlu Verifikasi', 'type' => 'amber'],
        };
    }

    public static function haversineDistanceMeters(float $lat1, float $lng1, float $lat2, float $lng2): int
    {
        $earthRadius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) * sin($dLng / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return (int) round($earthRadius * $c);
    }
}

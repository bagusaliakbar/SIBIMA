<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdvisingSchedule extends Model
{
    public const CLASS_REGULAR = 'regular';
    public const CLASS_KARYAWAN = 'karyawan';
    public const CLASS_BOTH = 'both';

    public const CLASS_TYPES = [
        self::CLASS_REGULAR => 'Reguler',
        self::CLASS_KARYAWAN => 'Karyawan',
        self::CLASS_BOTH => 'Reguler & Karyawan',
    ];

    public const MODE_ONLINE = 'online';
    public const MODE_OFFLINE = 'offline';

    public const DELIVERY_MODES = [
        self::MODE_ONLINE => 'Online',
        self::MODE_OFFLINE => 'Offline',
    ];

    protected $fillable = [
        'academic_period_id',
        'advisor_id',
        'schedule_date',
        'start_time',
        'end_time',
        'class_type',
        'delivery_mode',
        'location_or_link',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'schedule_date' => 'date',
    ];

    public function academicPeriod()
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }

    public function advisor()
    {
        return $this->belongsTo(User::class, 'advisor_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getDayNameAttribute(): string
    {
        return $this->schedule_date
            ? $this->schedule_date->locale('id')->translatedFormat('l')
            : '-';
    }

    public function getTimeRangeAttribute(): string
    {
        if (! $this->start_time) {
            return '-';
        }

        return $this->end_time
            ? "{$this->start_time} - {$this->end_time} WIB"
            : "{$this->start_time} WIB";
    }

    public function getClassTypeLabelAttribute(): string
    {
        return self::CLASS_TYPES[$this->class_type] ?? ucfirst((string) $this->class_type);
    }

    public function getDeliveryModeLabelAttribute(): string
    {
        return self::DELIVERY_MODES[$this->delivery_mode] ?? ucfirst((string) $this->delivery_mode);
    }
}

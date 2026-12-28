<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CapstonePresentation extends Model
{
    public const MODES = [
        'offline' => 'Luring / Tatap Muka',
        'online' => 'Daring / Online',
    ];

    public const STATUSES = [
        'scheduled' => 'Terjadwal',
        'completed' => 'Selesai',
        'postponed' => 'Ditunda',
    ];

    protected $fillable = [
        'capstone_project_id',
        'stage',
        'scheduled_date',
        'start_time',
        'end_time',
        'mode',
        'location',
        'examiner_capstone_id',
        'examiner_apsi_id',
        'examiner_workshop_id',
        'status',
        'minutes_notes',
        'created_by',
    ];

    protected $casts = [
        'scheduled_date' => 'date',
    ];

    public function getTimeRangeAttribute(): string
    {
        $start = trim((string) $this->start_time);
        $end = trim((string) $this->end_time);

        if ($start === '') {
            return '-';
        }

        return $end !== '' ? "{$start} - {$end} WIB" : "{$start} WIB";
    }

    public function getStatusBadgeAttribute(): array
    {
        return match ($this->status) {
            'completed' => ['type' => 'success', 'label' => self::STATUSES['completed']],
            'postponed' => ['type' => 'warning', 'label' => self::STATUSES['postponed']],
            default => ['type' => 'info', 'label' => self::STATUSES['scheduled']],
        };
    }

    public function project()
    {
        return $this->belongsTo(CapstoneProject::class, 'capstone_project_id');
    }

    public function examinerCapstone()
    {
        return $this->belongsTo(User::class, 'examiner_capstone_id');
    }

    public function examinerApsi()
    {
        return $this->belongsTo(User::class, 'examiner_apsi_id');
    }

    public function examinerWorkshop()
    {
        return $this->belongsTo(User::class, 'examiner_workshop_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

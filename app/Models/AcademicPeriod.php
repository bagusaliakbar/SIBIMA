<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class AcademicPeriod extends Model
{
    protected $fillable = [
        'code',
        'name',
        'academic_year',
        'semester',
        'start_date',
        'end_date',
        'advising_start_date',
        'advising_end_date',
        'advising_notes',
        'is_active',
        'notes',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'advising_start_date' => 'date',
        'advising_end_date' => 'date',
        'is_active' => 'boolean',
    ];

    public static function active(): ?self
    {
        return self::where('is_active', true)
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->first();
    }

    public function activate(): void
    {
        DB::transaction(function () {
            self::where('id', '!=', $this->id)
                ->where('is_active', true)
                ->update(['is_active' => false]);

            if (! $this->is_active) {
                $this->forceFill(['is_active' => true])->save();
            }
        });
    }

    public function getSemesterLabelAttribute(): string
    {
        return match ($this->semester) {
            'ganjil' => 'Ganjil',
            'genap' => 'Genap',
            'pendek' => 'Semester Pendek',
            default => ucfirst((string) $this->semester),
        };
    }

    public function hasAdvisingSchedule(): bool
    {
        return $this->advising_start_date !== null && $this->advising_end_date !== null;
    }

    public function isAdvisingOpen(?CarbonInterface $date = null): bool
    {
        if (! $this->hasAdvisingSchedule()) {
            return false;
        }

        $today = ($date ?? now())->toDateString();

        return $today >= $this->advising_start_date->toDateString()
            && $today <= $this->advising_end_date->toDateString();
    }

    public function getAdvisingScheduleStatusAttribute(): string
    {
        if (! $this->hasAdvisingSchedule()) {
            return 'unscheduled';
        }

        $today = now()->toDateString();

        if ($today < $this->advising_start_date->toDateString()) {
            return 'upcoming';
        }

        if ($today > $this->advising_end_date->toDateString()) {
            return 'closed';
        }

        return 'open';
    }

    public function getAdvisingScheduleLabelAttribute(): string
    {
        return match ($this->advising_schedule_status) {
            'open' => 'Jadwal Dibuka',
            'upcoming' => 'Akan Dibuka',
            'closed' => 'Jadwal Berakhir',
            default => 'Jadwal Belum Ditetapkan',
        };
    }
}

<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class AcademicPeriod extends Model
{
    public const MODULE_OVERRIDE_KEYS = [
        'perwalian' => [
            'name' => 'Perwalian Akademik',
            'description' => 'Termasuk jadwal, absensi, EWS, serta sinkronisasi Neo Feeder & LMS Moodle.',
        ],
        'capstone' => [
            'name' => 'Capstone Project',
            'description' => 'Termasuk survei minat, plot dosen, kelompok, milestone, bimbingan, presentasi & nilai.',
        ],
        'mbkm' => [
            'name' => 'MBKM & Praktik Kerja',
            'description' => 'Termasuk pendaftaran, logbook, evaluasi mitra, dan seminar MBKM.',
        ],
        'tracer' => [
            'name' => 'Tracer Study & Survei',
            'description' => 'Termasuk kuesioner tracer study alumni dan survei kepuasan akademik.',
        ],
    ];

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

    public static function moduleOverrideId(string $module): ?int
    {
        if (! array_key_exists($module, self::MODULE_OVERRIDE_KEYS)) {
            return null;
        }

        try {
            $raw = Setting::get("module_active_period_{$module}");
            $id = is_numeric($raw) ? (int) $raw : 0;

            return $id > 0 ? $id : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    public static function activeFor(string $module): ?self
    {
        $overrideId = self::moduleOverrideId($module);
        if ($overrideId) {
            $period = self::find($overrideId);
            if ($period) {
                return $period;
            }
        }

        return self::active();
    }

    /**
     * @return array<string, int|null>
     */
    public static function moduleOverrides(): array
    {
        $result = [];
        foreach (array_keys(self::MODULE_OVERRIDE_KEYS) as $module) {
            $result[$module] = self::moduleOverrideId($module);
        }

        return $result;
    }

    public static function setModuleOverride(string $module, ?int $periodId): void
    {
        if (! array_key_exists($module, self::MODULE_OVERRIDE_KEYS)) {
            return;
        }

        Setting::set(
            "module_active_period_{$module}",
            $periodId && $periodId > 0 ? (string) $periodId : '',
            'string'
        );
    }

    public static function clearOverridesPointingTo(int $periodId): void
    {
        foreach (array_keys(self::MODULE_OVERRIDE_KEYS) as $module) {
            if (self::moduleOverrideId($module) === $periodId) {
                self::setModuleOverride($module, null);
            }
        }
    }

    /**
     * @return array<int, string>
     */
    public static function overrideModuleLabelsFor(int $periodId): array
    {
        $labels = [];
        foreach (self::MODULE_OVERRIDE_KEYS as $module => $meta) {
            if (self::moduleOverrideId($module) === $periodId) {
                $labels[] = $meta['name'];
            }
        }

        return $labels;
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

        self::clearOverridesPointingTo((int) $this->id);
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

<?php

namespace App\Models;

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
        'is_active',
        'notes',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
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
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CapstoneLecturer extends Model
{
    protected $fillable = [
        'dosen_id',
        'course_key',
        'assigned_by',
        'notes',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function getCourseLabelAttribute(): ?string
    {
        if (! $this->course_key) {
            return null;
        }

        return CapstoneEvaluation::COURSES[$this->course_key] ?? null;
    }

    public function dosen()
    {
        return $this->belongsTo(User::class, 'dosen_id');
    }

    public function assigner()
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}

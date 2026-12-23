<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CapstoneLecturer extends Model
{
    protected $fillable = [
        'dosen_id',
        'assigned_by',
        'notes',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function dosen()
    {
        return $this->belongsTo(User::class, 'dosen_id');
    }

    public function assigner()
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MbkmCourseConversion extends Model
{
    protected $fillable = [
        'mbkm_registration_id',
        'course_code',
        'course_name',
        'sks',
        'numeric_score',
        'grade_letter',
        'notes',
        'approved_by',
    ];

    protected $casts = [
        'sks' => 'integer',
        'numeric_score' => 'float',
    ];

    public function registration()
    {
        return $this->belongsTo(MbkmRegistration::class, 'mbkm_registration_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}

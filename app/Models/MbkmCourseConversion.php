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
        'supervisor1_score',
        'supervisor2_score',
        'numeric_score',
        'grade_letter',
        'notes',
        'approved_by',
    ];

    protected $casts = [
        'sks' => 'integer',
        'supervisor1_score' => 'float',
        'supervisor2_score' => 'float',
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

    public function recalculateScore(MbkmRegistration $registration): void
    {
        $p1 = $this->supervisor1_score;
        $p2 = $registration->isSupervisor2Mitra() ? $registration->mitra_score : $this->supervisor2_score;

        if ($p1 !== null && $p2 !== null) {
            $final = round(($p1 * 0.5) + ($p2 * 0.5), 2);
        } elseif ($p1 !== null) {
            $final = round($p1, 2);
        } elseif ($p2 !== null) {
            $final = round($p2, 2);
        } else {
            return;
        }

        $this->numeric_score = $final;
        $this->grade_letter = MbkmRegistration::scoreToGrade($final);
    }
}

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
        'examiner_score',
        'numeric_score',
        'grade_letter',
        'notes',
        'approved_by',
    ];

    protected $casts = [
        'sks' => 'integer',
        'supervisor1_score' => 'float',
        'supervisor2_score' => 'float',
        'examiner_score' => 'float',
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

    public function recalculateScore(MbkmRegistration $registration, bool $clearWhenEmpty = false): void
    {
        $p1 = $this->supervisor1_score;
        $p2 = $registration->isSupervisor2Mitra() ? $registration->mitra_score : $this->supervisor2_score;
        $examiner = $this->examiner_score;

        $final = MbkmRegistration::computeWeightedScore($p1, $p2, $examiner);
        if ($final === null) {
            if ($clearWhenEmpty) {
                $this->numeric_score = null;
                $this->grade_letter = null;
            }
            return;
        }

        $this->numeric_score = $final;
        $this->grade_letter = MbkmRegistration::scoreToGrade($final);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentAcademicSnapshot extends Model
{
    protected $fillable = [
        'academic_period_id',
        'student_id',
        'nim',
        'feeder_registrasi_id',
        'krs_submitted',
        'krs_course_count',
        'krs_total_sks',
        'krs_courses',
        'khs_courses',
        'akm_status',
        'ips',
        'ipk',
        'sks_semester',
        'sks_total',
        'failed_course_count',
        'sks_lulus',
        'synced_at',
    ];

    protected $casts = [
        'krs_submitted' => 'boolean',
        'krs_course_count' => 'integer',
        'krs_total_sks' => 'integer',
        'krs_courses' => 'array',
        'khs_courses' => 'array',
        'ips' => 'decimal:2',
        'ipk' => 'decimal:2',
        'sks_semester' => 'integer',
        'sks_total' => 'integer',
        'failed_course_count' => 'integer',
        'sks_lulus' => 'integer',
        'synced_at' => 'datetime',
    ];

    public function academicPeriod()
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }
}

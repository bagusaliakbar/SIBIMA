<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CapstoneMember extends Model
{
    public const ROLE_LEADER = 'leader';
    public const ROLE_MEMBER = 'member';

    protected $fillable = [
        'capstone_project_id',
        'student_id',
        'member_role',
        'individual_score',
        'individual_grade',
        'notes',
    ];

    protected $casts = [
        'individual_score' => 'float',
    ];

    public function project()
    {
        return $this->belongsTo(CapstoneProject::class, 'capstone_project_id');
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function evaluations()
    {
        return $this->hasMany(CapstoneEvaluation::class, 'capstone_member_id');
    }
}

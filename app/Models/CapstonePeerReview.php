<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CapstonePeerReview extends Model
{
    public const SCORE_LABELS = [
        5 => 'Sangat Aktif',
        4 => 'Aktif',
        3 => 'Cukup',
        2 => 'Kurang',
        1 => 'Tidak Berkontribusi',
    ];

    protected $fillable = [
        'capstone_project_id',
        'stage',
        'reviewer_member_id',
        'target_member_id',
        'score',
        'comment',
        'submitted_at',
    ];

    protected $casts = [
        'score' => 'integer',
        'submitted_at' => 'datetime',
    ];

    public function project()
    {
        return $this->belongsTo(CapstoneProject::class, 'capstone_project_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(CapstoneMember::class, 'reviewer_member_id');
    }

    public function target()
    {
        return $this->belongsTo(CapstoneMember::class, 'target_member_id');
    }
}

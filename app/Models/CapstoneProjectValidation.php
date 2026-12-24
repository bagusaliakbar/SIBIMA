<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CapstoneProjectValidation extends Model
{
    public const DECISION_APPROVED = 'approved';
    public const DECISION_REVISION = 'revision';
    public const DECISION_REJECTED = 'rejected';

    public const DECISIONS = [
        self::DECISION_APPROVED => 'Disetujui',
        self::DECISION_REVISION => 'Perlu Revisi',
        self::DECISION_REJECTED => 'Ditolak',
    ];

    protected $fillable = [
        'capstone_project_id',
        'validator_id',
        'decision',
        'notes',
        'validated_at',
    ];

    protected $casts = [
        'validated_at' => 'datetime',
    ];

    public function getDecisionLabelAttribute(): string
    {
        return self::DECISIONS[$this->decision] ?? ucfirst((string) $this->decision);
    }

    public function project()
    {
        return $this->belongsTo(CapstoneProject::class, 'capstone_project_id');
    }

    public function validator()
    {
        return $this->belongsTo(User::class, 'validator_id');
    }
}

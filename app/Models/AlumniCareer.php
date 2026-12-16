<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AlumniCareer extends Model
{
    use HasFactory;

    protected $fillable = [
        'alumni_profile_id',
        'company_name',
        'job_title',
        'industry_sector',
        'company_scale',
        'city',
        'start_year',
        'end_year',
        'is_current',
        'description',
    ];

    protected $casts = [
        'start_year' => 'integer',
        'end_year' => 'integer',
        'is_current' => 'boolean',
    ];

    public function profile(): BelongsTo
    {
        return $this->belongsTo(AlumniProfile::class, 'alumni_profile_id');
    }
}

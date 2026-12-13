<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegionCoordinate extends Model
{
    protected $fillable = [
        'region_key',
        'label',
        'district',
        'regency',
        'latitude',
        'longitude',
        'source',
        'geocoded_at',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'geocoded_at' => 'datetime',
    ];
}

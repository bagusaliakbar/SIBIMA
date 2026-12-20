<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeederCourseRealization extends Model
{
    protected $fillable = [
        'academic_period_id',
        'semester_code',
        'id_kelas_kuliah',
        'id_prodi',
        'kode_mata_kuliah',
        'nama_mata_kuliah',
        'nama_kelas_kuliah',
        'sks_mk',
        'nidn',
        'nama_dosen',
        'rencana_minggu_pertemuan',
        'realisasi_minggu_pertemuan',
        'synced_at',
    ];

    protected $casts = [
        'sks_mk' => 'float',
        'rencana_minggu_pertemuan' => 'integer',
        'realisasi_minggu_pertemuan' => 'integer',
        'synced_at' => 'datetime',
    ];

    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MbkmPartner extends Model
{
    public const CATEGORIES = [
        'Perusahaan/Industri',
        'Instansi Pemerintah',
        'Perguruan Tinggi',
        'Sekolah/Satuan Pendidikan',
        'Desa/Komunitas',
        'Startup/UMKM',
        'Lembaga Riset/NGO',
    ];

    protected $fillable = [
        'name',
        'category',
        'city',
        'address',
        'latitude',
        'longitude',
        'geofence_radius_m',
        'contact_person',
        'contact_phone',
        'contact_email',
        'mou_number',
        'mou_start_date',
        'mou_end_date',
        'is_active',
        'notes',
    ];

    protected $casts = [
        'mou_start_date' => 'date',
        'mou_end_date' => 'date',
        'is_active' => 'boolean',
        'latitude' => 'float',
        'longitude' => 'float',
        'geofence_radius_m' => 'integer',
    ];

    public function hasGeofence(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    public function registrations()
    {
        return $this->hasMany(MbkmRegistration::class, 'mbkm_partner_id');
    }

    /**
     * @return array{label: string, type: string}
     */
    public function getMouStatusBadgeAttribute(): array
    {
        if (empty($this->mou_number) && $this->mou_end_date === null) {
            return ['label' => 'Belum Ada MoU', 'type' => 'slate'];
        }

        if ($this->mou_end_date === null) {
            return ['label' => 'Aktif', 'type' => 'emerald'];
        }

        $today = now()->startOfDay();
        if ($this->mou_end_date->lt($today)) {
            return ['label' => 'Kedaluwarsa', 'type' => 'rose'];
        }

        if ($this->mou_end_date->lte($today->copy()->addDays(60))) {
            return ['label' => 'Segera Berakhir', 'type' => 'amber'];
        }

        return ['label' => 'Aktif', 'type' => 'emerald'];
    }
}

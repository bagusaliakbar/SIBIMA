<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MbkmMentoringSession extends Model
{
    use HasFactory;

    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REVISION = 'revision';

    public const STATUSES = [
        self::STATUS_SCHEDULED => 'Terjadwal',
        self::STATUS_PENDING => 'Menunggu Review',
        self::STATUS_APPROVED => 'Disetujui',
        self::STATUS_REVISION => 'Perlu Revisi',
    ];

    public const CATEGORIES = [
        'progres_kegiatan' => 'Progres Kegiatan',
        'laporan_akhir' => 'Laporan Akhir',
        'konversi_sks' => 'Konversi SKS',
        'kendala_lapangan' => 'Kendala Lapangan',
        'lainnya' => 'Lainnya',
    ];

    public const DELIVERY_MODES = [
        'luring' => 'Tatap Muka (Luring)',
        'daring' => 'Online (Daring)',
    ];

    public const SUPERVISOR_SLOTS = [
        'pembimbing_1' => 'Pembimbing 1 (Dosen Prodi)',
        'pembimbing_2' => 'Pembimbing 2 (Dosen/Mitra)',
    ];

    protected $fillable = [
        'mbkm_registration_id',
        'student_id',
        'supervisor_id',
        'supervisor_slot',
        'session_date',
        'session_time',
        'topic',
        'category',
        'delivery_mode',
        'location_or_link',
        'student_notes',
        'attachment_url',
        'status',
        'supervisor_feedback',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $casts = [
        'session_date' => 'date',
        'reviewed_at' => 'datetime',
    ];

    public function registration(): BelongsTo
    {
        return $this->belongsTo(MbkmRegistration::class, 'mbkm_registration_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function getStatusBadgeAttribute(): array
    {
        if ($this->status === self::STATUS_PENDING && trim((string) ($this->student_notes ?? '')) === '') {
            return ['label' => self::STATUSES[self::STATUS_SCHEDULED], 'type' => 'blue'];
        }

        return match ($this->status) {
            self::STATUS_SCHEDULED => ['label' => self::STATUSES[self::STATUS_SCHEDULED], 'type' => 'blue'],
            self::STATUS_APPROVED => ['label' => self::STATUSES[self::STATUS_APPROVED], 'type' => 'emerald'],
            self::STATUS_REVISION => ['label' => self::STATUSES[self::STATUS_REVISION], 'type' => 'rose'],
            default => ['label' => self::STATUSES[self::STATUS_PENDING], 'type' => 'amber'],
        };
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst(str_replace('_', ' ', (string) $this->category));
    }
}

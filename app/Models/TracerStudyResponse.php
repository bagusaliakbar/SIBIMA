<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TracerStudyResponse extends Model
{
    use HasFactory;

    public const F8_OPTIONS = [
        1 => 'Bekerja (Full Time / Part Time)',
        2 => 'Belum Memungkinkan Bekerja',
        3 => 'Wiraswasta',
        4 => 'Melanjutkan Pendidikan',
        5 => 'Tidak Kerja Tetapi Sedang Mencari Kerja',
    ];

    public const F1101_OPTIONS = [
        1 => 'Instansi Pemerintah',
        2 => 'Organisasi Non-Profit / LSM',
        3 => 'Perusahaan Swasta',
        4 => 'Wiraswasta / Perusahaan Sendiri',
        5 => 'BUMN / BUMD',
        6 => 'Institusi / Organisasi Multilateral',
        7 => 'Lainnya',
    ];

    public const F14_OPTIONS = [
        1 => 'Sangat Erat',
        2 => 'Erat',
        3 => 'Cukup Erat',
        4 => 'Kurang Erat',
        5 => 'Tidak Sama Sekali',
    ];

    public const F15_OPTIONS = [
        1 => 'Setingkat Lebih Tinggi',
        2 => 'Tingkat yang Sama',
        3 => 'Setingkat Lebih Rendah',
        4 => 'Tidak Perlu Pendidikan Tinggi',
    ];

    public const COMPETENCY_KEYS = [
        'etika' => 'Etika & Integritas',
        'keahlian' => 'Keahlian Bidang Ilmu',
        'bahasa_inggris' => 'Bahasa Inggris',
        'teknologi_informasi' => 'Penggunaan Teknologi Informasi',
        'komunikasi' => 'Komunikasi',
        'kerja_sama' => 'Kerja Sama Tim',
        'pengembangan_diri' => 'Pengembangan Diri',
    ];

    protected $fillable = [
        'alumni_profile_id',
        'user_id',
        'academic_period_id',
        'survey_year',
        'nim',
        'name',
        'study_program',
        'graduation_year',
        'email',
        'phone_number',
        'f8',
        'f502',
        'f505',
        'f5a1',
        'f5a2',
        'f1101',
        'company_name',
        'job_title',
        'f14',
        'f15',
        'competencies',
        'suggestions',
        'status',
        'source',
        'verified_by',
        'verified_at',
    ];

    protected $casts = [
        'survey_year' => 'integer',
        'graduation_year' => 'integer',
        'f8' => 'integer',
        'f502' => 'integer',
        'f505' => 'integer',
        'f1101' => 'integer',
        'f14' => 'integer',
        'f15' => 'integer',
        'competencies' => 'array',
        'verified_at' => 'datetime',
    ];

    public function alumniProfile(): BelongsTo
    {
        return $this->belongsTo(AlumniProfile::class, 'alumni_profile_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }

    public function f8Label(): string
    {
        return self::F8_OPTIONS[$this->f8] ?? 'Lainnya';
    }

    public function f14Label(): string
    {
        return self::F14_OPTIONS[$this->f14] ?? '-';
    }

    public function f15Label(): string
    {
        return self::F15_OPTIONS[$this->f15] ?? '-';
    }

    public function f1101Label(): string
    {
        return self::F1101_OPTIONS[$this->f1101] ?? '-';
    }

    public function syncToAlumniProfile(?int $actorId = null): AlumniProfile
    {
        $employmentStatus = match ($this->f8) {
            1 => 'working',
            3 => 'entrepreneur',
            4 => 'further_study',
            5 => 'job_seeking',
            default => 'other',
        };

        $fieldRelevance = match ($this->f14) {
            1, 2 => 'tinggi',
            3 => 'sedang',
            4, 5 => 'rendah',
            default => null,
        };

        $linkedUserId = $this->user_id ?: User::where('identifier', $this->nim)->value('id');
        $profile = $this->alumniProfile
            ?: AlumniProfile::where('nim', $this->nim)
                ->when($linkedUserId, fn ($q) => $q->orWhere('user_id', $linkedUserId))
                ->first();

        $payload = array_filter([
            'user_id' => $linkedUserId,
            'nim' => $this->nim,
            'name' => $this->name,
            'study_program' => $this->study_program,
            'graduation_year' => $this->graduation_year,
            'email' => $this->email,
            'phone_number' => $this->phone_number,
            'current_city' => $this->f5a2,
            'employment_status' => $employmentStatus,
            'company_name' => $this->company_name,
            'job_title' => $this->job_title,
            'field_relevance' => $fieldRelevance,
            'waiting_period_months' => $this->f502,
            'last_updated_by' => $actorId ?? $this->user_id,
        ], fn ($v) => $v !== null && $v !== '');

        if ($profile) {
            $profile->update($payload);
        } else {
            $profile = AlumniProfile::create(array_merge([
                'source' => 'sync',
            ], $payload));
        }

        if ($this->alumni_profile_id !== $profile->id) {
            $this->update(['alumni_profile_id' => $profile->id]);
        }

        return $profile;
    }
}

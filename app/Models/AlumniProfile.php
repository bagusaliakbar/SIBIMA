<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AlumniProfile extends Model
{
    use HasFactory;

    public const EMPLOYMENT_STATUSES = [
        'working' => 'Bekerja',
        'entrepreneur' => 'Wirausaha',
        'further_study' => 'Studi Lanjut',
        'job_seeking' => 'Mencari Kerja',
        'other' => 'Belum Diisi / Lainnya',
    ];

    public const COMPANY_SCALES = [
        'lokal' => 'Lokal / Daerah',
        'nasional' => 'Nasional',
        'multinasional' => 'Multinasional / Internasional',
    ];

    public const FIELD_RELEVANCES = [
        'tinggi' => 'Tinggi (Sangat Sesuai)',
        'sedang' => 'Sedang (Cukup Sesuai)',
        'rendah' => 'Rendah (Tidak Sesuai)',
    ];

    protected $fillable = [
        'user_id',
        'nim',
        'name',
        'study_program',
        'entry_year',
        'graduation_year',
        'graduation_date',
        'gpa',
        'predicate',
        'thesis_title',
        'email',
        'phone_number',
        'current_city',
        'employment_status',
        'company_name',
        'job_title',
        'industry_sector',
        'company_scale',
        'field_relevance',
        'waiting_period_months',
        'linkedin_url',
        'portfolio_url',
        'is_public_contact',
        'source',
        'last_updated_by',
    ];

    protected $casts = [
        'entry_year' => 'integer',
        'graduation_year' => 'integer',
        'graduation_date' => 'date',
        'gpa' => 'float',
        'waiting_period_months' => 'integer',
        'is_public_contact' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'last_updated_by');
    }

    public function careers(): HasMany
    {
        return $this->hasMany(AlumniCareer::class, 'alumni_profile_id')
            ->orderByDesc('is_current')
            ->orderByDesc('start_year')
            ->orderByDesc('id');
    }

    public function statusLabel(): string
    {
        return self::EMPLOYMENT_STATUSES[$this->employment_status] ?? self::EMPLOYMENT_STATUSES['other'];
    }

    public function statusBadgeClass(): string
    {
        return match ($this->employment_status) {
            'working' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60',
            'entrepreneur' => 'bg-indigo-50 text-indigo-800 border-indigo-200 dark:bg-indigo-950/40 dark:text-indigo-300 dark:border-indigo-800/60',
            'further_study' => 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60',
            'job_seeking' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60',
            default => 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
        };
    }

    public function canViewContact(?User $viewer): bool
    {
        if ($this->is_public_contact) {
            return true;
        }

        if (! $viewer) {
            return false;
        }

        if (in_array($viewer->role, ['admin', 'kaprodi'], true)) {
            return true;
        }

        return $this->user_id !== null && (int) $viewer->id === (int) $this->user_id;
    }
}

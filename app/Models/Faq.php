<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Faq extends Model
{
    use HasFactory;

    protected $fillable = [
        'question',
        'answer',
        'category',
        'target_role',
        'order',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'order' => 'integer',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForRole($query, $role = null)
    {
        if (!$role) {
            return $query->whereIn('target_role', ['all', 'mahasiswa']);
        }

        if (in_array($role, ['admin', 'kaprodi'])) {
            return $query;
        }

        return $query->where(function ($q) use ($role) {
            $q->where('target_role', 'all')
              ->orWhere('target_role', $role);
        });
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('order', 'asc')->orderBy('id', 'asc');
    }

    public static function categories(): array
    {
        return [
            'perwalian' => [
                'name' => 'Perwalian Akademik',
                'color' => 'blue',
            ],
            'capstone' => [
                'name' => 'Capstone Project',
                'color' => 'orange',
            ],
            'mbkm' => [
                'name' => 'MBKM & Praktik Kerja',
                'color' => 'emerald',
            ],
            'bimbingan' => [
                'name' => 'Bimbingan & Logbook',
                'color' => 'orange',
            ],
            'seminar' => [
                'name' => 'Seminar Proposal (UP)',
                'color' => 'emerald',
            ],
            'sidang' => [
                'name' => 'Sidang Akhir & Nilai',
                'color' => 'indigo',
            ],
            'revisi' => [
                'name' => 'Revisi & Berkas',
                'color' => 'amber',
            ],
            'alumni' => [
                'name' => 'Alumni & Tracer Study',
                'color' => 'indigo',
            ],
            'teknis' => [
                'name' => 'Akun & Teknis',
                'color' => 'blue',
            ],
            'umum' => [
                'name' => 'Umum',
                'color' => 'slate',
            ],
        ];
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::categories()[$this->category]['name'] ?? ucfirst($this->category);
    }

    /**
     * Safely format FAQ answer with basic markdown (**bold**, `code`) after HTML escaping.
     */
    public function getFormattedAnswerAttribute(): string
    {
        $escaped = e((string) $this->answer);
        $formatted = preg_replace(
            '/\*\*(.+?)\*\*/s',
            '<strong class="font-semibold text-slate-800 dark:text-slate-100">$1</strong>',
            $escaped
        );
        $formatted = preg_replace(
            '/`([^`]+)`/',
            '<code class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-orange-700 dark:text-orange-300 font-mono text-[11px] border border-slate-200/80 dark:border-slate-700">$1</code>',
            $formatted
        );

        return nl2br($formatted);
    }
}

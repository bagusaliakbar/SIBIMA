<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class GuidanceDocument extends Model
{
    public const CATEGORIES = [
        'panduan_capstone' => 'Panduan Capstone',
        'panduan_skripsi' => 'Buku Panduan Skripsi',
        'panduan_mbkm' => 'Panduan MBKM',
        'format_template' => 'Template Dokumen',
        'pedoman_bimbingan' => 'Pedoman Bimbingan',
        'lainnya' => 'Berkas Pendukung',
    ];

    protected $fillable = [
        'title',
        'description',
        'category',
        'content_type',
        'markdown_content',
        'file_path',
        'original_name',
        'file_size',
        'file_extension',
        'download_count',
        'view_count',
        'is_active',
        'uploaded_by',
    ];

    protected $casts = [
        'file_size' => 'integer',
        'download_count' => 'integer',
        'view_count' => 'integer',
        'is_active' => 'boolean',
    ];

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getFormattedFileSizeAttribute(): string
    {
        $bytes = $this->file_size;
        if (!$bytes || $bytes <= 0) {
            return '—';
        }

        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }

        return round($bytes, 1) . ' ' . $units[$i];
    }

    public function hasMarkdown(): bool
    {
        return filled($this->markdown_content);
    }

    public function hasFile(): bool
    {
        return filled($this->file_path);
    }

    public function getCategoryLabelAttribute(): string
    {
        return match ($this->category) {
            'panduan_capstone' => 'Panduan Capstone',
            'panduan_skripsi' => 'Buku Panduan',
            'panduan_mbkm' => 'Panduan MBKM',
            'format_template' => 'Template Dokumen',
            'pedoman_bimbingan' => 'Pedoman Bimbingan',
            'lainnya' => 'Berkas Pendukung',
            default => 'Umum',
        };
    }

    public function getCategoryColorAttribute(): string
    {
        return match ($this->category) {
            'panduan_capstone' => 'orange',
            'panduan_skripsi' => 'indigo',
            'panduan_mbkm' => 'blue',
            'format_template' => 'emerald',
            'pedoman_bimbingan' => 'amber',
            'lainnya' => 'slate',
            default => 'slate',
        };
    }

    public function getIconTypeAttribute(): string
    {
        if ($this->hasMarkdown() && !$this->hasFile()) {
            return 'markdown';
        }

        $ext = strtolower($this->file_extension ?: pathinfo((string) $this->original_name, PATHINFO_EXTENSION));

        if (in_array($ext, ['pdf'])) {
            return 'pdf';
        } elseif (in_array($ext, ['doc', 'docx', 'odt', 'rtf'])) {
            return 'word';
        } elseif (in_array($ext, ['xls', 'xlsx', 'csv'])) {
            return 'excel';
        } elseif (in_array($ext, ['zip', 'rar', '7z', 'tar', 'gz'])) {
            return 'archive';
        }

        return $this->hasMarkdown() ? 'markdown' : 'file';
    }

    /**
     * Render stored Markdown safely with heading IDs and an extracted Table of Contents (H2/H3).
     *
     * @return array{html: string, toc: array<int, array{id: string, text: string, level: int}>}
     */
    public function renderMarkdown(): array
    {
        $raw = (string) ($this->markdown_content ?? '');
        if (trim($raw) === '') {
            return ['html' => '', 'toc' => []];
        }

        $html = Str::markdown($raw, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);

        $toc = [];
        $usedSlugs = [];

        $html = preg_replace_callback('/<(h[23])([^>]*)>(.*?)<\/\1>/is', function ($matches) use (&$toc, &$usedSlugs) {
            $tag = strtolower($matches[1]);
            $attrs = $matches[2];
            $inner = $matches[3];
            $plainText = trim(html_entity_decode(strip_tags($inner), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

            $baseSlug = Str::slug($plainText);
            if ($baseSlug === '') {
                $baseSlug = 'bagian';
            }

            $slug = $baseSlug;
            $counter = 2;
            while (isset($usedSlugs[$slug])) {
                $slug = "{$baseSlug}-{$counter}";
                $counter++;
            }
            $usedSlugs[$slug] = true;

            $toc[] = [
                'id' => $slug,
                'text' => $plainText,
                'level' => $tag === 'h2' ? 2 : 3,
            ];

            if (preg_match('/\bid\s*=/i', $attrs)) {
                return $matches[0];
            }

            return "<{$tag} id=\"{$slug}\"{$attrs}>{$inner}</{$tag}>";
        }, $html) ?? $html;

        return [
            'html' => $html,
            'toc' => $toc,
        ];
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeCategory($query, $category)
    {
        if (!empty($category) && $category !== 'all') {
            return $query->where('category', $category);
        }
        return $query;
    }

    public function scopeSearch($query, $search)
    {
        if (!empty($search)) {
            return $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('markdown_content', 'like', "%{$search}%")
                  ->orWhere('original_name', 'like', "%{$search}%");
            });
        }
        return $query;
    }
}

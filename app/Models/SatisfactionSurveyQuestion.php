<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class SatisfactionSurveyQuestion extends Model
{
    use HasFactory;

    public const DEFAULT_SCALE_OPTIONS = [
        ['score' => 4, 'label' => 'Sangat Puas'],
        ['score' => 3, 'label' => 'Puas'],
        ['score' => 2, 'label' => 'Cukup Puas'],
        ['score' => 1, 'label' => 'Kurang Puas'],
    ];

    public const EMPLOYER_SCALE_OPTIONS = [
        ['score' => 4, 'label' => 'Sangat Baik'],
        ['score' => 3, 'label' => 'Baik'],
        ['score' => 2, 'label' => 'Cukup'],
        ['score' => 1, 'label' => 'Kurang'],
    ];

    protected $fillable = [
        'category',
        'section_title',
        'question_key',
        'question_text',
        'scale_options',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'scale_options' => 'array',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    public function effectiveScaleOptions(): array
    {
        $options = $this->scale_options;
        if (! is_array($options) || count($options) === 0) {
            return $this->category === 'pengguna_lulusan_kompetensi'
                ? self::EMPLOYER_SCALE_OPTIONS
                : self::DEFAULT_SCALE_OPTIONS;
        }

        usort($options, fn (array $a, array $b) => ((int) ($b['score'] ?? 0)) <=> ((int) ($a['score'] ?? 0)));

        return $options;
    }

    public static function ensureSeededForCategory(string $category): void
    {
        if (self::where('category', $category)->exists()) {
            return;
        }

        $order = 1;
        if ($category === 'dosen') {
            foreach (SatisfactionSurvey::DOSEN_SECTIONS as $section) {
                foreach ($section['items'] as $key => $text) {
                    self::create([
                        'category' => 'dosen',
                        'section_title' => $section['title'],
                        'question_key' => $key,
                        'question_text' => $text,
                        'scale_options' => self::DEFAULT_SCALE_OPTIONS,
                        'sort_order' => $order++,
                        'is_active' => true,
                    ]);
                }
            }

            return;
        }

        if ($category === 'mahasiswa') {
            foreach (SatisfactionSurvey::MAHASISWA_ITEMS as $key => $text) {
                self::create([
                    'category' => 'mahasiswa',
                    'section_title' => 'LAYANAN KEMAHASISWAAN',
                    'question_key' => $key,
                    'question_text' => $text,
                    'scale_options' => self::DEFAULT_SCALE_OPTIONS,
                    'sort_order' => $order++,
                    'is_active' => true,
                ]);
            }

            return;
        }

        if ($category === 'mahasiswa_pendidikan') {
            foreach (SatisfactionSurvey::MAHASISWA_PENDIDIKAN_SECTIONS as $section) {
                foreach ($section['items'] as $key => $text) {
                    self::create([
                        'category' => 'mahasiswa_pendidikan',
                        'section_title' => $section['title'],
                        'question_key' => $key,
                        'question_text' => $text,
                        'scale_options' => self::DEFAULT_SCALE_OPTIONS,
                        'sort_order' => $order++,
                        'is_active' => true,
                    ]);
                }
            }

            return;
        }

        if ($category === 'tendik') {
            foreach (SatisfactionSurvey::TENDIK_SECTIONS as $section) {
                foreach ($section['items'] as $key => $text) {
                    self::create([
                        'category' => 'tendik',
                        'section_title' => $section['title'],
                        'question_key' => $key,
                        'question_text' => $text,
                        'scale_options' => self::DEFAULT_SCALE_OPTIONS,
                        'sort_order' => $order++,
                        'is_active' => true,
                    ]);
                }
            }

            return;
        }

        if ($category === 'pengguna_lulusan') {
            foreach (SatisfactionSurvey::PENGGUNA_LULUSAN_SECTIONS as $section) {
                foreach ($section['items'] as $key => $text) {
                    self::create([
                        'category' => 'pengguna_lulusan',
                        'section_title' => $section['title'],
                        'question_key' => $key,
                        'question_text' => $text,
                        'scale_options' => self::DEFAULT_SCALE_OPTIONS,
                        'sort_order' => $order++,
                        'is_active' => true,
                    ]);
                }
            }

            return;
        }

        if ($category === 'pengguna_lulusan_kompetensi') {
            foreach (SatisfactionSurvey::PENGGUNA_LULUSAN_KOMPETENSI_ITEMS as $key => $text) {
                self::create([
                    'category' => 'pengguna_lulusan_kompetensi',
                    'section_title' => 'PENILAIAN KOMPETENSI LULUSAN (MAHASISWA FAKULTAS ILMU KOMPUTER)',
                    'question_key' => $key,
                    'question_text' => $text,
                    'scale_options' => self::EMPLOYER_SCALE_OPTIONS,
                    'sort_order' => $order++,
                    'is_active' => true,
                ]);
            }

            return;
        }

        if ($category === 'mitra') {
            foreach (SatisfactionSurvey::MITRA_ITEMS as $key => $text) {
                self::create([
                    'category' => 'mitra',
                    'section_title' => 'SEGI INPUT, PROSES, DAN HASIL/MANFAAT YANG DIDAPATKAN',
                    'question_key' => $key,
                    'question_text' => $text,
                    'scale_options' => self::DEFAULT_SCALE_OPTIONS,
                    'sort_order' => $order++,
                    'is_active' => true,
                ]);
            }

            return;
        }

        if ($category === 'alumni') {
            foreach (SatisfactionSurvey::ASPECTS as $key => $text) {
                self::create([
                    'category' => 'alumni',
                    'section_title' => 'KUALITAS LAYANAN MANAJEMEN FAKULTAS',
                    'question_key' => $key,
                    'question_text' => $text,
                    'scale_options' => self::DEFAULT_SCALE_OPTIONS,
                    'sort_order' => $order++,
                    'is_active' => true,
                ]);
            }

            foreach (SatisfactionSurvey::ALUMNI_ITEMS as $key => $text) {
                self::create([
                    'category' => 'alumni',
                    'section_title' => 'SEGI INPUT, PROSES, DAN HASIL/MANFAAT YANG DIDAPATKAN',
                    'question_key' => $key,
                    'question_text' => $text,
                    'scale_options' => self::DEFAULT_SCALE_OPTIONS,
                    'sort_order' => $order++,
                    'is_active' => true,
                ]);
            }

            return;
        }

        if (array_key_exists($category, SatisfactionSurvey::CATEGORIES)) {
            foreach (SatisfactionSurvey::ASPECTS as $key => $text) {
                self::create([
                    'category' => $category,
                    'section_title' => 'KUALITAS LAYANAN MANAJEMEN FAKULTAS',
                    'question_key' => $key,
                    'question_text' => $text,
                    'scale_options' => self::DEFAULT_SCALE_OPTIONS,
                    'sort_order' => $order++,
                    'is_active' => true,
                ]);
            }
        }
    }

    public static function groupedActiveForCategory(string $category): Collection
    {
        self::ensureSeededForCategory($category);

        return self::query()
            ->where('category', $category)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->groupBy('section_title');
    }
}

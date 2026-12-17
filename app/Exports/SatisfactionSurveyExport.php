<?php

namespace App\Exports;

use App\Models\SatisfactionSurvey;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;

class SatisfactionSurveyExport implements WithMultipleSheets
{
    public function __construct(
        private string $category,
        private Collection $rows,
        private Collection $questions
    ) {}

    public function sheets(): array
    {
        $questionKeys = $this->questions->pluck('question_key')->values()->all();
        $isEmployerCompetency = $this->category === 'pengguna_lulusan_kompetensi';

        if ($isEmployerCompetency) {
            $headings = array_merge(
                ['nama_responden', 'jabatan', 'perusahaan', 'sektor', 'email', 'no_hp', 'nama_alumni', 'nim_alumni', 'prodi', 'tahun_lulus'],
                $questionKeys,
                ['rata_rata', 'saran_masukan', 'waktu_isi']
            );
        } else {
            $headings = array_merge(
                ['tahun_survei', 'nama_responden', 'identifier', 'fakultas', 'unit_instansi'],
                $questionKeys,
                ['rata_rata', 'saran_masukan', 'waktu_isi']
            );
        }

        $dataRows = $this->rows->map(function ($row) use ($questionKeys, $isEmployerCompetency) {
            $answers = is_array($row->answers) ? $row->answers : [];

            if ($isEmployerCompetency) {
                $scores = [];
                foreach ($questionKeys as $qKey) {
                    $val = $answers[$qKey] ?? ($row->{$qKey} ?? null);
                    $scores[] = $val !== null ? (int) $val : '';
                }

                return array_merge(
                    [
                        $row->respondent_name,
                        $row->respondent_position,
                        $row->company_name,
                        $row->company_sector,
                        $row->respondent_email,
                        $row->respondent_phone,
                        $row->alumni_name,
                        $row->alumni_nim,
                        $row->study_program,
                        $row->graduation_year,
                    ],
                    $scores,
                    [
                        $row->averageScore(),
                        $row->feedback,
                        $row->submitted_at?->format('Y-m-d H:i:s'),
                    ]
                );
            }

            $scores = [];
            foreach ($questionKeys as $qKey) {
                $val = $answers[$qKey] ?? null;
                $scores[] = $val !== null ? (int) $val : '';
            }

            return array_merge(
                [
                    $row->survey_year,
                    $row->respondent_name,
                    $row->respondent_identifier,
                    $row->faculty,
                    $row->respondent_unit,
                ],
                $scores,
                [
                    $row->averageScore(),
                    $row->feedback,
                    $row->submitted_at?->format('Y-m-d H:i:s'),
                ]
            );
        })->values()->all();

        $guideRows = $this->questions->map(function ($q) {
            $scale = method_exists($q, 'effectiveScaleOptions') ? $q->effectiveScaleOptions() : [];
            $scaleText = collect($scale)->map(function ($lbl, $num) {
                $labelText = is_array($lbl) ? ($lbl['label'] ?? (string) $num) : (string) $lbl;

                return "{$num}={$labelText}";
            })->implode(', ');

            return [
                $q->question_key,
                $q->section_title ?: '-',
                $q->question_text,
                $scaleText ?: '1..4',
            ];
        })->values()->all();

        $categoryTitle = SatisfactionSurvey::CATEGORIES[$this->category]['short_label'] ?? $this->category;

        return [
            new class('Data Responden', $headings, $dataRows) implements FromArray, WithHeadings, WithTitle, ShouldAutoSize {
                public function __construct(private string $t, private array $h, private array $r) {}
                public function array(): array { return $this->r; }
                public function headings(): array { return $this->h; }
                public function title(): string { return $this->t; }
            },
            new class('Keterangan Pertanyaan', ['kode_kolom', 'bagian', 'pertanyaan', 'skala_valid'], $guideRows) implements FromArray, WithHeadings, WithTitle, ShouldAutoSize {
                public function __construct(private string $t, private array $h, private array $r) {}
                public function array(): array { return $this->r; }
                public function headings(): array { return $this->h; }
                public function title(): string { return $this->t; }
            },
        ];
    }
}

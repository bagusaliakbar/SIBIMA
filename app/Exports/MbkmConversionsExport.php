<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class MbkmConversionsExport implements FromCollection, ShouldAutoSize, WithHeadings, WithStyles
{
    public function __construct(private readonly Collection $rows)
    {
    }

    public function headings(): array
    {
        return [
            'No',
            'Periode Akademik',
            'NPM',
            'Nama Mahasiswa',
            'Program BKP',
            'Instansi / Mitra',
            'Kode MK',
            'Nama Mata Kuliah',
            'SKS',
            'Nilai P1',
            'Nilai P2 / Mitra',
            'Nilai Akhir MK',
            'Nilai Huruf',
            'Status MBKM',
        ];
    }

    public function collection(): Collection
    {
        return $this->rows->values()->map(function ($conv, int $idx) {
            $reg = $conv->registration;
            $student = $reg?->student;

            return [
                $idx + 1,
                $reg?->academicPeriod?->name ?? '-',
                $student?->identifier ?? '-',
                $student?->name ?? '-',
                $reg?->program_label ?? '-',
                $reg?->partner?->name ?? $reg?->partner_name ?? '-',
                $conv->course_code ?? '-',
                $conv->course_name ?? '-',
                (int) $conv->sks,
                $conv->supervisor_score !== null ? number_format((float) $conv->supervisor_score, 1, '.', '') : '-',
                $conv->mitra_score !== null ? number_format((float) $conv->mitra_score, 1, '.', '') : '-',
                $conv->final_score !== null ? number_format((float) $conv->final_score, 1, '.', '') : '-',
                $conv->letter_grade ?: '-',
                $reg?->status_badge['label'] ?? ($reg?->status ?? '-'),
            ];
        });
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}

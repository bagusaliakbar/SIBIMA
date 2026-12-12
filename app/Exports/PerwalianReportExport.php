<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PerwalianReportExport implements FromCollection, ShouldAutoSize, WithHeadings, WithStyles
{
    public function __construct(
        private readonly Collection $rows
    ) {}

    public function collection(): Collection
    {
        return $this->rows->values()->map(fn (array $row, int $index) => [
            $index + 1,
            $row['nim'],
            $row['name'],
            $row['entry_year'],
            $row['advisor_name'],
            $row['advising_status'],
            $row['krs_status'],
            $row['krs_sks'],
            $row['ips'],
            $row['ipk'],
            $row['ews_notes'],
        ]);
    }

    public function headings(): array
    {
        return [
            'No',
            'NPM',
            'Nama Mahasiswa',
            'Angkatan',
            'Dosen PA',
            'Status Perwalian',
            'Status KRS Feeder',
            'SKS KRS',
            'IPS',
            'IPK',
            'Indikator Risiko (EWS)',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'EA580C'],
                ],
            ],
        ];
    }
}

<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class ExecutiveAccreditationExport implements FromArray, WithHeadings, WithTitle, ShouldAutoSize
{
    public function __construct(protected Collection $cohortTable)
    {
    }

    public function array(): array
    {
        return $this->cohortTable->map(fn (array $row) => [
            $row['entry_year'],
            $row['total_students'],
            $row['advising_done'],
            $row['mbkm_count'],
            $row['thesis_active'],
            $row['graduated_count'],
            $row['graduation_rate'] . '%',
            number_format((float) $row['avg_ipk'], 2),
        ])->all();
    }

    public function headings(): array
    {
        return [
            'Angkatan',
            'Total Mahasiswa',
            'Sudah Perwalian',
            'Partisipasi MBKM',
            'Skripsi Aktif',
            'Lulus / Yudisium',
            'Persentase Lulus',
            'Rata-rata IPK',
        ];
    }

    public function title(): string
    {
        return 'Rekap AMI & LKPS';
    }
}

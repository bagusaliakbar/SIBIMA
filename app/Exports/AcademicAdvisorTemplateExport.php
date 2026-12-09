<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class AcademicAdvisorTemplateExport implements FromArray, WithHeadings, ShouldAutoSize
{
    public function headings(): array
    {
        return [
            'npm',
            'nidn_atau_nama_dosen_pa',
        ];
    }

    public function array(): array
    {
        return [
            [
                '2210550001',
                '0415089001',
            ],
            [
                '2210550002',
                'Bagus Ali Akbar, S.SI., M.Kom',
            ],
        ];
    }
}

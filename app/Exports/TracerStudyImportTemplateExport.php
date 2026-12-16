<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class TracerStudyImportTemplateExport implements FromArray, WithHeadings, ShouldAutoSize
{
    public function headings(): array
    {
        return [
            'tahun_survei',
            'nimhsmsmh',
            'nmmhsmsmh',
            'prodi',
            'tahun_lulus',
            'emailmsmh',
            'telpomsmh',
            'f8',
            'f502',
            'f505',
            'f5a1',
            'f5a2',
            'f1101',
            'perusahaan',
            'jabatan',
            'f14',
            'f15',
        ];
    }

    public function array(): array
    {
        return [
            [
                date('Y'),
                'D1A200001',
                'Raka Pratama',
                'Sistem Informasi',
                '2024',
                'raka.pratama@example.com',
                '081234567890',
                '1',
                '2',
                '6500000',
                'Jawa Barat',
                'Bandung',
                '3',
                'PT Nusantara Digital',
                'Software Engineer',
                '1',
                '2',
            ],
            [
                date('Y'),
                'D1A200002',
                'Siti Nurhaliza',
                'Teknik Informatika',
                '2024',
                'siti.nurhaliza@example.com',
                '082198765432',
                '3',
                '1',
                '8000000',
                'Jawa Barat',
                'Subang',
                '4',
                'Studio Kreasi Subang',
                'Founder',
                '1',
                '2',
            ],
        ];
    }
}

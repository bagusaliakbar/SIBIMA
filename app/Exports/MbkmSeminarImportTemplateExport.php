<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class MbkmSeminarImportTemplateExport implements FromArray, ShouldAutoSize, WithHeadings
{
    public function headings(): array
    {
        return [
            'npm',
            'nama_mahasiswa',
            'tahap',
            'tanggal_seminar',
            'jam_mulai',
            'jam_selesai',
            'metode',
            'ruang_atau_link',
            'penguji',
        ];
    }

    public function array(): array
    {
        return [
            [
                'D1A230001',
                'Contoh Mahasiswa Satu',
                'uts',
                '2026-10-25',
                '09:00',
                '10:00',
                'luring',
                'Lab Komputer 1',
                'Bagus Ali Akbar',
            ],
            [
                'D1A230002',
                'Contoh Mahasiswa Dua',
                'uas',
                '2027-01-10',
                '13:00',
                '14:00',
                'daring',
                'https://meet.google.com/contoh-link',
                '',
            ],
        ];
    }
}

<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class MbkmLogbookTemplateExport implements FromArray, ShouldAutoSize, WithHeadings
{
    public function headings(): array
    {
        return [
            'tanggal',
            'jam_mulai',
            'jam_selesai',
            'durasi_jam',
            'minggu_ke',
            'penjelasan_kegiatan',
            'link_gdrive',
        ];
    }

    public function array(): array
    {
        return [
            [
                '2026-09-01',
                '08:00',
                '16:00',
                '8',
                '1',
                'Orientasi lingkungan kerja mitra dan pengenalan arsitektur sistem.',
                'https://drive.google.com/file/d/contoh1/view',
            ],
            [
                '2026-09-02',
                '08:00',
                '16:30',
                '8.5',
                '1',
                'Setup repository proyek, database lokal, dan pembuatan modul autentikasi.',
                '',
            ],
        ];
    }
}

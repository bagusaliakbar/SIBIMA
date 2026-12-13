<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class MbkmImportTemplateExport implements FromArray, ShouldAutoSize, WithHeadings
{
    public function headings(): array
    {
        return [
            'npm',
            'program_bkp',
            'judul_kegiatan',
            'nama_mitra',
            'lokasi_mitra',
            'pembimbing_lapangan',
            'kontak_pembimbing_lapangan',
            'tanggal_mulai',
            'tanggal_selesai',
            'pembimbing_1',
            'pembimbing_2',
            'status',
            'link_berkas',
        ];
    }

    public function array(): array
    {
        return [
            [
                'D1A230001',
                'Magang / Praktik Kerja',
                'Fullstack Web Developer Intern',
                'PT Subang Teknologi Nusantara',
                'Kab. Subang',
                'Budi Santoso',
                '081234567890',
                '2026-09-01',
                '2026-12-31',
                'Bagus Ali Akbar',
                '',
                'approved',
                'https://drive.google.com/drive/folders/contoh',
            ],
            [
                'D1A230002',
                'wirausaha',
                'Digital Marketing Agency Kampus',
                'CV Kreatif Subang',
                'Subang',
                'Siti Aminah',
                '081298765432',
                '2026-09-01',
                '2026-12-31',
                '',
                '',
                'approved',
                '',
            ],
        ];
    }
}

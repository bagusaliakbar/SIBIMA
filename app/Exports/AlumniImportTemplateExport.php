<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class AlumniImportTemplateExport implements FromArray, WithHeadings, ShouldAutoSize
{
    public function headings(): array
    {
        return [
            'nim',
            'nama',
            'program_studi',
            'angkatan',
            'tahun_lulus',
            'ipk',
            'predikat',
            'judul_skripsi',
            'email',
            'no_hp',
            'kota',
            'status_kerja',
            'perusahaan',
            'jabatan',
            'sektor_industri',
            'skala_perusahaan',
            'kesesuaian_bidang',
            'masa_tunggu_bulan',
            'linkedin_url',
        ];
    }

    public function array(): array
    {
        return [
            [
                'D1A200001',
                'Raka Pratama',
                'Sistem Informasi',
                '2020',
                '2024',
                '3.78',
                'Dengan Pujian (Cumlaude)',
                'Sistem Pendukung Keputusan Evaluasi Kinerja Karyawan Berbasis Web',
                'raka.pratama@example.com',
                '081234567890',
                'Bandung',
                'working',
                'PT Nusantara Digital',
                'Software Engineer',
                'Teknologi Informasi',
                'nasional',
                'tinggi',
                '2',
                'https://linkedin.com/in/rakapratama',
            ],
            [
                'D1A200002',
                'Siti Nurhaliza',
                'Teknik Informatika',
                '2020',
                '2024',
                '3.65',
                'Sangat Memuaskan',
                'Implementasi Machine Learning untuk Deteksi Penyakit Tanaman Padi',
                'siti.nurhaliza@example.com',
                '082198765432',
                'Subang',
                'entrepreneur',
                'Studio Kreasi Subang',
                'Founder & UI/UX Designer',
                'Kreatif & Digital Agency',
                'lokal',
                'tinggi',
                '1',
                '',
            ],
        ];
    }
}

<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;

class TracerStudyImportTemplateExport implements WithMultipleSheets
{
    public const FULL_HEADINGS = [
        'tahun_survei', 'periode_ta', 'nimhsmsmh', 'nik', 'nmmhsmsmh', 'prodi', 'tahun_lulus', 'emailmsmh', 'telpomsmh', 'npwp',
        'f8', 'f504', 'f502', 'f505', 'f5a1', 'f5a2', 'f1101', 'f1102', 'f5b', 'jabatan', 'f5c', 'f5d',
        'f18a', 'f18b', 'f18c', 'f18d', 'f1201', 'f1202', 'f14', 'f15',
        'f1761', 'f1762', 'f1763', 'f1764', 'f1765', 'f1766', 'f1767', 'f1768',
        'f1769', 'f1770', 'f1771', 'f1772', 'f1773', 'f1774',
        'f21', 'f22', 'f23', 'f24', 'f25', 'f26', 'f27',
        'f301', 'f302', 'f303',
        'f401', 'f402', 'f403', 'f404', 'f405', 'f406', 'f407', 'f408',
        'f409', 'f410', 'f411', 'f412', 'f413', 'f414', 'f415', 'f416',
        'f6', 'f7', 'f7a',
        'f901', 'f902', 'f903', 'f904', 'f905', 'f906',
        'f1001', 'f1002',
        'f1601', 'f1602', 'f1603', 'f1604', 'f1605', 'f1606', 'f1607',
        'f1608', 'f1609', 'f1610', 'f1611', 'f1612', 'f1613', 'f1614',
        'saran',
    ];

    public function sheets(): array
    {
        $year = date('Y');
        $sampleRows = [
            [
                $year, '2025-2026', 'D1A180001', '3213010101990001', 'Raka Pratama (Alumni 2019)', 'Sistem Informasi', '2019',
                'raka.pratama@example.com', '081234567890', '123456789012345',
                '1', '1', '2', '6500000', 'Jawa Barat', 'Bandung', '3', '', 'PT Nusantara Digital', 'Software Engineer', '', '2',
                '', '', '', '', '1', '', '1', '2',
                '5', '5', '4', '5', '4', '4', '5', '5', '4', '5', '5', '5', '4', '5',
                '1', '2', '2', '1', '1', '2', '2',
                '1', '2', '',
                '', '', '', '1', '', '', '', '', '', '1', '', '', '1', '', '', '',
                '8', '3', '2',
                '', '1', '', '', '', '',
                '1', '',
                '1', '', '', '', '', '', '', '', '', '', '', '', '', '',
                'Perbanyak praktik cloud computing dan proyek kolaborasi industri.',
            ],
            [
                $year, '2025-2026', 'D1A190002', '3213010202000002', 'Siti Nurhaliza', 'Sistem Informasi', '2023',
                'siti.nurhaliza@example.com', '082198765432', '',
                '3', '1', '1', '8000000', 'Jawa Barat', 'Subang', '4', '', 'Studio Kreasi Subang', 'Founder', '1', '1',
                '', '', '', '', '3', '', '1', '2',
                '5', '5', '5', '5', '4', '4', '5', '5', '5', '5', '5', '5', '5', '5',
                '2', '2', '3', '1', '1', '2', '1',
                '3', '', '',
                '', '', '', '', '', '', '', '', '', '', '', '1', '', '', '', '',
                '0', '0', '0',
                '', '', '', '', '', '',
                '1', '',
                '1', '', '', '', '', '', '', '', '', '', '', '', '', '',
                'Tambahkan inkubator bisnis mahasiswa.',
            ],
        ];

        $guideRows = [
            ['tahun_survei', 'Tahun pelaksanaan survei (misal: 2026)'],
            ['periode_ta', 'Periode / Tahun Akademik (misal: 2025-2026)'],
            ['nimhsmsmh', 'NIM Mahasiswa (Wajib)'],
            ['nik', 'Nomor Induk Kependudukan 16 digit (Opsional)'],
            ['nmmhsmsmh', 'Nama Lengkap Alumni (Wajib)'],
            ['prodi', 'Nama Program Studi (misal: Sistem Informasi)'],
            ['tahun_lulus', 'Tahun Lulus / Keluar (misal: 2019, 2023)'],
            ['f8', 'Status Saat Ini: 1=Bekerja, 2=Belum Memungkinkan Bekerja, 3=Wiraswasta, 4=Melanjutkan Pendidikan, 5=Mencari Kerja'],
            ['f504', 'Kerja <= 6 bulan / sebelum lulus: 1=Ya, 2=Tidak'],
            ['f502', 'Waktu tunggu mendapat kerja / memulai wiraswasta (dalam bulan)'],
            ['f505', 'Rata-rata pendapatan per bulan take home pay (angka tanpa titik)'],
            ['f1101', 'Jenis Perusahaan: 1=Pemerintah, 2=Non-Profit, 3=Swasta, 4=Wiraswasta, 5=BUMN/BUMD, 6=Multilateral, 7=Lainnya'],
            ['f5b / jabatan', 'Nama Perusahaan / Usaha dan Jabatan saat ini'],
            ['f5c', 'Posisi Wiraswasta (jika f8=3): 1=Founder, 2=Co-Founder, 3=Staff, 4=Freelance'],
            ['f5d', 'Tingkat Tempat Kerja: 1=Lokal/Wilayah, 2=Nasional, 3=Multinasional/Internasional'],
            ['f18a..f18d', 'Studi Lanjut (jika f8=4): f18a (1=Biaya Sendiri, 2=Beasiswa), f18b (PT), f18c (Prodi), f18d (YYYY-MM-DD)'],
            ['f1201 / f1202', 'Sumber Biaya Kuliah: 1=Sendiri/Keluarga, 2=ADik, 3=BIDIKMISI/KIP, 4=PPA, 5=AFIRMASI, 6=Swasta, 7=Lainnya'],
            ['f14 / f15', 'F14 (1=Sangat Erat .. 5=Tidak Sama Sekali), F15 (1=Lebih Tinggi, 2=Sama, 3=Lebih Rendah, 4=Tidak Perlu PT)'],
            ['f1761..f1774', 'Kompetensi Skala 1..5 (ganjil=Saat Lulus, genap=Kebutuhan Dunia Kerja)'],
            ['f21..f27', 'Metode Pembelajaran: 1=Sangat Besar, 2=Besar, 3=Cukup Besar, 4=Kurang, 5=Tidak Sama Sekali'],
            ['f301..f303', 'Mulai Cari Kerja: 1=Sebelum lulus (isi f302 bln), 2=Sesudah lulus (isi f303 bln), 3=Tidak mencari'],
            ['f401..f416', 'Cara Mencari Kerja: isi 1 jika dipilih (f416 teks jika f415=1)'],
            ['f6 / f7 / f7a', 'Jumlah perusahaan dilamar (f6), merespons (f7), undangan wawancara (f7a)'],
            ['f901..f906', 'Situasi Saat Ini: isi 1 jika dipilih (f906 teks jika f905=1)'],
            ['f1001 / f1002', 'Aktif 4 minggu terakhir: 1=Tidak, 2=Menunggu hasil, 3=Mulai <2 mgg, 4=Belum pasti, 5=Lainnya'],
            ['f1601..f1614', 'Alasan pekerjaan tidak sesuai pendidikan: isi 1 jika dipilih (f1614 teks jika f1613=1)'],
        ];

        return [
            new class('Template Tracer Study', self::FULL_HEADINGS, $sampleRows) implements FromArray, WithHeadings, WithTitle, ShouldAutoSize {
                public function __construct(private string $t, private array $h, private array $r) {}
                public function array(): array { return $this->r; }
                public function headings(): array { return $this->h; }
                public function title(): string { return $this->t; }
            },
            new class('Panduan Kode F', ['Kode Kolom', 'Keterangan & Nilai Valid'], $guideRows) implements FromArray, WithHeadings, WithTitle, ShouldAutoSize {
                public function __construct(private string $t, private array $h, private array $r) {}
                public function array(): array { return $this->r; }
                public function headings(): array { return $this->h; }
                public function title(): string { return $this->t; }
            },
        ];
    }
}

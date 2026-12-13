<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class MbkmReportExport implements FromCollection, ShouldAutoSize, WithHeadings
{
    public function __construct(private readonly Collection $rows)
    {
    }

    public function headings(): array
    {
        return [
            'NPM',
            'Nama Mahasiswa',
            'Program Studi',
            'Angkatan',
            'Periode Akademik',
            'Program BKP',
            'Instansi / Mitra',
            'Lokasi',
            'Judul / Posisi Kegiatan',
            'Tanggal Mulai',
            'Tanggal Selesai',
            'Pembimbing 1 (Dosen Prodi)',
            'Pembimbing 2 (Dosen/Mitra)',
            'Jumlah Logbook',
            'Nilai Pembimbing 1',
            'Nilai Pembimbing 2',
            'Nilai Akhir',
            'Huruf Mutu',
            'Total SKS Konversi',
            'Status',
        ];
    }

    public function collection(): Collection
    {
        return $this->rows->map(fn (array $row) => [
            $row['npm'],
            $row['name'],
            $row['study_program'],
            $row['entry_year'],
            $row['period'],
            $row['program'],
            $row['partner_name'],
            $row['partner_location'],
            $row['activity_title'],
            $row['start_date'],
            $row['end_date'],
            $row['supervisor'],
            $row['supervisor2'],
            $row['logbooks_count'],
            $row['supervisor_score'],
            $row['mitra_score'],
            $row['final_score'],
            $row['final_grade'],
            $row['total_sks'],
            $row['status'],
        ]);
    }
}

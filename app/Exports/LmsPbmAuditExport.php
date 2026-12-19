<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class LmsPbmAuditExport implements FromCollection, WithHeadings, WithTitle
{
    public function __construct(protected Collection $audits)
    {
    }

    public function title(): string
    {
        return 'Audit PBM LMS';
    }

    public function headings(): array
    {
        return [
            'No',
            'Kode Kelas',
            'Mata Kuliah',
            'Dosen Pengampu',
            'Akses Terakhir Dosen',
            'Jumlah Mahasiswa',
            'Mhs Aktif (<14 hr)',
            'Mhs Pasif (>=14 hr)',
            'Pertemuan Terisi',
            'Total Pertemuan',
            'Materi',
            'Tugas',
            'Kuis',
            'Forum',
            'Skor Kelengkapan (%)',
            'Status AMI',
        ];
    }

    public function collection(): Collection
    {
        return $this->audits->values()->map(function ($audit, $idx) {
            $teachers = collect($audit->teachers ?? [])->pluck('fullname')->filter()->implode(', ');

            return [
                $idx + 1,
                $audit->shortname ?: '-',
                $audit->fullname,
                $teachers !== '' ? $teachers : '-',
                $audit->teacher_last_access_at ? $audit->teacher_last_access_at->format('Y-m-d H:i') : 'Belum pernah akses',
                $audit->student_count,
                $audit->active_student_count,
                $audit->passive_student_count,
                $audit->filled_section_count,
                $audit->section_count,
                $audit->resource_count,
                $audit->assignment_count,
                $audit->quiz_count,
                $audit->forum_count,
                $audit->completeness_score,
                $audit->status_label,
            ];
        });
    }
}

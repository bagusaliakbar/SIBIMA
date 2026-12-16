<?php

namespace App\Exports;

use App\Models\TracerStudyResponse;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class TracerStudyKemdiktiExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    public function __construct(private readonly Collection $responses)
    {
    }

    public function collection(): Collection
    {
        return $this->responses;
    }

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
            'status',
        ];
    }

    /**
     * @param TracerStudyResponse $row
     */
    public function map($row): array
    {
        return [
            $row->survey_year,
            $row->nim,
            $row->name,
            $row->study_program ?? '',
            $row->graduation_year ?? '',
            $row->email ?? '',
            $row->phone_number ?? '',
            $row->f8,
            $row->f502 ?? '',
            $row->f505 ?? '',
            $row->f5a1 ?? '',
            $row->f5a2 ?? '',
            $row->f1101 ?? '',
            $row->company_name ?? '',
            $row->job_title ?? '',
            $row->f14 ?? '',
            $row->f15 ?? '',
            $row->status,
        ];
    }
}

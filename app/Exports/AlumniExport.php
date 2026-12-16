<?php

namespace App\Exports;

use App\Models\AlumniProfile;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class AlumniExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    public function __construct(private readonly Collection $profiles)
    {
    }

    public function collection(): Collection
    {
        return $this->profiles;
    }

    public function headings(): array
    {
        return [
            'NIM',
            'Nama Lengkap',
            'Program Studi',
            'Angkatan',
            'Tahun Lulus',
            'IPK',
            'Predikat',
            'Status Karier',
            'Perusahaan / Instansi',
            'Jabatan / Posisi',
            'Sektor Industri',
            'Skala Perusahaan',
            'Kesesuaian Bidang',
            'Masa Tunggu (Bulan)',
            'Kota Domisili',
            'Email',
            'No. WhatsApp / HP',
            'LinkedIn',
        ];
    }

    /**
     * @param AlumniProfile $row
     */
    public function map($row): array
    {
        return [
            $row->nim,
            $row->name,
            $row->study_program ?? '-',
            $row->entry_year ?? '-',
            $row->graduation_year ?? '-',
            $row->gpa !== null ? number_format((float) $row->gpa, 2) : '-',
            $row->predicate ?? '-',
            $row->statusLabel(),
            $row->company_name ?? '-',
            $row->job_title ?? '-',
            $row->industry_sector ?? '-',
            AlumniProfile::COMPANY_SCALES[$row->company_scale] ?? ($row->company_scale ?? '-'),
            AlumniProfile::FIELD_RELEVANCES[$row->field_relevance] ?? ($row->field_relevance ?? '-'),
            $row->waiting_period_months !== null ? $row->waiting_period_months : '-',
            $row->current_city ?? '-',
            $row->email ?? '-',
            $row->phone_number ?? '-',
            $row->linkedin_url ?? '-',
        ];
    }
}

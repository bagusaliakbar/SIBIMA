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
        return array_merge(TracerStudyImportTemplateExport::FULL_HEADINGS, ['status', 'sumber']);
    }

    /**
     * @param TracerStudyResponse $row
     */
    public function map($row): array
    {
        $extra = is_array($row->extra_answers) ? $row->extra_answers : [];
        $comp = is_array($row->competencies) ? $row->competencies : [];

        return [
            $row->survey_year,
            $row->academic_year ?? '',
            $row->nim,
            $row->nik ?? '',
            $row->name,
            $row->study_program ?? '',
            $row->graduation_year ?? '',
            $row->email ?? '',
            $row->phone_number ?? '',
            $row->npwp ?? '',
            $row->f8,
            $extra['f504'] ?? '',
            $row->f502 ?? '',
            $row->f505 ?? '',
            $row->f5a1 ?? '',
            $row->f5a2 ?? '',
            $row->f1101 ?? '',
            $extra['f1102'] ?? '',
            $row->company_name ?? '',
            $row->job_title ?? '',
            $extra['f5c'] ?? '',
            $extra['f5d'] ?? '',
            $extra['f18a'] ?? '',
            $extra['f18b'] ?? '',
            $extra['f18c'] ?? '',
            $extra['f18d'] ?? '',
            $extra['f1201'] ?? '',
            $extra['f1202'] ?? '',
            $row->f14 ?? '',
            $row->f15 ?? '',
            $comp['etika'] ?? ($extra['f1761'] ?? ''),
            $extra['f1762'] ?? '',
            $comp['keahlian'] ?? ($extra['f1763'] ?? ''),
            $extra['f1764'] ?? '',
            $comp['bahasa_inggris'] ?? ($extra['f1765'] ?? ''),
            $extra['f1766'] ?? '',
            $comp['teknologi_informasi'] ?? ($extra['f1767'] ?? ''),
            $extra['f1768'] ?? '',
            $comp['komunikasi'] ?? ($extra['f1769'] ?? ''),
            $extra['f1770'] ?? '',
            $comp['kerja_sama'] ?? ($extra['f1771'] ?? ''),
            $extra['f1772'] ?? '',
            $comp['pengembangan_diri'] ?? ($extra['f1773'] ?? ''),
            $extra['f1774'] ?? '',
            $extra['f21'] ?? '',
            $extra['f22'] ?? '',
            $extra['f23'] ?? '',
            $extra['f24'] ?? '',
            $extra['f25'] ?? '',
            $extra['f26'] ?? '',
            $extra['f27'] ?? '',
            $extra['f301'] ?? '',
            $extra['f302'] ?? '',
            $extra['f303'] ?? '',
            $extra['f401'] ?? '',
            $extra['f402'] ?? '',
            $extra['f403'] ?? '',
            $extra['f404'] ?? '',
            $extra['f405'] ?? '',
            $extra['f406'] ?? '',
            $extra['f407'] ?? '',
            $extra['f408'] ?? '',
            $extra['f409'] ?? '',
            $extra['f410'] ?? '',
            $extra['f411'] ?? '',
            $extra['f412'] ?? '',
            $extra['f413'] ?? '',
            $extra['f414'] ?? '',
            $extra['f415'] ?? '',
            $extra['f416'] ?? '',
            $extra['f6'] ?? '',
            $extra['f7'] ?? '',
            $extra['f7a'] ?? '',
            $extra['f901'] ?? '',
            $extra['f902'] ?? '',
            $extra['f903'] ?? '',
            $extra['f904'] ?? '',
            $extra['f905'] ?? '',
            $extra['f906'] ?? '',
            $extra['f1001'] ?? '',
            $extra['f1002'] ?? '',
            $extra['f1601'] ?? '',
            $extra['f1602'] ?? '',
            $extra['f1603'] ?? '',
            $extra['f1604'] ?? '',
            $extra['f1605'] ?? '',
            $extra['f1606'] ?? '',
            $extra['f1607'] ?? '',
            $extra['f1608'] ?? '',
            $extra['f1609'] ?? '',
            $extra['f1610'] ?? '',
            $extra['f1611'] ?? '',
            $extra['f1612'] ?? '',
            $extra['f1613'] ?? '',
            $extra['f1614'] ?? '',
            $row->suggestions ?? '',
            $row->status,
            $row->source ?? 'web',
        ];
    }
}

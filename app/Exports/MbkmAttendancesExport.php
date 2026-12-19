<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class MbkmAttendancesExport implements FromCollection, ShouldAutoSize, WithHeadings, WithStyles
{
    public function __construct(private readonly Collection $rows)
    {
    }

    public function headings(): array
    {
        return [
            'No',
            'Tanggal',
            'NPM',
            'Nama Mahasiswa',
            'Program BKP',
            'Instansi / Mitra',
            'Status',
            'Jam Masuk / Mulai',
            'Jam Pulang / Selesai',
            'Durasi (Jam)',
            'Jarak (m)',
            'Status Verifikasi',
            'Lokasi / Catatan',
        ];
    }

    public function collection(): Collection
    {
        return $this->rows->values()->map(function ($att, int $idx) {
            $reg = $att->registration;
            $student = $att->student ?? $reg?->student;

            return [
                $idx + 1,
                $att->attendance_date?->format('Y-m-d') ?? '-',
                $student?->identifier ?? '-',
                $student?->name ?? '-',
                $reg?->program_label ?? '-',
                $reg?->partner?->name ?? $reg?->partner_name ?? '-',
                $att->status_badge['label'] ?? $att->status,
                $att->check_in_at?->format('H:i') ?? '-',
                $att->check_out_at?->format('H:i') ?? '-',
                $att->work_hours !== null ? number_format((float) $att->work_hours, 2, '.', '') : '-',
                $att->check_in_distance_m !== null ? (int) $att->check_in_distance_m : '-',
                $att->verification_badge['label'] ?? $att->verification_status,
                trim(($att->check_in_location_note ?? '') . ($att->notes ? ' — ' . $att->notes : '')) ?: '-',
            ];
        });
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}

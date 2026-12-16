<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;

class ExecutiveAccreditationExport implements WithMultipleSheets
{
    public function __construct(protected array $data)
    {
    }

    public function sheets(): array
    {
        $kpis = $this->data['kpis'] ?? [];
        $periodName = $this->data['selectedPeriod']?->name ?? 'Semua Periode';
        $cohortTable = $this->data['cohortTable'] ?? collect();
        $mbkmSummary = $this->data['mbkmSummary'] ?? collect();
        $tracerSummary = $this->data['tracerSummary'] ?? [];
        $satisfactionSummary = $this->data['satisfactionSummary'] ?? collect();

        $summaryRows = [
            ['Periode Akademik', $periodName, 'Filter aktif laporan LKPS / AMI'],
            ['Total Mahasiswa Aktif', (string) ($kpis['total_students'] ?? 0), 'Data Perwalian & Akademik'],
            ['Kepatuhan Perwalian', ($kpis['advising_done'] ?? 0) . ' (' . ($kpis['advising_rate'] ?? 0) . '%)', 'Mahasiswa sudah disetujui PA'],
            ['Rata-rata IPK', number_format((float) ($kpis['avg_ipk'] ?? 0), 2), 'Rekap snapshot akademik'],
            ['Partisipasi MBKM', (string) (($kpis['mbkm_active'] ?? 0) + ($kpis['mbkm_completed'] ?? 0)), 'Total konversi ' . ($kpis['mbkm_total_sks'] ?? 0) . ' SKS'],
            ['Tugas Akhir Aktif', (string) ($kpis['thesis_active'] ?? 0), 'Mahasiswa bimbingan skripsi aktif'],
            ['Lulus / Yudisium', ($kpis['thesis_graduated'] ?? 0) . ' (' . ($kpis['graduation_rate'] ?? 0) . '%)', 'Rata-rata masa studi ' . number_format((float) ($kpis['avg_study_years'] ?? 0), 2) . ' thn (Tepat waktu ' . ($kpis['on_time_rate'] ?? 0) . '%)'],
            ['Responden Tracer Study', (string) ($kpis['tracer_respondents'] ?? 0), 'Keterserapan IKU 1: ' . ($kpis['tracer_iku_rate'] ?? 0) . '% · Masa tunggu ' . ($kpis['tracer_avg_waiting'] ?? 0) . ' bln'],
            ['Indeks Kepuasan Stakeholder', number_format((float) ($kpis['satisfaction_avg_score'] ?? 0), 2) . ' / 4.00', 'Total ' . ($kpis['satisfaction_respondents'] ?? 0) . ' responden lintas 8 kategori'],
        ];

        $cohortRows = collect($cohortTable)->map(fn (array $row) => [
            $row['entry_year'],
            $row['total_students'],
            $row['advising_done'],
            $row['mbkm_count'],
            $row['thesis_active'],
            $row['graduated_count'],
            $row['graduation_rate'] . '%',
            number_format((float) $row['avg_ipk'], 2),
            ($row['avg_study_years'] ?? 0) > 0 ? number_format((float) $row['avg_study_years'], 2) . ' thn' : '-',
        ])->all();

        $mbkmRows = collect($mbkmSummary)->map(fn (array $row) => [
            $row['program_name'],
            $row['active_count'],
            $row['completed_count'],
            $row['active_count'] + $row['completed_count'],
            $row['total_sks'],
            $row['avg_score'] > 0 ? number_format((float) $row['avg_score'], 2) : '-',
        ])->all();

        $tracerRows = collect($tracerSummary['f8_breakdown'] ?? [])->map(fn (array $row) => [
            '[' . $row['code'] . '] ' . $row['label'],
            $row['count'],
            $row['percentage'] . '%',
        ])->all();
        $tracerRows[] = ['---', '---', '---'];
        $tracerRows[] = ['Keterserapan IKU 1 (F8: 1, 3, 4)', $tracerSummary['iku_absorbed'] ?? 0, ($tracerSummary['iku_absorption_rate'] ?? 0) . '%'];
        $tracerRows[] = ['Rata-rata Masa Tunggu (F502)', ($tracerSummary['avg_waiting_months'] ?? 0) . ' bulan', '<= 6 bln: ' . ($tracerSummary['under_six_months_rate'] ?? 0) . '%'];
        $tracerRows[] = ['Rata-rata Penghasilan (F505)', ($tracerSummary['avg_salary'] ?? 0) > 0 ? 'Rp ' . number_format((int) $tracerSummary['avg_salary'], 0, ',', '.') : '-', 'Relevansi F14: ' . ($tracerSummary['f14_relevant_rate'] ?? 0) . '%'];

        $satisfactionRows = collect($satisfactionSummary)->map(fn (array $row) => [
            $row['short_label'],
            $row['target_label'],
            $row['count'],
            $row['count'] > 0 ? number_format((float) $row['avg_score'], 2) : '-',
            $row['count'] > 0 ? $row['percentage'] . '%' : '-',
            $row['predicate'],
        ])->all();

        return [
            $this->makeSheet('1. Ringkasan LKPS', ['Indikator Kinerja Utama', 'Capaian', 'Keterangan'], $summaryRows),
            $this->makeSheet('2. Mahasiswa & Masa Studi', ['Angkatan', 'Total Mhs', 'Sudah Perwalian', 'Partisipasi MBKM', 'Skripsi Aktif', 'Lulus / Yudisium', '% Lulus', 'Rata-rata IPK', 'Rata-rata Masa Studi'], $cohortRows),
            $this->makeSheet('3. MBKM & Konversi SKS', ['Program MBKM', 'Aktif', 'Selesai', 'Total Peserta', 'Total SKS Konversi', 'Rata-rata Nilai'], $mbkmRows),
            $this->makeSheet('4. Tracer Study IKU 1', ['Kategori / Indikator', 'Jumlah / Nilai', 'Persentase / Keterangan'], $tracerRows),
            $this->makeSheet('5. Indeks Kepuasan', ['Kategori Survei', 'Responden Target', 'Jumlah Responden', 'Skor Rata-rata (Maks 4.00)', 'Capaian (%)', 'Predikat'], $satisfactionRows),
        ];
    }

    private function makeSheet(string $title, array $headings, array $rows): FromArray
    {
        return new class($title, $headings, $rows) implements FromArray, WithHeadings, WithTitle, ShouldAutoSize {
            public function __construct(
                private readonly string $sheetTitle,
                private readonly array $sheetHeadings,
                private readonly array $sheetRows
            ) {
            }

            public function array(): array
            {
                return $this->sheetRows;
            }

            public function headings(): array
            {
                return $this->sheetHeadings;
            }

            public function title(): string
            {
                return $this->sheetTitle;
            }
        };
    }
}

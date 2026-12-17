<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;

class SatisfactionSurveyTemplateExport implements WithMultipleSheets
{
    public function __construct(
        private string $category,
        private Collection $questions
    ) {}

    public function sheets(): array
    {
        $questionKeys = $this->questions->pluck('question_key')->values()->all();
        $isEmployerCompetency = $this->category === 'pengguna_lulusan_kompetensi';
        $sampleScores = array_fill(0, count($questionKeys), 4);

        if ($isEmployerCompetency) {
            $headings = array_merge(
                ['nama_responden', 'jabatan', 'perusahaan', 'sektor', 'email', 'no_hp', 'nama_alumni', 'nim_alumni', 'prodi', 'tahun_lulus'],
                $questionKeys,
                ['saran_masukan']
            );
            $sampleRows = [
                array_merge(
                    ['Budi Santoso', 'HR Manager', 'PT Nusantara Digital', 'Teknologi Informasi', 'hr@nusantara.co.id', '081234567890', 'Raka Pratama', 'D1A180001', 'Sistem Informasi', '2022'],
                    $sampleScores,
                    ['Alumni sangat adaptif terhadap teknologi baru.']
                ),
            ];
            $guideRows = [
                ['nama_responden', 'Identitas', 'Nama lengkap penilai dari instansi/perusahaan (Wajib)', 'Teks'],
                ['perusahaan', 'Identitas', 'Nama perusahaan / instansi pengguna lulusan (Wajib)', 'Teks'],
                ['jabatan / sektor / email / no_hp', 'Identitas', 'Informasi jabatan & kontak responden', 'Opsional'],
                ['nama_alumni / nim_alumni / prodi / tahun_lulus', 'Alumni Dinilai', 'Identitas alumni yang dinilai', 'Opsional'],
            ];
        } else {
            $headings = array_merge(
                ['tahun_survei', 'nama_responden', 'identifier', 'fakultas', 'unit_instansi'],
                $questionKeys,
                ['saran_masukan']
            );
            $sampleRows = [
                array_merge(
                    [(int) date('Y'), 'Contoh Responden', '0412345678', 'Fakultas Ilmu Komputer', 'Program Studi Sistem Informasi'],
                    $sampleScores,
                    ['Layanan sudah berjalan sangat baik.']
                ),
            ];
            $guideRows = [
                ['tahun_survei', 'Identitas', 'Tahun pelaksanaan survei (misal: ' . date('Y') . ')', 'Angka'],
                ['nama_responden', 'Identitas', 'Nama lengkap responden (Wajib)', 'Teks'],
                ['identifier', 'Identitas', 'NIDN / NPM / NIP / Username akun SIBIMA untuk sinkronisasi partisipasi', 'Opsional'],
                ['fakultas / unit_instansi', 'Identitas', 'Fakultas & Program Studi / Instansi responden', 'Opsional'],
            ];
        }

        foreach ($this->questions as $q) {
            $scale = method_exists($q, 'effectiveScaleOptions') ? $q->effectiveScaleOptions() : [];
            $scaleText = collect($scale)->map(function ($lbl, $num) {
                $labelText = is_array($lbl) ? ($lbl['label'] ?? (string) $num) : (string) $lbl;

                return "{$num}={$labelText}";
            })->implode(', ');
            $guideRows[] = [
                $q->question_key,
                $q->section_title ?: '-',
                $q->question_text,
                $scaleText ?: '1..4 (atau teks Sangat Puas/Puas/Cukup Puas/Kurang Puas)',
            ];
        }
        $guideRows[] = ['saran_masukan', 'Penutup', 'Saran & masukan perbaikan layanan', 'Opsional'];

        return [
            new class('Template Import', $headings, $sampleRows) implements FromArray, WithHeadings, WithTitle, ShouldAutoSize {
                public function __construct(private string $t, private array $h, private array $r) {}
                public function array(): array { return $this->r; }
                public function headings(): array { return $this->h; }
                public function title(): string { return $this->t; }
            },
            new class('Panduan Kolom', ['kode_kolom', 'bagian', 'keterangan', 'nilai_valid'], $guideRows) implements FromArray, WithHeadings, WithTitle, ShouldAutoSize {
                public function __construct(private string $t, private array $h, private array $r) {}
                public function array(): array { return $this->r; }
                public function headings(): array { return $this->h; }
                public function title(): string { return $this->t; }
            },
        ];
    }
}

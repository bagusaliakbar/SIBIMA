<?php

namespace App\Imports;

use App\Models\ThesisRepository;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithCalculatedFormulas;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class ThesisRepositoriesImport implements ToCollection, WithHeadingRow, WithCalculatedFormulas
{
    public function collection(Collection $rows)
    {
        foreach ($rows as $row) {
            $name = $this->firstFilled($row, ['nama_mahasiswa', 'nama']);
            $title = $this->firstFilled($row, ['judul_skripsi', 'judul']);

            if ($name === null || $title === null) {
                continue;
            }

            $npm = $this->firstFilled($row, ['npm', 'nim', 'identifier']);
            $angkatanRaw = $this->firstFilled($row, ['angkatan', 'tahun']);
            $abstract = $this->firstFilled($row, ['abstrak', 'abstract']);
            $pembimbing1 = $this->firstFilled($row, ['pembimbing_1', 'dosen_pembimbing_1']);
            $pembimbing2 = $this->firstFilled($row, ['pembimbing_2', 'dosen_pembimbing_2']);

            $year = $npm ? ThesisRepository::extractYearFromIdentifier($npm) : null;
            if (!$year && $angkatanRaw !== null && preg_match('/(19[7-9]\d|20[0-3]\d)/', $angkatanRaw, $m)) {
                $year = (int) $m[1];
            }
            if (!$year) {
                $year = (int) date('Y');
            }

            try {
                $match = $npm !== null
                    ? ['identifier' => $npm]
                    : ['title' => $title, 'name' => $name];

                ThesisRepository::updateOrCreate(
                    $match,
                    [
                        'identifier' => $npm,
                        'name' => $name,
                        'year' => $year,
                        'title' => $title,
                        'abstract' => $abstract,
                        'pembimbing1' => $pembimbing1,
                        'pembimbing2' => $pembimbing2,
                    ]
                );
            } catch (\Exception $e) {
                Log::error('Gagal import repositori: ' . $e->getMessage(), ['row' => $row]);
            }
        }
    }

    private function firstFilled($row, array $keys): ?string
    {
        foreach ($keys as $key) {
            if (isset($row[$key])) {
                $val = trim((string) $row[$key]);
                if ($val !== '') {
                    return $val;
                }
            }
        }

        return null;
    }
}

<?php

namespace App\Imports;

use App\Models\AcademicAdvisor;
use App\Models\User;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class AcademicAdvisorsImport implements ToCollection, WithHeadingRow
{
    public int $imported = 0;

    public int $skipped = 0;

    /** @var array<int, string> */
    public array $errors = [];

    public function __construct(private readonly int $assignedById)
    {
    }

    public function collection(Collection $rows): void
    {
        $advisors = User::whereIn('role', ['dosen', 'kaprodi'])
            ->where('is_active', true)
            ->get(['id', 'name', 'identifier']);

        $advisorByIdentifier = [];
        $advisorByName = [];
        foreach ($advisors as $adv) {
            if (filled($adv->identifier)) {
                $advisorByIdentifier[mb_strtolower(trim((string) $adv->identifier))] = $adv;
            }
            $advisorByName[mb_strtolower(trim((string) $adv->name))] = $adv;
        }

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2;
            $studentKey = trim((string) ($row['npm'] ?? $row['nim'] ?? $row['identifier'] ?? ''));
            $advisorKey = trim((string) ($row['nidn_atau_nama_dosen_pa'] ?? $row['nidn'] ?? $row['dosen_pa'] ?? $row['nama_dosen'] ?? ''));

            if ($studentKey === '' || $advisorKey === '') {
                $this->skipped++;
                $this->pushError("Baris {$rowNumber}: NPM/NIM atau NIDN/Nama Dosen PA kosong.");
                continue;
            }

            $student = User::where('role', 'mahasiswa')
                ->where('identifier', $studentKey)
                ->first(['id', 'name', 'identifier']);

            if (! $student) {
                $this->skipped++;
                $this->pushError("Baris {$rowNumber}: Mahasiswa dengan NPM '{$studentKey}' tidak ditemukan.");
                continue;
            }

            $normalizedAdvisorKey = mb_strtolower($advisorKey);
            $advisor = $advisorByIdentifier[$normalizedAdvisorKey]
                ?? $advisorByName[$normalizedAdvisorKey]
                ?? $advisors->first(fn ($a) => mb_stripos((string) $a->name, $advisorKey) !== false);

            if (! $advisor) {
                $this->skipped++;
                $this->pushError("Baris {$rowNumber}: Dosen PA '{$advisorKey}' tidak ditemukan.");
                continue;
            }

            AcademicAdvisor::updateOrCreate(
                ['student_id' => $student->id],
                [
                    'advisor_id' => $advisor->id,
                    'assigned_by' => $this->assignedById,
                    'assigned_at' => now(),
                ]
            );

            $this->imported++;
        }
    }

    private function pushError(string $message): void
    {
        if (count($this->errors) < 20) {
            $this->errors[] = $message;
        }
    }
}

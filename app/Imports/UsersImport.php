<?php

namespace App\Imports;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Concerns\ToCollection;

class UsersImport implements ToCollection
{
    public $importedCount = 0;
    public $skippedCount = 0;
    public $skippedDetails = []; // Tracks row number and reason for failure

    public function collection(Collection $rows)
    {
        $header = true;
        $rowNum = 0;

        foreach ($rows as $row) {
            $rowNum++;
            if ($header) {
                $header = false;
                continue; // Skip the header row
            }

            // Check if row is completely empty (common in Excel files at the bottom)
            $isEmpty = true;
            foreach ($row as $cell) {
                if ($cell !== null && trim($cell) !== '') {
                    $isEmpty = false;
                    break;
                }
            }
            if ($isEmpty) {
                // Quietly ignore completely blank rows to avoid false alarms
                continue;
            }

            // Ensure row has at least 4 columns (Nama, Email, Peran, NPM/NIDN are mandatory)
            if (!isset($row[0]) || !isset($row[1]) || !isset($row[2]) || !isset($row[3])) {
                $this->skippedCount++;
                $this->skippedDetails[] = [
                    'row' => $rowNum,
                    'identifier' => '-',
                    'reason' => 'Kolom wajib (Nama, Email, Peran, NPM/NIDN) tidak lengkap'
                ];
                continue;
            }

            $name = trim((string) $row[0]);
            $email = strtolower(trim((string) $row[1]));
            $role = strtolower(trim((string) $row[2]));
            $identifier = trim((string) $row[3]);

            // Optional fields
            $entryYear = isset($row[4]) && trim($row[4]) !== '' ? intval(trim($row[4])) : null;
            $phoneNumber = isset($row[5]) && trim($row[5]) !== '' ? trim($row[5]) : null;

            // Status field
            $isActive = true; // Default to active
            if (isset($row[6]) && trim($row[6]) !== '') {
                $statusVal = strtolower(trim($row[6]));
                if ($statusVal === '0' || $statusVal === 'pending' || $statusVal === 'tidak aktif' || $statusVal === 'false') {
                    $isActive = false;
                }
            }

            // Birth date field (optional, index 7)
            $birthDate = null;
            if (isset($row[7]) && trim($row[7]) !== '') {
                $rawDate = trim($row[7]);
                try {
                    if (is_numeric($rawDate)) {
                        $birthDate = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $rawDate)->format('Y-m-d');
                    } else {
                        $birthDate = \Carbon\Carbon::parse($rawDate)->format('Y-m-d');
                    }
                } catch (\Throwable $e) {
                    $birthDate = null;
                }
            }

            if (empty($name) || empty($email) || empty($identifier) || empty($role)) {
                $this->skippedCount++;
                $this->skippedDetails[] = [
                    'row' => $rowNum,
                    'identifier' => $identifier ?: '-',
                    'reason' => 'Nama, Email, Peran, atau NPM/NIDN kosong'
                ];
                continue;
            }

            if (!in_array($role, ['dosen', 'mahasiswa'])) {
                $this->skippedCount++;
                $this->skippedDetails[] = [
                    'row' => $rowNum,
                    'identifier' => $identifier,
                    'reason' => "Peran '$role' tidak valid (harus 'dosen' atau 'mahasiswa')"
                ];
                continue;
            }

            // Check if user already exists by email, identifier, or username
            $existsEmail = User::where('email', $email)->exists();
            $existsId = User::where('identifier', $identifier)->exists();
            $existsUsername = User::where('username', $identifier)->exists();

            if ($existsEmail || $existsId || $existsUsername) {
                $this->skippedCount++;
                $reasons = [];
                if ($existsEmail) {
                    $reasons[] = 'Email';
                }
                if ($existsId) {
                    $reasons[] = 'NPM/NIDN';
                }
                if ($existsUsername) {
                    $reasons[] = 'Username';
                }
                $reason = implode(' / ', $reasons) . ' sudah terdaftar';

                $this->skippedDetails[] = [
                    'row' => $rowNum,
                    'identifier' => $identifier,
                    'reason' => $reason,
                ];
                continue;
            }

            User::create([
                'name' => $name,
                'email' => $email,
                'username' => $identifier,
                'password' => Hash::make($identifier), // Default password is the NPM/NIDN
                'role' => $role,
                'identifier' => $identifier,
                'entry_year' => $role === 'mahasiswa' ? $entryYear : null,
                'phone_number' => $phoneNumber,
                'birth_date' => $birthDate,
                'is_active' => $isActive,
            ]);

            $this->importedCount++;
        }
    }
}

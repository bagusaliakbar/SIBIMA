<?php

namespace App\Services;

use App\Models\AcademicPeriod;
use App\Models\NeoFeederSetting;
use App\Models\StudentAcademicSnapshot;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class NeoFeederService
{
    /**
     * Validate endpoint URL against SSRF (scheme + non-private/loopback host).
     */
    public function validateEndpointUrl(string $url): void
    {
        $parsed = parse_url(trim($url));
        if (! is_array($parsed) || empty($parsed['scheme']) || empty($parsed['host'])) {
            throw new RuntimeException('URL Web Service Neo Feeder tidak valid.');
        }

        $scheme = strtolower($parsed['scheme']);
        if (! in_array($scheme, ['http', 'https'], true)) {
            throw new RuntimeException('Skema URL Web Service harus http atau https.');
        }

        $host = strtolower(trim($parsed['host'], '[]'));
        if (in_array($host, ['localhost', '127.0.0.1', '::1', '0.0.0.0'], true)) {
            throw new RuntimeException('URL Web Service tidak diperbolehkan mengarah ke localhost atau loopback.');
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            if (! filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                throw new RuntimeException('URL Web Service tidak diperbolehkan mengarah ke IP privat/internal.');
            }

            return;
        }

        if (app()->runningUnitTests()) {
            return;
        }

        $resolvedIps = gethostbynamel($host);
        if (! is_array($resolvedIps) || empty($resolvedIps)) {
            throw new RuntimeException("Hostname Web Service ({$host}) tidak dapat di-resolve.");
        }

        foreach ($resolvedIps as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                throw new RuntimeException('Hostname Web Service mengarah ke alamat IP privat/internal yang diblokir.');
            }
        }
    }

    public function getToken(NeoFeederSetting $setting): string
    {
        if (! $setting->hasCredentials()) {
            throw new RuntimeException('Konfigurasi URL, Username, atau Password Neo Feeder belum lengkap.');
        }

        $this->validateEndpointUrl($setting->ws_url);

        $response = Http::timeout(20)
            ->acceptJson()
            ->post($setting->ws_url, [
                'act' => 'GetToken',
                'username' => $setting->username,
                'password' => $setting->password,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Gagal menghubungi Web Service Neo Feeder (HTTP ' . $response->status() . ').');
        }

        $payload = $response->json();
        if (! is_array($payload)) {
            throw new RuntimeException('Respons Neo Feeder tidak berformat JSON yang valid.');
        }

        if ((int) ($payload['error_code'] ?? -1) !== 0) {
            $desc = $payload['error_desc'] ?? 'Autentikasi Neo Feeder gagal.';
            throw new RuntimeException("Neo Feeder Error ({$payload['error_code']}): {$desc}");
        }

        $token = $payload['data']['token'] ?? null;
        if (! is_string($token) || $token === '') {
            throw new RuntimeException('Token sesi Neo Feeder tidak ditemukan pada respons GetToken.');
        }

        return $token;
    }

    public function call(NeoFeederSetting $setting, string $token, string $act, array $params = []): array
    {
        $this->validateEndpointUrl($setting->ws_url);

        $body = array_merge([
            'act' => $act,
            'token' => $token,
        ], $params);

        $response = Http::timeout(30)
            ->acceptJson()
            ->post($setting->ws_url, $body);

        if (! $response->successful()) {
            throw new RuntimeException("Permintaan {$act} ke Neo Feeder gagal (HTTP {$response->status()}).");
        }

        $payload = $response->json();
        if (! is_array($payload)) {
            throw new RuntimeException("Respons {$act} dari Neo Feeder bukan JSON yang valid.");
        }

        if ((int) ($payload['error_code'] ?? -1) !== 0) {
            $desc = $payload['error_desc'] ?? "Terjadi kesalahan saat memanggil {$act}.";
            throw new RuntimeException("Neo Feeder Error ({$payload['error_code']}): {$desc}");
        }

        return is_array($payload['data'] ?? null) ? $payload['data'] : [];
    }

    public function testConnection(NeoFeederSetting $setting): array
    {
        $token = $this->getToken($setting);
        $prodiRows = $this->call($setting, $token, 'GetProdi', [
            'filter' => '',
            'order' => 'nama_program_studi',
            'limit' => 100,
            'offset' => 0,
        ]);

        $prodiList = collect($prodiRows)
            ->map(fn ($row) => [
                'id_prodi' => (string) ($row['id_prodi'] ?? ''),
                'kode_program_studi' => (string) ($row['kode_program_studi'] ?? ''),
                'nama_program_studi' => (string) ($row['nama_program_studi'] ?? ''),
                'nama_jenjang_pendidikan' => (string) ($row['nama_jenjang_pendidikan'] ?? ''),
            ])
            ->filter(fn ($p) => $p['id_prodi'] !== '')
            ->values()
            ->all();

        return [
            'prodi_count' => count($prodiList),
            'prodi_list' => $prodiList,
        ];
    }

    public function previousSemesterCode(string $code): ?string
    {
        if (! preg_match('/^(\d{4})([123])$/', trim($code), $m)) {
            return null;
        }

        $year = (int) $m[1];
        $sem = (int) $m[2];

        return match ($sem) {
            1 => ($year - 1) . '2',
            2 => $year . '1',
            3 => $year . '2',
            default => null,
        };
    }

    public function syncPeriod(NeoFeederSetting $setting, AcademicPeriod $period): array
    {
        $token = $this->getToken($setting);

        $localStudents = User::where('role', 'mahasiswa')
            ->where('is_active', true)
            ->whereNotNull('identifier')
            ->where('identifier', '!=', '')
            ->get(['id', 'name', 'identifier']);

        $studentByNim = [];
        foreach ($localStudents as $student) {
            $key = strtolower(trim((string) $student->identifier));
            if ($key !== '') {
                $studentByNim[$key] = $student;
            }
        }

        $periodCode = preg_replace('/[^A-Za-z0-9]/', '', (string) $period->code);
        $prodiIds = collect($setting->prodi_ids ?? [])
            ->map(fn ($id) => preg_replace('/[^A-Za-z0-9\-]/', '', (string) $id))
            ->filter()
            ->values()
            ->all();

        $prodiFilterSql = '';
        if (! empty($prodiIds)) {
            $quoted = implode(',', array_map(fn ($id) => "'{$id}'", $prodiIds));
            $prodiFilterSql = " AND id_prodi IN ({$quoted})";
        }

        $nimChunks = $localStudents
            ->pluck('identifier')
            ->map(fn ($id) => trim((string) $id))
            ->filter()
            ->unique()
            ->chunk(80);

        // 1. Fetch KRS rows for local students in the target period
        $krsByStudentId = [];
        $krsRows = $this->fetchByStudentNims(
            $setting,
            $token,
            'GetKRSMahasiswa',
            "id_periode = '{$periodCode}'{$prodiFilterSql}",
            $nimChunks
        );

        foreach ($krsRows as $row) {
            $nim = strtolower(trim((string) ($row['nim'] ?? '')));
            if ($nim === '' || ! isset($studentByNim[$nim])) {
                continue;
            }

            $student = $studentByNim[$nim];
            $sks = (int) round((float) ($row['sks_mata_kuliah'] ?? 0));

            if (! isset($krsByStudentId[$student->id])) {
                $krsByStudentId[$student->id] = [
                    'registrasi_id' => (string) ($row['id_registrasi_mahasiswa'] ?? ''),
                    'course_count' => 0,
                    'total_sks' => 0,
                    'courses' => [],
                ];
            }

            $krsByStudentId[$student->id]['course_count']++;
            $krsByStudentId[$student->id]['total_sks'] += max(0, $sks);

            if (count($krsByStudentId[$student->id]['courses']) < 25) {
                $krsByStudentId[$student->id]['courses'][] = [
                    'kode' => (string) ($row['kode_mata_kuliah'] ?? ''),
                    'nama' => (string) ($row['nama_mata_kuliah'] ?? ''),
                    'sks' => max(0, $sks),
                    'kelas' => (string) ($row['nama_kelas_kuliah'] ?? ''),
                ];
            }
        }

        // 2. Fetch AKM (current semester + previous semester fallback for IPS/IPK on active period)
        $akmByStudentId = [];
        $akmCurrentRows = $this->fetchByStudentNims(
            $setting,
            $token,
            'GetListPerkuliahanMahasiswa',
            "id_semester = '{$periodCode}'{$prodiFilterSql}",
            $nimChunks
        );

        foreach ($akmCurrentRows as $row) {
            $nim = strtolower(trim((string) ($row['nim'] ?? '')));
            if ($nim === '' || ! isset($studentByNim[$nim])) {
                continue;
            }
            $student = $studentByNim[$nim];
            $akmByStudentId[$student->id] = [
                'registrasi_id' => (string) ($row['id_registrasi_mahasiswa'] ?? ''),
                'status' => (string) ($row['nama_status_mahasiswa'] ?? ''),
                'ips' => isset($row['ips']) && is_numeric($row['ips']) ? (float) $row['ips'] : null,
                'ipk' => isset($row['ipk']) && is_numeric($row['ipk']) ? (float) $row['ipk'] : null,
                'sks_semester' => isset($row['sks_semester']) && is_numeric($row['sks_semester']) ? (int) $row['sks_semester'] : null,
                'sks_total' => isset($row['sks_total']) && is_numeric($row['sks_total']) ? (int) $row['sks_total'] : null,
            ];
        }

        $prevCode = $this->previousSemesterCode($periodCode);
        if ($prevCode && $period->is_active) {
            $akmPrevRows = $this->fetchByStudentNims(
                $setting,
                $token,
                'GetListPerkuliahanMahasiswa',
                "id_semester = '{$prevCode}'{$prodiFilterSql}",
                $nimChunks
            );

            foreach ($akmPrevRows as $row) {
                $nim = strtolower(trim((string) ($row['nim'] ?? '')));
                if ($nim === '' || ! isset($studentByNim[$nim])) {
                    continue;
                }
                $student = $studentByNim[$nim];
                $existing = $akmByStudentId[$student->id] ?? null;

                if (! $existing) {
                    $akmByStudentId[$student->id] = [
                        'registrasi_id' => (string) ($row['id_registrasi_mahasiswa'] ?? ''),
                        'status' => (string) ($row['nama_status_mahasiswa'] ?? ''),
                        'ips' => isset($row['ips']) && is_numeric($row['ips']) ? (float) $row['ips'] : null,
                        'ipk' => isset($row['ipk']) && is_numeric($row['ipk']) ? (float) $row['ipk'] : null,
                        'sks_semester' => null,
                        'sks_total' => isset($row['sks_total']) && is_numeric($row['sks_total']) ? (int) $row['sks_total'] : null,
                    ];
                } else {
                    if ($existing['ips'] === null && isset($row['ips']) && is_numeric($row['ips'])) {
                        $akmByStudentId[$student->id]['ips'] = (float) $row['ips'];
                    }
                    if ($existing['ipk'] === null && isset($row['ipk']) && is_numeric($row['ipk'])) {
                        $akmByStudentId[$student->id]['ipk'] = (float) $row['ipk'];
                    }
                    if ($existing['sks_total'] === null && isset($row['sks_total']) && is_numeric($row['sks_total'])) {
                        $akmByStudentId[$student->id]['sks_total'] = (int) $row['sks_total'];
                    }
                }
            }
        }

        // 3. Upsert snapshots (on non-active historical periods, only keep students with actual KRS/AKM data)
        $syncedAt = now();
        $krsSubmittedCount = 0;
        $akmUpdatedCount = 0;
        $isActivePeriod = (bool) $period->is_active;

        foreach ($localStudents as $student) {
            $krs = $krsByStudentId[$student->id] ?? null;
            $akm = $akmByStudentId[$student->id] ?? null;

            $hasKrs = $krs !== null && $krs['course_count'] > 0;
            if ($hasKrs) {
                $krsSubmittedCount++;
            }
            if ($akm !== null) {
                $akmUpdatedCount++;
            }

            if (! $isActivePeriod && ! $hasKrs && $akm === null) {
                StudentAcademicSnapshot::where('academic_period_id', $period->id)
                    ->where('student_id', $student->id)
                    ->where('krs_submitted', false)
                    ->delete();

                continue;
            }

            StudentAcademicSnapshot::updateOrCreate(
                [
                    'academic_period_id' => $period->id,
                    'student_id' => $student->id,
                ],
                [
                    'nim' => (string) $student->identifier,
                    'feeder_registrasi_id' => ($krs['registrasi_id'] ?? '') ?: ($akm['registrasi_id'] ?? null),
                    'krs_submitted' => $hasKrs,
                    'krs_course_count' => $krs['course_count'] ?? 0,
                    'krs_total_sks' => $krs['total_sks'] ?? ($akm['sks_semester'] ?? 0),
                    'krs_courses' => $krs['courses'] ?? null,
                    'akm_status' => ($akm['status'] ?? '') ?: null,
                    'ips' => $akm['ips'] ?? null,
                    'ipk' => $akm['ipk'] ?? null,
                    'sks_semester' => $akm['sks_semester'] ?? ($krs['total_sks'] ?? null),
                    'sks_total' => $akm['sks_total'] ?? null,
                    'synced_at' => $syncedAt,
                ]
            );
        }

        return [
            'total_local' => $localStudents->count(),
            'krs_submitted' => $krsSubmittedCount,
            'krs_not_submitted' => max(0, $localStudents->count() - $krsSubmittedCount),
            'akm_updated' => $akmUpdatedCount,
        ];
    }

    public function resolveOrCreatePeriod(string $periodCode): AcademicPeriod
    {
        $code = preg_replace('/[^0-9]/', '', trim($periodCode));
        if (! preg_match('/^(\d{4})([123])$/', $code, $m)) {
            throw new RuntimeException("Kode periode PDDIKTI '{$periodCode}' tidak valid (harus 5 digit, misal 20241).");
        }

        $year = (int) $m[1];
        $semCode = (int) $m[2];
        $academicYear = $year . '/' . ($year + 1);

        [$semester, $label, $startDate, $endDate] = match ($semCode) {
            1 => ['ganjil', 'Ganjil', "{$year}-09-01", ($year + 1) . '-01-31'],
            2 => ['genap', 'Genap', ($year + 1) . '-02-01', ($year + 1) . '-06-30'],
            3 => ['pendek', 'Semester Pendek', ($year + 1) . '-07-01', ($year + 1) . '-08-31'],
        };

        return AcademicPeriod::firstOrCreate(
            ['code' => $code],
            [
                'name' => "{$academicYear} {$label}",
                'academic_year' => $academicYear,
                'semester' => $semester,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'is_active' => false,
            ]
        );
    }

    public function syncStudentHistory(NeoFeederSetting $setting, User $student): array
    {
        $nim = trim((string) $student->identifier);
        if ($nim === '') {
            throw new RuntimeException('NPM/NIM mahasiswa belum diisi.');
        }

        $token = $this->getToken($setting);
        $safeNim = str_replace("'", "''", $nim);

        $krsRows = $this->fetchPaginated($setting, $token, 'GetKRSMahasiswa', "nim = '{$safeNim}'");
        $akmRows = $this->fetchPaginated($setting, $token, 'GetListPerkuliahanMahasiswa', "nim = '{$safeNim}'");

        $krsByPeriod = [];
        foreach ($krsRows as $row) {
            $code = preg_replace('/[^0-9]/', '', (string) ($row['id_periode'] ?? $row['id_semester'] ?? ''));
            if (! preg_match('/^\d{4}[123]$/', $code)) {
                continue;
            }

            $sks = (int) round((float) ($row['sks_mata_kuliah'] ?? 0));
            if (! isset($krsByPeriod[$code])) {
                $krsByPeriod[$code] = [
                    'registrasi_id' => (string) ($row['id_registrasi_mahasiswa'] ?? ''),
                    'course_count' => 0,
                    'total_sks' => 0,
                    'courses' => [],
                ];
            }

            $krsByPeriod[$code]['course_count']++;
            $krsByPeriod[$code]['total_sks'] += max(0, $sks);

            if (count($krsByPeriod[$code]['courses']) < 30) {
                $krsByPeriod[$code]['courses'][] = [
                    'kode' => (string) ($row['kode_mata_kuliah'] ?? ''),
                    'nama' => (string) ($row['nama_mata_kuliah'] ?? ''),
                    'sks' => max(0, $sks),
                    'kelas' => (string) ($row['nama_kelas_kuliah'] ?? ''),
                ];
            }
        }

        $akmByPeriod = [];
        foreach ($akmRows as $row) {
            $code = preg_replace('/[^0-9]/', '', (string) ($row['id_semester'] ?? $row['id_periode'] ?? ''));
            if (! preg_match('/^\d{4}[123]$/', $code)) {
                continue;
            }

            $akmByPeriod[$code] = [
                'registrasi_id' => (string) ($row['id_registrasi_mahasiswa'] ?? ''),
                'status' => (string) ($row['nama_status_mahasiswa'] ?? ''),
                'ips' => isset($row['ips']) && is_numeric($row['ips']) ? (float) $row['ips'] : null,
                'ipk' => isset($row['ipk']) && is_numeric($row['ipk']) ? (float) $row['ipk'] : null,
                'sks_semester' => isset($row['sks_semester']) && is_numeric($row['sks_semester']) ? (int) $row['sks_semester'] : null,
                'sks_total' => isset($row['sks_total']) && is_numeric($row['sks_total']) ? (int) $row['sks_total'] : null,
            ];
        }

        $allCodes = array_values(array_unique(array_merge(array_keys($krsByPeriod), array_keys($akmByPeriod))));
        rsort($allCodes);

        $syncedAt = now();
        $krsPeriods = 0;

        foreach ($allCodes as $code) {
            $period = $this->resolveOrCreatePeriod($code);
            $krs = $krsByPeriod[$code] ?? null;
            $akm = $akmByPeriod[$code] ?? null;
            $hasKrs = $krs !== null && $krs['course_count'] > 0;

            if ($hasKrs) {
                $krsPeriods++;
            }

            StudentAcademicSnapshot::updateOrCreate(
                [
                    'academic_period_id' => $period->id,
                    'student_id' => $student->id,
                ],
                [
                    'nim' => $nim,
                    'feeder_registrasi_id' => ($krs['registrasi_id'] ?? '') ?: ($akm['registrasi_id'] ?? null),
                    'krs_submitted' => $hasKrs,
                    'krs_course_count' => $krs['course_count'] ?? 0,
                    'krs_total_sks' => $krs['total_sks'] ?? ($akm['sks_semester'] ?? 0),
                    'krs_courses' => $krs['courses'] ?? null,
                    'akm_status' => ($akm['status'] ?? '') ?: null,
                    'ips' => $akm['ips'] ?? null,
                    'ipk' => $akm['ipk'] ?? null,
                    'sks_semester' => $akm['sks_semester'] ?? ($krs['total_sks'] ?? null),
                    'sks_total' => $akm['sks_total'] ?? null,
                    'synced_at' => $syncedAt,
                ]
            );
        }

        return [
            'periods_synced' => count($allCodes),
            'krs_periods' => $krsPeriods,
            'period_codes' => $allCodes,
        ];
    }

    public function syncMultiplePeriods(NeoFeederSetting $setting, array $periodCodes): array
    {
        $codes = collect($periodCodes)
            ->map(fn ($code) => preg_replace('/[^0-9]/', '', trim((string) $code)))
            ->filter(fn ($code) => preg_match('/^\d{4}[123]$/', $code))
            ->unique()
            ->take(10)
            ->values()
            ->all();

        if (empty($codes)) {
            throw new RuntimeException('Tidak ada kode periode PDDIKTI yang valid (format 5 digit, misal 20241).');
        }

        $totalKrsRows = 0;
        $syncedPeriods = [];

        foreach ($codes as $code) {
            $period = $this->resolveOrCreatePeriod($code);
            $result = $this->syncPeriod($setting, $period);
            $totalKrsRows += $result['krs_submitted'];
            $syncedPeriods[] = $period->code;
        }

        return [
            'periods_count' => count($syncedPeriods),
            'period_codes' => $syncedPeriods,
            'total_krs_records' => $totalKrsRows,
        ];
    }

    private function fetchByStudentNims(
        NeoFeederSetting $setting,
        string $token,
        string $act,
        string $baseFilter,
        $nimChunks
    ): array {
        $all = [];

        foreach ($nimChunks as $chunk) {
            $quotedNims = collect($chunk)
                ->flatMap(fn ($nim) => [$nim, strtoupper($nim)])
                ->unique()
                ->map(fn ($nim) => "'" . str_replace("'", "''", $nim) . "'")
                ->implode(',');

            if ($quotedNims === '') {
                continue;
            }

            $rows = $this->fetchPaginated($setting, $token, $act, "{$baseFilter} AND nim IN ({$quotedNims})");
            foreach ($rows as $row) {
                $all[] = $row;
            }
        }

        return $all;
    }

    private function fetchPaginated(NeoFeederSetting $setting, string $token, string $act, string $filter, int $limit = 500, int $maxPages = 20): array
    {
        $all = [];

        for ($page = 0; $page < $maxPages; $page++) {
            $rows = $this->call($setting, $token, $act, [
                'filter' => $filter,
                'order' => '',
                'limit' => $limit,
                'offset' => $page * $limit,
            ]);

            if (empty($rows)) {
                break;
            }

            foreach ($rows as $row) {
                $all[] = $row;
            }

            if (count($rows) < $limit) {
                break;
            }
        }

        return $all;
    }
}

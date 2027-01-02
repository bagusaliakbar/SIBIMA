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
    private ?float $syncDeadline = null;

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

        $response = Http::connectTimeout(15)
            ->timeout(30)
            ->withHeaders(['Accept-Encoding' => 'gzip, deflate'])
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

        $timeout = 60;
        $connectTimeout = 15;
        if ($this->syncDeadline !== null) {
            $remaining = (int) floor($this->syncDeadline - microtime(true));
            if ($remaining < 5) {
                throw new RuntimeException('Batas waktu sinkronisasi tercapai karena server Neo Feeder kampus sedang lambat. Silakan coba kembali beberapa saat lagi.');
            }
            $timeout = min(50, $remaining);
            $connectTimeout = min(12, $remaining);
        }

        $response = Http::connectTimeout($connectTimeout)
            ->timeout($timeout)
            ->withHeaders(['Accept-Encoding' => 'gzip, deflate'])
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

    public static function isFailingGrade(?string $huruf, ?float $indeks): bool
    {
        $normalized = strtoupper(trim((string) $huruf));
        if ($normalized !== '') {
            if (in_array($normalized, ['D', 'D+', 'D-', 'E', 'F', 'T', 'TL', 'K'], true)) {
                return true;
            }
        }

        if ($indeks !== null && $indeks < 2.00) {
            return true;
        }

        return false;
    }

    public function syncPeriod(NeoFeederSetting $setting, AcademicPeriod $period, ?string $token = null): array
    {
        @set_time_limit(90);
        $this->syncDeadline = microtime(true) + 72.0;

        try {
            $token = $token ?: $this->getToken($setting);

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

        $useProdiBulk = ! empty($prodiIds);
        $nimChunks = $useProdiBulk
            ? collect()
            : $localStudents
                ->pluck('identifier')
                ->map(fn ($id) => trim((string) $id))
                ->filter()
                ->unique()
                ->chunk(150);

        // 1. Fetch KRS rows for local students in the target period
        $krsByStudentId = [];
        $krsRows = $useProdiBulk
            ? $this->fetchPaginated($setting, $token, 'GetKRSMahasiswa', "id_periode = '{$periodCode}'{$prodiFilterSql}")
            : $this->fetchByStudentNims(
                $setting,
                $token,
                'GetKRSMahasiswa',
                "id_periode = '{$periodCode}'",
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
                    'kode' => trim((string) ($row['kode_mata_kuliah'] ?? $row['kode_mk'] ?? '')),
                    'nama' => (string) ($row['nama_mata_kuliah'] ?? ''),
                    'sks' => max(0, $sks),
                    'kelas' => trim((string) ($row['nama_kelas_kuliah'] ?? $row['nama_kelas'] ?? '')),
                ];
            }
        }

        // 2. Fetch AKM (current semester + previous semester fallback for IPS/IPK on active period)
        $akmByStudentId = [];
        $akmCurrentRows = $useProdiBulk
            ? $this->fetchPaginated($setting, $token, 'GetListPerkuliahanMahasiswa', "id_semester = '{$periodCode}'{$prodiFilterSql}")
            : $this->fetchByStudentNims(
                $setting,
                $token,
                'GetListPerkuliahanMahasiswa',
                "id_semester = '{$periodCode}'",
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
        if ($prevCode && $period->is_active && ($this->syncDeadline - microtime(true)) >= 25.0) {
            try {
                $akmPrevRows = $useProdiBulk
                    ? $this->fetchPaginated($setting, $token, 'GetListPerkuliahanMahasiswa', "id_semester = '{$prevCode}'{$prodiFilterSql}")
                    : $this->fetchByStudentNims(
                        $setting,
                        $token,
                        'GetListPerkuliahanMahasiswa',
                        "id_semester = '{$prevCode}'",
                        $nimChunks
                    );
            } catch (\Throwable $e) {
                $akmPrevRows = [];
            }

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
                    if (($existing['ips'] === null || $existing['ips'] <= 0) && isset($row['ips']) && is_numeric($row['ips']) && (float) $row['ips'] > 0) {
                        $akmByStudentId[$student->id]['ips'] = (float) $row['ips'];
                    }
                    if (($existing['ipk'] === null || $existing['ipk'] <= 0) && isset($row['ipk']) && is_numeric($row['ipk']) && (float) $row['ipk'] > 0) {
                        $akmByStudentId[$student->id]['ipk'] = (float) $row['ipk'];
                    }
                    if (($existing['sks_total'] === null || $existing['sks_total'] <= 0) && isset($row['sks_total']) && is_numeric($row['sks_total']) && (int) $row['sks_total'] > 0) {
                        $akmByStudentId[$student->id]['sks_total'] = (int) $row['sks_total'];
                    }
                }
            }
        }

        // 2b. Fetch KHS (course grades) for the target period gracefully
        $khsByStudentId = [];
        $khsSkipped = false;
        if (($this->syncDeadline - microtime(true)) >= 18.0) {
            try {
                $khsRows = $useProdiBulk
                    ? $this->fetchPaginated($setting, $token, 'GetRekapKHSMahasiswa', "id_periode = '{$periodCode}'{$prodiFilterSql}")
                    : $this->fetchByStudentNims(
                        $setting,
                        $token,
                        'GetRekapKHSMahasiswa',
                        "id_periode = '{$periodCode}'",
                        $nimChunks
                    );
            } catch (\Throwable $e) {
                $khsRows = [];
                $khsSkipped = true;
            }
        } else {
            $khsRows = [];
            $khsSkipped = true;
        }

        foreach ($khsRows as $row) {
            $nim = strtolower(trim((string) ($row['nim'] ?? '')));
            if ($nim === '' || ! isset($studentByNim[$nim])) {
                continue;
            }

            $student = $studentByNim[$nim];
            $sks = max(0, (int) round((float) ($row['sks_mata_kuliah'] ?? 0)));
            $huruf = trim((string) ($row['nilai_huruf'] ?? ''));
            $indeks = isset($row['nilai_indeks']) && is_numeric($row['nilai_indeks'])
                ? (float) $row['nilai_indeks']
                : null;
            $isFailed = self::isFailingGrade($huruf, $indeks);

            if (! isset($khsByStudentId[$student->id])) {
                $khsByStudentId[$student->id] = [
                    'courses' => [],
                    'all_rows' => [],
                    'by_code' => [],
                    'failed_count' => 0,
                    'sks_lulus' => 0,
                ];
            }

            $khsByStudentId[$student->id]['all_rows'][] = $row;

            $kode = trim((string) ($row['kode_mata_kuliah'] ?? $row['kode_mk'] ?? ''));
            $courseItem = [
                'kode' => $kode,
                'nama' => (string) ($row['nama_mata_kuliah'] ?? ''),
                'kelas' => trim((string) ($row['nama_kelas_kuliah'] ?? $row['nama_kelas'] ?? '')),
                'sks' => $sks,
                'nilai_huruf' => $huruf !== '' ? $huruf : null,
                'nilai_indeks' => $indeks,
                'is_failed' => $isFailed,
            ];

            if (count($khsByStudentId[$student->id]['courses']) < 30) {
                $khsByStudentId[$student->id]['courses'][] = $courseItem;
            }
            if ($kode !== '') {
                $khsByStudentId[$student->id]['by_code'][strtoupper($kode)] = $courseItem;
            }

            if ($isFailed) {
                $khsByStudentId[$student->id]['failed_count']++;
            } elseif ($huruf !== '' || $indeks !== null) {
                $khsByStudentId[$student->id]['sks_lulus'] += $sks;
            }
        }

        // 2c. Compute cumulative IPK locally in memory from existing snapshots' KHS or weighted SKS x IPS (zero extra HTTP calls)
        $isActivePeriod = (bool) $period->is_active;
        $normalizedTargetCode = preg_replace('/[^0-9]/', '', (string) $periodCode);
        $localKhsRowsByStudentId = [];
        $historicalSemestersByStudentId = [];
        $historicalSnapshots = StudentAcademicSnapshot::query()
            ->with('academicPeriod:id,code')
            ->whereIn('student_id', $localStudents->pluck('id')->all())
            ->get(['student_id', 'academic_period_id', 'sks_semester', 'krs_total_sks', 'ips', 'khs_courses']);

        foreach ($historicalSnapshots as $snap) {
            $snapCode = preg_replace('/[^0-9]/', '', (string) ($snap->academicPeriod?->code ?? ''));
            if ($normalizedTargetCode !== '' && $snapCode !== '' && $snapCode > $normalizedTargetCode) {
                continue;
            }

            if ((int) $snap->academic_period_id !== (int) $period->id) {
                $histSks = ($snap->sks_semester !== null && (int) $snap->sks_semester > 0)
                    ? (int) $snap->sks_semester
                    : (($snap->krs_total_sks !== null && (int) $snap->krs_total_sks > 0) ? (int) $snap->krs_total_sks : 0);
                $histIps = $snap->ips !== null ? (float) $snap->ips : 0.0;

                if ($histSks > 0 && $histIps > 0) {
                    $historicalSemestersByStudentId[$snap->student_id][] = [
                        'sks' => $histSks,
                        'ips' => $histIps,
                    ];
                }
            }

            if (
                is_array($snap->khs_courses)
                && ! empty($snap->khs_courses)
                && ((int) $snap->academic_period_id !== (int) $period->id || empty($khsByStudentId[$snap->student_id]['all_rows']))
            ) {
                foreach ($snap->khs_courses as $c) {
                    if (is_array($c)) {
                        $localKhsRowsByStudentId[$snap->student_id][] = [
                            'kode_mata_kuliah' => $c['kode'] ?? '',
                            'nama_mata_kuliah' => $c['nama'] ?? '',
                            'sks_mata_kuliah' => $c['sks'] ?? 0,
                            'nilai_huruf' => $c['nilai_huruf'] ?? '',
                            'nilai_indeks' => $c['nilai_indeks'] ?? null,
                        ];
                    }
                }
            }
        }

        // 3. Upsert snapshots (on non-active historical periods, only keep students with actual KRS/AKM/KHS data)
        $syncedAt = now();
        $krsSubmittedCount = 0;
        $akmUpdatedCount = 0;
        $khsUpdatedCount = 0;
        $failedCoursesTotal = 0;

        foreach ($localStudents as $student) {
            $krs = $krsByStudentId[$student->id] ?? null;
            $akm = $akmByStudentId[$student->id] ?? null;
            $khs = $khsByStudentId[$student->id] ?? null;

            $hasKrs = $krs !== null && $krs['course_count'] > 0;
            if ($hasKrs) {
                $krsSubmittedCount++;
            }
            if ($akm !== null) {
                $akmUpdatedCount++;
            }
            if ($khs !== null) {
                $khsUpdatedCount++;
                $failedCoursesTotal += $khs['failed_count'];
            }

            if (! $isActivePeriod && ! $hasKrs && $akm === null && $khs === null) {
                StudentAcademicSnapshot::where('academic_period_id', $period->id)
                    ->where('student_id', $student->id)
                    ->where('krs_submitted', false)
                    ->delete();

                continue;
            }

            $khsPeriodStats = ! empty($khs['all_rows'])
                ? self::computeIpkFromGradeRows($khs['all_rows'])
                : null;

            $combinedKhsRows = array_merge(
                $localKhsRowsByStudentId[$student->id] ?? [],
                $khs['all_rows'] ?? []
            );
            $localCumulativeStats = ! empty($combinedKhsRows)
                ? self::computeIpkFromGradeRows($combinedKhsRows)
                : null;

            $akmIps = isset($akm['ips']) && $akm['ips'] > 0 ? (float) $akm['ips'] : null;
            $akmIpk = isset($akm['ipk']) && $akm['ipk'] > 0 ? (float) $akm['ipk'] : null;
            $akmSksTotal = isset($akm['sks_total']) && $akm['sks_total'] > 0 ? (int) $akm['sks_total'] : null;
            $currentSksSem = $akm['sks_semester'] ?? ($krs['total_sks'] ?? null);

            $resolvedIps = $akmIps ?? ($khsPeriodStats['ipk'] ?? null);

            $weightedSemesters = $historicalSemestersByStudentId[$student->id] ?? [];
            if ($currentSksSem !== null && (int) $currentSksSem > 0 && $resolvedIps !== null && $resolvedIps > 0) {
                $weightedSemesters[] = [
                    'sks' => (int) $currentSksSem,
                    'ips' => (float) $resolvedIps,
                ];
            }
            $weightedStats = self::computeWeightedIpkFromSemesters($weightedSemesters);

            [$resolvedIpk, $resolvedSksTotal] = self::resolveCumulativeIpk(
                null,
                $localCumulativeStats,
                $weightedStats,
                $akmIpk,
                $akmSksTotal,
                false
            );

            [$krsCourses, $khsCourses] = $this->mergeKrsAndKhsCourses(
                $krs['courses'] ?? null,
                $khs['courses'] ?? null
            );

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
                    'krs_courses' => $krsCourses,
                    'khs_courses' => $khsCourses,
                    'akm_status' => ($akm['status'] ?? '') ?: null,
                    'ips' => $resolvedIps,
                    'ipk' => $resolvedIpk,
                    'sks_semester' => $akm['sks_semester'] ?? ($krs['total_sks'] ?? null),
                    'sks_total' => $resolvedSksTotal,
                    'failed_course_count' => $khs['failed_count'] ?? 0,
                    'sks_lulus' => $khs['sks_lulus'] ?? null,
                    'synced_at' => $syncedAt,
                ]
            );
        }

        return [
            'total_local' => $localStudents->count(),
            'krs_submitted' => $krsSubmittedCount,
            'krs_not_submitted' => max(0, $localStudents->count() - $krsSubmittedCount),
            'akm_updated' => $akmUpdatedCount,
            'khs_updated' => $khsUpdatedCount,
            'khs_skipped' => $khsSkipped,
            'failed_courses_total' => $failedCoursesTotal,
        ];
        } finally {
            $this->syncDeadline = null;
        }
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

        try {
            $khsRows = $this->fetchPaginated($setting, $token, 'GetRekapKHSMahasiswa', "nim = '{$safeNim}'");
        } catch (\Throwable $e) {
            $khsRows = [];
        }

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
                    'kode' => trim((string) ($row['kode_mata_kuliah'] ?? $row['kode_mk'] ?? '')),
                    'nama' => (string) ($row['nama_mata_kuliah'] ?? ''),
                    'sks' => max(0, $sks),
                    'kelas' => trim((string) ($row['nama_kelas_kuliah'] ?? $row['nama_kelas'] ?? '')),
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

        $khsByPeriod = [];
        $khsRawRowsByPeriod = [];
        foreach ($khsRows as $row) {
            $code = preg_replace('/[^0-9]/', '', (string) ($row['id_periode'] ?? $row['id_semester'] ?? ''));
            if (! preg_match('/^\d{4}[123]$/', $code)) {
                continue;
            }

            $khsRawRowsByPeriod[$code][] = $row;

            $sks = max(0, (int) round((float) ($row['sks_mata_kuliah'] ?? 0)));
            $huruf = trim((string) ($row['nilai_huruf'] ?? ''));
            $indeks = isset($row['nilai_indeks']) && is_numeric($row['nilai_indeks'])
                ? (float) $row['nilai_indeks']
                : null;
            $isFailed = self::isFailingGrade($huruf, $indeks);

            if (! isset($khsByPeriod[$code])) {
                $khsByPeriod[$code] = [
                    'courses' => [],
                    'by_code' => [],
                    'failed_count' => 0,
                    'sks_lulus' => 0,
                ];
            }

            $kode = trim((string) ($row['kode_mata_kuliah'] ?? $row['kode_mk'] ?? ''));
            $courseItem = [
                'kode' => $kode,
                'nama' => (string) ($row['nama_mata_kuliah'] ?? ''),
                'kelas' => trim((string) ($row['nama_kelas_kuliah'] ?? $row['nama_kelas'] ?? '')),
                'sks' => $sks,
                'nilai_huruf' => $huruf !== '' ? $huruf : null,
                'nilai_indeks' => $indeks,
                'is_failed' => $isFailed,
            ];

            if (count($khsByPeriod[$code]['courses']) < 30) {
                $khsByPeriod[$code]['courses'][] = $courseItem;
            }
            if ($kode !== '') {
                $khsByPeriod[$code]['by_code'][strtoupper($kode)] = $courseItem;
            }

            if ($isFailed) {
                $khsByPeriod[$code]['failed_count']++;
            } elseif ($huruf !== '' || $indeks !== null) {
                $khsByPeriod[$code]['sks_lulus'] += $sks;
            }
        }

        $registrasiId = '';
        foreach ($krsRows as $row) {
            $rid = trim((string) ($row['id_registrasi_mahasiswa'] ?? ''));
            if ($rid !== '') {
                $registrasiId = $rid;
                break;
            }
        }
        if ($registrasiId === '') {
            foreach ($akmRows as $row) {
                $rid = trim((string) ($row['id_registrasi_mahasiswa'] ?? ''));
                if ($rid !== '') {
                    $registrasiId = $rid;
                    break;
                }
            }
        }

        $transkripStats = null;
        if ($registrasiId !== '') {
            try {
                $safeRid = str_replace("'", "''", $registrasiId);
                $transkripRows = $this->fetchPaginated($setting, $token, 'GetTranskripMahasiswa', "id_registrasi_mahasiswa = '{$safeRid}'");
                $transkripStats = self::computeIpkFromGradeRows($transkripRows);
            } catch (\Throwable $e) {
                $transkripStats = null;
            }
        }

        $allCodes = array_values(array_unique(array_merge(array_keys($krsByPeriod), array_keys($akmByPeriod), array_keys($khsByPeriod))));
        sort($allCodes);

        $latestCode = ! empty($allCodes) ? end($allCodes) : null;
        $accumulatedKhsRows = [];
        $accumulatedSemesters = [];
        $syncedAt = now();
        $krsPeriods = 0;

        foreach ($allCodes as $code) {
            if (! empty($khsRawRowsByPeriod[$code])) {
                $accumulatedKhsRows = array_merge($accumulatedKhsRows, $khsRawRowsByPeriod[$code]);
            }

            $period = $this->resolveOrCreatePeriod($code);
            $krs = $krsByPeriod[$code] ?? null;
            $akm = $akmByPeriod[$code] ?? null;
            $khs = $khsByPeriod[$code] ?? null;
            $hasKrs = $krs !== null && $krs['course_count'] > 0;

            if ($hasKrs) {
                $krsPeriods++;
            }

            $cumulativeFromKhs = ! empty($accumulatedKhsRows)
                ? self::computeIpkFromGradeRows($accumulatedKhsRows)
                : null;
            $periodIpsFromKhs = ! empty($khsRawRowsByPeriod[$code])
                ? self::computeIpkFromGradeRows($khsRawRowsByPeriod[$code])
                : null;

            $akmIps = isset($akm['ips']) && $akm['ips'] > 0 ? (float) $akm['ips'] : null;
            $akmIpk = isset($akm['ipk']) && $akm['ipk'] > 0 ? (float) $akm['ipk'] : null;
            $akmSksTotal = isset($akm['sks_total']) && $akm['sks_total'] > 0 ? (int) $akm['sks_total'] : null;
            $periodSksSem = $akm['sks_semester'] ?? ($krs['total_sks'] ?? null);

            $isLatestOrActive = ($code === $latestCode) || (bool) $period->is_active;

            $resolvedIps = $periodIpsFromKhs['ipk'] ?? $akmIps;
            if ($periodSksSem !== null && (int) $periodSksSem > 0 && $resolvedIps !== null && $resolvedIps > 0) {
                $accumulatedSemesters[] = [
                    'sks' => (int) $periodSksSem,
                    'ips' => (float) $resolvedIps,
                ];
            }
            $weightedStats = self::computeWeightedIpkFromSemesters($accumulatedSemesters);

            [$resolvedIpk, $resolvedSksTotal] = self::resolveCumulativeIpk(
                $transkripStats,
                $cumulativeFromKhs,
                $weightedStats,
                $akmIpk,
                $akmSksTotal,
                $isLatestOrActive
            );

            [$krsCourses, $khsCourses] = $this->mergeKrsAndKhsCourses(
                $krs['courses'] ?? null,
                $khs['courses'] ?? null
            );

            StudentAcademicSnapshot::updateOrCreate(
                [
                    'academic_period_id' => $period->id,
                    'student_id' => $student->id,
                ],
                [
                    'nim' => $nim,
                    'feeder_registrasi_id' => ($krs['registrasi_id'] ?? '') ?: (($akm['registrasi_id'] ?? '') ?: ($registrasiId ?: null)),
                    'krs_submitted' => $hasKrs,
                    'krs_course_count' => $krs['course_count'] ?? 0,
                    'krs_total_sks' => $krs['total_sks'] ?? ($akm['sks_semester'] ?? 0),
                    'krs_courses' => $krsCourses,
                    'khs_courses' => $khsCourses,
                    'akm_status' => ($akm['status'] ?? '') ?: null,
                    'ips' => $resolvedIps,
                    'ipk' => $resolvedIpk,
                    'sks_semester' => $akm['sks_semester'] ?? ($krs['total_sks'] ?? null),
                    'sks_total' => $resolvedSksTotal,
                    'failed_course_count' => $khs['failed_count'] ?? 0,
                    'sks_lulus' => $khs['sks_lulus'] ?? null,
                    'synced_at' => $syncedAt,
                ]
            );
        }

        rsort($allCodes);

        return [
            'periods_synced' => count($allCodes),
            'krs_periods' => $krsPeriods,
            'period_codes' => $allCodes,
        ];
    }

    public function syncStudentStatuses(NeoFeederSetting $setting): array
    {
        @set_time_limit(180);
        $token = $this->getToken($setting);

        $localStudents = User::where('role', 'mahasiswa')
            ->whereNotNull('identifier')
            ->where('identifier', '!=', '')
            ->get();

        if ($localStudents->isEmpty()) {
            return [
                'matched' => 0,
                'deactivated' => 0,
                'profile_updated' => 0,
                'address_updated' => 0,
                'active_count' => 0,
            ];
        }

        $studentByNim = [];
        foreach ($localStudents as $student) {
            $key = strtolower(trim((string) $student->identifier));
            if ($key !== '') {
                $studentByNim[$key] = $student;
            }
        }

        $prodiIds = collect($setting->prodi_ids ?? [])
            ->map(fn ($id) => preg_replace('/[^A-Za-z0-9\-]/', '', (string) $id))
            ->filter()
            ->values()
            ->all();

        $useProdiBulk = ! empty($prodiIds);
        if ($useProdiBulk) {
            $quoted = implode(',', array_map(fn ($id) => "'{$id}'", $prodiIds));
            $rows = $this->fetchPaginated($setting, $token, 'GetListMahasiswa', "id_prodi IN ({$quoted})");
        } else {
            $nimChunks = $localStudents
                ->pluck('identifier')
                ->map(fn ($id) => trim((string) $id))
                ->filter()
                ->unique()
                ->chunk(150);

            $rows = $this->fetchByStudentNims(
                $setting,
                $token,
                'GetListMahasiswa',
                '1=1',
                $nimChunks
            );
        }

        // Fetch GetBiodataMahasiswa for matched id_mahasiswa values (for address, phone, birth_place/date)
        $matchedRowsByNim = [];
        $mahasiswaIds = [];
        foreach ($rows as $row) {
            $nim = strtolower(trim((string) ($row['nim'] ?? '')));
            if ($nim === '' || ! isset($studentByNim[$nim])) {
                continue;
            }
            $matchedRowsByNim[$nim] = $row;
            $idMhs = trim((string) ($row['id_mahasiswa'] ?? ''));
            if ($idMhs !== '') {
                $mahasiswaIds[$idMhs] = true;
            }
        }

        $biodataById = [];
        if (! empty($mahasiswaIds)) {
            foreach (array_chunk(array_keys($mahasiswaIds), 100) as $idChunk) {
                $quotedIds = implode(',', array_map(fn ($id) => "'" . str_replace("'", "''", $id) . "'", $idChunk));
                try {
                    $bioRows = $this->fetchPaginated($setting, $token, 'GetBiodataMahasiswa', "id_mahasiswa IN ({$quotedIds})");
                    foreach ($bioRows as $bio) {
                        $idMhs = trim((string) ($bio['id_mahasiswa'] ?? ''));
                        if ($idMhs !== '') {
                            $biodataById[$idMhs] = $bio;
                        }
                    }
                } catch (\Throwable $e) {
                    // Gracefully continue if GetBiodataMahasiswa is unavailable
                }
            }
        }

        $matched = 0;
        $deactivated = 0;
        $profileUpdated = 0;
        $addressUpdated = 0;
        $activeCount = 0;

        foreach ($matchedRowsByNim as $nim => $row) {
            $student = $studentByNim[$nim];
            $matched++;

            $idMhs = trim((string) ($row['id_mahasiswa'] ?? ''));
            $bio = $idMhs !== '' ? ($biodataById[$idMhs] ?? null) : null;

            $apply = $this->applyFeederStudentData($student, $row, $bio);
            if ($apply['deactivated']) {
                $deactivated++;
            }
            if ($student->is_active) {
                $activeCount++;
            }
            if ($apply['profile_updated']) {
                $profileUpdated++;
            }
            if ($apply['address_updated']) {
                $addressUpdated++;
            }
            if ($apply['dirty']) {
                $student->save();
            }
        }

        return [
            'matched' => $matched,
            'deactivated' => $deactivated,
            'profile_updated' => $profileUpdated,
            'address_updated' => $addressUpdated,
            'active_count' => $activeCount,
        ];
    }

    /**
     * Pull all students for a specific entry year (cohort) from Neo Feeder:
     * create missing student accounts and fill empty biodata/status on existing ones.
     *
     * @return array{year: int, total_feeder: int, created: int, updated_existing: int, skipped_existing: int, active_count: int, inactive_count: int}
     */
    public function importStudentsByCohort(NeoFeederSetting $setting, int $entryYear): array
    {
        if (! $setting->hasCredentials()) {
            throw new RuntimeException('Kredensial Web Service Neo Feeder belum dikonfigurasi.');
        }

        @set_time_limit(180);
        $token = $this->getToken($setting);

        $prodiIds = array_values(array_filter(array_map('trim', (array) ($setting->prodi_ids ?? []))));
        $filterParts = ["id_periode LIKE '{$entryYear}%'"];
        if (! empty($prodiIds)) {
            $quoted = implode(',', array_map(fn ($id) => "'{$id}'", $prodiIds));
            $filterParts[] = "id_prodi IN ({$quoted})";
        }
        $filterSql = implode(' AND ', $filterParts);

        $rows = $this->fetchPaginated($setting, $token, 'GetListMahasiswa', $filterSql);

        // Filter strictly in PHP in case Feeder mock/server returns broader rows
        $cohortRows = [];
        $mahasiswaIds = [];
        foreach ($rows as $row) {
            $nim = trim((string) ($row['nim'] ?? ''));
            if ($nim === '') {
                continue;
            }

            $periodDigits = preg_replace('/[^0-9]/', '', (string) ($row['id_periode'] ?? ''));
            if (strlen($periodDigits) >= 4 && (int) substr($periodDigits, 0, 4) !== $entryYear) {
                continue;
            }

            $nimKey = strtolower($nim);
            $cohortRows[$nimKey] = $row;

            $idMhs = trim((string) ($row['id_mahasiswa'] ?? ''));
            if ($idMhs !== '') {
                $mahasiswaIds[$idMhs] = true;
            }
        }

        $biodataById = [];
        if (! empty($mahasiswaIds)) {
            $idChunks = array_chunk(array_keys($mahasiswaIds), 100);
            foreach ($idChunks as $chunk) {
                $quotedIds = implode(',', array_map(fn ($id) => "'" . addslashes((string) $id) . "'", $chunk));
                $bioRows = $this->fetchPaginated($setting, $token, 'GetBiodataMahasiswa', "id_mahasiswa IN ({$quotedIds})");
                foreach ($bioRows as $bio) {
                    $idMhs = trim((string) ($bio['id_mahasiswa'] ?? ''));
                    if ($idMhs !== '') {
                        $biodataById[$idMhs] = $bio;
                    }
                }
            }
        }

        $existingByNim = User::query()
            ->whereNotNull('identifier')
            ->where('identifier', '!=', '')
            ->get()
            ->keyBy(fn (User $u) => strtolower(trim((string) $u->identifier)));

        $usedEmails = User::query()
            ->whereNotNull('email')
            ->pluck('email')
            ->map(fn ($e) => strtolower(trim((string) $e)))
            ->flip()
            ->all();

        $usedUsernames = User::query()
            ->whereNotNull('username')
            ->pluck('username')
            ->map(fn ($u) => strtolower(trim((string) $u)))
            ->flip()
            ->all();

        $created = 0;
        $updatedExisting = 0;
        $skippedExisting = 0;
        $activeCount = 0;
        $inactiveCount = 0;

        foreach ($cohortRows as $nimKey => $row) {
            $nim = trim((string) ($row['nim'] ?? ''));
            $idMhs = trim((string) ($row['id_mahasiswa'] ?? ''));
            $bio = $idMhs !== '' ? ($biodataById[$idMhs] ?? null) : null;

            $existing = $existingByNim->get($nimKey);
            if ($existing) {
                $apply = $this->applyFeederStudentData($existing, $row, $bio, $entryYear);
                if ($apply['dirty']) {
                    $existing->save();
                    $updatedExisting++;
                } else {
                    $skippedExisting++;
                }

                if ($existing->is_active) {
                    $activeCount++;
                } else {
                    $inactiveCount++;
                }
                continue;
            }

            [$statusLabel, $isExitStatus] = $this->parsePddiktiStatus($row['nama_status_mahasiswa'] ?? null);
            $isActive = ! $isExitStatus;

            $feederEmail = strtolower(trim((string) ($bio['email'] ?? '')));
            if ($feederEmail !== '' && filter_var($feederEmail, FILTER_VALIDATE_EMAIL) && ! isset($usedEmails[$feederEmail])) {
                $email = $feederEmail;
            } else {
                $baseEmail = strtolower(preg_replace('/[^a-zA-Z0-9._-]/', '', $nim)) . '@student.unsub.ac.id';
                $email = $baseEmail;
                $suffix = 1;
                while (isset($usedEmails[$email])) {
                    $email = strtolower(preg_replace('/[^a-zA-Z0-9._-]/', '', $nim)) . "+{$suffix}@student.unsub.ac.id";
                    $suffix++;
                }
            }
            $usedEmails[$email] = true;

            $username = ! isset($usedUsernames[$nimKey]) ? $nim : null;
            if ($username !== null) {
                $usedUsernames[$nimKey] = true;
            }

            $name = trim((string) ($row['nama_mahasiswa'] ?? ''));
            if ($name === '') {
                $name = 'Mahasiswa ' . $nim;
            }

            $student = new User([
                'name' => $name,
                'email' => $email,
                'username' => $username,
                'password' => \Illuminate\Support\Facades\Hash::make($nim),
                'role' => 'mahasiswa',
                'identifier' => $nim,
                'is_active' => $isActive,
                'pddikti_status' => $statusLabel,
                'entry_year' => $entryYear,
            ]);

            $this->applyFeederStudentData($student, $row, $bio, $entryYear);
            $student->save();

            $created++;
            if ($student->is_active) {
                $activeCount++;
            } else {
                $inactiveCount++;
            }
        }

        return [
            'year' => $entryYear,
            'total_feeder' => count($cohortRows),
            'created' => $created,
            'updated_existing' => $updatedExisting,
            'skipped_existing' => $skippedExisting,
            'active_count' => $activeCount,
            'inactive_count' => $inactiveCount,
        ];
    }

    /**
     * @return array{0: ?string, 1: bool}
     */
    private function parsePddiktiStatus(?string $rawStatus): array
    {
        $raw = trim((string) $rawStatus);
        if ($raw === '') {
            return [null, false];
        }

        $lower = mb_strtolower($raw);
        $exitKeywords = ['lulus', 'dikeluarkan', 'mengundurkan', 'pengunduran', 'drop', 'wafat', 'meninggal', 'mutasi', 'putus', 'hilang'];
        $isExitStatus = false;
        foreach ($exitKeywords as $kw) {
            if (str_contains($lower, $kw)) {
                $isExitStatus = true;
                break;
            }
        }

        $normalized = mb_convert_case($lower, MB_CASE_TITLE, 'UTF-8');

        return [$normalized, $isExitStatus];
    }

    /**
     * Apply PDDIKTI status and fill only blank profile/biodata fields on a User model.
     *
     * @return array{dirty: bool, deactivated: bool, profile_updated: bool, address_updated: bool}
     */
    private function applyFeederStudentData(User $student, array $row, ?array $bio, ?int $fallbackYear = null): array
    {
        $dirty = false;
        $deactivated = false;
        $profileUpdated = false;
        $addressUpdated = false;

        [$statusLabel, $isExitStatus] = $this->parsePddiktiStatus($row['nama_status_mahasiswa'] ?? null);
        if ($statusLabel !== null && $student->pddikti_status !== $statusLabel) {
            $student->pddikti_status = $statusLabel;
            $dirty = true;
        }

        if ($isExitStatus && $student->is_active) {
            $student->is_active = false;
            $deactivated = true;
            $dirty = true;
        } elseif ($statusLabel !== null && ! $isExitStatus && str_contains(mb_strtolower($statusLabel), 'aktif') && ! str_contains(mb_strtolower($statusLabel), 'non') && ! $student->is_active) {
            $student->is_active = true;
            $dirty = true;
        }

        $feederProdi = trim((string) ($row['nama_program_studi'] ?? ''));
        if (empty($student->study_program) && $feederProdi !== '') {
            $student->study_program = $feederProdi;
            $profileUpdated = true;
            $dirty = true;
        }

        $feederPeriod = preg_replace('/[^0-9]/', '', (string) ($row['id_periode'] ?? ''));
        if (empty($student->entry_year)) {
            $year = strlen($feederPeriod) >= 4 ? (int) substr($feederPeriod, 0, 4) : ($fallbackYear ?? 0);
            if ($year >= 2000 && $year <= 2100) {
                $student->entry_year = $year;
                $profileUpdated = true;
                $dirty = true;
            }
        }

        if ($bio) {
            if (empty($student->address)) {
                $formattedAddress = $this->formatFeederAddress($bio);
                if ($formattedAddress !== null) {
                    $student->address = $formattedAddress;
                    $addressUpdated = true;
                    $profileUpdated = true;
                    $dirty = true;
                }
            }

            $hp = trim((string) ($bio['handphone'] ?? ''));
            if (empty($student->phone_number) && strlen(preg_replace('/\D/', '', $hp)) >= 8) {
                $student->phone_number = $hp;
                $profileUpdated = true;
                $dirty = true;
            }

            $telp = trim((string) ($bio['telepon'] ?? ''));
            if (empty($student->home_phone) && strlen(preg_replace('/\D/', '', $telp)) >= 6) {
                $student->home_phone = $telp;
                $profileUpdated = true;
                $dirty = true;
            }

            $birthPlace = trim((string) ($bio['tempat_lahir'] ?? ''));
            if (empty($student->birth_place) && $birthPlace !== '') {
                $student->birth_place = $birthPlace;
                $profileUpdated = true;
                $dirty = true;
            }

            $birthDateRaw = trim((string) ($bio['tanggal_lahir'] ?? ''));
            if (empty($student->birth_date) && $birthDateRaw !== '') {
                try {
                    $student->birth_date = \Carbon\Carbon::parse($birthDateRaw)->toDateString();
                    $profileUpdated = true;
                    $dirty = true;
                } catch (\Throwable $e) {
                    // Ignore unparseable dates
                }
            }
        }

        return [
            'dirty' => $dirty,
            'deactivated' => $deactivated,
            'profile_updated' => $profileUpdated,
            'address_updated' => $addressUpdated,
        ];
    }

    private function formatFeederAddress(array $bio): ?string
    {
        $parts = [];

        $jalan = trim((string) ($bio['jalan'] ?? ''));
        if ($jalan !== '' && $jalan !== '-') {
            $parts[] = $jalan;
        }

        $dusun = trim((string) ($bio['dusun'] ?? ''));
        if ($dusun !== '' && $dusun !== '-') {
            $parts[] = $dusun;
        }

        $rt = trim((string) ($bio['rt'] ?? ''));
        $rw = trim((string) ($bio['rw'] ?? ''));
        if ($rt !== '' || $rw !== '') {
            $rtLabel = $rt !== '' ? str_pad($rt, 3, '0', STR_PAD_LEFT) : '000';
            $rwLabel = $rw !== '' ? str_pad($rw, 3, '0', STR_PAD_LEFT) : '000';
            $parts[] = "RT {$rtLabel}/RW {$rwLabel}";
        }

        $kelurahan = trim((string) ($bio['kelurahan'] ?? ''));
        if ($kelurahan !== '' && $kelurahan !== '-') {
            $parts[] = $kelurahan;
        }

        $wilayah = trim((string) ($bio['nama_wilayah'] ?? ''));
        if ($wilayah !== '' && $wilayah !== '-') {
            $parts[] = $wilayah;
        }

        $kodePos = trim((string) ($bio['kode_pos'] ?? ''));
        if ($kodePos !== '' && $kodePos !== '0' && $kodePos !== '-') {
            $parts[] = $kodePos;
        }

        $joined = implode(', ', $parts);

        return $joined !== '' ? $joined : null;
    }

    public function syncMultiplePeriods(NeoFeederSetting $setting, array $periodCodes): array
    {
        @set_time_limit(180);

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

        $token = $this->getToken($setting);
        $totalKrsRows = 0;
        $syncedPeriods = [];

        foreach ($codes as $code) {
            $period = $this->resolveOrCreatePeriod($code);
            $result = $this->syncPeriod($setting, $period, $token);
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

    private function fetchPaginated(NeoFeederSetting $setting, string $token, string $act, string $filter, int $limit = 200, int $maxPages = 50): array
    {
        $all = [];

        for ($page = 0; $page < $maxPages; $page++) {
            if ($page > 0 && $this->syncDeadline !== null && ($this->syncDeadline - microtime(true)) < 12.0) {
                break;
            }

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

    /**
     * Pull thesis/skripsi titles from Neo Feeder Aktivitas Mahasiswa for a given year
     * into ThesisRepository with 3-layer deduplication (type filter, normalized NIM, normalized title).
     *
     * @return array{year: int, activities_found: int, created: int, updated_existing: int, skipped_duplicate: int}
     */
    public function syncThesisTitlesByYear(NeoFeederSetting $setting, int $year): array
    {
        if (! $setting->hasCredentials()) {
            throw new RuntimeException('Kredensial Web Service Neo Feeder belum dikonfigurasi.');
        }

        @set_time_limit(180);
        $token = $this->getToken($setting);

        $prodiIds = array_values(array_filter(array_map('trim', (array) ($setting->prodi_ids ?? []))));
        $filterParts = ["id_semester LIKE '{$year}%'"];
        if (! empty($prodiIds)) {
            $quoted = implode(',', array_map(fn ($id) => "'{$id}'", $prodiIds));
            $filterParts[] = "id_prodi IN ({$quoted})";
        }
        $filterSql = implode(' AND ', $filterParts);

        $activities = $this->fetchPaginated($setting, $token, 'GetListAktivitasMahasiswa', $filterSql);

        // Layer 1: Keep only Skripsi / Tugas Akhir activities with non-empty title
        $thesisActivities = [];
        foreach ($activities as $act) {
            $idAktivitas = trim((string) ($act['id_aktivitas'] ?? ''));
            $judul = trim((string) preg_replace('/\s+/', ' ', (string) ($act['judul'] ?? '')));
            $jenis = mb_strtolower(trim((string) ($act['nama_jenis_aktivitas'] ?? '')));

            if ($idAktivitas === '' || $judul === '') {
                continue;
            }

            if (! str_contains($jenis, 'skripsi') && ! str_contains($jenis, 'tugas akhir')) {
                continue;
            }

            $thesisActivities[$idAktivitas] = [
                'id_aktivitas' => $idAktivitas,
                'judul' => $judul,
            ];
        }

        if (empty($thesisActivities)) {
            return [
                'year' => $year,
                'activities_found' => 0,
                'created' => 0,
                'updated_existing' => 0,
                'skipped_duplicate' => 0,
            ];
        }

        $membersByActivity = [];
        $advisorsByActivity = [];
        $activityChunks = array_chunk(array_keys($thesisActivities), 100);

        foreach ($activityChunks as $chunk) {
            $quotedIds = implode(',', array_map(fn ($id) => "'" . addslashes((string) $id) . "'", $chunk));

            $memberRows = $this->fetchPaginated($setting, $token, 'GetListAnggotaAktivitasMahasiswa', "id_aktivitas IN ({$quotedIds})");
            foreach ($memberRows as $mRow) {
                $actId = trim((string) ($mRow['id_aktivitas'] ?? ''));
                $nim = trim((string) ($mRow['nim'] ?? ''));
                if ($actId === '' || $nim === '') {
                    continue;
                }
                $membersByActivity[$actId][] = [
                    'nim' => $nim,
                    'nama' => trim((string) ($mRow['nama_mahasiswa'] ?? '')),
                ];
            }

            $advisorRows = $this->fetchPaginated($setting, $token, 'GetListBimbingMahasiswa', "id_aktivitas IN ({$quotedIds})");
            foreach ($advisorRows as $bRow) {
                $actId = trim((string) ($bRow['id_aktivitas'] ?? ''));
                $namaDosen = trim((string) ($bRow['nama_dosen'] ?? ''));
                if ($actId === '' || $namaDosen === '') {
                    continue;
                }
                $order = (int) ($bRow['pembimbing_ke'] ?? 0);
                $advisorsByActivity[$actId][] = [
                    'order' => $order > 0 ? $order : 99,
                    'name' => $namaDosen,
                ];
            }
        }

        // Load existing ThesisRepository maps for normalized NIM & normalized title deduplication
        $existingByNormNim = [];
        $existingByNormTitle = [];
        foreach (\App\Models\ThesisRepository::all() as $repo) {
            $normNim = $this->normalizeAlnum((string) $repo->identifier);
            if ($normNim !== '' && ! isset($existingByNormNim[$normNim])) {
                $existingByNormNim[$normNim] = $repo;
            }
            $normTitle = $this->normalizeTitleForDedup((string) $repo->title);
            if ($normTitle !== '' && ! isset($existingByNormTitle[$normTitle])) {
                $existingByNormTitle[$normTitle] = true;
            }
        }

        $created = 0;
        $updatedExisting = 0;
        $skippedDuplicate = 0;

        foreach ($thesisActivities as $actId => $actData) {
            $members = $membersByActivity[$actId] ?? [];
            if (empty($members)) {
                continue;
            }

            $actAdvisors = $advisorsByActivity[$actId] ?? [];
            usort($actAdvisors, fn ($a, $b) => $a['order'] <=> $b['order']);
            $p1 = $actAdvisors[0]['name'] ?? null;
            $p2 = $actAdvisors[1]['name'] ?? null;

            foreach ($members as $member) {
                $nim = $member['nim'];
                $nama = $member['nama'] !== '' ? $member['nama'] : ('Mahasiswa ' . $nim);
                $normNim = $this->normalizeAlnum($nim);
                $normTitle = $this->normalizeTitleForDedup($actData['judul']);

                // Layer 2: Existing normalized NIM -> never overwrite title/PDF, only fill blank advisors
                if ($normNim !== '' && isset($existingByNormNim[$normNim])) {
                    $existingRepo = $existingByNormNim[$normNim];
                    $dirty = false;
                    if (empty($existingRepo->pembimbing1) && $p1 !== null) {
                        $existingRepo->pembimbing1 = $p1;
                        $dirty = true;
                    }
                    if (empty($existingRepo->pembimbing2) && $p2 !== null) {
                        $existingRepo->pembimbing2 = $p2;
                        $dirty = true;
                    }
                    if ($dirty) {
                        $existingRepo->save();
                        $updatedExisting++;
                    } else {
                        $skippedDuplicate++;
                    }
                    continue;
                }

                // Layer 3: Existing normalized title -> skip duplicate
                if ($normTitle !== '' && isset($existingByNormTitle[$normTitle])) {
                    $skippedDuplicate++;
                    continue;
                }

                $repo = \App\Models\ThesisRepository::create([
                    'identifier' => $nim,
                    'name' => $nama,
                    'year' => \App\Models\ThesisRepository::extractYearFromIdentifier($nim) ?? $year,
                    'title' => $actData['judul'],
                    'pembimbing1' => $p1,
                    'pembimbing2' => $p2,
                ]);

                if ($normNim !== '') {
                    $existingByNormNim[$normNim] = $repo;
                }
                if ($normTitle !== '') {
                    $existingByNormTitle[$normTitle] = true;
                }
                $created++;
            }
        }

        return [
            'year' => $year,
            'activities_found' => count($thesisActivities),
            'created' => $created,
            'updated_existing' => $updatedExisting,
            'skipped_duplicate' => $skippedDuplicate,
        ];
    }

    private function normalizeAlnum(string $value): string
    {
        return (string) preg_replace('/[^a-z0-9]/', '', mb_strtolower(trim($value)));
    }

    private function normalizeTitleForDedup(string $title): string
    {
        return trim((string) preg_replace('/[^a-z0-9]+/', ' ', mb_strtolower(trim($title))));
    }

    /**
     * Merge KRS (kode, kelas) and KHS (nilai_huruf, nilai_indeks, is_failed) in both directions
     * by normalized course code or normalized course name.
     *
     * @return array{0: ?array, 1: ?array}
     */
    private function mergeKrsAndKhsCourses(?array $krsCourses, ?array $khsCourses): array
    {
        $krsByCode = [];
        $krsByName = [];
        if (is_array($krsCourses)) {
            foreach ($krsCourses as $kc) {
                $cKey = strtoupper(trim((string) ($kc['kode'] ?? '')));
                $nKey = preg_replace('/\s+/', ' ', mb_strtolower(trim((string) ($kc['nama'] ?? ''))));
                if ($cKey !== '') {
                    $krsByCode[$cKey] = $kc;
                }
                if ($nKey !== '') {
                    $krsByName[$nKey] = $kc;
                }
            }
        }

        $khsByCode = [];
        $khsByName = [];
        if (is_array($khsCourses)) {
            foreach ($khsCourses as $kh) {
                $cKey = strtoupper(trim((string) ($kh['kode'] ?? '')));
                $nKey = preg_replace('/\s+/', ' ', mb_strtolower(trim((string) ($kh['nama'] ?? ''))));
                if ($cKey !== '') {
                    $khsByCode[$cKey] = $kh;
                }
                if ($nKey !== '') {
                    $khsByName[$nKey] = $kh;
                }
            }
        }

        if (is_array($krsCourses) && (! empty($khsByCode) || ! empty($khsByName))) {
            $krsCourses = array_map(function ($course) use ($khsByCode, $khsByName) {
                $cKey = strtoupper(trim((string) ($course['kode'] ?? '')));
                $nKey = preg_replace('/\s+/', ' ', mb_strtolower(trim((string) ($course['nama'] ?? ''))));
                $graded = ($cKey !== '' ? ($khsByCode[$cKey] ?? null) : null)
                    ?? ($nKey !== '' ? ($khsByName[$nKey] ?? null) : null);

                if ($graded) {
                    $course['nilai_huruf'] = $graded['nilai_huruf'];
                    $course['nilai_indeks'] = $graded['nilai_indeks'];
                    $course['is_failed'] = $graded['is_failed'];
                }

                return $course;
            }, $krsCourses);
        }

        if (is_array($khsCourses) && (! empty($krsByCode) || ! empty($krsByName))) {
            $khsCourses = array_map(function ($course) use ($krsByCode, $krsByName) {
                $cKey = strtoupper(trim((string) ($course['kode'] ?? '')));
                $nKey = preg_replace('/\s+/', ' ', mb_strtolower(trim((string) ($course['nama'] ?? ''))));
                $krsItem = ($cKey !== '' ? ($krsByCode[$cKey] ?? null) : null)
                    ?? ($nKey !== '' ? ($krsByName[$nKey] ?? null) : null);

                if ($krsItem) {
                    if (empty($course['kode']) && ! empty($krsItem['kode'])) {
                        $course['kode'] = $krsItem['kode'];
                    }
                    if (empty($course['kelas']) && ! empty($krsItem['kelas'])) {
                        $course['kelas'] = $krsItem['kelas'];
                    }
                }

                return $course;
            }, $khsCourses);
        }

        return [$krsCourses, $khsCourses];
    }

    /**
     * Tarik rekap kelas kuliah & realisasi tatap muka dosen (GetListAktivitasAjarDosen)
     * dari Neo Feeder PDDIKTI untuk keperluan audit perbandingan Feeder vs LMS.
     */
    public function syncTeachingRealizationsForPeriod(NeoFeederSetting $setting, \App\Models\AcademicPeriod $period): array
    {
        if (! $setting->hasCredentials()) {
            throw new RuntimeException('Kredensial Web Service Neo Feeder belum dikonfigurasi.');
        }

        $periodCode = trim((string) ($period->code ?? ''));
        if ($periodCode === '') {
            throw new RuntimeException('Kode semester pada periode akademik belum diisi.');
        }

        @set_time_limit(180);
        $token = $this->getToken($setting);

        $prodiIds = array_values(array_filter(array_map('trim', (array) ($setting->prodi_ids ?? []))));
        $filterParts = ["id_semester = '{$periodCode}'"];
        if (! empty($prodiIds)) {
            $quoted = implode(',', array_map(fn ($id) => "'" . addslashes($id) . "'", $prodiIds));
            $filterParts[] = "id_prodi IN ({$quoted})";
        }
        $filterSql = implode(' AND ', $filterParts);

        $classes = $this->fetchPaginated($setting, $token, 'GetListKelasKuliah', $filterSql);
        $classIds = array_values(array_filter(array_map(fn ($c) => trim((string) ($c['id_kelas_kuliah'] ?? '')), $classes)));

        $teachingRows = [];
        if (! empty($classIds)) {
            $teachingAct = 'GetDosenPengajarKelasKuliah';
            foreach (array_chunk($classIds, 80) as $chunk) {
                $quotedIds = implode(',', array_map(fn ($id) => "'" . addslashes($id) . "'", $chunk));
                $chunkFilter = "id_kelas_kuliah IN ({$quotedIds})";
                try {
                    $rows = $this->fetchPaginated($setting, $token, $teachingAct, $chunkFilter);
                } catch (\Throwable $e) {
                    if ($teachingAct === 'GetDosenPengajarKelasKuliah') {
                        $teachingAct = 'GetAktivitasMengajarDosen';
                        $rows = $this->fetchPaginated($setting, $token, $teachingAct, $chunkFilter);
                    } else {
                        throw $e;
                    }
                }
                foreach ($rows as $row) {
                    $teachingRows[] = $row;
                }
            }
        }

        // Group dosen ajar by id_kelas_kuliah (take max realisasi & join lecturer names)
        $teachingByClass = [];
        foreach ($teachingRows as $t) {
            $idKelas = trim((string) ($t['id_kelas_kuliah'] ?? ''));
            if ($idKelas === '') {
                continue;
            }
            $rencana = (int) ($t['rencana_minggu_pertemuan'] ?? 0);
            $realisasi = (int) ($t['realisasi_minggu_pertemuan'] ?? 0);
            $namaDosen = trim((string) ($t['nama_dosen'] ?? ''));
            $nidn = trim((string) ($t['nidn'] ?? ''));

            if (! isset($teachingByClass[$idKelas])) {
                $teachingByClass[$idKelas] = [
                    'rencana' => $rencana,
                    'realisasi' => $realisasi,
                    'dosen' => [],
                    'nidn' => $nidn,
                ];
            } else {
                $teachingByClass[$idKelas]['rencana'] = max($teachingByClass[$idKelas]['rencana'], $rencana);
                $teachingByClass[$idKelas]['realisasi'] = max($teachingByClass[$idKelas]['realisasi'], $realisasi);
                if ($teachingByClass[$idKelas]['nidn'] === '' && $nidn !== '') {
                    $teachingByClass[$idKelas]['nidn'] = $nidn;
                }
            }

            if ($namaDosen !== '' && ! in_array($namaDosen, $teachingByClass[$idKelas]['dosen'], true)) {
                $teachingByClass[$idKelas]['dosen'][] = $namaDosen;
            }
        }

        $now = now();
        $synced = 0;

        foreach ($classes as $cls) {
            $idKelas = trim((string) ($cls['id_kelas_kuliah'] ?? ''));
            if ($idKelas === '') {
                continue;
            }
            $tInfo = $teachingByClass[$idKelas] ?? null;
            $rencana = ($tInfo && $tInfo['rencana'] > 0) ? $tInfo['rencana'] : 16;
            $realisasi = $tInfo ? $tInfo['realisasi'] : 0;

            \App\Models\FeederCourseRealization::updateOrCreate(
                [
                    'semester_code' => $periodCode,
                    'id_kelas_kuliah' => $idKelas,
                ],
                [
                    'academic_period_id' => $period->id,
                    'id_prodi' => trim((string) ($cls['id_prodi'] ?? '')) ?: null,
                    'kode_mata_kuliah' => trim((string) ($cls['kode_mata_kuliah'] ?? '')) ?: null,
                    'nama_mata_kuliah' => trim((string) ($cls['nama_mata_kuliah'] ?? '-')),
                    'nama_kelas_kuliah' => trim((string) ($cls['nama_kelas_kuliah'] ?? '')) ?: null,
                    'sks_mk' => isset($cls['sks']) ? (float) $cls['sks'] : (isset($cls['sks_mk']) ? (float) $cls['sks_mk'] : null),
                    'nidn' => $tInfo['nidn'] ?? null,
                    'nama_dosen' => ! empty($tInfo['dosen']) ? implode(', ', $tInfo['dosen']) : (trim((string) ($cls['nama_dosen'] ?? '')) ?: null),
                    'rencana_minggu_pertemuan' => $rencana,
                    'realisasi_minggu_pertemuan' => $realisasi,
                    'synced_at' => $now,
                ]
            );
            $synced++;
        }

        return [
            'semester_code' => $periodCode,
            'classes_found' => count($classes),
            'teaching_rows_found' => count($teachingRows),
            'synced' => $synced,
            'synced_at' => $now->toIso8601String(),
        ];
    }

    /**
     * Compute cumulative IPK from per-semester SKS and IPS snapshots (weighted average fallback).
     */
    public static function computeWeightedIpkFromSemesters(array $semesterStats): ?array
    {
        $totalSks = 0;
        $totalPoints = 0.0;
        $minIps = null;
        $semesterCount = 0;

        foreach ($semesterStats as $row) {
            if (! is_array($row)) {
                continue;
            }

            $sks = isset($row['sks']) ? (int) $row['sks'] : 0;
            $ips = isset($row['ips']) && is_numeric($row['ips']) ? (float) $row['ips'] : 0.0;

            if ($sks <= 0 || $ips <= 0) {
                continue;
            }

            $totalSks += $sks;
            $totalPoints += $sks * $ips;
            $minIps = $minIps === null ? $ips : min($minIps, $ips);
            $semesterCount++;
        }

        if ($totalSks <= 0) {
            return null;
        }

        return [
            'ipk' => round($totalPoints / $totalSks, 2),
            'sks_total' => $totalSks,
            'min_ips' => $minIps,
            'semester_count' => $semesterCount,
        ];
    }

    /**
     * Resolve the most reliable cumulative IPK and reject mathematically stale/ungraded values
     * (e.g. cumulative IPK lower than the lowest individual semester IPS minus rounding tolerance).
     */
    public static function resolveCumulativeIpk(
        ?array $transkripStats,
        ?array $khsCumulativeStats,
        ?array $weightedStats,
        ?float $akmIpk,
        ?int $akmSksTotal,
        bool $isLatestOrActive
    ): array {
        $hasSanityFloor = $weightedStats !== null
            && ($weightedStats['semester_count'] ?? 0) >= 2
            && isset($weightedStats['min_ips']);
        $sanityFloor = $hasSanityFloor ? ((float) $weightedStats['min_ips'] - 0.10) : null;

        $passesSanity = static function (?float $candidate) use ($sanityFloor): bool {
            if ($candidate === null || $candidate <= 0) {
                return false;
            }

            return $sanityFloor === null || $candidate >= $sanityFloor;
        };

        $minCoveredSks = max(1, ($akmSksTotal ?? 0) - 6);

        if (
            $isLatestOrActive
            && $transkripStats !== null
            && ($transkripStats['sks_total'] ?? 0) > 0
            && $passesSanity((float) $transkripStats['ipk'])
        ) {
            return [(float) $transkripStats['ipk'], (int) $transkripStats['sks_total']];
        }

        if (
            $khsCumulativeStats !== null
            && ($khsCumulativeStats['sks_total'] ?? 0) >= $minCoveredSks
            && $passesSanity((float) $khsCumulativeStats['ipk'])
        ) {
            return [(float) $khsCumulativeStats['ipk'], (int) $khsCumulativeStats['sks_total']];
        }

        if ($weightedStats !== null && ($weightedStats['sks_total'] ?? 0) >= $minCoveredSks) {
            return [(float) $weightedStats['ipk'], (int) $weightedStats['sks_total']];
        }

        // If other candidates failed the sanity floor (e.g. ungraded active SKS dragged IPK down),
        // prefer the weighted semester IPK even when SKS coverage is slightly behind AKM.
        if (
            $hasSanityFloor
            && ($akmIpk === null || ! $passesSanity($akmIpk))
        ) {
            return [(float) $weightedStats['ipk'], max((int) $weightedStats['sks_total'], (int) ($akmSksTotal ?? 0))];
        }

        return [$akmIpk, $akmSksTotal];
    }

    /**
     * Recalculate cumulative IPK across existing local snapshots without contacting Neo Feeder.
     */
    public function recalculateLocalIpk(?int $academicPeriodId = null): array
    {
        $snapshotsByStudent = StudentAcademicSnapshot::query()
            ->with('academicPeriod:id,code')
            ->orderBy('student_id')
            ->get([
                'id',
                'student_id',
                'academic_period_id',
                'sks_semester',
                'krs_total_sks',
                'sks_total',
                'ips',
                'ipk',
                'khs_courses',
            ])
            ->groupBy('student_id');

        $studentsChecked = 0;
        $studentsUpdated = 0;
        $snapshotsUpdated = 0;

        foreach ($snapshotsByStudent as $studentSnapshots) {
            $studentsChecked++;
            $studentHadUpdate = false;

            $sorted = $studentSnapshots->sortBy(function (StudentAcademicSnapshot $snap) {
                $norm = preg_replace('/[^0-9]/', '', (string) ($snap->academicPeriod?->code ?? ''));

                return $norm !== '' ? $norm : str_pad((string) $snap->academic_period_id, 10, '0', STR_PAD_LEFT);
            })->values();

            $accumulatedKhsRows = [];
            $accumulatedSemesters = [];

            foreach ($sorted as $snap) {
                if (is_array($snap->khs_courses) && ! empty($snap->khs_courses)) {
                    foreach ($snap->khs_courses as $c) {
                        if (is_array($c)) {
                            $accumulatedKhsRows[] = [
                                'kode_mata_kuliah' => $c['kode'] ?? '',
                                'nama_mata_kuliah' => $c['nama'] ?? '',
                                'sks_mata_kuliah' => $c['sks'] ?? 0,
                                'nilai_huruf' => $c['nilai_huruf'] ?? '',
                                'nilai_indeks' => $c['nilai_indeks'] ?? null,
                            ];
                        }
                    }
                }

                $semSks = ($snap->sks_semester !== null && (int) $snap->sks_semester > 0)
                    ? (int) $snap->sks_semester
                    : (($snap->krs_total_sks !== null && (int) $snap->krs_total_sks > 0) ? (int) $snap->krs_total_sks : 0);
                $semIps = $snap->ips !== null ? (float) $snap->ips : 0.0;

                if ($semSks > 0 && $semIps > 0) {
                    $accumulatedSemesters[] = [
                        'sks' => $semSks,
                        'ips' => $semIps,
                    ];
                }

                if ($academicPeriodId !== null && (int) $snap->academic_period_id !== $academicPeriodId) {
                    continue;
                }

                $khsCumulative = ! empty($accumulatedKhsRows)
                    ? self::computeIpkFromGradeRows($accumulatedKhsRows)
                    : null;
                $weightedStats = self::computeWeightedIpkFromSemesters($accumulatedSemesters);

                $currentIpk = $snap->ipk !== null ? (float) $snap->ipk : null;
                $currentSksTotal = $snap->sks_total !== null ? (int) $snap->sks_total : null;

                [$resolvedIpk, $resolvedSksTotal] = self::resolveCumulativeIpk(
                    null,
                    $khsCumulative,
                    $weightedStats,
                    $currentIpk,
                    $currentSksTotal,
                    false
                );

                $ipkChanged = $resolvedIpk !== null
                    && ($currentIpk === null || round($resolvedIpk, 2) !== round($currentIpk, 2));
                $sksChanged = $resolvedSksTotal !== null
                    && $resolvedSksTotal > 0
                    && $resolvedSksTotal !== ($currentSksTotal ?? 0);

                if ($ipkChanged || $sksChanged) {
                    $updates = [];
                    if ($ipkChanged) {
                        $updates['ipk'] = round($resolvedIpk, 2);
                    }
                    if ($sksChanged) {
                        $updates['sks_total'] = $resolvedSksTotal;
                    }

                    $snap->update($updates);
                    $snapshotsUpdated++;
                    $studentHadUpdate = true;
                }
            }

            if ($studentHadUpdate) {
                $studentsUpdated++;
            }
        }

        return [
            'students_checked' => $studentsChecked,
            'students_updated' => $studentsUpdated,
            'snapshots_updated' => $snapshotsUpdated,
        ];
    }

    /**
     * Compute cumulative IPK from Neo Feeder grade rows (GetTranskripMahasiswa / GetRekapKHSMahasiswa).
     * Deduplicates repeated courses by keeping the highest nilai_indeks per course key.
     */
    public static function computeIpkFromGradeRows(array $rows): ?array
    {
        $bestByCourse = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $sks = (int) round((float) ($row['sks_mata_kuliah'] ?? $row['sks_mk'] ?? $row['sks'] ?? 0));
            $huruf = strtoupper(trim((string) ($row['nilai_huruf'] ?? '')));
            $rawIndeks = $row['nilai_indeks'] ?? null;
            $indeks = is_numeric($rawIndeks) ? (float) $rawIndeks : null;

            if ($sks <= 0 || $indeks === null) {
                continue;
            }
            // Only explicit grade 'E' counts as 0.0; placeholders ('', '-', '0', 'T', 'K', etc.) are ungraded.
            if ($indeks <= 0.0 && $huruf !== 'E') {
                continue;
            }

            $keySource = trim((string) (
                ($row['id_matkul'] ?? '')
                ?: ($row['kode_mata_kuliah'] ?? '')
                ?: ($row['kode_mk'] ?? '')
                ?: ($row['nama_mata_kuliah'] ?? '')
            ));

            if ($keySource === '') {
                continue;
            }

            $courseKey = strtoupper($keySource);

            if (! isset($bestByCourse[$courseKey]) || $indeks > $bestByCourse[$courseKey]['indeks']) {
                $bestByCourse[$courseKey] = [
                    'sks' => $sks,
                    'indeks' => $indeks,
                ];
            }
        }

        $totalSks = 0;
        $totalPoints = 0.0;
        foreach ($bestByCourse as $item) {
            $totalSks += $item['sks'];
            $totalPoints += $item['sks'] * $item['indeks'];
        }

        if ($totalSks <= 0) {
            return null;
        }

        return [
            'ipk' => round($totalPoints / $totalSks, 2),
            'sks_total' => $totalSks,
            'course_count' => count($bestByCourse),
        ];
    }

    /**
     * Fetch GetTranskripMahasiswa rows grouped by id_registrasi_mahasiswa in safe batches.
     */
    protected function fetchTranskripByRegistrasiIds(NeoFeederSetting $setting, string $token, array $registrasiIds): array
    {
        $uniqueIds = array_values(array_unique(array_filter(array_map('trim', $registrasiIds))));
        if (empty($uniqueIds)) {
            return [];
        }

        $grouped = [];
        foreach (array_chunk($uniqueIds, 25) as $chunk) {
            $escaped = array_map(fn ($id) => "'" . str_replace("'", "''", $id) . "'", $chunk);
            $filter = 'id_registrasi_mahasiswa IN (' . implode(',', $escaped) . ')';

            try {
                $rows = $this->fetchPaginated($setting, $token, 'GetTranskripMahasiswa', $filter);
                foreach ($rows as $row) {
                    $rid = trim((string) ($row['id_registrasi_mahasiswa'] ?? ''));
                    if ($rid !== '') {
                        $grouped[$rid][] = $row;
                    }
                }
            } catch (\Throwable $e) {
                continue;
            }
        }

        return $grouped;
    }
}

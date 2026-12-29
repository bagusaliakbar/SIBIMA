<?php

namespace App\Services;

use App\Models\AcademicPeriod;
use App\Models\LmsStudentSnapshot;
use App\Models\StudentAcademicSnapshot;
use App\Models\User;
use Illuminate\Support\Collection;

class PerwalianEarlyWarningService
{
    /**
     * Analisis mahasiswa berisiko akademik (Early Warning System) pada periode tertentu.
     *
     * @param  array<int>|null  $studentIds  null = seluruh mahasiswa aktif
     * @return array{
     *     summary: array{total_at_risk: int, low_ipk_count: int, ips_drop_count: int, no_krs_count: int, critical_semester_count: int},
     *     students: Collection<int, array<string, mixed>>,
     *     by_student: array<int, array<string, mixed>>
     * }
     */
    public function analyze(?array $studentIds, ?int $periodId): array
    {
        $period = $periodId ? AcademicPeriod::find($periodId) : AcademicPeriod::activeFor('perwalian');
        $studentsQuery = User::query()
            ->where('role', 'mahasiswa')
            ->where('is_active', true)
            ->select(['id', 'name', 'identifier', 'entry_year', 'study_program', 'phone_number', 'avatar']);

        if ($studentIds !== null) {
            if (empty($studentIds)) {
                return $this->emptyResult();
            }
            $studentsQuery->whereIn('id', $studentIds);
        }

        $students = $studentsQuery->get()->keyBy('id');
        if ($students->isEmpty()) {
            return $this->emptyResult();
        }

        $allSnapshots = StudentAcademicSnapshot::with('academicPeriod:id,code,name,academic_year,semester,is_active')
            ->whereIn('student_id', $students->keys()->all())
            ->get()
            ->groupBy('student_id');

        $lmsSnapshots = $period
            ? LmsStudentSnapshot::where('academic_period_id', $period->id)
                ->whereIn('student_id', $students->keys()->all())
                ->get()
                ->keyBy('student_id')
            : collect();

        $periodHasSnapshots = $period
            ? StudentAcademicSnapshot::where('academic_period_id', $period->id)->exists()
            : false;

        $periodHasKrsSync = $period
            ? StudentAcademicSnapshot::where('academic_period_id', $period->id)
                ->where('krs_submitted', true)
                ->exists()
            : false;

        $summary = [
            'total_at_risk' => 0,
            'low_ipk_count' => 0,
            'ips_drop_count' => 0,
            'no_krs_count' => 0,
            'critical_semester_count' => 0,
            'repeat_course_count' => 0,
            'lms_passive_count' => 0,
        ];

        $flagged = collect();
        $byStudent = [];

        foreach ($students as $student) {
            $studentSnaps = ($allSnapshots->get($student->id) ?? collect())
                ->sortByDesc(fn ($s) => $s->academicPeriod?->code ?? '')
                ->values();

            $currentSnap = $period
                ? $studentSnaps->firstWhere('academic_period_id', $period->id)
                : $studentSnaps->first();

            $latestWithIpk = $studentSnaps->first(fn ($s) => $s->ipk !== null);
            $ipk = $currentSnap?->ipk !== null
                ? (float) $currentSnap->ipk
                : ($latestWithIpk?->ipk !== null ? (float) $latestWithIpk->ipk : null);

            $ipsSnaps = $studentSnaps->filter(fn ($s) => $s->ips !== null)->values();
            $latestIps = $ipsSnaps->get(0)?->ips !== null ? (float) $ipsSnaps->get(0)->ips : null;
            $prevIps = $ipsSnaps->get(1)?->ips !== null ? (float) $ipsSnaps->get(1)->ips : null;

            $reasons = [];
            $severityScore = 0;

            // 1. IPK < 2.00
            if ($ipk !== null && $ipk < 2.00) {
                $summary['low_ipk_count']++;
                $severityScore += 3;
                $reasons[] = [
                    'code' => 'low_ipk',
                    'label' => 'IPK ' . number_format($ipk, 2),
                    'severity' => 'high',
                ];
            }

            // 2. Penurunan IPS >= 0.50 dibanding semester sebelumnya
            if ($latestIps !== null && $prevIps !== null && ($prevIps - $latestIps) >= 0.50) {
                $drop = $prevIps - $latestIps;
                $summary['ips_drop_count']++;
                $severityScore += 2;
                $reasons[] = [
                    'code' => 'ips_drop',
                    'label' => 'IPS Turun -' . number_format($drop, 2),
                    'severity' => 'medium',
                ];
            }

            // 3. Belum KRS / Status Non-Aktif pada periode terpilih (jika periode sudah disinkron)
            if ($periodHasSnapshots) {
                $akmStatus = strtoupper(trim((string) ($currentSnap?->akm_status ?? '')));
                $isNonActive = $akmStatus !== '' && ! in_array($akmStatus, ['A', 'AKTIF'], true);
                $noKrs = ! $currentSnap || ! $currentSnap->krs_submitted;

                if ($isNonActive) {
                    $summary['no_krs_count']++;
                    $severityScore += 2;
                    $reasons[] = [
                        'code' => 'non_active',
                        'label' => 'Status ' . $currentSnap->akm_status,
                        'severity' => 'high',
                    ];
                } elseif ($periodHasKrsSync && $noKrs) {
                    $summary['no_krs_count']++;
                    $severityScore += 1;
                    $reasons[] = [
                        'code' => 'no_krs',
                        'label' => 'Belum KRS',
                        'severity' => 'medium',
                    ];
                }
            }

            // 4. Masa Studi Kritis (Semester >= 10)
            $estimatedSemester = $this->estimateSemester($student->entry_year, $period);
            if ($estimatedSemester !== null && $estimatedSemester >= 10) {
                $summary['critical_semester_count']++;
                $severityScore += 3;
                $reasons[] = [
                    'code' => 'critical_semester',
                    'label' => 'Semester ' . $estimatedSemester,
                    'severity' => 'high',
                ];
            }

            // 5. Mata Kuliah Nilai D/E Belum Lulus (berdasarkan nilai terbaru tiap kode MK)
            $latestByCourseCode = [];
            foreach ($studentSnaps->sortBy(fn ($s) => $s->academicPeriod?->code ?? '') as $snap) {
                $gradeCourses = ! empty($snap->khs_courses) ? $snap->khs_courses : ($snap->krs_courses ?? []);
                if (! is_array($gradeCourses)) {
                    continue;
                }
                foreach ($gradeCourses as $course) {
                    $huruf = $course['nilai_huruf'] ?? null;
                    $indeks = isset($course['nilai_indeks']) && is_numeric($course['nilai_indeks'])
                        ? (float) $course['nilai_indeks']
                        : null;
                    if (($huruf === null || $huruf === '') && $indeks === null && ! array_key_exists('is_failed', $course)) {
                        continue;
                    }
                    $codeKey = strtoupper(trim((string) ($course['kode'] ?? $course['nama'] ?? '')));
                    if ($codeKey === '') {
                        continue;
                    }
                    $isFailed = array_key_exists('is_failed', $course)
                        ? (bool) $course['is_failed']
                        : NeoFeederService::isFailingGrade($huruf, $indeks);
                    $latestByCourseCode[$codeKey] = [
                        'kode' => $course['kode'] ?? '-',
                        'nama' => $course['nama'] ?? '-',
                        'sks' => $course['sks'] ?? 0,
                        'nilai_huruf' => $huruf,
                        'is_failed' => $isFailed,
                    ];
                }
            }

            $repeatCourses = array_values(array_filter($latestByCourseCode, fn ($c) => $c['is_failed']));
            $repeatCount = count($repeatCourses);
            if ($repeatCount > 0) {
                $summary['repeat_course_count']++;
                $severityScore += ($repeatCount >= 3 ? 3 : 2);
                $reasons[] = [
                    'code' => 'repeat_courses',
                    'label' => "{$repeatCount} MK Nilai D/E",
                    'severity' => $repeatCount >= 3 ? 'high' : 'medium',
                ];
            }

            if ($lmsSnap = $lmsSnapshots->get($student->id)) {
                if (! $lmsSnap->last_access_at || ($lmsSnap->inactive_days !== null && $lmsSnap->inactive_days >= 14)) {
                    $summary['lms_passive_count']++;
                    $severityScore += 1;
                    $reasons[] = [
                        'code' => 'lms_passive',
                        'label' => $lmsSnap->last_access_at
                            ? ('Pasif LMS (' . $lmsSnap->inactive_days . ' hr)')
                            : 'Belum Akses LMS',
                        'severity' => 'medium',
                    ];
                }
            }

            if (! empty($reasons)) {
                $summary['total_at_risk']++;
                $entry = [
                    'student' => $student,
                    'ipk' => $ipk,
                    'ips' => $latestIps,
                    'estimated_semester' => $estimatedSemester,
                    'repeat_courses' => $repeatCourses,
                    'reasons' => $reasons,
                    'reason_labels' => implode(', ', array_column($reasons, 'label')),
                    'severity_score' => $severityScore,
                ];
                $flagged->push($entry);
                $byStudent[$student->id] = $entry;
            }
        }

        $sorted = $flagged
            ->sortByDesc('severity_score')
            ->values();

        return [
            'summary' => $summary,
            'students' => $sorted,
            'by_student' => $byStudent,
        ];
    }

    public function estimateSemester(?int $entryYear, ?AcademicPeriod $period): ?int
    {
        if (! $entryYear || $entryYear < 2000) {
            return null;
        }

        $periodStartYear = null;
        $isGenap = false;

        if ($period) {
            if (preg_match('/^(\d{4})/', (string) $period->academic_year, $m)) {
                $periodStartYear = (int) $m[1];
            } elseif (preg_match('/^(\d{4})/', (string) $period->code, $m)) {
                $periodStartYear = (int) $m[1];
            }
            $isGenap = strtolower((string) $period->semester) === 'genap'
                || str_ends_with((string) $period->code, '2');
        }

        if ($periodStartYear === null) {
            $periodStartYear = (int) now()->year;
            $isGenap = (int) now()->month <= 7;
        }

        $yearDiff = $periodStartYear - $entryYear;
        if ($yearDiff < 0) {
            return null;
        }

        return ($yearDiff * 2) + ($isGenap ? 2 : 1);
    }

    /**
     * Rekomendasi batas SKS maksimal berdasarkan IPS semester sebelumnya.
     */
    public static function recommendedMaxSks(?float $ips): int
    {
        if ($ips === null) {
            return 24;
        }

        if ($ips >= 3.00) {
            return 24;
        }

        if ($ips >= 2.50) {
            return 21;
        }

        if ($ips >= 2.00) {
            return 18;
        }

        return 15;
    }

    private function emptyResult(): array
    {
        return [
            'summary' => [
                'total_at_risk' => 0,
                'low_ipk_count' => 0,
                'ips_drop_count' => 0,
                'no_krs_count' => 0,
                'critical_semester_count' => 0,
                'repeat_course_count' => 0,
                'lms_passive_count' => 0,
            ],
            'students' => collect(),
            'by_student' => [],
        ];
    }
}

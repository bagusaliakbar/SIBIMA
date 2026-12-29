<?php

namespace App\Http\Controllers;

use App\Models\AcademicPeriod;
use App\Models\AdvisingAttendance;
use App\Models\AdvisingSession;
use App\Models\StudentAcademicSnapshot;
use App\Models\User;
use App\Services\PerwalianEarlyWarningService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PerwalianAnalyticsController extends Controller
{
    public function index(Request $request, PerwalianEarlyWarningService $ewsService): View
    {
        $user = Auth::user();
        if (! $user || ! in_array($user->role, ['admin', 'kaprodi'], true)) {
            abort(403, 'Hanya kaprodi atau admin yang dapat mengakses grafik analitik perwalian.');
        }

        $request->session()->put('active_module', 'perwalian');

        $periods = AcademicPeriod::orderByDesc('is_active')
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get();

        $activePeriod = AcademicPeriod::activeFor('perwalian') ?? $periods->first();
        $selectedPeriod = $request->filled('period_id')
            ? ($periods->firstWhere('id', (int) $request->input('period_id')) ?? $activePeriod)
            : $activePeriod;
        $selectedPeriodId = $selectedPeriod?->id;

        $filters = [
            'period_id' => $selectedPeriodId ? (string) $selectedPeriodId : '',
            'study_program' => trim((string) $request->input('study_program', '')),
            'entry_year' => trim((string) $request->input('entry_year', '')),
            'advisor_id' => trim((string) $request->input('advisor_id', '')),
        ];

        $baseActiveStudents = User::query()
            ->where('role', 'mahasiswa')
            ->where('is_active', true);

        $studyPrograms = (clone $baseActiveStudents)
            ->whereNotNull('study_program')
            ->where('study_program', '!=', '')
            ->distinct()
            ->orderBy('study_program')
            ->pluck('study_program');

        $entryYears = (clone $baseActiveStudents)
            ->whereNotNull('entry_year')
            ->distinct()
            ->orderByDesc('entry_year')
            ->pluck('entry_year');

        $advisors = User::query()
            ->whereIn('role', ['dosen', 'kaprodi'])
            ->where('is_active', true)
            ->whereHas('advisees')
            ->orderBy('name')
            ->get(['id', 'name', 'identifier']);

        $students = (clone $baseActiveStudents)
            ->with('academicAdvisorAssignment.advisor:id,name')
            ->when($filters['study_program'] !== '', fn ($q) => $q->where('study_program', $filters['study_program']))
            ->when($filters['entry_year'] !== '', fn ($q) => $q->where('entry_year', (int) $filters['entry_year']))
            ->when($filters['advisor_id'] !== '', function ($q) use ($filters) {
                $q->whereHas('academicAdvisorAssignment', fn ($aq) => $aq->where('advisor_id', (int) $filters['advisor_id']));
            })
            ->get(['id', 'name', 'study_program', 'entry_year']);

        $studentIds = $students->pluck('id')->all();
        $totalStudents = $students->count();
        $assignedStudents = $students->filter(fn ($s) => $s->academicAdvisorAssignment !== null)->count();

        // Bulk load period-specific sessions, attendances, and snapshots
        $sessions = (! empty($studentIds) && $selectedPeriodId)
            ? AdvisingSession::where('academic_period_id', $selectedPeriodId)
                ->whereIn('student_id', $studentIds)
                ->get(['student_id', 'session_type'])
            : collect();

        $mandatoryLookup = $sessions
            ->where('session_type', AdvisingSession::TYPE_MANDATORY)
            ->pluck('student_id')
            ->flip()
            ->all();

        $completedAdvising = count($mandatoryLookup);
        $pendingAdvising = max(0, $totalStudents - $completedAdvising);

        $attendances = (! empty($studentIds) && $selectedPeriodId)
            ? AdvisingAttendance::where('academic_period_id', $selectedPeriodId)
                ->whereIn('student_id', $studentIds)
                ->get(['student_id', 'status'])
                ->keyBy('student_id')
            : collect();

        $attendanceCounts = [
            AdvisingAttendance::STATUS_HADIR => 0,
            AdvisingAttendance::STATUS_IZIN => 0,
            AdvisingAttendance::STATUS_TIDAK_HADIR => 0,
            'unrecorded' => 0,
        ];

        foreach ($studentIds as $sid) {
            $att = $attendances->get($sid);
            $status = $att?->status;
            if ($status && array_key_exists($status, $attendanceCounts)) {
                $attendanceCounts[$status]++;
            } else {
                $attendanceCounts['unrecorded']++;
            }
        }

        $snapshots = (! empty($studentIds) && $selectedPeriodId)
            ? StudentAcademicSnapshot::where('academic_period_id', $selectedPeriodId)
                ->whereIn('student_id', $studentIds)
                ->get(['student_id', 'krs_submitted', 'krs_total_sks', 'ips', 'ipk'])
                ->keyBy('student_id')
            : collect();

        $krsSubmitted = 0;
        $krsNotSubmitted = 0;
        $krsUnsynced = 0;

        $ipkSum = 0.0;
        $ipkCount = 0;
        $ipsSum = 0.0;
        $ipsCount = 0;

        $ipkBuckets = [
            '< 2,00' => 0,
            '2,00 - 2,74' => 0,
            '2,75 - 3,24' => 0,
            '3,25 - 3,74' => 0,
            '≥ 3,75' => 0,
        ];

        $sksBuckets = [
            '0 / Belum KRS' => 0,
            '1 - 12 SKS' => 0,
            '13 - 18 SKS' => 0,
            '19 - 21 SKS' => 0,
            '22 - 24 SKS' => 0,
        ];

        foreach ($studentIds as $sid) {
            $snap = $snapshots->get($sid);
            if (! $snap) {
                $krsUnsynced++;
                $sksBuckets['0 / Belum KRS']++;
                continue;
            }

            if ($snap->krs_submitted) {
                $krsSubmitted++;
            } else {
                $krsNotSubmitted++;
            }

            $sks = (int) ($snap->krs_total_sks ?? 0);
            if ($sks <= 0) {
                $sksBuckets['0 / Belum KRS']++;
            } elseif ($sks <= 12) {
                $sksBuckets['1 - 12 SKS']++;
            } elseif ($sks <= 18) {
                $sksBuckets['13 - 18 SKS']++;
            } elseif ($sks <= 21) {
                $sksBuckets['19 - 21 SKS']++;
            } else {
                $sksBuckets['22 - 24 SKS']++;
            }

            if ($snap->ipk !== null) {
                $ipk = (float) $snap->ipk;
                $ipkSum += $ipk;
                $ipkCount++;

                if ($ipk < 2.0) {
                    $ipkBuckets['< 2,00']++;
                } elseif ($ipk < 2.75) {
                    $ipkBuckets['2,00 - 2,74']++;
                } elseif ($ipk < 3.25) {
                    $ipkBuckets['2,75 - 3,24']++;
                } elseif ($ipk < 3.75) {
                    $ipkBuckets['3,25 - 3,74']++;
                } else {
                    $ipkBuckets['≥ 3,75']++;
                }
            }

            if ($snap->ips !== null) {
                $ipsSum += (float) $snap->ips;
                $ipsCount++;
            }
        }

        // EWS analysis for filtered students
        $ews = $ewsService->analyze(empty($studentIds) ? [] : $studentIds, $selectedPeriodId);
        $ewsSummary = $ews['summary'];

        // Chart 5: Progress by Cohort (entry_year)
        $cohortGroups = $students
            ->groupBy(fn ($s) => $s->entry_year ? (string) $s->entry_year : 'Lainnya')
            ->sortKeys();

        $cohortLabels = [];
        $cohortCompleted = [];
        $cohortPending = [];
        foreach ($cohortGroups as $year => $group) {
            $done = $group->filter(fn ($s) => isset($mandatoryLookup[$s->id]))->count();
            $cohortLabels[] = (string) $year;
            $cohortCompleted[] = $done;
            $cohortPending[] = max(0, $group->count() - $done);
        }

        // Chart 6: Advisor Workload & Completion (top 15 advisors by total advisees)
        $advisorStats = $students
            ->filter(fn ($s) => $s->academicAdvisorAssignment?->advisor !== null)
            ->groupBy(fn ($s) => $s->academicAdvisorAssignment->advisor_id)
            ->map(function ($group) use ($mandatoryLookup) {
                $advisorName = $group->first()->academicAdvisorAssignment->advisor->name;
                $done = $group->filter(fn ($s) => isset($mandatoryLookup[$s->id]))->count();
                $total = $group->count();

                return [
                    'name' => $advisorName,
                    'total' => $total,
                    'completed' => $done,
                    'pending' => max(0, $total - $done),
                ];
            })
            ->sortByDesc('total')
            ->take(15)
            ->values();

        // Chart 4: Multi-Period Trend (up to 6 latest periods chronologically)
        $trendPeriods = AcademicPeriod::orderByDesc('code')
            ->orderByDesc('start_date')
            ->take(6)
            ->get()
            ->sortBy(fn ($p) => ($p->code ?? '') . '_' . $p->id)
            ->values();

        $trendLabels = [];
        $trendAdvising = [];
        $trendKrs = [];
        $trendAvgIpk = [];

        if (! empty($studentIds) && $trendPeriods->isNotEmpty()) {
            $trendPeriodIds = $trendPeriods->pluck('id')->all();

            $trendSessionsByPeriod = AdvisingSession::whereIn('academic_period_id', $trendPeriodIds)
                ->where('session_type', AdvisingSession::TYPE_MANDATORY)
                ->whereIn('student_id', $studentIds)
                ->get(['academic_period_id', 'student_id'])
                ->groupBy('academic_period_id');

            $trendSnapsByPeriod = StudentAcademicSnapshot::whereIn('academic_period_id', $trendPeriodIds)
                ->whereIn('student_id', $studentIds)
                ->get(['academic_period_id', 'student_id', 'krs_submitted', 'ipk'])
                ->groupBy('academic_period_id');

            foreach ($trendPeriods as $tp) {
                $trendLabels[] = $tp->code ? "{$tp->name} ({$tp->code})" : $tp->name;

                $pSessions = $trendSessionsByPeriod->get($tp->id) ?? collect();
                $trendAdvising[] = $pSessions->pluck('student_id')->unique()->count();

                $pSnaps = $trendSnapsByPeriod->get($tp->id) ?? collect();
                $trendKrs[] = $pSnaps->where('krs_submitted', true)->pluck('student_id')->unique()->count();

                $ipkVals = $pSnaps->whereNotNull('ipk')->pluck('ipk')->map(fn ($v) => (float) $v);
                $trendAvgIpk[] = $ipkVals->isNotEmpty() ? round($ipkVals->avg(), 2) : 0;
            }
        }

        $kpis = [
            'total_students' => $totalStudents,
            'assigned_students' => $assignedStudents,
            'completed_advising' => $completedAdvising,
            'advising_rate' => $totalStudents > 0 ? round(($completedAdvising / $totalStudents) * 100, 1) : 0.0,
            'krs_submitted' => $krsSubmitted,
            'krs_rate' => $totalStudents > 0 ? round(($krsSubmitted / $totalStudents) * 100, 1) : 0.0,
            'attendance_hadir' => $attendanceCounts[AdvisingAttendance::STATUS_HADIR],
            'attendance_rate' => $totalStudents > 0 ? round(($attendanceCounts[AdvisingAttendance::STATUS_HADIR] / $totalStudents) * 100, 1) : 0.0,
            'avg_ipk' => $ipkCount > 0 ? round($ipkSum / $ipkCount, 2) : null,
            'avg_ips' => $ipsCount > 0 ? round($ipsSum / $ipsCount, 2) : null,
            'ews_at_risk' => $ewsSummary['total_at_risk'],
            'session_counts' => [
                'mandatory' => $sessions->where('session_type', AdvisingSession::TYPE_MANDATORY)->count(),
                'consultation' => $sessions->where('session_type', AdvisingSession::TYPE_CONSULTATION)->count(),
                'total' => $sessions->count(),
            ],
        ];

        $charts = [
            'advisingStatus' => [
                'labels' => ['Sudah Perwalian', 'Belum Perwalian'],
                'data' => [$completedAdvising, $pendingAdvising],
            ],
            'krsStatus' => [
                'labels' => ['Sudah Isi KRS', 'Belum Isi KRS', 'Belum Sinkron Feeder'],
                'data' => [$krsSubmitted, $krsNotSubmitted, $krsUnsynced],
            ],
            'attendanceDistribution' => [
                'labels' => ['Hadir', 'Izin', 'Tidak Hadir', 'Belum Diabsen'],
                'data' => [
                    $attendanceCounts[AdvisingAttendance::STATUS_HADIR],
                    $attendanceCounts[AdvisingAttendance::STATUS_IZIN],
                    $attendanceCounts[AdvisingAttendance::STATUS_TIDAK_HADIR],
                    $attendanceCounts['unrecorded'],
                ],
            ],
            'multiPeriodTrend' => [
                'labels' => $trendLabels,
                'advising' => $trendAdvising,
                'krs' => $trendKrs,
                'avg_ipk' => $trendAvgIpk,
            ],
            'cohortProgress' => [
                'labels' => $cohortLabels,
                'completed' => $cohortCompleted,
                'pending' => $cohortPending,
            ],
            'advisorWorkload' => [
                'labels' => $advisorStats->pluck('name')->all(),
                'completed' => $advisorStats->pluck('completed')->all(),
                'pending' => $advisorStats->pluck('pending')->all(),
            ],
            'ipkDistribution' => [
                'labels' => array_keys($ipkBuckets),
                'data' => array_values($ipkBuckets),
            ],
            'sksDistribution' => [
                'labels' => array_keys($sksBuckets),
                'data' => array_values($sksBuckets),
            ],
            'ewsBreakdown' => [
                'labels' => ['IPK < 2,00', 'IPS Turun Drastis', 'Belum Isi KRS', 'Nilai D/E Mengulang', 'Masa Studi > 10 Sem'],
                'data' => [
                    $ewsSummary['low_ipk_count'],
                    $ewsSummary['ips_drop_count'],
                    $ewsSummary['no_krs_count'],
                    $ewsSummary['repeat_course_count'],
                    $ewsSummary['critical_semester_count'],
                ],
            ],
        ];

        return view('perwalian.analytics', compact(
            'user',
            'periods',
            'selectedPeriod',
            'filters',
            'studyPrograms',
            'entryYears',
            'advisors',
            'kpis',
            'charts'
        ));
    }
}

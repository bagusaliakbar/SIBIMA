<?php

namespace App\Services;

use App\Models\AcademicAdvisor;
use App\Models\AcademicPeriod;
use App\Models\AdvisingSession;
use App\Models\Graduation;
use App\Models\MbkmPartner;
use App\Models\MbkmRegistration;
use App\Models\StudentAcademicSnapshot;
use App\Models\Thesis;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class ExecutiveAnalyticsService
{
    public function build(array $filters = []): array
    {
        $periods = Schema::hasTable('academic_periods')
            ? AcademicPeriod::orderByDesc('is_active')->orderByDesc('code')->get()
            : collect();
        $activePeriod = $periods->firstWhere('is_active', true) ?? $periods->first();

        $periodId = ! empty($filters['period_id']) ? (int) $filters['period_id'] : ($activePeriod?->id);
        $selectedPeriod = $periods->firstWhere('id', $periodId) ?? $activePeriod;
        $studyProgram = trim((string) ($filters['study_program'] ?? ''));
        $entryYear = trim((string) ($filters['entry_year'] ?? ''));

        $studyPrograms = Schema::hasTable('users')
            ? User::where('role', 'mahasiswa')
                ->whereNotNull('study_program')
                ->where('study_program', '!=', '')
                ->distinct()
                ->orderBy('study_program')
                ->pluck('study_program')
            : collect();

        $entryYears = Schema::hasTable('users')
            ? User::where('role', 'mahasiswa')
                ->whereNotNull('entry_year')
                ->where('entry_year', '!=', '')
                ->distinct()
                ->orderByDesc('entry_year')
                ->pluck('entry_year')
            : collect();

        $students = Schema::hasTable('users')
            ? User::where('role', 'mahasiswa')
                ->where('is_active', true)
                ->when($studyProgram !== '', fn ($q) => $q->where('study_program', $studyProgram))
                ->when($entryYear !== '', fn ($q) => $q->where('entry_year', $entryYear))
                ->get(['id', 'name', 'identifier', 'study_program', 'entry_year'])
            : collect();

        $studentIds = $students->pluck('id')->all();

        // 1. Perwalian & Academic Snapshot
        $advisingDoneIds = [];
        if (Schema::hasTable('advising_sessions') && ! empty($studentIds)) {
            $advisingDoneIds = AdvisingSession::whereIn('student_id', $studentIds)
                ->when($selectedPeriod, fn ($q) => $q->where('academic_period_id', $selectedPeriod->id))
                ->where('status', 'approved')
                ->distinct()
                ->pluck('student_id')
                ->all();
        }

        $snapshotsByStudent = collect();
        if (Schema::hasTable('student_academic_snapshots') && ! empty($studentIds)) {
            $snapshotsByStudent = StudentAcademicSnapshot::whereIn('student_id', $studentIds)
                ->when($selectedPeriod, fn ($q) => $q->where('academic_period_id', $selectedPeriod->id))
                ->orderByDesc('synced_at')
                ->get()
                ->unique('student_id')
                ->keyBy('student_id');
        }

        $ipkValues = $snapshotsByStudent->pluck('ipk')->filter(fn ($v) => $v !== null && (float) $v > 0);
        $avgIpk = $ipkValues->isNotEmpty() ? round((float) $ipkValues->avg(), 2) : 0.0;

        $ewsStudents = $snapshotsByStudent->filter(function ($snap) {
            return ($snap->ipk !== null && (float) $snap->ipk > 0 && (float) $snap->ipk < 2.0)
                || (int) $snap->failed_course_count >= 3;
        });

        // 2. MBKM
        $mbkmRegs = collect();
        if (Schema::hasTable('mbkm_registrations') && ! empty($studentIds)) {
            $mbkmRegs = MbkmRegistration::whereIn('student_id', $studentIds)
                ->when($selectedPeriod, fn ($q) => $q->where('academic_period_id', $selectedPeriod->id))
                ->get(['id', 'student_id', 'program_type', 'status', 'supervisor_id', 'supervisor2_id', 'final_score']);
        }
        $mbkmActive = $mbkmRegs->where('status', MbkmRegistration::STATUS_APPROVED)->count();
        $mbkmCompleted = $mbkmRegs->where('status', MbkmRegistration::STATUS_COMPLETED)->count();
        $mbkmScores = $mbkmRegs->pluck('final_score')->filter(fn ($v) => $v !== null);
        $mbkmAvgScore = $mbkmScores->isNotEmpty() ? round((float) $mbkmScores->avg(), 2) : 0.0;

        $mbkmPartnersActive = 0;
        $mouExpiringList = collect();
        $mouHealth = ['active' => 0, 'expiring' => 0, 'expired' => 0];
        if (Schema::hasTable('mbkm_partners')) {
            $partners = MbkmPartner::where('is_active', true)->get();
            $mbkmPartnersActive = $partners->count();
            $today = Carbon::today();
            $soon = Carbon::today()->addDays(60);

            foreach ($partners as $partner) {
                if (! $partner->mou_end_date) {
                    $mouHealth['active']++;
                    continue;
                }
                if ($partner->mou_end_date->lt($today)) {
                    $mouHealth['expired']++;
                    $mouExpiringList->push($partner);
                } elseif ($partner->mou_end_date->lte($soon)) {
                    $mouHealth['expiring']++;
                    $mouExpiringList->push($partner);
                } else {
                    $mouHealth['active']++;
                }
            }
        }

        // 3. Tugas Akhir / Skripsi & Kelulusan
        $theses = collect();
        if (Schema::hasTable('theses') && ! empty($studentIds)) {
            $theses = Thesis::whereIn('student_id', $studentIds)
                ->get(['id', 'student_id', 'status', 'pembimbing1_id', 'pembimbing2_id']);
        }
        $graduatedIds = [];
        if (Schema::hasTable('graduations') && ! empty($studentIds)) {
            $graduatedIds = Graduation::whereIn('student_id', $studentIds)
                ->where('status', 'approved')
                ->distinct()
                ->pluck('student_id')
                ->all();
        }
        $thesisGraduated = count(array_unique(array_merge(
            $graduatedIds,
            $theses->where('status', 'completed')->pluck('student_id')->all()
        )));
        $thesisActive = $theses->where('status', 'active')->count();
        $totalStudents = $students->count();
        $advisingDone = count($advisingDoneIds);
        $advisingRate = $totalStudents > 0 ? round(($advisingDone / $totalStudents) * 100, 1) : 0.0;
        $graduationRate = $totalStudents > 0 ? round(($thesisGraduated / $totalStudents) * 100, 1) : 0.0;

        // 4. Lecturer Workload Matrix (PA + MBKM P1/P2 + Thesis P1/P2)
        $lecturers = Schema::hasTable('users')
            ? User::whereIn('role', ['dosen', 'kaprodi'])->where('is_active', true)->orderBy('name')->get(['id', 'name', 'identifier', 'role'])
            : collect();

        $paCounts = Schema::hasTable('academic_advisors')
            ? AcademicAdvisor::selectRaw('advisor_id, COUNT(*) as total')->groupBy('advisor_id')->pluck('total', 'advisor_id')
            : collect();
        $mbkmP1Counts = Schema::hasTable('mbkm_registrations')
            ? MbkmRegistration::whereIn('status', [MbkmRegistration::STATUS_APPROVED, MbkmRegistration::STATUS_COMPLETED])
                ->when($selectedPeriod, fn ($q) => $q->where('academic_period_id', $selectedPeriod->id))
                ->whereNotNull('supervisor_id')
                ->selectRaw('supervisor_id, COUNT(*) as total')->groupBy('supervisor_id')->pluck('total', 'supervisor_id')
            : collect();
        $mbkmP2Counts = Schema::hasTable('mbkm_registrations')
            ? MbkmRegistration::whereIn('status', [MbkmRegistration::STATUS_APPROVED, MbkmRegistration::STATUS_COMPLETED])
                ->when($selectedPeriod, fn ($q) => $q->where('academic_period_id', $selectedPeriod->id))
                ->whereNotNull('supervisor2_id')
                ->selectRaw('supervisor2_id, COUNT(*) as total')->groupBy('supervisor2_id')->pluck('total', 'supervisor2_id')
            : collect();
        $thesisP1Counts = Schema::hasTable('theses')
            ? Thesis::where('status', 'active')->whereNotNull('pembimbing1_id')
                ->selectRaw('pembimbing1_id, COUNT(*) as total')->groupBy('pembimbing1_id')->pluck('total', 'pembimbing1_id')
            : collect();
        $thesisP2Counts = Schema::hasTable('theses')
            ? Thesis::where('status', 'active')->whereNotNull('pembimbing2_id')
                ->selectRaw('pembimbing2_id, COUNT(*) as total')->groupBy('pembimbing2_id')->pluck('total', 'pembimbing2_id')
            : collect();

        $workload = $lecturers->map(function ($lect) use ($paCounts, $mbkmP1Counts, $mbkmP2Counts, $thesisP1Counts, $thesisP2Counts) {
            $pa = (int) ($paCounts[$lect->id] ?? 0);
            $mp1 = (int) ($mbkmP1Counts[$lect->id] ?? 0);
            $mp2 = (int) ($mbkmP2Counts[$lect->id] ?? 0);
            $tp1 = (int) ($thesisP1Counts[$lect->id] ?? 0);
            $tp2 = (int) ($thesisP2Counts[$lect->id] ?? 0);
            $total = $pa + $mp1 + $mp2 + $tp1 + $tp2;

            $status = $total >= 25 ? 'Overload' : ($total >= 15 ? 'Padat' : 'Normal');

            return [
                'id' => $lect->id,
                'name' => $lect->name,
                'identifier' => $lect->identifier,
                'role' => $lect->role,
                'pa_count' => $pa,
                'mbkm_p1_count' => $mp1,
                'mbkm_p2_count' => $mp2,
                'thesis_p1_count' => $tp1,
                'thesis_p2_count' => $tp2,
                'total_load' => $total,
                'status_level' => $status,
            ];
        })->sortByDesc('total_load')->values();

        // 5. AMI / LKPS Cohort Table
        $advisingDoneSet = array_flip($advisingDoneIds);
        $graduatedSet = array_flip($graduatedIds);
        $cohortTable = $students->groupBy(fn ($s) => $s->entry_year ?: 'Lainnya')
            ->sortKeysDesc()
            ->map(function ($group, $year) use ($advisingDoneSet, $mbkmRegs, $theses, $graduatedSet, $snapshotsByStudent) {
                $ids = $group->pluck('id')->all();
                $total = count($ids);
                $adv = collect($ids)->filter(fn ($id) => isset($advisingDoneSet[$id]))->count();
                $mbkm = $mbkmRegs->whereIn('student_id', $ids)->whereIn('status', [MbkmRegistration::STATUS_APPROVED, MbkmRegistration::STATUS_COMPLETED])->pluck('student_id')->unique()->count();
                $thActive = $theses->whereIn('student_id', $ids)->where('status', 'active')->count();
                $grad = collect($ids)->filter(fn ($id) => isset($graduatedSet[$id]) || $theses->where('student_id', $id)->where('status', 'completed')->isNotEmpty())->count();
                $cohortIpks = collect($ids)->map(fn ($id) => $snapshotsByStudent->get($id)?->ipk)->filter(fn ($v) => $v !== null && (float) $v > 0);

                return [
                    'entry_year' => (string) $year,
                    'total_students' => $total,
                    'advising_done' => $adv,
                    'mbkm_count' => $mbkm,
                    'thesis_active' => $thActive,
                    'graduated_count' => $grad,
                    'graduation_rate' => $total > 0 ? round(($grad / $total) * 100, 1) : 0.0,
                    'avg_ipk' => $cohortIpks->isNotEmpty() ? round((float) $cohortIpks->avg(), 2) : 0.0,
                ];
            })->values();

        // 6. Charts Payload
        $programNames = collect(config('modules.mbkm_programs', []))->pluck('name', 'code');
        $mbkmGrouped = $mbkmRegs->groupBy('program_type')->map->count();

        $charts = [
            'moduleFunnel' => [
                'labels' => ['Total Mahasiswa', 'Sudah Perwalian', 'Peserta MBKM', 'Skripsi Aktif', 'Lulus / Yudisium'],
                'data' => [$totalStudents, $advisingDone, $mbkmActive + $mbkmCompleted, $thesisActive, $thesisGraduated],
            ],
            'cohortPerformance' => [
                'labels' => $cohortTable->pluck('entry_year')->reverse()->values()->all(),
                'advising' => $cohortTable->pluck('advising_done')->reverse()->values()->all(),
                'mbkm' => $cohortTable->pluck('mbkm_count')->reverse()->values()->all(),
                'graduated' => $cohortTable->pluck('graduated_count')->reverse()->values()->all(),
            ],
            'mbkmByProgram' => [
                'labels' => $mbkmGrouped->keys()->map(fn ($k) => $programNames[$k] ?? $k)->values()->all(),
                'data' => $mbkmGrouped->values()->all(),
            ],
            'thesisStages' => [
                'labels' => ['Skripsi Aktif', 'Lulus / Selesai', 'MBKM Aktif', 'MBKM Selesai'],
                'data' => [$thesisActive, $thesisGraduated, $mbkmActive, $mbkmCompleted],
            ],
        ];

        $studentMap = $students->keyBy('id');
        $alerts = [
            'ews' => $ewsStudents->take(5)->map(fn ($snap) => [
                'name' => $studentMap->get($snap->student_id)?->name ?? 'Mahasiswa',
                'nim' => $snap->nim ?? $studentMap->get($snap->student_id)?->identifier ?? '-',
                'ipk' => $snap->ipk,
                'failed' => $snap->failed_course_count,
            ])->values(),
            'mous' => $mouExpiringList->take(5)->values(),
            'overloaded' => $workload->where('status_level', 'Overload')->take(5)->values(),
        ];

        return [
            'periods' => $periods,
            'selectedPeriod' => $selectedPeriod,
            'studyPrograms' => $studyPrograms,
            'entryYears' => $entryYears,
            'filters' => [
                'period_id' => $selectedPeriod?->id,
                'study_program' => $studyProgram,
                'entry_year' => $entryYear,
            ],
            'kpis' => [
                'total_students' => $totalStudents,
                'advising_done' => $advisingDone,
                'advising_rate' => $advisingRate,
                'avg_ipk' => $avgIpk,
                'ews_count' => $ewsStudents->count(),
                'mbkm_active' => $mbkmActive,
                'mbkm_completed' => $mbkmCompleted,
                'mbkm_partners_active' => $mbkmPartnersActive,
                'mbkm_avg_score' => $mbkmAvgScore,
                'thesis_active' => $thesisActive,
                'thesis_graduated' => $thesisGraduated,
                'graduation_rate' => $graduationRate,
            ],
            'charts' => $charts,
            'alerts' => $alerts,
            'workload' => $workload,
            'cohortTable' => $cohortTable,
            'mouHealth' => $mouHealth,
        ];
    }
}

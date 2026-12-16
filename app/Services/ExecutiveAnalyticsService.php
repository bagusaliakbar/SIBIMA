<?php

namespace App\Services;

use App\Models\AcademicAdvisor;
use App\Models\AcademicPeriod;
use App\Models\AdvisingSession;
use App\Models\EmployerSatisfactionSurvey;
use App\Models\Graduation;
use App\Models\MbkmCourseConversion;
use App\Models\MbkmPartner;
use App\Models\MbkmRegistration;
use App\Models\SatisfactionSurvey;
use App\Models\StudentAcademicSnapshot;
use App\Models\Thesis;
use App\Models\TracerStudyResponse;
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

        // 3. Tugas Akhir / Skripsi, Kelulusan & Masa Studi
        $theses = collect();
        if (Schema::hasTable('theses') && ! empty($studentIds)) {
            $theses = Thesis::whereIn('student_id', $studentIds)
                ->get(['id', 'student_id', 'status', 'pembimbing1_id', 'pembimbing2_id']);
        }
        $graduationRecords = collect();
        $graduatedIds = [];
        if (Schema::hasTable('graduations') && ! empty($studentIds)) {
            $graduationRecords = Graduation::whereIn('student_id', $studentIds)
                ->where('status', 'approved')
                ->orderByDesc('graduation_date')
                ->get(['student_id', 'graduation_date'])
                ->unique('student_id')
                ->keyBy('student_id');
            $graduatedIds = $graduationRecords->keys()->all();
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

        $studyDurationByStudent = collect();
        foreach ($students as $stu) {
            $grad = $graduationRecords->get($stu->id);
            if ($grad && $grad->graduation_date && is_numeric($stu->entry_year)) {
                $start = Carbon::create((int) $stu->entry_year, 9, 1);
                $months = max(12, $start->diffInMonths($grad->graduation_date, false));
                $studyDurationByStudent->put($stu->id, round($months / 12, 2));
            }
        }
        $avgStudyYears = $studyDurationByStudent->isNotEmpty()
            ? round((float) $studyDurationByStudent->avg(), 2)
            : 0.0;
        $onTimeGraduated = $studyDurationByStudent->filter(fn ($y) => $y <= 4.0)->count();
        $onTimeRate = $studyDurationByStudent->isNotEmpty()
            ? round(($onTimeGraduated / $studyDurationByStudent->count()) * 100, 1)
            : 0.0;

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
            ->map(function ($group, $year) use ($advisingDoneSet, $mbkmRegs, $theses, $graduatedSet, $snapshotsByStudent, $studyDurationByStudent) {
                $ids = $group->pluck('id')->all();
                $total = count($ids);
                $adv = collect($ids)->filter(fn ($id) => isset($advisingDoneSet[$id]))->count();
                $mbkm = $mbkmRegs->whereIn('student_id', $ids)->whereIn('status', [MbkmRegistration::STATUS_APPROVED, MbkmRegistration::STATUS_COMPLETED])->pluck('student_id')->unique()->count();
                $thActive = $theses->whereIn('student_id', $ids)->where('status', 'active')->count();
                $grad = collect($ids)->filter(fn ($id) => isset($graduatedSet[$id]) || $theses->where('student_id', $id)->where('status', 'completed')->isNotEmpty())->count();
                $cohortIpks = collect($ids)->map(fn ($id) => $snapshotsByStudent->get($id)?->ipk)->filter(fn ($v) => $v !== null && (float) $v > 0);
                $cohortStudy = collect($ids)->map(fn ($id) => $studyDurationByStudent->get($id))->filter(fn ($v) => $v !== null);

                return [
                    'entry_year' => (string) $year,
                    'total_students' => $total,
                    'advising_done' => $adv,
                    'mbkm_count' => $mbkm,
                    'thesis_active' => $thActive,
                    'graduated_count' => $grad,
                    'graduation_rate' => $total > 0 ? round(($grad / $total) * 100, 1) : 0.0,
                    'avg_ipk' => $cohortIpks->isNotEmpty() ? round((float) $cohortIpks->avg(), 2) : 0.0,
                    'avg_study_years' => $cohortStudy->isNotEmpty() ? round((float) $cohortStudy->avg(), 2) : 0.0,
                ];
            })->values();

        // 5b. MBKM & Konversi SKS Summary
        $programNames = collect(config('modules.mbkm_programs', []))->pluck('name', 'code');
        $sksByReg = collect();
        if (Schema::hasTable('mbkm_course_conversions') && $mbkmRegs->isNotEmpty()) {
            $sksByReg = MbkmCourseConversion::whereIn('mbkm_registration_id', $mbkmRegs->pluck('id')->all())
                ->selectRaw('mbkm_registration_id, SUM(sks) as total_sks')
                ->groupBy('mbkm_registration_id')
                ->pluck('total_sks', 'mbkm_registration_id');
        }
        $mbkmTotalSks = (int) $sksByReg->sum();
        $mbkmSummary = $mbkmRegs->groupBy('program_type')->map(function ($regs, $type) use ($programNames, $sksByReg) {
            $scores = $regs->pluck('final_score')->filter(fn ($v) => $v !== null);
            $sksSum = $regs->sum(fn ($r) => (int) ($sksByReg[$r->id] ?? 0));

            return [
                'program_type' => (string) $type,
                'program_name' => $programNames[$type] ?? strtoupper((string) $type),
                'active_count' => $regs->where('status', MbkmRegistration::STATUS_APPROVED)->count(),
                'completed_count' => $regs->where('status', MbkmRegistration::STATUS_COMPLETED)->count(),
                'total_sks' => $sksSum,
                'avg_score' => $scores->isNotEmpty() ? round((float) $scores->avg(), 2) : 0.0,
            ];
        })->values();

        // 5c. Tracer Study & IKU 1 Summary
        $tracerResponses = collect();
        if (Schema::hasTable('tracer_study_responses')) {
            $tracerResponses = TracerStudyResponse::query()
                ->when($selectedPeriod, fn ($q) => $q->where('academic_period_id', $selectedPeriod->id))
                ->when($studyProgram !== '', fn ($q) => $q->where('study_program', $studyProgram))
                ->get(['id', 'f8', 'f502', 'f505', 'f14', 'extra_answers']);
        }
        $tracerTotal = $tracerResponses->count();
        $tracerAbsorbed = $tracerResponses->whereIn('f8', [1, 3, 4])->count();
        $tracerIkuRate = $tracerTotal > 0 ? round(($tracerAbsorbed / $tracerTotal) * 100, 1) : 0.0;
        $tracerWaitingList = $tracerResponses->pluck('f502')->filter(fn ($v) => $v !== null);
        $tracerAvgWaiting = $tracerWaitingList->isNotEmpty() ? round((float) $tracerWaitingList->avg(), 1) : 0.0;
        $tracerWorking = $tracerResponses->whereIn('f8', [1, 3]);
        $tracerUnder6 = $tracerWorking->filter(function ($r) {
            $extra = is_array($r->extra_answers) ? $r->extra_answers : [];

            return (string) ($extra['f504'] ?? '') === '1' || ($r->f502 !== null && $r->f502 <= 6);
        })->count();
        $tracerUnder6Rate = $tracerWorking->isNotEmpty() ? round(($tracerUnder6 / $tracerWorking->count()) * 100, 1) : 0.0;
        $tracerSalaries = $tracerResponses->pluck('f505')->filter(fn ($v) => $v !== null && $v > 0);
        $tracerAvgSalary = $tracerSalaries->isNotEmpty() ? (int) round((float) $tracerSalaries->avg()) : 0;
        $tracerF14Filled = $tracerResponses->filter(fn ($r) => $r->f14 !== null);
        $tracerF14Relevant = $tracerF14Filled->filter(fn ($r) => in_array((int) $r->f14, [1, 2], true))->count();
        $tracerF14Rate = $tracerF14Filled->isNotEmpty() ? round(($tracerF14Relevant / $tracerF14Filled->count()) * 100, 1) : 0.0;

        $f8Breakdown = collect(TracerStudyResponse::F8_OPTIONS)->map(function ($label, $code) use ($tracerResponses, $tracerTotal) {
            $cnt = $tracerResponses->where('f8', $code)->count();

            return [
                'code' => $code,
                'label' => $label,
                'count' => $cnt,
                'percentage' => $tracerTotal > 0 ? round(($cnt / $tracerTotal) * 100, 1) : 0.0,
            ];
        })->values();

        $tracerSummary = [
            'total_respondents' => $tracerTotal,
            'iku_absorbed' => $tracerAbsorbed,
            'iku_absorption_rate' => $tracerIkuRate,
            'avg_waiting_months' => $tracerAvgWaiting,
            'under_six_months_rate' => $tracerUnder6Rate,
            'avg_salary' => $tracerAvgSalary,
            'f14_relevant_rate' => $tracerF14Rate,
            'f8_breakdown' => $f8Breakdown,
        ];

        // 5d. Indeks Kepuasan Stakeholder (8 Kategori)
        $satRows = Schema::hasTable('satisfaction_surveys')
            ? SatisfactionSurvey::query()
                ->when($selectedPeriod, fn ($q) => $q->where('academic_period_id', $selectedPeriod->id))
                ->get()
            : collect();
        $empRows = Schema::hasTable('employer_satisfaction_surveys')
            ? EmployerSatisfactionSurvey::query()
                ->when($selectedPeriod, fn ($q) => $q->where('academic_period_id', $selectedPeriod->id))
                ->get()
            : collect();

        $satisfactionSummary = collect(SatisfactionSurvey::CATEGORIES)->map(function (array $meta, string $category) use ($satRows, $empRows) {
            if ($category === 'pengguna_lulusan_kompetensi') {
                $cnt = $empRows->count();
                $avg = $cnt > 0 ? round((float) $empRows->avg(fn (EmployerSatisfactionSurvey $e) => $e->averageScore()), 2) : 0.0;
            } else {
                $items = $satRows->where('category', $category);
                $cnt = $items->count();
                $avg = $cnt > 0 ? round((float) $items->avg(fn (SatisfactionSurvey $s) => $s->averageScore()), 2) : 0.0;
            }

            $predicate = match (true) {
                $cnt === 0 => 'Belum Ada Data',
                $avg >= 3.5 => 'Sangat Baik',
                $avg >= 3.0 => 'Baik',
                $avg >= 2.0 => 'Cukup',
                default => 'Kurang',
            };

            return [
                'category' => $category,
                'title' => $meta['title'],
                'short_label' => $meta['short_label'],
                'target_label' => $meta['target_label'],
                'count' => $cnt,
                'avg_score' => $avg,
                'percentage' => $cnt > 0 ? round(($avg / 4) * 100, 1) : 0.0,
                'predicate' => $predicate,
            ];
        })->values();

        $satTotalRespondents = (int) $satisfactionSummary->sum('count');
        $satWithData = $satisfactionSummary->filter(fn ($row) => $row['count'] > 0);
        $satOverallAvg = $satWithData->isNotEmpty()
            ? round((float) $satWithData->avg('avg_score'), 2)
            : 0.0;

        // 6. Charts Payload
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
                'avg_study_years' => $avgStudyYears,
                'on_time_rate' => $onTimeRate,
                'mbkm_total_sks' => $mbkmTotalSks,
                'tracer_respondents' => $tracerTotal,
                'tracer_iku_rate' => $tracerIkuRate,
                'tracer_avg_waiting' => $tracerAvgWaiting,
                'satisfaction_respondents' => $satTotalRespondents,
                'satisfaction_avg_score' => $satOverallAvg,
            ],
            'charts' => $charts,
            'alerts' => $alerts,
            'workload' => $workload,
            'cohortTable' => $cohortTable,
            'mbkmSummary' => $mbkmSummary,
            'tracerSummary' => $tracerSummary,
            'satisfactionSummary' => $satisfactionSummary,
            'mouHealth' => $mouHealth,
        ];
    }
}

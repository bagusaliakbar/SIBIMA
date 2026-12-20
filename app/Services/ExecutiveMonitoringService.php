<?php

namespace App\Services;

use App\Models\AcademicAdvisor;
use App\Models\AcademicPeriod;
use App\Models\AdvisingAttendance;
use App\Models\AdvisingSession;
use App\Models\AlumniProfile;
use App\Models\EmployerSatisfactionSurvey;
use App\Models\FeederCourseRealization;
use App\Models\Graduation;
use App\Models\LmsCourseAudit;
use App\Models\LmsStudentSnapshot;
use App\Models\MbkmPartner;
use App\Models\MbkmRegistration;
use App\Models\MbkmSeminar;
use App\Models\SatisfactionSurvey;
use App\Models\SeminarApplication;
use App\Models\SeminarRevision;
use App\Models\SeminarScheduleDetail;
use App\Models\StudentAcademicSnapshot;
use App\Models\Thesis;
use App\Models\ThesisDefenseApplication;
use App\Models\ThesisDefenseRevision;
use App\Models\ThesisDefenseScheduleDetail;
use App\Models\ThesisRepository;
use App\Models\TracerStudyResponse;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class ExecutiveMonitoringService
{
    private function resolveBaseContext(array $filters): array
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

        return [
            'periods' => $periods,
            'selectedPeriod' => $selectedPeriod,
            'studyPrograms' => $studyPrograms,
            'entryYears' => $entryYears,
            'students' => $students,
            'studentIds' => $students->pluck('id')->all(),
            'filters' => [
                'period_id' => $selectedPeriod?->id,
                'study_program' => $studyProgram,
                'entry_year' => $entryYear,
            ],
        ];
    }

    public function buildTugasAkhir(array $filters = [], string $section = 'funnel'): array
    {
        $ctx = $this->resolveBaseContext($filters);
        $studentIds = $ctx['studentIds'];

        $theses = (Schema::hasTable('theses') && ! empty($studentIds))
            ? Thesis::with([
                'student:id,name,identifier,entry_year,study_program',
                'pembimbing1:id,name',
                'pembimbing2:id,name',
                'mentoringSessions:id,thesis_id,dosen_id,status,is_absent,scheduled_at,created_at',
                'logbooks:id,thesis_id,date,is_approved,created_at',
                'graduation:id,thesis_id,student_id,status,gpa,predicate,graduation_date,skl_number',
            ])
                ->whereIn('student_id', $studentIds)
                ->get()
            : collect();

        $thesisIds = $theses->pluck('id')->all();

        $seminarApps = (Schema::hasTable('seminar_applications') && ! empty($thesisIds))
            ? SeminarApplication::with('thesis.student:id,name,identifier,entry_year')
                ->whereIn('thesis_id', $thesisIds)
                ->orderByDesc('id')
                ->get()
            : collect();

        $defenseApps = (Schema::hasTable('thesis_defense_applications') && ! empty($thesisIds))
            ? ThesisDefenseApplication::with('thesis.student:id,name,identifier,entry_year')
                ->whereIn('thesis_id', $thesisIds)
                ->orderByDesc('id')
                ->get()
            : collect();

        $seminarRevCounts = [];
        if (Schema::hasTable('seminar_revisions') && Schema::hasTable('seminar_schedule_details') && ! empty($thesisIds)) {
            $seminarRevCounts = SeminarRevision::with('detail:id,thesis_id')
                ->where('status', '!=', 'approved')
                ->whereHas('detail', fn ($q) => $q->whereIn('thesis_id', $thesisIds))
                ->get(['id', 'seminar_schedule_detail_id'])
                ->groupBy(fn ($r) => $r->detail?->thesis_id)
                ->map->count()
                ->all();
        }

        $defenseRevCounts = [];
        if (Schema::hasTable('thesis_defense_revisions') && Schema::hasTable('thesis_defense_schedule_details') && ! empty($thesisIds)) {
            $defenseRevCounts = ThesisDefenseRevision::with('detail:id,thesis_id')
                ->where('status', '!=', 'approved')
                ->whereHas('detail', fn ($q) => $q->whereIn('thesis_id', $thesisIds))
                ->get(['id', 'thesis_defense_schedule_detail_id'])
                ->groupBy(fn ($r) => $r->detail?->thesis_id)
                ->map->count()
                ->all();
        }

        $graduations = (Schema::hasTable('graduations') && ! empty($studentIds))
            ? Graduation::with('student:id,name,identifier,entry_year,study_program')
                ->whereIn('student_id', $studentIds)
                ->orderByDesc('graduation_date')
                ->orderByDesc('id')
                ->get()
            : collect();

        $repoIdentifiers = Schema::hasTable('thesis_repositories')
            ? ThesisRepository::whereNotNull('identifier')
                ->pluck('identifier')
                ->map(fn ($id) => strtoupper(trim((string) $id)))
                ->flip()
                ->all()
            : [];

        $now = Carbon::now();
        $bimbinganRows = collect();
        $kritisRows = collect();

        $stageCounts = [
            'Pengajuan / Menunggu' => 0,
            'Bimbingan Aktif' => 0,
            'Proses Seminar UP' => 0,
            'Proses Sidang Skripsi' => 0,
            'Yudisium / Lulus' => 0,
        ];

        $cohortRows = [];

        foreach ($theses as $thesis) {
            $student = $thesis->student;
            $yr = (string) ($student?->entry_year ?: 'Lainnya');
            if (! isset($cohortRows[$yr])) {
                $cohortRows[$yr] = [
                    'year' => $yr,
                    'total' => 0,
                    'active' => 0,
                    'completed' => 0,
                ];
            }
            $cohortRows[$yr]['total']++;
            if ($thesis->status === 'completed') {
                $cohortRows[$yr]['completed']++;
            } elseif ($thesis->status === 'active') {
                $cohortRows[$yr]['active']++;
            }

            $hasGrad = $thesis->graduation && $thesis->graduation->status === 'approved';
            $hasDefenseApp = $defenseApps->contains('thesis_id', $thesis->id);
            $hasSeminarApp = $seminarApps->contains('thesis_id', $thesis->id);

            if ($thesis->status === 'completed' || $hasGrad) {
                $stageCounts['Yudisium / Lulus']++;
            } elseif ($hasDefenseApp) {
                $stageCounts['Proses Sidang Skripsi']++;
            } elseif ($hasSeminarApp) {
                $stageCounts['Proses Seminar UP']++;
            } elseif ($thesis->status === 'active') {
                $stageCounts['Bimbingan Aktif']++;
            } else {
                $stageCounts['Pengajuan / Menunggu']++;
            }

            if ($thesis->status !== 'active') {
                continue;
            }

            $sessionsDone = $thesis->mentoringSessions
                ->where('status', 'completed')
                ->filter(fn ($s) => empty($s->is_absent))
                ->count();
            $logbooksTotal = $thesis->logbooks->count();
            $logbooksPending = $thesis->logbooks->where('is_approved', false)->count();

            $latestSessionDate = $thesis->mentoringSessions
                ->map(fn ($s) => $s->scheduled_at ? Carbon::parse($s->scheduled_at) : $s->created_at)
                ->filter()
                ->max();
            $latestLogbookDate = $thesis->logbooks
                ->map(fn ($l) => $l->date ? Carbon::parse($l->date) : $l->created_at)
                ->filter()
                ->max();

            $lastActivityAt = collect([$latestSessionDate, $latestLogbookDate, $thesis->updated_at])
                ->filter()
                ->max();
            $daysSince = $lastActivityAt ? (int) $lastActivityAt->diffInDays($now) : null;

            $pendingRev = (int) ($seminarRevCounts[$thesis->id] ?? 0) + (int) ($defenseRevCounts[$thesis->id] ?? 0);

            $row = [
                'id' => $thesis->id,
                'student_name' => $student?->name ?? '-',
                'nim' => $student?->identifier ?? '-',
                'entry_year' => $student?->entry_year ?? '-',
                'title' => $thesis->display_title ?? '-',
                'p1_name' => $thesis->pembimbing1?->name ?? '-',
                'p2_name' => $thesis->pembimbing2?->name ?? '-',
                'sessions_done' => $sessionsDone,
                'logbooks_total' => $logbooksTotal,
                'logbooks_pending' => $logbooksPending,
                'pending_revisions' => $pendingRev,
                'last_activity_at' => $lastActivityAt,
                'days_since' => $daysSince,
            ];

            $bimbinganRows->push($row);

            if ($daysSince === null || $daysSince >= 30 || $pendingRev > 0) {
                $kritisRows->push($row);
            }
        }

        krsort($cohortRows);

        $bimbinganRows = $bimbinganRows->sortByDesc('days_since')->values();
        $kritisRows = $kritisRows->sortByDesc(fn ($r) => $r['days_since'] ?? 9999)->values();

        // Dosen TA Workload
        $examinerCounts = [];
        try {
            if (Schema::hasTable('seminar_schedule_details')) {
                $semDetails = SeminarScheduleDetail::whereIn('thesis_id', $thesisIds ?: [0])->get(['examiner1_id', 'examiner2_id']);
                foreach ($semDetails as $d) {
                    if ($d->examiner1_id) {
                        $examinerCounts[$d->examiner1_id] = ($examinerCounts[$d->examiner1_id] ?? 0) + 1;
                    }
                    if ($d->examiner2_id) {
                        $examinerCounts[$d->examiner2_id] = ($examinerCounts[$d->examiner2_id] ?? 0) + 1;
                    }
                }
            }
            if (Schema::hasTable('thesis_defense_schedule_details')) {
                $defDetails = ThesisDefenseScheduleDetail::whereIn('thesis_id', $thesisIds ?: [0])->get(['examiner1_id', 'examiner2_id']);
                foreach ($defDetails as $d) {
                    if ($d->examiner1_id) {
                        $examinerCounts[$d->examiner1_id] = ($examinerCounts[$d->examiner1_id] ?? 0) + 1;
                    }
                    if ($d->examiner2_id) {
                        $examinerCounts[$d->examiner2_id] = ($examinerCounts[$d->examiner2_id] ?? 0) + 1;
                    }
                }
            }
        } catch (\Throwable $e) {
            // Keep graceful fallback
        }

        $dosens = Schema::hasTable('users')
            ? User::whereIn('role', ['dosen', 'kaprodi'])
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'identifier'])
            : collect();

        $activeTheses = $theses->where('status', 'active');
        $bebanRows = $dosens->map(function (User $d) use ($activeTheses, $examinerCounts) {
            $p1 = $activeTheses->where('pembimbing1_id', $d->id)->count();
            $p2 = $activeTheses->where('pembimbing2_id', $d->id)->count();
            $ex = (int) ($examinerCounts[$d->id] ?? 0);
            $total = $p1 + $p2;

            return [
                'id' => $d->id,
                'name' => $d->name,
                'nidn' => $d->identifier ?? '-',
                'p1_count' => $p1,
                'p2_count' => $p2,
                'examiner_count' => $ex,
                'total_load' => $total,
                'load_status' => $total >= 15 ? 'Overload' : ($total >= 9 ? 'Padat' : 'Normal'),
            ];
        })->sortByDesc('total_load')->values();

        $graduatedCount = $graduations->where('status', 'approved')->count();
        $gpaValues = $graduations->where('status', 'approved')->pluck('gpa')->filter(fn ($g) => $g !== null && $g > 0);
        $avgGpa = $gpaValues->isNotEmpty() ? round((float) $gpaValues->avg(), 2) : 0.0;

        $kelulusanRows = $graduations->map(function (Graduation $g) use ($repoIdentifiers) {
            $nimKey = strtoupper(trim((string) ($g->student?->identifier ?? '')));

            return [
                'student_name' => $g->student?->name ?? '-',
                'nim' => $g->student?->identifier ?? '-',
                'entry_year' => $g->student?->entry_year ?? '-',
                'gpa' => $g->gpa,
                'predicate' => $g->predicate ?? '-',
                'graduation_date' => $g->graduation_date?->translatedFormat('d M Y') ?? '-',
                'skl_number' => $g->skl_number ?? '-',
                'status' => $g->status,
                'has_repository' => $nimKey !== '' && isset($repoIdentifiers[$nimKey]),
            ];
        });

        $seminarStatusCounts = [
            'pending' => $seminarApps->where('status', 'pending')->count(),
            'revision' => $seminarApps->where('status', 'revision')->count(),
            'approved' => $seminarApps->where('status', 'approved')->count(),
            'rejected' => $seminarApps->where('status', 'rejected')->count(),
        ];

        $defenseStatusCounts = [
            'pending' => $defenseApps->where('status', 'pending')->count(),
            'revision' => $defenseApps->where('status', 'revision')->count(),
            'approved' => $defenseApps->where('status', 'approved')->count(),
            'rejected' => $defenseApps->where('status', 'rejected')->count(),
        ];

        $masaStudiRows = collect();
        try {
            $critStudents = app(MonitoringService::class)->getCriticalStudentsQuery()->get();
            if (! empty($ctx['filters']['entry_year'])) {
                $critStudents = $critStudents->where('entry_year', $ctx['filters']['entry_year']);
            }
            if (! empty($ctx['filters']['study_program'])) {
                $critStudents = $critStudents->where('study_program', $ctx['filters']['study_program']);
            }
            $masaStudiRows = $critStudents->map(function (User $u) {
                return [
                    'name' => $u->name,
                    'nim' => $u->identifier ?? '-',
                    'entry_year' => $u->entry_year ?? '-',
                    'current_semester' => $u->current_semester ?? '-',
                    'thesis_title' => $u->thesis?->display_title ?? 'Belum mengajukan judul',
                    'p1_name' => $u->thesis?->pembimbing1?->name ?? '-',
                    'p2_name' => $u->thesis?->pembimbing2?->name ?? '-',
                    'has_thesis' => (bool) $u->thesis,
                ];
            })->values();
        } catch (\Throwable $e) {
            // Keep graceful empty fallback
        }

        $belumJudulRows = Schema::hasTable('users') && Schema::hasTable('theses')
            ? User::where('role', 'mahasiswa')
                ->where('is_active', true)
                ->whereDoesntHave('thesis')
                ->when($ctx['filters']['study_program'] !== '', fn ($q) => $q->where('study_program', $ctx['filters']['study_program']))
                ->when($ctx['filters']['entry_year'] !== '', fn ($q) => $q->where('entry_year', $ctx['filters']['entry_year']))
                ->orderBy('entry_year')
                ->orderBy('name')
                ->get(['id', 'name', 'identifier', 'entry_year', 'study_program', 'phone_number'])
                ->map(fn (User $u) => [
                    'name' => $u->name,
                    'nim' => $u->identifier ?? '-',
                    'entry_year' => $u->entry_year ?? '-',
                    'study_program' => $u->study_program ?? '-',
                    'current_semester' => $u->current_semester ?? '-',
                    'is_critical' => (bool) $u->is_critical_semester,
                ])
                ->values()
            : collect();

        return array_merge($ctx, [
            'section' => $section,
            'kpis' => [
                'total_theses' => $theses->count(),
                'active_theses' => $activeTheses->count(),
                'completed_theses' => $theses->where('status', 'completed')->count(),
                'stalled_count' => $kritisRows->count(),
                'seminar_apps_count' => $seminarApps->count(),
                'defense_apps_count' => $defenseApps->count(),
                'graduated_count' => $graduatedCount,
                'repo_count' => count($repoIdentifiers),
                'avg_gpa' => $avgGpa,
                'masa_studi_count' => $masaStudiRows->count(),
                'belum_judul_count' => $belumJudulRows->count(),
            ],
            'stageCounts' => $stageCounts,
            'cohortRows' => array_values($cohortRows),
            'bimbinganRows' => $bimbinganRows,
            'kritisRows' => $kritisRows,
            'seminarStatusCounts' => $seminarStatusCounts,
            'defenseStatusCounts' => $defenseStatusCounts,
            'seminarApps' => $seminarApps->take(20),
            'defenseApps' => $defenseApps->take(20),
            'kelulusanRows' => $kelulusanRows,
            'bebanRows' => $bebanRows,
            'masaStudiRows' => $masaStudiRows,
            'belumJudulRows' => $belumJudulRows,
        ]);
    }

    public function buildMbkm(array $filters = [], string $section = 'ringkasan'): array
    {
        $ctx = $this->resolveBaseContext($filters);
        $studentIds = $ctx['studentIds'];
        $selectedPeriod = $ctx['selectedPeriod'];

        $regs = (Schema::hasTable('mbkm_registrations') && ! empty($studentIds))
            ? MbkmRegistration::with([
                'student:id,name,identifier,entry_year,study_program',
                'supervisor:id,name',
                'supervisor2:id,name',
                'partner:id,name,city,mou_end_date,is_active',
                'logbooks:id,mbkm_registration_id,log_date,hours,status',
                'attendances:id,mbkm_registration_id,attendance_date,status',
                'mentoringSessions:id,mbkm_registration_id,status',
                'seminars:id,mbkm_registration_id,stage,status',
                'conversions:id,mbkm_registration_id,sks',
            ])
                ->whereIn('student_id', $studentIds)
                ->when($selectedPeriod, fn ($q) => $q->where('academic_period_id', $selectedPeriod->id))
                ->orderByDesc('id')
                ->get()
            : collect();

        $programDefs = collect(config('modules.mbkm_programs', []));
        $bkpRows = $programDefs->map(function (array $prog) use ($regs) {
            $subset = $regs->where('program_type', $prog['code']);

            return [
                'code' => $prog['code'],
                'name' => $prog['name'],
                'total' => $subset->count(),
                'active' => $subset->where('status', MbkmRegistration::STATUS_APPROVED)->count(),
                'completed' => $subset->where('status', MbkmRegistration::STATUS_COMPLETED)->count(),
                'pending' => $subset->whereIn('status', [MbkmRegistration::STATUS_PENDING, MbkmRegistration::STATUS_REVISION])->count(),
            ];
        })->values();

        $now = Carbon::now();
        $logbookRows = collect();
        $bimbinganRows = collect();
        $nilaiRows = collect();

        $totalLogbooks = 0;
        $totalHours = 0.0;
        $totalSks = 0;
        $passiveCount = 0;

        foreach ($regs as $reg) {
            $student = $reg->student;
            $lbTotal = $reg->logbooks->count();
            $lbApproved = $reg->logbooks->where('status', 'approved')->count();
            $hours = (float) $reg->logbooks->sum('hours');
            $attCount = $reg->attendances->count();

            $totalLogbooks += $lbTotal;
            $totalHours += $hours;

            $sksSum = (int) $reg->conversions->sum('sks');
            $totalSks += $sksSum;

            $lastLogDate = $reg->logbooks->pluck('log_date')->filter()->max();
            $lastAttDate = $reg->attendances->pluck('attendance_date')->filter()->max();
            $lastActivity = collect([$lastLogDate, $lastAttDate])
                ->map(fn ($d) => $d ? Carbon::parse($d) : null)
                ->filter()
                ->max();

            $daysInactive = $lastActivity ? (int) $lastActivity->diffInDays($now) : null;
            $isActiveProgram = $reg->status === MbkmRegistration::STATUS_APPROVED;
            $isPassive = $isActiveProgram && ($daysInactive === null || $daysInactive >= 7);
            if ($isPassive) {
                $passiveCount++;
            }

            if (in_array($reg->status, [MbkmRegistration::STATUS_APPROVED, MbkmRegistration::STATUS_COMPLETED], true)) {
                $logbookRows->push([
                    'id' => $reg->id,
                    'student_name' => $student?->name ?? '-',
                    'nim' => $student?->identifier ?? '-',
                    'program_label' => $reg->program_label,
                    'partner_name' => $reg->partner?->name ?? $reg->partner_name ?? '-',
                    'status' => $reg->status,
                    'logbooks_total' => $lbTotal,
                    'logbooks_approved' => $lbApproved,
                    'total_hours' => round($hours, 1),
                    'attendance_count' => $attCount,
                    'last_activity' => $lastActivity,
                    'days_inactive' => $daysInactive,
                    'is_passive' => $isPassive,
                ]);

                $uts = $reg->seminars->firstWhere('stage', MbkmSeminar::STAGE_UTS);
                $uas = $reg->seminars->firstWhere('stage', MbkmSeminar::STAGE_UAS);

                $bimbinganRows->push([
                    'id' => $reg->id,
                    'student_name' => $student?->name ?? '-',
                    'nim' => $student?->identifier ?? '-',
                    'program_label' => $reg->program_label,
                    'supervisor_name' => $reg->supervisor?->name ?? '-',
                    'supervisor2_name' => $reg->second_supervisor_name,
                    'mentoring_count' => $reg->mentoringSessions->count(),
                    'mentoring_approved' => $reg->mentoringSessions->where('status', 'approved')->count(),
                    'uts_status' => $uts ? (MbkmSeminar::STATUSES[$uts->status] ?? $uts->status) : 'Belum Terjadwal',
                    'uas_status' => $uas ? (MbkmSeminar::STATUSES[$uas->status] ?? $uas->status) : 'Belum Terjadwal',
                ]);

                $nilaiRows->push([
                    'id' => $reg->id,
                    'student_name' => $student?->name ?? '-',
                    'nim' => $student?->identifier ?? '-',
                    'program_label' => $reg->program_label,
                    'supervisor_score' => $reg->supervisor_score,
                    'mitra_score' => $reg->mitra_score,
                    'final_score' => $reg->final_score,
                    'final_grade' => $reg->final_grade ?? '-',
                    'sks_count' => $sksSum,
                    'course_count' => $reg->conversions->count(),
                    'certificate_ready' => $reg->status === MbkmRegistration::STATUS_COMPLETED,
                ]);
            }
        }

        // Partners & MoU
        $today = Carbon::today();
        $soon = Carbon::today()->addDays(60);
        $partnerRows = Schema::hasTable('mbkm_partners')
            ? MbkmPartner::where('is_active', true)->orderBy('name')->get()->map(function (MbkmPartner $p) use ($regs, $today, $soon) {
                $mouStatus = 'Aktif';
                if ($p->mou_end_date) {
                    if ($p->mou_end_date->lt($today)) {
                        $mouStatus = 'Kedaluwarsa';
                    } elseif ($p->mou_end_date->lte($soon)) {
                        $mouStatus = 'Segera Habis';
                    }
                }

                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'city' => $p->city ?? '-',
                    'active_students_count' => $regs->where('mbkm_partner_id', $p->id)->where('status', MbkmRegistration::STATUS_APPROVED)->count(),
                    'mou_end_date' => $p->mou_end_date?->translatedFormat('d M Y') ?? 'Tidak ditentukan',
                    'mou_status' => $mouStatus,
                ];
            })
            : collect();

        $mouWarningCount = $partnerRows->whereIn('mou_status', ['Segera Habis', 'Kedaluwarsa'])->count();

        // Dosen MBKM Workload
        $dosens = Schema::hasTable('users')
            ? User::whereIn('role', ['dosen', 'kaprodi'])
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'identifier'])
            : collect();

        $activeRegs = $regs->where('status', MbkmRegistration::STATUS_APPROVED);
        $bebanRows = $dosens->map(function (User $d) use ($activeRegs) {
            $p1 = $activeRegs->where('supervisor_id', $d->id)->count();
            $p2 = $activeRegs->where('supervisor2_id', $d->id)->count();
            $total = $p1 + $p2;

            return [
                'id' => $d->id,
                'name' => $d->name,
                'nidn' => $d->identifier ?? '-',
                'p1_count' => $p1,
                'p2_count' => $p2,
                'total_load' => $total,
                'load_status' => $total >= 13 ? 'Overload' : ($total >= 7 ? 'Padat' : 'Normal'),
            ];
        })->sortByDesc('total_load')->values();

        $scores = $regs->pluck('final_score')->filter(fn ($v) => $v !== null);

        return array_merge($ctx, [
            'section' => $section,
            'kpis' => [
                'total_regs' => $regs->count(),
                'active_regs' => $activeRegs->count(),
                'completed_regs' => $regs->where('status', MbkmRegistration::STATUS_COMPLETED)->count(),
                'pending_regs' => $regs->whereIn('status', [MbkmRegistration::STATUS_PENDING, MbkmRegistration::STATUS_REVISION])->count(),
                'passive_count' => $passiveCount,
                'total_logbooks' => $totalLogbooks,
                'total_hours' => round($totalHours, 1),
                'total_sks' => $totalSks,
                'avg_final_score' => $scores->isNotEmpty() ? round((float) $scores->avg(), 2) : 0.0,
                'partners_active' => $partnerRows->count(),
                'mou_warning_count' => $mouWarningCount,
            ],
            'bkpRows' => $bkpRows,
            'regs' => $regs->take(25),
            'logbookRows' => $logbookRows->sortByDesc(fn ($r) => $r['is_passive'] ? ($r['days_inactive'] ?? 9999) : -1)->values(),
            'bimbinganRows' => $bimbinganRows,
            'nilaiRows' => $nilaiRows,
            'partnerRows' => $partnerRows,
            'bebanRows' => $bebanRows,
        ]);
    }

    public function buildPerwalian(array $filters = [], string $section = 'cakupan'): array
    {
        $ctx = $this->resolveBaseContext($filters);
        $students = $ctx['students'];
        $studentIds = $ctx['studentIds'];
        $selectedPeriod = $ctx['selectedPeriod'];

        $sessions = (Schema::hasTable('advising_sessions') && ! empty($studentIds))
            ? AdvisingSession::whereIn('student_id', $studentIds)
                ->when($selectedPeriod, fn ($q) => $q->where('academic_period_id', $selectedPeriod->id))
                ->get(['id', 'student_id', 'advisor_id', 'session_type', 'status'])
            : collect();

        $attendances = (Schema::hasTable('advising_attendances') && ! empty($studentIds))
            ? AdvisingAttendance::whereIn('student_id', $studentIds)
                ->when($selectedPeriod, fn ($q) => $q->where('academic_period_id', $selectedPeriod->id))
                ->get(['id', 'student_id', 'advisor_id', 'status'])
            : collect();

        $snapshots = (Schema::hasTable('student_academic_snapshots') && ! empty($studentIds))
            ? StudentAcademicSnapshot::whereIn('student_id', $studentIds)
                ->when($selectedPeriod, fn ($q) => $q->where('academic_period_id', $selectedPeriod->id))
                ->get()
                ->keyBy('student_id')
            : collect();

        $lmsSnaps = (Schema::hasTable('lms_student_snapshots') && ! empty($studentIds))
            ? LmsStudentSnapshot::whereIn('student_id', $studentIds)
                ->when($selectedPeriod, fn ($q) => $q->where('academic_period_id', $selectedPeriod->id))
                ->get()
                ->keyBy('student_id')
            : collect();

        $doneIds = $sessions->where('session_type', AdvisingSession::TYPE_MANDATORY)->pluck('student_id')->unique()->flip()->all();
        $approvedIds = $sessions->where('status', 'approved')->pluck('student_id')->unique()->flip()->all();
        $attByStudent = $attendances->keyBy('student_id');

        $ews = app(PerwalianEarlyWarningService::class)->analyze($studentIds, $selectedPeriod?->id);

        // Per-angkatan coverage & IPK
        $cohortMap = [];
        $repeatStudents = collect();
        foreach ($students as $s) {
            $yr = (string) ($s->entry_year ?: 'Lainnya');
            if (! isset($cohortMap[$yr])) {
                $cohortMap[$yr] = [
                    'year' => $yr,
                    'total' => 0,
                    'advising_done' => 0,
                    'hadir' => 0,
                    'izin' => 0,
                    'alpha' => 0,
                    'krs_yes' => 0,
                    'ipk_sum' => 0.0,
                    'ipk_cnt' => 0,
                    'ips_sum' => 0.0,
                    'ips_cnt' => 0,
                ];
            }
            $cohortMap[$yr]['total']++;
            if (isset($doneIds[$s->id]) || isset($approvedIds[$s->id])) {
                $cohortMap[$yr]['advising_done']++;
            }
            $att = $attByStudent->get($s->id);
            if ($att) {
                if ($att->status === 'hadir') {
                    $cohortMap[$yr]['hadir']++;
                } elseif ($att->status === 'izin') {
                    $cohortMap[$yr]['izin']++;
                } elseif ($att->status === 'tidak_hadir') {
                    $cohortMap[$yr]['alpha']++;
                }
            }
            $snap = $snapshots->get($s->id);
            if ($snap) {
                if ($snap->krs_submitted) {
                    $cohortMap[$yr]['krs_yes']++;
                }
                if ($snap->ipk !== null && (float) $snap->ipk > 0) {
                    $cohortMap[$yr]['ipk_sum'] += (float) $snap->ipk;
                    $cohortMap[$yr]['ipk_cnt']++;
                }
                if ($snap->ips !== null && (float) $snap->ips > 0) {
                    $cohortMap[$yr]['ips_sum'] += (float) $snap->ips;
                    $cohortMap[$yr]['ips_cnt']++;
                }
                if ((int) $snap->failed_course_count > 0) {
                    $repeatStudents->push([
                        'name' => $s->name,
                        'nim' => $s->identifier ?? '-',
                        'entry_year' => $s->entry_year ?? '-',
                        'ipk' => $snap->ipk,
                        'failed_count' => (int) $snap->failed_course_count,
                    ]);
                }
            }
        }
        krsort($cohortMap);
        $cohortRows = collect($cohortMap)->map(function (array $c) {
            $c['rate'] = $c['total'] > 0 ? round(($c['advising_done'] / $c['total']) * 100, 1) : 0.0;
            $c['krs_rate'] = $c['total'] > 0 ? round(($c['krs_yes'] / $c['total']) * 100, 1) : 0.0;
            $c['avg_ipk'] = $c['ipk_cnt'] > 0 ? round($c['ipk_sum'] / $c['ipk_cnt'], 2) : 0.0;
            $c['avg_ips'] = $c['ips_cnt'] > 0 ? round($c['ips_sum'] / $c['ips_cnt'], 2) : 0.0;

            return $c;
        })->values();

        // Kinerja Dosen PA
        $advisorsByStudent = Schema::hasTable('academic_advisors') && ! empty($studentIds)
            ? AcademicAdvisor::whereIn('student_id', $studentIds)->get(['student_id', 'advisor_id'])
            : collect();
        $dosens = Schema::hasTable('users')
            ? User::whereIn('role', ['dosen', 'kaprodi'])->where('is_active', true)->orderBy('name')->get(['id', 'name', 'identifier'])
            : collect();

        $kinerjaPaRows = $dosens->map(function (User $d) use ($advisorsByStudent, $doneIds, $approvedIds, $attByStudent) {
            $myStudents = $advisorsByStudent->where('advisor_id', $d->id)->pluck('student_id')->all();
            $total = count($myStudents);
            $done = 0;
            $hadir = 0;
            foreach ($myStudents as $sid) {
                if (isset($doneIds[$sid]) || isset($approvedIds[$sid])) {
                    $done++;
                }
                if (($attByStudent->get($sid)?->status ?? '') === 'hadir') {
                    $hadir++;
                }
            }

            return [
                'name' => $d->name,
                'nidn' => $d->identifier ?? '-',
                'total_students' => $total,
                'advising_done' => $done,
                'advising_pending' => max(0, $total - $done),
                'rate' => $total > 0 ? round(($done / $total) * 100, 1) : 0.0,
                'hadir_count' => $hadir,
            ];
        })->filter(fn ($r) => $r['total_students'] > 0)->sortByDesc('total_students')->values();

        // Sebaran Wilayah (safe optional column check)
        $regionRows = collect();
        if (Schema::hasTable('users') && ! empty($studentIds)) {
            $hasCity = Schema::hasColumn('users', 'city');
            $hasProvince = Schema::hasColumn('users', 'province');
            if ($hasCity || $hasProvince) {
                $cols = array_filter(['id', $hasCity ? 'city' : null, $hasProvince ? 'province' : null]);
                $regionRows = User::whereIn('id', $studentIds)->get($cols)
                    ->groupBy(function ($u) use ($hasCity, $hasProvince) {
                        $label = trim((string) (($hasCity ? $u->city : '') ?: ($hasProvince ? $u->province : '')));

                        return $label !== '' ? $label : 'Belum Diisi';
                    })
                    ->map(fn ($grp, $label) => ['region' => $label, 'count' => $grp->count()])
                    ->sortByDesc('count')
                    ->values();
            }
        }

        // Tren Lintas Semester (last 6 periods)
        $trendRows = $ctx['periods']->take(6)->map(function (AcademicPeriod $p) use ($studentIds) {
            $done = Schema::hasTable('advising_sessions') && ! empty($studentIds)
                ? AdvisingSession::where('academic_period_id', $p->id)->whereIn('student_id', $studentIds)->distinct('student_id')->count('student_id')
                : 0;
            $krs = Schema::hasTable('student_academic_snapshots') && ! empty($studentIds)
                ? StudentAcademicSnapshot::where('academic_period_id', $p->id)->whereIn('student_id', $studentIds)->where('krs_submitted', true)->count()
                : 0;
            $avgIpk = Schema::hasTable('student_academic_snapshots') && ! empty($studentIds)
                ? StudentAcademicSnapshot::where('academic_period_id', $p->id)->whereIn('student_id', $studentIds)->whereNotNull('ipk')->avg('ipk')
                : 0;
            $lmsSynced = Schema::hasTable('lms_student_snapshots') && ! empty($studentIds)
                ? LmsStudentSnapshot::where('academic_period_id', $p->id)->whereIn('student_id', $studentIds)->count()
                : 0;

            return [
                'period_name' => $p->name,
                'is_active' => (bool) $p->is_active,
                'advising_done' => $done,
                'krs_submitted' => $krs,
                'avg_ipk' => $avgIpk ? round((float) $avgIpk, 2) : 0.0,
                'lms_synced' => $lmsSynced,
            ];
        })->values();

        $totalStudents = $students->count();
        $advisingDone = count(array_unique(array_merge(array_keys($doneIds), array_keys($approvedIds))));
        $ipkValues = $snapshots->pluck('ipk')->filter(fn ($v) => $v !== null && (float) $v > 0);

        return array_merge($ctx, [
            'section' => $section,
            'kpis' => [
                'total_students' => $totalStudents,
                'advising_done' => $advisingDone,
                'advising_rate' => $totalStudents > 0 ? round(($advisingDone / $totalStudents) * 100, 1) : 0.0,
                'krs_submitted' => $snapshots->where('krs_submitted', true)->count(),
                'avg_ipk' => $ipkValues->isNotEmpty() ? round((float) $ipkValues->avg(), 2) : 0.0,
                'ews_count' => $ews['summary']['total_at_risk'] ?? 0,
                'lms_passive_count' => $ews['summary']['lms_passive_count'] ?? 0,
            ],
            'cohortRows' => $cohortRows,
            'ewsSummary' => $ews['summary'],
            'ewsStudents' => $ews['students'],
            'repeatStudents' => $repeatStudents->sortByDesc('failed_count')->take(25)->values(),
            'kinerjaPaRows' => $kinerjaPaRows,
            'regionRows' => $regionRows,
            'trendRows' => $trendRows,
        ]);
    }

    public function buildPerkuliahan(array $filters = [], string $section = 'audit-kelas'): array
    {
        $ctx = $this->resolveBaseContext($filters);
        $selectedPeriod = $ctx['selectedPeriod'];
        $periodId = $selectedPeriod?->id;

        $audits = (Schema::hasTable('lms_course_audits') && $periodId)
            ? LmsCourseAudit::where('academic_period_id', $periodId)
                ->orderBy('completeness_score')
                ->orderBy('fullname')
                ->get()
            : collect();

        $studentSnaps = (Schema::hasTable('lms_student_snapshots') && $periodId)
            ? LmsStudentSnapshot::with('student:id,name,identifier,entry_year')
                ->where('academic_period_id', $periodId)
                ->get()
            : collect();

        $lmsConfig = app(MoodleLmsService::class)->getConfig();

        // Flattened teacher rows
        $teacherRows = collect();
        foreach ($audits as $audit) {
            $teachers = is_array($audit->teachers) ? $audit->teachers : [];
            if (empty($teachers)) {
                $teacherRows->push([
                    'course_fullname' => $audit->fullname,
                    'course_shortname' => $audit->shortname,
                    'teacher_name' => 'Belum ada pengajar',
                    'teacher_nidn' => '-',
                    'last_access_at' => null,
                    'filled_sections' => $audit->filled_section_count,
                    'total_modules' => $audit->total_modules,
                    'completeness_score' => $audit->completeness_score,
                ]);
                continue;
            }
            foreach ($teachers as $t) {
                $ts = isset($t['lastaccess']) ? (int) $t['lastaccess'] : 0;
                $teacherRows->push([
                    'course_fullname' => $audit->fullname,
                    'course_shortname' => $audit->shortname,
                    'teacher_name' => (string) ($t['fullname'] ?? '-'),
                    'teacher_nidn' => (string) ($t['username'] ?? '-'),
                    'last_access_at' => $ts > 0 ? Carbon::createFromTimestamp($ts) : null,
                    'filled_sections' => $audit->filled_section_count,
                    'total_modules' => $audit->total_modules,
                    'completeness_score' => $audit->completeness_score,
                ]);
            }
        }

        $passiveSnaps = $studentSnaps->filter(fn ($s) => ! $s->last_access_at || ($s->inactive_days !== null && $s->inactive_days >= 14));
        $emailDefaultSnaps = $studentSnaps->where('email_needs_update', true);

        $sortedStudentSnaps = $studentSnaps->sortBy(function (LmsStudentSnapshot $s) {
            if (! $s->last_access_at) {
                return 0;
            }

            return $s->last_access_at->timestamp;
        })->values();

        $totalAudited = $audits->count();
        $amiCompliance = [
            'sections_ok' => $audits->where('filled_section_count', '>=', 8)->count(),
            'eval_ok' => $audits->filter(fn ($a) => ($a->assignment_count + $a->quiz_count) >= 1)->count(),
            'teacher_active' => $audits->filter(fn ($a) => $a->teacher_last_access_at && $a->teacher_last_access_at->diffInDays(now()) <= 30)->count(),
            'students_active_70' => $audits->filter(fn ($a) => $a->student_count > 0 && ($a->active_student_count / $a->student_count) >= 0.70)->count(),
        ];

        // Comparison: Neo Feeder (GetListAktivitasAjarDosen) vs LMS Unsub
        $feederRealizations = (Schema::hasTable('feeder_course_realizations') && $periodId)
            ? FeederCourseRealization::where('academic_period_id', $periodId)
                ->orderBy('nama_mata_kuliah')
                ->orderBy('nama_kelas_kuliah')
                ->get()
            : collect();

        $normalizeCourseKey = function (string $value): string {
            return (string) preg_replace('/[^a-z0-9]+/', '', mb_strtolower($value));
        };

        $lmsByKey = $audits->keyBy(fn (LmsCourseAudit $a) => $normalizeCourseKey($a->fullname));
        $feederVsLmsRows = $feederRealizations->map(function (FeederCourseRealization $f) use ($audits, $lmsByKey, $normalizeCourseKey) {
            $fKey = $normalizeCourseKey($f->nama_mata_kuliah);
            $matched = $lmsByKey->get($fKey);
            if (! $matched && $fKey !== '') {
                $matched = $audits->first(function (LmsCourseAudit $a) use ($fKey, $normalizeCourseKey) {
                    $aKey = $normalizeCourseKey($a->fullname);
                    return $aKey !== '' && (str_contains($aKey, $fKey) || str_contains($fKey, $aKey));
                });
            }

            $rencana = max(1, (int) ($f->rencana_minggu_pertemuan ?: 16));
            $feederVal = (int) $f->realisasi_minggu_pertemuan;
            $lmsVal = $matched ? (int) $matched->filled_section_count : null;
            $delta = $lmsVal !== null ? ($lmsVal - $feederVal) : null;

            if ($lmsVal === null) {
                $statusKey = 'unmatched';
                $statusLabel = 'Belum di LMS';
            } elseif (abs($delta) === 0 && $feederVal >= 14) {
                $statusKey = 'ok';
                $statusLabel = 'Selaras';
            } elseif (abs($delta) <= 2) {
                $statusKey = 'warn';
                $statusLabel = 'Selisih Ringan';
            } else {
                $statusKey = 'bad';
                $statusLabel = 'Perlu Audit';
            }

            return [
                'course_name' => $f->nama_mata_kuliah,
                'class_name' => $f->nama_kelas_kuliah ?: '-',
                'course_code' => $f->kode_mata_kuliah ?: '-',
                'sks' => $f->sks_mk,
                'teacher_name' => $f->nama_dosen ?: '-',
                'rencana' => $rencana,
                'feeder_realisasi' => $feederVal,
                'lms_filled' => $lmsVal,
                'lms_score' => $matched?->completeness_score,
                'delta' => $delta,
                'status_key' => $statusKey,
                'status_label' => $statusLabel,
            ];
        })->values();

        $feederStats = [
            'total_classes' => $feederRealizations->count(),
            'avg_feeder' => $feederRealizations->isNotEmpty() ? round((float) $feederRealizations->avg('realisasi_minggu_pertemuan'), 1) : 0.0,
            'avg_lms' => $feederVsLmsRows->whereNotNull('lms_filled')->isNotEmpty() ? round((float) $feederVsLmsRows->whereNotNull('lms_filled')->avg('lms_filled'), 1) : 0.0,
            'needs_audit_count' => $feederVsLmsRows->whereIn('status_key', ['bad', 'unmatched'])->count(),
            'last_synced_at' => $feederRealizations->max('synced_at'),
        ];

        return array_merge($ctx, [
            'section' => $section,
            'lmsConfig' => $lmsConfig,
            'kpis' => [
                'courses_audited' => $totalAudited,
                'avg_completeness' => $totalAudited > 0 ? (int) round($audits->avg('completeness_score')) : 0,
                'complete_courses' => $audits->where('completeness_score', '>=', 75)->count(),
                'needs_attention_courses' => $audits->where('completeness_score', '<', 50)->count(),
                'students_synced' => $studentSnaps->count(),
                'students_passive' => $passiveSnaps->count(),
                'students_email_default' => $emailDefaultSnaps->count(),
                'total_assignments_quizzes' => (int) $audits->sum('assignment_count') + (int) $audits->sum('quiz_count'),
            ],
            'audits' => $audits,
            'teacherRows' => $teacherRows,
            'studentSnaps' => $sortedStudentSnaps,
            'evalAudits' => $audits->sortBy(fn ($a) => $a->assignment_count + $a->quiz_count)->values(),
            'amiCompliance' => $amiCompliance,
            'feederVsLmsRows' => $feederVsLmsRows,
            'feederStats' => $feederStats,
        ]);
    }

    public function buildAlumniKepuasan(array $filters = [], string $section = 'alumni'): array
    {
        $ctx = $this->resolveBaseContext($filters);
        $selectedPeriod = $ctx['selectedPeriod'];
        $studyProgram = $ctx['filters']['study_program'];

        $alumni = Schema::hasTable('alumni_profiles')
            ? AlumniProfile::when($studyProgram !== '', fn ($q) => $q->where('study_program', $studyProgram))->get()
            : collect();

        $tracers = Schema::hasTable('tracer_study_responses')
            ? TracerStudyResponse::when($studyProgram !== '', fn ($q) => $q->where('study_program', $studyProgram))
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->get()
            : collect();

        $surveys = Schema::hasTable('satisfaction_surveys')
            ? SatisfactionSurvey::when($selectedPeriod, fn ($q) => $q->where('academic_period_id', $selectedPeriod->id))
                ->orderByDesc('submitted_at')
                ->orderByDesc('id')
                ->get()
            : collect();

        $employerSurveysCount = Schema::hasTable('employer_satisfaction_surveys')
            ? EmployerSatisfactionSurvey::count()
            : 0;

        $totalAlumni = $alumni->count();
        $workingCount = $alumni->whereIn('employment_status', ['working', 'entrepreneur', 'further_study'])->count();

        $alumniStatusRows = collect(AlumniProfile::EMPLOYMENT_STATUSES)->map(function (string $label, string $key) use ($alumni) {
            return ['key' => $key, 'label' => $label, 'count' => $alumni->where('employment_status', $key)->count()];
        })->values();

        $alumniGradYears = $alumni->groupBy(fn ($a) => $a->graduation_year ?: 'Lainnya')
            ->map(fn ($grp, $yr) => [
                'year' => $yr,
                'total' => $grp->count(),
                'working' => $grp->whereIn('employment_status', ['working', 'entrepreneur'])->count(),
                'avg_gpa' => $grp->whereNotNull('gpa')->avg('gpa') ? round((float) $grp->whereNotNull('gpa')->avg('gpa'), 2) : 0.0,
            ])
            ->sortByDesc('year')
            ->values();

        $tracerF8Rows = collect(TracerStudyResponse::F8_OPTIONS)->map(function (string $label, int $code) use ($tracers) {
            return ['code' => $code, 'label' => $label, 'count' => $tracers->where('f8', $code)->count()];
        })->values();

        $waitingMonths = $tracers->pluck('f502')->filter(fn ($v) => $v !== null && is_numeric($v) && (float) $v >= 0);
        $avgWaiting = $waitingMonths->isNotEmpty() ? round((float) $waitingMonths->avg(), 1) : 0.0;

        $categoryRows = collect(SatisfactionSurvey::CATEGORIES)->map(function (array $meta, string $key) use ($surveys) {
            $sub = $surveys->where('category', $key);
            $scores = $sub->map(function (SatisfactionSurvey $s) {
                $vals = collect([
                    $s->score_reliability,
                    $s->score_responsiveness,
                    $s->score_assurance,
                    $s->score_empathy,
                    $s->score_tangibles,
                ])->filter(fn ($v) => $v !== null && $v > 0);

                return $vals->isNotEmpty() ? $vals->avg() : null;
            })->filter();

            return [
                'key' => $key,
                'label' => $meta['short_label'],
                'target' => $meta['target_label'],
                'count' => $sub->count(),
                'avg_score' => $scores->isNotEmpty() ? round((float) $scores->avg(), 2) : 0.0,
            ];
        })->values();

        $aspectRows = collect(SatisfactionSurvey::ASPECTS)->map(function (string $label, string $col) use ($surveys) {
            $vals = $surveys->pluck($col)->filter(fn ($v) => $v !== null && $v > 0);

            return [
                'key' => $col,
                'label' => $label,
                'avg_score' => $vals->isNotEmpty() ? round((float) $vals->avg(), 2) : 0.0,
            ];
        })->values();

        $allIkmScores = $categoryRows->pluck('avg_score')->filter(fn ($v) => $v > 0);
        $avgIkm = $allIkmScores->isNotEmpty() ? round((float) $allIkmScores->avg(), 2) : 0.0;

        $feedbackRows = $surveys->filter(fn ($s) => trim((string) $s->feedback) !== '')
            ->take(30)
            ->map(fn (SatisfactionSurvey $s) => [
                'category' => SatisfactionSurvey::CATEGORIES[$s->category]['target_label'] ?? ucfirst((string) $s->category),
                'respondent_name' => $s->respondent_name ?: 'Anonim',
                'feedback' => $s->feedback,
                'submitted_at' => $s->submitted_at?->translatedFormat('d M Y') ?? $s->created_at?->translatedFormat('d M Y') ?? '-',
            ])
            ->values();

        return array_merge($ctx, [
            'section' => $section,
            'kpis' => [
                'total_alumni' => $totalAlumni,
                'alumni_working_rate' => $totalAlumni > 0 ? round(($workingCount / $totalAlumni) * 100, 1) : 0.0,
                'tracer_count' => $tracers->count(),
                'avg_waiting_months' => $avgWaiting,
                'survey_count' => $surveys->count() + $employerSurveysCount,
                'avg_ikm' => $avgIkm,
            ],
            'alumniStatusRows' => $alumniStatusRows,
            'alumniGradYears' => $alumniGradYears,
            'tracerF8Rows' => $tracerF8Rows,
            'tracers' => $tracers->take(25),
            'categoryRows' => $categoryRows,
            'aspectRows' => $aspectRows,
            'employerSurveysCount' => $employerSurveysCount,
            'feedbackRows' => $feedbackRows,
        ]);
    }
}

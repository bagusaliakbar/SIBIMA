<?php

namespace App\Services;

use App\Models\AcademicPeriod;
use App\Models\Graduation;
use App\Models\MbkmPartner;
use App\Models\MbkmRegistration;
use App\Models\MbkmSeminar;
use App\Models\SeminarApplication;
use App\Models\SeminarRevision;
use App\Models\SeminarScheduleDetail;
use App\Models\Thesis;
use App\Models\ThesisDefenseApplication;
use App\Models\ThesisDefenseRevision;
use App\Models\ThesisDefenseScheduleDetail;
use App\Models\ThesisRepository;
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
                'mentoringSessions:id,thesis_id,dosen_id,status,is_absent,scheduled_date,created_at',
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
                ->map(fn ($s) => $s->scheduled_date ? Carbon::parse($s->scheduled_date) : $s->created_at)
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
}

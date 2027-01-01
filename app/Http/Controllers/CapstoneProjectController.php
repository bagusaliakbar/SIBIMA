<?php

namespace App\Http\Controllers;

use App\Models\AcademicPeriod;
use App\Models\CapstoneAttendance;
use App\Models\CapstoneAttendanceSession;
use App\Models\CapstoneEvaluation;
use App\Models\CapstoneLecturer;
use App\Models\CapstoneMember;
use App\Models\CapstoneMentoringLog;
use App\Models\CapstoneMilestone;
use App\Models\CapstonePeerReview;
use App\Models\CapstoneProject;
use App\Models\CapstoneProjectValidation;
use App\Models\CapstoneRoleInterest;
use App\Models\CapstoneStudentPlot;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class CapstoneProjectController extends Controller
{
    private function ensureModuleAccess(): User
    {
        $user = Auth::user();
        $allowedRoles = config('modules.items.capstone.roles', ['mahasiswa', 'dosen', 'kaprodi', 'admin']);
        if (! $user || ! in_array($user->role, $allowedRoles, true)) {
            abort(403, 'Anda tidak memiliki akses ke modul Bimbingan Capstone Project.');
        }

        if ($user->role === 'dosen' && ! $user->isCapstoneEligible()) {
            $msg = 'Modul Bimbingan Capstone Project hanya dapat diakses oleh dosen yang telah diplot oleh Kaprodi melalui menu Plot Dosen Capstone.';

            throw new HttpResponseException(
                redirect()->route('portal.index')
                    ->with('capstone_locked', true)
                    ->with('locked_title', 'Khusus Dosen Capstone Terplot')
                    ->with('locked_message', $msg)
            );
        }

        if ($user->role === 'mahasiswa' && ! $user->isCapstoneEligible()) {
            $sem = $user->getEffectiveSemester();
            $semInfo = $sem ? "Saat ini Anda terdeteksi berada di Semester {$sem}." : 'Data angkatan/semester Anda belum tercatat di sistem.';
            $msg = "Modul Bimbingan Capstone Project aktif otomatis untuk mahasiswa Semester 6. {$semInfo} Jika Anda mahasiswa Semester > 6 yang sudah pernah mengambil atau mengulang Capstone Project, silakan hubungi Kaprodi agar data tim Anda diinput ke sistem.";

            throw new HttpResponseException(
                redirect()->route('portal.index')
                    ->with('capstone_locked', true)
                    ->with('locked_title', 'Modul Khusus Mahasiswa Semester 6')
                    ->with('locked_message', $msg)
                    ->with('info', $msg)
            );
        }

        return $user;
    }

    private function ensureManager(): User
    {
        $user = $this->ensureModuleAccess();
        if (! in_array($user->role, ['admin', 'kaprodi'], true)) {
            abort(403, 'Hanya Admin atau Kaprodi yang dapat melakukan tindakan ini.');
        }

        return $user;
    }

    private function isManager(User $user): bool
    {
        return in_array($user->role, ['admin', 'kaprodi'], true);
    }

    private function isMember(User $user, CapstoneProject $project): bool
    {
        return $project->members()->where('student_id', $user->id)->exists();
    }

    private function isLeader(User $user, CapstoneProject $project): bool
    {
        return $project->members()
            ->where('student_id', $user->id)
            ->where('member_role', CapstoneMember::ROLE_LEADER)
            ->exists();
    }

    private function activePlottedLecturers()
    {
        return CapstoneLecturer::query()
            ->with('dosen:id,name,identifier')
            ->where('is_active', true)
            ->orderBy('id')
            ->get();
    }

    private function approvedAttendanceSessionCountsByProject($projects): array
    {
        $collection = collect($projects)->filter();
        if ($collection->isEmpty()) {
            return [];
        }

        $memberRows = CapstoneMember::query()
            ->whereIn('capstone_project_id', $collection->pluck('id')->all())
            ->get(['capstone_project_id', 'student_id']);

        $studentIds = $memberRows->pluck('student_id')->filter()->unique()->values()->all();
        if (empty($studentIds)) {
            return [];
        }

        $sessionsByStudent = CapstoneAttendance::query()
            ->whereIn('student_id', $studentIds)
            ->where('status', CapstoneAttendance::STATUS_HADIR)
            ->where('validation_status', CapstoneAttendance::VAL_APPROVED)
            ->get(['capstone_attendance_session_id', 'student_id'])
            ->groupBy('student_id');

        $studentsByProject = $memberRows->groupBy('capstone_project_id');
        $counts = [];
        foreach ($collection as $proj) {
            $pStudents = $studentsByProject->get($proj->id, collect())->pluck('student_id')->all();
            $sessionIds = [];
            foreach ($pStudents as $sid) {
                foreach ($sessionsByStudent->get($sid, collect()) as $att) {
                    $sessionIds[$att->capstone_attendance_session_id] = true;
                }
            }
            $counts[$proj->id] = count($sessionIds);
        }

        return $counts;
    }

    private function canManageAttendance(User $user): bool
    {
        return $this->isManager($user) || ($user->role === 'dosen' && $user->isCapstoneEligible());
    }

    private function ensureCanView(User $user, CapstoneProject $project): void
    {
        if ($this->isManager($user)) {
            return;
        }
        if ($user->role === 'dosen' && $user->isCapstoneEligible()) {
            return;
        }
        if ((int) $project->supervisor_id === (int) $user->id) {
            return;
        }
        if ($this->isMember($user, $project)) {
            return;
        }

        abort(403, 'Anda tidak memiliki akses ke proyek Capstone ini.');
    }

    private function ensureCanReview(User $user, CapstoneProject $project): void
    {
        if ($this->isManager($user)) {
            return;
        }
        if ((int) $project->supervisor_id === (int) $user->id) {
            return;
        }
        if ($user->role === 'dosen' && $user->isCapstoneEligible()) {
            return;
        }

        abort(403, 'Hanya Dosen Pembimbing atau Kaprodi/Admin yang dapat memberikan review atau penilaian.');
    }

    public function index(Request $request)
    {
        $user = $this->ensureModuleAccess();
        $request->session()->put('active_module', 'capstone');

        $isManager = $this->isManager($user);
        $isDosen = $user->role === 'dosen';
        $activePeriod = AcademicPeriod::activeFor('capstone');
        $activePeriodId = $activePeriod?->id;
        $periods = AcademicPeriod::orderByDesc('start_date')->orderByDesc('id')->get();

        $baseQuery = CapstoneProject::query()
            ->with(['academicPeriod', 'supervisor', 'members.student', 'mentoringLogs', 'milestones']);

        if ($isDosen) {
            $baseQuery->where(fn ($q) => $q->where('supervisor_id', $user->id)->orWhereNull('supervisor_id'));
        } elseif ($user->role === 'mahasiswa') {
            $baseQuery->whereHas('members', fn ($q) => $q->where('student_id', $user->id));
        }

        $statsSource = (clone $baseQuery)->get();
        $stats = [
            'total' => $statsSource->count(),
            'pending' => $statsSource->whereIn('status', [CapstoneProject::STATUS_PENDING, CapstoneProject::STATUS_REVISION])->count(),
            'active' => $statsSource->where('status', CapstoneProject::STATUS_ACTIVE)->count(),
            'completed' => $statsSource->where('status', CapstoneProject::STATUS_COMPLETED)->count(),
            'legacy' => $statsSource->where('is_legacy', true)->count(),
            'total_logs' => $statsSource->sum(fn ($p) => $p->mentoringLogs->count()),
            'pending_logs' => $statsSource->sum(fn ($p) => $p->mentoringLogs->where('status', CapstoneMentoringLog::STATUS_PENDING)->count()),
        ];

        $periodFilter = $request->query('period_id');
        $statusFilter = $request->query('status');
        $typeFilter = $request->query('type', 'all');
        $search = trim((string) $request->query('search', ''));

        $projectsQuery = (clone $baseQuery);

        if ($periodFilter) {
            $projectsQuery->where('academic_period_id', (int) $periodFilter);
        }
        if ($statusFilter && array_key_exists($statusFilter, CapstoneProject::STATUSES)) {
            $projectsQuery->where('status', $statusFilter);
        }
        if ($typeFilter === 'legacy') {
            $projectsQuery->where('is_legacy', true);
        } elseif ($typeFilter === 'reguler') {
            $projectsQuery->where('is_legacy', false);
        }
        if ($search !== '') {
            $projectsQuery->where(function ($q) use ($search) {
                $q->where('team_name', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('partner_name', 'like', "%{$search}%")
                    ->orWhereHas('members.student', function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%")
                            ->orWhere('identifier', 'like', "%{$search}%");
                    })
                    ->orWhereHas('supervisor', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
            });
        }

        $projects = $projectsQuery
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $canStudentCreate = false;
        if ($user->role === 'mahasiswa') {
            $hasOpenProject = CapstoneProject::whereHas('members', fn ($q) => $q->where('student_id', $user->id))
                ->whereIn('status', [CapstoneProject::STATUS_PENDING, CapstoneProject::STATUS_REVISION, CapstoneProject::STATUS_ACTIVE])
                ->exists();
            $canStudentCreate = ! $hasOpenProject && $user->isCapstoneSemesterEligible($activePeriod);
        }

        $scopePeriod = fn ($query) => $query->when(
            $activePeriodId !== null,
            fn ($q) => $q->where('academic_period_id', $activePeriodId),
            fn ($q) => $q->whereNull('academic_period_id')
        );

        $managerDashboard = null;
        $dosenDashboard = null;
        $studentDashboard = null;

        if ($isManager) {
            $periodInterests = $scopePeriod(CapstoneRoleInterest::query())->get(['id', 'preferred_role']);
            $periodPlots = $scopePeriod(CapstoneStudentPlot::query())->get(['id', 'group_number']);

            $managerDashboard = [
                'interest_count' => $periodInterests->count(),
                'interest_by_role' => [
                    CapstoneRoleInterest::ROLE_PROJECT_MANAGER => $periodInterests->where('preferred_role', CapstoneRoleInterest::ROLE_PROJECT_MANAGER)->count(),
                    CapstoneRoleInterest::ROLE_ANALYST => $periodInterests->where('preferred_role', CapstoneRoleInterest::ROLE_ANALYST)->count(),
                    CapstoneRoleInterest::ROLE_PROGRAMMER => $periodInterests->where('preferred_role', CapstoneRoleInterest::ROLE_PROGRAMMER)->count(),
                    CapstoneRoleInterest::ROLE_UIUX => $periodInterests->where('preferred_role', CapstoneRoleInterest::ROLE_UIUX)->count(),
                ],
                'plotted_students' => $periodPlots->count(),
                'plotted_groups' => $periodPlots->pluck('group_number')->unique()->count(),
                'plotted_lecturers' => CapstoneLecturer::where('is_active', true)->count(),
            ];
        } elseif ($isDosen) {
            $periodPlots = $scopePeriod(CapstoneStudentPlot::query())->get(['id', 'group_number']);
            $dosenProjectIds = $statsSource->pluck('id')->all();

            $pendingLogs = empty($dosenProjectIds)
                ? collect()
                : CapstoneMentoringLog::query()
                    ->with(['project:id,team_name,title', 'submitter:id,name'])
                    ->whereIn('capstone_project_id', $dosenProjectIds)
                    ->where('status', CapstoneMentoringLog::STATUS_PENDING)
                    ->orderByDesc('session_date')
                    ->orderByDesc('id')
                    ->limit(5)
                    ->get();

            $plottedLecturersCount = CapstoneLecturer::where('is_active', true)->count();

            $pendingProjects = $scopePeriod(CapstoneProject::query())
                ->with(['members.student:id,name,identifier', 'reviewer:id,name', 'validations.validator:id,name'])
                ->where('is_legacy', false)
                ->whereIn('status', [CapstoneProject::STATUS_PENDING, CapstoneProject::STATUS_REVISION])
                ->whereDoesntHave('validations', function ($q) use ($user) {
                    $q->where('validator_id', $user->id)
                        ->where('decision', CapstoneProjectValidation::DECISION_APPROVED);
                })
                ->orderByDesc('id')
                ->limit(8)
                ->get();

            $dosenDashboard = [
                'plotted_groups' => $periodPlots->pluck('group_number')->unique()->count(),
                'interest_count' => $scopePeriod(CapstoneRoleInterest::query())->count(),
                'pending_logs' => $pendingLogs,
                'pending_projects' => $pendingProjects,
                'plotted_lecturers_count' => $plottedLecturersCount,
            ];
        } else {
            $studentInterest = $scopePeriod(CapstoneRoleInterest::query())
                ->where('student_id', $user->id)
                ->first()
                ?? CapstoneRoleInterest::where('student_id', $user->id)
                    ->orderByDesc('submitted_at')
                    ->orderByDesc('id')
                    ->first();

            $studentPlot = $scopePeriod(CapstoneStudentPlot::query())
                ->where('student_id', $user->id)
                ->first();

            $slotOrder = array_flip(array_keys(CapstoneStudentPlot::ROLE_SLOTS));
            $groupPlots = collect();
            $groupInterests = collect();

            if ($studentPlot) {
                $groupPlots = $scopePeriod(CapstoneStudentPlot::query())
                    ->with(['student:id,name,identifier,phone_number'])
                    ->where('group_number', $studentPlot->group_number)
                    ->get()
                    ->sortBy(fn (CapstoneStudentPlot $p) => [$slotOrder[$p->role_slot] ?? 99, $p->id])
                    ->values();

                $teammateIds = $groupPlots->pluck('student_id')->all();
                $groupInterests = $scopePeriod(CapstoneRoleInterest::query())
                    ->whereIn('student_id', $teammateIds)
                    ->get()
                    ->keyBy('student_id');
            }

            $studentProject = $statsSource->sortByDesc('id')->first();
            $recentLogs = $studentProject
                ? $studentProject->mentoringLogs->take(5)->values()
                : collect();

            $studentDashboard = [
                'interest' => $studentInterest,
                'plot' => $studentPlot,
                'group_plots' => $groupPlots,
                'group_interests' => $groupInterests,
                'project' => $studentProject,
                'recent_logs' => $recentLogs,
            ];
        }

        $plottedLecturers = $this->activePlottedLecturers();

        $attendanceSource = collect($projects instanceof \Illuminate\Contracts\Pagination\Paginator ? $projects->items() : $projects);
        if (! empty($studentDashboard['project'])) {
            $attendanceSource->push($studentDashboard['project']);
        }
        $attendanceCounts = $this->approvedAttendanceSessionCountsByProject($attendanceSource->unique('id'));

        $eligibilityMap = [];
        foreach ($attendanceSource->unique('id') as $projItem) {
            $eligibilityMap[$projItem->id] = $projItem->mentoringEligibility($attendanceCounts[$projItem->id] ?? 0);
        }
        if ($studentDashboard !== null) {
            $sp = $studentDashboard['project'];
            $studentDashboard['eligibility'] = $sp ? ($eligibilityMap[$sp->id] ?? $sp->mentoringEligibility(0)) : null;
        }

        return view('capstone.index', compact(
            'user',
            'isManager',
            'isDosen',
            'activePeriod',
            'periods',
            'stats',
            'projects',
            'periodFilter',
            'statusFilter',
            'typeFilter',
            'search',
            'canStudentCreate',
            'managerDashboard',
            'dosenDashboard',
            'studentDashboard',
            'plottedLecturers',
            'eligibilityMap'
        ));
    }

    public function create(Request $request)
    {
        $user = $this->ensureModuleAccess();
        $isManager = $this->isManager($user);
        $activePeriod = AcademicPeriod::activeFor('capstone');
        $periods = AcademicPeriod::orderByDesc('start_date')->orderByDesc('id')->get();
        $isLegacyDefault = $isManager && $request->boolean('legacy');

        if (! $isManager && $user->role !== 'mahasiswa') {
            abort(403, 'Dosen tidak dapat mengajukan proyek Capstone baru.');
        }

        if ($user->role === 'mahasiswa') {
            $hasOpenProject = CapstoneProject::whereHas('members', fn ($q) => $q->where('student_id', $user->id))
                ->whereIn('status', [CapstoneProject::STATUS_PENDING, CapstoneProject::STATUS_REVISION, CapstoneProject::STATUS_ACTIVE])
                ->exists();
            if ($hasOpenProject) {
                return redirect()->route('capstone.index')
                    ->with('info', 'Anda sudah terdaftar pada tim Capstone Project yang sedang aktif atau menunggu verifikasi.');
            }
            if (! $user->isCapstoneSemesterEligible($activePeriod)) {
                $allowedLabel = implode(' / ', User::capstoneEligibleSemesters());

                return redirect()->route('capstone.index')
                    ->with('info', "Pengajuan tim baru hanya dibuka untuk mahasiswa Semester {$allowedLabel}.");
            }
        }

        $supervisors = $isManager
            ? User::whereIn('role', ['dosen', 'kaprodi'])->orderBy('name')->get(['id', 'name', 'identifier', 'role'])
            : collect();

        $allStudents = User::where('role', 'mahasiswa')
            ->orderBy('name')
            ->get(['id', 'name', 'identifier', 'entry_year', 'study_program']);

        if ($isManager) {
            $studentOptions = $allStudents->map(function (User $s) use ($activePeriod) {
                $sem = $s->getEffectiveSemester($activePeriod);

                return [
                    'id' => $s->id,
                    'name' => $s->name,
                    'identifier' => $s->identifier ?? '-',
                    'entry_year' => $s->entry_year,
                    'semester' => $sem,
                    'label' => $s->name . ' (' . ($s->identifier ?? '-') . ($sem ? " · Sem {$sem}" : '') . ')',
                ];
            })->values();
        } else {
            $busyIds = CapstoneMember::whereHas('project', function ($q) {
                $q->whereIn('status', [CapstoneProject::STATUS_PENDING, CapstoneProject::STATUS_REVISION, CapstoneProject::STATUS_ACTIVE]);
            })->pluck('student_id')->all();

            $studentOptions = $allStudents
                ->filter(function (User $s) use ($user, $activePeriod, $busyIds) {
                    if ((int) $s->id === (int) $user->id) {
                        return false;
                    }
                    if (in_array($s->id, $busyIds, true)) {
                        return false;
                    }

                    return $s->isCapstoneSemesterEligible($activePeriod);
                })
                ->map(function (User $s) use ($activePeriod) {
                    $sem = $s->getEffectiveSemester($activePeriod);

                    return [
                        'id' => $s->id,
                        'name' => $s->name,
                        'identifier' => $s->identifier ?? '-',
                        'entry_year' => $s->entry_year,
                        'semester' => $sem,
                        'label' => $s->name . ' (' . ($s->identifier ?? '-') . ($sem ? " · Sem {$sem}" : '') . ')',
                    ];
                })->values();
        }

        return view('capstone.create', compact(
            'user',
            'isManager',
            'activePeriod',
            'periods',
            'isLegacyDefault',
            'supervisors',
            'studentOptions'
        ));
    }

    public function store(Request $request)
    {
        $user = $this->ensureModuleAccess();
        $isManager = $this->isManager($user);

        if (! $isManager && $user->role !== 'mahasiswa') {
            abort(403, 'Dosen tidak dapat mengajukan proyek Capstone baru.');
        }

        $rules = [
            'academic_period_id' => ['nullable', 'exists:academic_periods,id'],
            'team_name' => ['required', 'string', 'max:150'],
            'title' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:80'],
            'partner_name' => ['nullable', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:5000'],
            'proposal_url' => ['nullable', 'url', 'max:255'],
            'prototype_url' => ['nullable', 'url', 'max:255'],
            'repo_url' => ['nullable', 'url', 'max:255'],
            'final_report_url' => ['nullable', 'url', 'max:255'],
            'member_ids' => [$isManager ? 'required' : 'nullable', 'array'],
            'member_ids.*' => ['integer', 'exists:users,id'],
        ];

        if ($isManager) {
            $rules['member_ids'][] = 'min:1';
            $rules['leader_id'] = ['nullable', 'integer', 'exists:users,id'];
            $rules['supervisor_id'] = ['nullable', 'integer', 'exists:users,id'];
            $rules['status'] = ['nullable', Rule::in(array_keys(CapstoneProject::STATUSES))];
            $rules['is_legacy'] = ['nullable', 'boolean'];
            $rules['final_score'] = ['nullable', 'numeric', 'min:0', 'max:100'];
            $rules['presentation_date'] = ['nullable', 'date'];
            $rules['review_notes'] = ['nullable', 'string', 'max:2000'];
            $rules['evaluation_notes'] = ['nullable', 'string', 'max:2000'];
        } else {
            $rules['member_ids'][] = 'max:3';
        }

        $validated = $request->validate($rules);

        $activePeriod = AcademicPeriod::activeFor('capstone');
        if (! $isManager) {
            $hasOpenProject = CapstoneProject::whereHas('members', fn ($q) => $q->where('student_id', $user->id))
                ->whereIn('status', [CapstoneProject::STATUS_PENDING, CapstoneProject::STATUS_REVISION, CapstoneProject::STATUS_ACTIVE])
                ->exists();
            if ($hasOpenProject) {
                return back()->withErrors(['title' => 'Anda sudah terdaftar pada tim Capstone Project yang aktif atau menunggu verifikasi.'])->withInput();
            }
            if (! $user->isCapstoneSemesterEligible($activePeriod)) {
                $allowedLabel = implode(' / ', User::capstoneEligibleSemesters());

                return back()->withErrors(['title' => "Pengajuan tim baru hanya dibuka untuk mahasiswa Semester {$allowedLabel}."])->withInput();
            }
        }

        $project = DB::transaction(function () use ($validated, $user, $isManager, $activePeriod, $request) {
            $finalScore = $isManager && isset($validated['final_score']) && $validated['final_score'] !== ''
                ? (float) $validated['final_score']
                : null;
            $status = $isManager
                ? ($validated['status'] ?? CapstoneProject::STATUS_ACTIVE)
                : CapstoneProject::STATUS_PENDING;
            $isLegacy = $isManager ? $request->boolean('is_legacy') : false;

            $project = CapstoneProject::create([
                'academic_period_id' => $validated['academic_period_id'] ?? $activePeriod?->id,
                'team_name' => $validated['team_name'],
                'title' => $validated['title'],
                'category' => $validated['category'] ?? null,
                'description' => $validated['description'] ?? null,
                'partner_name' => $validated['partner_name'] ?? null,
                'supervisor_id' => $isManager ? ($validated['supervisor_id'] ?? null) : null,
                'status' => $status,
                'is_legacy' => $isLegacy,
                'proposal_url' => $validated['proposal_url'] ?? null,
                'prototype_url' => $validated['prototype_url'] ?? null,
                'repo_url' => $validated['repo_url'] ?? null,
                'final_report_url' => $validated['final_report_url'] ?? null,
                'presentation_date' => $isManager ? ($validated['presentation_date'] ?? null) : null,
                'review_notes' => $isManager ? ($validated['review_notes'] ?? null) : null,
                'reviewed_by' => $isManager ? $user->id : null,
                'reviewed_at' => $isManager ? now() : null,
                'final_score' => $finalScore,
                'final_grade' => CapstoneProject::scoreToGrade($finalScore),
                'evaluation_notes' => $isManager ? ($validated['evaluation_notes'] ?? null) : null,
                'completed_at' => ($isManager && $status === CapstoneProject::STATUS_COMPLETED) ? now() : null,
                'created_by' => $user->id,
            ]);

            if ($isManager) {
                $memberIds = collect($validated['member_ids'])->map(fn ($id) => (int) $id)->unique()->values();
                $leaderId = isset($validated['leader_id']) && $memberIds->contains((int) $validated['leader_id'])
                    ? (int) $validated['leader_id']
                    : (int) $memberIds->first();

                foreach ($memberIds as $studentId) {
                    CapstoneMember::create([
                        'capstone_project_id' => $project->id,
                        'student_id' => $studentId,
                        'member_role' => $studentId === $leaderId ? CapstoneMember::ROLE_LEADER : CapstoneMember::ROLE_MEMBER,
                        'individual_score' => $finalScore,
                        'individual_grade' => CapstoneProject::scoreToGrade($finalScore),
                    ]);
                }
            } else {
                CapstoneMember::create([
                    'capstone_project_id' => $project->id,
                    'student_id' => $user->id,
                    'member_role' => CapstoneMember::ROLE_LEADER,
                ]);

                $teammateIds = collect($validated['member_ids'] ?? [])
                    ->map(fn ($id) => (int) $id)
                    ->reject(fn ($id) => $id === (int) $user->id)
                    ->unique()
                    ->take(3);

                foreach ($teammateIds as $studentId) {
                    CapstoneMember::create([
                        'capstone_project_id' => $project->id,
                        'student_id' => $studentId,
                        'member_role' => CapstoneMember::ROLE_MEMBER,
                    ]);
                }
            }

            return $project;
        });

        $msg = $project->is_legacy
            ? 'Data lama Capstone Project berhasil disimpan. Akses modul untuk seluruh anggota tim (Semester > 6) otomatis terbuka.'
            : ($isManager
                ? 'Proyek Capstone berhasil ditambahkan.'
                : 'Pengajuan tim Capstone Project berhasil dikirim dan menunggu verifikasi Kaprodi.');

        return redirect()->route('capstone.projects.show', $project)->with('success', $msg);
    }

    public function show(CapstoneProject $project)
    {
        $user = $this->ensureModuleAccess();

        if ($user->role === 'mahasiswa') {
            $tab = request()->query('tab');
            if ($tab === 'logs') {
                return redirect()->route('capstone.mentoring.index', array_filter([
                    'session_id' => request()->query('session_id'),
                ]));
            }
            if ($tab === 'evaluation') {
                return redirect()->route('capstone.evaluations.index');
            }

            return redirect()->route('capstone.groups.index');
        }

        $this->ensureCanView($user, $project);

        $project->load([
            'academicPeriod',
            'supervisor',
            'reviewer',
            'creator',
            'members.student',
            'mentoringLogs.submitter',
            'mentoringLogs.reviewer',
            'mentoringLogs.attendanceSession:id,title,session_date',
            'validations.validator:id,name,identifier',
        ]);

        $isManager = $this->isManager($user);
        $canValidateProject = $isManager || ($user->role === 'dosen' && $user->isCapstoneEligible());
        $canReview = $isManager
            || (int) $project->supervisor_id === (int) $user->id
            || ($user->role === 'dosen' && $user->isCapstoneEligible());
        $plottedLecturers = $this->activePlottedLecturers();
        $attendanceSessions = CapstoneAttendanceSession::query()
            ->when(
                $project->academic_period_id !== null,
                fn ($q) => $q->where('academic_period_id', $project->academic_period_id),
                fn ($q) => $q->whereNull('academic_period_id')
            )
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'title', 'session_date']);
        $isMember = $this->isMember($user, $project);
        $isLeader = $this->isLeader($user, $project);
        $canEditInfo = $isManager || ($isLeader && in_array($project->status, [CapstoneProject::STATUS_PENDING, CapstoneProject::STATUS_REVISION], true));

        $supervisors = $isManager
            ? User::whereIn('role', ['dosen', 'kaprodi'])->orderBy('name')->get(['id', 'name', 'identifier', 'role'])
            : collect();

        $activePeriod = AcademicPeriod::activeFor('capstone');
        $existingMemberIds = $project->members->pluck('student_id')->all();
        $availableStudents = $isManager
            ? User::where('role', 'mahasiswa')
                ->whereNotIn('id', $existingMemberIds)
                ->orderBy('name')
                ->get(['id', 'name', 'identifier', 'entry_year'])
                ->map(function (User $s) use ($activePeriod) {
                    $sem = $s->getEffectiveSemester($activePeriod);

                    return [
                        'id' => $s->id,
                        'label' => $s->name . ' (' . ($s->identifier ?? '-') . ($sem ? " · Sem {$sem}" : '') . ')',
                    ];
                })
            : collect();

        $periods = $isManager ? AcademicPeriod::orderByDesc('start_date')->orderByDesc('id')->get() : collect();

        return view('capstone.show', compact(
            'user',
            'project',
            'isManager',
            'canValidateProject',
            'canReview',
            'isMember',
            'isLeader',
            'canEditInfo',
            'supervisors',
            'availableStudents',
            'periods',
            'plottedLecturers',
            'attendanceSessions'
        ));
    }

    public function update(Request $request, CapstoneProject $project)
    {
        $user = $this->ensureModuleAccess();
        $isManager = $this->isManager($user);
        $isLeader = $this->isLeader($user, $project);

        if (! $isManager && ! ($isLeader && in_array($project->status, [CapstoneProject::STATUS_PENDING, CapstoneProject::STATUS_REVISION], true))) {
            abort(403, 'Anda tidak diizinkan mengubah detail proyek ini.');
        }

        $validated = $request->validate([
            'team_name' => ['required', 'string', 'max:150'],
            'title' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:80'],
            'partner_name' => ['nullable', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:5000'],
            'academic_period_id' => ['nullable', 'exists:academic_periods,id'],
            'is_legacy' => ['nullable', 'boolean'],
        ]);

        $data = [
            'team_name' => $validated['team_name'],
            'title' => $validated['title'],
            'category' => $validated['category'] ?? null,
            'partner_name' => $validated['partner_name'] ?? null,
            'description' => $validated['description'] ?? null,
        ];

        if ($isManager) {
            $data['academic_period_id'] = $validated['academic_period_id'] ?? $project->academic_period_id;
            $data['is_legacy'] = $request->boolean('is_legacy');
        }

        $project->update($data);

        return back()->with('success', 'Informasi proyek Capstone berhasil diperbarui.');
    }

    public function destroy(CapstoneProject $project)
    {
        $this->ensureManager();
        $project->delete();

        return redirect()->route('capstone.index')->with('success', 'Data proyek Capstone berhasil dihapus.');
    }

    public function review(Request $request, CapstoneProject $project)
    {
        $user = $this->ensureModuleAccess();
        $isManager = $this->isManager($user);
        $isPlottedDosen = $user->role === 'dosen' && $user->isCapstoneEligible();

        if (! $isManager && ! $isPlottedDosen) {
            abort(403, 'Hanya Dosen Capstone terplot atau Kaprodi/Admin yang dapat memvalidasi project dan tech stack.');
        }

        $allowedStatuses = $isManager
            ? array_keys(CapstoneProject::STATUSES)
            : [
                CapstoneProject::STATUS_PENDING,
                CapstoneProject::STATUS_REVISION,
                CapstoneProject::STATUS_ACTIVE,
                CapstoneProject::STATUS_REJECTED,
            ];

        $rules = [
            'status' => ['required', Rule::in($allowedStatuses)],
            'review_notes' => ['nullable', 'string', 'max:2000'],
        ];

        if ($isManager) {
            $rules['supervisor_id'] = ['nullable', 'exists:users,id'];
            $rules['is_legacy'] = ['nullable', 'boolean'];
            $rules['validate_all_lecturers'] = ['nullable', 'boolean'];
            $rules['validator_ids'] = ['nullable', 'array'];
            $rules['validator_ids.*'] = ['integer', 'exists:users,id'];
        }

        $validated = $request->validate($rules);

        $plottedDosenIds = CapstoneLecturer::where('is_active', true)
            ->pluck('dosen_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $decisionMap = [
            CapstoneProject::STATUS_ACTIVE => CapstoneProjectValidation::DECISION_APPROVED,
            CapstoneProject::STATUS_REVISION => CapstoneProjectValidation::DECISION_REVISION,
            CapstoneProject::STATUS_REJECTED => CapstoneProjectValidation::DECISION_REJECTED,
        ];
        $decision = $decisionMap[$validated['status']] ?? null;
        $notes = isset($validated['review_notes']) && trim($validated['review_notes']) !== ''
            ? trim($validated['review_notes'])
            : null;

        if ($decision !== null) {
            if ($isManager) {
                if ($request->has('validator_ids')) {
                    $targetDosenIds = array_values(array_intersect(
                        $plottedDosenIds,
                        array_map('intval', $validated['validator_ids'] ?? [])
                    ));
                } elseif ($request->boolean('validate_all_lecturers', true)) {
                    $targetDosenIds = $plottedDosenIds;
                } else {
                    $targetDosenIds = [];
                }

                $existingByValidator = CapstoneProjectValidation::query()
                    ->where('capstone_project_id', $project->id)
                    ->get()
                    ->keyBy('validator_id');

                $defaultManagerNote = "Divalidasi langsung oleh {$user->name} (Kaprodi/Admin)";

                foreach ($targetDosenIds as $dosenId) {
                    $existing = $existingByValidator->get($dosenId);
                    if (
                        $decision === CapstoneProjectValidation::DECISION_APPROVED
                        && $existing?->decision === CapstoneProjectValidation::DECISION_APPROVED
                    ) {
                        continue;
                    }

                    CapstoneProjectValidation::updateOrCreate(
                        [
                            'capstone_project_id' => $project->id,
                            'validator_id' => $dosenId,
                        ],
                        [
                            'decision' => $decision,
                            'notes' => $notes ?? $defaultManagerNote,
                            'validated_at' => now(),
                        ]
                    );
                }

                if (! in_array((int) $user->id, $targetDosenIds, true)) {
                    CapstoneProjectValidation::updateOrCreate(
                        [
                            'capstone_project_id' => $project->id,
                            'validator_id' => $user->id,
                        ],
                        [
                            'decision' => $decision,
                            'notes' => $notes,
                            'validated_at' => now(),
                        ]
                    );
                }
            } else {
                CapstoneProjectValidation::updateOrCreate(
                    [
                        'capstone_project_id' => $project->id,
                        'validator_id' => $user->id,
                    ],
                    [
                        'decision' => $decision,
                        'notes' => $notes,
                        'validated_at' => now(),
                    ]
                );
            }
        }

        $totalPlotted = count($plottedDosenIds);
        $isLegacy = $isManager && $request->has('is_legacy')
            ? $request->boolean('is_legacy')
            : (bool) $project->is_legacy;

        $approvedCount = 0;
        if ($isLegacy || $totalPlotted === 0) {
            $newStatus = $validated['status'];
        } else {
            $plottedValidations = CapstoneProjectValidation::query()
                ->where('capstone_project_id', $project->id)
                ->whereIn('validator_id', $plottedDosenIds)
                ->get();

            $approvedCount = $plottedValidations->where('decision', CapstoneProjectValidation::DECISION_APPROVED)->count();
            $hasRejected = $plottedValidations->contains('decision', CapstoneProjectValidation::DECISION_REJECTED)
                || ($isManager && $validated['status'] === CapstoneProject::STATUS_REJECTED);
            $hasRevision = $plottedValidations->contains('decision', CapstoneProjectValidation::DECISION_REVISION)
                || ($isManager && $validated['status'] === CapstoneProject::STATUS_REVISION);

            if ($isManager && $validated['status'] === CapstoneProject::STATUS_COMPLETED) {
                $newStatus = CapstoneProject::STATUS_COMPLETED;
            } elseif ($hasRejected) {
                $newStatus = CapstoneProject::STATUS_REJECTED;
            } elseif ($hasRevision) {
                $newStatus = CapstoneProject::STATUS_REVISION;
            } elseif ($approvedCount >= $totalPlotted) {
                $newStatus = CapstoneProject::STATUS_ACTIVE;
            } else {
                $newStatus = CapstoneProject::STATUS_PENDING;
            }
        }

        $data = [
            'status' => $newStatus,
            'review_notes' => $notes,
            'reviewed_by' => $user->id,
            'reviewed_at' => now(),
        ];

        if ($isManager) {
            $data['supervisor_id'] = $validated['supervisor_id'] ?? null;
            $data['is_legacy'] = $isLegacy;
            $data['completed_at'] = $newStatus === CapstoneProject::STATUS_COMPLETED
                ? ($project->completed_at ?? now())
                : null;
        }

        $project->update($data);

        if (! $isLegacy && $totalPlotted > 0) {
            if ($newStatus === CapstoneProject::STATUS_ACTIVE) {
                $msg = "Validasi {$project->team_name} tersimpan. Seluruh {$approvedCount}/{$totalPlotted} dosen Capstone telah menyetujui — project kini Aktif Berjalan.";
            } elseif ($newStatus === CapstoneProject::STATUS_REVISION) {
                $msg = "Validasi {$project->team_name} tersimpan: Perlu Revisi. Project menunggu perbaikan tim sebelum dapat berjalan.";
            } elseif ($newStatus === CapstoneProject::STATUS_REJECTED) {
                $msg = "Validasi {$project->team_name} tersimpan: Ditolak.";
            } elseif ($newStatus === CapstoneProject::STATUS_PENDING) {
                $msg = "Validasi {$project->team_name} tersimpan ({$approvedCount}/{$totalPlotted} dosen Capstone menyetujui). Menunggu validasi dosen lainnya sebelum project dapat berjalan.";
            } else {
                $msg = "Validasi project & tech stack {$project->team_name} berhasil disimpan.";
            }
        } else {
            $msg = "Validasi project & tech stack {$project->team_name} berhasil disimpan.";
        }

        return back()->with('success', $msg);
    }

    public function storeMember(Request $request, CapstoneProject $project)
    {
        $this->ensureManager();

        $validated = $request->validate([
            'student_id' => ['required', 'exists:users,id'],
            'member_role' => ['required', Rule::in([CapstoneMember::ROLE_LEADER, CapstoneMember::ROLE_MEMBER])],
        ]);

        $exists = $project->members()->where('student_id', $validated['student_id'])->exists();
        if ($exists) {
            return back()->with('error', 'Mahasiswa tersebut sudah menjadi anggota tim.');
        }

        DB::transaction(function () use ($project, $validated) {
            if ($validated['member_role'] === CapstoneMember::ROLE_LEADER) {
                $project->members()->update(['member_role' => CapstoneMember::ROLE_MEMBER]);
            }

            CapstoneMember::create([
                'capstone_project_id' => $project->id,
                'student_id' => $validated['student_id'],
                'member_role' => $validated['member_role'],
            ]);
        });

        return back()->with('success', 'Anggota tim berhasil ditambahkan. Akses modul Capstone untuk mahasiswa tersebut otomatis aktif.');
    }

    public function destroyMember(CapstoneProject $project, CapstoneMember $member)
    {
        $this->ensureManager();
        if ((int) $member->capstone_project_id !== (int) $project->id) {
            abort(404);
        }

        $member->delete();

        return back()->with('success', 'Anggota tim berhasil dihapus.');
    }

    public function mentoringIndex(Request $request)
    {
        $user = $this->ensureModuleAccess();
        $isManager = $this->isManager($user);
        $isDosen = $user->role === 'dosen';
        $statusFilter = $request->query('status');
        $sessionFilter = $request->query('session_id');
        $activePeriod = AcademicPeriod::activeFor('capstone');

        $sessions = CapstoneAttendanceSession::query()
            ->when(
                $activePeriod?->id !== null,
                fn ($q) => $q->where('academic_period_id', $activePeriod->id),
                fn ($q) => $q->whereNull('academic_period_id')
            )
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'title', 'session_date']);

        $logsQuery = CapstoneMentoringLog::query()
            ->with(['project.supervisor', 'project.members.student', 'submitter', 'reviewer', 'attendanceSession:id,title,session_date']);

        if ($isDosen) {
            $logsQuery->whereHas('project', fn ($q) => $q->where('supervisor_id', $user->id)->orWhereNull('supervisor_id'));
        } elseif ($user->role === 'mahasiswa') {
            $logsQuery->whereHas('project.members', fn ($q) => $q->where('student_id', $user->id));
        }

        if ($sessionFilter !== null && $sessionFilter !== '') {
            $logsQuery->where('capstone_attendance_session_id', (int) $sessionFilter);
        }

        $pendingCount = (clone $logsQuery)->where('status', CapstoneMentoringLog::STATUS_PENDING)->count();

        if ($statusFilter && array_key_exists($statusFilter, CapstoneMentoringLog::STATUSES)) {
            $logsQuery->where('status', $statusFilter);
        }

        $logs = $logsQuery
            ->orderByDesc('session_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $plottedLecturers = $this->activePlottedLecturers();

        $studentProject = null;
        if ($user->role === 'mahasiswa') {
            $studentProject = CapstoneProject::query()
                ->whereHas('members', fn ($q) => $q->where('student_id', $user->id))
                ->with(['academicPeriod:id,name', 'supervisor:id,name'])
                ->latest('id')
                ->first();
        }

        return view('capstone.mentoring', compact('user', 'isManager', 'isDosen', 'statusFilter', 'sessionFilter', 'sessions', 'logs', 'pendingCount', 'plottedLecturers', 'studentProject'));
    }

    private function buildProjectWorkspaceContext(Request $request): array
    {
        $user = $this->ensureModuleAccess();
        $request->session()->put('active_module', 'capstone');

        $isManager = $this->isManager($user);
        $isDosen = $user->role === 'dosen';
        $isMahasiswa = $user->role === 'mahasiswa';

        $activePeriod = AcademicPeriod::activeFor('capstone');
        $periods = AcademicPeriod::orderByDesc('start_date')->orderByDesc('id')->get();
        $periodFilter = $request->has('period_id') ? trim((string) $request->query('period_id', '')) : '';
        $search = trim((string) $request->query('search', ''));

        $projectsQuery = CapstoneProject::query()
            ->with([
                'academicPeriod:id,name',
                'supervisor:id,name',
                'members.student:id,name,identifier',
                'mentoringLogs:id,capstone_project_id,milestone,status',
            ]);

        if ($isMahasiswa) {
            $projectsQuery->whereHas('members', fn ($q) => $q->where('student_id', $user->id));
        } else {
            if ($periodFilter !== '') {
                $projectsQuery->where('academic_period_id', (int) $periodFilter);
            } elseif (! $request->has('period_id') && $activePeriod) {
                $hasActive = (clone $projectsQuery)->where('academic_period_id', $activePeriod->id)->exists();
                if ($hasActive) {
                    $periodFilter = (string) $activePeriod->id;
                    $projectsQuery->where('academic_period_id', $activePeriod->id);
                }
            }

            if ($search !== '') {
                $projectsQuery->where(function ($q) use ($search) {
                    $q->where('team_name', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhereHas('members.student', fn ($m) => $m->where('name', 'like', "%{$search}%"));
                });
            }
        }

        $projects = $projectsQuery
            ->orderByRaw('CASE WHEN group_number IS NULL THEN 1 ELSE 0 END')
            ->orderBy('group_number')
            ->orderByDesc('id')
            ->get();

        $attendanceCounts = $this->approvedAttendanceSessionCountsByProject($projects);
        $eligibilityMap = [];
        foreach ($projects as $projItem) {
            $eligibilityMap[$projItem->id] = $projItem->mentoringEligibility($attendanceCounts[$projItem->id] ?? 0);
        }

        $projectSummaries = $projects->map(function (CapstoneProject $proj) use ($eligibilityMap) {
            $filled = $proj->filledDeliverablesCount();

            return [
                'id' => $proj->id,
                'team_name' => $proj->team_name,
                'title' => $proj->title,
                'filled_count' => $filled,
                'final_score' => $proj->final_score,
                'final_grade' => $proj->final_grade,
                'status' => $proj->status,
                'eligibility' => $eligibilityMap[$proj->id] ?? $proj->mentoringEligibility(0),
            ];
        });

        $requestedProjectId = (int) $request->query('project_id', 0);
        $selectedProject = $requestedProjectId > 0
            ? $projects->firstWhere('id', $requestedProjectId)
            : null;
        if (! $selectedProject) {
            $selectedProject = $isMahasiswa ? $projects->sortByDesc('id')->first() : $projects->first();
        }
        $selectedEligibility = $selectedProject
            ? ($eligibilityMap[$selectedProject->id] ?? $selectedProject->mentoringEligibility(0))
            : null;

        $isMember = $selectedProject ? $this->isMember($user, $selectedProject) : false;
        $canEditDeliverables = $selectedProject ? ($isMember || $isManager) : false;
        $canReview = $isManager || $isDosen;
        $plottedLecturers = $this->activePlottedLecturers();

        return compact(
            'user',
            'isManager',
            'isDosen',
            'isMahasiswa',
            'activePeriod',
            'periods',
            'periodFilter',
            'search',
            'projects',
            'projectSummaries',
            'selectedProject',
            'eligibilityMap',
            'selectedEligibility',
            'isMember',
            'canEditDeliverables',
            'canReview',
            'plottedLecturers'
        );
    }

    public function deliverablesIndex(Request $request)
    {
        return view('capstone.deliverables', $this->buildProjectWorkspaceContext($request));
    }

    public function evaluationsIndex(Request $request)
    {
        $context = $this->buildProjectWorkspaceContext($request);
        $user = $context['user'];
        $isManager = $context['isManager'];
        $isDosen = $context['isDosen'];
        $isMahasiswa = $context['isMahasiswa'];
        $selectedProject = $context['selectedProject'];
        $plottedLecturers = $context['plottedLecturers'];

        $courses = CapstoneEvaluation::COURSES;
        $stages = CapstoneEvaluation::STAGES;

        $assignedCourseKey = $isDosen
            ? CapstoneLecturer::query()
                ->where('dosen_id', $user->id)
                ->where('is_active', true)
                ->value('course_key')
            : null;

        if ($isDosen) {
            if ($assignedCourseKey && array_key_exists($assignedCourseKey, $courses)) {
                $visibleCourses = [$assignedCourseKey => $courses[$assignedCourseKey]];
                $activeCourse = $assignedCourseKey;
            } else {
                $visibleCourses = [];
                $activeCourse = null;
            }
        } else {
            $visibleCourses = $courses;
            $requestedCourse = (string) $request->query('course', '');
            $activeCourse = array_key_exists($requestedCourse, $courses)
                ? $requestedCourse
                : CapstoneEvaluation::COURSE_CAPSTONE;
        }

        $requestedStage = (string) $request->query('stage', CapstoneEvaluation::STAGE_UTS);
        $activeStage = in_array($requestedStage, [CapstoneEvaluation::STAGE_UTS, CapstoneEvaluation::STAGE_UAS, 'recap', 'peer_review'], true)
            ? $requestedStage
            : CapstoneEvaluation::STAGE_UTS;

        $canEditActiveCourse = $activeCourse !== null && (
            $isManager || ($isDosen && $assignedCourseKey !== null && $assignedCourseKey === $activeCourse)
        );

        $courseLecturerMap = [];
        foreach (array_keys($courses) as $cKey) {
            $courseLecturerMap[$cKey] = $plottedLecturers
                ->where('course_key', $cKey)
                ->map(fn ($pl) => $pl->dosen?->name)
                ->filter()
                ->values()
                ->all();
        }

        $evaluationsMap = [];
        $memberRecaps = [];
        $courseCompletion = [];
        foreach (array_keys($courses) as $cKey) {
            $courseCompletion[$cKey] = ['uts' => 0, 'uas' => 0, 'total_members' => 0];
        }

        $peerReviewSummary = [
            CapstoneEvaluation::STAGE_UTS => [],
            CapstoneEvaluation::STAGE_UAS => [],
        ];
        $myPeerReviews = [
            CapstoneEvaluation::STAGE_UTS => [],
            CapstoneEvaluation::STAGE_UAS => [],
        ];
        $currentStudentMember = null;

        if ($selectedProject) {
            $selectedProject->loadMissing([
                'evaluations.evaluator:id,name',
                'members.student:id,name,identifier',
            ]);
            $memberCount = $selectedProject->members->count();

            if ($isMahasiswa) {
                $currentStudentMember = $selectedProject->members->firstWhere('student_id', $user->id);
                if ($currentStudentMember) {
                    $ownReviews = CapstonePeerReview::query()
                        ->where('capstone_project_id', $selectedProject->id)
                        ->where('reviewer_member_id', $currentStudentMember->id)
                        ->get();
                    foreach ($ownReviews as $pr) {
                        $myPeerReviews[$pr->stage][$pr->target_member_id] = $pr;
                    }
                }
            } else {
                $allPeerReviews = CapstonePeerReview::query()
                    ->with(['reviewer.student:id,name', 'target.student:id,name'])
                    ->where('capstone_project_id', $selectedProject->id)
                    ->orderBy('stage')
                    ->orderBy('target_member_id')
                    ->get();

                foreach ([CapstoneEvaluation::STAGE_UTS, CapstoneEvaluation::STAGE_UAS] as $st) {
                    foreach ($selectedProject->members as $member) {
                        $targeted = $allPeerReviews->where('stage', $st)->where('target_member_id', $member->id)->values();
                        if ($targeted->isNotEmpty()) {
                            $avg = round((float) $targeted->avg('score'), 2);
                            $peerReviewSummary[$st][$member->id] = [
                                'avg' => $avg,
                                'count' => $targeted->count(),
                                'is_flagged' => $avg < 3.0,
                                'reviews' => $targeted,
                            ];
                        }
                    }
                }
            }

            foreach ($selectedProject->evaluations as $eval) {
                $evaluationsMap[$eval->capstone_member_id][$eval->course_key][$eval->stage] = $eval;
            }

            foreach (array_keys($courses) as $cKey) {
                $utsDone = 0;
                $uasDone = 0;
                foreach ($selectedProject->members as $member) {
                    if (isset($evaluationsMap[$member->id][$cKey][CapstoneEvaluation::STAGE_UTS])) {
                        $utsDone++;
                    }
                    if (isset($evaluationsMap[$member->id][$cKey][CapstoneEvaluation::STAGE_UAS])) {
                        $uasDone++;
                    }
                }
                $courseCompletion[$cKey] = [
                    'uts' => $utsDone,
                    'uas' => $uasDone,
                    'total_members' => $memberCount,
                ];
            }

            $attendanceScores = CapstoneEvaluation::attendanceScoresForStudents(
                $selectedProject->academic_period_id,
                $selectedProject->members->pluck('student_id')->all()
            );

            foreach ($selectedProject->members as $member) {
                $attData = $attendanceScores[$member->student_id] ?? ['present' => 0, 'total' => 0, 'score_100' => 0.0];
                $perCourse = [];
                $completedScores = [];
                foreach (array_keys($courses) as $cKey) {
                    $utsScore = $evaluationsMap[$member->id][$cKey][CapstoneEvaluation::STAGE_UTS]->score_100 ?? null;
                    $uasScore = $evaluationsMap[$member->id][$cKey][CapstoneEvaluation::STAGE_UAS]->score_100 ?? null;
                    $combined = CapstoneEvaluation::combineCourseScore(
                        $utsScore !== null ? (float) $utsScore : null,
                        $uasScore !== null ? (float) $uasScore : null,
                        (float) $attData['score_100'],
                        $cKey
                    );
                    $perCourse[$cKey] = $combined;
                    if ($combined['is_complete'] && $combined['score'] !== null) {
                        $completedScores[] = $combined['score'];
                    }
                }
                $overallAvg = ! empty($completedScores) ? round(array_sum($completedScores) / count($completedScores), 2) : null;
                $utsCapstoneEval = $evaluationsMap[$member->id][CapstoneEvaluation::COURSE_CAPSTONE][CapstoneEvaluation::STAGE_UTS] ?? null;
                $uasCapstoneEval = $evaluationsMap[$member->id][CapstoneEvaluation::COURSE_CAPSTONE][CapstoneEvaluation::STAGE_UAS] ?? null;
                $utsWorkshopEval = $evaluationsMap[$member->id][CapstoneEvaluation::COURSE_WORKSHOP][CapstoneEvaluation::STAGE_UTS] ?? null;
                $uasWorkshopEval = $evaluationsMap[$member->id][CapstoneEvaluation::COURSE_WORKSHOP][CapstoneEvaluation::STAGE_UAS] ?? null;
                $utsApsiEval = $evaluationsMap[$member->id][CapstoneEvaluation::COURSE_APSI][CapstoneEvaluation::STAGE_UTS] ?? null;
                $uasApsiEval = $evaluationsMap[$member->id][CapstoneEvaluation::COURSE_APSI][CapstoneEvaluation::STAGE_UAS] ?? null;
                $capstoneCpmk = CapstoneEvaluation::computeCourseCpmkBreakdown(
                    CapstoneEvaluation::COURSE_CAPSTONE,
                    $utsCapstoneEval,
                    $uasCapstoneEval,
                    (int) ($attData['present'] ?? 0)
                );
                $workshopCpmk = CapstoneEvaluation::computeCourseCpmkBreakdown(
                    CapstoneEvaluation::COURSE_WORKSHOP,
                    $utsWorkshopEval,
                    $uasWorkshopEval,
                    0
                );
                $apsiCpmk = CapstoneEvaluation::computeCourseCpmkBreakdown(
                    CapstoneEvaluation::COURSE_APSI,
                    $utsApsiEval,
                    $uasApsiEval,
                    0
                );
                $memberRecaps[$member->id] = [
                    'attendance' => $attData,
                    'courses' => $perCourse,
                    'completed_course_count' => count($completedScores),
                    'overall_score' => $overallAvg,
                    'overall_grade' => CapstoneProject::scoreToGrade($overallAvg),
                    'capstone_cpmk' => $capstoneCpmk,
                    'course_cpmk' => [
                        CapstoneEvaluation::COURSE_CAPSTONE => $capstoneCpmk,
                        CapstoneEvaluation::COURSE_WORKSHOP => $workshopCpmk,
                        CapstoneEvaluation::COURSE_APSI => $apsiCpmk,
                    ],
                ];
            }
        }

        $activeRubric = (in_array($activeStage, ['recap', 'peer_review'], true) || $activeCourse === null)
            ? null
            : CapstoneEvaluation::rubricFor($activeCourse, $activeStage);

        $context = array_merge($context, compact(
            'courses',
            'visibleCourses',
            'stages',
            'assignedCourseKey',
            'activeCourse',
            'activeStage',
            'canEditActiveCourse',
            'courseLecturerMap',
            'evaluationsMap',
            'memberRecaps',
            'courseCompletion',
            'activeRubric',
            'peerReviewSummary',
            'myPeerReviews',
            'currentStudentMember'
        ));

        return view('capstone.evaluations', $context);
    }

    public function storePeerReview(Request $request, CapstoneProject $project)
    {
        $user = $this->ensureModuleAccess();
        if ($user->role !== 'mahasiswa') {
            abort(403, 'Hanya mahasiswa anggota kelompok yang dapat mengisi penilaian sejawat.');
        }

        $reviewerMember = $project->members()->where('student_id', $user->id)->first();
        if (! $reviewerMember) {
            abort(403, 'Anda bukan anggota kelompok proyek Capstone ini.');
        }

        $validated = $request->validate([
            'stage' => ['required', Rule::in([CapstoneEvaluation::STAGE_UTS, CapstoneEvaluation::STAGE_UAS])],
            'reviews' => ['required', 'array', 'min:1'],
            'reviews.*.score' => ['required', 'integer', 'min:1', 'max:5'],
            'reviews.*.comment' => ['nullable', 'string', 'max:1000'],
        ], [
            'reviews.required' => 'Isi evaluasi untuk rekan satu tim Anda.',
            'reviews.*.score.required' => 'Pilih skor kontribusi (1–5) untuk setiap rekan.',
            'reviews.*.score.min' => 'Skor kontribusi minimal 1.',
            'reviews.*.score.max' => 'Skor kontribusi maksimal 5.',
        ]);

        $stage = $validated['stage'];
        $projectMemberIds = $project->members()->pluck('id')->all();
        $saved = 0;

        DB::transaction(function () use ($project, $reviewerMember, $stage, $validated, $projectMemberIds, &$saved) {
            foreach ($validated['reviews'] as $targetId => $payload) {
                $targetMemberId = (int) $targetId;
                if ($targetMemberId === (int) $reviewerMember->id) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'reviews' => 'Anda tidak dapat memberikan penilaian sejawat untuk diri sendiri.',
                    ]);
                }
                if (! in_array($targetMemberId, $projectMemberIds, true)) {
                    continue;
                }

                CapstonePeerReview::updateOrCreate(
                    [
                        'reviewer_member_id' => $reviewerMember->id,
                        'target_member_id' => $targetMemberId,
                        'stage' => $stage,
                    ],
                    [
                        'capstone_project_id' => $project->id,
                        'score' => (int) $payload['score'],
                        'comment' => filled($payload['comment'] ?? null) ? trim((string) $payload['comment']) : null,
                        'submitted_at' => now(),
                    ]
                );
                $saved++;
            }
        });

        if ($saved === 0) {
            return back()->withErrors(['reviews' => 'Tidak ada rekan tim yang valid untuk dinilai.']);
        }

        $stageLabel = strtoupper($stage);

        return redirect()
            ->route('capstone.evaluations.index', [
                'stage' => 'peer_review',
                'peer_stage' => $stage,
            ])
            ->with('success', "Penilaian sejawat (Peer Review) tahap {$stageLabel} berhasil dikirim secara rahasia ke Dosen & Kaprodi.");
    }

    public function saveRubricEvaluation(Request $request, CapstoneProject $project)
    {
        $user = $this->ensureModuleAccess();
        $this->ensureCanReview($user, $project);

        $isManager = $this->isManager($user);

        $validated = $request->validate([
            'course_key' => ['required', Rule::in(array_keys(CapstoneEvaluation::COURSES))],
            'stage' => ['required', Rule::in(array_keys(CapstoneEvaluation::STAGES))],
            'members' => [$request->boolean('has_project_meta') ? 'nullable' : 'required', 'array'],
            'members.*.scores' => ['nullable', 'array'],
            'members.*.notes' => ['nullable', 'string', 'max:2000'],
            'presentation_date' => ['nullable', 'date'],
            'mark_completed' => ['nullable', 'boolean'],
            'has_project_meta' => ['nullable', 'boolean'],
        ]);

        $courseKey = $validated['course_key'];
        $stage = $validated['stage'];

        if (! $isManager) {
            $assignedCourseKey = CapstoneLecturer::query()
                ->where('dosen_id', $user->id)
                ->where('is_active', true)
                ->value('course_key');

            if ($assignedCourseKey !== $courseKey) {
                abort(403, 'Anda hanya dapat mengisi penilaian untuk mata kuliah yang Anda ampu.');
            }
        }

        $rubric = CapstoneEvaluation::rubricFor($courseKey, $stage);
        $expectedAspectKeys = collect($rubric['aspects'])->pluck('key')->all();
        $projectMembers = $project->members()->with('student:id,name')->get()->keyBy('id');

        $savedCount = 0;
        $errors = [];

        DB::transaction(function () use ($request, $project, $user, $isManager, $courseKey, $stage, $rubric, $expectedAspectKeys, $projectMembers, $validated, &$savedCount, &$errors) {
            foreach ($validated['members'] ?? [] as $memberId => $payload) {
                $memberIdInt = (int) $memberId;
                $member = $projectMembers->get($memberIdInt);
                if (! $member) {
                    continue;
                }

                $rawScores = is_array($payload['scores'] ?? null) ? $payload['scores'] : [];
                $cleanScores = [];
                foreach ($expectedAspectKeys as $aspectKey) {
                    if (isset($rawScores[$aspectKey]) && $rawScores[$aspectKey] !== '' && $rawScores[$aspectKey] !== null) {
                        $val = (int) $rawScores[$aspectKey];
                        if ($val >= 1 && $val <= 4) {
                            $cleanScores[$aspectKey] = $val;
                        }
                    }
                }

                if (empty($cleanScores)) {
                    continue;
                }

                if (count($cleanScores) < count($expectedAspectKeys)) {
                    $studentName = $member->student?->name ?? "Anggota #{$member->id}";
                    $errors["members.{$member->id}.scores"] = 'Lengkapi seluruh ' . count($expectedAspectKeys) . " aspek rubrik untuk {$studentName}.";
                    continue;
                }

                $calc = CapstoneEvaluation::calculateScore100($cleanScores, $rubric['aspects']);
                $notes = isset($payload['notes']) && trim((string) $payload['notes']) !== ''
                    ? trim((string) $payload['notes'])
                    : null;

                CapstoneEvaluation::updateOrCreate(
                    [
                        'capstone_member_id' => $member->id,
                        'course_key' => $courseKey,
                        'stage' => $stage,
                    ],
                    [
                        'capstone_project_id' => $project->id,
                        'evaluator_id' => $user->id,
                        'scores' => $cleanScores,
                        'total_points' => $calc['total_points'],
                        'score_100' => $calc['score_100'],
                        'grade' => $calc['grade'],
                        'notes' => $notes,
                        'evaluated_at' => now(),
                    ]
                );

                $savedCount++;
            }

            if (! empty($errors)) {
                throw \Illuminate\Validation\ValidationException::withMessages($errors);
            }

            if ($savedCount === 0 && ! $request->boolean('has_project_meta')) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'members' => 'Isi seluruh ' . count($expectedAspectKeys) . ' aspek rubrik untuk minimal satu anggota mahasiswa sebelum menyimpan.',
                ]);
            }

            // Resync individual member & project scores from evaluations
            $allEvaluations = CapstoneEvaluation::query()
                ->where('capstone_project_id', $project->id)
                ->get()
                ->groupBy('capstone_member_id');

            $attendanceScores = CapstoneEvaluation::attendanceScoresForStudents(
                $project->academic_period_id,
                $projectMembers->pluck('student_id')->all()
            );

            $memberAverages = [];
            foreach ($projectMembers as $member) {
                $memberEvals = $allEvaluations->get($member->id, collect());
                if ($memberEvals->isEmpty()) {
                    continue;
                }

                $attScore = (float) ($attendanceScores[$member->student_id]['score_100'] ?? 0.0);
                $courseScores = [];
                foreach (array_keys(CapstoneEvaluation::COURSES) as $cKey) {
                    $cEvals = $memberEvals->where('course_key', $cKey);
                    $uts = $cEvals->firstWhere('stage', CapstoneEvaluation::STAGE_UTS)?->score_100;
                    $uas = $cEvals->firstWhere('stage', CapstoneEvaluation::STAGE_UAS)?->score_100;
                    $combined = CapstoneEvaluation::combineCourseScore(
                        $uts !== null ? (float) $uts : null,
                        $uas !== null ? (float) $uas : null,
                        $attScore,
                        $cKey
                    );
                    if ($combined['is_complete'] && $combined['score'] !== null) {
                        $courseScores[] = $combined['score'];
                    } elseif ($combined['partial_score'] !== null) {
                        $courseScores[] = $combined['partial_score'];
                    }
                }

                if (! empty($courseScores)) {
                    $avg = round(array_sum($courseScores) / count($courseScores), 2);
                    $member->update([
                        'individual_score' => $avg,
                        'individual_grade' => CapstoneProject::scoreToGrade($avg),
                    ]);
                    $memberAverages[] = $avg;
                }
            }

            $projectUpdate = [];
            if (! empty($memberAverages)) {
                $projAvg = round(array_sum($memberAverages) / count($memberAverages), 2);
                $projectUpdate['final_score'] = $projAvg;
                $projectUpdate['final_grade'] = CapstoneProject::scoreToGrade($projAvg);
            }

            if ($isManager && $request->boolean('has_project_meta')) {
                $markCompleted = $request->boolean('mark_completed');
                $projectUpdate['presentation_date'] = $validated['presentation_date'] ?? $project->presentation_date;
                if ($markCompleted) {
                    $projectUpdate['status'] = CapstoneProject::STATUS_COMPLETED;
                    $projectUpdate['completed_at'] = $project->completed_at ?? now();
                } elseif ($project->status === CapstoneProject::STATUS_COMPLETED) {
                    $projectUpdate['status'] = CapstoneProject::STATUS_ACTIVE;
                    $projectUpdate['completed_at'] = null;
                }
            }

            if (! empty($projectUpdate)) {
                $project->update($projectUpdate);
            }
        });

        $courseLabel = CapstoneEvaluation::COURSES[$courseKey];
        $stageLabel = strtoupper($stage);

        return redirect()
            ->route('capstone.evaluations.index', [
                'project_id' => $project->id,
                'course' => $courseKey,
                'stage' => $stage,
            ])
            ->with('success', "Penilaian {$stageLabel} mata kuliah {$courseLabel} berhasil disimpan untuk {$savedCount} mahasiswa.");
    }

    private function buildEvaluationsExportDataset(Request $request): array
    {
        $user = $this->ensureModuleAccess();
        $isManager = $this->isManager($user);
        $isDosen = $user->role === 'dosen';

        if (! $isManager && ! $isDosen) {
            abort(403, 'Hanya Dosen Pengampu atau Kaprodi/Admin yang dapat mengekspor rekap nilai Capstone.');
        }

        $allCourses = CapstoneEvaluation::COURSES;
        $requestedCourse = (string) $request->query('course', $isManager ? 'all' : '');

        if ($isDosen) {
            $assignedCourseKey = CapstoneLecturer::query()
                ->where('dosen_id', $user->id)
                ->where('is_active', true)
                ->value('course_key');

            if (! $assignedCourseKey || ! array_key_exists($assignedCourseKey, $allCourses)) {
                abort(403, 'Mata kuliah pengampu Anda belum ditetapkan pada menu Plot Dosen Capstone.');
            }

            $selectedCourses = [$assignedCourseKey => $allCourses[$assignedCourseKey]];
            $isCombined = false;
            $courseTitle = $allCourses[$assignedCourseKey];
            $scopeSlug = str_replace('_', '-', $assignedCourseKey);
        } else {
            if ($requestedCourse !== '' && $requestedCourse !== 'all' && array_key_exists($requestedCourse, $allCourses)) {
                $selectedCourses = [$requestedCourse => $allCourses[$requestedCourse]];
                $isCombined = false;
                $courseTitle = $allCourses[$requestedCourse];
                $scopeSlug = str_replace('_', '-', $requestedCourse);
            } else {
                $selectedCourses = $allCourses;
                $isCombined = true;
                $courseTitle = 'Gabungan 3 Mata Kuliah (Capstone Project, APSI Lanjut, Workshop Pemrograman)';
                $scopeSlug = 'gabungan-3-mk';
            }
        }

        $activePeriod = AcademicPeriod::activeFor('capstone');
        $periodParam = $request->has('period_id') ? trim((string) $request->query('period_id', '')) : null;
        $search = trim((string) $request->query('search', ''));

        $projectsQuery = CapstoneProject::query()
            ->with([
                'academicPeriod:id,name',
                'members.student:id,name,identifier',
                'evaluations:id,capstone_project_id,capstone_member_id,course_key,stage,scores,score_100,grade',
            ]);

        $selectedPeriod = null;
        if ($periodParam !== null && $periodParam !== '') {
            $selectedPeriod = AcademicPeriod::find((int) $periodParam);
            $projectsQuery->where('academic_period_id', (int) $periodParam);
        } elseif ($periodParam === null && $activePeriod) {
            $hasActive = (clone $projectsQuery)->where('academic_period_id', $activePeriod->id)->exists();
            if ($hasActive) {
                $selectedPeriod = $activePeriod;
                $projectsQuery->where('academic_period_id', $activePeriod->id);
            }
        }

        if ($search !== '') {
            $projectsQuery->where(function ($q) use ($search) {
                $q->where('team_name', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhereHas('members.student', fn ($m) => $m->where('name', 'like', "%{$search}%"));
            });
        }

        $projects = $projectsQuery
            ->orderByRaw('CASE WHEN group_number IS NULL THEN 1 ELSE 0 END')
            ->orderBy('group_number')
            ->orderBy('id')
            ->get();

        $plottedLecturers = $this->activePlottedLecturers();
        $lecturerMap = [];
        foreach (array_keys($selectedCourses) as $cKey) {
            $names = $plottedLecturers
                ->where('course_key', $cKey)
                ->map(fn ($pl) => $pl->dosen?->name)
                ->filter()
                ->values()
                ->all();
            $lecturerMap[$cKey] = ! empty($names) ? implode(', ', $names) : '-';
        }

        $attendanceByPeriod = [];
        foreach ($projects->groupBy(fn ($p) => $p->academic_period_id === null ? '__null__' : (string) $p->academic_period_id) as $pKey => $periodProjects) {
            $pId = $pKey === '__null__' ? null : (int) $pKey;
            $sIds = $periodProjects->flatMap(fn ($p) => $p->members->pluck('student_id'))->all();
            $attendanceByPeriod[$pKey] = CapstoneEvaluation::attendanceScoresForStudents($pId, $sIds);
        }

        $rows = [];
        $no = 1;
        foreach ($projects as $proj) {
            $pKey = $proj->academic_period_id === null ? '__null__' : (string) $proj->academic_period_id;
            $periodAttMap = $attendanceByPeriod[$pKey] ?? [];
            $evalsByMember = $proj->evaluations->groupBy('capstone_member_id');
            foreach ($proj->members as $member) {
                $attData = $periodAttMap[$member->student_id] ?? ['present' => 0, 'total' => 0, 'score_100' => 0.0];
                $memberEvals = $evalsByMember->get($member->id, collect());
                $courseData = [];
                $completedScores = [];

                foreach (array_keys($selectedCourses) as $cKey) {
                    $cEvals = $memberEvals->where('course_key', $cKey);
                    $uts = $cEvals->firstWhere('stage', CapstoneEvaluation::STAGE_UTS)?->score_100;
                    $uas = $cEvals->firstWhere('stage', CapstoneEvaluation::STAGE_UAS)?->score_100;
                    $combined = CapstoneEvaluation::combineCourseScore(
                        $uts !== null ? (float) $uts : null,
                        $uas !== null ? (float) $uas : null,
                        (float) $attData['score_100'],
                        $cKey
                    );
                    $courseData[$cKey] = $combined;
                    if ($combined['is_complete'] && $combined['score'] !== null) {
                        $completedScores[] = $combined['score'];
                    }
                }

                $overallScore = ! empty($completedScores)
                    ? round(array_sum($completedScores) / count($completedScores), 2)
                    : null;

                $capEvals = $memberEvals->where('course_key', CapstoneEvaluation::COURSE_CAPSTONE);
                $capUtsEval = $capEvals->firstWhere('stage', CapstoneEvaluation::STAGE_UTS);
                $capUasEval = $capEvals->firstWhere('stage', CapstoneEvaluation::STAGE_UAS);
                $capUtsScores = is_array($capUtsEval?->scores) ? $capUtsEval->scores : [];
                $capUasScores = is_array($capUasEval?->scores) ? $capUasEval->scores : [];

                $wsEvals = $memberEvals->where('course_key', CapstoneEvaluation::COURSE_WORKSHOP);
                $wsUtsEval = $wsEvals->firstWhere('stage', CapstoneEvaluation::STAGE_UTS);
                $wsUasEval = $wsEvals->firstWhere('stage', CapstoneEvaluation::STAGE_UAS);
                $wsUtsScores = is_array($wsUtsEval?->scores) ? $wsUtsEval->scores : [];
                $wsUasScores = is_array($wsUasEval?->scores) ? $wsUasEval->scores : [];

                $apsiEvals = $memberEvals->where('course_key', CapstoneEvaluation::COURSE_APSI);
                $apsiUtsEval = $apsiEvals->firstWhere('stage', CapstoneEvaluation::STAGE_UTS);
                $apsiUasEval = $apsiEvals->firstWhere('stage', CapstoneEvaluation::STAGE_UAS);
                $apsiUtsScores = is_array($apsiUtsEval?->scores) ? $apsiUtsEval->scores : [];
                $apsiUasScores = is_array($apsiUasEval?->scores) ? $apsiUasEval->scores : [];

                $rows[] = [
                    'no' => $no++,
                    'npm' => $member->student?->identifier ?? '-',
                    'name' => $member->student?->name ?? '-',
                    'group_label' => $proj->team_name ?: ($proj->group_number ? "Kelompok {$proj->group_number}" : '-'),
                    'project_title' => $proj->title ?? '-',
                    'role_label' => $member->member_role === CapstoneMember::ROLE_LEADER ? 'Ketua / PM' : 'Anggota',
                    'attendance_score' => (float) $attData['score_100'],
                    'attendance_ratio' => $attData['present'] . '/' . $attData['total'],
                    'courses' => $courseData,
                    'overall_score' => $overallScore,
                    'overall_grade' => CapstoneProject::scoreToGrade($overallScore),
                    'capstone_cpmk' => CapstoneEvaluation::computeCapstoneCpmkBreakdown(
                        $capUtsEval,
                        $capUasEval,
                        (int) ($attData['present'] ?? 0)
                    ),
                    'capstone_raw_scores' => [
                        'rencana_capaian_milestone' => isset($capUtsScores['rencana_capaian_milestone']) ? (int) $capUtsScores['rencana_capaian_milestone'] : null,
                        'pengendalian_integrasi_awal' => isset($capUtsScores['pengendalian_integrasi_awal']) ? (int) $capUtsScores['pengendalian_integrasi_awal'] : null,
                        'etika_kerja_tim' => isset($capUtsScores['etika_kerja_tim']) ? (int) $capUtsScores['etika_kerja_tim'] : null,
                        'presentasi_progres' => isset($capUtsScores['presentasi_progres']) ? (int) $capUtsScores['presentasi_progres'] : null,
                        'integrasi_kesiapan_produk' => isset($capUasScores['integrasi_kesiapan_produk']) ? (int) $capUasScores['integrasi_kesiapan_produk'] : null,
                        'evaluasi_nilai_solusi' => isset($capUasScores['evaluasi_nilai_solusi']) ? (int) $capUasScores['evaluasi_nilai_solusi'] : null,
                        'laporan_presentasi_akhir' => isset($capUasScores['laporan_presentasi_akhir']) ? (int) $capUasScores['laporan_presentasi_akhir'] : null,
                        'artikel_ilmiah' => isset($capUasScores['artikel_ilmiah']) ? (int) $capUasScores['artikel_ilmiah'] : null,
                        'kehadiran_bimbingan' => min(CapstoneEvaluation::TARGET_GUIDANCE_SESSIONS, max(0, (int) ($attData['present'] ?? 0))),
                        'orisinalitas_kontribusi_individu' => isset($capUasScores['orisinalitas_kontribusi_individu']) ? (int) $capUasScores['orisinalitas_kontribusi_individu'] : null,
                    ],
                    'workshop_cpmk' => CapstoneEvaluation::computeCourseCpmkBreakdown(
                        CapstoneEvaluation::COURSE_WORKSHOP,
                        $wsUtsEval,
                        $wsUasEval,
                        0
                    ),
                    'workshop_raw_scores' => [
                        'logika_struktur_penguasaan_kode' => isset($wsUtsScores['logika_struktur_penguasaan_kode']) ? (int) $wsUtsScores['logika_struktur_penguasaan_kode'] : null,
                        'lingkungan_arsitektur_git' => isset($wsUtsScores['lingkungan_arsitektur_git']) ? (int) $wsUtsScores['lingkungan_arsitektur_git'] : null,
                        'prototype_modul_dasar' => isset($wsUtsScores['prototype_modul_dasar']) ? (int) $wsUtsScores['prototype_modul_dasar'] : null,
                        'kualitas_keamanan_kode' => isset($wsUasScores['kualitas_keamanan_kode']) ? (int) $wsUasScores['kualitas_keamanan_kode'] : null,
                        'fungsionalitas_sistem_api' => isset($wsUasScores['fungsionalitas_sistem_api']) ? (int) $wsUasScores['fungsionalitas_sistem_api'] : null,
                        'pengujian_std_str_bug' => isset($wsUasScores['pengujian_std_str_bug']) ? (int) $wsUasScores['pengujian_std_str_bug'] : null,
                        'deployment_dokumentasi_teknis' => isset($wsUasScores['deployment_dokumentasi_teknis']) ? (int) $wsUasScores['deployment_dokumentasi_teknis'] : null,
                        'fitur_pendukung_ai_iot' => isset($wsUasScores['fitur_pendukung_ai_iot']) ? (int) $wsUasScores['fitur_pendukung_ai_iot'] : null,
                    ],
                    'apsi_cpmk' => CapstoneEvaluation::computeCourseCpmkBreakdown(
                        CapstoneEvaluation::COURSE_APSI,
                        $apsiUtsEval,
                        $apsiUasEval,
                        0
                    ),
                    'apsi_raw_scores' => [
                        'identifikasi_kebutuhan' => isset($apsiUtsScores['identifikasi_kebutuhan']) ? (int) $apsiUtsScores['identifikasi_kebutuhan'] : null,
                        'analisis_proses_bisnis' => isset($apsiUtsScores['analisis_proses_bisnis']) ? (int) $apsiUtsScores['analisis_proses_bisnis'] : null,
                        'pemodelan_awal_uml_bpmn' => isset($apsiUtsScores['pemodelan_awal_uml_bpmn']) ? (int) $apsiUtsScores['pemodelan_awal_uml_bpmn'] : null,
                        'draf_srs' => isset($apsiUtsScores['draf_srs']) ? (int) $apsiUtsScores['draf_srs'] : null,
                        'konsistensi_model_sistem' => isset($apsiUasScores['konsistensi_model_sistem']) ? (int) $apsiUasScores['konsistensi_model_sistem'] : null,
                        'arsitektur_basis_data_ui' => isset($apsiUasScores['arsitektur_basis_data_ui']) ? (int) $apsiUasScores['arsitektur_basis_data_ui'] : null,
                        'kelengkapan_srs_sdd' => isset($apsiUasScores['kelengkapan_srs_sdd']) ? (int) $apsiUasScores['kelengkapan_srs_sdd'] : null,
                        'ketertelusuran_kesesuaian_implementasi' => isset($apsiUasScores['ketertelusuran_kesesuaian_implementasi']) ? (int) $apsiUasScores['ketertelusuran_kesesuaian_implementasi'] : null,
                        'argumentasi_kolaborasi' => isset($apsiUasScores['argumentasi_kolaborasi']) ? (int) $apsiUasScores['argumentasi_kolaborasi'] : null,
                    ],
                ];
            }
        }

        return [
            'user' => $user,
            'selectedCourses' => $selectedCourses,
            'isCombined' => $isCombined,
            'courseTitle' => $courseTitle,
            'scopeSlug' => $scopeSlug,
            'periodName' => $selectedPeriod?->name ?? 'Semua Periode',
            'lecturerMap' => $lecturerMap,
            'search' => $search,
            'rows' => $rows,
            'generatedAt' => now(),
        ];
    }

    public function exportEvaluationsExcel(Request $request)
    {
        $dataset = $this->buildEvaluationsExportDataset($request);
        $selectedCourses = $dataset['selectedCourses'];
        $isCombined = $dataset['isCombined'];
        $rows = $dataset['rows'];

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Nilai Capstone');

        $isCapstoneObe = ! $isCombined && isset($selectedCourses[CapstoneEvaluation::COURSE_CAPSTONE]);
        if ($isCapstoneObe) {
            return $this->streamCapstoneObeExcel($spreadsheet, $sheet, $dataset);
        }

        $isWorkshopObe = ! $isCombined && isset($selectedCourses[CapstoneEvaluation::COURSE_WORKSHOP]);
        if ($isWorkshopObe) {
            return $this->streamWorkshopObeExcel($spreadsheet, $sheet, $dataset);
        }

        $isApsiObe = ! $isCombined && isset($selectedCourses[CapstoneEvaluation::COURSE_APSI]);
        if ($isApsiObe) {
            return $this->streamApsiObeExcel($spreadsheet, $sheet, $dataset);
        }

        $fixedCols = 5; // No, NPM, Nama Mahasiswa, Kelompok, Absensi (5%)
        $courseColSpan = 4; // UTS, UAS, Akhir, Huruf
        $totalCols = $fixedCols + (count($selectedCourses) * $courseColSpan) + ($isCombined ? 2 : 0);
        $lastColLetter = Coordinate::stringFromColumnIndex($totalCols);

        // Title block
        $sheet->mergeCells("A1:{$lastColLetter}1");
        $sheet->setCellValue('A1', 'REKAP NILAI CAPSTONE PROJECT — FAKULTAS ILMU KOMPUTER UNIVERSITAS SUBANG');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells("A2:{$lastColLetter}2");
        $sheet->setCellValue('A2', 'Mata Kuliah: ' . $dataset['courseTitle'] . '  |  Periode: ' . $dataset['periodName']);
        $sheet->getStyle('A2')->getFont()->setSize(10)->setBold(true);
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $lecturerInfo = collect($selectedCourses)
            ->map(fn ($label, $key) => "{$label}: {$dataset['lecturerMap'][$key]}")
            ->implode('  |  ');
        $sheet->mergeCells("A3:{$lastColLetter}3");
        $sheet->setCellValue('A3', 'Dosen Pengampu: ' . $lecturerInfo . '  |  Dicetak: ' . $dataset['generatedAt']->locale('id')->translatedFormat('d M Y H:i') . ' WIB');
        $sheet->getStyle('A3')->getFont()->setSize(9)->getColor()->setARGB('FF475569');
        $sheet->getStyle('A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1E293B']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFCBD5E1']]],
        ];

        $subHeaderStyle = [
            'font' => ['bold' => true, 'color' => ['argb' => 'FF0F172A'], 'size' => 9],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFF1F5F9']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFCBD5E1']]],
        ];

        if ($isCombined) {
            // 2-row merged header for combined 3 courses
            foreach ([1 => 'No', 2 => 'NPM', 3 => 'Nama Mahasiswa', 4 => 'Kelompok', 5 => 'Absensi (5%)'] as $colIdx => $label) {
                $colL = Coordinate::stringFromColumnIndex($colIdx);
                $sheet->mergeCells("{$colL}5:{$colL}6");
                $sheet->setCellValue("{$colL}5", $label);
            }
            $colCursor = $fixedCols + 1;
            foreach ($selectedCourses as $cKey => $cLabel) {
                $w = CapstoneEvaluation::stageWeightsFor($cKey);
                $utsPct = (int) round($w['uts'] * 100);
                $uasPct = (int) round($w['uas'] * 100);
                $startL = Coordinate::stringFromColumnIndex($colCursor);
                $endL = Coordinate::stringFromColumnIndex($colCursor + 3);
                $sheet->mergeCells("{$startL}5:{$endL}5");
                $sheet->setCellValue("{$startL}5", $cLabel);
                $sheet->setCellValue(Coordinate::stringFromColumnIndex($colCursor) . '6', "UTS ({$utsPct}%)");
                $sheet->setCellValue(Coordinate::stringFromColumnIndex($colCursor + 1) . '6', "UAS ({$uasPct}%)");
                $sheet->setCellValue(Coordinate::stringFromColumnIndex($colCursor + 2) . '6', 'Nilai Akhir');
                $sheet->setCellValue(Coordinate::stringFromColumnIndex($colCursor + 3) . '6', 'Huruf');
                $colCursor += 4;
            }
            $avgL = Coordinate::stringFromColumnIndex($colCursor);
            $avgGradeL = Coordinate::stringFromColumnIndex($colCursor + 1);
            $sheet->mergeCells("{$avgL}5:{$avgGradeL}5");
            $sheet->setCellValue("{$avgL}5", 'Rata-rata 3 MK');
            $sheet->setCellValue("{$avgL}6", 'Nilai');
            $sheet->setCellValue("{$avgGradeL}6", 'Huruf');

            $sheet->getStyle("A5:{$lastColLetter}5")->applyFromArray($headerStyle);
            $sheet->getStyle("A6:{$lastColLetter}6")->applyFromArray($subHeaderStyle);
            $sheet->getStyle("A6:E6")->applyFromArray($headerStyle);
            $sheet->getRowDimension(5)->setRowHeight(24);
            $sheet->getRowDimension(6)->setRowHeight(20);
            $dataStartRow = 7;
        } else {
            $headers = ['No', 'NPM', 'Nama Mahasiswa', 'Kelompok', 'Absensi (5%)', 'UTS (40%)', 'UAS (55%)', 'Nilai Akhir (40/55/5)', 'Huruf Mutu'];
            foreach ($headers as $idx => $label) {
                $sheet->setCellValue(Coordinate::stringFromColumnIndex($idx + 1) . '5', $label);
            }
            $sheet->getStyle("A5:{$lastColLetter}5")->applyFromArray($headerStyle);
            $sheet->getRowDimension(5)->setRowHeight(24);
            $dataStartRow = 6;
        }

        $rowNum = $dataStartRow;
        foreach ($rows as $row) {
            $sheet->setCellValue("A{$rowNum}", $row['no']);
            $sheet->setCellValueExplicit("B{$rowNum}", (string) $row['npm'], DataType::TYPE_STRING);
            $sheet->setCellValue("C{$rowNum}", $row['name']);
            $sheet->setCellValue("D{$rowNum}", $row['group_label']);
            $sheet->setCellValue("E{$rowNum}", round((float) ($row['attendance_score'] ?? 0), 2));

            $colCursor = $fixedCols + 1;
            foreach (array_keys($selectedCourses) as $cKey) {
                $cData = $row['courses'][$cKey];
                $sheet->setCellValue(Coordinate::stringFromColumnIndex($colCursor) . $rowNum, $cData['uts'] !== null ? round($cData['uts'], 2) : '-');
                $sheet->setCellValue(Coordinate::stringFromColumnIndex($colCursor + 1) . $rowNum, $cData['uas'] !== null ? round($cData['uas'], 2) : '-');
                $sheet->setCellValue(Coordinate::stringFromColumnIndex($colCursor + 2) . $rowNum, $cData['is_complete'] && $cData['score'] !== null ? round($cData['score'], 2) : '-');
                $sheet->setCellValue(Coordinate::stringFromColumnIndex($colCursor + 3) . $rowNum, $cData['grade'] ?? '-');
                $colCursor += 4;
            }

            if ($isCombined) {
                $sheet->setCellValue(Coordinate::stringFromColumnIndex($colCursor) . $rowNum, $row['overall_score'] !== null ? round($row['overall_score'], 2) : '-');
                $sheet->setCellValue(Coordinate::stringFromColumnIndex($colCursor + 1) . $rowNum, $row['overall_grade'] ?? '-');
            }

            $rowNum++;
        }

        $lastDataRow = max($dataStartRow, $rowNum - 1);
        $sheet->getStyle("A{$dataStartRow}:{$lastColLetter}{$lastDataRow}")->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFCBD5E1']]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getStyle("A{$dataStartRow}:B{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("E{$dataStartRow}:{$lastColLetter}{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        for ($c = 1; $c <= $totalCols; $c++) {
            $colL = Coordinate::stringFromColumnIndex($c);
            $sheet->getColumnDimension($colL)->setAutoSize(true);
        }

        $filename = 'rekap-nilai-capstone-' . $dataset['scopeSlug'] . '-' . now()->format('Ymd') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function streamCapstoneObeExcel(Spreadsheet $spreadsheet, $sheet, array $dataset)
    {
        $selectedCourses = $dataset['selectedCourses'];
        $rows = $dataset['rows'];

        // Title rows (1–3)
        $sheet->mergeCells('A1:Q1');
        $sheet->setCellValue('A1', 'REKAP NILAI CAPSTONE PROJECT — FAKULTAS ILMU KOMPUTER UNIVERSITAS SUBANG');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells('A2:Q2');
        $sheet->setCellValue('A2', 'Mata Kuliah: ' . $dataset['courseTitle'] . '  |  Periode: ' . $dataset['periodName'] . '  |  Format OBE (CPL-2 · Total Bobot SIBIMA 95)');
        $sheet->getStyle('A2')->getFont()->setSize(10)->setBold(true);
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $lecturerInfo = collect($selectedCourses)
            ->map(fn ($label, $key) => "{$label}: {$dataset['lecturerMap'][$key]}")
            ->implode('  |  ');
        $sheet->mergeCells('A3:Q3');
        $sheet->setCellValue('A3', 'Dosen Pengampu: ' . $lecturerInfo . '  |  Dicetak: ' . $dataset['generatedAt']->locale('id')->translatedFormat('d M Y H:i') . ' WIB');
        $sheet->getStyle('A3')->getFont()->setSize(9)->getColor()->setARGB('FF475569');
        $sheet->getStyle('A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // 5-row OBE Header (Rows 5–9) matching Excel template
        $sheet->mergeCells('A5:A9')->setCellValue('A5', 'No');
        $sheet->mergeCells('B5:B9')->setCellValue('B5', 'Kelompok');
        $sheet->mergeCells('C5:C9')->setCellValue('C5', 'NPM');
        $sheet->mergeCells('D5:D9')->setCellValue('D5', 'Nama Mahasiswa');

        $colsMeta = [
            'E' => ['cpl' => 'CPL-2', 'cpmk' => 'CPMK-15', 'stage' => 'UTS', 'label' => 'Rencana dan capaian milestone', 'weight' => 15, 'fill' => 'FFFFF2CC', 'key' => 'rencana_capaian_milestone'],
            'F' => ['cpl' => 'CPL-2', 'cpmk' => 'CPMK-15', 'stage' => 'UTS', 'label' => 'Pengendalian dan integrasi awal', 'weight' => 10, 'fill' => 'FFFFF2CC', 'key' => 'pengendalian_integrasi_awal'],
            'G' => ['cpl' => 'CPL-2', 'cpmk' => 'CPMK-16', 'stage' => 'UTS', 'label' => 'Etika dan kerja tim', 'weight' => 8, 'fill' => 'FFE2EFDA', 'key' => 'etika_kerja_tim'],
            'H' => ['cpl' => 'CPL-2', 'cpmk' => 'CPMK-16', 'stage' => 'UTS', 'label' => 'Presentasi progres', 'weight' => 7, 'fill' => 'FFE2EFDA', 'key' => 'presentasi_progres'],
            'I' => ['cpl' => 'CPL-2', 'cpmk' => 'CPMK-15', 'stage' => 'UAS', 'label' => 'Integrasi dan kesiapan produk', 'weight' => 18, 'fill' => 'FFFFF2CC', 'key' => 'integrasi_kesiapan_produk'],
            'J' => ['cpl' => 'CPL-2', 'cpmk' => 'CPMK-15', 'stage' => 'UAS', 'label' => 'Evaluasi dan nilai solusi', 'weight' => 7, 'fill' => 'FFFFF2CC', 'key' => 'evaluasi_nilai_solusi'],
            'K' => ['cpl' => 'CPL-2', 'cpmk' => 'CPMK-16', 'stage' => 'UAS', 'label' => 'Laporan dan presentasi akhir', 'weight' => 5, 'fill' => 'FFE2EFDA', 'key' => 'laporan_presentasi_akhir'],
            'L' => ['cpl' => 'CPL-2', 'cpmk' => 'CPMK-14', 'stage' => 'UAS', 'label' => 'Artikel ilmiah', 'weight' => 15, 'fill' => 'FFFCE4D6', 'key' => 'artikel_ilmiah'],
            'M' => ['cpl' => 'CPL-2', 'cpmk' => 'CPMK-16', 'stage' => 'UAS', 'label' => 'Kehadiran Bimbingan', 'weight' => 5, 'fill' => 'FFE2EFDA', 'key' => 'kehadiran_bimbingan'],
            'N' => ['cpl' => 'CPL-2', 'cpmk' => 'CPMK-16', 'stage' => 'UAS', 'label' => 'Orisinalitas dan kontribusi individu', 'weight' => 5, 'fill' => 'FFE2EFDA', 'key' => 'orisinalitas_kontribusi_individu'],
        ];

        foreach ($colsMeta as $col => $meta) {
            $sheet->setCellValue("{$col}5", $meta['cpl']);
            $sheet->setCellValue("{$col}6", $meta['cpmk']);
            $sheet->setCellValue("{$col}7", $meta['stage']);
            $sheet->setCellValue("{$col}8", $meta['label']);
            $sheet->setCellValue("{$col}9", $meta['weight']);
            $sheet->getStyle("{$col}5:{$col}9")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB($meta['fill']);
        }

        $sheet->mergeCells('O5:Q5')->setCellValue('O5', 'Nilai per CPMK');
        $sheet->setCellValue('O6', 'CPMK-14')->setCellValue('P6', 'CPMK-15')->setCellValue('Q6', 'CPMK-16');
        $sheet->setCellValue('O8', 15)->setCellValue('P8', 50)->setCellValue('Q8', 30);
        $sheet->getStyle('O9:Q9')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFA6A6A6');

        $sheet->getStyle('A5:Q9')->applyFromArray([
            'font' => ['bold' => true, 'size' => 9, 'color' => ['argb' => 'FF0F172A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF334155']]],
        ]);
        $sheet->getStyle('A5:D9')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF8FAFC');
        $sheet->getRowDimension(5)->setRowHeight(18);
        $sheet->getRowDimension(6)->setRowHeight(18);
        $sheet->getRowDimension(7)->setRowHeight(18);
        $sheet->getRowDimension(8)->setRowHeight(42);
        $sheet->getRowDimension(9)->setRowHeight(20);

        $dataStartRow = 10;
        $r = $dataStartRow;
        foreach ($rows as $row) {
            $raw = $row['capstone_raw_scores'] ?? [];
            $sheet->setCellValue("A{$r}", $row['no']);
            $sheet->setCellValue("B{$r}", $row['group_label']);
            $sheet->setCellValueExplicit("C{$r}", (string) $row['npm'], DataType::TYPE_STRING);
            $sheet->setCellValue("D{$r}", $row['name']);

            foreach ($colsMeta as $col => $meta) {
                $val = $raw[$meta['key']] ?? null;
                if ($val !== null) {
                    $sheet->setCellValue("{$col}{$r}", (int) $val);
                }
            }

            // Live Excel formulas matching user's OBE template
            $sheet->setCellValue("O{$r}", '=IF(L' . $r . '="","",((L' . $r . '*100/4)*$L$9)/$O$8)');
            $sheet->setCellValue("P{$r}", '=IF(COUNT(E' . $r . ',F' . $r . ',I' . $r . ',J' . $r . ')<4,"",(((E' . $r . '*100/4)*$E$9)+((F' . $r . '*100/4)*$F$9)+((I' . $r . '*100/4)*$I$9)+((J' . $r . '*100/4)*$J$9))/$P$8)');
            $sheet->setCellValue("Q{$r}", '=IF(COUNT(G' . $r . ',H' . $r . ',K' . $r . ',M' . $r . ',N' . $r . ')<5,"",(((G' . $r . '*100/4)*$G$9)+((H' . $r . '*100/4)*$H$9)+((K' . $r . '*100/4)*$K$9)+((M' . $r . '*100/8)*$M$9)+((N' . $r . '*100/4)*$N$9))/$Q$8)');
            $r++;
        }

        $lastDataRow = max($dataStartRow, $r - 1);
        $sheet->getStyle("A{$dataStartRow}:Q{$lastDataRow}")->applyFromArray([
            'font' => ['size' => 9],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF94A3B8']]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getStyle("A{$dataStartRow}:C{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("E{$dataStartRow}:Q{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("O{$dataStartRow}:Q{$lastDataRow}")->getNumberFormat()->setFormatCode('0.00');

        $widths = [
            'A' => 5, 'B' => 14, 'C' => 13, 'D' => 28,
            'E' => 12, 'F' => 12, 'G' => 11, 'H' => 11, 'I' => 12,
            'J' => 11, 'K' => 12, 'L' => 11, 'M' => 11, 'N' => 13,
            'O' => 10, 'P' => 10, 'Q' => 10,
        ];
        foreach ($widths as $colL => $w) {
            $sheet->getColumnDimension($colL)->setWidth($w);
        }

        $filename = 'rekap-nilai-capstone-' . $dataset['scopeSlug'] . '-' . now()->format('Ymd') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function streamWorkshopObeExcel(Spreadsheet $spreadsheet, $sheet, array $dataset)
    {
        $selectedCourses = $dataset['selectedCourses'];
        $rows = $dataset['rows'];

        $sheet->mergeCells('A1:O1');
        $sheet->setCellValue('A1', 'REKAP NILAI WORKSHOP PEMROGRAMAN — FAKULTAS ILMU KOMPUTER UNIVERSITAS SUBANG');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells('A2:O2');
        $sheet->setCellValue('A2', 'Mata Kuliah: ' . $dataset['courseTitle'] . '  |  Periode: ' . $dataset['periodName'] . '  |  Format OBE (CPL-3 & CPL-2 · Total Bobot SIBIMA 95: UTS 25 + UAS 70)');
        $sheet->getStyle('A2')->getFont()->setSize(10)->setBold(true);
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $lecturerInfo = collect($selectedCourses)
            ->map(fn ($label, $key) => "{$label}: {$dataset['lecturerMap'][$key]}")
            ->implode('  |  ');
        $sheet->mergeCells('A3:O3');
        $sheet->setCellValue('A3', 'Dosen Pengampu: ' . $lecturerInfo . '  |  Dicetak: ' . $dataset['generatedAt']->locale('id')->translatedFormat('d M Y H:i') . ' WIB');
        $sheet->getStyle('A3')->getFont()->setSize(9)->getColor()->setARGB('FF475569');
        $sheet->getStyle('A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells('A5:A9')->setCellValue('A5', 'No');
        $sheet->mergeCells('B5:B9')->setCellValue('B5', 'Kelompok');
        $sheet->mergeCells('C5:C9')->setCellValue('C5', 'NPM');
        $sheet->mergeCells('D5:D9')->setCellValue('D5', 'Nama Mahasiswa');

        $colsMeta = [
            'E' => ['cpl' => 'CPL-3', 'cpmk' => 'CPMK-09', 'stage' => 'UTS', 'label' => 'Logika, struktur & penguasaan kode', 'weight' => 10, 'fill' => 'FFFFF2CC', 'key' => 'logika_struktur_penguasaan_kode'],
            'F' => ['cpl' => 'CPL-3', 'cpmk' => 'CPMK-10', 'stage' => 'UTS', 'label' => 'Lingkungan, arsitektur & Git', 'weight' => 5, 'fill' => 'FFE2EFDA', 'key' => 'lingkungan_arsitektur_git'],
            'G' => ['cpl' => 'CPL-3', 'cpmk' => 'CPMK-10', 'stage' => 'UTS', 'label' => 'Prototype & modul dasar', 'weight' => 10, 'fill' => 'FFE2EFDA', 'key' => 'prototype_modul_dasar'],
            'H' => ['cpl' => 'CPL-2', 'cpmk' => 'CPMK-09', 'stage' => 'UAS', 'label' => 'Kualitas & keamanan kode', 'weight' => 15, 'fill' => 'FFFFF2CC', 'key' => 'kualitas_keamanan_kode'],
            'I' => ['cpl' => 'CPL-2', 'cpmk' => 'CPMK-10', 'stage' => 'UAS', 'label' => 'Fungsionalitas sistem & API', 'weight' => 20, 'fill' => 'FFE2EFDA', 'key' => 'fungsionalitas_sistem_api'],
            'J' => ['cpl' => 'CPL-2', 'cpmk' => 'CPMK-10', 'stage' => 'UAS', 'label' => 'Pengujian STD/STR & perbaikan bug', 'weight' => 10, 'fill' => 'FFE2EFDA', 'key' => 'pengujian_std_str_bug'],
            'K' => ['cpl' => 'CPL-2', 'cpmk' => 'CPMK-10', 'stage' => 'UAS', 'label' => 'Deployment & dokumentasi teknis', 'weight' => 15, 'fill' => 'FFE2EFDA', 'key' => 'deployment_dokumentasi_teknis'],
            'L' => ['cpl' => 'CPL-2', 'cpmk' => 'CPMK-11', 'stage' => 'UAS', 'label' => 'Fitur pendukung AI/IoT', 'weight' => 10, 'fill' => 'FFFCE4D6', 'key' => 'fitur_pendukung_ai_iot'],
        ];

        foreach ($colsMeta as $col => $meta) {
            $sheet->setCellValue("{$col}5", $meta['cpl']);
            $sheet->setCellValue("{$col}6", $meta['cpmk']);
            $sheet->setCellValue("{$col}7", $meta['stage']);
            $sheet->setCellValue("{$col}8", $meta['label']);
            $sheet->setCellValue("{$col}9", $meta['weight']);
            $sheet->getStyle("{$col}5:{$col}9")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB($meta['fill']);
        }

        $sheet->mergeCells('M5:O5')->setCellValue('M5', 'Nilai per CPMK');
        $sheet->setCellValue('M6', 'CPMK-09')->setCellValue('N6', 'CPMK-10')->setCellValue('O6', 'CPMK-11');
        $sheet->setCellValue('M8', 25)->setCellValue('N8', 60)->setCellValue('O8', 10);
        $sheet->getStyle('M9:O9')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFA6A6A6');

        $sheet->getStyle('A5:O9')->applyFromArray([
            'font' => ['bold' => true, 'size' => 9, 'color' => ['argb' => 'FF0F172A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF334155']]],
        ]);
        $sheet->getStyle('A5:D9')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF8FAFC');
        $sheet->getRowDimension(5)->setRowHeight(18);
        $sheet->getRowDimension(6)->setRowHeight(18);
        $sheet->getRowDimension(7)->setRowHeight(18);
        $sheet->getRowDimension(8)->setRowHeight(46);
        $sheet->getRowDimension(9)->setRowHeight(20);

        $dataStartRow = 10;
        $r = $dataStartRow;
        foreach ($rows as $row) {
            $raw = $row['workshop_raw_scores'] ?? [];
            $sheet->setCellValue("A{$r}", $row['no']);
            $sheet->setCellValue("B{$r}", $row['group_label']);
            $sheet->setCellValueExplicit("C{$r}", (string) $row['npm'], DataType::TYPE_STRING);
            $sheet->setCellValue("D{$r}", $row['name']);

            foreach ($colsMeta as $col => $meta) {
                $val = $raw[$meta['key']] ?? null;
                if ($val !== null) {
                    $sheet->setCellValue("{$col}{$r}", (int) $val);
                }
            }

            $sheet->setCellValue("M{$r}", '=IF(COUNT(E' . $r . ',H' . $r . ')<2,"",(((E' . $r . '*100/4)*$E$9)+((H' . $r . '*100/4)*$H$9))/$M$8)');
            $sheet->setCellValue("N{$r}", '=IF(COUNT(F' . $r . ',G' . $r . ',I' . $r . ',J' . $r . ',K' . $r . ')<5,"",(((F' . $r . '*100/4)*$F$9)+((G' . $r . '*100/4)*$G$9)+((I' . $r . '*100/4)*$I$9)+((J' . $r . '*100/4)*$J$9)+((K' . $r . '*100/4)*$K$9))/$N$8)');
            $sheet->setCellValue("O{$r}", '=IF(L' . $r . '="","",((L' . $r . '*100/4)*$L$9)/$O$8)');
            $r++;
        }

        $lastDataRow = max($dataStartRow, $r - 1);
        $sheet->getStyle("A{$dataStartRow}:O{$lastDataRow}")->applyFromArray([
            'font' => ['size' => 9],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF94A3B8']]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getStyle("A{$dataStartRow}:C{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("E{$dataStartRow}:O{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("M{$dataStartRow}:O{$lastDataRow}")->getNumberFormat()->setFormatCode('0.00');

        $widths = [
            'A' => 5, 'B' => 14, 'C' => 13, 'D' => 28,
            'E' => 13, 'F' => 13, 'G' => 12, 'H' => 13,
            'I' => 13, 'J' => 13, 'K' => 13, 'L' => 12,
            'M' => 10, 'N' => 10, 'O' => 10,
        ];
        foreach ($widths as $colL => $w) {
            $sheet->getColumnDimension($colL)->setWidth($w);
        }

        $filename = 'rekap-nilai-capstone-' . $dataset['scopeSlug'] . '-' . now()->format('Ymd') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function streamApsiObeExcel(Spreadsheet $spreadsheet, $sheet, array $dataset)
    {
        $selectedCourses = $dataset['selectedCourses'];
        $rows = $dataset['rows'];

        $sheet->mergeCells('A1:P1');
        $sheet->setCellValue('A1', 'REKAP NILAI APSI LANJUT — FAKULTAS ILMU KOMPUTER UNIVERSITAS SUBANG');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells('A2:P2');
        $sheet->setCellValue('A2', 'Mata Kuliah: ' . $dataset['courseTitle'] . '  |  Periode: ' . $dataset['periodName'] . '  |  Format OBE (CPL-3 & CPL-2 · Total Bobot SIBIMA 95: UTS 40 + UAS 55)');
        $sheet->getStyle('A2')->getFont()->setSize(10)->setBold(true);
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $lecturerInfo = collect($selectedCourses)
            ->map(fn ($label, $key) => "{$label}: {$dataset['lecturerMap'][$key]}")
            ->implode('  |  ');
        $sheet->mergeCells('A3:P3');
        $sheet->setCellValue('A3', 'Dosen Pengampu: ' . $lecturerInfo . '  |  Dicetak: ' . $dataset['generatedAt']->locale('id')->translatedFormat('d M Y H:i') . ' WIB');
        $sheet->getStyle('A3')->getFont()->setSize(9)->getColor()->setARGB('FF475569');
        $sheet->getStyle('A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells('A5:A9')->setCellValue('A5', 'No');
        $sheet->mergeCells('B5:B9')->setCellValue('B5', 'Kelompok');
        $sheet->mergeCells('C5:C9')->setCellValue('C5', 'NPM');
        $sheet->mergeCells('D5:D9')->setCellValue('D5', 'Nama Mahasiswa');

        $colsMeta = [
            'E' => ['cpl' => 'CPL-3', 'cpmk' => 'CPMK-07', 'stage' => 'UTS', 'label' => 'Identifikasi kebutuhan', 'weight' => 8, 'fill' => 'FFFFF2CC', 'key' => 'identifikasi_kebutuhan'],
            'F' => ['cpl' => 'CPL-3', 'cpmk' => 'CPMK-07', 'stage' => 'UTS', 'label' => 'Analisis proses bisnis', 'weight' => 10, 'fill' => 'FFFFF2CC', 'key' => 'analisis_proses_bisnis'],
            'G' => ['cpl' => 'CPL-3', 'cpmk' => 'CPMK-07', 'stage' => 'UTS', 'label' => 'Pemodelan awal UML/BPMN', 'weight' => 12, 'fill' => 'FFFFF2CC', 'key' => 'pemodelan_awal_uml_bpmn'],
            'H' => ['cpl' => 'CPL-3', 'cpmk' => 'CPMK-08', 'stage' => 'UTS', 'label' => 'Draf SRS', 'weight' => 10, 'fill' => 'FFE2EFDA', 'key' => 'draf_srs'],
            'I' => ['cpl' => 'CPL-2', 'cpmk' => 'CPMK-07', 'stage' => 'UAS', 'label' => 'Konsistensi model sistem', 'weight' => 15, 'fill' => 'FFFFF2CC', 'key' => 'konsistensi_model_sistem'],
            'J' => ['cpl' => 'CPL-2', 'cpmk' => 'CPMK-07', 'stage' => 'UAS', 'label' => 'Arsitektur, basis data, UI', 'weight' => 15, 'fill' => 'FFFFF2CC', 'key' => 'arsitektur_basis_data_ui'],
            'K' => ['cpl' => 'CPL-2', 'cpmk' => 'CPMK-08', 'stage' => 'UAS', 'label' => 'Kelengkapan SRS dan SDD', 'weight' => 5, 'fill' => 'FFE2EFDA', 'key' => 'kelengkapan_srs_sdd'],
            'L' => ['cpl' => 'CPL-2', 'cpmk' => 'CPMK-08', 'stage' => 'UAS', 'label' => 'Ketertelusuran dan kesesuaian implementasi', 'weight' => 10, 'fill' => 'FFE2EFDA', 'key' => 'ketertelusuran_kesesuaian_implementasi'],
            'M' => ['cpl' => 'CPL-2', 'cpmk' => 'CPMK-16', 'stage' => 'UAS', 'label' => 'Argumentasi dan kolaborasi', 'weight' => 10, 'fill' => 'FFFCE4D6', 'key' => 'argumentasi_kolaborasi'],
        ];

        foreach ($colsMeta as $col => $meta) {
            $sheet->setCellValue("{$col}5", $meta['cpl']);
            $sheet->setCellValue("{$col}6", $meta['cpmk']);
            $sheet->setCellValue("{$col}7", $meta['stage']);
            $sheet->setCellValue("{$col}8", $meta['label']);
            $sheet->setCellValue("{$col}9", $meta['weight']);
            $sheet->getStyle("{$col}5:{$col}9")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB($meta['fill']);
        }

        $sheet->mergeCells('N5:P5')->setCellValue('N5', 'Nilai per CPMK');
        $sheet->setCellValue('N6', 'CPMK-07')->setCellValue('O6', 'CPMK-08')->setCellValue('P6', 'CPMK-16');
        $sheet->setCellValue('N8', 60)->setCellValue('O8', 25)->setCellValue('P8', 10);
        $sheet->getStyle('N9:P9')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFA6A6A6');

        $sheet->getStyle('A5:P9')->applyFromArray([
            'font' => ['bold' => true, 'size' => 9, 'color' => ['argb' => 'FF0F172A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF334155']]],
        ]);
        $sheet->getStyle('A5:D9')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF8FAFC');
        $sheet->getRowDimension(5)->setRowHeight(18);
        $sheet->getRowDimension(6)->setRowHeight(18);
        $sheet->getRowDimension(7)->setRowHeight(18);
        $sheet->getRowDimension(8)->setRowHeight(46);
        $sheet->getRowDimension(9)->setRowHeight(20);

        $dataStartRow = 10;
        $r = $dataStartRow;
        foreach ($rows as $row) {
            $raw = $row['apsi_raw_scores'] ?? [];
            $sheet->setCellValue("A{$r}", $row['no']);
            $sheet->setCellValue("B{$r}", $row['group_label']);
            $sheet->setCellValueExplicit("C{$r}", (string) $row['npm'], DataType::TYPE_STRING);
            $sheet->setCellValue("D{$r}", $row['name']);

            foreach ($colsMeta as $col => $meta) {
                $val = $raw[$meta['key']] ?? null;
                if ($val !== null) {
                    $sheet->setCellValue("{$col}{$r}", (int) $val);
                }
            }

            $sheet->setCellValue("N{$r}", '=IF(COUNT(E' . $r . ',F' . $r . ',G' . $r . ',I' . $r . ',J' . $r . ')<5,"",(((E' . $r . '*100/4)*$E$9)+((F' . $r . '*100/4)*$F$9)+((G' . $r . '*100/4)*$G$9)+((I' . $r . '*100/4)*$I$9)+((J' . $r . '*100/4)*$J$9))/$N$8)');
            $sheet->setCellValue("O{$r}", '=IF(COUNT(H' . $r . ',K' . $r . ',L' . $r . ')<3,"",(((H' . $r . '*100/4)*$H$9)+((K' . $r . '*100/4)*$K$9)+((L' . $r . '*100/4)*$L$9))/$O$8)');
            $sheet->setCellValue("P{$r}", '=IF(M' . $r . '="","",((M' . $r . '*100/4)*$M$9)/$P$8)');
            $r++;
        }

        $lastDataRow = max($dataStartRow, $r - 1);
        $sheet->getStyle("A{$dataStartRow}:P{$lastDataRow}")->applyFromArray([
            'font' => ['size' => 9],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF94A3B8']]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getStyle("A{$dataStartRow}:C{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("E{$dataStartRow}:P{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("N{$dataStartRow}:P{$lastDataRow}")->getNumberFormat()->setFormatCode('0.00');

        $widths = [
            'A' => 5, 'B' => 14, 'C' => 13, 'D' => 28,
            'E' => 12, 'F' => 12, 'G' => 13, 'H' => 11,
            'I' => 12, 'J' => 13, 'K' => 12, 'L' => 14, 'M' => 12,
            'N' => 10, 'O' => 10, 'P' => 10,
        ];
        foreach ($widths as $colL => $w) {
            $sheet->getColumnDimension($colL)->setWidth($w);
        }

        $filename = 'rekap-nilai-capstone-' . $dataset['scopeSlug'] . '-' . now()->format('Ymd') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function exportEvaluationsPdf(Request $request)
    {
        $dataset = $this->buildEvaluationsExportDataset($request);

        $pdf = Pdf::loadView('capstone.evaluations_pdf', $dataset)
            ->setPaper('a4', 'landscape')
            ->setOption('isRemoteEnabled', false);

        $filename = 'rekap-nilai-capstone-' . $dataset['scopeSlug'] . '-' . now()->format('Ymd') . '.pdf';

        return $pdf->download($filename);
    }

    public function storeLog(Request $request, CapstoneProject $project)
    {
        $user = $this->ensureModuleAccess();
        if (! $this->isManager($user) && ! $this->isMember($user, $project)) {
            abort(403, 'Hanya anggota tim atau Kaprodi/Admin yang dapat menambahkan log bimbingan.');
        }

        $validated = $request->validate([
            'capstone_attendance_session_id' => ['nullable', 'exists:capstone_attendance_sessions,id'],
            'session_date' => ['required', 'date'],
            'milestone' => ['required', Rule::in(array_keys(CapstoneProject::allMilestoneLabels()))],
            'topic' => ['required', 'string', 'max:255'],
            'progress_notes' => ['required', 'string', 'max:4000'],
            'next_plan' => ['nullable', 'string', 'max:2000'],
            'attachment_url' => ['nullable', 'url', 'max:255'],
        ]);

        CapstoneMentoringLog::create([
            'capstone_project_id' => $project->id,
            'capstone_attendance_session_id' => $validated['capstone_attendance_session_id'] ?? null,
            'submitted_by' => $user->id,
            'session_date' => $validated['session_date'],
            'milestone' => $validated['milestone'],
            'topic' => $validated['topic'],
            'progress_notes' => $validated['progress_notes'],
            'next_plan' => $validated['next_plan'] ?? null,
            'attachment_url' => $validated['attachment_url'] ?? null,
            'status' => CapstoneMentoringLog::STATUS_APPROVED,
        ]);

        return back()->with('success', 'Catatan hasil bimbingan berhasil disimpan.');
    }

    public function reviewLog(Request $request, CapstoneMentoringLog $log)
    {
        $user = $this->ensureModuleAccess();
        $project = $log->project;
        $this->ensureCanReview($user, $project);

        $validated = $request->validate([
            'status' => ['nullable', Rule::in([CapstoneMentoringLog::STATUS_APPROVED, CapstoneMentoringLog::STATUS_REVISION])],
            'supervisor_feedback' => ['nullable', 'string', 'max:2000'],
        ]);

        $log->update([
            'status' => $validated['status'] ?? CapstoneMentoringLog::STATUS_APPROVED,
            'supervisor_feedback' => $validated['supervisor_feedback'] ?? null,
            'reviewed_by' => $user->id,
            'reviewed_at' => now(),
        ]);

        return back()->with('success', 'Catatan tambahan dosen berhasil disimpan.');
    }

    public function updateDeliverables(Request $request, CapstoneProject $project)
    {
        $user = $this->ensureModuleAccess();
        if (! $this->isManager($user) && ! $this->isMember($user, $project)) {
            abort(403, 'Hanya anggota tim atau Kaprodi/Admin yang dapat memperbarui tautan luaran.');
        }

        $definitions = CapstoneProject::deliverableDefinitions();
        $rules = [
            'presentation_date' => ['nullable', 'date'],
        ];
        $messages = [];
        foreach ($definitions as $field => $meta) {
            $rules[$field] = ['required', 'url', 'max:500'];
            $messages["{$field}.required"] = "Tautan {$meta['number']}. {$meta['label']} wajib diisi.";
            $messages["{$field}.url"] = "Tautan {$meta['number']}. {$meta['label']} harus berupa URL valid (mis. https://drive.google.com/...).";
            $messages["{$field}.max"] = "Tautan {$meta['number']}. {$meta['label']} maksimal 500 karakter.";
        }

        $validated = $request->validate($rules, $messages);

        $data = [];
        foreach (array_keys($definitions) as $field) {
            $data[$field] = trim((string) $validated[$field]);
        }

        if ($this->isManager($user)) {
            $data['presentation_date'] = $validated['presentation_date'] ?? $project->presentation_date;
        }

        $project->update($data);

        return back()->with('success', 'Seluruh 10 tautan Output Capstone berhasil disimpan.');
    }

    public function evaluate(Request $request, CapstoneProject $project)
    {
        $user = $this->ensureModuleAccess();
        $this->ensureCanReview($user, $project);

        $validated = $request->validate([
            'final_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'evaluation_notes' => ['nullable', 'string', 'max:2000'],
            'presentation_date' => ['nullable', 'date'],
            'mark_completed' => ['nullable', 'boolean'],
            'member_scores' => ['nullable', 'array'],
            'member_scores.*' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        DB::transaction(function () use ($project, $validated, $request) {
            $finalScore = isset($validated['final_score']) && $validated['final_score'] !== ''
                ? (float) $validated['final_score']
                : null;
            $markCompleted = $request->boolean('mark_completed');

            $project->update([
                'final_score' => $finalScore,
                'final_grade' => CapstoneProject::scoreToGrade($finalScore),
                'evaluation_notes' => $validated['evaluation_notes'] ?? null,
                'presentation_date' => $validated['presentation_date'] ?? $project->presentation_date,
                'status' => $markCompleted ? CapstoneProject::STATUS_COMPLETED : $project->status,
                'completed_at' => $markCompleted ? ($project->completed_at ?? now()) : $project->completed_at,
            ]);

            foreach ($validated['member_scores'] ?? [] as $memberId => $score) {
                if ($score === null || $score === '') {
                    continue;
                }
                $numeric = (float) $score;
                $project->members()
                    ->where('id', (int) $memberId)
                    ->update([
                        'individual_score' => $numeric,
                        'individual_grade' => CapstoneProject::scoreToGrade($numeric),
                    ]);
            }
        });

        return back()->with('success', 'Penilaian Capstone Project berhasil disimpan.');
    }

    public function roleInterestIndex(Request $request)
    {
        $user = $this->ensureModuleAccess();
        $request->session()->put('active_module', 'capstone');

        $isManager = $this->isManager($user);
        $isDosen = $user->role === 'dosen';
        $activePeriod = AcademicPeriod::activeFor('capstone');
        $periods = AcademicPeriod::orderByDesc('start_date')->orderByDesc('id')->get();
        $roles = CapstoneRoleInterest::ROLES;
        $roleDescriptions = CapstoneRoleInterest::ROLE_DESCRIPTIONS;
        $skillFields = CapstoneRoleInterest::SKILL_FIELDS;

        if ($user->role === 'mahasiswa') {
            $interest = CapstoneRoleInterest::with('unlockedBy:id,name')
                ->where('student_id', $user->id)
                ->when($activePeriod, fn ($q) => $q->where('academic_period_id', $activePeriod->id))
                ->first()
                ?? CapstoneRoleInterest::with('unlockedBy:id,name')
                    ->where('student_id', $user->id)
                    ->latest('updated_at')
                    ->first();

            return view('capstone.role_interest', compact(
                'user',
                'isManager',
                'isDosen',
                'activePeriod',
                'periods',
                'roles',
                'roleDescriptions',
                'skillFields',
                'interest'
            ));
        }

        $filters = [
            'period_id' => trim((string) $request->input('period_id', '')),
            'role' => trim((string) $request->input('role', '')),
            'search' => trim((string) $request->input('search', '')),
        ];

        $baseQuery = CapstoneRoleInterest::query()
            ->with(['student:id,name,identifier,study_program,entry_year', 'academicPeriod:id,name', 'unlockedBy:id,name'])
            ->when($filters['period_id'] !== '', fn ($q) => $q->where('academic_period_id', (int) $filters['period_id']));

        $statsSource = (clone $baseQuery)->get(['id', 'preferred_role']);
        $roleStats = [
            'total' => $statsSource->count(),
            CapstoneRoleInterest::ROLE_PROGRAMMER => $statsSource->where('preferred_role', CapstoneRoleInterest::ROLE_PROGRAMMER)->count(),
            CapstoneRoleInterest::ROLE_PROJECT_MANAGER => $statsSource->where('preferred_role', CapstoneRoleInterest::ROLE_PROJECT_MANAGER)->count(),
            CapstoneRoleInterest::ROLE_ANALYST => $statsSource->where('preferred_role', CapstoneRoleInterest::ROLE_ANALYST)->count(),
            CapstoneRoleInterest::ROLE_UIUX => $statsSource->where('preferred_role', CapstoneRoleInterest::ROLE_UIUX)->count(),
        ];

        $pendingReopenCount = (clone $baseQuery)
            ->whereNotNull('reopen_requested_at')
            ->where('is_unlocked', false)
            ->count();

        $interests = (clone $baseQuery)
            ->when($filters['role'] !== '' && array_key_exists($filters['role'], $roles), fn ($q) => $q->where('preferred_role', $filters['role']))
            ->when($filters['search'] !== '', function ($q) use ($filters) {
                $s = $filters['search'];
                $q->where(function ($sub) use ($s) {
                    $sub->where('full_name', 'like', "%{$s}%")
                        ->orWhere('npm', 'like', "%{$s}%")
                        ->orWhere('email', 'like', "%{$s}%")
                        ->orWhere('whatsapp', 'like', "%{$s}%")
                        ->orWhere('experience_role', 'like', "%{$s}%");
                });
            })
            ->orderByRaw('CASE WHEN reopen_requested_at IS NOT NULL AND is_unlocked = 0 THEN 0 ELSE 1 END')
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('capstone.role_interest', compact(
            'user',
            'isManager',
            'isDosen',
            'activePeriod',
            'periods',
            'roles',
            'roleDescriptions',
            'skillFields',
            'filters',
            'roleStats',
            'pendingReopenCount',
            'interests'
        ));
    }

    public function storeRoleInterest(Request $request)
    {
        $user = $this->ensureModuleAccess();
        if ($user->role !== 'mahasiswa') {
            abort(403, 'Hanya mahasiswa yang dapat mengisi form minat peran Capstone Project.');
        }

        $activePeriod = AcademicPeriod::activeFor('capstone');

        $existing = CapstoneRoleInterest::where('student_id', $user->id)
            ->when($activePeriod, fn ($q) => $q->where('academic_period_id', $activePeriod->id))
            ->first();

        if ($existing && ! $existing->is_unlocked) {
            return redirect()->route('capstone.role-interest.index')
                ->with('error', 'Formulir minat peran hanya dapat diisi 1 kali dan saat ini terkunci. Ajukan buka kunci ke Dosen Pembimbing atau Kaprodi/Admin jika ingin mengubah data.');
        }

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'npm' => ['required', 'string', 'max:40'],
            'email' => ['required', 'email', 'max:150'],
            'whatsapp' => ['required', 'string', 'max:30'],
            'preferred_role' => ['required', Rule::in(array_keys(CapstoneRoleInterest::ROLES))],
            'skill_coding' => ['required', 'integer', 'min:1', 'max:5'],
            'skill_project_manager' => ['required', 'integer', 'min:1', 'max:5'],
            'skill_analyst' => ['required', 'integer', 'min:1', 'max:5'],
            'skill_uiux' => ['required', 'integer', 'min:1', 'max:5'],
            'has_it_experience' => ['required', Rule::in(['0', '1', 0, 1, true, false])],
            'experience_role' => ['nullable', 'string', 'max:255', 'required_if:has_it_experience,1'],
        ], [
            'experience_role.required_if' => 'Mohon jelaskan peran Anda pada proyek IT sebelumnya.',
        ]);

        $hasExp = filter_var($validated['has_it_experience'], FILTER_VALIDATE_BOOLEAN);

        CapstoneRoleInterest::updateOrCreate(
            [
                'academic_period_id' => $activePeriod?->id,
                'student_id' => $user->id,
            ],
            [
                'full_name' => trim($validated['full_name']),
                'npm' => trim($validated['npm']),
                'email' => trim($validated['email']),
                'whatsapp' => trim($validated['whatsapp']),
                'preferred_role' => $validated['preferred_role'],
                'skill_coding' => (int) $validated['skill_coding'],
                'skill_project_manager' => (int) $validated['skill_project_manager'],
                'skill_analyst' => (int) $validated['skill_analyst'],
                'skill_uiux' => (int) $validated['skill_uiux'],
                'has_it_experience' => $hasExp,
                'experience_role' => $hasExp ? trim((string) ($validated['experience_role'] ?? '')) : null,
                'submitted_at' => now(),
                'is_unlocked' => false,
                'reopen_requested_at' => null,
                'reopen_reason' => null,
                'unlocked_by' => null,
                'unlocked_at' => null,
            ]
        );

        $msg = $existing
            ? 'Data minat peran Capstone Project Anda berhasil diperbarui dan dikunci kembali.'
            : 'Terima kasih! Data minat peran Capstone Project Anda berhasil disimpan dan dikunci.';

        return redirect()->route('capstone.role-interest.index')->with('success', $msg);
    }

    public function requestRoleInterestReopen(Request $request)
    {
        $user = $this->ensureModuleAccess();
        if ($user->role !== 'mahasiswa') {
            abort(403, 'Hanya mahasiswa yang dapat mengajukan buka kunci minat peran.');
        }

        $validated = $request->validate([
            'reopen_reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'reopen_reason.required' => 'Alasan pengajuan buka kunci wajib diisi.',
            'reopen_reason.min' => 'Alasan pengajuan buka kunci minimal 5 karakter.',
        ]);

        $activePeriod = AcademicPeriod::activeFor('capstone');
        $interest = CapstoneRoleInterest::where('student_id', $user->id)
            ->when($activePeriod, fn ($q) => $q->where('academic_period_id', $activePeriod->id))
            ->first()
            ?? CapstoneRoleInterest::where('student_id', $user->id)->latest('updated_at')->first();

        if (! $interest) {
            return redirect()->route('capstone.role-interest.index')
                ->with('error', 'Anda belum mengisi formulir minat peran.');
        }

        if ($interest->is_unlocked) {
            return redirect()->route('capstone.role-interest.index')
                ->with('success', 'Akses perubahan formulir minat peran Anda sudah terbuka.');
        }

        $interest->update([
            'reopen_requested_at' => now(),
            'reopen_reason' => trim($validated['reopen_reason']),
        ]);

        return redirect()->route('capstone.role-interest.index')
            ->with('success', 'Pengajuan buka kunci minat peran berhasil dikirim. Menunggu persetujuan Dosen Pembimbing atau Kaprodi/Admin.');
    }

    public function unlockRoleInterest(CapstoneRoleInterest $interest)
    {
        $user = $this->ensureModuleAccess();
        if (! $this->isManager($user) && $user->role !== 'dosen') {
            abort(403, 'Hanya Dosen Pembimbing atau Kaprodi/Admin yang dapat membuka kunci minat peran.');
        }

        $interest->update([
            'is_unlocked' => true,
            'unlocked_by' => $user->id,
            'unlocked_at' => now(),
            'reopen_requested_at' => null,
        ]);

        return redirect()->route('capstone.role-interest.index')
            ->with('success', "Kunci form minat peran milik {$interest->full_name} berhasil dibuka untuk 1 kali perubahan.");
    }

    public function lockRoleInterest(CapstoneRoleInterest $interest)
    {
        $user = $this->ensureModuleAccess();
        if (! $this->isManager($user) && $user->role !== 'dosen') {
            abort(403, 'Hanya Dosen Pembimbing atau Kaprodi/Admin yang dapat mengunci minat peran.');
        }

        $interest->update([
            'is_unlocked' => false,
            'unlocked_by' => null,
            'unlocked_at' => null,
        ]);

        return redirect()->route('capstone.role-interest.index')
            ->with('success', "Form minat peran milik {$interest->full_name} berhasil dikunci kembali.");
    }

    public function rejectRoleInterestReopen(CapstoneRoleInterest $interest)
    {
        $user = $this->ensureModuleAccess();
        if (! $this->isManager($user) && $user->role !== 'dosen') {
            abort(403, 'Hanya Dosen Pembimbing atau Kaprodi/Admin yang dapat menolak pengajuan buka kunci.');
        }

        $interest->update([
            'reopen_requested_at' => null,
            'reopen_reason' => null,
        ]);

        return redirect()->route('capstone.role-interest.index')
            ->with('success', "Pengajuan buka kunci milik {$interest->full_name} telah ditolak.");
    }

    public function exportRoleInterests(Request $request)
    {
        $user = $this->ensureModuleAccess();
        if (! in_array($user->role, ['admin', 'kaprodi', 'dosen'], true)) {
            abort(403, 'Anda tidak memiliki akses untuk mengekspor hasil minat peran.');
        }

        $roles = CapstoneRoleInterest::ROLES;
        $periodId = trim((string) $request->input('period_id', ''));
        $role = trim((string) $request->input('role', ''));
        $search = trim((string) $request->input('search', ''));

        $rows = CapstoneRoleInterest::query()
            ->with(['academicPeriod:id,name'])
            ->when($periodId !== '', fn ($q) => $q->where('academic_period_id', (int) $periodId))
            ->when($role !== '' && array_key_exists($role, $roles), fn ($q) => $q->where('preferred_role', $role))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('full_name', 'like', "%{$search}%")
                        ->orWhere('npm', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('whatsapp', 'like', "%{$search}%")
                        ->orWhere('experience_role', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->get();

        $filename = 'hasil-minat-peran-capstone-' . now()->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM for Microsoft Excel compatibility
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'Periode',
                'NPM',
                'Nama Lengkap',
                'Email',
                'WhatsApp',
                'Minat Peran',
                'Skor Koding',
                'Skor Project Manager',
                'Skor System/Business Analyst',
                'Skor UI/UX Designer',
                'Pengalaman Proyek IT',
                'Peran Pengalaman',
                'Waktu Pengisian',
            ]);

            foreach ($rows as $item) {
                fputcsv($handle, [
                    $item->academicPeriod?->name ?? '-',
                    $item->npm,
                    $item->full_name,
                    $item->email,
                    $item->whatsapp,
                    $item->role_label,
                    $item->skill_coding,
                    $item->skill_project_manager,
                    $item->skill_analyst,
                    $item->skill_uiux,
                    $item->has_it_experience ? 'Ya' : 'Tidak',
                    $item->experience_role ?? '-',
                    $item->submitted_at?->format('Y-m-d H:i:s') ?? $item->updated_at?->format('Y-m-d H:i:s'),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function destroyRoleInterest(CapstoneRoleInterest $interest)
    {
        $this->ensureManager();

        $name = $interest->full_name ?: 'Mahasiswa';
        $interest->delete();

        return redirect()->route('capstone.role-interest.index')
            ->with('success', "Data minat peran milik {$name} berhasil dihapus.");
    }

    public function lecturersIndex(Request $request)
    {
        $user = $this->ensureManager();
        $request->session()->put('active_module', 'capstone');

        $search = trim((string) $request->input('search', ''));

        $plotted = CapstoneLecturer::query()
            ->with([
                'dosen:id,name,identifier,email,study_program',
                'assigner:id,name',
            ])
            ->when($search !== '', function ($q) use ($search) {
                $q->whereHas('dosen', function ($dq) use ($search) {
                    $dq->where('name', 'like', "%{$search}%")
                        ->orWhere('identifier', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('created_at')
            ->get();

        $allPlottedIds = CapstoneLecturer::pluck('dosen_id')->all();

        $availableLecturers = User::query()
            ->where('role', 'dosen')
            ->where('is_active', true)
            ->when(! empty($allPlottedIds), fn ($q) => $q->whereNotIn('id', $allPlottedIds))
            ->orderBy('name')
            ->get(['id', 'name', 'identifier', 'email']);

        $totalDosen = User::where('role', 'dosen')->where('is_active', true)->count();
        $plottedCount = CapstoneLecturer::where('is_active', true)->count();

        $stats = [
            'total_dosen' => $totalDosen,
            'plotted_count' => $plottedCount,
            'unplotted_count' => max(0, $totalDosen - $plottedCount),
        ];

        $courses = CapstoneEvaluation::COURSES;

        return view('capstone.lecturers', compact(
            'user',
            'plotted',
            'availableLecturers',
            'stats',
            'search',
            'courses'
        ));
    }

    public function storeLecturer(Request $request)
    {
        $user = $this->ensureManager();

        $validated = $request->validate([
            'dosen_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(fn ($q) => $q->where('role', 'dosen')),
            ],
            'course_key' => ['nullable', Rule::in(array_keys(CapstoneEvaluation::COURSES))],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'dosen_id.required' => 'Pilih dosen yang akan diplot.',
            'dosen_id.exists' => 'Akun dosen tidak valid.',
            'course_key.in' => 'Mata kuliah pengampu tidak valid.',
        ]);

        CapstoneLecturer::updateOrCreate(
            ['dosen_id' => (int) $validated['dosen_id']],
            [
                'course_key' => $validated['course_key'] ?? null,
                'assigned_by' => $user->id,
                'notes' => isset($validated['notes']) && trim($validated['notes']) !== '' ? trim($validated['notes']) : null,
                'is_active' => true,
            ]
        );

        $dosen = User::find((int) $validated['dosen_id']);

        return redirect()->route('capstone.lecturers.index')
            ->with('success', ($dosen?->name ?? 'Dosen') . ' berhasil diplot dan kini dapat mengakses modul Capstone Project.');
    }

    public function updateLecturer(Request $request, CapstoneLecturer $lecturer)
    {
        $this->ensureManager();

        $validated = $request->validate([
            'course_key' => ['nullable', Rule::in(array_keys(CapstoneEvaluation::COURSES))],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'course_key.in' => 'Mata kuliah pengampu tidak valid.',
        ]);

        $data = [
            'course_key' => $validated['course_key'] ?? null,
        ];
        if (array_key_exists('notes', $validated)) {
            $data['notes'] = trim((string) $validated['notes']) !== '' ? trim((string) $validated['notes']) : null;
        }

        $lecturer->update($data);

        $name = $lecturer->dosen?->name ?? 'Dosen';
        $courseLabel = $lecturer->course_label ?? 'Belum ditetapkan';

        return redirect()->route('capstone.lecturers.index')
            ->with('success', "Mata kuliah pengampu untuk {$name} diperbarui menjadi: {$courseLabel}.");
    }

    public function destroyLecturer(CapstoneLecturer $lecturer)
    {
        $this->ensureManager();

        $name = $lecturer->dosen?->name ?? 'Dosen';
        $lecturer->delete();

        return redirect()->route('capstone.lecturers.index')
            ->with('success', "Akses Capstone Project untuk {$name} telah dicabut.");
    }

    public function studentPlotsIndex(Request $request)
    {
        $user = $this->ensureManager();
        $request->session()->put('active_module', 'capstone');

        $periods = AcademicPeriod::orderByDesc('start_date')->orderByDesc('id')->get();
        $activePeriod = AcademicPeriod::activeFor('capstone');

        $periodParam = $request->query('period_id');
        if ($periodParam !== null && $periodParam !== '') {
            $selectedPeriodId = (int) $periodParam;
        } else {
            $selectedPeriodId = $activePeriod?->id ?? $periods->first()?->id;
        }
        $selectedPeriod = $selectedPeriodId ? $periods->firstWhere('id', $selectedPeriodId) : $activePeriod;

        $plots = CapstoneStudentPlot::query()
            ->with(['student:id,name,identifier,email,entry_year'])
            ->when(
                $selectedPeriodId !== null,
                fn ($q) => $q->where('academic_period_id', $selectedPeriodId),
                fn ($q) => $q->whereNull('academic_period_id')
            )
            ->orderBy('group_number')
            ->orderBy('id')
            ->get();

        $interestsQuery = CapstoneRoleInterest::query()
            ->when(
                $selectedPeriodId !== null,
                fn ($q) => $q->where('academic_period_id', $selectedPeriodId),
                fn ($q) => $q->orderByDesc('submitted_at')->orderByDesc('id')
            );

        $interestsByStudent = $selectedPeriodId !== null
            ? $interestsQuery->get()->keyBy('student_id')
            : $interestsQuery->get()->unique('student_id')->keyBy('student_id');

        $matrix = [];
        foreach ($plots as $plot) {
            $matrix[$plot->group_number][$plot->role_slot] = $plot;
        }

        $requestedGroups = max(0, min(30, (int) $request->query('groups', 5)));
        $groupCount = max(5, (int) ($plots->max('group_number') ?? 0), $requestedGroups);

        $plottedStudentIds = $plots->pluck('student_id')->all();

        $availableStudents = User::query()
            ->where('role', 'mahasiswa')
            ->where('is_active', true)
            ->when(! empty($plottedStudentIds), fn ($q) => $q->whereNotIn('id', $plottedStudentIds))
            ->orderBy('name')
            ->get(['id', 'name', 'identifier', 'email', 'entry_year', 'study_program'])
            ->filter(function (User $s) use ($interestsByStudent, $selectedPeriod) {
                return $interestsByStudent->has($s->id) || $s->isCapstoneSemesterEligible($selectedPeriod);
            })
            ->sortBy(function (User $s) use ($interestsByStudent) {
                return ($interestsByStudent->has($s->id) ? '0_' : '1_') . mb_strtolower((string) $s->name);
            })
            ->values();

        $stats = [
            'group_count' => $plots->pluck('group_number')->unique()->count(),
            'plotted_count' => $plots->count(),
            'unplotted_count' => $availableStudents->count(),
            'interest_count' => $interestsByStudent->count(),
        ];

        $roleSlots = CapstoneStudentPlot::ROLE_SLOTS;
        $coreSlots = CapstoneStudentPlot::CORE_SLOTS;

        return view('capstone.student_plots', compact(
            'user',
            'periods',
            'activePeriod',
            'selectedPeriod',
            'selectedPeriodId',
            'plots',
            'matrix',
            'groupCount',
            'interestsByStudent',
            'availableStudents',
            'stats',
            'roleSlots',
            'coreSlots'
        ));
    }

    public function storeStudentPlot(Request $request)
    {
        $user = $this->ensureManager();

        $validated = $request->validate([
            'academic_period_id' => ['nullable', 'exists:academic_periods,id'],
            'group_number' => ['required', 'integer', 'min:1', 'max:50'],
            'role_slot' => ['required', Rule::in(array_keys(CapstoneStudentPlot::ROLE_SLOTS))],
            'student_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(fn ($q) => $q->where('role', 'mahasiswa')),
            ],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'student_id.required' => 'Pilih mahasiswa yang akan diplot.',
            'student_id.exists' => 'Akun mahasiswa tidak valid.',
            'group_number.required' => 'Nomor kelompok wajib diisi.',
            'role_slot.required' => 'Peran wajib dipilih.',
        ]);

        $periodId = ! empty($validated['academic_period_id'])
            ? (int) $validated['academic_period_id']
            : AcademicPeriod::activeFor('capstone')?->id;
        $groupNumber = (int) $validated['group_number'];
        $roleSlot = $validated['role_slot'];
        $studentId = (int) $validated['student_id'];

        $existingStudentPlot = CapstoneStudentPlot::query()
            ->when($periodId !== null, fn ($q) => $q->where('academic_period_id', $periodId), fn ($q) => $q->whereNull('academic_period_id'))
            ->where('student_id', $studentId)
            ->first();

        if ($existingStudentPlot) {
            return redirect()
                ->route('capstone.student-plots.index', array_filter(['period_id' => $periodId, 'groups' => max(5, $groupNumber)], fn ($v) => $v !== null))
                ->withErrors(['student_id' => "Mahasiswa tersebut sudah terplot pada Kelompok {$existingStudentPlot->group_number} ({$existingStudentPlot->role_slot_label})."]);
        }

        $existingSlot = CapstoneStudentPlot::query()
            ->when($periodId !== null, fn ($q) => $q->where('academic_period_id', $periodId), fn ($q) => $q->whereNull('academic_period_id'))
            ->where('group_number', $groupNumber)
            ->where('role_slot', $roleSlot)
            ->first();

        if ($existingSlot) {
            $slotLabel = CapstoneStudentPlot::ROLE_SLOTS[$roleSlot] ?? $roleSlot;

            return redirect()
                ->route('capstone.student-plots.index', array_filter(['period_id' => $periodId, 'groups' => max(5, $groupNumber)], fn ($v) => $v !== null))
                ->withErrors(['role_slot' => "Slot {$slotLabel} pada Kelompok {$groupNumber} sudah terisi. Hapus terlebih dahulu jika ingin mengganti."]);
        }

        CapstoneStudentPlot::create([
            'academic_period_id' => $periodId,
            'group_number' => $groupNumber,
            'role_slot' => $roleSlot,
            'student_id' => $studentId,
            'assigned_by' => $user->id,
            'notes' => isset($validated['notes']) && trim($validated['notes']) !== '' ? trim($validated['notes']) : null,
        ]);

        $student = User::find($studentId);
        $slotLabel = CapstoneStudentPlot::ROLE_SLOTS[$roleSlot] ?? $roleSlot;

        return redirect()
            ->route('capstone.student-plots.index', array_filter(['period_id' => $periodId, 'groups' => max(5, $groupNumber)], fn ($v) => $v !== null))
            ->with('success', ($student?->name ?? 'Mahasiswa') . " berhasil diplot ke Kelompok {$groupNumber} sebagai {$slotLabel}.");
    }

    public function destroyStudentPlot(Request $request, CapstoneStudentPlot $plot)
    {
        $this->ensureManager();

        $name = $plot->student?->name ?? 'Mahasiswa';
        $group = $plot->group_number;
        $periodId = $plot->academic_period_id;
        $groupsParam = $request->input('groups');

        $plot->delete();

        $query = array_filter([
            'period_id' => $periodId,
            'groups' => $groupsParam ? (int) $groupsParam : null,
        ], fn ($v) => $v !== null);

        return redirect()
            ->route('capstone.student-plots.index', $query)
            ->with('success', "{$name} telah dihapus dari plot Kelompok {$group}.");
    }

    public function autoPlotStudents(Request $request)
    {
        $user = $this->ensureManager();

        $validated = $request->validate([
            'academic_period_id' => ['nullable', 'exists:academic_periods,id'],
            'group_count' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $periodId = ! empty($validated['academic_period_id'])
            ? (int) $validated['academic_period_id']
            : AcademicPeriod::activeFor('capstone')?->id;

        $existingPlots = CapstoneStudentPlot::query()
            ->when($periodId !== null, fn ($q) => $q->where('academic_period_id', $periodId), fn ($q) => $q->whereNull('academic_period_id'))
            ->get();

        $plottedStudentIds = $existingPlots->pluck('student_id')->all();

        $unplottedInterests = CapstoneRoleInterest::query()
            ->when($periodId !== null, fn ($q) => $q->where('academic_period_id', $periodId), fn ($q) => $q->whereNull('academic_period_id'))
            ->when(! empty($plottedStudentIds), fn ($q) => $q->whereNotIn('student_id', $plottedStudentIds))
            ->get();

        if ($unplottedInterests->isEmpty()) {
            return redirect()
                ->route('capstone.student-plots.index', array_filter(['period_id' => $periodId], fn ($v) => $v !== null))
                ->with('info', 'Tidak ada mahasiswa responden minat peran yang belum diplot pada periode ini.');
        }

        $targetGroups = ! empty($validated['group_count'])
            ? (int) $validated['group_count']
            : max(1, (int) floor($unplottedInterests->count() / 4));

        $maxExistingGroup = (int) ($existingPlots->max('group_number') ?? 0);
        if (empty($validated['group_count']) && $maxExistingGroup > $targetGroups) {
            $targetGroups = $maxExistingGroup;
        }

        $skillMap = [
            CapstoneStudentPlot::SLOT_PROJECT_MANAGER => 'skill_project_manager',
            CapstoneStudentPlot::SLOT_ANALYST => 'skill_analyst',
            CapstoneStudentPlot::SLOT_PROGRAMMER => 'skill_coding',
            CapstoneStudentPlot::SLOT_UIUX => 'skill_uiux',
        ];

        $assignedCount = 0;
        $finalMaxGroup = $targetGroups;

        DB::transaction(function () use (
            $unplottedInterests,
            $existingPlots,
            $targetGroups,
            $skillMap,
            $periodId,
            $user,
            &$assignedCount,
            &$finalMaxGroup
        ) {
            $occupied = [];
            foreach ($existingPlots as $p) {
                $occupied["{$p->group_number}:{$p->role_slot}"] = true;
            }

            $remaining = $unplottedInterests->keyBy('student_id');

            $assign = function (int $groupNumber, string $slot, CapstoneRoleInterest $interest) use (
                &$occupied,
                &$remaining,
                &$assignedCount,
                &$finalMaxGroup,
                $periodId,
                $user
            ) {
                CapstoneStudentPlot::create([
                    'academic_period_id' => $periodId,
                    'group_number' => $groupNumber,
                    'role_slot' => $slot,
                    'student_id' => $interest->student_id,
                    'assigned_by' => $user->id,
                    'notes' => 'Auto-plot dari Minat Peran',
                ]);
                $occupied["{$groupNumber}:{$slot}"] = true;
                $remaining->forget($interest->student_id);
                $assignedCount++;
                if ($groupNumber > $finalMaxGroup) {
                    $finalMaxGroup = $groupNumber;
                }
            };

            // Pass 1: exact preference match
            foreach (CapstoneStudentPlot::CORE_SLOTS as $slot) {
                $skillCol = $skillMap[$slot];
                $candidates = $remaining
                    ->filter(fn (CapstoneRoleInterest $i) => $i->preferred_role === $slot)
                    ->sort(function (CapstoneRoleInterest $a, CapstoneRoleInterest $b) use ($skillCol) {
                        return ((int) $b->{$skillCol} <=> (int) $a->{$skillCol})
                            ?: ((int) $b->has_it_experience <=> (int) $a->has_it_experience)
                            ?: ($a->id <=> $b->id);
                    })
                    ->values();

                $candidateIndex = 0;
                for ($g = 1; $g <= $targetGroups; $g++) {
                    if (isset($occupied["{$g}:{$slot}"])) {
                        continue;
                    }
                    if (! isset($candidates[$candidateIndex])) {
                        break;
                    }
                    $assign($g, $slot, $candidates[$candidateIndex]);
                    $candidateIndex++;
                }
            }

            // Pass 2: best-fit fill for remaining empty core slots
            for ($g = 1; $g <= $targetGroups; $g++) {
                foreach (CapstoneStudentPlot::CORE_SLOTS as $slot) {
                    if ($remaining->isEmpty()) {
                        break 2;
                    }
                    if (isset($occupied["{$g}:{$slot}"])) {
                        continue;
                    }
                    $skillCol = $skillMap[$slot];
                    $best = $remaining->sort(function (CapstoneRoleInterest $a, CapstoneRoleInterest $b) use ($skillCol) {
                        return ((int) $b->{$skillCol} <=> (int) $a->{$skillCol})
                            ?: ((int) $b->has_it_experience <=> (int) $a->has_it_experience)
                            ?: ($a->id <=> $b->id);
                    })->first();

                    if ($best) {
                        $assign($g, $slot, $best);
                    }
                }
            }

            // Pass 3: overflow into 5th (additional) row
            for ($g = 1; $g <= $targetGroups; $g++) {
                if ($remaining->isEmpty()) {
                    break;
                }
                if (isset($occupied["{$g}:" . CapstoneStudentPlot::SLOT_ADDITIONAL])) {
                    continue;
                }
                $next = $remaining->sortBy('id')->first();
                if ($next) {
                    $assign($g, CapstoneStudentPlot::SLOT_ADDITIONAL, $next);
                }
            }

            // Still remaining beyond 5 members per target group: create new groups
            $newGroup = $finalMaxGroup + 1;
            while ($remaining->isNotEmpty()) {
                $placed = false;
                $first = $remaining->sortBy('id')->first();
                $preferredSlot = in_array($first->preferred_role, CapstoneStudentPlot::CORE_SLOTS, true)
                    ? $first->preferred_role
                    : CapstoneStudentPlot::SLOT_PROGRAMMER;

                if (! isset($occupied["{$newGroup}:{$preferredSlot}"])) {
                    $assign($newGroup, $preferredSlot, $first);
                    $placed = true;
                } else {
                    foreach (array_keys(CapstoneStudentPlot::ROLE_SLOTS) as $slot) {
                        if (! isset($occupied["{$newGroup}:{$slot}"])) {
                            $assign($newGroup, $slot, $first);
                            $placed = true;
                            break;
                        }
                    }
                }

                if (! $placed) {
                    $newGroup++;
                }
            }
        });

        return redirect()
            ->route('capstone.student-plots.index', array_filter([
                'period_id' => $periodId,
                'groups' => max(5, $finalMaxGroup),
            ], fn ($v) => $v !== null))
            ->with('success', "Berhasil melakukan auto-plot untuk {$assignedCount} mahasiswa ke dalam {$finalMaxGroup} kelompok berdasarkan minat peran dan skor keahlian.");
    }

    public function resetStudentPlots(Request $request)
    {
        $this->ensureManager();

        $periodParam = $request->input('academic_period_id');
        $periodId = ($periodParam !== null && $periodParam !== '')
            ? (int) $periodParam
            : AcademicPeriod::activeFor('capstone')?->id;

        $deleted = CapstoneStudentPlot::query()
            ->when($periodId !== null, fn ($q) => $q->where('academic_period_id', $periodId), fn ($q) => $q->whereNull('academic_period_id'))
            ->delete();

        return redirect()
            ->route('capstone.student-plots.index', array_filter(['period_id' => $periodId], fn ($v) => $v !== null))
            ->with('success', "Seluruh plot mahasiswa ({$deleted} data) pada periode ini telah direset.");
    }

    public function exportStudentPlots(Request $request)
    {
        $this->ensureManager();

        $periodParam = $request->input('period_id');
        $periodId = ($periodParam !== null && $periodParam !== '')
            ? (int) $periodParam
            : AcademicPeriod::activeFor('capstone')?->id;

        $plots = CapstoneStudentPlot::query()
            ->with(['student:id,name,identifier'])
            ->when($periodId !== null, fn ($q) => $q->where('academic_period_id', $periodId), fn ($q) => $q->whereNull('academic_period_id'))
            ->orderBy('group_number')
            ->get();

        $matrix = [];
        foreach ($plots as $plot) {
            $matrix[$plot->group_number][$plot->role_slot] = $plot->student?->name ?? '';
        }

        $maxGroup = max(5, (int) ($plots->max('group_number') ?? 0), min(30, (int) $request->input('groups', 5)));
        $filename = 'plot-mahasiswa-capstone-' . now()->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($matrix, $maxGroup) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM for Microsoft Excel compatibility
            fwrite($handle, "\xEF\xBB\xBF");

            $header = ['Peran'];
            for ($g = 1; $g <= $maxGroup; $g++) {
                $header[] = "Kelompok {$g}";
            }
            fputcsv($handle, $header);

            foreach (CapstoneStudentPlot::ROLE_SLOTS as $slotKey => $slotLabel) {
                $row = [$slotKey === CapstoneStudentPlot::SLOT_ADDITIONAL ? '' : $slotLabel];
                for ($g = 1; $g <= $maxGroup; $g++) {
                    $row[] = $matrix[$g][$slotKey] ?? '';
                }
                fputcsv($handle, $row);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function groupsIndex(Request $request)
    {
        $user = $this->ensureModuleAccess();
        $request->session()->put('active_module', 'capstone');

        $isManager = $this->isManager($user);
        $isMahasiswa = $user->role === 'mahasiswa';
        $periods = AcademicPeriod::orderByDesc('start_date')->orderByDesc('id')->get();
        $activePeriod = AcademicPeriod::activeFor('capstone');

        $periodParam = $request->query('period_id');
        if ($periodParam !== null && $periodParam !== '') {
            $selectedPeriodId = (int) $periodParam;
        } else {
            $selectedPeriodId = $activePeriod?->id ?? $periods->first()?->id;
        }
        $selectedPeriod = $selectedPeriodId ? $periods->firstWhere('id', $selectedPeriodId) : $activePeriod;

        $allPlots = CapstoneStudentPlot::query()
            ->with(['student:id,name,identifier,email,phone_number'])
            ->when(
                $selectedPeriodId !== null,
                fn ($q) => $q->where('academic_period_id', $selectedPeriodId),
                fn ($q) => $q->whereNull('academic_period_id')
            )
            ->orderBy('group_number')
            ->orderBy('id')
            ->get();

        $interestsQuery = CapstoneRoleInterest::query()
            ->when(
                $selectedPeriodId !== null,
                fn ($q) => $q->where('academic_period_id', $selectedPeriodId),
                fn ($q) => $q->orderByDesc('submitted_at')->orderByDesc('id')
            );

        $interestsByStudent = $selectedPeriodId !== null
            ? $interestsQuery->get()->keyBy('student_id')
            : $interestsQuery->get()->unique('student_id')->keyBy('student_id');

        $roleSlots = CapstoneStudentPlot::ROLE_SLOTS;
        $slotOrder = array_flip(array_keys($roleSlots));

        $sortPlots = fn ($collection) => $collection
            ->sortBy(fn (CapstoneStudentPlot $p) => [$slotOrder[$p->role_slot] ?? 99, $p->id])
            ->values();

        $myPlot = $isMahasiswa ? $allPlots->firstWhere('student_id', $user->id) : null;
        $myGroupPlots = $myPlot
            ? $sortPlots($allPlots->where('group_number', $myPlot->group_number))
            : collect();
        $hasFilledInterest = $isMahasiswa && $interestsByStudent->has($user->id);

        $search = trim((string) $request->query('search', ''));
        $searchLower = mb_strtolower($search);

        $groups = $allPlots
            ->groupBy('group_number')
            ->map($sortPlots)
            ->sortKeys();

        if ($isMahasiswa) {
            $groups = $myPlot
                ? collect([$myPlot->group_number => $myGroupPlots])
                : collect();
        } elseif ($searchLower !== '') {
            $groups = $groups->filter(function ($groupPlots, $groupNumber) use ($searchLower) {
                if (str_contains("kelompok {$groupNumber}", $searchLower) || (string) $groupNumber === $searchLower) {
                    return true;
                }

                return $groupPlots->contains(function (CapstoneStudentPlot $plot) use ($searchLower) {
                    $name = mb_strtolower((string) ($plot->student?->name ?? ''));
                    $npm = mb_strtolower((string) ($plot->student?->identifier ?? ''));

                    return str_contains($name, $searchLower) || str_contains($npm, $searchLower);
                });
            });
        }

        $matrix = [];
        foreach ($groups as $groupNumber => $groupPlots) {
            foreach ($groupPlots as $plot) {
                $matrix[$groupNumber][$plot->role_slot] = $plot;
            }
        }

        $projectsByGroup = CapstoneProject::query()
            ->with(['supervisor:id,name', 'reviewer:id,name', 'validations.validator:id,name,identifier'])
            ->when(
                $selectedPeriodId !== null,
                fn ($q) => $q->where('academic_period_id', $selectedPeriodId),
                fn ($q) => $q->whereNull('academic_period_id')
            )
            ->whereNotNull('group_number')
            ->get()
            ->keyBy('group_number');

        $canValidateProject = $isManager || ($user->role === 'dosen' && $user->isCapstoneEligible());
        $plottedLecturers = $this->activePlottedLecturers();

        $myGroupProject = null;
        $pmPlot = null;
        $canManageGroupProject = false;
        $canEditGroupProject = false;

        if ($isMahasiswa) {
            if ($myPlot) {
                $myGroupProject = $projectsByGroup->get($myPlot->group_number);
                $pmPlot = $myGroupPlots->firstWhere('role_slot', CapstoneStudentPlot::SLOT_PROJECT_MANAGER);
                $hasPmInGroup = $pmPlot !== null;
                $isGroupPm = $myPlot->role_slot === CapstoneStudentPlot::SLOT_PROJECT_MANAGER;
                $canManageGroupProject = $isGroupPm || ! $hasPmInGroup;
            }

            if (! $myGroupProject) {
                $myGroupProject = CapstoneProject::query()
                    ->with(['supervisor:id,name', 'reviewer:id,name', 'validations.validator:id,name,identifier'])
                    ->when(
                        $selectedPeriodId !== null,
                        fn ($q) => $q->where('academic_period_id', $selectedPeriodId),
                        fn ($q) => $q->whereNull('academic_period_id')
                    )
                    ->whereHas('members', fn ($q) => $q->where('student_id', $user->id))
                    ->latest('id')
                    ->first();
            }

            $isProjectEditable = ! $myGroupProject
                || in_array($myGroupProject->status, [CapstoneProject::STATUS_PENDING, CapstoneProject::STATUS_REVISION], true);
            $canEditGroupProject = $canManageGroupProject && $isProjectEditable;
        }

        $techPresets = CapstoneProject::TECH_PRESETS;
        $categories = CapstoneProject::CATEGORIES;

        $stats = [
            'total_groups' => $allPlots->pluck('group_number')->unique()->count(),
            'total_students' => $allPlots->count(),
            'my_group_number' => $myPlot?->group_number,
        ];

        return view('capstone.groups', compact(
            'user',
            'isManager',
            'isMahasiswa',
            'periods',
            'activePeriod',
            'selectedPeriod',
            'selectedPeriodId',
            'groups',
            'matrix',
            'roleSlots',
            'interestsByStudent',
            'myPlot',
            'myGroupPlots',
            'hasFilledInterest',
            'search',
            'stats',
            'projectsByGroup',
            'canValidateProject',
            'plottedLecturers',
            'myGroupProject',
            'pmPlot',
            'canManageGroupProject',
            'canEditGroupProject',
            'techPresets',
            'categories'
        ));
    }

    public function saveGroupProject(Request $request)
    {
        $user = $this->ensureModuleAccess();
        if ($user->role !== 'mahasiswa') {
            abort(403, 'Hanya mahasiswa anggota kelompok yang dapat mengajukan project tim.');
        }

        $periodParam = $request->input('academic_period_id');
        $periodId = ($periodParam !== null && $periodParam !== '')
            ? (int) $periodParam
            : AcademicPeriod::activeFor('capstone')?->id;

        $scopePeriod = fn ($query) => $query->when(
            $periodId !== null,
            fn ($q) => $q->where('academic_period_id', $periodId),
            fn ($q) => $q->whereNull('academic_period_id')
        );

        $myPlot = $scopePeriod(CapstoneStudentPlot::query())
            ->where('student_id', $user->id)
            ->first();

        if (! $myPlot) {
            abort(403, 'Anda belum diplot ke kelompok Capstone pada periode ini.');
        }

        $groupPlots = $scopePeriod(CapstoneStudentPlot::query())
            ->where('group_number', $myPlot->group_number)
            ->get();

        $hasPmInGroup = $groupPlots->contains('role_slot', CapstoneStudentPlot::SLOT_PROJECT_MANAGER);
        if ($hasPmInGroup && $myPlot->role_slot !== CapstoneStudentPlot::SLOT_PROJECT_MANAGER) {
            abort(403, 'Hanya Project Manager kelompok yang dapat mengisi atau mengubah data project tim.');
        }

        $project = $scopePeriod(CapstoneProject::query())
            ->where('group_number', $myPlot->group_number)
            ->first();

        if (! $project) {
            $project = $scopePeriod(CapstoneProject::query())
                ->whereHas('members', fn ($q) => $q->where('student_id', $user->id))
                ->latest('id')
                ->first();
        }

        if ($project && ! in_array($project->status, [CapstoneProject::STATUS_PENDING, CapstoneProject::STATUS_REVISION], true)) {
            abort(403, 'Data project sudah disetujui dan terkunci.');
        }

        $validated = $request->validate([
            'academic_period_id' => ['nullable', 'exists:academic_periods,id'],
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', Rule::in(CapstoneProject::CATEGORIES)],
            'description' => ['nullable', 'string', 'max:5000'],
            'tech_languages' => ['required', 'string', 'max:255'],
            'tech_frameworks' => ['required', 'string', 'max:255'],
            'tech_databases' => ['required', 'string', 'max:255'],
            'tech_tools' => ['nullable', 'string', 'max:255'],
            'repo_url' => ['nullable', 'url', 'max:255'],
            'prototype_url' => ['nullable', 'url', 'max:255'],
        ], [
            'title.required' => 'Nama / judul project wajib diisi.',
            'category.required' => 'Kategori / platform project wajib dipilih.',
            'tech_languages.required' => 'Bahasa pemrograman wajib diisi.',
            'tech_frameworks.required' => 'Framework / library wajib diisi.',
            'tech_databases.required' => 'Database wajib diisi.',
            'repo_url.url' => 'Format link repository tidak valid (awali dengan https://).',
            'prototype_url.url' => 'Format link prototype / Figma tidak valid (awali dengan https://).',
        ]);

        $wasCreated = false;

        DB::transaction(function () use ($project, $validated, $periodId, $myPlot, $groupPlots, $hasPmInGroup, $user, &$wasCreated) {
            $payload = [
                'academic_period_id' => $periodId,
                'group_number' => $myPlot->group_number,
                'team_name' => "Kelompok {$myPlot->group_number}",
                'title' => trim($validated['title']),
                'category' => $validated['category'],
                'description' => isset($validated['description']) && trim($validated['description']) !== '' ? trim($validated['description']) : null,
                'tech_languages' => trim($validated['tech_languages']),
                'tech_frameworks' => trim($validated['tech_frameworks']),
                'tech_databases' => trim($validated['tech_databases']),
                'tech_tools' => isset($validated['tech_tools']) && trim($validated['tech_tools']) !== '' ? trim($validated['tech_tools']) : null,
                'repo_url' => isset($validated['repo_url']) && trim($validated['repo_url']) !== '' ? trim($validated['repo_url']) : null,
                'prototype_url' => isset($validated['prototype_url']) && trim($validated['prototype_url']) !== '' ? trim($validated['prototype_url']) : null,
                'is_legacy' => false,
            ];

            if ($project) {
                if ($project->status === CapstoneProject::STATUS_REVISION) {
                    $payload['status'] = CapstoneProject::STATUS_PENDING;
                    // Clear revision decisions so requesting lecturer(s) re-validate while preserving already-approved lecturers
                    CapstoneProjectValidation::where('capstone_project_id', $project->id)
                        ->where('decision', CapstoneProjectValidation::DECISION_REVISION)
                        ->delete();
                }
                $project->update($payload);
            } else {
                $payload['status'] = CapstoneProject::STATUS_PENDING;
                $payload['created_by'] = $user->id;
                $project = CapstoneProject::create($payload);
                $wasCreated = true;
            }

            // Sync capstone_members from plotted group members (PM = leader, else current submitter = leader)
            $memberIds = $groupPlots->pluck('student_id')->all();
            CapstoneMember::where('capstone_project_id', $project->id)
                ->whereNotIn('student_id', $memberIds)
                ->delete();

            foreach ($groupPlots as $gp) {
                $isLeader = $hasPmInGroup
                    ? ($gp->role_slot === CapstoneStudentPlot::SLOT_PROJECT_MANAGER)
                    : ((int) $gp->student_id === (int) $user->id);

                CapstoneMember::updateOrCreate(
                    [
                        'capstone_project_id' => $project->id,
                        'student_id' => $gp->student_id,
                    ],
                    [
                        'member_role' => $isLeader ? CapstoneMember::ROLE_LEADER : CapstoneMember::ROLE_MEMBER,
                    ]
                );
            }
        });

        $msg = $wasCreated
            ? "Data project dan environment tech stack Kelompok {$myPlot->group_number} berhasil disimpan dan menunggu verifikasi."
            : "Perubahan project dan environment tech stack Kelompok {$myPlot->group_number} berhasil diperbarui.";

        return redirect()
            ->route('capstone.groups.index', array_filter(['period_id' => $periodId], fn ($v) => $v !== null))
            ->with('success', $msg);
    }

    public function attendanceIndex(Request $request)
    {
        $user = $this->ensureModuleAccess();
        $request->session()->put('active_module', 'capstone');

        $isManager = $this->isManager($user);
        $isMahasiswa = $user->role === 'mahasiswa';
        $canManageAttendance = $this->canManageAttendance($user);

        $periods = AcademicPeriod::orderByDesc('start_date')->orderByDesc('id')->get();
        $activePeriod = AcademicPeriod::activeFor('capstone');
        $periodParam = $request->query('period_id');
        if ($periodParam !== null && $periodParam !== '') {
            $selectedPeriodId = (int) $periodParam;
        } else {
            $selectedPeriodId = $activePeriod?->id ?? $periods->first()?->id;
        }
        $selectedPeriod = $selectedPeriodId ? $periods->firstWhere('id', $selectedPeriodId) : $activePeriod;

        $scopePeriod = fn ($query) => $query->when(
            $selectedPeriodId !== null,
            fn ($q) => $q->where('academic_period_id', $selectedPeriodId),
            fn ($q) => $q->whereNull('academic_period_id')
        );

        $sessions = $scopePeriod(CapstoneAttendanceSession::query())
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $sessionIds = $sessions->pluck('id')->all();

        $allAttendances = empty($sessionIds)
            ? collect()
            : CapstoneAttendance::query()
                ->with(['validator:id,name'])
                ->whereIn('capstone_attendance_session_id', $sessionIds)
                ->get();

        $statuses = CapstoneAttendance::STATUSES;
        $studentStatuses = CapstoneAttendance::STUDENT_STATUSES;

        if ($isMahasiswa) {
            $myPlot = $scopePeriod(CapstoneStudentPlot::query())
                ->where('student_id', $user->id)
                ->first();

            $myGroupProject = $myPlot
                ? $scopePeriod(CapstoneProject::query())->where('group_number', $myPlot->group_number)->first()
                : null;

            $myAttendances = $allAttendances
                ->where('student_id', $user->id)
                ->keyBy('capstone_attendance_session_id');

            $totalSessions = $sessions->count();
            $hadirApproved = $myAttendances
                ->where('status', CapstoneAttendance::STATUS_HADIR)
                ->where('validation_status', CapstoneAttendance::VAL_APPROVED)
                ->count();
            $pendingCount = $myAttendances
                ->where('validation_status', CapstoneAttendance::VAL_PENDING)
                ->count();

            $studentStats = [
                'total_sessions' => $totalSessions,
                'hadir_approved' => $hadirApproved,
                'pending_count' => $pendingCount,
                'percentage' => $totalSessions > 0 ? (int) round(($hadirApproved / $totalSessions) * 100) : 0,
            ];

            $mySessionLogs = ($myGroupProject && ! empty($sessionIds))
                ? CapstoneMentoringLog::query()
                    ->with(['submitter:id,name', 'reviewer:id,name'])
                    ->where('capstone_project_id', $myGroupProject->id)
                    ->whereIn('capstone_attendance_session_id', $sessionIds)
                    ->orderByDesc('id')
                    ->get()
                    ->groupBy('capstone_attendance_session_id')
                : collect();

            return view('capstone.attendance', compact(
                'user',
                'isManager',
                'isMahasiswa',
                'canManageAttendance',
                'periods',
                'selectedPeriod',
                'selectedPeriodId',
                'sessions',
                'myPlot',
                'myGroupProject',
                'myAttendances',
                'mySessionLogs',
                'studentStats',
                'statuses',
                'studentStatuses'
            ));
        }

        // Dosen / Kaprodi / Admin Matrix View
        $allPlots = $scopePeriod(CapstoneStudentPlot::query())
            ->with(['student:id,name,identifier'])
            ->orderBy('group_number')
            ->orderBy('id')
            ->get();

        $projectsByGroup = $scopePeriod(CapstoneProject::query())
            ->whereNotNull('group_number')
            ->get()
            ->keyBy('group_number');

        $slotOrder = array_flip(array_keys(CapstoneStudentPlot::ROLE_SLOTS));
        $availableGroups = $allPlots->pluck('group_number')->unique()->sort()->values();

        $groupFilter = trim((string) $request->query('group', ''));
        $search = trim((string) $request->query('search', ''));
        $searchLower = mb_strtolower($search);

        $groups = $allPlots
            ->groupBy('group_number')
            ->map(fn ($collection) => $collection
                ->sortBy(fn (CapstoneStudentPlot $p) => [$slotOrder[$p->role_slot] ?? 99, $p->id])
                ->values())
            ->sortKeys();

        if ($groupFilter !== '') {
            $groups = $groups->only([(int) $groupFilter]);
        }

        if ($searchLower !== '') {
            $groups = $groups->map(function ($groupPlots, $groupNumber) use ($searchLower, $projectsByGroup) {
                $projTitle = mb_strtolower((string) ($projectsByGroup->get($groupNumber)?->title ?? ''));
                if ($projTitle !== '' && str_contains($projTitle, $searchLower)) {
                    return $groupPlots;
                }

                return $groupPlots->filter(function (CapstoneStudentPlot $p) use ($searchLower) {
                    $name = mb_strtolower((string) ($p->student?->name ?? ''));
                    $npm = mb_strtolower((string) ($p->student?->identifier ?? ''));

                    return str_contains($name, $searchLower) || str_contains($npm, $searchLower);
                })->values();
            })->filter(fn ($groupPlots) => $groupPlots->isNotEmpty());
        }

        $attendanceMap = [];
        $pendingBySession = [];
        foreach ($allAttendances as $att) {
            $attendanceMap[$att->student_id][$att->capstone_attendance_session_id] = $att;
            if ($att->validation_status === CapstoneAttendance::VAL_PENDING) {
                $pendingBySession[$att->capstone_attendance_session_id] = ($pendingBySession[$att->capstone_attendance_session_id] ?? 0) + 1;
            }
        }

        $stats = [
            'total_sessions' => $sessions->count(),
            'total_students' => $allPlots->count(),
            'pending_validations' => $allAttendances->where('validation_status', CapstoneAttendance::VAL_PENDING)->count(),
            'open_sessions' => $sessions->where('is_open', true)->count(),
        ];

        $projectIds = $projectsByGroup->pluck('id')->all();
        $logsByGroup = collect();
        if (! empty($projectIds)) {
            $projectGroupMap = $projectsByGroup->pluck('group_number', 'id');
            $logsByGroup = CapstoneMentoringLog::query()
                ->with(['attendanceSession:id,title', 'submitter:id,name', 'reviewer:id,name'])
                ->whereIn('capstone_project_id', $projectIds)
                ->orderByDesc('session_date')
                ->orderByDesc('id')
                ->get()
                ->groupBy(fn (CapstoneMentoringLog $l) => $projectGroupMap->get($l->capstone_project_id));
        }

        return view('capstone.attendance', compact(
            'user',
            'isManager',
            'isMahasiswa',
            'canManageAttendance',
            'periods',
            'selectedPeriod',
            'selectedPeriodId',
            'sessions',
            'groups',
            'availableGroups',
            'projectsByGroup',
            'logsByGroup',
            'attendanceMap',
            'pendingBySession',
            'groupFilter',
            'search',
            'stats',
            'statuses',
            'studentStatuses'
        ));
    }

    public function storeAttendanceSession(Request $request)
    {
        $user = $this->ensureModuleAccess();
        if (! $this->canManageAttendance($user)) {
            abort(403, 'Hanya Dosen Capstone terplot atau Kaprodi/Admin yang dapat menambahkan pertemuan.');
        }

        $validated = $request->validate([
            'academic_period_id' => ['nullable', 'exists:academic_periods,id'],
            'title' => ['required', 'string', 'max:120'],
            'session_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
            'is_open' => ['nullable', 'boolean'],
        ], [
            'title.required' => 'Nama pertemuan wajib diisi (mis. Bimbingan ke-1 atau UTS).',
        ]);

        $periodId = ! empty($validated['academic_period_id'])
            ? (int) $validated['academic_period_id']
            : AcademicPeriod::activeFor('capstone')?->id;

        $nextSort = (int) CapstoneAttendanceSession::query()
            ->when($periodId !== null, fn ($q) => $q->where('academic_period_id', $periodId), fn ($q) => $q->whereNull('academic_period_id'))
            ->max('sort_order') + 1;

        CapstoneAttendanceSession::create([
            'academic_period_id' => $periodId,
            'title' => trim($validated['title']),
            'session_date' => $validated['session_date'] ?? null,
            'sort_order' => $nextSort,
            'is_open' => $request->has('is_open') ? $request->boolean('is_open') : true,
            'notes' => isset($validated['notes']) && trim($validated['notes']) !== '' ? trim($validated['notes']) : null,
            'created_by' => $user->id,
        ]);

        return redirect()
            ->route('capstone.attendance.index', array_filter(['period_id' => $periodId], fn ($v) => $v !== null))
            ->with('success', "Pertemuan \"{$validated['title']}\" berhasil ditambahkan.");
    }

    public function toggleAttendanceSession(CapstoneAttendanceSession $session)
    {
        $user = $this->ensureModuleAccess();
        if (! $this->canManageAttendance($user)) {
            abort(403, 'Hanya Dosen Capstone terplot atau Kaprodi/Admin yang dapat mengubah status sesi.');
        }

        $session->update(['is_open' => ! $session->is_open]);
        $state = $session->is_open ? 'dibuka' : 'ditutup';

        return back()->with('success', "Sesi absensi \"{$session->title}\" telah {$state}.");
    }

    public function destroyAttendanceSession(CapstoneAttendanceSession $session)
    {
        $user = $this->ensureModuleAccess();
        if (! $this->canManageAttendance($user)) {
            abort(403, 'Hanya Dosen Capstone terplot atau Kaprodi/Admin yang dapat menghapus pertemuan.');
        }

        $title = $session->title;
        $session->delete();

        return back()->with('success', "Pertemuan \"{$title}\" beserta data kehadirannya berhasil dihapus.");
    }

    public function studentCheckInAttendance(Request $request, CapstoneAttendanceSession $session)
    {
        $user = $this->ensureModuleAccess();
        if ($user->role !== 'mahasiswa') {
            abort(403, 'Fitur absen mandiri hanya untuk mahasiswa.');
        }

        $isPlotted = CapstoneStudentPlot::query()
            ->when(
                $session->academic_period_id !== null,
                fn ($q) => $q->where('academic_period_id', $session->academic_period_id),
                fn ($q) => $q->whereNull('academic_period_id')
            )
            ->where('student_id', $user->id)
            ->exists();

        if (! $isPlotted) {
            abort(403, 'Anda belum diplot ke kelompok Capstone pada periode ini.');
        }

        if (! $session->is_open) {
            return back()->withErrors(['status' => "Sesi absensi \"{$session->title}\" sudah ditutup oleh dosen."]);
        }

        $existing = CapstoneAttendance::where('capstone_attendance_session_id', $session->id)
            ->where('student_id', $user->id)
            ->first();

        if ($existing && $existing->validation_status === CapstoneAttendance::VAL_APPROVED) {
            return back()->withErrors(['status' => "Kehadiran Anda pada \"{$session->title}\" sudah divalidasi dosen dan tidak dapat diubah."]);
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(CapstoneAttendance::STUDENT_STATUSES))],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'status.required' => 'Pilih status kehadiran (Hadir, Izin, atau Sakit).',
            'status.in' => 'Mahasiswa hanya dapat memilih status Hadir, Izin, atau Sakit.',
        ]);

        CapstoneAttendance::updateOrCreate(
            [
                'capstone_attendance_session_id' => $session->id,
                'student_id' => $user->id,
            ],
            [
                'status' => $validated['status'],
                'notes' => isset($validated['notes']) && trim($validated['notes']) !== '' ? trim($validated['notes']) : null,
                'validation_status' => CapstoneAttendance::VAL_PENDING,
                'submitted_at' => now(),
                'validated_by' => null,
                'validated_at' => null,
            ]
        );

        $label = CapstoneAttendance::STATUSES[$validated['status']] ?? $validated['status'];

        return back()->with('success', "Kehadiran \"{$label}\" untuk {$session->title} berhasil dikirim dan menunggu validasi dosen.");
    }

    public function upsertAttendanceRecord(Request $request)
    {
        $user = $this->ensureModuleAccess();
        if (! $this->canManageAttendance($user)) {
            abort(403, 'Hanya Dosen Capstone terplot atau Kaprodi/Admin yang dapat memvalidasi atau mengubah kehadiran.');
        }

        $validated = $request->validate([
            'session_id' => ['required', 'exists:capstone_attendance_sessions,id'],
            'student_id' => [
                'required',
                Rule::exists('users', 'id')->where(fn ($q) => $q->where('role', 'mahasiswa')),
            ],
            'status' => ['required', Rule::in(array_keys(CapstoneAttendance::STATUSES))],
            'validation_status' => ['nullable', Rule::in([CapstoneAttendance::VAL_APPROVED, CapstoneAttendance::VAL_REJECTED])],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $valStatus = $validated['validation_status'] ?? CapstoneAttendance::VAL_APPROVED;

        $existing = CapstoneAttendance::where('capstone_attendance_session_id', (int) $validated['session_id'])
            ->where('student_id', (int) $validated['student_id'])
            ->first();

        CapstoneAttendance::updateOrCreate(
            [
                'capstone_attendance_session_id' => (int) $validated['session_id'],
                'student_id' => (int) $validated['student_id'],
            ],
            [
                'status' => $validated['status'],
                'notes' => isset($validated['notes']) && trim($validated['notes']) !== '' ? trim($validated['notes']) : ($existing?->notes),
                'validation_status' => $valStatus,
                'submitted_at' => $existing?->submitted_at ?? now(),
                'validated_by' => $user->id,
                'validated_at' => now(),
            ]
        );

        return back()->with('success', 'Data kehadiran mahasiswa berhasil disimpan dan divalidasi.');
    }

    public function approveAllSessionAttendance(CapstoneAttendanceSession $session)
    {
        $user = $this->ensureModuleAccess();
        if (! $this->canManageAttendance($user)) {
            abort(403, 'Hanya Dosen Capstone terplot atau Kaprodi/Admin yang dapat memvalidasi kehadiran.');
        }

        $updated = CapstoneAttendance::where('capstone_attendance_session_id', $session->id)
            ->where('validation_status', CapstoneAttendance::VAL_PENDING)
            ->update([
                'validation_status' => CapstoneAttendance::VAL_APPROVED,
                'validated_by' => $user->id,
                'validated_at' => now(),
            ]);

        return back()->with('success', "Berhasil memvalidasi {$updated} kehadiran pada \"{$session->title}\".");
    }

    public function exportAttendance(Request $request)
    {
        $user = $this->ensureModuleAccess();
        if (! $this->canManageAttendance($user)) {
            abort(403, 'Hanya Dosen Capstone terplot atau Kaprodi/Admin yang dapat mengekspor rekap kehadiran.');
        }

        $periodParam = $request->query('period_id');
        $selectedPeriodId = ($periodParam !== null && $periodParam !== '')
            ? (int) $periodParam
            : AcademicPeriod::activeFor('capstone')?->id;

        $scopePeriod = fn ($query) => $query->when(
            $selectedPeriodId !== null,
            fn ($q) => $q->where('academic_period_id', $selectedPeriodId),
            fn ($q) => $q->whereNull('academic_period_id')
        );

        $sessions = $scopePeriod(CapstoneAttendanceSession::query())
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $allPlots = $scopePeriod(CapstoneStudentPlot::query())
            ->with(['student:id,name,identifier'])
            ->orderBy('group_number')
            ->orderBy('id')
            ->get();

        $projectsByGroup = $scopePeriod(CapstoneProject::query())
            ->whereNotNull('group_number')
            ->get()
            ->keyBy('group_number');

        $slotOrder = array_flip(array_keys(CapstoneStudentPlot::ROLE_SLOTS));
        $sortedPlots = $allPlots->sortBy(fn (CapstoneStudentPlot $p) => [
            $p->group_number,
            $slotOrder[$p->role_slot] ?? 99,
            $p->id,
        ])->values();

        $attendanceMap = [];
        $sessionIds = $sessions->pluck('id')->all();
        if (! empty($sessionIds)) {
            foreach (CapstoneAttendance::whereIn('capstone_attendance_session_id', $sessionIds)->get() as $att) {
                $attendanceMap[$att->student_id][$att->capstone_attendance_session_id] = $att;
            }
        }

        $filename = 'kehadiran-bimbingan-capstone-' . now()->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($sessions, $sortedPlots, $projectsByGroup, $attendanceMap) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            $header = ['Kelompok', 'Nama', 'NPM', 'Nama Project', 'Role', 'Environment'];
            foreach ($sessions as $s) {
                $header[] = $s->title;
            }
            $header[] = 'Total Hadir';
            $header[] = 'Persentase';
            fputcsv($handle, $header);

            $totalSessions = $sessions->count();
            foreach ($sortedPlots as $plot) {
                $proj = $projectsByGroup->get($plot->group_number);
                $env = $proj?->has_tech_stack
                    ? collect([$proj->tech_languages, $proj->tech_frameworks, $proj->tech_databases])->filter()->implode(' + ')
                    : '-';

                $row = [
                    $plot->group_number,
                    $plot->student?->name ?? '-',
                    $plot->student?->identifier ?? '-',
                    $proj?->title ?? '-',
                    $plot->role_slot_label,
                    $env,
                ];

                $hadirCount = 0;
                foreach ($sessions as $s) {
                    $att = $attendanceMap[$plot->student_id][$s->id] ?? null;
                    if (! $att) {
                        $row[] = '-';
                    } else {
                        $cell = $att->status_label;
                        if ($att->validation_status === CapstoneAttendance::VAL_PENDING) {
                            $cell .= ' (Pending)';
                        } elseif ($att->validation_status === CapstoneAttendance::VAL_REJECTED) {
                            $cell .= ' (Ditolak)';
                        }
                        if ($att->status === CapstoneAttendance::STATUS_HADIR && $att->validation_status === CapstoneAttendance::VAL_APPROVED) {
                            $hadirCount++;
                        }
                        $row[] = $cell;
                    }
                }

                $pct = $totalSessions > 0 ? (int) round(($hadirCount / $totalSessions) * 100) : 0;
                $row[] = "{$hadirCount}/{$totalSessions}";
                $row[] = "{$pct}%";
                fputcsv($handle, $row);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function canManageProjectMilestones(User $user, CapstoneProject $project): bool
    {
        if ($user->role !== 'mahasiswa') {
            return false;
        }

        $members = $project->relationLoaded('members') ? $project->members : $project->members()->get();
        if (! $members->contains(fn ($m) => (int) $m->student_id === (int) $user->id)) {
            return false;
        }

        $leader = $members->firstWhere('member_role', 'leader');
        if ($leader) {
            return (int) $leader->student_id === (int) $user->id;
        }

        if ($project->group_number !== null) {
            $pmPlot = CapstoneStudentPlot::query()
                ->where('group_number', $project->group_number)
                ->where('role_slot', CapstoneStudentPlot::SLOT_PROJECT_MANAGER)
                ->when(
                    $project->academic_period_id !== null,
                    fn ($q) => $q->where('academic_period_id', $project->academic_period_id),
                    fn ($q) => $q->whereNull('academic_period_id')
                )
                ->first();

            if ($pmPlot) {
                return (int) $pmPlot->student_id === (int) $user->id;
            }
        }

        return true;
    }

    private function normalizeMilestoneProgressAndStatus(int $progress, string $status): array
    {
        $progress = max(0, min(100, $progress));

        if ($status === CapstoneMilestone::STATUS_DONE) {
            $progress = 100;
        } elseif ($progress === 100 && $status !== CapstoneMilestone::STATUS_BLOCKED) {
            $status = CapstoneMilestone::STATUS_DONE;
        } elseif ($progress > 0 && $progress < 100 && $status === CapstoneMilestone::STATUS_TODO) {
            $status = CapstoneMilestone::STATUS_IN_PROGRESS;
        }

        return [$progress, $status];
    }

    public function milestonesIndex(Request $request)
    {
        $user = $this->ensureModuleAccess();
        $request->session()->put('active_module', 'capstone');

        $isManager = $this->isManager($user);
        $isDosen = $user->role === 'dosen';
        $isMahasiswa = $user->role === 'mahasiswa';

        $activePeriod = AcademicPeriod::activeFor('capstone');
        $periods = AcademicPeriod::orderByDesc('start_date')->orderByDesc('id')->get();
        $periodFilter = $request->has('period_id')
            ? trim((string) $request->query('period_id', ''))
            : '';
        $search = trim((string) $request->query('search', ''));
        $viewMode = in_array($request->query('view'), ['gantt', 'list'], true)
            ? (string) $request->query('view')
            : 'gantt';

        $projectsQuery = CapstoneProject::query()
            ->with([
                'academicPeriod:id,name',
                'supervisor:id,name',
                'members.student:id,name,identifier',
                'milestones.pic:id,name,identifier',
            ]);

        if ($isMahasiswa) {
            $projectsQuery->whereHas('members', fn ($q) => $q->where('student_id', $user->id));
        } else {
            if ($periodFilter !== '') {
                $projectsQuery->where('academic_period_id', (int) $periodFilter);
            } elseif (! $request->has('period_id') && $activePeriod) {
                $hasActiveProjects = (clone $projectsQuery)
                    ->where('academic_period_id', $activePeriod->id)
                    ->exists();
                if ($hasActiveProjects) {
                    $periodFilter = (string) $activePeriod->id;
                    $projectsQuery->where('academic_period_id', $activePeriod->id);
                }
            }

            if ($search !== '') {
                $projectsQuery->where(function ($q) use ($search) {
                    $q->where('team_name', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhereHas('members.student', fn ($m) => $m->where('name', 'like', "%{$search}%"));
                });
            }
        }

        $projects = $projectsQuery
            ->orderByRaw('CASE WHEN group_number IS NULL THEN 1 ELSE 0 END')
            ->orderBy('group_number')
            ->orderByDesc('id')
            ->get();

        $projectSummaries = $projects->map(function (CapstoneProject $proj) {
            $ms = $proj->milestones;
            $total = $ms->count();
            $done = $ms->where('status', CapstoneMilestone::STATUS_DONE)->count();
            $overdue = $ms->filter(fn (CapstoneMilestone $m) => $m->is_overdue)->count();
            $avg = $total > 0 ? (int) round((float) $ms->avg('progress')) : 0;

            return [
                'id' => $proj->id,
                'team_name' => $proj->team_name,
                'title' => $proj->title,
                'group_number' => $proj->group_number,
                'milestone_count' => $total,
                'done_count' => $done,
                'overdue_count' => $overdue,
                'avg_progress' => $avg,
            ];
        });

        $requestedProjectId = (int) $request->query('project_id', 0);
        $selectedProject = $requestedProjectId > 0
            ? $projects->firstWhere('id', $requestedProjectId)
            : null;
        if (! $selectedProject) {
            $selectedProject = $isMahasiswa ? $projects->sortByDesc('id')->first() : $projects->first();
        }

        $studentPlot = null;
        if ($isMahasiswa) {
            $studentPlot = CapstoneStudentPlot::query()
                ->where('student_id', $user->id)
                ->when(
                    $activePeriod,
                    fn ($q) => $q->where('academic_period_id', $activePeriod->id),
                    fn ($q) => $q->whereNull('academic_period_id')
                )
                ->first()
                ?? CapstoneStudentPlot::query()->where('student_id', $user->id)->latest('id')->first();
        }

        $canManage = false;
        $pmName = null;
        $memberRoleLabels = [];
        $milestones = collect();
        $milestoneGroups = [];
        $milestoneStats = [
            'total' => 0,
            'done' => 0,
            'in_progress' => 0,
            'overdue' => 0,
            'avg_progress' => 0,
        ];
        $gantt = [
            'weeks' => [],
            'month_groups' => [],
            'total_days' => 28,
            'today_percent' => null,
            'timeline_start' => null,
            'timeline_end' => null,
        ];

        if ($selectedProject) {
            $canManage = $this->canManageProjectMilestones($user, $selectedProject);
            $leader = $selectedProject->members->firstWhere('member_role', 'leader');
            $pmName = $leader?->student?->name;

            if ($selectedProject->group_number !== null) {
                $plots = CapstoneStudentPlot::query()
                    ->where('group_number', $selectedProject->group_number)
                    ->when(
                        $selectedProject->academic_period_id !== null,
                        fn ($q) => $q->where('academic_period_id', $selectedProject->academic_period_id),
                        fn ($q) => $q->whereNull('academic_period_id')
                    )
                    ->get();

                foreach ($plots as $p) {
                    $memberRoleLabels[(int) $p->student_id] = $p->role_slot_label;
                    if (! $pmName && $p->role_slot === CapstoneStudentPlot::SLOT_PROJECT_MANAGER) {
                        $pmMember = $selectedProject->members->firstWhere('student_id', $p->student_id);
                        $pmName = $pmMember?->student?->name;
                    }
                }
            }

            $milestones = $selectedProject->milestones;
            $total = $milestones->count();
            $done = $milestones->where('status', CapstoneMilestone::STATUS_DONE)->count();
            $inProgress = $milestones->where('status', CapstoneMilestone::STATUS_IN_PROGRESS)->count();
            $overdue = $milestones->filter(fn (CapstoneMilestone $m) => $m->is_overdue)->count();
            $avg = $total > 0 ? (int) round((float) $milestones->avg('progress')) : 0;

            $milestoneStats = [
                'total' => $total,
                'done' => $done,
                'in_progress' => $inProgress,
                'overdue' => $overdue,
                'avg_progress' => $avg,
            ];

            if ($milestones->isNotEmpty()) {
                $minDate = $milestones->min('start_date');
                $maxDate = $milestones->max('end_date');

                $timelineStart = $minDate->copy()->startOfWeek(\Carbon\Carbon::MONDAY)->startOfDay();
                $timelineEnd = $maxDate->copy()->endOfWeek(\Carbon\Carbon::SUNDAY)->startOfDay();

                if ($timelineStart->diffInDays($timelineEnd) + 1 < 28) {
                    $timelineEnd = $timelineStart->copy()->addWeeks(4)->subDay()->startOfDay();
                }

                $totalDays = max(1, (int) $timelineStart->diffInDays($timelineEnd) + 1);

                $today = now()->startOfDay();
                $weeks = [];
                $monthGroups = [];
                $cursor = $timelineStart->copy();
                $weekNum = 1;
                while ($cursor->lte($timelineEnd)) {
                    $weekEnd = $cursor->copy()->addDays(6);
                    if ($weekEnd->gt($timelineEnd)) {
                        $weekEnd = $timelineEnd->copy();
                    }
                    $startMonthShort = $cursor->copy()->locale('id')->translatedFormat('M');
                    $endMonthShort = $weekEnd->copy()->locale('id')->translatedFormat('M');
                    $rangeLabel = $cursor->month === $weekEnd->month
                        ? $cursor->format('j') . '–' . $weekEnd->format('j') . ' ' . $startMonthShort
                        : $cursor->format('j') . ' ' . $startMonthShort . ' – ' . $weekEnd->format('j') . ' ' . $endMonthShort;

                    $monthLabel = $cursor->copy()->locale('id')->translatedFormat('F Y');
                    $weeks[] = [
                        'code' => 'M' . $weekNum,
                        'start' => $cursor->toDateString(),
                        'end' => $weekEnd->toDateString(),
                        'range' => $rangeLabel,
                        'month' => $monthLabel,
                        'is_current' => $today->betweenIncluded($cursor, $weekEnd),
                    ];

                    if (empty($monthGroups) || $monthGroups[count($monthGroups) - 1]['label'] !== $monthLabel) {
                        $monthGroups[] = ['label' => $monthLabel, 'span' => 1];
                    } else {
                        $monthGroups[count($monthGroups) - 1]['span']++;
                    }

                    $cursor->addDays(7);
                    $weekNum++;
                }

                $todayPercent = null;
                if ($today->gte($timelineStart) && $today->lte($timelineEnd)) {
                    $todayPercent = round((($timelineStart->diffInDays($today) + 0.5) / $totalDays) * 100, 2);
                }

                foreach ($milestones as $m) {
                    $offsetDays = max(0, (int) $timelineStart->diffInDays($m->start_date->copy()->startOfDay(), false));
                    $durationDays = max(1, (int) $m->start_date->diffInDays($m->end_date) + 1);
                    $leftPct = ($offsetDays / $totalDays) * 100;
                    $widthPct = ($durationDays / $totalDays) * 100;

                    $m->bar_left_pct = round(max(0, min(99, $leftPct)), 2);
                    $m->bar_width_pct = round(max(1.2, min(100 - $m->bar_left_pct, $widthPct)), 2);
                }

                $gantt = [
                    'weeks' => $weeks,
                    'month_groups' => $monthGroups,
                    'total_days' => $totalDays,
                    'today_percent' => $todayPercent,
                    'timeline_start' => $timelineStart,
                    'timeline_end' => $timelineEnd,
                ];
            }

            foreach (CapstoneMilestone::allPhaseLabels() as $phaseKey => $phaseLabel) {
                $phaseItems = $milestones
                    ->where('phase', $phaseKey)
                    ->sortBy([
                        ['start_date', 'asc'],
                        ['sort_order', 'asc'],
                        ['id', 'asc'],
                    ])
                    ->values();

                if ($phaseItems->isNotEmpty()) {
                    $milestoneGroups[] = [
                        'key' => $phaseKey,
                        'label' => $phaseLabel,
                        'items' => $phaseItems,
                    ];
                }
            }
        }

        return view('capstone.milestones', compact(
            'user',
            'isManager',
            'isDosen',
            'isMahasiswa',
            'activePeriod',
            'periods',
            'periodFilter',
            'search',
            'viewMode',
            'projects',
            'projectSummaries',
            'selectedProject',
            'studentPlot',
            'canManage',
            'pmName',
            'memberRoleLabels',
            'milestones',
            'milestoneGroups',
            'milestoneStats',
            'gantt'
        ));
    }

    public function seedMilestoneTemplate(CapstoneProject $project)
    {
        $user = $this->ensureModuleAccess();
        if (! $this->canManageProjectMilestones($user, $project)) {
            abort(403, 'Hanya Project Manager kelompok yang dapat membuat template milestone.');
        }

        if ($project->milestones()->exists()) {
            return redirect()->route('capstone.milestones.index', ['project_id' => $project->id])
                ->with('info', 'Milestone proyek sudah tersedia. Silakan tambah atau ubah tugas sesuai kebutuhan.');
        }

        $members = $project->members()->get();
        $leaderId = $members->firstWhere('member_role', 'leader')?->student_id ?? $user->id;

        $slotToStudent = [];
        if ($project->group_number !== null) {
            $plots = CapstoneStudentPlot::query()
                ->where('group_number', $project->group_number)
                ->when(
                    $project->academic_period_id !== null,
                    fn ($q) => $q->where('academic_period_id', $project->academic_period_id),
                    fn ($q) => $q->whereNull('academic_period_id')
                )
                ->get();

            foreach ($plots as $plot) {
                if (! isset($slotToStudent[$plot->role_slot])) {
                    $slotToStudent[$plot->role_slot] = (int) $plot->student_id;
                }
            }
        }

        $pickPic = function (string $preferredSlot) use ($slotToStudent, $leaderId): int {
            return $slotToStudent[$preferredSlot] ?? (int) $leaderId;
        };

        $base = now()->startOfWeek(\Carbon\Carbon::MONDAY);

        $templates = [
            [
                'phase' => 'persiapan',
                'title' => 'Pembentukan Kelompok & Pemilihan Studi Kasus',
                'description' => 'Pembentukan kelompok, penentuan anggota, pemilihan studi kasus, identifikasi permasalahan, dan penentuan ide proyek.',
                'pic_student_id' => $pickPic(CapstoneStudentPlot::SLOT_PROJECT_MANAGER),
                'start_date' => $base->copy()->toDateString(),
                'end_date' => $base->copy()->addWeeks(1)->subDay()->toDateString(),
                'sort_order' => 1,
            ],
            [
                'phase' => 'analisis_perancangan',
                'title' => 'Analisis Kebutuhan, Proses Bisnis, Database & UI/UX',
                'description' => 'Analisis kebutuhan sistem, identifikasi kebutuhan pengguna, penyusunan kebutuhan fungsional dan nonfungsional, perancangan proses bisnis, desain database, serta perancangan antarmuka (UI/UX).',
                'pic_student_id' => $pickPic(CapstoneStudentPlot::SLOT_ANALYST),
                'start_date' => $base->copy()->addWeeks(1)->toDateString(),
                'end_date' => $base->copy()->addWeeks(5)->subDay()->toDateString(),
                'sort_order' => 2,
            ],
            [
                'phase' => 'implementasi_awal',
                'title' => 'Pengembangan Sistem Tahap Awal & Prototype',
                'description' => 'Pengembangan sistem tahap awal, pembuatan database, implementasi fitur utama, dan pengembangan prototype aplikasi.',
                'pic_student_id' => $pickPic(CapstoneStudentPlot::SLOT_PROGRAMMER),
                'start_date' => $base->copy()->addWeeks(5)->toDateString(),
                'end_date' => $base->copy()->addWeeks(7)->subDay()->toDateString(),
                'sort_order' => 3,
            ],
            [
                'phase' => 'uts',
                'title' => 'Presentasi Progres Proyek (Minimal 50%)',
                'description' => 'Presentasi progres proyek (minimal 50%), meliputi pemaparan permasalahan, analisis kebutuhan, desain sistem, prototype, dan demonstrasi hasil implementasi awal.',
                'pic_student_id' => $pickPic(CapstoneStudentPlot::SLOT_PROJECT_MANAGER),
                'start_date' => $base->copy()->addWeeks(7)->toDateString(),
                'end_date' => $base->copy()->addWeeks(8)->subDay()->toDateString(),
                'sort_order' => 4,
            ],
            [
                'phase' => 'pengembangan_lanjutan',
                'title' => 'Implementasi Menyeluruh, Integrasi & Perbaikan UTS',
                'description' => 'Implementasi fitur secara menyeluruh, integrasi modul, pengembangan antarmuka, serta perbaikan berdasarkan hasil evaluasi UTS.',
                'pic_student_id' => $pickPic(CapstoneStudentPlot::SLOT_PROGRAMMER),
                'start_date' => $base->copy()->addWeeks(8)->toDateString(),
                'end_date' => $base->copy()->addWeeks(13)->subDay()->toDateString(),
                'sort_order' => 5,
            ],
            [
                'phase' => 'pengujian_evaluasi',
                'title' => 'Pengujian Sistem, Evaluasi Kualitas & Bug Fixing',
                'description' => 'Pengujian fungsionalitas sistem, evaluasi kualitas aplikasi, perbaikan bug, validasi kebutuhan pengguna, serta persiapan dokumentasi dan materi presentasi.',
                'pic_student_id' => $pickPic(CapstoneStudentPlot::SLOT_UIUX),
                'start_date' => $base->copy()->addWeeks(13)->toDateString(),
                'end_date' => $base->copy()->addWeeks(14)->subDay()->toDateString(),
                'sort_order' => 6,
            ],
            [
                'phase' => 'uas',
                'title' => 'Presentasi Akhir, Demo Proyek 100% & Submit Jurnal',
                'description' => 'Presentasi akhir, demonstrasi proyek (100%), evaluasi hasil pengembangan, dan submit artikel jurnal untuk proses publikasi.',
                'pic_student_id' => $pickPic(CapstoneStudentPlot::SLOT_PROJECT_MANAGER),
                'start_date' => $base->copy()->addWeeks(14)->toDateString(),
                'end_date' => $base->copy()->addWeeks(16)->subDay()->toDateString(),
                'sort_order' => 7,
            ],
            [
                'phase' => 'finalisasi',
                'title' => 'Laporan Akhir, Artefak Proyek & LoA Jurnal',
                'description' => 'Penyempurnaan sistem berdasarkan hasil evaluasi, pengumpulan laporan akhir, dokumentasi dan artefak proyek, serta pengumpulan Letter of Acceptance (LoA) jurnal.',
                'pic_student_id' => $pickPic(CapstoneStudentPlot::SLOT_PROJECT_MANAGER),
                'start_date' => $base->copy()->addWeeks(16)->toDateString(),
                'end_date' => $base->copy()->addWeeks(20)->subDay()->toDateString(),
                'sort_order' => 8,
            ],
        ];

        DB::transaction(function () use ($project, $templates, $user) {
            foreach ($templates as $item) {
                CapstoneMilestone::create(array_merge($item, [
                    'capstone_project_id' => $project->id,
                    'progress' => 0,
                    'status' => CapstoneMilestone::STATUS_TODO,
                    'created_by' => $user->id,
                    'updated_by' => $user->id,
                ]));
            }
        });

        return redirect()->route('capstone.milestones.index', ['project_id' => $project->id])
            ->with('success', 'Template standar 8 tahap milestone (20 minggu) berhasil dibuat. Silakan sesuaikan jadwal dan PIC bila diperlukan.');
    }

    public function storeMilestone(Request $request, CapstoneProject $project)
    {
        $user = $this->ensureModuleAccess();
        if (! $this->canManageProjectMilestones($user, $project)) {
            abort(403, 'Hanya Project Manager kelompok yang dapat menambah milestone.');
        }

        $memberIds = $project->members()->pluck('student_id')->map(fn ($id) => (int) $id)->all();

        $validated = $request->validate([
            'phase' => ['required', Rule::in(array_keys(CapstoneMilestone::allPhaseLabels()))],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:1000'],
            'pic_student_id' => ['nullable', 'integer', Rule::in($memberIds)],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'progress' => ['nullable', 'integer', 'min:0', 'max:100'],
            'status' => ['required', Rule::in(array_keys(CapstoneMilestone::STATUSES))],
        ], [
            'end_date.after_or_equal' => 'Target selesai tidak boleh lebih awal dari tanggal mulai.',
            'pic_student_id.in' => 'PIC harus merupakan anggota kelompok proyek ini.',
        ]);

        [$progress, $status] = $this->normalizeMilestoneProgressAndStatus(
            (int) ($validated['progress'] ?? 0),
            (string) $validated['status']
        );

        $maxOrder = (int) $project->milestones()->max('sort_order');

        CapstoneMilestone::create([
            'capstone_project_id' => $project->id,
            'phase' => $validated['phase'],
            'title' => trim($validated['title']),
            'description' => filled($validated['description'] ?? null) ? trim((string) $validated['description']) : null,
            'pic_student_id' => ! empty($validated['pic_student_id']) ? (int) $validated['pic_student_id'] : null,
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'progress' => $progress,
            'status' => $status,
            'sort_order' => $maxOrder + 1,
            'created_by' => $user->id,
            'updated_by' => $user->id,
        ]);

        return redirect()->route('capstone.milestones.index', ['project_id' => $project->id])
            ->with('success', 'Milestone baru berhasil ditambahkan ke Gantt Chart.');
    }

    public function updateMilestone(Request $request, CapstoneMilestone $milestone)
    {
        $user = $this->ensureModuleAccess();
        $project = $milestone->project;
        if (! $project || ! $this->canManageProjectMilestones($user, $project)) {
            abort(403, 'Hanya Project Manager kelompok yang dapat mengubah detail milestone.');
        }

        $memberIds = $project->members()->pluck('student_id')->map(fn ($id) => (int) $id)->all();

        $validated = $request->validate([
            'phase' => ['required', Rule::in(array_keys(CapstoneMilestone::allPhaseLabels()))],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:1000'],
            'pic_student_id' => ['nullable', 'integer', Rule::in($memberIds)],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'progress' => ['nullable', 'integer', 'min:0', 'max:100'],
            'status' => ['required', Rule::in(array_keys(CapstoneMilestone::STATUSES))],
        ], [
            'end_date.after_or_equal' => 'Target selesai tidak boleh lebih awal dari tanggal mulai.',
            'pic_student_id.in' => 'PIC harus merupakan anggota kelompok proyek ini.',
        ]);

        [$progress, $status] = $this->normalizeMilestoneProgressAndStatus(
            (int) ($validated['progress'] ?? 0),
            (string) $validated['status']
        );

        $milestone->update([
            'phase' => $validated['phase'],
            'title' => trim($validated['title']),
            'description' => filled($validated['description'] ?? null) ? trim((string) $validated['description']) : null,
            'pic_student_id' => ! empty($validated['pic_student_id']) ? (int) $validated['pic_student_id'] : null,
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'progress' => $progress,
            'status' => $status,
            'updated_by' => $user->id,
        ]);

        return back()->with('success', 'Milestone berhasil diperbarui.');
    }

    public function updateMilestoneProgress(Request $request, CapstoneMilestone $milestone)
    {
        $user = $this->ensureModuleAccess();
        $project = $milestone->project;
        $isPm = $project ? $this->canManageProjectMilestones($user, $project) : false;
        $isPic = $user->role === 'mahasiswa' && (int) $milestone->pic_student_id === (int) $user->id;

        if (! $isPm && ! $isPic) {
            abort(403, 'Hanya PIC tugas atau Project Manager kelompok yang dapat memperbarui progres milestone ini.');
        }

        $validated = $request->validate([
            'progress' => ['required', 'integer', 'min:0', 'max:100'],
            'status' => ['required', Rule::in(array_keys(CapstoneMilestone::STATUSES))],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        [$progress, $status] = $this->normalizeMilestoneProgressAndStatus(
            (int) $validated['progress'],
            (string) $validated['status']
        );

        $payload = [
            'progress' => $progress,
            'status' => $status,
            'updated_by' => $user->id,
        ];
        if (array_key_exists('description', $validated)) {
            $payload['description'] = filled($validated['description']) ? trim((string) $validated['description']) : null;
        }

        $milestone->update($payload);

        return back()->with('success', "Progres milestone \"{$milestone->title}\" diperbarui menjadi {$progress}%.");
    }

    public function destroyMilestone(CapstoneMilestone $milestone)
    {
        $user = $this->ensureModuleAccess();
        $project = $milestone->project;
        if (! $project || ! $this->canManageProjectMilestones($user, $project)) {
            abort(403, 'Hanya Project Manager kelompok yang dapat menghapus milestone.');
        }

        $title = $milestone->title;
        $milestone->delete();

        return back()->with('success', "Milestone \"{$title}\" berhasil dihapus.");
    }
}

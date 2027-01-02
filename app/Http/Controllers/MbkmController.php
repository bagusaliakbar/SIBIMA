<?php

namespace App\Http\Controllers;

use App\Models\AcademicPeriod;
use App\Models\ActivityLog;
use App\Models\MbkmAttendance;
use App\Models\MbkmCourseConversion;
use App\Models\MbkmLogbook;
use App\Models\MbkmPartner;
use App\Models\MbkmRegistration;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MbkmController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $user = Auth::user();
        if (! $user || ! in_array($user->role, ['mahasiswa', 'dosen', 'kaprodi', 'admin', 'mitra'], true)) {
            abort(403);
        }

        if (! config('modules.items.mbkm.is_available', false)) {
            return redirect()->route('portal.index')
                ->with('info', 'Modul MBKM & Praktik Kerja segera hadir (Coming Soon).');
        }

        $request->session()->put('active_module', 'mbkm');

        $periods = AcademicPeriod::orderByDesc('is_active')->orderByDesc('start_date')->get();
        $activePeriod = AcademicPeriod::activeFor('mbkm') ?? $periods->first();
        $programs = config('modules.mbkm_programs', []);
        $programCodes = collect($programs)->pluck('code')->all();

        $filters = [
            'period_id' => trim((string) $request->input('period_id', '')),
            'program_type' => trim((string) $request->input('program_type', '')),
            'status' => trim((string) $request->input('status', '')),
            'search' => trim((string) $request->input('search', '')),
            'missing_supervisor' => $request->boolean('missing_supervisor'),
        ];

        $scopedQuery = MbkmRegistration::query()
            ->with([
                'academicPeriod:id,name,code',
                'student' => fn ($q) => $q->selectRaw("id, name, identifier, study_program, entry_year, CASE WHEN avatar IS NOT NULL AND avatar != '' THEN 1 ELSE 0 END as has_avatar"),
                'supervisor:id,name,identifier',
                'supervisor2:id,name,identifier,role',
                'mitraUser:id,name',
            ])
            ->withCount([
                'logbooks',
                'attendances as present_attendances_count' => fn ($q) => $q->whereIn('status', [
                    MbkmAttendance::STATUS_PRESENT,
                    MbkmAttendance::STATUS_WFH,
                ]),
            ])
            ->withSum('conversions as total_sks', 'sks');

        $this->applyRoleScope($scopedQuery, $user);

        if ($user->role === 'mahasiswa') {
            $scopedQuery
                ->withSum('logbooks as total_hours', 'hours')
                ->withCount(['logbooks as approved_logbooks_count' => fn ($q) => $q->where('status', MbkmLogbook::STATUS_APPROVED)]);
        }

        $allScoped = (clone $scopedQuery)->get([
            'id',
            'status',
            'program_type',
            'supervisor_id',
            'supervisor2_id',
            'mitra_user_id',
            'supervisor_score',
            'mitra_score',
            'final_score',
            'final_grade',
            'final_report_path',
        ]);
        $stats = [
            'total' => $allScoped->count(),
            'approved' => $allScoped->where('status', MbkmRegistration::STATUS_APPROVED)->count(),
            'pending' => $allScoped->whereIn('status', [MbkmRegistration::STATUS_PENDING, MbkmRegistration::STATUS_REVISION])->count(),
            'completed' => $allScoped->where('status', MbkmRegistration::STATUS_COMPLETED)->count(),
        ];

        $scopedIds = $allScoped->pluck('id')->all();
        $dashboardData = [];

        if ($user->role === 'mahasiswa') {
            $baseStudentQuery = MbkmRegistration::query()
                ->where('student_id', $user->id)
                ->with([
                    'academicPeriod:id,name,code',
                    'supervisor:id,name,identifier',
                    'supervisor2:id,name,identifier,role',
                    'mitraUser:id,name',
                    'partner',
                ])
                ->withCount('logbooks')
                ->withSum('logbooks as total_hours', 'hours')
                ->withSum('conversions as total_sks', 'sks');

            $primary = (clone $baseStudentQuery)
                ->whereIn('status', [
                    MbkmRegistration::STATUS_APPROVED,
                    MbkmRegistration::STATUS_PENDING,
                    MbkmRegistration::STATUS_REVISION,
                ])
                ->orderByDesc('created_at')
                ->first() ?? (clone $baseStudentQuery)->orderByDesc('created_at')->first();

            $todayAttendance = $primary
                ? MbkmAttendance::where('mbkm_registration_id', $primary->id)
                    ->whereDate('attendance_date', now()->toDateString())
                    ->first()
                : null;
            $attendanceSummary = $primary
                ? [
                    'present' => MbkmAttendance::where('mbkm_registration_id', $primary->id)->whereIn('status', [MbkmAttendance::STATUS_PRESENT, MbkmAttendance::STATUS_WFH])->count(),
                    'total' => MbkmAttendance::where('mbkm_registration_id', $primary->id)->count(),
                ]
                : ['present' => 0, 'total' => 0];

            $dashboardData = [
                'primary' => $primary,
                'today_attendance' => $todayAttendance,
                'attendance_summary' => $attendanceSummary,
                'approved_logbooks' => $primary
                    ? MbkmLogbook::where('mbkm_registration_id', $primary->id)
                        ->where('status', MbkmLogbook::STATUS_APPROVED)
                        ->count()
                    : 0,
                'recent_logbooks' => MbkmLogbook::query()
                    ->where('student_id', $user->id)
                    ->with('registration:id,activity_title')
                    ->orderByDesc('log_date')
                    ->orderByDesc('id')
                    ->limit(5)
                    ->get(),
            ];
        } elseif ($user->role === 'dosen') {
            $asP1 = $allScoped->filter(fn ($r) => (int) $r->supervisor_id === (int) $user->id)->count();
            $asP2 = $allScoped->filter(fn ($r) => (int) $r->supervisor2_id === (int) $user->id && (int) $r->supervisor_id !== (int) $user->id)->count();
            $unscoredCount = $allScoped->filter(function ($r) use ($user) {
                if (! in_array($r->status, [MbkmRegistration::STATUS_APPROVED, MbkmRegistration::STATUS_COMPLETED], true)) {
                    return false;
                }

                return ((int) $r->supervisor_id === (int) $user->id && $r->supervisor_score === null)
                    || ((int) $r->supervisor2_id === (int) $user->id && $r->mitra_score === null);
            })->count();
            $scoredValues = $allScoped->pluck('final_score')->filter(fn ($v) => $v !== null);

            $p1RegIds = $allScoped
                ->filter(fn ($r) => (int) $r->supervisor_id === (int) $user->id)
                ->pluck('id')
                ->all();
            $p2RegIds = $allScoped
                ->filter(fn ($r) => (int) $r->supervisor2_id === (int) $user->id)
                ->pluck('id')
                ->all();

            $pendingQuery = MbkmLogbook::query();
            if (empty($p1RegIds) && empty($p2RegIds)) {
                $pendingQuery->whereRaw('1 = 0');
            } else {
                $pendingQuery->where(function ($outer) use ($p1RegIds, $p2RegIds) {
                    if (! empty($p1RegIds)) {
                        $outer->orWhere(function ($q) use ($p1RegIds) {
                            $q->whereIn('mbkm_registration_id', $p1RegIds)
                                ->where(function ($sq) {
                                    $sq->where('supervisor1_status', MbkmLogbook::STATUS_PENDING)
                                        ->orWhere(fn ($nq) => $nq->whereNull('supervisor1_status')->where('status', MbkmLogbook::STATUS_PENDING));
                                });
                        });
                    }
                    if (! empty($p2RegIds)) {
                        $outer->orWhere(function ($q) use ($p2RegIds) {
                            $q->whereIn('mbkm_registration_id', $p2RegIds)
                                ->where(function ($sq) {
                                    $sq->where('supervisor2_status', MbkmLogbook::STATUS_PENDING)
                                        ->orWhere(fn ($nq) => $nq->whereNull('supervisor2_status')->where('status', MbkmLogbook::STATUS_PENDING));
                                });
                        });
                    }
                });
            }

            $unscoredList = (clone $scopedQuery)
                ->whereIn('status', [MbkmRegistration::STATUS_APPROVED, MbkmRegistration::STATUS_COMPLETED])
                ->where(function ($q) use ($user) {
                    $q->where(function ($sub) use ($user) {
                        $sub->where('supervisor_id', $user->id)->whereNull('supervisor_score');
                    })->orWhere(function ($sub) use ($user) {
                        $sub->where('supervisor2_id', $user->id)->whereNull('mitra_score');
                    });
                })
                ->orderByRaw('CASE WHEN final_report_path IS NOT NULL THEN 0 ELSE 1 END')
                ->orderByDesc('updated_at')
                ->limit(4)
                ->get();

            $totalForPct = max(1, $allScoped->count());
            $bkpBreakdown = collect($programs)
                ->map(function (array $prog) use ($allScoped, $totalForPct) {
                    $cnt = $allScoped->where('program_type', $prog['code'])->count();

                    return [
                        'name' => $prog['name'],
                        'count' => $cnt,
                        'percent' => (int) round(($cnt / $totalForPct) * 100),
                    ];
                })
                ->filter(fn (array $item) => $item['count'] > 0)
                ->sortByDesc('count')
                ->take(5)
                ->values();

            $earlyWarnings = $this->computeEarlyWarnings($scopedIds, false);

            $dashboardData = [
                'as_p1' => $asP1,
                'as_p2' => $asP2,
                'unscored_count' => $unscoredCount,
                'avg_score' => $scoredValues->isNotEmpty() ? round((float) $scoredValues->avg(), 1) : null,
                'pending_logbooks_count' => (clone $pendingQuery)->count(),
                'pending_logbooks' => (clone $pendingQuery)
                    ->with(['student:id,name,identifier', 'registration:id,activity_title,partner_name'])
                    ->orderByDesc('log_date')
                    ->orderByDesc('id')
                    ->limit(6)
                    ->get(),
                'unscored_list' => $unscoredList,
                'bkp_breakdown' => $bkpBreakdown,
                'early_warnings' => $earlyWarnings,
                'early_warnings_count' => $earlyWarnings->count(),
            ];
        } elseif ($user->role === 'mitra') {
            $pendingQuery = MbkmLogbook::query()
                ->whereIn('mbkm_registration_id', $scopedIds ?: [-1])
                ->where(function ($sq) {
                    $sq->where('supervisor2_status', MbkmLogbook::STATUS_PENDING)
                        ->orWhere(fn ($nq) => $nq->whereNull('supervisor2_status')->where('status', MbkmLogbook::STATUS_PENDING));
                });

            $eligibleScoreRegs = $allScoped->filter(
                fn ($r) => in_array($r->status, [MbkmRegistration::STATUS_APPROVED, MbkmRegistration::STATUS_COMPLETED], true)
            );
            $totalLogbooksCount = $scopedIds
                ? MbkmLogbook::whereIn('mbkm_registration_id', $scopedIds)->count()
                : 0;
            $approvedLogbooksCount = $scopedIds
                ? MbkmLogbook::whereIn('mbkm_registration_id', $scopedIds)
                    ->where(fn ($q) => $q->where('supervisor2_status', MbkmLogbook::STATUS_APPROVED)->orWhere('status', MbkmLogbook::STATUS_APPROVED))
                    ->count()
                : 0;
            $hoursByRegistration = $scopedIds
                ? MbkmLogbook::whereIn('mbkm_registration_id', $scopedIds)
                    ->selectRaw('mbkm_registration_id, SUM(hours) as total_hours')
                    ->groupBy('mbkm_registration_id')
                    ->pluck('total_hours', 'mbkm_registration_id')
                    ->map(fn ($v) => (float) $v)
                    ->all()
                : [];
            $pendingByRegistration = $scopedIds
                ? MbkmLogbook::whereIn('mbkm_registration_id', $scopedIds)
                    ->where('status', MbkmLogbook::STATUS_PENDING)
                    ->selectRaw('mbkm_registration_id, COUNT(*) as cnt')
                    ->groupBy('mbkm_registration_id')
                    ->pluck('cnt', 'mbkm_registration_id')
                    ->map(fn ($v) => (int) $v)
                    ->all()
                : [];

            $todayAttendances = $scopedIds
                ? MbkmAttendance::whereIn('mbkm_registration_id', $scopedIds)
                    ->whereDate('attendance_date', now()->toDateString())
                    ->with(['student:id,name,identifier', 'registration:id,activity_title'])
                    ->orderByDesc('check_in_at')
                    ->get()
                : collect();
            $pendingAttendances = $scopedIds
                ? MbkmAttendance::whereIn('mbkm_registration_id', $scopedIds)
                    ->where('verification_status', MbkmAttendance::VERIFICATION_PENDING)
                    ->with(['student:id,name,identifier', 'registration:id,activity_title'])
                    ->orderByDesc('attendance_date')
                    ->limit(8)
                    ->get()
                : collect();

            $dashboardData = [
                'total_hours' => $scopedIds
                    ? (float) MbkmLogbook::whereIn('mbkm_registration_id', $scopedIds)->sum('hours')
                    : 0.0,
                'unscored_count' => $eligibleScoreRegs->filter(fn ($r) => $r->mitra_score === null)->count(),
                'scored_count' => $eligibleScoreRegs->filter(fn ($r) => $r->mitra_score !== null)->count(),
                'eligible_score_count' => $eligibleScoreRegs->count(),
                'total_logbooks_count' => $totalLogbooksCount,
                'approved_logbooks_count' => $approvedLogbooksCount,
                'hours_by_registration' => $hoursByRegistration,
                'pending_by_registration' => $pendingByRegistration,
                'pending_logbooks_count' => (clone $pendingQuery)->count(),
                'today_attendances' => $todayAttendances,
                'pending_attendances' => $pendingAttendances,
                'pending_logbooks' => (clone $pendingQuery)
                    ->with(['student:id,name,identifier', 'registration:id,activity_title,partner_name'])
                    ->orderByDesc('log_date')
                    ->orderByDesc('id')
                    ->limit(5)
                    ->get(),
            ];
        } else {
            $totalForPct = max(1, $allScoped->count());
            $bkpBreakdown = collect($programs)
                ->map(function (array $prog) use ($allScoped, $totalForPct) {
                    $cnt = $allScoped->where('program_type', $prog['code'])->count();

                    return [
                        'code' => $prog['code'],
                        'name' => $prog['name'],
                        'count' => $cnt,
                        'percent' => (int) round(($cnt / $totalForPct) * 100),
                    ];
                })
                ->sortByDesc('count')
                ->take(6)
                ->values();

            $earlyWarnings = $this->computeEarlyWarnings($scopedIds, true);

            $dashboardData = [
                'missing_supervisor' => $allScoped->filter(
                    fn ($r) => $r->supervisor_id === null || ($r->supervisor2_id === null && $r->mitra_user_id === null)
                )->count(),
                'active_partners' => MbkmPartner::where('is_active', true)->count(),
                'bkp_breakdown' => $bkpBreakdown,
                'early_warnings' => $earlyWarnings,
                'early_warnings_count' => $earlyWarnings->count(),
                'pending_queue' => (clone $scopedQuery)
                    ->whereIn('status', [MbkmRegistration::STATUS_PENDING, MbkmRegistration::STATUS_REVISION])
                    ->orderByDesc('created_at')
                    ->limit(4)
                    ->get(),
            ];
        }

        $registrations = (clone $scopedQuery)
            ->when($filters['period_id'] !== '', fn ($q) => $q->where('academic_period_id', (int) $filters['period_id']))
            ->when($filters['program_type'] !== '' && in_array($filters['program_type'], $programCodes, true), fn ($q) => $q->where('program_type', $filters['program_type']))
            ->when($filters['status'] !== '', fn ($q) => $q->where('status', $filters['status']))
            ->when($filters['missing_supervisor'], fn ($q) => $q->where(fn ($sub) => $sub->whereNull('supervisor_id')->orWhere(fn ($s2) => $s2->whereNull('supervisor2_id')->whereNull('mitra_user_id'))))
            ->when($filters['search'] !== '', function ($q) use ($filters) {
                $s = $filters['search'];
                $q->where(function ($sub) use ($s) {
                    $sub->where('partner_name', 'like', "%{$s}%")
                        ->orWhere('activity_title', 'like', "%{$s}%")
                        ->orWhereHas('student', fn ($sq) => $sq->where('name', 'like', "%{$s}%")->orWhere('identifier', 'like', "%{$s}%"));
                });
            })
            ->orderByDesc('created_at')
            ->paginate(12)
            ->withQueryString();

        $partners = $user->role === 'mahasiswa'
            ? MbkmPartner::where('is_active', true)->orderBy('name')->get(['id', 'name', 'city', 'contact_person', 'contact_phone'])
            : collect();

        $hasActiveSemesterRegistration = $user->role === 'mahasiswa'
            && $this->findActiveSemesterRegistration($user->id, $activePeriod?->id) !== null;

        return view('mbkm.index', compact(
            'user',
            'periods',
            'activePeriod',
            'programs',
            'filters',
            'stats',
            'registrations',
            'partners',
            'dashboardData',
            'hasActiveSemesterRegistration'
        ));
    }

    public function students(Request $request): View|RedirectResponse
    {
        $user = Auth::user();
        if (! $user || ! in_array($user->role, ['mahasiswa', 'dosen', 'kaprodi', 'admin', 'mitra'], true)) {
            abort(403);
        }

        if (! config('modules.items.mbkm.is_available', false)) {
            return redirect()->route('portal.index')
                ->with('info', 'Modul MBKM & Praktik Kerja segera hadir (Coming Soon).');
        }

        $request->session()->put('active_module', 'mbkm');

        $periods = AcademicPeriod::orderByDesc('is_active')->orderByDesc('start_date')->get();
        $activePeriod = AcademicPeriod::activeFor('mbkm') ?? $periods->first();
        $programs = config('modules.mbkm_programs', []);
        $programCodes = collect($programs)->pluck('code')->all();

        $filters = [
            'period_id' => trim((string) $request->input('period_id', '')),
            'program_type' => trim((string) $request->input('program_type', '')),
            'status' => trim((string) $request->input('status', '')),
            'search' => trim((string) $request->input('search', '')),
            'missing_supervisor' => $request->boolean('missing_supervisor'),
        ];

        $scopedQuery = MbkmRegistration::query()
            ->with([
                'academicPeriod:id,name,code',
                'student' => fn ($q) => $q->selectRaw("id, name, identifier, study_program, entry_year, CASE WHEN avatar IS NOT NULL AND avatar != '' THEN 1 ELSE 0 END as has_avatar"),
                'supervisor:id,name,identifier',
                'supervisor2:id,name,identifier,role',
                'mitraUser:id,name',
            ])
            ->withCount([
                'logbooks',
                'attendances as present_attendances_count' => fn ($q) => $q->whereIn('status', [
                    MbkmAttendance::STATUS_PRESENT,
                    MbkmAttendance::STATUS_WFH,
                ]),
            ])
            ->withSum('conversions as total_sks', 'sks');

        $this->applyRoleScope($scopedQuery, $user);

        if ($user->role === 'mahasiswa') {
            $scopedQuery
                ->withSum('logbooks as total_hours', 'hours')
                ->withCount(['logbooks as approved_logbooks_count' => fn ($q) => $q->where('status', MbkmLogbook::STATUS_APPROVED)]);
        }

        $allScoped = (clone $scopedQuery)->get(['id', 'status']);
        $stats = [
            'total' => $allScoped->count(),
            'approved' => $allScoped->where('status', MbkmRegistration::STATUS_APPROVED)->count(),
            'pending' => $allScoped->whereIn('status', [MbkmRegistration::STATUS_PENDING, MbkmRegistration::STATUS_REVISION])->count(),
            'completed' => $allScoped->where('status', MbkmRegistration::STATUS_COMPLETED)->count(),
        ];

        $registrations = (clone $scopedQuery)
            ->when($filters['period_id'] !== '', fn ($q) => $q->where('academic_period_id', (int) $filters['period_id']))
            ->when($filters['program_type'] !== '' && in_array($filters['program_type'], $programCodes, true), fn ($q) => $q->where('program_type', $filters['program_type']))
            ->when($filters['status'] !== '', fn ($q) => $q->where('status', $filters['status']))
            ->when($filters['missing_supervisor'], fn ($q) => $q->where(fn ($sub) => $sub->whereNull('supervisor_id')->orWhere(fn ($s2) => $s2->whereNull('supervisor2_id')->whereNull('mitra_user_id'))))
            ->when($filters['search'] !== '', function ($q) use ($filters) {
                $s = $filters['search'];
                $q->where(function ($sub) use ($s) {
                    $sub->where('partner_name', 'like', "%{$s}%")
                        ->orWhere('activity_title', 'like', "%{$s}%")
                        ->orWhereHas('student', fn ($sq) => $sq->where('name', 'like', "%{$s}%")->orWhere('identifier', 'like', "%{$s}%"));
                });
            })
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        $hasActiveSemesterRegistration = $user->role === 'mahasiswa'
            && $this->findActiveSemesterRegistration($user->id, $activePeriod?->id) !== null;

        if ($user->role === 'mahasiswa') {
            $hasActiveFilter = $filters['period_id'] !== ''
                || $filters['program_type'] !== ''
                || $filters['status'] !== ''
                || $filters['search'] !== ''
                || $filters['missing_supervisor'];

            if (! $request->boolean('list') && ! $hasActiveFilter && $allScoped->isNotEmpty()) {
                $statusPriority = [
                    MbkmRegistration::STATUS_APPROVED => 1,
                    MbkmRegistration::STATUS_PENDING => 2,
                    MbkmRegistration::STATUS_REVISION => 3,
                    MbkmRegistration::STATUS_COMPLETED => 4,
                ];
                $primaryReg = $allScoped
                    ->sortByDesc('id')
                    ->sortBy(fn ($r) => $statusPriority[$r->status] ?? 99)
                    ->first();

                if ($primaryReg) {
                    return redirect()->route('mbkm.registrations.show', $primaryReg->id);
                }
            }

            $studentTotals = [
                'total_hours' => (float) MbkmLogbook::where('student_id', $user->id)->sum('hours'),
                'total_sks' => $allScoped->isNotEmpty()
                    ? (int) MbkmCourseConversion::whereIn('mbkm_registration_id', $allScoped->pluck('id'))->sum('sks')
                    : 0,
            ];

            return view('mbkm.student_activities', compact(
                'user',
                'periods',
                'activePeriod',
                'programs',
                'filters',
                'stats',
                'registrations',
                'hasActiveSemesterRegistration',
                'studentTotals'
            ));
        }

        $isManager = in_array($user->role, ['admin', 'kaprodi'], true);
        $supervisors = $isManager
            ? User::whereIn('role', ['dosen', 'kaprodi'])->where('is_active', true)->orderBy('name')->get(['id', 'name', 'identifier'])
            : collect();
        $secondSupervisors = $isManager
            ? User::whereIn('role', ['dosen', 'kaprodi', 'mitra'])->where('is_active', true)->orderBy('role')->orderBy('name')->get(['id', 'name', 'identifier', 'role'])
            : collect();
        $partners = $isManager
            ? MbkmPartner::orderBy('name')->get(['id', 'name', 'city', 'latitude', 'longitude', 'geofence_radius_m'])
            : collect();

        return view('mbkm.students', compact(
            'user',
            'periods',
            'activePeriod',
            'programs',
            'filters',
            'stats',
            'registrations',
            'hasActiveSemesterRegistration',
            'supervisors',
            'secondSupervisors',
            'partners'
        ));
    }

    public function create(Request $request): View
    {
        $user = Auth::user();
        if (! $user || $user->role !== 'mahasiswa') {
            abort(403, 'Hanya mahasiswa yang dapat mengakses halaman pendaftaran MBKM.');
        }

        $request->session()->put('active_module', 'mbkm');

        $periods = AcademicPeriod::orderByDesc('is_active')->orderByDesc('start_date')->get();
        $activePeriod = AcademicPeriod::activeFor('mbkm') ?? $periods->first();
        $programs = config('modules.mbkm_programs', []);
        $partners = MbkmPartner::where('is_active', true)->orderBy('name')->get(['id', 'name', 'city', 'contact_person', 'contact_phone']);
        $existingActiveRegistration = $this->findActiveSemesterRegistration($user->id, $activePeriod?->id);

        return view('mbkm.create', compact(
            'user',
            'periods',
            'activePeriod',
            'programs',
            'partners',
            'existingActiveRegistration'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if ($user->role !== 'mahasiswa') {
            abort(403, 'Hanya mahasiswa yang dapat mengajukan program MBKM / Kerja Praktik.');
        }

        $programCodes = collect(config('modules.mbkm_programs', []))->pluck('code')->all();

        $validated = $request->validate([
            'academic_period_id' => ['nullable', 'integer', 'exists:academic_periods,id'],
            'mbkm_partner_id' => ['nullable', 'integer', 'exists:mbkm_partners,id'],
            'program_type' => ['required', 'string', Rule::in($programCodes)],
            'partner_name' => ['required', 'string', 'max:200'],
            'partner_location' => ['nullable', 'string', 'max:255'],
            'partner_mentor_name' => ['nullable', 'string', 'max:150'],
            'partner_mentor_contact' => ['nullable', 'string', 'max:100'],
            'activity_title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:3000'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'loa_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'cv_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'commitment_letter_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'proposal_file' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
        ]);

        $periodId = $validated['academic_period_id'] ?? AcademicPeriod::activeFor('mbkm')?->id;

        if ($this->findActiveSemesterRegistration($user->id, $periodId ? (int) $periodId : null)) {
            return redirect()->route('mbkm.create')
                ->with('error', 'Anda sudah terdaftar atau sedang mengikuti program MBKM pada periode akademik ini sehingga tidak dapat mendaftar lagi di semester yang sama.');
        }

        $loaPath = $request->hasFile('loa_file') ? $request->file('loa_file')->store('mbkm/loa', 'local') : null;
        $cvPath = $request->hasFile('cv_file') ? $request->file('cv_file')->store('mbkm/cv', 'local') : null;
        $commitmentLetterPath = $request->hasFile('commitment_letter_file') ? $request->file('commitment_letter_file')->store('mbkm/commitment', 'local') : null;
        $proposalPath = $request->hasFile('proposal_file') ? $request->file('proposal_file')->store('mbkm/proposal', 'local') : null;

        $registration = MbkmRegistration::create([
            'academic_period_id' => $periodId,
            'student_id' => $user->id,
            'mbkm_partner_id' => $validated['mbkm_partner_id'] ?? null,
            'program_type' => $validated['program_type'],
            'partner_name' => trim($validated['partner_name']),
            'partner_location' => isset($validated['partner_location']) ? trim($validated['partner_location']) : null,
            'partner_mentor_name' => isset($validated['partner_mentor_name']) ? trim($validated['partner_mentor_name']) : null,
            'partner_mentor_contact' => isset($validated['partner_mentor_contact']) ? trim($validated['partner_mentor_contact']) : null,
            'activity_title' => trim($validated['activity_title']),
            'description' => $validated['description'] ?? null,
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'loa_path' => $loaPath,
            'cv_path' => $cvPath,
            'commitment_letter_path' => $commitmentLetterPath,
            'proposal_path' => $proposalPath,
            'status' => MbkmRegistration::STATUS_PENDING,
        ]);

        ActivityLog::log(
            'Pengajuan MBKM',
            "Mahasiswa mengajukan program {$registration->program_label} di {$registration->partner_name}.",
            'MBKM',
            $registration
        );

        return redirect()->route('mbkm.registrations.show', $registration)
            ->with('success', 'Pengajuan MBKM / Praktik Kerja berhasil dikirim dan menunggu verifikasi Kaprodi.');
    }

    public function show(MbkmRegistration $registration): View
    {
        $user = Auth::user();
        $this->authorizeRegistrationAccess($registration, $user);

        request()->session()->put('active_module', 'mbkm');

        $registration->load([
            'academicPeriod',
            'student' => fn ($q) => $q->selectRaw("id, name, identifier, study_program, entry_year, email, phone_number, CASE WHEN avatar IS NOT NULL AND avatar != '' THEN 1 ELSE 0 END as has_avatar"),
            'supervisor:id,name,identifier',
            'supervisor2:id,name,identifier,role',
            'mitraUser:id,name,email',
            'partner',
            'reviewer:id,name',
            'logbooks.reviewer:id,name',
            'logbooks.supervisor1Reviewer:id,name',
            'logbooks.supervisor2Reviewer:id,name',
            'attendances.verifier:id,name',
            'conversions.approver:id,name',
            'uasSeminar.examiner:id,name,identifier',
        ]);

        $isManager = in_array($user->role, ['admin', 'kaprodi'], true);
        $supervisors = $isManager
            ? User::whereIn('role', ['dosen', 'kaprodi'])->where('is_active', true)->orderBy('name')->get(['id', 'name', 'identifier'])
            : collect();
        $secondSupervisors = $isManager
            ? User::whereIn('role', ['dosen', 'kaprodi', 'mitra'])->where('is_active', true)->orderBy('role')->orderBy('name')->get(['id', 'name', 'identifier', 'role'])
            : collect();
        $mitraUsers = $isManager
            ? User::where('role', 'mitra')->where('is_active', true)->orderBy('name')->get(['id', 'name', 'email'])
            : collect();

        $totalLogbookHours = (float) $registration->logbooks->sum('hours');
        $approvedLogbooksCount = $registration->logbooks->where('status', MbkmLogbook::STATUS_APPROVED)->count();
        $totalConvertedSks = (int) $registration->conversions->sum('sks');

        return view('mbkm.show', compact(
            'user',
            'registration',
            'isManager',
            'supervisors',
            'secondSupervisors',
            'mitraUsers',
            'totalLogbookHours',
            'approvedLogbooksCount',
            'totalConvertedSks'
        ));
    }

    public function review(Request $request, MbkmRegistration $registration): RedirectResponse
    {
        $user = Auth::user();
        if (! in_array($user->role, ['admin', 'kaprodi'], true)) {
            abort(403);
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(MbkmRegistration::STATUSES))],
            'supervisor_id' => ['nullable', 'integer', 'exists:users,id'],
            'supervisor2_id' => ['nullable', 'integer', 'exists:users,id'],
            'mitra_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'review_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $supervisor2Id = array_key_exists('supervisor2_id', $validated)
            ? $validated['supervisor2_id']
            : ($validated['mitra_user_id'] ?? $registration->supervisor2_id);

        $mitraUserId = $registration->mitra_user_id;
        if (array_key_exists('supervisor2_id', $validated)) {
            $sup2User = $supervisor2Id ? User::find($supervisor2Id) : null;
            $mitraUserId = ($sup2User && $sup2User->role === 'mitra') ? $sup2User->id : null;
        } elseif (array_key_exists('mitra_user_id', $validated)) {
            $mitraUserId = $validated['mitra_user_id'];
        }

        $oldStatus = $registration->status;
        $oldSup1 = $registration->supervisor_id;
        $oldSup2 = $registration->supervisor2_id;

        $registration->update([
            'status' => $validated['status'],
            'supervisor_id' => array_key_exists('supervisor_id', $validated) ? $validated['supervisor_id'] : $registration->supervisor_id,
            'supervisor2_id' => $supervisor2Id,
            'mitra_user_id' => $mitraUserId,
            'review_notes' => $validated['review_notes'] ?? $registration->review_notes,
            'reviewed_by' => $user->id,
            'reviewed_at' => now(),
            'completed_at' => $validated['status'] === MbkmRegistration::STATUS_COMPLETED ? ($registration->completed_at ?? now()) : $registration->completed_at,
        ]);

        $waNotifier = app(\App\Services\MbkmWhatsAppNotifier::class);
        if ($oldStatus !== $registration->status) {
            $waNotifier->registrationStatus($registration);
        }
        $waNotifier->supervisorAssigned($registration, $oldSup1, $oldSup2);

        ActivityLog::log(
            'Verifikasi MBKM',
            "Status pengajuan {$registration->student?->name} diubah menjadi {$registration->status_badge['label']}.",
            'MBKM',
            $registration
        );

        return redirect()->route('mbkm.registrations.show', $registration)
            ->with('success', 'Verifikasi dan penetapan pembimbing MBKM berhasil disimpan.');
    }

    public function update(Request $request, MbkmRegistration $registration): RedirectResponse
    {
        $user = Auth::user();
        if (! $user || ! in_array($user->role, ['admin', 'kaprodi'], true)) {
            abort(403);
        }

        $programCodes = collect(config('modules.mbkm_programs', []))->pluck('code')->all();

        $validated = $request->validate([
            'academic_period_id' => ['required', 'integer', 'exists:academic_periods,id'],
            'program_type' => ['required', 'string', Rule::in($programCodes)],
            'activity_title' => ['required', 'string', 'max:255'],
            'mbkm_partner_id' => ['nullable', 'integer', 'exists:mbkm_partners,id'],
            'partner_name' => ['required', 'string', 'max:200'],
            'partner_location' => ['nullable', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'supervisor_id' => ['nullable', 'integer', 'exists:users,id'],
            'supervisor2_id' => ['nullable', 'integer', 'exists:users,id'],
            'status' => ['required', Rule::in(array_keys(MbkmRegistration::STATUSES))],
            'external_docs_url' => ['nullable', 'url', 'max:500'],
            'review_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $supervisor2Id = $validated['supervisor2_id'] ?? null;
        $sup2User = $supervisor2Id ? User::find($supervisor2Id) : null;
        $mitraUserId = ($sup2User && $sup2User->role === 'mitra') ? $sup2User->id : null;

        $oldSup1 = $registration->supervisor_id;
        $oldSup2 = $registration->supervisor2_id;
        $statusChanged = $registration->status !== $validated['status'];

        $registration->update([
            'academic_period_id' => (int) $validated['academic_period_id'],
            'program_type' => $validated['program_type'],
            'activity_title' => trim($validated['activity_title']),
            'mbkm_partner_id' => $validated['mbkm_partner_id'] ?? null,
            'partner_name' => trim($validated['partner_name']),
            'partner_location' => isset($validated['partner_location']) ? trim($validated['partner_location']) : null,
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'supervisor_id' => $validated['supervisor_id'] ?? null,
            'supervisor2_id' => $supervisor2Id,
            'mitra_user_id' => $mitraUserId,
            'status' => $validated['status'],
            'external_docs_url' => isset($validated['external_docs_url']) && trim($validated['external_docs_url']) !== '' ? trim($validated['external_docs_url']) : null,
            'review_notes' => $validated['review_notes'] ?? null,
            'reviewed_by' => $statusChanged ? $user->id : $registration->reviewed_by,
            'reviewed_at' => $statusChanged ? now() : $registration->reviewed_at,
            'completed_at' => $validated['status'] === MbkmRegistration::STATUS_COMPLETED
                ? ($registration->completed_at ?? now())
                : null,
        ]);

        $waNotifier = app(\App\Services\MbkmWhatsAppNotifier::class);
        if ($statusChanged) {
            $waNotifier->registrationStatus($registration);
        }
        $waNotifier->supervisorAssigned($registration, $oldSup1, $oldSup2);

        ActivityLog::log(
            'Edit Data MBKM',
            "Data MBKM {$registration->student?->name} ({$registration->activity_title}) diperbarui.",
            'MBKM',
            $registration
        );

        return redirect()->route('mbkm.students.index')
            ->with('success', 'Data mahasiswa MBKM berhasil diperbarui.');
    }

    public function storeLogbook(Request $request, MbkmRegistration $registration): RedirectResponse
    {
        $user = Auth::user();
        if ($user->role !== 'mahasiswa' || (int) $registration->student_id !== (int) $user->id) {
            abort(403);
        }

        if (! in_array($registration->status, [MbkmRegistration::STATUS_APPROVED, MbkmRegistration::STATUS_COMPLETED], true)) {
            return redirect()->route('mbkm.registrations.show', ['registration' => $registration, 'tab' => 'logbooks'])
                ->with('error', 'Logbook hanya dapat diisi setelah pengajuan MBKM berstatus Aktif Berjalan.');
        }

        $validated = $request->validate([
            'log_date' => ['required', 'date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i', 'after:start_time'],
            'week_number' => ['nullable', 'integer', 'min:1', 'max:52'],
            'hours' => ['required_without_all:start_time,end_time', 'nullable', 'numeric', 'min:0.25', 'max:24'],
            'activity_summary' => ['required', 'string', 'min:5', 'max:3000'],
            'output_notes' => ['nullable', 'string', 'max:1500'],
            'attachment_url' => ['nullable', 'url', 'max:255'],
            'attachment_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $logDate = \Carbon\Carbon::parse($validated['log_date'])->startOfDay();
        if ($logDate->isToday()) {
            $hasTodayAttendance = MbkmAttendance::where('mbkm_registration_id', $registration->id)
                ->whereDate('attendance_date', $logDate->toDateString())
                ->whereIn('status', [MbkmAttendance::STATUS_PRESENT, MbkmAttendance::STATUS_WFH])
                ->exists();

            if (! $hasTodayAttendance) {
                $errMsg = $registration->usesGeofenceAttendance()
                    ? 'Anda belum melakukan Absen Masuk hari ini. Silakan catat absensi terlebih dahulu di Dashboard MBKM sebelum mengisi logbook hari ini.'
                    : 'Anda belum memulai Sesi Kegiatan hari ini. Silakan mulai sesi kegiatan terlebih dahulu di Dashboard MBKM sebelum mengisi logbook hari ini.';

                return redirect()->route('mbkm.registrations.show', ['registration' => $registration, 'tab' => 'logbooks'])
                    ->withInput()
                    ->with('error', $errMsg);
            }
        }

        $alreadyLogged = MbkmLogbook::where('mbkm_registration_id', $registration->id)
            ->whereDate('log_date', $logDate->toDateString())
            ->exists();

        if ($alreadyLogged) {
            return redirect()->route('mbkm.registrations.show', ['registration' => $registration, 'tab' => 'logbooks'])
                ->withInput()
                ->with('error', 'Logbook untuk tanggal ' . $logDate->translatedFormat('d M Y') . ' sudah tercatat. Setiap tanggal hanya diperbolehkan 1 entri logbook.');
        }

        $hours = $validated['hours'] ?? 0;
        if (! empty($validated['start_time']) && ! empty($validated['end_time'])) {
            [$sh, $sm] = array_map('intval', explode(':', $validated['start_time']));
            [$eh, $em] = array_map('intval', explode(':', $validated['end_time']));
            $hours = round((($eh * 60 + $em) - ($sh * 60 + $sm)) / 60, 2);
        }

        $attachmentUrl = isset($validated['attachment_url']) ? trim((string) $validated['attachment_url']) : '';
        if ($attachmentUrl !== '' && preg_match('#^https?://#i', $attachmentUrl)) {
            $attachmentPath = $attachmentUrl;
        } else {
            $attachmentPath = $request->hasFile('attachment_file')
                ? $request->file('attachment_file')->store('mbkm/logbooks', 'local')
                : null;
        }

        $weekNumber = $validated['week_number'] ?? null;
        if ($weekNumber === null && $registration->start_date) {
            $days = (int) $registration->start_date->copy()->startOfDay()->diffInDays(\Carbon\Carbon::parse($validated['log_date'])->startOfDay(), false);
            $weekNumber = $days < 0 ? 1 : min(52, (int) floor($days / 7) + 1);
        }

        MbkmLogbook::create([
            'mbkm_registration_id' => $registration->id,
            'student_id' => $user->id,
            'log_date' => $validated['log_date'],
            'start_time' => $validated['start_time'] ?? null,
            'end_time' => $validated['end_time'] ?? null,
            'week_number' => $weekNumber,
            'hours' => $hours,
            'activity_summary' => trim($validated['activity_summary']),
            'output_notes' => isset($validated['output_notes']) ? trim($validated['output_notes']) : null,
            'attachment_path' => $attachmentPath,
            'status' => MbkmLogbook::STATUS_PENDING,
        ]);

        return redirect()->route('mbkm.registrations.show', ['registration' => $registration, 'tab' => 'logbooks'])
            ->with('success', 'Catatan logbook kegiatan berhasil ditambahkan.');
    }

    public function updateLogbook(Request $request, MbkmLogbook $logbook): RedirectResponse
    {
        $user = Auth::user();
        $registration = $logbook->registration;

        if ($user->role !== 'mahasiswa' || (int) $logbook->student_id !== (int) $user->id) {
            abort(403);
        }

        if ($logbook->status === MbkmLogbook::STATUS_APPROVED) {
            return redirect()->route('mbkm.registrations.show', ['registration' => $registration, 'tab' => 'logbooks'])
                ->with('error', 'Logbook yang sudah disetujui lengkap tidak dapat diubah.');
        }

        $validated = $request->validate([
            'log_date' => ['required', 'date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i', 'after:start_time'],
            'week_number' => ['nullable', 'integer', 'min:1', 'max:52'],
            'hours' => ['required_without_all:start_time,end_time', 'nullable', 'numeric', 'min:0.25', 'max:24'],
            'activity_summary' => ['required', 'string', 'min:5', 'max:3000'],
            'attachment_url' => ['nullable', 'url', 'max:255'],
        ]);

        $hours = $validated['hours'] ?? $logbook->hours;
        if (! empty($validated['start_time']) && ! empty($validated['end_time'])) {
            [$sh, $sm] = array_map('intval', explode(':', $validated['start_time']));
            [$eh, $em] = array_map('intval', explode(':', $validated['end_time']));
            $hours = round((($eh * 60 + $em) - ($sh * 60 + $sm)) / 60, 2);
        }

        $weekNumber = $validated['week_number'] ?? $logbook->week_number;
        if ($weekNumber === null && $registration->start_date) {
            $days = (int) $registration->start_date->copy()->startOfDay()->diffInDays(\Carbon\Carbon::parse($validated['log_date'])->startOfDay(), false);
            $weekNumber = $days < 0 ? 1 : min(52, (int) floor($days / 7) + 1);
        }

        $attachmentUrl = isset($validated['attachment_url']) ? trim((string) $validated['attachment_url']) : '';
        $attachmentPath = $attachmentUrl !== '' && preg_match('#^https?://#i', $attachmentUrl)
            ? $attachmentUrl
            : ($request->has('attachment_url') && $attachmentUrl === '' ? null : $logbook->attachment_path);

        $logbook->log_date = $validated['log_date'];
        $logbook->start_time = $validated['start_time'] ?? null;
        $logbook->end_time = $validated['end_time'] ?? null;
        $logbook->week_number = $weekNumber;
        $logbook->hours = $hours;
        $logbook->activity_summary = trim($validated['activity_summary']);
        $logbook->attachment_path = $attachmentPath;

        if ($logbook->supervisor1_status === MbkmLogbook::STATUS_REVISION) {
            $logbook->supervisor1_status = MbkmLogbook::STATUS_PENDING;
        }
        if ($logbook->supervisor2_status === MbkmLogbook::STATUS_REVISION) {
            $logbook->supervisor2_status = MbkmLogbook::STATUS_PENDING;
        }

        $logbook->syncAggregateStatus($registration);
        $logbook->save();

        return redirect()->route('mbkm.registrations.show', ['registration' => $registration, 'tab' => 'logbooks'])
            ->with('success', 'Perbaikan logbook berhasil disimpan dan dikirim ulang untuk validasi pembimbing.');
    }

    public function reviewLogbook(Request $request, MbkmLogbook $logbook): RedirectResponse
    {
        $user = Auth::user();
        $registration = $logbook->registration;

        if (! $this->canEvaluateOrReview($registration, $user)) {
            abort(403);
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in([MbkmLogbook::STATUS_APPROVED, MbkmLogbook::STATUS_REVISION, MbkmLogbook::STATUS_PENDING])],
            'reviewer_notes' => ['nullable', 'string', 'max:1500'],
            'validator_slot' => ['nullable', Rule::in(['p1', 'p2', 'both'])],
        ]);

        $isSup1 = (int) $registration->supervisor_id === (int) $user->id;
        $isSup2 = (int) $registration->supervisor2_id === (int) $user->id
            || (int) $registration->mitra_user_id === (int) $user->id;
        $isManager = in_array($user->role, ['admin', 'kaprodi'], true);

        if ($isSup1 && ! $isSup2 && ! $isManager) {
            $slot = 'p1';
        } elseif ($isSup2 && ! $isSup1 && ! $isManager) {
            $slot = 'p2';
        } else {
            $slot = $validated['validator_slot'] ?? 'both';
        }

        $isResetting = $validated['status'] === MbkmLogbook::STATUS_PENDING;
        $notes = $isResetting ? null : ($validated['reviewer_notes'] ?? null);
        $now = now();

        if (in_array($slot, ['p1', 'both'], true)) {
            $logbook->supervisor1_status = $validated['status'];
            $logbook->supervisor1_notes = $notes;
            $logbook->supervisor1_reviewed_by = $isResetting ? null : $user->id;
            $logbook->supervisor1_reviewed_at = $isResetting ? null : $now;
        }

        if (in_array($slot, ['p2', 'both'], true)) {
            $logbook->supervisor2_status = $validated['status'];
            $logbook->supervisor2_notes = $notes;
            $logbook->supervisor2_reviewed_by = $isResetting ? null : $user->id;
            $logbook->supervisor2_reviewed_at = $isResetting ? null : $now;
        }

        $logbook->reviewer_notes = $notes;
        $logbook->reviewed_by = $isResetting ? null : $user->id;
        $logbook->reviewed_at = $isResetting ? null : $now;
        $finalStatus = $logbook->syncAggregateStatus($registration);
        $logbook->save();

        $slotLabel = match ($slot) {
            'p1' => 'Pembimbing 1',
            'p2' => 'Pembimbing 2',
            default => 'Pembimbing 1 & 2',
        };

        if ($isResetting) {
            $msg = "Persetujuan {$slotLabel} berhasil dibatalkan.";
        } else {
            $msg = match ($finalStatus) {
                MbkmLogbook::STATUS_APPROVED => "Validasi {$slotLabel} tersimpan. Logbook telah disetujui lengkap.",
                MbkmLogbook::STATUS_REVISION => "Catatan revisi dari {$slotLabel} berhasil disimpan.",
                default => "Validasi {$slotLabel} berhasil disimpan. Menunggu validasi pembimbing lainnya.",
            };
        }

        if ($request->input('return_to') === 'dashboard') {
            return redirect()->route('mbkm.index')
                ->with('success', $msg);
        }

        return redirect()->route('mbkm.registrations.show', ['registration' => $registration, 'tab' => 'logbooks'])
            ->with('success', $msg);
    }

    public function bulkUnapproveLogbooks(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if (! $user || ! in_array($user->role, ['admin', 'kaprodi'], true)) {
            abort(403);
        }

        $validated = $request->validate([
            'logbook_ids' => ['required', 'array', 'min:1'],
            'logbook_ids.*' => ['integer', 'exists:mbkm_logbooks,id'],
            'validator_slot' => ['nullable', Rule::in(['p1', 'p2', 'both'])],
        ]);

        $slot = $validated['validator_slot'] ?? 'both';
        $logbooks = MbkmLogbook::with('registration')
            ->whereIn('id', $validated['logbook_ids'])
            ->get();

        $count = 0;
        DB::transaction(function () use ($logbooks, $slot, &$count) {
            foreach ($logbooks as $logbook) {
                if (in_array($slot, ['p1', 'both'], true)) {
                    $logbook->supervisor1_status = MbkmLogbook::STATUS_PENDING;
                    $logbook->supervisor1_notes = null;
                    $logbook->supervisor1_reviewed_by = null;
                    $logbook->supervisor1_reviewed_at = null;
                }

                if (in_array($slot, ['p2', 'both'], true)) {
                    $logbook->supervisor2_status = MbkmLogbook::STATUS_PENDING;
                    $logbook->supervisor2_notes = null;
                    $logbook->supervisor2_reviewed_by = null;
                    $logbook->supervisor2_reviewed_at = null;
                }

                $logbook->reviewer_notes = null;
                $logbook->reviewed_by = null;
                $logbook->reviewed_at = null;
                $logbook->syncAggregateStatus($logbook->registration);
                $logbook->save();
                $count++;
            }
        });

        return back()->with('success', "Persetujuan {$count} logbook berhasil dibatalkan. Mahasiswa kini dapat mengedit kembali entri tersebut.");
    }

    public function submitFinal(Request $request, MbkmRegistration $registration): RedirectResponse
    {
        $user = Auth::user();
        if ($user->role !== 'mahasiswa' || (int) $registration->student_id !== (int) $user->id) {
            abort(403);
        }

        $validated = $request->validate([
            'final_report_url' => ['nullable', 'url', 'max:500'],
            'video_doc_url' => ['nullable', 'url', 'max:500'],
            'photo_doc_url' => ['nullable', 'url', 'max:500'],
            'certificate_url' => ['nullable', 'url', 'max:500'],
            'prototype_url' => ['nullable', 'url', 'max:500'],
            'field_score_doc_url' => ['nullable', 'url', 'max:500'],
            'final_report_file' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'certificate_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $updates = [];
        $urlMappings = [
            'final_report_url' => 'final_report_path',
            'video_doc_url' => 'video_doc_url',
            'photo_doc_url' => 'photo_doc_url',
            'certificate_url' => 'certificate_path',
            'field_score_doc_url' => 'field_score_doc_url',
        ];
        if (in_array($registration->program_type, ['studi_independen', 'proyek_independen'], true)) {
            $urlMappings['prototype_url'] = 'prototype_url';
        }

        foreach ($urlMappings as $inputKey => $column) {
            $val = isset($validated[$inputKey]) ? trim((string) $validated[$inputKey]) : '';
            if ($val !== '' && preg_match('#^https?://#i', $val)) {
                $updates[$column] = $val;
            }
        }

        if (! isset($updates['final_report_path']) && $request->hasFile('final_report_file')) {
            $updates['final_report_path'] = $request->file('final_report_file')->store('mbkm/reports', 'local');
        }
        if (! isset($updates['certificate_path']) && $request->hasFile('certificate_file')) {
            $updates['certificate_path'] = $request->file('certificate_file')->store('mbkm/certificates', 'local');
        }

        if (empty($updates)) {
            return redirect()->route('mbkm.registrations.show', ['registration' => $registration, 'tab' => 'evaluation'])
                ->with('error', 'Masukkan minimal satu tautan Google Drive dokumen akhir MBKM.');
        }

        $registration->update($updates);

        return redirect()->route('mbkm.registrations.show', ['registration' => $registration, 'tab' => 'evaluation'])
            ->with('success', 'Tautan dokumen akhir MBKM berhasil disimpan.');
    }

    public function evaluate(Request $request, MbkmRegistration $registration): RedirectResponse
    {
        $user = Auth::user();
        if (! $this->canEvaluateOrReview($registration, $user)) {
            abort(403);
        }

        $validated = $request->validate([
            'supervisor_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'mitra_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'examiner_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'mitra_criteria' => ['nullable', 'array'],
            'mitra_criteria.*' => ['nullable', 'numeric', 'min:1', 'max:100'],
            'mitra_suggestion' => ['nullable', 'string', 'max:2000'],
            'conversion_p1' => ['nullable', 'array'],
            'conversion_p1.*' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'conversion_p2' => ['nullable', 'array'],
            'conversion_p2.*' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'conversion_examiner' => ['nullable', 'array'],
            'conversion_examiner.*' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'conversion_final' => ['nullable', 'array'],
            'conversion_final.*' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'evaluation_notes' => ['nullable', 'string', 'max:2000'],
            'mark_completed' => ['nullable', 'boolean'],
        ]);

        $registration->load(['supervisor2:id,role', 'conversions', 'uasSeminar']);

        $isManager = in_array($user->role, ['admin', 'kaprodi'], true);
        $isSup1 = (int) $registration->supervisor_id === (int) $user->id;
        $isSup2 = (int) $registration->supervisor2_id === (int) $user->id
            || (int) $registration->mitra_user_id === (int) $user->id;
        $isExaminer = $registration->isUasExaminer($user);
        $isP2Mitra = $registration->isSupervisor2Mitra() || $user->role === 'mitra';

        if (($isManager || $isSup1) && array_key_exists('supervisor_score', $validated) && $validated['supervisor_score'] !== null) {
            $registration->supervisor_score = (float) $validated['supervisor_score'];
        }

        if (($isManager || $isSup2) && array_key_exists('mitra_score', $validated) && $validated['mitra_score'] !== null) {
            $registration->mitra_score = (float) $validated['mitra_score'];
        }

        if (($isManager || $isExaminer) && array_key_exists('examiner_score', $validated) && $validated['examiner_score'] !== null) {
            $registration->examiner_score = (float) $validated['examiner_score'];
        }

        if (($isManager || $isSup2) && $isP2Mitra) {
            if (! empty($validated['mitra_criteria']) && is_array($validated['mitra_criteria'])) {
                $criteriaScores = [];
                foreach (array_keys(MbkmRegistration::MITRA_EVALUATION_CRITERIA) as $key) {
                    $raw = $validated['mitra_criteria'][$key] ?? null;
                    if ($raw !== null && $raw !== '') {
                        $criteriaScores[$key] = round((float) $raw, 2);
                    }
                }
                if ($criteriaScores !== []) {
                    $registration->mitra_evaluation_criteria = $criteriaScores;
                    $registration->mitra_score = round(array_sum($criteriaScores) / count($criteriaScores), 2);
                }
            }
            if (array_key_exists('mitra_suggestion', $validated)) {
                $registration->mitra_suggestion = trim((string) $validated['mitra_suggestion']) ?: null;
            }
        }

        if ($registration->conversions->isNotEmpty()) {
            if (($isManager || $isSup1) && ! empty($validated['conversion_p1']) && is_array($validated['conversion_p1'])) {
                foreach ($registration->conversions as $conv) {
                    $raw = $validated['conversion_p1'][$conv->id] ?? null;
                    if ($raw !== null && $raw !== '') {
                        $conv->supervisor1_score = round((float) $raw, 2);
                    }
                }
                $p1Scores = $registration->conversions->pluck('supervisor1_score')->filter(fn ($v) => $v !== null);
                if ($p1Scores->isNotEmpty()) {
                    $registration->supervisor_score = round((float) $p1Scores->avg(), 2);
                }
            }

            if (($isManager || ($isSup2 && ! $isP2Mitra)) && ! empty($validated['conversion_p2']) && is_array($validated['conversion_p2'])) {
                foreach ($registration->conversions as $conv) {
                    $raw = $validated['conversion_p2'][$conv->id] ?? null;
                    if ($raw !== null && $raw !== '') {
                        $conv->supervisor2_score = round((float) $raw, 2);
                    }
                }
                $p2Scores = $registration->conversions->pluck('supervisor2_score')->filter(fn ($v) => $v !== null);
                if ($p2Scores->isNotEmpty()) {
                    $registration->mitra_score = round((float) $p2Scores->avg(), 2);
                }
            }

            if (($isManager || $isExaminer) && ! empty($validated['conversion_examiner']) && is_array($validated['conversion_examiner'])) {
                foreach ($registration->conversions as $conv) {
                    $raw = $validated['conversion_examiner'][$conv->id] ?? null;
                    if ($raw !== null && $raw !== '') {
                        $conv->examiner_score = round((float) $raw, 2);
                    }
                }
                $exScores = $registration->conversions->pluck('examiner_score')->filter(fn ($v) => $v !== null);
                if ($exScores->isNotEmpty()) {
                    $registration->examiner_score = round((float) $exScores->avg(), 2);
                }
            }

            foreach ($registration->conversions as $conv) {
                $conv->recalculateScore($registration);
                if ($isManager && isset($validated['conversion_final'][$conv->id]) && $validated['conversion_final'][$conv->id] !== null && $validated['conversion_final'][$conv->id] !== '') {
                    $overrideScore = round((float) $validated['conversion_final'][$conv->id], 2);
                    $conv->numeric_score = $overrideScore;
                    $conv->grade_letter = MbkmRegistration::scoreToGrade($overrideScore);
                }
                $conv->save();
            }
        }

        if (isset($validated['evaluation_notes'])) {
            $registration->evaluation_notes = trim((string) $validated['evaluation_notes']);
        }

        $registration->recalculateFinalScore();

        if ($isManager && $request->boolean('mark_completed')) {
            $registration->status = MbkmRegistration::STATUS_COMPLETED;
            $registration->completed_at = $registration->completed_at ?? now();
        }

        $registration->save();
        $registration->syncScoresToUasSeminar();

        ActivityLog::log(
            'Penilaian MBKM',
            "Nilai MBKM {$registration->student?->name} diperbarui (Nilai Akhir: {$registration->final_score} / {$registration->final_grade}).",
            'MBKM',
            $registration
        );

        return redirect()->route('mbkm.registrations.show', ['registration' => $registration, 'tab' => 'evaluation'])
            ->with('success', 'Nilai evaluasi MBKM berhasil disimpan.');
    }

    public function resetEvaluation(Request $request, MbkmRegistration $registration): RedirectResponse
    {
        $user = Auth::user();
        if (! $user || ! in_array($user->role, ['admin', 'kaprodi'], true)) {
            abort(403, 'Hanya Admin atau Kaprodi yang dapat mereset nilai MBKM.');
        }

        $validated = $request->validate([
            'scope' => ['nullable', Rule::in(['all', 'p1', 'mitra', 'examiner'])],
            'redirect_tab' => ['nullable', Rule::in(['evaluation', 'conversions'])],
        ]);

        $scope = $validated['scope'] ?? 'all';
        $redirectTab = $validated['redirect_tab'] ?? 'evaluation';
        $registration->load(['conversions', 'student']);

        $isP2Mitra = $registration->isSupervisor2Mitra();

        if ($scope === 'all' || $scope === 'p1') {
            $registration->supervisor_score = null;
            foreach ($registration->conversions as $conv) {
                $conv->supervisor1_score = null;
            }
        }

        if ($scope === 'all' || $scope === 'mitra') {
            $registration->mitra_score = null;
            $registration->mitra_evaluation_criteria = null;
            $registration->mitra_suggestion = null;
            foreach ($registration->conversions as $conv) {
                $conv->supervisor2_score = null;
            }
        }

        if ($scope === 'all' || $scope === 'examiner') {
            $registration->examiner_score = null;
            foreach ($registration->conversions as $conv) {
                $conv->examiner_score = null;
            }
        }

        if ($scope === 'all') {
            $registration->evaluation_notes = null;
        }

        foreach ($registration->conversions as $conv) {
            $conv->recalculateScore($registration, true);
            $conv->save();
        }

        $registration->recalculateFinalScore();
        $registration->save();
        $registration->syncScoresToUasSeminar(true);

        $scopeLabel = match ($scope) {
            'p1' => 'Nilai Pembimbing 1',
            'mitra' => $isP2Mitra ? 'Nilai Mitra' : 'Nilai Pembimbing 2',
            'examiner' => 'Nilai Penguji 1',
            default => 'Seluruh nilai evaluasi MBKM',
        };

        ActivityLog::log(
            'Reset Nilai MBKM',
            "{$scopeLabel} untuk mahasiswa {$registration->student?->name} direset oleh {$user->name}.",
            'MBKM',
            $registration
        );

        return redirect()->route('mbkm.registrations.show', ['registration' => $registration, 'tab' => $redirectTab])
            ->with('success', "{$scopeLabel} berhasil direset.");
    }

    public function storeConversion(Request $request, MbkmRegistration $registration): RedirectResponse
    {
        $user = Auth::user();
        if (! in_array($user->role, ['admin', 'kaprodi'], true)) {
            abort(403);
        }

        $validated = $request->validate([
            'course_code' => ['required', 'string', 'max:30'],
            'course_name' => ['required', 'string', 'max:200'],
            'sks' => ['required', 'integer', 'min:1', 'max:24'],
            'numeric_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'grade_letter' => ['nullable', 'string', 'max:5'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $numericScore = $validated['numeric_score'] ?? $registration->final_score;
        $gradeLetter = trim((string) ($validated['grade_letter'] ?? ''));
        if ($gradeLetter === '' && $numericScore !== null) {
            $gradeLetter = MbkmRegistration::scoreToGrade((float) $numericScore);
        }

        MbkmCourseConversion::create([
            'mbkm_registration_id' => $registration->id,
            'course_code' => strtoupper(trim($validated['course_code'])),
            'course_name' => trim($validated['course_name']),
            'sks' => (int) $validated['sks'],
            'numeric_score' => $numericScore,
            'grade_letter' => $gradeLetter !== '' ? strtoupper($gradeLetter) : null,
            'notes' => isset($validated['notes']) ? trim($validated['notes']) : null,
            'approved_by' => $user->id,
        ]);

        return redirect()->route('mbkm.registrations.show', ['registration' => $registration, 'tab' => 'conversions'])
            ->with('success', 'Mata kuliah konversi SKS MBKM berhasil ditambahkan.');
    }

    public function updateConversion(Request $request, MbkmCourseConversion $conversion): RedirectResponse
    {
        $user = Auth::user();
        if (! in_array($user->role, ['admin', 'kaprodi'], true)) {
            abort(403);
        }

        $validated = $request->validate([
            'numeric_score' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $score = round((float) $validated['numeric_score'], 2);
        $conversion->update([
            'numeric_score' => $score,
            'grade_letter' => MbkmRegistration::scoreToGrade($score),
            'approved_by' => $user->id,
        ]);

        return redirect()->route('mbkm.registrations.show', ['registration' => $conversion->mbkm_registration_id, 'tab' => 'conversions'])
            ->with('success', "Nilai akhir MK {$conversion->course_code} berhasil disesuaikan menjadi {$score} ({$conversion->grade_letter}).");
    }

    public function destroyConversion(MbkmCourseConversion $conversion): RedirectResponse
    {
        $user = Auth::user();
        if (! in_array($user->role, ['admin', 'kaprodi'], true)) {
            abort(403);
        }

        $registrationId = $conversion->mbkm_registration_id;
        $conversion->delete();

        return redirect()->route('mbkm.registrations.show', ['registration' => $registrationId, 'tab' => 'conversions'])
            ->with('success', 'Mata kuliah konversi SKS berhasil dihapus.');
    }

    public function printConversionPdf(MbkmRegistration $registration)
    {
        $user = Auth::user();
        $this->authorizeRegistrationAccess($registration, $user);

        $registration->load([
            'academicPeriod',
            'student:id,name,identifier,study_program,entry_year',
            'supervisor:id,name,identifier',
            'supervisor2:id,name,identifier,role',
            'mitraUser:id,name',
            'conversions',
        ]);

        $totalSks = (int) $registration->conversions->sum('sks');
        $kopAssets = $this->resolveKopAssets();

        $pdf = Pdf::loadView('mbkm.pdf_conversion', [
            'registration' => $registration,
            'totalSks' => $totalSks,
            'kopBase64' => $kopAssets['kopBase64'],
            'logoBase64' => $kopAssets['logoBase64'],
        ])->setPaper('a4', 'portrait');

        $npm = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($registration->student?->identifier ?? 'mahasiswa'));

        return $pdf->stream("konversi-sks-mbkm-{$npm}.pdf");
    }

    public function printCertificatePdf(MbkmRegistration $registration)
    {
        $user = Auth::user();
        $isManager = $user && in_array($user->role, ['admin', 'kaprodi'], true);
        $isEligibleOwner = $user
            && $user->role === 'mahasiswa'
            && (int) $registration->student_id === (int) $user->id
            && in_array($registration->status, [
                MbkmRegistration::STATUS_APPROVED,
                MbkmRegistration::STATUS_COMPLETED,
            ], true);

        if (! $isManager && ! $isEligibleOwner) {
            abort(403, 'Sertifikat MBKM hanya dapat diunduh setelah pendaftaran disetujui.');
        }

        $registration->load([
            'academicPeriod',
            'student:id,name,identifier,study_program,entry_year',
            'supervisor:id,name,identifier',
            'supervisor2:id,name,identifier,role',
            'mitraUser:id,name',
            'partner',
            'conversions',
        ]);

        $totalSks = (int) $registration->conversions->sum('sks');
        $totalHours = (float) MbkmLogbook::where('mbkm_registration_id', $registration->id)->sum('hours');
        $totalPresentDays = (int) MbkmAttendance::where('mbkm_registration_id', $registration->id)
            ->whereIn('status', [MbkmAttendance::STATUS_PRESENT, MbkmAttendance::STATUS_WFH])
            ->count();

        $certificateNumber = $this->buildCertificateNumber($registration);
        $certificateToken = $this->buildCertificateToken($registration);
        $verifyUrl = route('mbkm.certificate.verify', $certificateToken);

        $qrSvg = \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')
            ->size(140)
            ->margin(0)
            ->generate($verifyUrl);
        $qrBase64 = 'data:image/svg+xml;base64,' . base64_encode($qrSvg);

        $kopAssets = $this->resolveKopAssets();
        $kaprodi = User::where('role', 'kaprodi')->where('is_active', true)->first();
        $kaprodiSignature = null;
        $stampBase64 = null;
        if (extension_loaded('gd')) {
            $kaprodiSignature = $kaprodi?->decrypted_signature;
            $stampCandidates = [
                public_path('images/stempel_fasilkom.png'),
                public_path('stempel_fasilkom.png'),
                base_path('public/images/stempel_fasilkom.png'),
                base_path('public/stempel_fasilkom.png'),
                resource_path('images/stempel_fasilkom.png'),
            ];
            foreach ($stampCandidates as $cand) {
                if (is_file($cand)) {
                    $stampBase64 = base64_encode(file_get_contents($cand));
                    break;
                }
            }
        }
        $showMitraSignatory = ! in_array((string) $registration->program_type, [
            'studi_independen',
            'proyek_independen',
            'wirausaha',
            'kewirausahaan',
        ], true);
        $dplMitraName = $registration->mitraUser?->name
            ?: ($registration->supervisor2?->role === 'mitra' ? $registration->supervisor2->name : null)
            ?: (filled($registration->partner_mentor_name) ? trim((string) $registration->partner_mentor_name) : null);

        $mitraSignatoryName = (string) $registration->program_type === 'magang'
            ? ($dplMitraName ?: 'DPL Mitra belum ditetapkan')
            : ($dplMitraName
                ?: $registration->supervisor2?->name
                ?: ($registration->partner?->name ?? $registration->partner_name ?? 'Mitra MBKM'));

        $score = (float) ($registration->final_score ?? 0);
        $predicate = $score >= 85 ? 'Sangat Baik' : ($score >= 70 ? 'Baik' : ($score > 0 ? 'Cukup' : 'Baik'));

        $pdf = Pdf::loadView('mbkm.pdf_certificate', [
            'registration' => $registration,
            'totalSks' => $totalSks,
            'totalHours' => $totalHours,
            'totalPresentDays' => $totalPresentDays,
            'predicate' => $predicate,
            'certificateNumber' => $certificateNumber,
            'certificateToken' => $certificateToken,
            'verifyUrl' => $verifyUrl,
            'qrBase64' => $qrBase64,
            'logoBase64' => $kopAssets['logoBase64'],
            'stampBase64' => $stampBase64,
            'kaprodiSignature' => $kaprodiSignature,
            'kaprodiName' => $kaprodi?->name ?? 'Ketua Program Studi Sistem Informasi',
            'kaprodiIdentifier' => $kaprodi?->identifier,
            'showMitraSignatory' => $showMitraSignatory,
            'mitraSignatoryName' => $mitraSignatoryName,
        ])->setPaper('a4', 'landscape');

        $npm = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($registration->student?->identifier ?? 'mahasiswa'));

        return $pdf->stream("sertifikat-mbkm-{$npm}.pdf");
    }

    public function verifyCertificate(string $token): View
    {
        $isValid = false;
        $registration = null;
        $certificateNumber = '-';
        $totalSks = 0;
        $totalHours = 0.0;
        $predicate = 'Baik';

        if (preg_match('/^MBKM-(\d+)-([A-F0-9]{10})$/', strtoupper(trim($token)), $matches)) {
            $regId = (int) $matches[1];
            $candidate = MbkmRegistration::with([
                'academicPeriod',
                'student:id,name,identifier,study_program',
                'partner',
                'conversions',
            ])->find($regId);

            if ($candidate && hash_equals($this->buildCertificateToken($candidate), strtoupper(trim($token)))) {
                $isValid = true;
                $registration = $candidate;
                $certificateNumber = $this->buildCertificateNumber($candidate);
                $totalSks = (int) $candidate->conversions->sum('sks');
                $totalHours = (float) MbkmLogbook::where('mbkm_registration_id', $candidate->id)->sum('hours');
                $score = (float) ($candidate->final_score ?? 0);
                $predicate = $score >= 85 ? 'Sangat Baik' : ($score >= 70 ? 'Baik' : ($score > 0 ? 'Cukup' : 'Baik'));
            }
        }

        return view('mbkm.verify_certificate', compact(
            'isValid',
            'token',
            'registration',
            'certificateNumber',
            'totalSks',
            'totalHours',
            'predicate'
        ));
    }

    private function buildCertificateNumber(MbkmRegistration $registration): string
    {
        $year = $registration->end_date ? $registration->end_date->format('Y') : now()->format('Y');

        return sprintf('%03d/SERT-MBKM/SI-FASILKOM/%s', $registration->id, $year);
    }

    private function buildCertificateToken(MbkmRegistration $registration): string
    {
        $sig = strtoupper(substr(hash_hmac('sha256', 'mbkm-cert:' . $registration->id . ':' . ($registration->student_id ?? 0), config('app.key')), 0, 10));

        return "MBKM-{$registration->id}-{$sig}";
    }

    public function printMitraEvaluationPdf(MbkmRegistration $registration)
    {
        $user = Auth::user();
        $this->authorizeRegistrationAccess($registration, $user);

        $registration->load([
            'academicPeriod',
            'student:id,name,identifier,study_program,entry_year',
            'supervisor:id,name,identifier',
            'supervisor2:id,name,identifier,nip_nik,role',
            'mitraUser:id,name,identifier,nip_nik',
        ]);

        $criteria = MbkmRegistration::MITRA_EVALUATION_CRITERIA;
        $scores = is_array($registration->mitra_evaluation_criteria) ? $registration->mitra_evaluation_criteria : [];
        $mentorName = $registration->partner_mentor_name
            ?: ($registration->mitraUser?->name ?: ($registration->supervisor2?->name ?: ''));
        $mentorNip = trim((string) ($registration->mitraUser?->nip_nik
            ?: ($registration->supervisor2?->nip_nik ?: '')));
        $kopAssets = $this->resolveKopAssets();

        $pdf = Pdf::loadView('mbkm.pdf_mitra_evaluation', [
            'registration' => $registration,
            'criteria' => $criteria,
            'scores' => $scores,
            'mentorName' => $mentorName,
            'mentorNip' => $mentorNip,
            'kopBase64' => $kopAssets['kopBase64'],
            'logoBase64' => $kopAssets['logoBase64'],
        ])->setPaper('a4', 'portrait');

        $npm = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($registration->student?->identifier ?? 'mahasiswa'));

        return $pdf->stream("penilaian-mitra-mbkm-{$npm}.pdf");
    }

    public function printLogbookPdf(MbkmRegistration $registration)
    {
        $user = Auth::user();
        $this->authorizeRegistrationAccess($registration, $user);

        $registration->load([
            'academicPeriod',
            'student:id,name,identifier,study_program,entry_year',
            'supervisor:id,name,identifier',
            'supervisor2:id,name,identifier,role',
            'mitraUser:id,name',
            'logbooks' => fn ($q) => $q->orderBy('log_date')->orderBy('start_time')->orderBy('id'),
        ]);

        $totalHours = (float) $registration->logbooks->sum('hours');
        $kopAssets = $this->resolveKopAssets();

        $pdf = Pdf::loadView('mbkm.pdf_logbook', [
            'registration' => $registration,
            'totalHours' => $totalHours,
            'kopBase64' => $kopAssets['kopBase64'],
            'logoBase64' => $kopAssets['logoBase64'],
        ])->setPaper('a4', 'landscape');

        $npm = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($registration->student?->identifier ?? 'mahasiswa'));

        return $pdf->stream("logbook-mbkm-{$npm}.pdf");
    }

    private function applyRoleScope($query, User $user): void
    {
        if ($user->role === 'mahasiswa') {
            $query->where('student_id', $user->id);
        } elseif ($user->role === 'dosen') {
            $query->where(function ($q) use ($user) {
                $q->where('supervisor_id', $user->id)
                    ->orWhere('supervisor2_id', $user->id);
            });
        } elseif ($user->role === 'mitra') {
            $query->where(function ($q) use ($user) {
                $q->where('supervisor2_id', $user->id)
                    ->orWhere('mitra_user_id', $user->id);
            });
        }
    }

    private function authorizeRegistrationAccess(MbkmRegistration $registration, User $user): void
    {
        if (in_array($user->role, ['admin', 'kaprodi'], true)) {
            return;
        }
        if ($user->role === 'mahasiswa' && (int) $registration->student_id === (int) $user->id) {
            return;
        }
        if ($user->role === 'dosen' && ((int) $registration->supervisor_id === (int) $user->id || (int) $registration->supervisor2_id === (int) $user->id || $registration->isUasExaminer($user))) {
            return;
        }
        if ($user->role === 'mitra' && ((int) $registration->supervisor2_id === (int) $user->id || (int) $registration->mitra_user_id === (int) $user->id)) {
            return;
        }

        abort(403);
    }

    private function canEvaluateOrReview(MbkmRegistration $registration, User $user): bool
    {
        if (in_array($user->role, ['admin', 'kaprodi'], true)) {
            return true;
        }
        if ($user->role === 'dosen' && ((int) $registration->supervisor_id === (int) $user->id || (int) $registration->supervisor2_id === (int) $user->id || $registration->isUasExaminer($user))) {
            return true;
        }
        if ($user->role === 'mitra' && ((int) $registration->supervisor2_id === (int) $user->id || (int) $registration->mitra_user_id === (int) $user->id)) {
            return true;
        }

        return false;
    }

    public function logbooks(Request $request): View
    {
        $user = Auth::user();
        if (! $user || ! in_array($user->role, ['admin', 'kaprodi'], true)) {
            abort(403, 'Hanya Admin atau Kaprodi yang dapat memonitoring Logbook MBKM.');
        }

        $request->session()->put('active_module', 'mbkm');

        $periods = AcademicPeriod::orderByDesc('is_active')->orderByDesc('start_date')->get();
        $activePeriod = AcademicPeriod::activeFor('mbkm') ?? $periods->first();

        $requestedPeriod = $request->query('academic_period_id');
        if ($requestedPeriod === 'all') {
            $selectedPeriodId = null;
        } elseif ($requestedPeriod !== null && $requestedPeriod !== '' && is_numeric($requestedPeriod)) {
            $selectedPeriodId = (int) $requestedPeriod;
        } else {
            $selectedPeriodId = $activePeriod?->id;
        }

        $registrations = MbkmRegistration::query()
            ->with([
                'academicPeriod:id,name,code',
                'student' => fn ($q) => $q->selectRaw("id, name, identifier, study_program, CASE WHEN avatar IS NOT NULL AND avatar != '' THEN 1 ELSE 0 END as has_avatar"),
                'supervisor:id,name',
                'supervisor2:id,name,role',
                'mitraUser:id,name',
                'logbooks:id,mbkm_registration_id,log_date,hours,status',
            ])
            ->whereIn('status', [MbkmRegistration::STATUS_APPROVED, MbkmRegistration::STATUS_COMPLETED])
            ->when($selectedPeriodId !== null, fn ($q) => $q->where('academic_period_id', $selectedPeriodId))
            ->orderByDesc('created_at')
            ->get();

        $now = now();
        $studentSummaries = $registrations->map(function (MbkmRegistration $reg) use ($now) {
            $logs = $reg->logbooks;
            $lastDate = $logs->max('log_date');
            $daysSince = $lastDate ? (int) $lastDate->diffInDays($now) : null;
            $isOverdue = $reg->status === MbkmRegistration::STATUS_APPROVED
                && ($lastDate === null || $daysSince >= 7);

            return [
                'registration' => $reg,
                'total_logs' => $logs->count(),
                'approved_logs' => $logs->where('status', MbkmLogbook::STATUS_APPROVED)->count(),
                'pending_logs' => $logs->where('status', MbkmLogbook::STATUS_PENDING)->count(),
                'revision_logs' => $logs->where('status', MbkmLogbook::STATUS_REVISION)->count(),
                'total_hours' => round((float) $logs->sum('hours'), 1),
                'last_log_date' => $lastDate,
                'days_since_last_log' => $daysSince,
                'is_overdue' => $isOverdue,
            ];
        })->sortBy(function (array $row) {
            return [
                $row['is_overdue'] ? 0 : 1,
                $row['days_since_last_log'] === null ? -9999 : -$row['days_since_last_log'],
                $row['registration']->student?->name ?? '',
            ];
        })->values();

        $allRegLogs = $registrations->flatMap->logbooks;
        $totalLogbooks = $allRegLogs->count();
        $approvedCount = $allRegLogs->where('status', MbkmLogbook::STATUS_APPROVED)->count();

        $kpis = [
            'total_logbooks' => $totalLogbooks,
            'total_hours' => round((float) $allRegLogs->sum('hours'), 1),
            'approved_count' => $approvedCount,
            'approved_rate' => $totalLogbooks > 0 ? round(($approvedCount / $totalLogbooks) * 100, 1) : 0.0,
            'pending_count' => $allRegLogs->where('status', MbkmLogbook::STATUS_PENDING)->count(),
            'revision_count' => $allRegLogs->where('status', MbkmLogbook::STATUS_REVISION)->count(),
            'overdue_students_count' => $studentSummaries->where('is_overdue', true)->count(),
            'active_students_count' => $studentSummaries->count(),
        ];

        $search = trim((string) $request->query('q', ''));
        $statusFilter = trim((string) $request->query('status', ''));
        $registrationFilter = $request->query('registration_id');
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo = trim((string) $request->query('date_to', ''));

        $logbookQuery = MbkmLogbook::query()
            ->with([
                'registration.academicPeriod:id,name,code',
                'registration.student' => fn ($q) => $q->selectRaw("id, name, identifier, study_program, CASE WHEN avatar IS NOT NULL AND avatar != '' THEN 1 ELSE 0 END as has_avatar"),
                'registration.supervisor:id,name',
                'registration.supervisor2:id,name,role',
                'registration.mitraUser:id,name',
                'student:id,name,identifier',
            ])
            ->whereHas('registration', function ($q) use ($selectedPeriodId) {
                $q->whereIn('status', [MbkmRegistration::STATUS_APPROVED, MbkmRegistration::STATUS_COMPLETED]);
                if ($selectedPeriodId !== null) {
                    $q->where('academic_period_id', $selectedPeriodId);
                }
            });

        if ($search !== '') {
            $like = '%' . $search . '%';
            $logbookQuery->where(function ($q) use ($like) {
                $q->where('activity_summary', 'like', $like)
                    ->orWhere('output_notes', 'like', $like)
                    ->orWhereHas('registration', function ($regQ) use ($like) {
                        $regQ->where('partner_name', 'like', $like)
                            ->orWhere('activity_title', 'like', $like)
                            ->orWhereHas('student', function ($stuQ) use ($like) {
                                $stuQ->where('name', 'like', $like)
                                    ->orWhere('identifier', 'like', $like);
                            });
                    });
            });
        }

        if (in_array($statusFilter, [MbkmLogbook::STATUS_PENDING, MbkmLogbook::STATUS_APPROVED, MbkmLogbook::STATUS_REVISION], true)) {
            $logbookQuery->where('status', $statusFilter);
        }

        if ($registrationFilter !== null && $registrationFilter !== '' && is_numeric($registrationFilter)) {
            $logbookQuery->where('mbkm_registration_id', (int) $registrationFilter);
        }

        if ($dateFrom !== '') {
            $logbookQuery->whereDate('log_date', '>=', $dateFrom);
        }
        if ($dateTo !== '') {
            $logbookQuery->whereDate('log_date', '<=', $dateTo);
        }

        $logbooks = $logbookQuery
            ->orderByDesc('log_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $hasEntryFilters = $search !== '' || $statusFilter !== '' || ($registrationFilter !== null && $registrationFilter !== '') || $dateFrom !== '' || $dateTo !== '';
        $defaultTab = $request->query('tab') === 'entries' || $hasEntryFilters ? 'entries' : 'summary';

        return view('mbkm.logbooks', compact(
            'user',
            'periods',
            'activePeriod',
            'selectedPeriodId',
            'registrations',
            'studentSummaries',
            'kpis',
            'logbooks',
            'defaultTab'
        ));
    }

    private function findActiveSemesterRegistration(int $studentId, ?int $periodId): ?MbkmRegistration
    {
        if ($periodId === null) {
            return null;
        }

        return MbkmRegistration::query()
            ->with(['academicPeriod:id,name', 'supervisor:id,name', 'supervisor2:id,name'])
            ->where('student_id', $studentId)
            ->where('academic_period_id', $periodId)
            ->where('status', '!=', MbkmRegistration::STATUS_REJECTED)
            ->orderByDesc('created_at')
            ->first();
    }

    /**
     * Resolve base64 letterhead and university logo assets for DOMPDF views.
     */
    public function bulkComplete(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if (! $user || ! in_array($user->role, ['admin', 'kaprodi'], true)) {
            abort(403, 'Hanya Admin atau Kaprodi yang dapat menyelesaikan peserta MBKM secara massal.');
        }

        $validated = $request->validate([
            'registration_ids' => ['required', 'array', 'min:1'],
            'registration_ids.*' => ['integer', 'exists:mbkm_registrations,id'],
        ]);

        $updated = MbkmRegistration::whereIn('id', $validated['registration_ids'])
            ->where('status', MbkmRegistration::STATUS_APPROVED)
            ->update([
                'status' => MbkmRegistration::STATUS_COMPLETED,
                'reviewed_by' => $user->id,
                'reviewed_at' => now(),
            ]);

        ActivityLog::log(
            'Selesaikan MBKM Massal',
            "Menyelesaikan {$updated} kegiatan MBKM dan membuka akses sertifikat mahasiswa.",
            'MBKM'
        );

        return back()->with('success', "{$updated} kegiatan MBKM berhasil diselesaikan. Mahasiswa kini dapat mengunduh Sertifikat MBKM.");
    }

    private function computeEarlyWarnings(array $scopedIds, bool $isManager): \Illuminate\Support\Collection
    {
        if (empty($scopedIds)) {
            return collect();
        }

        $today = \Carbon\Carbon::today();

        return MbkmRegistration::query()
            ->whereIn('id', $scopedIds)
            ->where('status', MbkmRegistration::STATUS_APPROVED)
            ->with(['student:id,name,identifier', 'partner:id,name'])
            ->withMax('logbooks', 'log_date')
            ->withMax('attendances', 'attendance_date')
            ->withSum('logbooks as total_hours', 'hours')
            ->get()
            ->map(function (MbkmRegistration $reg) use ($today, $isManager) {
                if ($reg->start_date && $reg->start_date->gt($today)) {
                    return null;
                }

                $lastLog = $reg->logbooks_max_log_date ? \Carbon\Carbon::parse($reg->logbooks_max_log_date)->startOfDay() : null;
                $lastAtt = $reg->attendances_max_attendance_date ? \Carbon\Carbon::parse($reg->attendances_max_attendance_date)->startOfDay() : null;
                $lastActivity = collect([$lastLog, $lastAtt])->filter()->sortByDesc(fn ($d) => $d->timestamp)->first();

                $baseline = $lastActivity ?? ($reg->start_date ?? $reg->created_at)?->copy()->startOfDay();
                $inactiveDays = $baseline ? (int) $baseline->diffInDays($today) : 0;
                $missingSupervisor = $isManager && ($reg->supervisor_id === null || ($reg->supervisor2_id === null && $reg->mitra_user_id === null));

                if ($inactiveDays < 7 && ! $missingSupervisor) {
                    return null;
                }

                $reasons = [];
                if ($inactiveDays >= 7) {
                    $reasons[] = $lastActivity ? "Pasif {$inactiveDays} hari" : "Belum ada logbook/absen ({$inactiveDays} hari)";
                }
                if ($missingSupervisor) {
                    $reasons[] = 'P1/P2 belum lengkap';
                }

                return [
                    'registration' => $reg,
                    'inactive_days' => $inactiveDays,
                    'total_hours' => (float) ($reg->total_hours ?? 0),
                    'reason' => implode(' · ', $reasons),
                    'severity' => $inactiveDays >= 14 ? 'high' : 'medium',
                ];
            })
            ->filter()
            ->sortByDesc('inactive_days')
            ->take(8)
            ->values();
    }

    private function resolveKopAssets(): array
    {
        $kopBase64 = null;
        $logoBase64 = null;

        if (! extension_loaded('gd')) {
            return ['kopBase64' => null, 'logoBase64' => null];
        }

        foreach ([
            public_path('images/kop_fasilkom.png'),
            public_path('kop_fasilkom.png'),
            base_path('public/images/kop_fasilkom.png'),
            base_path('public/kop_fasilkom.png'),
            resource_path('images/kop_fasilkom.png'),
        ] as $candidate) {
            if (is_file($candidate) && is_readable($candidate)) {
                $kopBase64 = base64_encode(file_get_contents($candidate));
                break;
            }
        }

        foreach ([public_path('logo_unsub.png'), base_path('logo_unsub.png')] as $candidate) {
            if (is_file($candidate) && is_readable($candidate)) {
                $logoBase64 = base64_encode(file_get_contents($candidate));
                break;
            }
        }

        return ['kopBase64' => $kopBase64, 'logoBase64' => $logoBase64];
    }
}

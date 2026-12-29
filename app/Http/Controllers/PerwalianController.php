<?php

namespace App\Http\Controllers;

use App\Exports\PerwalianReportExport;
use App\Models\AcademicAdvisor;
use App\Models\AcademicPeriod;
use App\Models\ActivityLog;
use App\Models\AdvisingAttendance;
use App\Models\AdvisingAttendanceSession;
use App\Models\AdvisingSchedule;
use App\Models\AdvisingSession;
use App\Models\LmsStudentSnapshot;
use App\Models\NeoFeederSetting;
use App\Models\StudentAcademicSnapshot;
use App\Models\User;
use App\Services\NeoFeederService;
use App\Services\PerwalianEarlyWarningService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class PerwalianController extends Controller
{
    public function index(Request $request, PerwalianEarlyWarningService $ewsService)
    {
        $user = Auth::user();
        if (! in_array($user->role, ['mahasiswa', 'dosen', 'kaprodi', 'admin'], true)) {
            abort(403);
        }

        if (! config('modules.items.perwalian.is_available', false)) {
            return redirect()->route('portal.index')
                ->with('info', 'Modul Perwalian Akademik segera hadir (Coming Soon).');
        }

        $request->session()->put('active_module', 'perwalian');

        $periods = AcademicPeriod::orderByDesc('is_active')
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get();

        $activePeriod = AcademicPeriod::activeFor('perwalian') ?? $periods->first();
        $selectedPeriodId = $request->filled('period_id')
            ? (int) $request->input('period_id')
            : ($activePeriod?->id);

        $sessionTypes = AdvisingSession::TYPES;

        if ($user->role === 'mahasiswa') {
            $assignment = AcademicAdvisor::with('advisor:id,name,identifier,email,phone_number,avatar')
                ->where('student_id', $user->id)
                ->first();

            $baseQuery = AdvisingSession::where('student_id', $user->id);
            $stats = [
                'total' => (clone $baseQuery)->count(),
            ];

            $sessions = AdvisingSession::with(['academicPeriod', 'advisor:id,name,identifier'])
                ->where('student_id', $user->id)
                ->when($request->filled('period_id'), fn ($q) => $q->where('academic_period_id', $selectedPeriodId))
                ->orderByDesc('session_date')
                ->orderByDesc('id')
                ->paginate(10)
                ->withQueryString();

            $mandatorySessionThisPeriod = $activePeriod
                ? AdvisingSession::where('student_id', $user->id)
                    ->where('academic_period_id', $activePeriod->id)
                    ->where('session_type', AdvisingSession::TYPE_MANDATORY)
                    ->first()
                : null;

            $academicSnapshot = $activePeriod
                ? StudentAcademicSnapshot::where('academic_period_id', $activePeriod->id)
                    ->where('student_id', $user->id)
                    ->first()
                : null;

            $previousSnapshot = StudentAcademicSnapshot::with('academicPeriod')
                ->where('student_id', $user->id)
                ->when($activePeriod, fn ($q) => $q->where('academic_period_id', '!=', $activePeriod->id))
                ->get()
                ->filter(fn ($s) => $s->ips !== null || $s->ipk !== null)
                ->sortByDesc(fn ($s) => $s->academicPeriod?->code ?? '')
                ->first();

            $recommendedMaxSks = PerwalianEarlyWarningService::recommendedMaxSks(
                $previousSnapshot?->ips !== null ? (float) $previousSnapshot->ips : ($academicSnapshot?->ips !== null ? (float) $academicSnapshot->ips : null)
            );

            $openAttendanceSession = ($assignment && $activePeriod)
                ? AdvisingAttendanceSession::where('academic_period_id', $activePeriod->id)
                    ->where('advisor_id', $assignment->advisor_id)
                    ->whereNull('closed_at')
                    ->where('expires_at', '>', now())
                    ->orderByDesc('id')
                    ->first()
                : null;

            return view('perwalian.index', compact(
                'user',
                'periods',
                'activePeriod',
                'selectedPeriodId',
                'sessionTypes',
                'assignment',
                'mandatorySessionThisPeriod',
                'academicSnapshot',
                'previousSnapshot',
                'recommendedMaxSks',
                'openAttendanceSession',
                'sessions',
                'stats'
            ));
        }

        if ($user->role === 'dosen') {
            $advisees = AcademicAdvisor::with('student:id,name,identifier,study_program,entry_year,phone_number,avatar')
                ->where('advisor_id', $user->id)
                ->get()
                ->sortBy(fn ($a) => $a->student?->name ?? '')
                ->values();

            $baseQuery = AdvisingSession::where('advisor_id', $user->id);
            $stats = [
                'advisees' => $advisees->count(),
                'total_sessions' => (clone $baseQuery)->count(),
            ];

            $sessions = AdvisingSession::with(['academicPeriod', 'student:id,name,identifier,study_program,entry_year,avatar'])
                ->where('advisor_id', $user->id)
                ->when($request->filled('period_id'), fn ($q) => $q->where('academic_period_id', $selectedPeriodId))
                ->when($request->filled('search'), function ($q) use ($request) {
                    $search = trim((string) $request->input('search'));
                    $q->whereHas('student', fn ($sq) => $sq->where('name', 'like', "%{$search}%")->orWhere('identifier', 'like', "%{$search}%"));
                })
                ->orderByDesc('session_date')
                ->orderByDesc('id')
                ->paginate(12)
                ->withQueryString();

            $adviseeIds = $advisees->pluck('student_id')->all();
            $dashboard = $this->summarizeStudents($adviseeIds, $selectedPeriodId);
            $dashboard['ews'] = $ewsService->analyze($adviseeIds, $selectedPeriodId);

            $dashboard['recent_completed'] = $selectedPeriodId
                ? AdvisingSession::with('student:id,name,identifier,entry_year,avatar')
                    ->where('advisor_id', $user->id)
                    ->where('academic_period_id', $selectedPeriodId)
                    ->orderByDesc('session_date')
                    ->orderByDesc('id')
                    ->limit(6)
                    ->get()
                : collect();

            $submittedIds = $selectedPeriodId
                ? AdvisingSession::where('academic_period_id', $selectedPeriodId)
                    ->where('session_type', AdvisingSession::TYPE_MANDATORY)
                    ->whereIn('student_id', $adviseeIds)
                    ->pluck('student_id')
                    ->all()
                : [];
            $dashboard['not_yet'] = $advisees
                ->filter(fn ($a) => $a->student && ! in_array($a->student_id, $submittedIds, true))
                ->take(6)
                ->values();

            $sessionStudentIds = $sessions->pluck('student_id')->filter()->unique()->values()->all();
            $sessionPeriodIds = $sessions->pluck('academic_period_id')->filter()->unique()->values()->all();
            $snapshotsByKey = (! empty($sessionStudentIds) && ! empty($sessionPeriodIds))
                ? StudentAcademicSnapshot::whereIn('student_id', $sessionStudentIds)
                    ->whereIn('academic_period_id', $sessionPeriodIds)
                    ->get()
                    ->keyBy(fn ($s) => $s->academic_period_id . ':' . $s->student_id)
                : collect();

            return view('perwalian.index', compact(
                'user',
                'periods',
                'activePeriod',
                'selectedPeriodId',
                'sessionTypes',
                'advisees',
                'sessions',
                'stats',
                'dashboard',
                'snapshotsByKey'
            ));
        }

        // Admin & Kaprodi Overview
        $totalStudents = User::where('role', 'mahasiswa')->where('is_active', true)->count();
        $assignedStudents = AcademicAdvisor::whereHas('student', fn ($q) => $q->where('role', 'mahasiswa')->where('is_active', true))->count();

        $periodSessionsQuery = AdvisingSession::when($selectedPeriodId, fn ($q) => $q->where('academic_period_id', $selectedPeriodId));
        $stats = [
            'total_students' => $totalStudents,
            'assigned_students' => $assignedStudents,
            'unassigned_students' => max(0, $totalStudents - $assignedStudents),
            'period_sessions' => (clone $periodSessionsQuery)->count(),
        ];

        $recentSessions = AdvisingSession::with(['academicPeriod', 'student:id,name,identifier,study_program,entry_year', 'advisor:id,name,identifier'])
            ->when($selectedPeriodId, fn ($q) => $q->where('academic_period_id', $selectedPeriodId))
            ->orderByDesc('session_date')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $dashboard = $this->summarizeStudents(null, $selectedPeriodId);
        $dashboard['ews'] = $ewsService->analyze(null, $selectedPeriodId);
        $dashboard['unassigned'] = max(0, $totalStudents - $assignedStudents);
        $dashboard['assigned'] = $assignedStudents;

        $completedIds = $selectedPeriodId
            ? AdvisingSession::where('academic_period_id', $selectedPeriodId)
                ->where('session_type', AdvisingSession::TYPE_MANDATORY)
                ->pluck('student_id')
                ->all()
            : [];
        $completedLookup = array_flip($completedIds);

        $dashboard['by_cohort'] = User::where('role', 'mahasiswa')
            ->where('is_active', true)
            ->whereNotNull('entry_year')
            ->get(['id', 'entry_year'])
            ->groupBy('entry_year')
            ->map(fn ($group, $year) => [
                'year' => $year,
                'total' => $group->count(),
                'completed' => $group->filter(fn ($s) => isset($completedLookup[$s->id]))->count(),
            ])
            ->sortByDesc('year')
            ->take(8)
            ->values();

        $dashboard['by_advisor'] = AcademicAdvisor::with('advisor:id,name')
            ->whereHas('student', fn ($q) => $q->where('role', 'mahasiswa')->where('is_active', true))
            ->get(['student_id', 'advisor_id'])
            ->groupBy('advisor_id')
            ->map(function ($group) use ($completedLookup) {
                $total = $group->count();
                $completed = $group->filter(fn ($a) => isset($completedLookup[$a->student_id]))->count();

                return [
                    'name' => $group->first()->advisor?->name ?? '-',
                    'total' => $total,
                    'completed' => $completed,
                    'rate' => $total > 0 ? round($completed / $total * 100) : 0,
                ];
            })
            ->sortBy('rate')
            ->take(6)
            ->values();

        return view('perwalian.index', compact(
            'user',
            'periods',
            'activePeriod',
            'selectedPeriodId',
            'sessionTypes',
            'stats',
            'recentSessions',
            'dashboard'
        ));
    }

    /**
     * Ringkasan status perwalian wajib, KRS (Neo Feeder), dan sebaran IPK.
     * $studentIds = null berarti seluruh mahasiswa aktif.
     */
    private function summarizeStudents(?array $studentIds, ?int $periodId): array
    {
        $total = $studentIds === null
            ? User::where('role', 'mahasiswa')->where('is_active', true)->count()
            : count($studentIds);

        $mandatory = collect();
        $snapshots = collect();

        if ($periodId) {
            $mandatory = AdvisingSession::where('academic_period_id', $periodId)
                ->where('session_type', AdvisingSession::TYPE_MANDATORY)
                ->when($studentIds !== null, fn ($q) => $q->whereIn('student_id', $studentIds))
                ->when($studentIds === null, fn ($q) => $q->whereHas('student', fn ($sq) => $sq->where('role', 'mahasiswa')->where('is_active', true)))
                ->pluck('status', 'student_id');

            $snapshots = StudentAcademicSnapshot::where('academic_period_id', $periodId)
                ->when($studentIds !== null, fn ($q) => $q->whereIn('student_id', $studentIds))
                ->when($studentIds === null, fn ($q) => $q->whereHas('student', fn ($sq) => $sq->where('role', 'mahasiswa')->where('is_active', true)))
                ->get(['student_id', 'krs_submitted', 'ipk']);
        }

        $krsYes = $snapshots->where('krs_submitted', true)->count();

        $buckets = [
            ['label' => '< 2,00', 'count' => 0],
            ['label' => '2,00 - 2,74', 'count' => 0],
            ['label' => '2,75 - 3,24', 'count' => 0],
            ['label' => '3,25 - 3,74', 'count' => 0],
            ['label' => '≥ 3,75', 'count' => 0],
        ];
        $ipkKnown = 0;
        foreach ($snapshots as $snap) {
            if ($snap->ipk === null) {
                continue;
            }
            $ipk = (float) $snap->ipk;
            $ipkKnown++;
            $idx = $ipk < 2.0 ? 0 : ($ipk < 2.75 ? 1 : ($ipk < 3.25 ? 2 : ($ipk < 3.75 ? 3 : 4)));
            $buckets[$idx]['count']++;
        }

        $completed = $mandatory->count();

        return [
            'total' => $total,
            'completed' => $completed,
            'belum' => max(0, $total - $completed),
            'krs_synced' => $snapshots->isNotEmpty(),
            'krs_yes' => $krsYes,
            'krs_no' => max(0, $total - $krsYes),
            'ipk_buckets' => $buckets,
            'ipk_known' => $ipkKnown,
        ];
    }

    public function storeSession(Request $request)
    {
        $user = Auth::user();
        if ($user->role !== 'mahasiswa') {
            abort(403);
        }

        $redirectRoute = $request->input('return_to') === 'perwalian'
            ? route('perwalian.history.index')
            : route('perwalian.index');

        $assignment = AcademicAdvisor::where('student_id', $user->id)->first();
        if (! $assignment) {
            return redirect($redirectRoute)
                ->with('error', 'Dosen Pembimbing Akademik (PA) Anda belum ditetapkan. Silakan hubungi Kaprodi atau Admin.');
        }

        $validated = $request->validate([
            'academic_period_id' => ['required', 'integer', 'exists:academic_periods,id'],
            'session_type' => ['required', 'string', Rule::in([AdvisingSession::TYPE_MANDATORY])],
            'session_date' => ['required', 'date'],
            'ips_previous' => ['nullable', 'numeric', 'min:0', 'max:4'],
            'ipk_current' => ['nullable', 'numeric', 'min:0', 'max:4'],
            'sks_planned' => ['nullable', 'integer', 'min:0', 'max:30'],
            'study_plan' => ['required', 'string', 'min:5', 'max:3000'],
            'student_notes' => ['nullable', 'string', 'max:2000'],
            'krs_proof' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:3072'],
        ]);

        $period = AcademicPeriod::findOrFail($validated['academic_period_id']);

        if ($validated['session_type'] === AdvisingSession::TYPE_MANDATORY) {
            if (! $period->hasAdvisingSchedule()) {
                return redirect($redirectRoute)
                    ->with('error', 'Jadwal perwalian semester untuk periode ini belum ditetapkan oleh Kaprodi.');
            }

            if (! $period->isAdvisingOpen()) {
                $rangeLabel = $period->advising_start_date->locale('id')->translatedFormat('d M Y')
                    . ' s.d. '
                    . $period->advising_end_date->locale('id')->translatedFormat('d M Y');

                return redirect($redirectRoute)
                    ->with('error', "Pengajuan perwalian semester hanya dibuka pada {$rangeLabel}.");
            }

            $alreadySubmittedMandatory = AdvisingSession::where('student_id', $user->id)
                ->where('academic_period_id', $period->id)
                ->where('session_type', AdvisingSession::TYPE_MANDATORY)
                ->exists();

            if ($alreadySubmittedMandatory) {
                return redirect($redirectRoute)
                    ->with('error', 'Anda sudah mengajukan Perwalian Semester pada periode ini (maksimal 1x per semester).');
            }
        }

        $krsProofPath = $request->hasFile('krs_proof')
            ? $request->file('krs_proof')->store('perwalian/krs_proofs', 'public')
            : null;

        $session = AdvisingSession::create([
            'academic_period_id' => $validated['academic_period_id'],
            'student_id' => $user->id,
            'advisor_id' => $assignment->advisor_id,
            'session_type' => $validated['session_type'],
            'session_date' => $validated['session_date'],
            'ips_previous' => $validated['ips_previous'] ?? null,
            'ipk_current' => $validated['ipk_current'] ?? null,
            'sks_planned' => $validated['sks_planned'] ?? null,
            'study_plan' => $validated['study_plan'],
            'student_notes' => $validated['student_notes'] ?? null,
            'krs_proof_path' => $krsProofPath,
            'status' => 'approved',
            'reviewed_at' => now(),
        ]);

        $session->ensureVerificationToken();

        ActivityLog::log(
            'Perwalian Akademik',
            "Mahasiswa mencatat sesi {$session->session_type_label}.",
            'Perwalian',
            $session
        );

        return redirect($redirectRoute)
            ->with('success', 'Data perwalian semester berhasil dicatat dan Kartu Kendali Perwalian siap dicetak.');
    }

    public function updateSession(Request $request, AdvisingSession $session)
    {
        $user = Auth::user();
        if ($user->role !== 'mahasiswa' || (int) $session->student_id !== (int) $user->id) {
            abort(403);
        }

        $validated = $request->validate([
            'session_date' => ['required', 'date'],
            'ips_previous' => ['nullable', 'numeric', 'min:0', 'max:4'],
            'ipk_current' => ['nullable', 'numeric', 'min:0', 'max:4'],
            'sks_planned' => ['nullable', 'integer', 'min:0', 'max:30'],
            'study_plan' => ['required', 'string', 'min:5', 'max:3000'],
            'student_notes' => ['nullable', 'string', 'max:2000'],
            'krs_proof' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:3072'],
        ]);

        $krsProofPath = $session->krs_proof_path;
        if ($request->hasFile('krs_proof')) {
            if ($krsProofPath) {
                Storage::disk('public')->delete($krsProofPath);
            }
            $krsProofPath = $request->file('krs_proof')->store('perwalian/krs_proofs', 'public');
        }

        $session->update([
            'session_date' => $validated['session_date'],
            'ips_previous' => $validated['ips_previous'] ?? null,
            'ipk_current' => $validated['ipk_current'] ?? null,
            'sks_planned' => $validated['sks_planned'] ?? null,
            'study_plan' => $validated['study_plan'],
            'student_notes' => $validated['student_notes'] ?? null,
            'krs_proof_path' => $krsProofPath,
            'status' => 'approved',
            'reviewed_at' => $session->reviewed_at ?? now(),
        ]);

        $session->ensureVerificationToken();

        ActivityLog::log(
            'Perbarui Data Perwalian',
            "Mahasiswa memperbarui sesi {$session->session_type_label}.",
            'Perwalian',
            $session
        );

        $redirectRoute = $request->input('return_to') === 'perwalian'
            ? route('perwalian.history.index')
            : route('perwalian.index');

        return redirect($redirectRoute)
            ->with('success', 'Data perwalian berhasil diperbarui.');
    }

    public function reviewSession(Request $request, AdvisingSession $session)
    {
        $user = Auth::user();
        $isManager = in_array($user->role, ['admin', 'kaprodi'], true);
        $isAssignedAdvisor = (int) $session->advisor_id === (int) $user->id && in_array($user->role, ['dosen', 'kaprodi'], true);

        if (! $isManager && ! $isAssignedAdvisor) {
            abort(403);
        }

        $validated = $request->validate([
            'advisor_notes' => ['required', 'string', 'max:2000'],
        ], [
            'advisor_notes.required' => 'Catatan atau arahan Dosen PA wajib diisi.',
        ]);

        $session->status = 'approved';
        $session->advisor_notes = $validated['advisor_notes'];
        $session->reviewed_at = now();
        $session->ensureVerificationToken();
        $session->save();

        ActivityLog::log(
            'Catatan Dosen PA',
            "Dosen PA menyimpan catatan perwalian untuk {$session->student?->name}.",
            'Perwalian',
            $session,
            [
                'catatan_pa' => $session->advisor_notes,
            ]
        );

        $redirectRoute = $request->input('redirect_to') === 'students'
            ? route('perwalian.students.index')
            : route('perwalian.index');

        return redirect($redirectRoute)
            ->with('success', 'Catatan Dosen PA berhasil disimpan.');
    }

    public function destroySession(AdvisingSession $session)
    {
        $user = Auth::user();
        if (! $user || ! in_array($user->role, ['admin', 'kaprodi'], true)) {
            abort(403);
        }

        $studentName = $session->student?->name ?? 'Mahasiswa';
        $periodName = $session->academicPeriod?->name ?? '-';

        ActivityLog::log(
            'Hapus Riwayat Perwalian',
            "Menghapus catatan perwalian {$studentName} ({$periodName}).",
            'Perwalian',
            $session
        );

        $session->delete();

        return redirect()->back()
            ->with('success', "Riwayat perwalian {$studentName} berhasil dihapus.");
    }

    public function printControlCard(Request $request, ?User $student = null)
    {
        $user = Auth::user();
        $targetStudent = $student ?? $user;

        if ($targetStudent->role !== 'mahasiswa') {
            abort(404);
        }

        if ($user->role === 'mahasiswa') {
            if ((int) $targetStudent->id !== (int) $user->id) {
                abort(403);
            }
        } elseif ($user->role === 'dosen') {
            $isAdvisee = AcademicAdvisor::where('student_id', $targetStudent->id)
                ->where('advisor_id', $user->id)
                ->exists();
            if (! $isAdvisee) {
                abort(403);
            }
        } elseif (! in_array($user->role, ['admin', 'kaprodi'], true)) {
            abort(403);
        }

        $period = $request->filled('period_id')
            ? AcademicPeriod::find($request->input('period_id'))
            : AcademicPeriod::activeFor('perwalian');

        $assignment = AcademicAdvisor::with('advisor')
            ->where('student_id', $targetStudent->id)
            ->first();

        $sessions = AdvisingSession::with(['academicPeriod', 'advisor'])
            ->where('student_id', $targetStudent->id)
            ->when($period, fn ($q) => $q->where('academic_period_id', $period->id))
            ->orderBy('session_date')
            ->orderBy('id')
            ->get();

        $latestSession = $sessions->sortByDesc('id')->first();
        $advisor = $latestSession?->advisor ?? $assignment?->advisor;

        $qrSvgBase64 = null;
        $verifyUrl = null;
        if ($latestSession) {
            $token = $latestSession->ensureVerificationToken();
            $verifyUrl = route('perwalian.verify', $token);
            try {
                $qrSvg = \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')
                    ->size(64)
                    ->margin(0)
                    ->generate($verifyUrl);
                $qrSvgBase64 = base64_encode($qrSvg);
            } catch (\Throwable $e) {
                $qrSvgBase64 = null;
            }
        }

        $hasGd = extension_loaded('gd');
        $advisorSignature = ($hasGd && $latestSession) ? ($advisor?->decrypted_signature) : null;
        $studentSignature = $hasGd ? $targetStudent->decrypted_signature : null;

        $logoBase64 = null;
        $kopBase64 = null;
        if ($hasGd) {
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
        }

        $pdf = Pdf::loadView('perwalian.pdf_control_card', [
            'student' => $targetStudent,
            'advisor' => $advisor,
            'period' => $period,
            'sessions' => $sessions,
            'approvedSession' => $latestSession,
            'advisorSignature' => $advisorSignature,
            'studentSignature' => $studentSignature,
            'qrSvgBase64' => $qrSvgBase64,
            'verifyUrl' => $verifyUrl,
            'logoBase64' => $logoBase64,
            'kopBase64' => $kopBase64,
        ])->setPaper('a4', 'portrait');

        $filename = 'Kartu_Kendali_Perwalian_' . str_replace(' ', '_', $targetStudent->identifier ?? $targetStudent->name) . '.pdf';

        return $pdf->stream($filename);
    }

    public function verifyCard(string $token)
    {
        $session = AdvisingSession::with(['student', 'advisor', 'academicPeriod'])
            ->where('verification_token', $token)
            ->first();

        if (! $session) {
            return view('verification.invalid');
        }

        return view('perwalian.verify', compact('session'));
    }

    public function students(Request $request)
    {
        $user = Auth::user();
        if (! in_array($user->role, ['dosen', 'kaprodi', 'admin'], true)) {
            abort(403);
        }

        if (! config('modules.items.perwalian.is_available', false)) {
            return redirect()->route('portal.index')
                ->with('info', 'Modul Perwalian Akademik segera hadir (Coming Soon).');
        }

        $request->session()->put('active_module', 'perwalian');

        $periods = AcademicPeriod::orderByDesc('is_active')
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get();

        $selectedPeriod = $request->filled('period_id')
            ? AcademicPeriod::find($request->input('period_id'))
            : (AcademicPeriod::activeFor('perwalian') ?? $periods->first());

        $periodId = $selectedPeriod?->id;

        $scopedBase = User::where('role', 'mahasiswa')
            ->where('is_active', true);

        if (in_array($user->role, ['admin', 'kaprodi'], true)) {
            $scopedBase->whereHas('academicAdvisorAssignment');
            if ($request->filled('advisor_id')) {
                $advisorId = (int) $request->input('advisor_id');
                $scopedBase->whereHas('academicAdvisorAssignment', fn ($q) => $q->where('advisor_id', $advisorId));
            }
        } else {
            // Dosen hanya melihat mahasiswa perwalian miliknya masing-masing
            $scopedBase->whereHas('academicAdvisorAssignment', fn ($q) => $q->where('advisor_id', $user->id));
        }

        $totalStudents = (clone $scopedBase)->count();

        if ($periodId) {
            $completedCount = (clone $scopedBase)
                ->whereHas('advisingSessions', fn ($q) => $q->where('academic_period_id', $periodId)->where('session_type', AdvisingSession::TYPE_MANDATORY))
                ->count();
            $belumCount = (clone $scopedBase)
                ->whereDoesntHave('advisingSessions', fn ($q) => $q->where('academic_period_id', $periodId)->where('session_type', AdvisingSession::TYPE_MANDATORY))
                ->count();
            $krsYesCount = (clone $scopedBase)
                ->whereHas('academicSnapshots', fn ($q) => $q->where('academic_period_id', $periodId)->where('krs_submitted', true))
                ->count();
        } else {
            $completedCount = 0;
            $belumCount = $totalStudents;
            $krsYesCount = 0;
        }

        $stats = [
            'total' => $totalStudents,
            'completed' => $completedCount,
            'belum' => $belumCount,
            'krs_yes' => $krsYesCount,
        ];

        $entryYears = (clone $scopedBase)
            ->whereNotNull('entry_year')
            ->distinct()
            ->orderByDesc('entry_year')
            ->pluck('entry_year');

        $studentsQuery = (clone $scopedBase)->with([
            'academicAdvisorAssignment.advisor:id,name,identifier',
            'academicSnapshots' => fn ($q) => $q->when($periodId, fn ($pq) => $pq->where('academic_period_id', $periodId)),
            'lmsSnapshots' => fn ($q) => $q->when($periodId, fn ($pq) => $pq->where('academic_period_id', $periodId)),
            'advisingAttendances' => fn ($q) => $q->when($periodId, fn ($pq) => $pq->where('academic_period_id', $periodId)),
            'advisingSessions' => fn ($q) => $q
                ->when($periodId, fn ($pq) => $pq->where('academic_period_id', $periodId))
                ->orderByRaw('CASE WHEN session_type = ? THEN 0 ELSE 1 END', [AdvisingSession::TYPE_MANDATORY])
                ->orderByDesc('session_date')
                ->orderByDesc('id'),
        ]);

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $studentsQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('identifier', 'like', "%{$search}%");
            });
        }

        if ($request->filled('entry_year')) {
            $studentsQuery->where('entry_year', $request->input('entry_year'));
        }

        $statusFilter = $request->input('status');
        if ($periodId && $statusFilter) {
            if ($statusFilter === 'belum') {
                $studentsQuery->whereDoesntHave('advisingSessions', fn ($q) => $q->where('academic_period_id', $periodId)->where('session_type', AdvisingSession::TYPE_MANDATORY));
            } elseif (in_array($statusFilter, ['sudah', 'approved'], true)) {
                $studentsQuery->whereHas('advisingSessions', fn ($q) => $q->where('academic_period_id', $periodId)->where('session_type', AdvisingSession::TYPE_MANDATORY));
            }
        }

        $lmsStatus = $request->input('lms_status');
        if ($periodId && $lmsStatus) {
            if ($lmsStatus === 'active') {
                $studentsQuery->whereHas('lmsSnapshots', fn ($q) => $q->where('academic_period_id', $periodId)->whereNotNull('last_access_at')->where('last_access_at', '>', now()->subDays(7)));
            } elseif ($lmsStatus === 'warning') {
                $studentsQuery->whereHas('lmsSnapshots', fn ($q) => $q->where('academic_period_id', $periodId)->whereNotNull('last_access_at')->where('last_access_at', '<=', now()->subDays(7))->where('last_access_at', '>', now()->subDays(14)));
            } elseif ($lmsStatus === 'passive') {
                $studentsQuery->whereHas('lmsSnapshots', fn ($q) => $q->where('academic_period_id', $periodId)->whereNotNull('last_access_at')->where('last_access_at', '<=', now()->subDays(14)));
            } elseif ($lmsStatus === 'never') {
                $studentsQuery->whereHas('lmsSnapshots', fn ($q) => $q->where('academic_period_id', $periodId)->whereNull('last_access_at'));
            } elseif ($lmsStatus === 'email_default') {
                $studentsQuery->whereHas('lmsSnapshots', fn ($q) => $q->where('academic_period_id', $periodId)->where('email_needs_update', true));
            }
        }

        $hasLmsSync = $periodId
            ? LmsStudentSnapshot::where('academic_period_id', $periodId)->exists()
            : false;

        $students = $studentsQuery
            ->orderByDesc('entry_year')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $hasFeederKrsSync = $periodId
            ? StudentAcademicSnapshot::where('academic_period_id', $periodId)
                ->where('krs_submitted', true)
                ->exists()
            : false;

        $pageStudentIds = $students->getCollection()->pluck('id')->all();
        $fallbackSnapshots = [];
        if (! empty($pageStudentIds)) {
            $historicalSnapshots = StudentAcademicSnapshot::with('academicPeriod:id,code')
                ->whereIn('student_id', $pageStudentIds)
                ->when($periodId, fn ($q) => $q->where('academic_period_id', '!=', $periodId))
                ->get()
                ->filter(fn ($s) => $s->ipk !== null || $s->ips !== null)
                ->groupBy('student_id');

            foreach ($historicalSnapshots as $studentId => $snaps) {
                $sorted = $snaps->sortByDesc(fn ($s) => $s->academicPeriod?->code ?? '')->values();
                $latestIpk = $sorted->first(fn ($s) => $s->ipk !== null)?->ipk;
                $latestIps = $sorted->first(fn ($s) => $s->ips !== null)?->ips;

                $fallbackSnapshots[$studentId] = [
                    'ipk' => $latestIpk !== null ? (float) $latestIpk : null,
                    'ips' => $latestIps !== null ? (float) $latestIps : null,
                    'max_sks' => $latestIps !== null
                        ? PerwalianEarlyWarningService::recommendedMaxSks((float) $latestIps)
                        : null,
                ];
            }
        }

        if ($request->header('X-Live-Filter') === '1' || $request->wantsJson()) {
            return response()->json([
                'html' => view('perwalian.partials.students_table', compact(
                    'user',
                    'selectedPeriod',
                    'students',
                    'hasFeederKrsSync',
                    'fallbackSnapshots'
                ))->render(),
                'total' => $students->total(),
                'period_name' => $selectedPeriod?->name ?? 'Belum ada periode',
                'stats' => $stats,
            ]);
        }

        $advisors = in_array($user->role, ['admin', 'kaprodi'], true)
            ? User::whereIn('role', ['dosen', 'kaprodi'])
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'identifier'])
            : collect();

        $activeAttendanceSession = ($periodId && in_array($user->role, ['dosen', 'kaprodi'], true))
            ? AdvisingAttendanceSession::where('academic_period_id', $periodId)
                ->where('advisor_id', $user->id)
                ->whereNull('closed_at')
                ->where('expires_at', '>', now())
                ->orderByDesc('id')
                ->first()
            : null;

        return view('perwalian.students', compact(
            'user',
            'periods',
            'selectedPeriod',
            'students',
            'stats',
            'entryYears',
            'advisors',
            'activeAttendanceSession',
            'hasLmsSync',
            'hasFeederKrsSync',
            'fallbackSnapshots'
        ));
    }

    public function studentKrsHistory(User $student)
    {
        if ($student->role !== 'mahasiswa') {
            abort(404);
        }

        $user = Auth::user();
        if (! $this->canViewStudentKrsHistory($user, $student)) {
            abort(403);
        }

        return response()->json([
            'student' => [
                'id' => $student->id,
                'name' => $student->name,
                'identifier' => $student->identifier ?? '-',
            ],
            'history' => $this->formatStudentKrsHistory($student),
        ]);
    }

    public function syncStudentKrsHistory(User $student, NeoFeederService $neoFeederService)
    {
        if ($student->role !== 'mahasiswa') {
            abort(404);
        }

        $user = Auth::user();
        $isManager = in_array($user->role, ['admin', 'kaprodi'], true);
        $isAssignedAdvisor = $user->role === 'dosen'
            && AcademicAdvisor::where('student_id', $student->id)
                ->where('advisor_id', $user->id)
                ->exists();

        if (! $isManager && ! $isAssignedAdvisor) {
            abort(403);
        }

        $setting = NeoFeederSetting::current();

        try {
            $summary = $neoFeederService->syncStudentHistory($setting, $student);
            $history = $this->formatStudentKrsHistory($student);

            ActivityLog::log(
                'Tarik Riwayat KRS Mahasiswa',
                "Menarik riwayat KRS {$student->name} ({$student->identifier}): {$summary['periods_synced']} periode tersinkron.",
                'Perwalian',
                $student
            );

            return response()->json([
                'message' => "Berhasil menarik riwayat {$summary['periods_synced']} semester dari Neo Feeder.",
                'summary' => $summary,
                'history' => $history,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Gagal menarik riwayat KRS dari Neo Feeder: ' . $e->getMessage(),
            ], 422);
        }
    }

    private function canViewStudentKrsHistory(?User $viewer, User $student): bool
    {
        if (! $viewer) {
            return false;
        }

        if (in_array($viewer->role, ['admin', 'kaprodi'], true)) {
            return true;
        }

        if ($viewer->role === 'mahasiswa') {
            return (int) $viewer->id === (int) $student->id;
        }

        if ($viewer->role === 'dosen') {
            return AcademicAdvisor::where('student_id', $student->id)
                ->where('advisor_id', $viewer->id)
                ->exists();
        }

        return false;
    }

    public function history(Request $request)
    {
        $user = Auth::user();
        if (! $user || ! in_array($user->role, ['mahasiswa', 'dosen', 'kaprodi', 'admin'], true)) {
            abort(403);
        }

        if (! config('modules.items.perwalian.is_available', false)) {
            return redirect()->route('portal.index')
                ->with('info', 'Modul Perwalian Akademik segera hadir (Coming Soon).');
        }

        $request->session()->put('active_module', 'perwalian');

        $periods = AcademicPeriod::orderByDesc('is_active')
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get();

        if ($user->role === 'mahasiswa') {
            $activePeriod = AcademicPeriod::activeFor('perwalian') ?? $periods->first();

            $assignment = AcademicAdvisor::with('advisor:id,name,identifier,email,phone_number,avatar')
                ->where('student_id', $user->id)
                ->first();

            $mandatorySessionThisPeriod = $activePeriod
                ? AdvisingSession::where('student_id', $user->id)
                    ->where('academic_period_id', $activePeriod->id)
                    ->where('session_type', AdvisingSession::TYPE_MANDATORY)
                    ->first()
                : null;

            $activeSessions = AdvisingSession::with(['academicPeriod', 'advisor:id,name,identifier,avatar'])
                ->where('student_id', $user->id)
                ->when($activePeriod, fn ($q) => $q->where('academic_period_id', $activePeriod->id))
                ->orderByDesc('session_date')
                ->orderByDesc('id')
                ->get();

            $advisorSchedules = ($assignment && $activePeriod)
                ? AdvisingSchedule::where('academic_period_id', $activePeriod->id)
                    ->where('advisor_id', $assignment->advisor_id)
                    ->orderBy('schedule_date')
                    ->orderBy('start_time')
                    ->get()
                : collect();

            $openAttendanceSession = ($assignment && $activePeriod)
                ? AdvisingAttendanceSession::where('academic_period_id', $activePeriod->id)
                    ->where('advisor_id', $assignment->advisor_id)
                    ->whereNull('closed_at')
                    ->where('expires_at', '>', now())
                    ->orderByDesc('id')
                    ->first()
                : null;

            $attendanceThisPeriod = $activePeriod
                ? AdvisingAttendance::where('academic_period_id', $activePeriod->id)
                    ->where('student_id', $user->id)
                    ->first()
                : null;

            $academicSnapshot = $activePeriod
                ? StudentAcademicSnapshot::where('academic_period_id', $activePeriod->id)
                    ->where('student_id', $user->id)
                    ->first()
                : null;

            $previousSnapshot = StudentAcademicSnapshot::with('academicPeriod')
                ->where('student_id', $user->id)
                ->when($activePeriod, fn ($q) => $q->where('academic_period_id', '!=', $activePeriod->id))
                ->get()
                ->filter(fn ($s) => $s->ips !== null || $s->ipk !== null)
                ->sortByDesc(fn ($s) => $s->academicPeriod?->code ?? '')
                ->first();

            $recommendedMaxSks = PerwalianEarlyWarningService::recommendedMaxSks(
                $previousSnapshot?->ips !== null
                    ? (float) $previousSnapshot->ips
                    : ($academicSnapshot?->ips !== null ? (float) $academicSnapshot->ips : null)
            );

            $totalHistoryCount = AdvisingSession::where('student_id', $user->id)->count();

            return view('perwalian.student_active', compact(
                'user',
                'periods',
                'activePeriod',
                'assignment',
                'mandatorySessionThisPeriod',
                'activeSessions',
                'advisorSchedules',
                'openAttendanceSession',
                'attendanceThisPeriod',
                'academicSnapshot',
                'previousSnapshot',
                'recommendedMaxSks',
                'totalHistoryCount'
            ));
        }

        $baseQuery = AdvisingSession::query();
        if ($user->role === 'mahasiswa') {
            $baseQuery->where('student_id', $user->id);
        } elseif ($user->role === 'dosen') {
            $baseQuery->where('advisor_id', $user->id);
        }

        if ($request->filled('period_id')) {
            $baseQuery->where('academic_period_id', (int) $request->input('period_id'));
        }

        $latestSession = (clone $baseQuery)->orderByDesc('session_date')->orderByDesc('id')->first();

        $stats = [
            'total_sessions' => (clone $baseQuery)->count(),
            'unique_periods' => (clone $baseQuery)->distinct()->count('academic_period_id'),
            'with_advisor_notes' => (clone $baseQuery)->whereNotNull('advisor_notes')->where('advisor_notes', '!=', '')->count(),
            'unique_students' => $user->role === 'mahasiswa'
                ? 1
                : (clone $baseQuery)->distinct()->count('student_id'),
            'latest_date' => $latestSession?->session_date?->locale('id')->translatedFormat('d M Y') ?? '-',
        ];

        $isManager = in_array($user->role, ['admin', 'kaprodi'], true);

        $sessionsQuery = AdvisingSession::with([
            'academicPeriod',
            'student:id,name,identifier,study_program,entry_year,avatar',
            'advisor:id,name,identifier,avatar',
        ]);

        if ($user->role === 'mahasiswa') {
            $sessionsQuery->where('student_id', $user->id);
        } elseif ($user->role === 'dosen') {
            $sessionsQuery->where('advisor_id', $user->id);
        }

        if ($request->filled('period_id')) {
            $sessionsQuery->where('academic_period_id', (int) $request->input('period_id'));
        }

        if ($isManager && $request->filled('advisor_id')) {
            $sessionsQuery->where('advisor_id', (int) $request->input('advisor_id'));
        }

        if ($user->role !== 'mahasiswa' && $request->filled('entry_year')) {
            $entryYear = $request->input('entry_year');
            $sessionsQuery->whereHas('student', fn ($sq) => $sq->where('entry_year', $entryYear));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $sessionsQuery->where(function ($q) use ($search, $user) {
                $q->where('study_plan', 'like', "%{$search}%")
                    ->orWhere('advisor_notes', 'like', "%{$search}%");
                if ($user->role === 'mahasiswa') {
                    $q->orWhere('student_notes', 'like', "%{$search}%");
                } else {
                    $q->orWhereHas('student', fn ($sq) => $sq->where('name', 'like', "%{$search}%")->orWhere('identifier', 'like', "%{$search}%"));
                }
            });
        }

        $sessions = $sessionsQuery
            ->orderByDesc('session_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $advisors = $isManager
            ? User::whereIn('role', ['dosen', 'kaprodi'])
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'identifier'])
            : collect();

        $entryYears = $user->role !== 'mahasiswa'
            ? User::where('role', 'mahasiswa')
                ->where('is_active', true)
                ->whereNotNull('entry_year')
                ->distinct()
                ->orderByDesc('entry_year')
                ->pluck('entry_year')
            : collect();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'html' => view('perwalian.partials.history_results', compact('user', 'sessions'))->render(),
                'stats' => $stats,
                'total' => $sessions->total(),
                'period_filtered' => $request->filled('period_id'),
            ]);
        }

        return view('perwalian.history', compact(
            'user',
            'periods',
            'sessions',
            'stats',
            'advisors',
            'entryYears'
        ));
    }

    public function academicHistory(Request $request)
    {
        $user = $request->user();
        abort_unless($user && $user->role === 'mahasiswa', 403);

        $activeAcademicPeriod = AcademicPeriod::activeFor('perwalian');
        $academicSnapshots = StudentAcademicSnapshot::with('academicPeriod')
            ->where('student_id', $user->id)
            ->get()
            ->filter(fn ($s) => $s->krs_submitted || $s->ips !== null || $s->ipk !== null || (bool) $s->academicPeriod?->is_active)
            ->sortByDesc(fn ($s) => $s->academicPeriod?->code ?? '')
            ->values();

        $periods = AcademicPeriod::orderByDesc('is_active')
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get();

        $advisingTotalCount = AdvisingSession::where('student_id', $user->id)->count();

        $advisingQuery = AdvisingSession::with([
            'academicPeriod',
            'advisor:id,name,identifier,avatar',
        ])->where('student_id', $user->id);

        if ($request->filled('period_id')) {
            $advisingQuery->where('academic_period_id', (int) $request->input('period_id'));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $advisingQuery->where(function ($q) use ($search) {
                $q->where('study_plan', 'like', "%{$search}%")
                    ->orWhere('advisor_notes', 'like', "%{$search}%")
                    ->orWhere('student_notes', 'like', "%{$search}%");
            });
        }

        $advisingSessions = $advisingQuery
            ->orderByDesc('session_date')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'riwayat_page')
            ->withQueryString();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'html' => view('perwalian.partials.history_results', [
                    'user' => $user,
                    'sessions' => $advisingSessions,
                ])->render(),
                'total' => $advisingSessions->total(),
                'total_all' => $advisingTotalCount,
            ]);
        }

        return view('perwalian.academic_history', [
            'user' => $user,
            'academicSnapshots' => $academicSnapshots,
            'activeAcademicPeriod' => $activeAcademicPeriod,
            'periods' => $periods,
            'advisingSessions' => $advisingSessions,
            'advisingTotalCount' => $advisingTotalCount,
        ]);
    }

    public function exportExcel(Request $request, PerwalianEarlyWarningService $ewsService)
    {
        $payload = $this->buildExportPayload($request, $ewsService);
        $slug = $payload['period']?->code ?? 'semua';

        return Excel::download(
            new PerwalianReportExport($payload['rows']),
            "rekap-perwalian-{$slug}.xlsx"
        );
    }

    public function exportPdf(Request $request, PerwalianEarlyWarningService $ewsService)
    {
        $payload = $this->buildExportPayload($request, $ewsService);
        $slug = $payload['period']?->code ?? 'semua';

        $logoBase64 = null;
        if (extension_loaded('gd')) {
            foreach ([
                public_path('logo_unsub.png'),
                base_path('logo_unsub.png'),
                public_path('images/logo_unsub.png'),
            ] as $candidate) {
                if (is_file($candidate) && is_readable($candidate)) {
                    $logoBase64 = base64_encode(file_get_contents($candidate));
                    break;
                }
            }
        }

        $pdf = Pdf::loadView('perwalian.report_pdf', [
            'period' => $payload['period'],
            'rows' => $payload['rows'],
            'scopeLabel' => $payload['scopeLabel'],
            'logoBase64' => $logoBase64,
        ])->setPaper('a4', 'landscape');

        return $pdf->stream("rekap-perwalian-{$slug}.pdf");
    }

    private function buildExportPayload(Request $request, PerwalianEarlyWarningService $ewsService): array
    {
        $user = Auth::user();
        if (! $user || ! in_array($user->role, ['dosen', 'kaprodi', 'admin'], true)) {
            abort(403);
        }

        $period = $request->filled('period_id')
            ? AcademicPeriod::find((int) $request->input('period_id'))
            : AcademicPeriod::activeFor('perwalian');

        $isAdmin = in_array($user->role, ['admin', 'kaprodi'], true);
        $advisorFilterId = $isAdmin
            ? ($request->filled('advisor_id') ? (int) $request->input('advisor_id') : null)
            : $user->id;

        $assignmentsQuery = AcademicAdvisor::with([
            'student:id,name,identifier,entry_year,study_program,is_active',
            'advisor:id,name',
        ])->whereHas('student', function ($q) use ($request) {
            $q->where('role', 'mahasiswa')->where('is_active', true);
            if ($request->filled('entry_year')) {
                $q->where('entry_year', (int) $request->input('entry_year'));
            }
            if ($request->filled('search')) {
                $search = trim((string) $request->input('search'));
                $q->where(fn ($sq) => $sq->where('name', 'like', "%{$search}%")->orWhere('identifier', 'like', "%{$search}%"));
            }
        });

        if ($advisorFilterId !== null) {
            $assignmentsQuery->where('advisor_id', $advisorFilterId);
        }

        $assignments = $assignmentsQuery->get()
            ->sortBy(fn ($a) => $a->student?->identifier ?? '')
            ->values();

        $studentIds = $assignments->pluck('student_id')->all();

        $sessionsByStudent = ($period && ! empty($studentIds))
            ? AdvisingSession::where('academic_period_id', $period->id)
                ->where('session_type', AdvisingSession::TYPE_MANDATORY)
                ->whereIn('student_id', $studentIds)
                ->get()
                ->keyBy('student_id')
            : collect();

        $snapshotsByStudent = ($period && ! empty($studentIds))
            ? StudentAcademicSnapshot::where('academic_period_id', $period->id)
                ->whereIn('student_id', $studentIds)
                ->get()
                ->keyBy('student_id')
            : collect();

        $ews = $ewsService->analyze($studentIds, $period?->id);
        $ewsByStudent = $ews['by_student'];
        $statusFilter = $request->input('status');
        if ($statusFilter === 'approved') {
            $statusFilter = 'sudah';
        }

        $rows = $assignments->map(function ($assignment) use ($sessionsByStudent, $snapshotsByStudent, $ewsByStudent) {
            $student = $assignment->student;
            $session = $sessionsByStudent->get($student->id);
            $snap = $snapshotsByStudent->get($student->id);
            $ewsRow = $ewsByStudent[$student->id] ?? null;

            $statusCode = $session ? 'sudah' : 'belum';
            $statusLabel = $session ? 'Sudah Perwalian' : 'Belum Perwalian';

            return [
                'status_code' => $statusCode,
                'nim' => $student->identifier ?? '-',
                'name' => $student->name,
                'entry_year' => $student->entry_year ?? '-',
                'advisor_name' => $assignment->advisor?->name ?? '-',
                'advising_status' => $statusLabel,
                'krs_status' => $snap ? ($snap->krs_submitted ? 'Sudah KRS' : 'Belum KRS') : 'Belum Sinkron',
                'krs_sks' => $snap?->krs_total_sks ?? '-',
                'ips' => $snap?->ips !== null ? number_format((float) $snap->ips, 2) : '-',
                'ipk' => $snap?->ipk !== null ? number_format((float) $snap->ipk, 2) : '-',
                'ews_notes' => $ewsRow ? $ewsRow['reason_labels'] : '-',
            ];
        })->when($statusFilter, fn ($col) => $col->where('status_code', $statusFilter))->values();

        return [
            'period' => $period,
            'rows' => $rows,
            'scopeLabel' => $isAdmin ? 'Seluruh Mahasiswa Perwalian' : ('Mahasiswa Bimbingan ' . $user->name),
        ];
    }

    private function formatStudentKrsHistory(User $student): array
    {
        return StudentAcademicSnapshot::with('academicPeriod')
            ->where('student_id', $student->id)
            ->get()
            ->filter(fn ($s) => $s->krs_submitted || $s->ips !== null || $s->ipk !== null || (bool) $s->academicPeriod?->is_active)
            ->sortByDesc(fn ($s) => $s->academicPeriod?->code ?? '')
            ->values()
            ->map(function ($snap) {
                $krsList = is_array($snap->krs_courses) ? array_values($snap->krs_courses) : [];
                $khsList = is_array($snap->khs_courses) ? array_values($snap->khs_courses) : [];

                if (! empty($khsList) && ! empty($krsList)) {
                    $krsByCode = [];
                    $krsByName = [];
                    foreach ($krsList as $idx => $kr) {
                        $cKey = strtoupper(trim((string) ($kr['kode'] ?? '')));
                        $nKey = preg_replace('/\s+/', ' ', mb_strtolower(trim((string) ($kr['nama'] ?? ''))));
                        if ($cKey !== '') {
                            $krsByCode[$cKey] = ['idx' => $idx, 'course' => $kr];
                        }
                        if ($nKey !== '') {
                            $krsByName[$nKey] = ['idx' => $idx, 'course' => $kr];
                        }
                    }

                    $matchedKrsIndices = [];
                    $merged = [];
                    foreach ($khsList as $course) {
                        $cKey = strtoupper(trim((string) ($course['kode'] ?? '')));
                        $nKey = preg_replace('/\s+/', ' ', mb_strtolower(trim((string) ($course['nama'] ?? ''))));
                        $hit = ($cKey !== '' ? ($krsByCode[$cKey] ?? null) : null) ?? ($nKey !== '' ? ($krsByName[$nKey] ?? null) : null);
                        if ($hit) {
                            $matchedKrsIndices[$hit['idx']] = true;
                            $match = $hit['course'];
                            if (empty($course['kode']) && ! empty($match['kode'])) {
                                $course['kode'] = $match['kode'];
                            }
                            if (empty($course['kelas']) && ! empty($match['kelas'])) {
                                $course['kelas'] = $match['kelas'];
                            }
                            if (empty($course['sks']) && ! empty($match['sks'])) {
                                $course['sks'] = $match['sks'];
                            }
                        }
                        $merged[] = $course;
                    }

                    foreach ($krsList as $idx => $kr) {
                        if (! isset($matchedKrsIndices[$idx])) {
                            $merged[] = $kr;
                        }
                    }
                } else {
                    $merged = ! empty($khsList) ? $khsList : $krsList;
                }

                $courses = array_map(function ($course) {
                    $huruf = isset($course['nilai_huruf']) && trim((string) $course['nilai_huruf']) !== ''
                        ? strtoupper(trim((string) $course['nilai_huruf']))
                        : null;
                    $indeks = isset($course['nilai_indeks']) && is_numeric($course['nilai_indeks'])
                        ? (float) $course['nilai_indeks']
                        : null;
                    $isFailed = array_key_exists('is_failed', $course)
                        ? (bool) $course['is_failed']
                        : ($huruf !== null || $indeks !== null ? NeoFeederService::isFailingGrade($huruf, $indeks) : false);

                    return array_merge($course, [
                        'nilai_huruf' => $huruf,
                        'is_failed' => $isFailed,
                    ]);
                }, $merged);

                return [
                    'id' => $snap->id,
                    'period_id' => $snap->academic_period_id,
                    'period_code' => $snap->academicPeriod?->code ?? '',
                    'period_name' => $snap->academicPeriod?->name ?? ('Periode #' . $snap->academic_period_id),
                    'submitted' => (bool) $snap->krs_submitted,
                    'totalSks' => (int) ($snap->krs_total_sks ?? 0),
                    'courseCount' => (int) ($snap->krs_course_count ?? 0),
                    'ips' => $snap->ips !== null ? number_format((float) $snap->ips, 2) : null,
                    'ipk' => $snap->ipk !== null ? number_format((float) $snap->ipk, 2) : null,
                    'sksTotal' => $snap->sks_total,
                    'sksLulus' => $snap->sks_lulus,
                    'failedCourseCount' => (int) ($snap->failed_course_count ?? 0),
                    'akmStatus' => $snap->akm_status ?? 'Aktif',
                    'courses' => array_values($courses),
                    'syncedAt' => $snap->synced_at?->locale('id')->translatedFormat('d M Y H:i'),
                ];
            })
            ->all();
    }
}

<?php

namespace App\Http\Controllers;

use App\Exports\AcademicAdvisorsExport;
use App\Exports\AcademicAdvisorTemplateExport;
use App\Imports\AcademicAdvisorsImport;
use App\Models\AcademicAdvisor;
use App\Models\AcademicPeriod;
use App\Models\ActivityLog;
use App\Models\AdvisingSchedule;
use App\Models\AdvisingSession;
use App\Models\StudentAcademicSnapshot;
use App\Models\User;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class PerwalianAdminController extends Controller
{
    private function authorizeManager(): void
    {
        if (! in_array(Auth::user()?->role, ['admin', 'kaprodi'], true)) {
            abort(403);
        }
    }

    public function assignments(Request $request)
    {
        $this->authorizeManager();

        $request->session()->put('active_module', 'perwalian');

        $studentsQuery = User::where('role', 'mahasiswa')
            ->where('is_active', true)
            ->with('academicAdvisorAssignment.advisor:id,name,identifier');

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $studentsQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('identifier', 'like', "%{$search}%");
            });
        }

        if ($request->filled('study_program')) {
            $studentsQuery->where('study_program', $request->input('study_program'));
        }

        if ($request->filled('entry_year')) {
            $studentsQuery->where('entry_year', $request->input('entry_year'));
        }

        if ($request->input('assignment_status') === 'assigned') {
            $studentsQuery->whereHas('academicAdvisorAssignment');
        } elseif ($request->input('assignment_status') === 'unassigned') {
            $studentsQuery->whereDoesntHave('academicAdvisorAssignment');
        }

        $students = $studentsQuery
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $advisors = User::whereIn('role', ['dosen', 'kaprodi'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'identifier']);

        $studyPrograms = User::where('role', 'mahasiswa')
            ->where('is_active', true)
            ->whereNotNull('study_program')
            ->where('study_program', '!=', '')
            ->distinct()
            ->orderBy('study_program')
            ->pluck('study_program');

        $entryYears = User::where('role', 'mahasiswa')
            ->where('is_active', true)
            ->whereNotNull('entry_year')
            ->distinct()
            ->orderByDesc('entry_year')
            ->pluck('entry_year');

        $totalStudents = User::where('role', 'mahasiswa')->where('is_active', true)->count();
        $assignedCount = AcademicAdvisor::whereHas('student', fn ($q) => $q->where('role', 'mahasiswa')->where('is_active', true))->count();

        $stats = [
            'total' => $totalStudents,
            'assigned' => $assignedCount,
            'unassigned' => max(0, $totalStudents - $assignedCount),
        ];

        return view('perwalian.assignments', compact(
            'students',
            'advisors',
            'studyPrograms',
            'entryYears',
            'stats'
        ));
    }

    public function assign(Request $request)
    {
        $this->authorizeManager();

        $validated = $request->validate([
            'student_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'mahasiswa')],
            'advisor_id' => ['required', 'integer', Rule::exists('users', 'id')->whereIn('role', ['dosen', 'kaprodi'])],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $student = User::findOrFail($validated['student_id']);
        $advisor = User::findOrFail($validated['advisor_id']);

        $assignment = AcademicAdvisor::updateOrCreate(
            ['student_id' => $student->id],
            [
                'advisor_id' => $advisor->id,
                'assigned_by' => Auth::id(),
                'assigned_at' => now(),
                'notes' => $validated['notes'] ?? null,
            ]
        );

        ActivityLog::log(
            'Tetapkan Dosen PA',
            "Menetapkan {$advisor->name} sebagai Dosen PA untuk {$student->name} ({$student->identifier}).",
            'Perwalian',
            $assignment
        );

        return redirect()->back()
            ->with('success', "Dosen PA untuk {$student->name} berhasil ditetapkan ({$advisor->name}).");
    }

    public function importAssignments(Request $request)
    {
        $this->authorizeManager();

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:5120'],
        ]);

        $import = new AcademicAdvisorsImport(Auth::id());
        Excel::import($import, $request->file('file'));

        ActivityLog::log(
            'Import Penetapan Dosen PA',
            "Mengimpor penetapan Dosen PA: {$import->imported} berhasil, {$import->skipped} dilewati.",
            'Perwalian'
        );

        $redirect = redirect()->route('perwalian.assignments.index')
            ->with('success', "Import selesai: {$import->imported} mahasiswa berhasil dipetakan, {$import->skipped} baris dilewati.");

        if (! empty($import->errors)) {
            $redirect->with('import_errors', $import->errors);
        }

        return $redirect;
    }

    public function downloadTemplate()
    {
        $this->authorizeManager();

        return Excel::download(
            new AcademicAdvisorTemplateExport(),
            'template_penetapan_dosen_pa.xlsx'
        );
    }

    public function exportAssignments(Request $request)
    {
        $this->authorizeManager();

        $export = new AcademicAdvisorsExport(
            search: $request->input('search'),
            studyProgram: $request->input('study_program'),
            entryYear: $request->input('entry_year'),
            assignmentStatus: $request->input('assignment_status'),
        );

        return Excel::download(
            $export,
            'penetapan_dosen_pa_' . now()->format('Y-m-d') . '.xlsx'
        );
    }

    public function schedule(Request $request)
    {
        $user = Auth::user();
        if (! $user || ! in_array($user->role, ['admin', 'kaprodi', 'dosen', 'mahasiswa'], true)) {
            abort(403);
        }

        $request->session()->put('active_module', 'perwalian');

        $periods = AcademicPeriod::orderByDesc('is_active')
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get();

        $activePeriod = AcademicPeriod::active() ?? $periods->first();
        $selectedPeriod = $request->filled('period_id')
            ? $periods->firstWhere('id', (int) $request->input('period_id'))
            : $activePeriod;

        $advisors = User::whereIn('role', ['dosen', 'kaprodi'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'identifier']);

        $advisorSchedules = AdvisingSchedule::with(['advisor:id,name,identifier', 'academicPeriod:id,name,code,is_active'])
            ->when($selectedPeriod, fn ($q) => $q->where('academic_period_id', $selectedPeriod->id))
            ->when($request->filled('advisor_id'), fn ($q) => $q->where('advisor_id', (int) $request->input('advisor_id')))
            ->when($request->filled('class_type'), fn ($q) => $q->where('class_type', $request->input('class_type')))
            ->when($request->filled('delivery_mode'), fn ($q) => $q->where('delivery_mode', $request->input('delivery_mode')))
            ->orderBy('schedule_date')
            ->orderBy('start_time')
            ->orderBy('id')
            ->get();

        $myAdvisorAssignment = null;
        $myAdvisorSchedules = collect();

        if ($user->role === 'mahasiswa') {
            $myAdvisorAssignment = AcademicAdvisor::with('advisor:id,name,identifier,email,phone_number')
                ->where('student_id', $user->id)
                ->first();

            if ($myAdvisorAssignment?->advisor_id) {
                $myAdvisorSchedules = $advisorSchedules
                    ->where('advisor_id', $myAdvisorAssignment->advisor_id)
                    ->values();
            }
        } elseif ($user->role === 'dosen') {
            $myAdvisorSchedules = $advisorSchedules
                ->where('advisor_id', $user->id)
                ->values();
        }

        $isManager = in_array($user->role, ['admin', 'kaprodi'], true);
        $sessionCounts = $isManager
            ? AdvisingSession::query()
                ->where('session_type', AdvisingSession::TYPE_MANDATORY)
                ->get(['academic_period_id', 'status'])
                ->groupBy('academic_period_id')
                ->map(fn ($group) => [
                    'total' => $group->count(),
                    'approved' => $group->where('status', 'approved')->count(),
                ])
            : collect();

        $adviseesByAdvisor = [];
        if ($isManager || $user->role === 'dosen') {
            $advisorIds = $isManager
                ? $advisorSchedules->pluck('advisor_id')->unique()->values()->all()
                : [$user->id];

            $periodSessionsByStudent = $selectedPeriod
                ? AdvisingSession::where('academic_period_id', $selectedPeriod->id)
                    ->whereIn('advisor_id', $advisorIds)
                    ->orderByDesc('id')
                    ->get(['student_id', 'session_type', 'status', 'advisor_notes'])
                    ->groupBy('student_id')
                : collect();

            if (! empty($advisorIds)) {
                $adviseesByAdvisor = AcademicAdvisor::with('student:id,name,identifier,entry_year,is_active')
                    ->whereIn('advisor_id', $advisorIds)
                    ->whereHas('student', fn ($q) => $q->where('role', 'mahasiswa')->where('is_active', true))
                    ->get()
                    ->groupBy('advisor_id')
                    ->map(fn ($group) => $group
                        ->sortBy(fn ($a) => $a->student?->name ?? '')
                        ->values()
                        ->map(function ($a) use ($periodSessionsByStudent) {
                            $stSessions = $periodSessionsByStudent->get($a->student_id) ?? collect();
                            $mandatory = $stSessions->firstWhere('session_type', AdvisingSession::TYPE_MANDATORY);

                            return [
                                'id' => $a->student_id,
                                'name' => $a->student?->name ?? '-',
                                'identifier' => $a->student?->identifier ?? '-',
                                'entry_year' => $a->student?->entry_year ?? '-',
                                'mandatory_status' => $mandatory?->status,
                                'existing_notes' => $mandatory?->advisor_notes,
                            ];
                        })
                        ->all()
                    )
                    ->all();
            }
        }

        return view('perwalian.schedule', compact(
            'user',
            'isManager',
            'periods',
            'activePeriod',
            'selectedPeriod',
            'advisors',
            'advisorSchedules',
            'myAdvisorAssignment',
            'myAdvisorSchedules',
            'sessionCounts',
            'adviseesByAdvisor'
        ));
    }

    public function storeScheduleNote(Request $request, AdvisingSchedule $schedule)
    {
        $user = Auth::user();
        $isManager = in_array($user?->role, ['admin', 'kaprodi'], true);
        $isScheduleAdvisor = $user?->role === 'dosen' && (int) $schedule->advisor_id === (int) $user->id;

        if (! $isManager && ! $isScheduleAdvisor) {
            abort(403);
        }

        $validated = $request->validate([
            'student_id' => [
                'required',
                'integer',
                Rule::exists('academic_advisors', 'student_id')->where(fn ($q) => $q->where('advisor_id', $schedule->advisor_id)),
            ],
            'session_type' => ['required', 'string', Rule::in([AdvisingSession::TYPE_MANDATORY, AdvisingSession::TYPE_CONSULTATION])],
            'study_plan' => ['nullable', 'string', 'max:3000'],
            'advisor_notes' => ['required', 'string', 'min:3', 'max:2000'],
        ]);

        $student = User::findOrFail($validated['student_id']);
        $snapshot = StudentAcademicSnapshot::where('academic_period_id', $schedule->academic_period_id)
            ->where('student_id', $student->id)
            ->first();

        $prevSnapshot = StudentAcademicSnapshot::with('academicPeriod')
            ->where('student_id', $student->id)
            ->where('academic_period_id', '!=', $schedule->academic_period_id)
            ->get()
            ->filter(fn ($s) => $s->ips !== null)
            ->sortByDesc(fn ($s) => $s->academicPeriod?->code ?? '')
            ->first();

        $ipsPrevious = $prevSnapshot?->ips ?? $snapshot?->ips;
        $ipkCurrent = $snapshot?->ipk;
        $sksPlanned = $snapshot && $snapshot->krs_total_sks > 0 ? $snapshot->krs_total_sks : null;

        $session = null;
        if ($validated['session_type'] === AdvisingSession::TYPE_MANDATORY) {
            $session = AdvisingSession::where('academic_period_id', $schedule->academic_period_id)
                ->where('student_id', $student->id)
                ->where('session_type', AdvisingSession::TYPE_MANDATORY)
                ->first();
        }

        $defaultStudyPlan = trim((string) ($validated['study_plan'] ?? '')) !== ''
            ? trim((string) $validated['study_plan'])
            : "Perwalian terjadwal ({$schedule->day_name}, {$schedule->schedule_date->locale('id')->translatedFormat('d M Y')} · {$schedule->time_range} · Kelas {$schedule->class_type_label} / {$schedule->delivery_mode_label})";

        if ($session) {
            $session->update([
                'advisor_id' => $schedule->advisor_id,
                'session_date' => $schedule->schedule_date,
                'ips_previous' => $session->ips_previous ?? $ipsPrevious,
                'ipk_current' => $session->ipk_current ?? $ipkCurrent,
                'sks_planned' => $session->sks_planned ?? $sksPlanned,
                'study_plan' => $session->study_plan ?: $defaultStudyPlan,
                'advisor_notes' => $validated['advisor_notes'],
                'status' => 'approved',
                'reviewed_at' => now(),
            ]);
        } else {
            $session = AdvisingSession::create([
                'academic_period_id' => $schedule->academic_period_id,
                'student_id' => $student->id,
                'advisor_id' => $schedule->advisor_id,
                'session_type' => $validated['session_type'],
                'session_date' => $schedule->schedule_date,
                'ips_previous' => $ipsPrevious,
                'ipk_current' => $ipkCurrent,
                'sks_planned' => $sksPlanned,
                'study_plan' => $defaultStudyPlan,
                'advisor_notes' => $validated['advisor_notes'],
                'status' => 'approved',
                'reviewed_at' => now(),
            ]);
        }

        $session->ensureVerificationToken();

        ActivityLog::log(
            'Isi Catatan Perwalian dari Jadwal',
            "Mencatat hasil perwalian {$student->name} ({$student->identifier}) pada jadwal {$schedule->day_name}, {$schedule->schedule_date->format('Y-m-d')} dan langsung masuk ke Kartu Perwalian.",
            'Perwalian',
            $session
        );

        return redirect()->route('perwalian.schedule.index', ['period_id' => $schedule->academic_period_id])
            ->with('success', "Catatan perwalian untuk {$student->name} berhasil disimpan dan otomatis masuk ke Kartu Perwalian.");
    }

    public function storeAdvisorSchedule(Request $request)
    {
        $this->authorizeManager();

        $validated = $this->validateAdvisorSchedule($request);
        $schedule = AdvisingSchedule::create(array_merge($validated, [
            'created_by' => Auth::id(),
        ]));
        $schedule->load(['advisor:id,name', 'academicPeriod:id,name']);

        ActivityLog::log(
            'Tambah Jadwal Perwalian Dosen PA',
            "Menambahkan jadwal perwalian {$schedule->advisor?->name} ({$schedule->day_name}, {$schedule->schedule_date->format('Y-m-d')} {$schedule->time_range}, {$schedule->class_type_label}, {$schedule->delivery_mode_label}).",
            'Perwalian',
            $schedule
        );

        return redirect()->route('perwalian.schedule.index', ['period_id' => $schedule->academic_period_id])
            ->with('success', "Jadwal perwalian {$schedule->advisor?->name} berhasil ditambahkan.");
    }

    public function updateAdvisorSchedule(Request $request, AdvisingSchedule $schedule)
    {
        $this->authorizeManager();

        $validated = $this->validateAdvisorSchedule($request);
        $schedule->update($validated);
        $schedule->load(['advisor:id,name', 'academicPeriod:id,name']);

        ActivityLog::log(
            'Perbarui Jadwal Perwalian Dosen PA',
            "Memperbarui jadwal perwalian {$schedule->advisor?->name} ({$schedule->day_name}, {$schedule->schedule_date->format('Y-m-d')} {$schedule->time_range}).",
            'Perwalian',
            $schedule
        );

        return redirect()->route('perwalian.schedule.index', ['period_id' => $schedule->academic_period_id])
            ->with('success', "Jadwal perwalian {$schedule->advisor?->name} berhasil diperbarui.");
    }

    public function destroyAdvisorSchedule(AdvisingSchedule $schedule)
    {
        $this->authorizeManager();

        $periodId = $schedule->academic_period_id;
        $advisorName = $schedule->advisor?->name ?? 'Dosen PA';

        ActivityLog::log(
            'Hapus Jadwal Perwalian Dosen PA',
            "Menghapus jadwal perwalian {$advisorName} pada {$schedule->schedule_date?->format('Y-m-d')}.",
            'Perwalian',
            $schedule
        );

        $schedule->delete();

        return redirect()->route('perwalian.schedule.index', ['period_id' => $periodId])
            ->with('success', "Jadwal perwalian {$advisorName} berhasil dihapus.");
    }

    private function validateAdvisorSchedule(Request $request): array
    {
        return $request->validate([
            'academic_period_id' => ['required', 'integer', 'exists:academic_periods,id'],
            'advisor_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(fn ($q) => $q->whereIn('role', ['dosen', 'kaprodi'])->where('is_active', true)),
            ],
            'schedule_date' => ['required', 'date'],
            'start_time' => ['required', 'string', 'max:10'],
            'end_time' => ['nullable', 'string', 'max:10'],
            'class_type' => ['required', 'string', Rule::in(array_keys(AdvisingSchedule::CLASS_TYPES))],
            'delivery_mode' => ['required', 'string', Rule::in(array_keys(AdvisingSchedule::DELIVERY_MODES))],
            'location_or_link' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
    }

    public function updateSchedule(Request $request)
    {
        $this->authorizeManager();

        $validated = $request->validate([
            'academic_period_id' => ['required', 'integer', 'exists:academic_periods,id'],
            'advising_start_date' => ['nullable', 'date'],
            'advising_end_date' => ['nullable', 'date', 'required_with:advising_start_date', 'after_or_equal:advising_start_date'],
            'advising_notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'advising_end_date.required_with' => 'Tanggal selesai jadwal perwalian wajib diisi apabila tanggal mulai diisi.',
            'advising_end_date.after_or_equal' => 'Tanggal selesai jadwal perwalian harus sama atau setelah tanggal mulai.',
        ]);

        $period = AcademicPeriod::findOrFail($validated['academic_period_id']);
        $period->update([
            'advising_start_date' => $validated['advising_start_date'] ?: null,
            'advising_end_date' => $validated['advising_start_date'] ? ($validated['advising_end_date'] ?? null) : null,
            'advising_notes' => $validated['advising_notes'] ?? null,
        ]);

        $scheduleLabel = $period->hasAdvisingSchedule()
            ? $period->advising_start_date->format('Y-m-d') . ' s.d. ' . $period->advising_end_date->format('Y-m-d')
            : 'Dikosongkan';

        ActivityLog::log(
            'Atur Jadwal Perwalian',
            "Memperbarui jadwal perwalian periode {$period->name}: {$scheduleLabel}.",
            'Perwalian',
            $period
        );

        return redirect()->back()
            ->with('success', "Jadwal perwalian untuk periode {$period->name} berhasil disimpan.");
    }

    public function monitoring(Request $request)
    {
        $this->authorizeManager();

        $request->session()->put('active_module', 'perwalian');

        $periods = AcademicPeriod::orderByDesc('is_active')
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get();

        $selectedPeriod = $request->filled('period_id')
            ? AcademicPeriod::find($request->input('period_id'))
            : (AcademicPeriod::active() ?? $periods->first());

        $periodId = $selectedPeriod?->id;

        $studentsQuery = User::where('role', 'mahasiswa')
            ->where('is_active', true)
            ->with([
                'academicAdvisorAssignment.advisor:id,name,identifier',
                'academicSnapshots' => fn ($q) => $q->when($periodId, fn ($pq) => $pq->where('academic_period_id', $periodId)),
                'advisingSessions' => fn ($q) => $q
                    ->when($periodId, fn ($pq) => $pq->where('academic_period_id', $periodId))
                    ->orderByRaw("CASE WHEN session_type = ? THEN 0 ELSE 1 END", [AdvisingSession::TYPE_MANDATORY])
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

        if ($request->filled('study_program')) {
            $studentsQuery->where('study_program', $request->input('study_program'));
        }

        if ($request->filled('entry_year')) {
            $studentsQuery->where('entry_year', $request->input('entry_year'));
        }

        if ($request->filled('advisor_id')) {
            $advisorId = (int) $request->input('advisor_id');
            $studentsQuery->whereHas('academicAdvisorAssignment', fn ($q) => $q->where('advisor_id', $advisorId));
        }

        $statusFilter = $request->input('status');
        if ($periodId && $statusFilter) {
            if ($statusFilter === 'belum') {
                $studentsQuery->whereDoesntHave('advisingSessions', fn ($q) => $q->where('academic_period_id', $periodId)->where('session_type', AdvisingSession::TYPE_MANDATORY));
            } elseif (in_array($statusFilter, ['pending', 'approved', 'revision'], true)) {
                $studentsQuery->whereHas('advisingSessions', fn ($q) => $q->where('academic_period_id', $periodId)->where('session_type', AdvisingSession::TYPE_MANDATORY)->where('status', $statusFilter));
            }
        }

        $students = $studentsQuery
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        // Period KPI summary across active students (mandatory semester advising)
        $activeStudentsBase = User::where('role', 'mahasiswa')->where('is_active', true);
        $totalStudents = (clone $activeStudentsBase)->count();

        if ($periodId) {
            $belumCount = (clone $activeStudentsBase)
                ->whereDoesntHave('advisingSessions', fn ($q) => $q->where('academic_period_id', $periodId)->where('session_type', AdvisingSession::TYPE_MANDATORY))
                ->count();
            $approvedCount = (clone $activeStudentsBase)
                ->whereHas('advisingSessions', fn ($q) => $q->where('academic_period_id', $periodId)->where('session_type', AdvisingSession::TYPE_MANDATORY)->where('status', 'approved'))
                ->count();
            $pendingCount = (clone $activeStudentsBase)
                ->whereHas('advisingSessions', fn ($q) => $q->where('academic_period_id', $periodId)->where('session_type', AdvisingSession::TYPE_MANDATORY)->where('status', 'pending'))
                ->count();
            $revisionCount = (clone $activeStudentsBase)
                ->whereHas('advisingSessions', fn ($q) => $q->where('academic_period_id', $periodId)->where('session_type', AdvisingSession::TYPE_MANDATORY)->where('status', 'revision'))
                ->count();
        } else {
            $belumCount = $totalStudents;
            $approvedCount = 0;
            $pendingCount = 0;
            $revisionCount = 0;
        }

        $stats = [
            'total' => $totalStudents,
            'belum' => $belumCount,
            'approved' => $approvedCount,
            'pending' => $pendingCount,
            'revision' => $revisionCount,
        ];

        $advisors = User::whereIn('role', ['dosen', 'kaprodi'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'identifier']);

        $studyPrograms = User::where('role', 'mahasiswa')
            ->where('is_active', true)
            ->whereNotNull('study_program')
            ->where('study_program', '!=', '')
            ->distinct()
            ->orderBy('study_program')
            ->pluck('study_program');

        $entryYears = User::where('role', 'mahasiswa')
            ->where('is_active', true)
            ->whereNotNull('entry_year')
            ->distinct()
            ->orderByDesc('entry_year')
            ->pluck('entry_year');

        return view('perwalian.monitoring', compact(
            'periods',
            'selectedPeriod',
            'students',
            'stats',
            'advisors',
            'studyPrograms',
            'entryYears'
        ));
    }

    public function remindStudent(Request $request, User $student, WhatsAppService $whatsAppService)
    {
        $this->authorizeManager();

        if ($student->role !== 'mahasiswa') {
            abort(404);
        }

        $phone = $student->phone_number;
        if (empty($phone)) {
            return redirect()->back()
                ->with('error', "Nomor WhatsApp {$student->name} tidak ditemukan atau belum diatur di profil.");
        }

        $period = $request->filled('period_id')
            ? AcademicPeriod::find($request->input('period_id'))
            : AcademicPeriod::active();

        $periodLabel = $period ? "Periode {$period->name}" : 'semester berjalan';
        $advisorName = $student->academicAdvisorAssignment?->advisor?->name;
        $advisorLine = $advisorName ? " dengan Dosen PA Anda ({$advisorName})" : '';

        $message = "Halo {$student->name} ({$student->identifier}),\n\n"
            . "Pengingat dari Program Studi Fasilkom UNSUB: Anda tercatat belum menyelesaikan perwalian akademik untuk {$periodLabel}.\n"
            . "Silakan segera mengajukan sesi konsultasi perwalian{$advisorLine} melalui SIBIMA pada menu Perwalian Akademik.\n\n"
            . 'Terima kasih.';

        $sent = $whatsAppService->sendMessage($phone, $message);

        ActivityLog::log(
            'Kirim Pengingat Perwalian WA',
            "Mengirim pengingat perwalian {$periodLabel} ke {$student->name} ({$phone}). Status gateway: " . ($sent ? 'Terkirim' : 'Gagal/Offline'),
            'Perwalian',
            $student
        );

        if ($sent) {
            return redirect()->back()
                ->with('success', "Pesan pengingat perwalian berhasil dikirim via WhatsApp ke {$student->name} ({$phone}).");
        }

        return redirect()->back()
            ->with('warning', "Pesan tidak dapat terkirim otomatis melalui gateway WhatsApp (gateway belum aktif atau sedang offline). Nomor WA mahasiswa: {$phone}.");
    }
}

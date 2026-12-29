<?php

namespace App\Http\Controllers;

use App\Models\AcademicAdvisor;
use App\Models\AcademicPeriod;
use App\Models\ActivityLog;
use App\Models\AdvisingAttendance;
use App\Models\AdvisingAttendanceSession;
use App\Models\AdvisingSession;
use App\Models\StudentAcademicSnapshot;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PerwalianAttendanceController extends Controller
{
    public function mark(Request $request)
    {
        $user = Auth::user();
        if (! $user || ! in_array($user->role, ['dosen', 'kaprodi', 'admin'], true)) {
            abort(403);
        }

        $validated = $request->validate([
            'academic_period_id' => ['required', 'integer', 'exists:academic_periods,id'],
            'status' => ['required', 'string', Rule::in(array_keys(AdvisingAttendance::STATUSES))],
            'student_id' => ['nullable', 'integer', 'exists:users,id'],
            'student_ids' => ['nullable', 'array'],
            'student_ids.*' => ['integer', 'exists:users,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $studentIds = collect($validated['student_ids'] ?? [])
            ->when(isset($validated['student_id']), fn ($c) => $c->push((int) $validated['student_id']))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values();

        if ($studentIds->isEmpty()) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Pilih minimal satu mahasiswa.'], 422)
                : redirect()->back()->with('error', 'Pilih minimal satu mahasiswa.');
        }

        $assignments = AcademicAdvisor::whereIn('student_id', $studentIds->all())
            ->get()
            ->keyBy('student_id');

        foreach ($studentIds as $sid) {
            $assignment = $assignments->get($sid);
            if (! in_array($user->role, ['admin', 'kaprodi'], true)) {
                if (! $assignment || (int) $assignment->advisor_id !== (int) $user->id) {
                    abort(403);
                }
            }
        }

        $period = AcademicPeriod::findOrFail($validated['academic_period_id']);
        $notes = isset($validated['notes']) && trim($validated['notes']) !== '' ? trim($validated['notes']) : null;
        $updatedCount = 0;

        foreach ($studentIds as $sid) {
            $assignment = $assignments->get($sid);
            $advisorId = (int) ($assignment?->advisor_id ?? $user->id);

            AdvisingAttendance::updateOrCreate(
                [
                    'academic_period_id' => $period->id,
                    'student_id' => $sid,
                ],
                [
                    'advisor_id' => $advisorId,
                    'status' => $validated['status'],
                    'check_in_method' => 'manual',
                    'checked_in_at' => $validated['status'] === AdvisingAttendance::STATUS_HADIR ? now() : null,
                    'notes' => $notes,
                ]
            );

            if ($validated['status'] === AdvisingAttendance::STATUS_HADIR) {
                $this->syncAttendanceToAdvisingSession($period, $sid, $advisorId, $notes);
            }

            $updatedCount++;
        }

        $statusLabel = AdvisingAttendance::STATUSES[$validated['status']] ?? $validated['status'];
        ActivityLog::log(
            'Absensi Perwalian',
            "Mencatat kehadiran {$statusLabel} untuk {$updatedCount} mahasiswa pada {$period->name}.",
            'Perwalian'
        );

        $message = "Kehadiran {$updatedCount} mahasiswa berhasil ditandai sebagai {$statusLabel}.";

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'updated' => $updatedCount,
                'status' => $validated['status'],
                'message' => $message,
            ]);
        }

        return redirect()->back()->with('success', $message);
    }

    public function openQrSession(Request $request)
    {
        $user = Auth::user();
        if (! $user || ! in_array($user->role, ['dosen', 'kaprodi'], true)) {
            abort(403);
        }

        $validated = $request->validate([
            'academic_period_id' => ['required', 'integer', 'exists:academic_periods,id'],
            'duration_minutes' => ['nullable', 'integer', 'min:10', 'max:240'],
            'default_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $period = AcademicPeriod::findOrFail($validated['academic_period_id']);
        $duration = (int) ($validated['duration_minutes'] ?? 60);

        // Close any previously open attendance session for this advisor & period
        AdvisingAttendanceSession::where('academic_period_id', $period->id)
            ->where('advisor_id', $user->id)
            ->whereNull('closed_at')
            ->update(['closed_at' => now()]);

        $pin = $this->generateUniquePin();
        $token = hash('sha256', Str::uuid()->toString() . '|' . $user->id . '|' . microtime(true));

        $session = AdvisingAttendanceSession::create([
            'academic_period_id' => $period->id,
            'advisor_id' => $user->id,
            'pin_code' => $pin,
            'token' => $token,
            'default_notes' => isset($validated['default_notes']) && trim($validated['default_notes']) !== ''
                ? trim($validated['default_notes'])
                : null,
            'expires_at' => now()->addMinutes($duration),
        ]);

        ActivityLog::log(
            'Buka Sesi Absensi QR/PIN Perwalian',
            "Membuka sesi absensi QR/PIN (PIN: {$pin}) untuk periode {$period->name}.",
            'Perwalian',
            $session
        );

        return response()->json($this->formatSessionPayload($session));
    }

    public function sessionStatus(AdvisingAttendanceSession $attendanceSession)
    {
        $user = Auth::user();
        if (! $user || ($user->role !== 'admin' && (int) $attendanceSession->advisor_id !== (int) $user->id)) {
            abort(403);
        }

        return response()->json($this->formatSessionPayload($attendanceSession));
    }

    public function closeQrSession(AdvisingAttendanceSession $attendanceSession)
    {
        $user = Auth::user();
        if (! $user || ($user->role !== 'admin' && (int) $attendanceSession->advisor_id !== (int) $user->id)) {
            abort(403);
        }

        if ($attendanceSession->closed_at === null) {
            $attendanceSession->update(['closed_at' => now()]);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Sesi absensi QR/PIN telah ditutup.',
        ]);
    }

    public function studentCheckIn(Request $request)
    {
        $user = Auth::user();
        if (! $user || $user->role !== 'mahasiswa') {
            abort(403);
        }

        $validated = $request->validate([
            'pin_code' => ['required', 'string', 'min:4', 'max:8'],
            'student_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $redirectRoute = $request->input('return_to') === 'perwalian'
            ? route('perwalian.history.index')
            : route('perwalian.index');

        $assignment = AcademicAdvisor::where('student_id', $user->id)->first();
        if (! $assignment) {
            return redirect($redirectRoute)
                ->with('error', 'Dosen PA Anda belum ditetapkan. Silakan hubungi Kaprodi atau Admin.');
        }

        $pin = preg_replace('/\s+/', '', (string) $validated['pin_code']);
        $session = AdvisingAttendanceSession::with('academicPeriod')
            ->where('pin_code', $pin)
            ->whereNull('closed_at')
            ->where('expires_at', '>', now())
            ->orderByDesc('id')
            ->first();

        if (! $session) {
            return redirect($redirectRoute)
                ->with('error', 'PIN absensi tidak ditemukan atau sudah kedaluwarsa.');
        }

        if ((int) $session->advisor_id !== (int) $assignment->advisor_id) {
            return redirect($redirectRoute)
                ->with('error', 'PIN absensi tersebut bukan milik Dosen Pembimbing Akademik (PA) Anda.');
        }

        $this->recordStudentSelfCheckIn($session, $user, 'pin', $validated['student_notes'] ?? null);

        return redirect($redirectRoute)
            ->with('success', 'Absensi perwalian berhasil dicatat (Hadir) dan status perwalian Anda otomatis diperbarui.');
    }

    public function studentScanCheckIn(string $token)
    {
        $user = Auth::user();
        if (! $user || $user->role !== 'mahasiswa') {
            abort(403);
        }

        $assignment = AcademicAdvisor::where('student_id', $user->id)->first();
        if (! $assignment) {
            return redirect()->route('perwalian.index')
                ->with('error', 'Dosen PA Anda belum ditetapkan.');
        }

        $session = AdvisingAttendanceSession::with('academicPeriod')
            ->where('token', $token)
            ->whereNull('closed_at')
            ->where('expires_at', '>', now())
            ->first();

        if (! $session) {
            return redirect()->route('perwalian.index')
                ->with('error', 'Link/QR absensi perwalian sudah tidak aktif atau kedaluwarsa.');
        }

        if ((int) $session->advisor_id !== (int) $assignment->advisor_id) {
            return redirect()->route('perwalian.index')
                ->with('error', 'QR absensi ini bukan milik Dosen Pembimbing Akademik (PA) Anda.');
        }

        $this->recordStudentSelfCheckIn($session, $user, 'qr', null);

        return redirect()->route('perwalian.index')
            ->with('success', 'Absensi perwalian via QR berhasil dicatat (Hadir) dan status perwalian Anda otomatis diperbarui.');
    }

    public function printAttendancePdf(Request $request)
    {
        $user = Auth::user();
        if (! $user || ! in_array($user->role, ['dosen', 'kaprodi', 'admin'], true)) {
            abort(403);
        }

        $period = $request->filled('period_id')
            ? AcademicPeriod::find((int) $request->input('period_id'))
            : AcademicPeriod::activeFor('perwalian');

        $isManager = in_array($user->role, ['admin', 'kaprodi'], true);
        $advisorId = ($isManager && $request->filled('advisor_id'))
            ? (int) $request->input('advisor_id')
            : ($isManager ? null : (int) $user->id);

        $advisor = $advisorId ? User::find($advisorId) : $user;

        $studentsQuery = User::where('role', 'mahasiswa')
            ->where('is_active', true)
            ->with([
                'academicAdvisorAssignment.advisor:id,name,identifier',
                'advisingAttendances' => fn ($q) => $q->when($period, fn ($pq) => $pq->where('academic_period_id', $period->id)),
            ]);

        if ($advisorId) {
            $studentsQuery->whereHas('academicAdvisorAssignment', fn ($q) => $q->where('advisor_id', $advisorId));
        } else {
            $studentsQuery->whereHas('academicAdvisorAssignment');
        }

        if ($request->filled('entry_year')) {
            $studentsQuery->where('entry_year', (int) $request->input('entry_year'));
        }

        $students = $studentsQuery->orderBy('entry_year')->orderBy('identifier')->orderBy('name')->get();

        $counts = [
            'total' => $students->count(),
            'hadir' => 0,
            'izin' => 0,
            'tidak_hadir' => 0,
            'belum' => 0,
        ];

        foreach ($students as $st) {
            $att = $st->advisingAttendances->first();
            if (! $att) {
                $counts['belum']++;
            } elseif ($att->status === AdvisingAttendance::STATUS_HADIR) {
                $counts['hadir']++;
            } elseif ($att->status === AdvisingAttendance::STATUS_IZIN) {
                $counts['izin']++;
            } else {
                $counts['tidak_hadir']++;
            }
        }

        $hasGd = extension_loaded('gd');
        $advisorSignature = ($hasGd && $advisor) ? $advisor->decrypted_signature : null;
        $kopBase64 = null;
        $logoBase64 = null;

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

        $pdf = Pdf::loadView('perwalian.attendance_pdf', [
            'period' => $period,
            'advisor' => $advisor,
            'isAdminAll' => $advisorId === null,
            'students' => $students,
            'counts' => $counts,
            'advisorSignature' => $advisorSignature,
            'kopBase64' => $kopBase64,
            'logoBase64' => $logoBase64,
        ])->setPaper('a4', 'portrait');

        $slug = $period?->code ?? 'semua';

        return $pdf->stream("daftar-hadir-perwalian-{$slug}.pdf");
    }

    private function recordStudentSelfCheckIn(AdvisingAttendanceSession $session, User $student, string $method, ?string $studentNotes): void
    {
        $period = $session->academicPeriod;

        AdvisingAttendance::updateOrCreate(
            [
                'academic_period_id' => $session->academic_period_id,
                'student_id' => $student->id,
            ],
            [
                'advisor_id' => $session->advisor_id,
                'attendance_session_id' => $session->id,
                'status' => AdvisingAttendance::STATUS_HADIR,
                'check_in_method' => $method,
                'checked_in_at' => now(),
                'notes' => $studentNotes ?: $session->default_notes,
            ]
        );

        if ($period) {
            $this->syncAttendanceToAdvisingSession($period, $student->id, (int) $session->advisor_id, $session->default_notes, $studentNotes);
        }

        ActivityLog::log(
            'Absensi Mandiri Perwalian',
            "Mahasiswa melakukan absensi hadir via " . strtoupper($method) . ".",
            'Perwalian',
            $session
        );
    }

    private function syncAttendanceToAdvisingSession(
        AcademicPeriod $period,
        int $studentId,
        int $advisorId,
        ?string $advisorNotes = null,
        ?string $studentNotes = null
    ): void {
        $existing = AdvisingSession::where('academic_period_id', $period->id)
            ->where('student_id', $studentId)
            ->where('session_type', AdvisingSession::TYPE_MANDATORY)
            ->first();

        if ($existing) {
            $updates = [];
            if ($advisorNotes && empty($existing->advisor_notes)) {
                $updates['advisor_notes'] = $advisorNotes;
            }
            if ($studentNotes && empty($existing->student_notes)) {
                $updates['student_notes'] = $studentNotes;
            }
            if (! empty($updates)) {
                $existing->update($updates);
            }
            $existing->ensureVerificationToken();

            return;
        }

        $snapshot = StudentAcademicSnapshot::where('academic_period_id', $period->id)
            ->where('student_id', $studentId)
            ->first();

        $prevSnapshot = StudentAcademicSnapshot::with('academicPeriod')
            ->where('student_id', $studentId)
            ->where('academic_period_id', '!=', $period->id)
            ->get()
            ->filter(fn ($s) => $s->ips !== null)
            ->sortByDesc(fn ($s) => $s->academicPeriod?->code ?? '')
            ->first();

        $session = AdvisingSession::create([
            'academic_period_id' => $period->id,
            'student_id' => $studentId,
            'advisor_id' => $advisorId,
            'session_type' => AdvisingSession::TYPE_MANDATORY,
            'session_date' => now()->toDateString(),
            'ips_previous' => $prevSnapshot?->ips ?? $snapshot?->ips,
            'ipk_current' => $snapshot?->ipk,
            'sks_planned' => $snapshot && $snapshot->krs_total_sks > 0 ? $snapshot->krs_total_sks : null,
            'study_plan' => "Hadir pada sesi perwalian {$period->name}.",
            'student_notes' => $studentNotes,
            'advisor_notes' => $advisorNotes,
            'status' => 'approved',
            'reviewed_at' => now(),
        ]);

        $session->ensureVerificationToken();
    }

    private function generateUniquePin(): string
    {
        for ($i = 0; $i < 10; $i++) {
            $pin = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
            $exists = AdvisingAttendanceSession::where('pin_code', $pin)
                ->whereNull('closed_at')
                ->where('expires_at', '>', now())
                ->exists();
            if (! $exists) {
                return $pin;
            }
        }

        return str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
    }

    private function formatSessionPayload(AdvisingAttendanceSession $session): array
    {
        $scanUrl = route('perwalian.attendance.scan', $session->token);
        $qrSvgBase64 = null;
        try {
            $qrSvg = \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')
                ->size(200)
                ->margin(1)
                ->generate($scanUrl);
            $qrSvgBase64 = base64_encode($qrSvg);
        } catch (\Throwable $e) {
            $qrSvgBase64 = null;
        }

        $attendees = AdvisingAttendance::with('student:id,name,identifier')
            ->where('academic_period_id', $session->academic_period_id)
            ->where('advisor_id', $session->advisor_id)
            ->where('status', AdvisingAttendance::STATUS_HADIR)
            ->orderByDesc('checked_in_at')
            ->get()
            ->map(fn ($att) => [
                'id' => $att->student_id,
                'name' => $att->student?->name ?? '-',
                'identifier' => $att->student?->identifier ?? '-',
                'method' => strtoupper((string) $att->check_in_method),
                'checked_in_at' => $att->checked_in_at?->locale('id')->translatedFormat('H:i') ?? '-',
            ])
            ->values()
            ->all();

        return [
            'id' => $session->id,
            'is_active' => $session->isActive(),
            'pin_code' => $session->pin_code,
            'scan_url' => $scanUrl,
            'qr_svg_base64' => $qrSvgBase64,
            'default_notes' => $session->default_notes ?? '',
            'expires_at_label' => $session->expires_at?->locale('id')->translatedFormat('d M Y H:i') . ' WIB',
            'status_url' => route('perwalian.attendance.session.status', $session),
            'close_url' => route('perwalian.attendance.session.close', $session),
            'checked_in_count' => count($attendees),
            'attendees' => $attendees,
        ];
    }
}

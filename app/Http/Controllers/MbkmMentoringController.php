<?php

namespace App\Http\Controllers;

use App\Models\AcademicPeriod;
use App\Models\MbkmMentoringSession;
use App\Models\MbkmRegistration;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MbkmMentoringController extends Controller
{
    /**
     * Display role-scoped MBKM mentoring sessions with Jadwal Aktif & Riwayat tabs.
     */
    public function index(Request $request)
    {
        session(['active_module' => 'mbkm']);

        $user = Auth::user();
        $periods = AcademicPeriod::orderByDesc('code')->get();
        $activePeriod = $periods->firstWhere('is_active', true) ?? $periods->first();
        $selectedPeriodId = $request->filled('period_id')
            ? ($request->input('period_id') === 'all' ? null : (int) $request->input('period_id'))
            : ($activePeriod?->id);

        $activeTab = in_array($request->input('tab'), ['active', 'history', 'all'], true)
            ? $request->input('tab')
            : 'active';
        $statusFilter = $request->input('status', 'all');
        $search = trim((string) $request->input('search', ''));

        $baseQuery = MbkmMentoringSession::query()
            ->with([
                'registration.academicPeriod',
                'registration.supervisor:id,name',
                'registration.supervisor2:id,name,role',
                'registration.mitraUser:id,name',
                'student:id,name,identifier,study_program,entry_year',
                'supervisor:id,name,role',
                'reviewer:id,name',
            ]);

        $this->applyRoleScope($baseQuery, $user);

        if ($selectedPeriodId) {
            $baseQuery->whereHas('registration', fn ($q) => $q->where('academic_period_id', $selectedPeriodId));
        }

        if ($search !== '') {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('topic', 'like', "%{$search}%")
                    ->orWhere('student_notes', 'like', "%{$search}%")
                    ->orWhere('location_or_link', 'like', "%{$search}%")
                    ->orWhereHas('student', function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%")
                            ->orWhere('identifier', 'like', "%{$search}%");
                    })
                    ->orWhereHas('registration', function ($rq) use ($search) {
                        $rq->where('partner_name', 'like', "%{$search}%")
                            ->orWhere('activity_title', 'like', "%{$search}%");
                    });
            });
        }

        $statsQuery = clone $baseQuery;
        $stats = [
            'total' => (clone $statsQuery)->count(),
            'scheduled' => (clone $statsQuery)->where('status', MbkmMentoringSession::STATUS_SCHEDULED)->count(),
            'pending' => (clone $statsQuery)->where('status', MbkmMentoringSession::STATUS_PENDING)->count(),
            'approved' => (clone $statsQuery)->where('status', MbkmMentoringSession::STATUS_APPROVED)->count(),
            'revision' => (clone $statsQuery)->where('status', MbkmMentoringSession::STATUS_REVISION)->count(),
        ];
        $stats['active'] = $stats['scheduled'] + $stats['pending'];
        $stats['history'] = $stats['approved'] + $stats['revision'];

        $listQuery = clone $baseQuery;
        if ($statusFilter !== 'all' && array_key_exists($statusFilter, MbkmMentoringSession::STATUSES)) {
            $listQuery->where('status', $statusFilter);
        } elseif ($activeTab === 'active') {
            $listQuery->whereIn('status', [MbkmMentoringSession::STATUS_SCHEDULED, MbkmMentoringSession::STATUS_PENDING]);
        } elseif ($activeTab === 'history') {
            $listQuery->whereIn('status', [MbkmMentoringSession::STATUS_APPROVED, MbkmMentoringSession::STATUS_REVISION]);
        }

        $sessions = $listQuery
            ->orderByDesc('session_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $eligibleRegistrations = collect();
        $mentoredRegistrations = collect();

        if ($user->role === 'mahasiswa') {
            $eligibleRegistrations = MbkmRegistration::query()
                ->with(['academicPeriod', 'supervisor:id,name', 'supervisor2:id,name,role', 'mitraUser:id,name'])
                ->where('student_id', $user->id)
                ->whereIn('status', [MbkmRegistration::STATUS_APPROVED, MbkmRegistration::STATUS_COMPLETED])
                ->orderByDesc('created_at')
                ->get();
        } else {
            $regQuery = MbkmRegistration::query()
                ->with(['academicPeriod', 'student:id,name,identifier'])
                ->whereIn('status', [MbkmRegistration::STATUS_APPROVED, MbkmRegistration::STATUS_COMPLETED]);

            if ($selectedPeriodId) {
                $regQuery->where('academic_period_id', $selectedPeriodId);
            }

            if ($user->role === 'dosen') {
                $regQuery->where(fn ($q) => $q->where('supervisor_id', $user->id)->orWhere('supervisor2_id', $user->id));
            } elseif ($user->role === 'mitra') {
                $regQuery->where(fn ($q) => $q->where('supervisor2_id', $user->id)->orWhere('mitra_user_id', $user->id));
            }

            $mentoredRegistrations = $regQuery->orderByDesc('created_at')->get();
        }

        $isManager = in_array($user->role, ['admin', 'kaprodi'], true);

        return view('mbkm.mentoring', compact(
            'user',
            'periods',
            'activePeriod',
            'selectedPeriodId',
            'activeTab',
            'statusFilter',
            'search',
            'stats',
            'sessions',
            'eligibleRegistrations',
            'mentoredRegistrations',
            'isManager'
        ));
    }

    /**
     * Store a mentoring request (mahasiswa) or scheduled mentoring session (dosen/mitra/kaprodi/admin).
     */
    public function store(Request $request)
    {
        $user = Auth::user();

        if ($user->role === 'mahasiswa') {
            $validated = $request->validate([
                'mbkm_registration_id' => ['required', 'integer', 'exists:mbkm_registrations,id'],
                'supervisor_slot' => ['required', 'in:pembimbing_1,pembimbing_2'],
                'session_date' => ['required', 'date'],
                'session_time' => ['nullable', 'string', 'max:20'],
                'topic' => ['required', 'string', 'max:200'],
                'category' => ['required', 'in:' . implode(',', array_keys(MbkmMentoringSession::CATEGORIES))],
                'delivery_mode' => ['required', 'in:' . implode(',', array_keys(MbkmMentoringSession::DELIVERY_MODES))],
                'location_or_link' => ['nullable', 'string', 'max:255'],
                'student_notes' => ['required', 'string', 'max:3000'],
                'attachment_url' => ['nullable', 'url', 'max:500'],
            ]);

            $registration = MbkmRegistration::findOrFail((int) $validated['mbkm_registration_id']);
            if ((int) $registration->student_id !== (int) $user->id) {
                abort(403, 'Anda tidak berhak mengajukan bimbingan untuk kegiatan MBKM ini.');
            }

            if (! in_array($registration->status, [MbkmRegistration::STATUS_APPROVED, MbkmRegistration::STATUS_COMPLETED], true)) {
                return back()->with('error', 'Bimbingan hanya dapat diajukan untuk kegiatan MBKM yang sudah disetujui / aktif berjalan.');
            }

            $supervisorId = $validated['supervisor_slot'] === 'pembimbing_2'
                ? ($registration->supervisor2_id ?? $registration->mitra_user_id)
                : $registration->supervisor_id;

            MbkmMentoringSession::create([
                'mbkm_registration_id' => $registration->id,
                'student_id' => $user->id,
                'supervisor_id' => $supervisorId,
                'supervisor_slot' => $validated['supervisor_slot'],
                'session_date' => $validated['session_date'],
                'session_time' => ($validated['session_time'] ?? null) ?: null,
                'topic' => $validated['topic'],
                'category' => $validated['category'],
                'delivery_mode' => $validated['delivery_mode'],
                'location_or_link' => ($validated['location_or_link'] ?? null) ?: null,
                'student_notes' => $validated['student_notes'],
                'attachment_url' => ($validated['attachment_url'] ?? null) ?: null,
                'status' => MbkmMentoringSession::STATUS_PENDING,
            ]);

            return redirect()->route('mbkm.mentoring.index')->with('success', 'Catatan bimbingan MBKM berhasil diajukan.');
        }

        // Supervisor / Mitra / Kaprodi / Admin creating a mentoring schedule for 1 or more students
        $validated = $request->validate([
            'mbkm_registration_ids' => ['required', 'array', 'min:1'],
            'mbkm_registration_ids.*' => ['integer', 'exists:mbkm_registrations,id'],
            'session_date' => ['required', 'date'],
            'session_time' => ['nullable', 'string', 'max:20'],
            'topic' => ['required', 'string', 'max:200'],
            'category' => ['required', 'in:' . implode(',', array_keys(MbkmMentoringSession::CATEGORIES))],
            'delivery_mode' => ['required', 'in:' . implode(',', array_keys(MbkmMentoringSession::DELIVERY_MODES))],
            'location_or_link' => ['nullable', 'string', 'max:255'],
            'student_notes' => ['nullable', 'string', 'max:3000'],
        ]);

        $registrations = MbkmRegistration::whereIn('id', $validated['mbkm_registration_ids'])->get();
        $createdCount = 0;

        $waNotifier = app(\App\Services\MbkmWhatsAppNotifier::class);

        foreach ($registrations as $registration) {
            if (! $this->canReviewSession($registration, $user)) {
                abort(403, 'Anda tidak berhak menjadwalkan bimbingan untuk salah satu mahasiswa yang dipilih.');
            }

            $isSecondSlot = (int) $registration->supervisor2_id === (int) $user->id
                || (int) $registration->mitra_user_id === (int) $user->id;
            $slot = $isSecondSlot && (int) $registration->supervisor_id !== (int) $user->id
                ? 'pembimbing_2'
                : 'pembimbing_1';

            $supervisorId = $slot === 'pembimbing_2'
                ? ($registration->supervisor2_id ?? $registration->mitra_user_id ?? $user->id)
                : ($registration->supervisor_id ?? $user->id);

            $session = MbkmMentoringSession::create([
                'mbkm_registration_id' => $registration->id,
                'student_id' => $registration->student_id,
                'supervisor_id' => $supervisorId,
                'supervisor_slot' => $slot,
                'session_date' => $validated['session_date'],
                'session_time' => ($validated['session_time'] ?? null) ?: null,
                'topic' => $validated['topic'],
                'category' => $validated['category'],
                'delivery_mode' => $validated['delivery_mode'],
                'location_or_link' => ($validated['location_or_link'] ?? null) ?: null,
                'student_notes' => ($validated['student_notes'] ?? null) ?: null,
                'status' => MbkmMentoringSession::STATUS_SCHEDULED,
            ]);
            $waNotifier->mentoringScheduled($session);
            $createdCount++;
        }

        return redirect()->route('mbkm.mentoring.index')
            ->with('success', "Jadwal bimbingan MBKM berhasil dibuat untuk {$createdCount} mahasiswa.");
    }

    /**
     * Allow student owner to fill/update notes & attachment on a pending or revision session.
     */
    public function updateNotes(Request $request, MbkmMentoringSession $session)
    {
        $user = Auth::user();
        if ($user->role !== 'mahasiswa' || (int) $session->student_id !== (int) $user->id) {
            abort(403, 'Anda tidak berhak mengubah catatan bimbingan ini.');
        }

        if ($session->status === MbkmMentoringSession::STATUS_APPROVED) {
            return back()->with('error', 'Sesi bimbingan yang sudah disetujui tidak dapat diubah.');
        }

        $validated = $request->validate([
            'student_notes' => ['required', 'string', 'max:3000'],
            'attachment_url' => ['nullable', 'url', 'max:500'],
        ]);

        $session->update([
            'student_notes' => $validated['student_notes'],
            'attachment_url' => $validated['attachment_url'] ?: null,
            'status' => MbkmMentoringSession::STATUS_PENDING,
        ]);

        return back()->with('success', 'Catatan & lampiran bimbingan berhasil diperbarui.');
    }

    /**
     * Review and provide feedback on a student's MBKM mentoring session.
     */
    public function review(Request $request, MbkmMentoringSession $session)
    {
        $user = Auth::user();
        $session->loadMissing('registration');
        $registration = $session->registration;

        if (! $registration || ! $this->canReviewSession($registration, $user)) {
            abort(403, 'Anda tidak memiliki izin untuk mereview bimbingan MBKM ini.');
        }

        $validated = $request->validate([
            'status' => ['required', 'in:approved,revision'],
            'supervisor_feedback' => ['nullable', 'string', 'max:2000'],
        ]);

        $session->update([
            'status' => $validated['status'],
            'supervisor_feedback' => $validated['supervisor_feedback'] ?? null,
            'reviewed_by' => $user->id,
            'reviewed_at' => now(),
        ]);

        return back()->with('success', 'Review bimbingan MBKM berhasil disimpan.');
    }

    /**
     * Delete a pending mentoring session (student owner) or any session (admin/kaprodi/assigned supervisor).
     */
    public function destroy(MbkmMentoringSession $session)
    {
        $user = Auth::user();
        $session->loadMissing('registration');
        $isManager = in_array($user->role, ['admin', 'kaprodi'], true);
        $isAssignedSupervisor = $session->registration && $this->canReviewSession($session->registration, $user);
        $isPendingOwner = $user->role === 'mahasiswa'
            && (int) $session->student_id === (int) $user->id
            && $session->status === MbkmMentoringSession::STATUS_PENDING;

        if (! $isManager && ! $isAssignedSupervisor && ! $isPendingOwner) {
            abort(403, 'Anda tidak memiliki izin untuk menghapus catatan bimbingan ini.');
        }

        $session->delete();

        return back()->with('success', 'Catatan bimbingan MBKM berhasil dihapus.');
    }

    /**
     * Stream the official SIBIMA MBKM mentoring card PDF for a registration.
     */
    public function printPdf(MbkmRegistration $registration)
    {
        $user = Auth::user();
        if (! $this->canAccessRegistration($registration, $user)) {
            abort(403, 'Anda tidak memiliki akses ke kartu bimbingan MBKM ini.');
        }

        $registration->load([
            'academicPeriod',
            'student:id,name,identifier,study_program,entry_year',
            'supervisor:id,name,identifier',
            'supervisor2:id,name,identifier,role',
            'mitraUser:id,name',
            'mentoringSessions' => fn ($q) => $q->with(['supervisor:id,name', 'reviewer:id,name'])->orderBy('session_date')->orderBy('id'),
        ]);

        $kopAssets = $this->resolveKopAssets();

        $pdf = Pdf::loadView('mbkm.mentoring_pdf', [
            'registration' => $registration,
            'kopBase64' => $kopAssets['kopBase64'],
            'logoBase64' => $kopAssets['logoBase64'],
        ])->setPaper('a4', 'portrait');

        $npm = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($registration->student?->identifier ?? 'mahasiswa'));

        return $pdf->stream("kartu-bimbingan-mbkm-{$npm}.pdf");
    }

    private function applyRoleScope($query, User $user): void
    {
        if ($user->role === 'mahasiswa') {
            $query->where('student_id', $user->id);
        } elseif ($user->role === 'dosen') {
            $query->whereHas('registration', function ($q) use ($user) {
                $q->where('supervisor_id', $user->id)
                    ->orWhere('supervisor2_id', $user->id);
            });
        } elseif ($user->role === 'mitra') {
            $query->whereHas('registration', function ($q) use ($user) {
                $q->where('supervisor2_id', $user->id)
                    ->orWhere('mitra_user_id', $user->id);
            });
        }
    }

    private function canReviewSession(MbkmRegistration $registration, User $user): bool
    {
        if (in_array($user->role, ['admin', 'kaprodi'], true)) {
            return true;
        }
        if ($user->role === 'dosen' && ((int) $registration->supervisor_id === (int) $user->id || (int) $registration->supervisor2_id === (int) $user->id)) {
            return true;
        }
        if ($user->role === 'mitra' && ((int) $registration->supervisor2_id === (int) $user->id || (int) $registration->mitra_user_id === (int) $user->id)) {
            return true;
        }

        return false;
    }

    private function canAccessRegistration(MbkmRegistration $registration, User $user): bool
    {
        if ((int) $registration->student_id === (int) $user->id) {
            return true;
        }

        return $this->canReviewSession($registration, $user);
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

<?php

namespace App\Http\Controllers;

use App\Http\Requests\BulkUpdateMentoringSessionStatusRequest;
use App\Http\Requests\StoreMentoringSessionRequest;
use App\Http\Requests\UpdateMentoringSessionRequest;
use App\Http\Requests\UpdateMentoringSessionStatusRequest;
use App\Http\Requests\UploadMentoringDocumentRequest;
use App\Models\MentoringSession;
use App\Models\Thesis;
use App\Services\MentoringService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MentoringSessionController extends Controller
{
    protected $mentoringService;

    public function __construct(MentoringService $mentoringService)
    {
        $this->mentoringService = $mentoringService;
    }

    public function create()
    {
        $user = Auth::user();

        if ($user->role === 'mahasiswa') {
            $thesis = Thesis::where('student_id', $user->id)->first();
            
            if (!$thesis || $thesis->status !== 'active') {
                return redirect()->route('dashboard')->with('error', 'Anda harus memiliki skripsi aktif untuk mengajukan bimbingan.');
            }

            return view('mentoring.create', compact('thesis'));
        } elseif ($user->role === 'dosen') {
            $theses = Thesis::with('student')
                ->where(function($q) {
                    $q->where('pembimbing1_id', Auth::id())
                      ->orWhere('pembimbing2_id', Auth::id());
                })
                ->where('status', 'active')
                ->get();
            return view('mentoring.create', compact('theses'));
        } elseif ($user->role === 'admin' || $user->role === 'kaprodi') {
            $theses = Thesis::with(['student', 'pembimbing1', 'pembimbing2'])
                ->where('status', 'active')
                ->get();
            $dosens = \App\Models\User::whereIn('role', ['dosen', 'kaprodi'])->orderBy('name')->get();
            return view('mentoring.create', compact('theses', 'dosens'));
        }

        abort(403);
    }

    public function store(StoreMentoringSessionRequest $request)
    {
        try {
            $result = $this->mentoringService->storeSession($request->validated());

            if ($result['type'] === 'mass') {
                return redirect()->route('mentoring-sessions.index')
                    ->with('success', "Jadwal bimbingan massal berhasil dibuat untuk {$result['count']} mahasiswa.");
            } elseif ($result['type'] === 'single') {
                return redirect()->route('mentoring-sessions.index')
                    ->with('success', 'Jadwal bimbingan berhasil dibuat.');
            } else {
                return redirect()->route('dashboard')
                    ->with('success', 'Jadwal bimbingan berhasil diajukan dan menunggu persetujuan dosen.');
            }
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function edit(MentoringSession $mentoringSession)
    {
        $this->authorize('update', $mentoringSession);

        $mentoringSession->load(['thesis.student', 'dosen']);

        // Find sibling sessions of the same lecturer at the exact same scheduled time (not completed)
        $relatedSessions = MentoringSession::where('dosen_id', $mentoringSession->dosen_id)
            ->where('scheduled_at', $mentoringSession->scheduled_at)
            ->where('id', '!=', $mentoringSession->id)
            ->where('status', '!=', 'completed')
            ->with('thesis.student')
            ->get();

        // Identify all thesis IDs currently enrolled in this session time
        $enrolledThesisIds = $relatedSessions->pluck('thesis_id')
            ->push($mentoringSession->thesis_id)
            ->filter()
            ->unique()
            ->toArray();

        $user = Auth::user();
        $thesesQuery = Thesis::with(['student', 'pembimbing1', 'pembimbing2'])
            ->where('status', 'active')
            ->whereNotIn('id', $enrolledThesisIds);

        if ($user->role === 'dosen') {
            $thesesQuery->where(function($q) use ($user) {
                $q->where('pembimbing1_id', $user->id)
                  ->orWhere('pembimbing2_id', $user->id);
            });
        } elseif (in_array($user->role, ['admin', 'kaprodi']) && $mentoringSession->dosen_id) {
            $thesesQuery->where(function($q) use ($mentoringSession) {
                $q->where('pembimbing1_id', $mentoringSession->dosen_id)
                  ->orWhere('pembimbing2_id', $mentoringSession->dosen_id);
            });
        }

        $availableTheses = $thesesQuery->get();

        return view('mentoring.edit', compact('mentoringSession', 'relatedSessions', 'availableTheses'));
    }

    public function update(UpdateMentoringSessionRequest $request, MentoringSession $mentoringSession)
    {
        $this->authorize('update', $mentoringSession);

        try {
            $result = $this->mentoringService->updateSession($mentoringSession, $request->validated());

            $addedCount = $result['added_count'] ?? 0;
            $updatedCount = $result['updated_count'] ?? ($result['count'] ?? 1);
            $addedStudents = $result['added_students'] ?? '';

            if ($addedCount > 0 && $updatedCount > 0) {
                return redirect()->route('mentoring-sessions.index')
                    ->with('success', "Jadwal bimbingan berhasil diperbarui untuk {$updatedCount} mahasiswa dan {$addedCount} mahasiswa baru ({$addedStudents}) berhasil ditambahkan. Notifikasi telah dikirimkan.");
            }

            if ($addedCount > 0 && $updatedCount === 0) {
                return redirect()->route('mentoring-sessions.index')
                    ->with('success', "Berhasil menambahkan {$addedCount} mahasiswa ({$addedStudents}) ke jadwal bimbingan ini dan notifikasi telah dikirimkan.");
            }

            if (($result['count'] ?? 1) > 1) {
                return redirect()->route('mentoring-sessions.index')
                    ->with('success', "Jadwal bimbingan bersama berhasil diperbarui untuk {$result['count']} mahasiswa dan notifikasi perubahan jadwal telah dikirimkan.");
            }

            return redirect()->route('mentoring-sessions.index')
                ->with('success', 'Jadwal bimbingan berhasil diperbarui dan notifikasi perubahan jadwal telah dikirim ke mahasiswa.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function addStudents(Request $request, MentoringSession $session)
    {
        $this->authorize('update', $session);

        $request->validate([
            'thesis_ids' => 'required|array|min:1',
            'thesis_ids.*' => 'required|integer|exists:theses,id',
        ], [
            'thesis_ids.required' => 'Pilih minimal satu mahasiswa bimbingan untuk ditambahkan.',
            'thesis_ids.min' => 'Pilih minimal satu mahasiswa bimbingan untuk ditambahkan.',
        ]);

        try {
            $result = $this->mentoringService->addStudentsToSession($session, $request->input('thesis_ids'));

            return redirect()->route('mentoring-sessions.edit', $session)
                ->with('success', "Berhasil menambahkan {$result['count']} mahasiswa ({$result['students']}) ke jadwal bimbingan ini dan notifikasi telah dikirimkan.");
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $search = $request->input('search');
        $activeTab = $request->input('tab', 'active');
        $attendanceFilter = $request->input('attendance');

        if ($user->role === 'dosen') {
            $query = MentoringSession::forUser($user)
                ->search($search)
                ->whereHas('thesis', function($q) use ($activeTab) {
                    if ($activeTab === 'history') {
                        $q->where('status', 'completed');
                    } else {
                        $q->where('status', '!=', 'completed');
                    }
                });

            if ($attendanceFilter && in_array($attendanceFilter, ['attending', 'permission', 'pending'])) {
                $query->where('student_attendance_status', $attendanceFilter);
            }

            $sessions = $query
                ->orderBy('scheduled_at', 'desc')
                ->with(['thesis.student', 'thesis.pembimbing1', 'thesis.pembimbing2', 'dosen'])
                ->get();

            $kpiStats = $this->calculateKpiStats($user);
            $attendanceStats = $this->calculateAttendanceStats($user);

            return view('mentoring.index', compact('sessions', 'search', 'activeTab', 'attendanceFilter', 'kpiStats', 'attendanceStats'));
        } elseif ($user->role === 'mahasiswa') {
            $sessions = MentoringSession::forUser($user)
                ->search($search)
                ->orderBy('scheduled_at', 'desc')
                ->with('thesis.pembimbing1', 'thesis.pembimbing2', 'dosen')
                ->paginate(10)
                ->appends(['search' => $search]);

            // Compute peer arrival-time slot counts & privacy-safe attendee names for active range sessions
            $peerArrivalCounts = [];
            $peerArrivalDetails = [];
            $rangeSessions = $sessions->getCollection()->filter(fn ($s) => $s->scheduled_end_at && in_array($s->status, ['pending', 'approved']));
            if ($rangeSessions->isNotEmpty()) {
                $dosenIds = $rangeSessions->pluck('dosen_id')->filter()->unique()->values();
                $scheduledTimes = $rangeSessions->pluck('scheduled_at')->filter()->unique()->values();

                $peerSessions = MentoringSession::with(['thesis:id,student_id', 'thesis.student:id,name'])
                    ->whereIn('dosen_id', $dosenIds)
                    ->whereIn('scheduled_at', $scheduledTimes)
                    ->where('student_attendance_status', 'attending')
                    ->whereNotNull('student_arrival_time')
                    ->where('status', '!=', 'rejected')
                    ->get(['id', 'thesis_id', 'dosen_id', 'scheduled_at', 'student_arrival_time']);

                foreach ($rangeSessions as $rs) {
                    $matchingGroup = $peerSessions->filter(
                        fn ($p) => $p->dosen_id === $rs->dosen_id
                            && $p->scheduled_at->equalTo($rs->scheduled_at)
                    );

                    $counts = $matchingGroup
                        ->filter(fn ($p) => $p->id !== $rs->id)
                        ->groupBy(fn ($p) => substr((string) $p->student_arrival_time, 0, 5))
                        ->map->count()
                        ->toArray();
                    $peerArrivalCounts[$rs->id] = $counts;

                    $peerArrivalDetails[$rs->id] = $matchingGroup
                        ->map(fn ($p) => [
                            'name' => $p->thesis?->student?->name ?? 'Mahasiswa',
                            'arrival_time' => substr((string) $p->student_arrival_time, 0, 5),
                            'is_self' => ($p->id === $rs->id),
                        ])
                        ->sortBy(fn ($item) => $item['arrival_time'] . '|' . strtolower($item['name']))
                        ->values()
                        ->all();
                }
            }

            return view('mentoring.student_index', compact('sessions', 'search', 'peerArrivalCounts', 'peerArrivalDetails'));
        } elseif ($user->role === 'admin' || $user->role === 'kaprodi') {
            $dosenId = $request->input('dosen_id');

            $query = MentoringSession::search($search)
                ->whereHas('thesis', function($q) use ($activeTab) {
                    if ($activeTab === 'history') {
                        $q->where('status', 'completed');
                    } else {
                        $q->where('status', '!=', 'completed');
                    }
                });

            if ($dosenId) {
                $query->where(function($q) use ($dosenId) {
                    $q->where('dosen_id', $dosenId)
                      ->orWhereHas('thesis', function($t) use ($dosenId) {
                          $t->where('pembimbing1_id', $dosenId)
                            ->orWhere('pembimbing2_id', $dosenId);
                      });
                });
            }

            if ($attendanceFilter && in_array($attendanceFilter, ['attending', 'permission', 'pending'])) {
                $query->where('student_attendance_status', $attendanceFilter);
            }

            $sessions = $query
                ->with(['thesis.student', 'thesis.pembimbing1', 'thesis.pembimbing2', 'dosen'])
                ->orderBy('scheduled_at', 'desc')
                ->get();

            $dosens = \App\Models\User::whereIn('role', ['dosen', 'kaprodi'])->orderBy('name')->get();
            $kpiStats = $this->calculateKpiStats($user, $dosenId);
            $attendanceStats = $this->calculateAttendanceStats($user, $dosenId);

            return view('mentoring.index', compact('sessions', 'search', 'activeTab', 'attendanceFilter', 'dosens', 'dosenId', 'kpiStats', 'attendanceStats'));
        }

        abort(403);
    }

    /**
     * Real-time live attendance polling endpoint for lecturers and admins.
     */
    public function liveAttendance(Request $request)
    {
        $user = Auth::user();
        if (!in_array($user->role, ['dosen', 'admin', 'kaprodi'])) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $dosenId = $request->input('dosen_id');

        $query = MentoringSession::query()
            ->whereHas('thesis', function($q) {
                $q->where('status', '!=', 'completed');
            })
            ->whereNotIn('status', ['rejected', 'completed']);

        if ($user->role === 'dosen') {
            $query->forUser($user);
        } elseif ($dosenId) {
            $query->where(function($q) use ($dosenId) {
                $q->where('dosen_id', $dosenId)
                  ->orWhereHas('thesis', fn($t) => $t->where('pembimbing1_id', $dosenId)->orWhere('pembimbing2_id', $dosenId));
            });
        }

        $sessions = $query->with(['thesis.student', 'thesis.pembimbing1', 'thesis.pembimbing2', 'dosen'])
            ->orderBy('scheduled_at', 'asc')
            ->get();

        $attendingCount = $sessions->where('student_attendance_status', 'attending')->count();
        $permissionCount = $sessions->where('student_attendance_status', 'permission')->count();
        $pendingCount = $sessions->where('student_attendance_status', 'pending')->count();

        $items = $sessions->map(function($s) {
            $student = $s->thesis?->student;
            $dosen = $s->dosen ?? $s->thesis?->pembimbing1;
            return [
                'id' => $s->id,
                'session_group_key' => ($s->dosen_id ?? '0') . '_' . $s->scheduled_at->format('Y-m-d_H:i') . '_' . md5($s->topic ?? ''),
                'student_name' => $student?->name ?? 'Mahasiswa',
                'student_identifier' => $student?->identifier ?? '-',
                'student_phone' => $student?->phone_number ?? null,
                'student_avatar' => $student?->avatar_url,
                'thesis_title' => $s->thesis?->title ?? '-',
                'dosen_name' => $dosen?->name ?? '-',
                'topic' => $s->topic,
                'type' => $s->type,
                'location' => $s->location,
                'scheduled_at' => $s->scheduled_at->format('Y-m-d H:i:s'),
                'scheduled_date_formatted' => $s->scheduled_at->locale('id')->translatedFormat('d M Y'),
                'scheduled_time_formatted' => $s->time_range,
                'is_today' => $s->scheduled_at->isToday(),
                'status' => $s->status,
                'attendance_status' => $s->student_attendance_status ?? 'pending',
                'arrival_time' => $s->student_arrival_time,
                'arrival_time_formatted' => $s->formatted_arrival_time,
                'attendance_reason' => $s->student_attendance_reason,
                'confirmed_at_formatted' => $s->student_confirmed_at ? $s->student_confirmed_at->locale('id')->translatedFormat('d M H:i') . ' WIB' : null,
            ];
        });

        return response()->json([
            'summary' => [
                'total' => $sessions->count(),
                'attending' => $attendingCount,
                'permission' => $permissionCount,
                'pending' => $pendingCount,
                'last_updated' => now()->locale('id')->translatedFormat('H:i:s') . ' WIB',
            ],
            'sessions' => $items,
        ]);
    }

    private function calculateAttendanceStats($user, $dosenId = null): array
    {
        $query = MentoringSession::query()
            ->whereHas('thesis', function($q) {
                $q->where('status', '!=', 'completed');
            })
            ->whereNotIn('status', ['rejected', 'completed']);

        if ($user->role === 'dosen') {
            $query->forUser($user);
        } elseif ($dosenId) {
            $query->where(function($q) use ($dosenId) {
                $q->where('dosen_id', $dosenId)
                  ->orWhereHas('thesis', fn($t) => $t->where('pembimbing1_id', $dosenId)->orWhere('pembimbing2_id', $dosenId));
            });
        }

        $stats = $query->selectRaw("
            COUNT(*) as total,
            SUM(CASE WHEN student_attendance_status = 'attending' THEN 1 ELSE 0 END) as attending,
            SUM(CASE WHEN student_attendance_status = 'permission' THEN 1 ELSE 0 END) as permission,
            SUM(CASE WHEN student_attendance_status = 'pending' THEN 1 ELSE 0 END) as pending
        ")->first();

        return [
            'total' => (int) ($stats->total ?? 0),
            'attending' => (int) ($stats->attending ?? 0),
            'permission' => (int) ($stats->permission ?? 0),
            'pending' => (int) ($stats->pending ?? 0),
        ];
    }

    private function calculateKpiStats($user, $dosenId = null): array
    {
        $startOfWeek = now()->startOfWeek();
        $endOfWeek = now()->endOfWeek();

        // 1. Session base query
        $sessionBaseQuery = ($user->role === 'dosen')
            ? MentoringSession::forUser($user)
            : MentoringSession::query();

        if (in_array($user->role, ['admin', 'kaprodi']) && $dosenId) {
            $sessionBaseQuery->where(function($q) use ($dosenId) {
                $q->where('dosen_id', $dosenId)
                  ->orWhereHas('thesis', fn($t) => $t->where('pembimbing1_id', $dosenId)->orWhere('pembimbing2_id', $dosenId));
            });
        }

        // 1 & 2. Jadwal Minggu Ini & Menunggu Hasil / Catatan Dosen (Combined into 1 selectRaw)
        $rawSessionStats = (clone $sessionBaseQuery)->selectRaw("
            SUM(CASE WHEN scheduled_at BETWEEN ? AND ? AND status IN ('pending', 'approved') THEN 1 ELSE 0 END) as this_week,
            SUM(CASE WHEN scheduled_at <= ? AND status = 'approved' AND (feedback IS NULL OR feedback = '') THEN 1 ELSE 0 END) as pending_feedback
        ", [$startOfWeek, $endOfWeek, now()])->first();

        $thisWeekCount = (int) ($rawSessionStats->this_week ?? 0);
        $pendingFeedbackCount = (int) ($rawSessionStats->pending_feedback ?? 0);

        // 3 & 4. Theses base query (select only required columns)
        $thesisQuery = Thesis::select('id', 'status', 'pembimbing1_id', 'pembimbing2_id', 'acc_up_p1', 'acc_up_p2', 'acc_sidang_p1', 'acc_sidang_p2')
            ->with(['mentoringSessions' => fn($q) => $q->select('id', 'thesis_id', 'dosen_id', 'status', 'is_absent')])
            ->where('status', 'active');

        if ($user->role === 'dosen') {
            $thesisQuery->where(function($q) use ($user) {
                $q->where('pembimbing1_id', $user->id)
                  ->orWhere('pembimbing2_id', $user->id);
            });
        } elseif (in_array($user->role, ['admin', 'kaprodi']) && $dosenId) {
            $thesisQuery->where(function($q) use ($dosenId) {
                $q->where('pembimbing1_id', $dosenId)
                  ->orWhere('pembimbing2_id', $dosenId);
            });
        }

        $theses = $thesisQuery->get();

        // 3. Mahasiswa Siap ACC Seminar (>= 4 bimbingan dan belum ACC UP)
        $readyAccSeminarCount = $theses->filter(function($thesis) use ($user, $dosenId) {
            $count = ($user->role === 'dosen')
                ? $thesis->getCompletedMentoringCountForDosen($user->id)
                : ($dosenId ? $thesis->getCompletedMentoringCountForDosen($dosenId) : $thesis->completed_mentoring_count);

            $isAcc = ($user->role === 'dosen')
                ? ($user->id === $thesis->pembimbing1_id ? $thesis->acc_up_p1 : ($user->id === $thesis->pembimbing2_id ? $thesis->acc_up_p2 : false))
                : ($dosenId ? ($dosenId === $thesis->pembimbing1_id ? $thesis->acc_up_p1 : ($dosenId === $thesis->pembimbing2_id ? $thesis->acc_up_p2 : false)) : ($thesis->acc_up_p1 && $thesis->acc_up_p2));

            return $count >= 4 && !$isAcc;
        })->count();

        // 4. Mahasiswa Siap ACC Sidang (>= 8 bimbingan dan belum ACC Sidang)
        $readyAccSidangCount = $theses->filter(function($thesis) use ($user, $dosenId) {
            $count = ($user->role === 'dosen')
                ? $thesis->getCompletedMentoringCountForDosen($user->id)
                : ($dosenId ? $thesis->getCompletedMentoringCountForDosen($dosenId) : $thesis->completed_mentoring_count);

            $isAcc = ($user->role === 'dosen')
                ? ($user->id === $thesis->pembimbing1_id ? $thesis->acc_sidang_p1 : ($user->id === $thesis->pembimbing2_id ? $thesis->acc_sidang_p2 : false))
                : ($dosenId ? ($dosenId === $thesis->pembimbing1_id ? $thesis->acc_sidang_p1 : ($dosenId === $thesis->pembimbing2_id ? $thesis->acc_sidang_p2 : false)) : ($thesis->acc_sidang_p1 && $thesis->acc_sidang_p2));

            return $count >= 8 && !$isAcc;
        })->count();

        return [
            'this_week' => $thisWeekCount,
            'pending_feedback' => $pendingFeedbackCount,
            'ready_acc_seminar' => $readyAccSeminarCount,
            'ready_acc_sidang' => $readyAccSidangCount,
        ];
    }


    public function updateStatus(UpdateMentoringSessionStatusRequest $request, MentoringSession $session)
    {
        // Verify that this dosen owns the thesis
        $this->authorize('updateStatus', $session);

        $message = $this->mentoringService->updateStatus($session, $request->validated());

        return redirect()->back()->with('success', $message);
    }

    public function bulkStatus(BulkUpdateMentoringSessionStatusRequest $request)
    {
        $validated = $request->validated();
        $user = Auth::user();

        $sessions = MentoringSession::whereIn('id', $validated['session_ids'])->get();

        if ($sessions->isEmpty()) {
            return redirect()->back()->with('error', 'Tidak ada data bimbingan yang valid untuk diproses.');
        }

        // Verify authorization for each session
        foreach ($sessions as $session) {
            $this->authorize('updateStatus', $session);
        }

        $result = $this->mentoringService->bulkUpdateStatus($sessions, $validated);

        return redirect()->back()->with('success', $result['message']);
    }

    public function uploadDocument(UploadMentoringDocumentRequest $request, MentoringSession $session)
    {
        // Only the session's student can upload
        $this->authorize('uploadDocument', $session);

        try {
            $this->mentoringService->uploadDocument($session, $request->input('document'));
            return redirect()->back()->with('success', "Link dokumen berhasil ditambahkan.");
        } catch (\Exception $e) {
            return redirect()->back()->with('error', "Gagal mengunggah dokumen: " . $e->getMessage());
        }
    }

    public function deleteDocument(MentoringSession $session)
    {
        // Only the session's student can delete
        $this->authorize('deleteDocument', $session);

        $this->mentoringService->deleteDocument($session);

        return redirect()->back()->with('success', 'Dokumen berhasil dihapus.');
    }

    public function confirmAttendance(Request $request, MentoringSession $session)
    {
        $user = Auth::user();

        // Handle GET requests (e.g. proxy redirect, browser refresh, history navigation, or direct link)
        if ($request->isMethod('get')) {
            $status = $request->query('status');

            // Ignore browser prefetchers (e.g. instantpage.js) and cross-site subresource requests on GET
            $isPrefetch = $request->header('Purpose') === 'prefetch'
                || str_contains((string) $request->header('Sec-Purpose'), 'prefetch')
                || $request->header('X-Moz') === 'prefetch';
            $isCrossSiteOrSubresource = ($request->header('Sec-Fetch-Site') === 'cross-site' && !$request->hasValidSignature())
                || ($request->header('Sec-Fetch-Mode') && !in_array($request->header('Sec-Fetch-Mode'), ['navigate', 'same-origin'], true));

            if ($isPrefetch || $isCrossSiteOrSubresource) {
                $status = null;
            }

            if (in_array($status, ['attending', 'permission'])) {
                $this->authorize('confirmAttendance', $session);

                $reason = $request->query('reason');
                $message = $this->mentoringService->confirmAttendance($session, [
                    'status' => $status,
                    'reason' => $reason,
                ]);

                $redirectRoute = ($user && $user->role === 'mahasiswa') ? 'mentoring.student_index' : 'mentoring-sessions.index';
                return redirect()->route($redirectRoute, ['highlight' => $session->id])
                    ->with('success', $message);
            }

            // GET without status parameter: gracefully redirect to student bimbingan page
            $redirectRoute = ($user && $user->role === 'mahasiswa') ? 'mentoring.student_index' : 'mentoring-sessions.index';
            
            $statusMsg = match($session->student_attendance_status) {
                'attending' => 'Status kehadiran pada sesi bimbingan ini: Akan Hadir.',
                'permission' => 'Status kehadiran pada sesi bimbingan ini: Izin (' . ($session->student_attendance_reason ?: 'Berhalangan') . ').',
                default => 'Silakan konfirmasi kehadiran Anda pada jadwal bimbingan berikut.',
            };

            return redirect()->route($redirectRoute, ['highlight' => $session->id])
                ->with('info', $statusMsg);
        }

        // Only the session's student can confirm
        $this->authorize('confirmAttendance', $session);

        $validated = $request->validate([
            'status' => 'required|in:attending,permission',
            'reason' => 'nullable|required_if:status,permission|string|max:500',
            'arrival_time' => ['nullable', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
        ], [
            'status.required' => 'Pilihan kehadiran wajib ditentukan.',
            'reason.required_if' => 'Mohon sertakan alasan / keterangan jika Anda berhalangan hadir (izin).',
            'reason.max' => 'Alasan izin maksimal 500 karakter.',
            'arrival_time.regex' => 'Format jam kedatangan tidak valid (gunakan format HH:MM).',
        ]);

        if ($validated['status'] === 'attending' && !empty($validated['arrival_time']) && $session->scheduled_end_at) {
            $startStr = $session->scheduled_at->format('H:i');
            $endStr = $session->scheduled_end_at->format('H:i');
            if ($validated['arrival_time'] < $startStr || $validated['arrival_time'] > $endStr) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'arrival_time' => "Jam kedatangan harus berada dalam rentang jadwal dosen ({$startStr} - {$endStr} WIB).",
                ]);
            }
        }

        $message = $this->mentoringService->confirmAttendance($session, $validated);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'status'  => $validated['status'],
                'session_id' => $session->id,
            ]);
        }

        $fallbackUrl = ($user && $user->role === 'mahasiswa') ? route('mentoring.student_index') : route('mentoring-sessions.index');
        return redirect()->back(fallback: $fallbackUrl)->with('success', $message);
    }

    /**
     * Return live slot availability & conflicting schedules for the time-slot picker
     * on mentoring create & edit forms (scoped strictly by authenticated user role).
     */
    public function slotAvailability(Request $request)
    {
        $validated = $request->validate([
            'date' => 'required|date_format:Y-m-d',
            'dosen_id' => 'nullable|string|max:32',
            'selection_mode' => 'nullable|in:multiple,all',
            'thesis_ids' => 'nullable|array',
            'thesis_ids.*' => 'nullable|string|max:32',
            'editing_session_id' => 'nullable|integer|exists:mentoring_sessions,id',
            'apply_to_group' => 'nullable',
            'add_thesis_ids' => 'nullable|array',
            'add_thesis_ids.*' => 'nullable|integer',
        ]);

        $user = Auth::user();
        $editingSession = null;

        if (!empty($validated['editing_session_id'])) {
            $editingSession = MentoringSession::with(['thesis.student', 'dosen'])
                ->findOrFail((int) $validated['editing_session_id']);
            $this->authorize('update', $editingSession);
        } elseif (!in_array($user->role, ['mahasiswa', 'dosen', 'admin', 'kaprodi'], true)) {
            abort(403);
        }

        $payload = $this->mentoringService->getSlotAvailability($user, [
            'date' => $validated['date'],
            'dosen_id' => $validated['dosen_id'] ?? null,
            'selection_mode' => $validated['selection_mode'] ?? 'multiple',
            'thesis_ids' => $validated['thesis_ids'] ?? [],
            'editing_session' => $editingSession,
            'apply_to_group' => $request->boolean('apply_to_group', true),
            'add_thesis_ids' => $validated['add_thesis_ids'] ?? [],
        ]);

        return response()->json($payload);
    }

    /**
     * Cancel / Delete a mentoring session.
     */
    public function destroy(Request $request, MentoringSession $mentoringSession)
    {
        $this->authorize('delete', $mentoringSession);

        $validated = $request->validate([
            'reason' => 'nullable|string|max:500',
            'apply_to_group' => 'nullable',
        ]);

        $validated['apply_to_group'] = $request->boolean('apply_to_group');

        try {
            $result = $this->mentoringService->cancelSession($mentoringSession, $validated);

            if (($result['count'] ?? 1) > 1) {
                return redirect()->route('mentoring-sessions.index')
                    ->with('success', "Jadwal bimbingan bersama untuk {$result['count']} mahasiswa berhasil dibatalkan dan notifikasi telah dikirimkan.");
            }

            return redirect()->back()
                ->with('success', 'Jadwal bimbingan berhasil dibatalkan dan notifikasi pembatalan telah dikirimkan.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal membatalkan jadwal bimbingan: ' . $e->getMessage());
        }
    }
}

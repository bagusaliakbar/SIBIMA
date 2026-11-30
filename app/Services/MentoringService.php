<?php

namespace App\Services;

use App\Models\MentoringSession;
use App\Models\Thesis;
use App\Models\ActivityLog;
use App\Models\User;
use App\Notifications\GeneralNotification;
use App\Notifications\MentoringScheduledByDosenNotification;
use App\Notifications\MentoringRescheduledNotification;
use App\Notifications\MentoringCancelledNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class MentoringService
{
    /**
     * Durasi kunci slot kedatangan mahasiswa (menit) saat mahasiswa sudah memilih
     * jam kedatangan pada sesi bimbingan berdurasi panjang.
     */
    private const STUDENT_ARRIVAL_SLOT_MINUTES = 30;

    /**
     * Store a new mentoring session.
     */
    public function storeSession(array $data)
    {
        $user = Auth::user();

        if (in_array($user->role, ['dosen', 'admin', 'kaprodi'])) {
            return $this->handleDosenStore($data);
        } else {
            return $this->handleStudentStore($data);
        }
    }

    /**
     * Scope query to sessions whose time interval overlaps [startAt, endAt).
     * Backward-compatible with legacy sessions where scheduled_end_at is NULL.
     */
    private function applyTimeOverlapScope($query, string $startAt, string $endAt)
    {
        return $query->where(function ($q) use ($startAt, $endAt) {
            $q->where(function ($q1) use ($startAt, $endAt) {
                $q1->whereNotNull('scheduled_end_at')
                   ->where('scheduled_at', '<', $endAt)
                   ->where('scheduled_end_at', '>', $startAt);
            })->orWhere(function ($q2) use ($startAt, $endAt) {
                $q2->whereNull('scheduled_end_at')
                   ->where('scheduled_at', '>=', $startAt)
                   ->where('scheduled_at', '<', $endAt);
            });
        });
    }

    /**
     * Hitung rentang sibuk efektif seorang mahasiswa pada sesi bimbingan tertentu.
     * Jika mahasiswa sudah konfirmasi Hadir & memilih jam kedatangan (student_arrival_time)
     * pada sesi yang memiliki rentang waktu (misal 09:00 - 15:00), maka hanya slot 30 menit
     * sejak jam kedatangan yang dikunci agar jam lain tetap bisa diajukan ke dosen lain.
     *
     * @return array{0: \Carbon\Carbon, 1: ?\Carbon\Carbon, 2: bool} [busyStart, busyEnd, isArrivalWindow]
     */
    private function getStudentSessionBusyWindow(MentoringSession $session): array
    {
        $sessionStart = $session->scheduled_at->copy();
        $sessionEnd = $session->scheduled_end_at ? $session->scheduled_end_at->copy() : null;

        if (
            $session->student_attendance_status === 'attending'
            && !empty($session->student_arrival_time)
            && $sessionEnd
            && $sessionEnd->gt($sessionStart)
        ) {
            $arrivalStart = $sessionStart->copy()->setTimeFromTimeString($session->student_arrival_time);
            $arrivalEnd = $arrivalStart->copy()->addMinutes(self::STUDENT_ARRIVAL_SLOT_MINUTES);

            if ($arrivalStart->lt($sessionEnd) && $arrivalEnd->gt($sessionEnd)) {
                $arrivalEnd = $sessionEnd->copy();
            }

            return [$arrivalStart, $arrivalEnd, true];
        }

        return [$sessionStart, $sessionEnd, false];
    }

    /**
     * Cek apakah rentang waktu [startA, endA) beririsan dengan [startB, endB).
     * Mendukung sesi legacy tanpa scheduled_end_at (end = null).
     */
    private function intervalsOverlap(
        \Carbon\Carbon $startA,
        ?\Carbon\Carbon $endA,
        \Carbon\Carbon $startB,
        ?\Carbon\Carbon $endB
    ): bool {
        if ($endA !== null && $endB !== null) {
            return $startA->lt($endB) && $endA->gt($startB);
        }

        if ($endA === null && $endB !== null) {
            return $startA->gte($startB) && $startA->lt($endB);
        }

        if ($endA !== null && $endB === null) {
            return $startB->gte($startA) && $startB->lt($endA);
        }

        return $startA->equalTo($startB);
    }

    /**
     * Cari sesi bimbingan aktif milik mahasiswa yang bentrok pada rentang [startAt, endAt).
     * Mengecualikan sesi berstatus rejected, completed, maupun izin (permission),
     * serta memperhitungkan slot jam kedatangan 30 menit jika sudah dipilih mahasiswa.
     */
    private function findStudentConflict(
        int $studentId,
        string $startAt,
        ?string $endAt,
        array $excludeSessionIds = []
    ): ?MentoringSession {
        $reqStart = \Carbon\Carbon::parse($startAt);
        $reqEnd = $endAt ? \Carbon\Carbon::parse($endAt) : null;

        $query = MentoringSession::with('dosen')
            ->whereHas('thesis', function ($q) use ($studentId) {
                $q->where('student_id', $studentId);
            })
            ->whereNotIn('status', ['rejected', 'completed'])
            ->where(function ($q) {
                $q->whereNull('student_attendance_status')
                  ->orWhere('student_attendance_status', '!=', 'permission');
            })
            ->where('scheduled_at', '>=', $reqStart->copy()->subDay()->startOfDay())
            ->where('scheduled_at', '<=', ($reqEnd ?? $reqStart)->copy()->endOfDay());

        if (!empty($excludeSessionIds)) {
            $query->whereNotIn('id', $excludeSessionIds);
        }

        $candidates = $query->orderBy('scheduled_at')->get();

        foreach ($candidates as $candidate) {
            if (!$candidate->scheduled_at) {
                continue;
            }

            [$busyStart, $busyEnd] = $this->getStudentSessionBusyWindow($candidate);

            if ($this->intervalsOverlap($busyStart, $busyEnd, $reqStart, $reqEnd)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * Cari sesi bimbingan aktif milik dosen yang bentrok pada rentang [startAt, endAt).
     * Jika $endAt bernilai null (pengajuan titik waktu oleh mahasiswa tanpa durasi),
     * cek apakah $startAt jatuh di dalam rentang aktif dosen atau tepat sama dengan sesi titik lainnya.
     */
    private function findDosenConflict(
        int $dosenId,
        string $startAt,
        ?string $endAt,
        array $excludeSessionIds = []
    ): ?MentoringSession {
        $query = MentoringSession::with('dosen')
            ->where('dosen_id', $dosenId)
            ->whereNotIn('status', ['rejected', 'completed']);

        if (!empty($excludeSessionIds)) {
            $query->whereNotIn('id', $excludeSessionIds);
        }

        if ($endAt !== null) {
            return $this->applyTimeOverlapScope($query, $startAt, $endAt)
                ->orderBy('scheduled_at')
                ->first();
        }

        return $query->where(function ($q) use ($startAt) {
            $q->where(function ($q1) use ($startAt) {
                $q1->whereNotNull('scheduled_end_at')
                   ->where('scheduled_at', '<=', $startAt)
                   ->where('scheduled_end_at', '>', $startAt);
            })->orWhere(function ($q2) use ($startAt) {
                $q2->whereNull('scheduled_end_at')
                   ->where('scheduled_at', '=', $startAt);
            });
        })
            ->orderBy('scheduled_at')
            ->first();
    }

    private function formatStatusLabel(?string $status): string
    {
        return match ($status) {
            'approved' => 'Disetujui',
            'pending' => 'Menunggu Persetujuan',
            'completed' => 'Selesai',
            'rejected' => 'Ditolak',
            default => ucfirst((string) $status),
        };
    }

    private function formatStudentConflictMessage(
        MentoringSession $conflict,
        bool $isSelf,
        ?string $studentName = null
    ): string {
        $dosenName = $conflict->dosen?->name ?? 'Dosen Pembimbing';
        $dateStr = $conflict->scheduled_at->format('d/m/Y');
        $statusLabel = $this->formatStatusLabel($conflict->status);
        [$busyStart, $busyEnd, $isArrivalWindow] = $this->getStudentSessionBusyWindow($conflict);

        $timeInfo = $isArrivalWindow
            ? "pada {$dateStr} (slot kedatangan {$busyStart->format('H:i')} - {$busyEnd->format('H:i')} WIB dari jadwal {$conflict->time_range})"
            : "pada {$dateStr} pukul {$conflict->time_range}";

        if ($isSelf) {
            $msg = "Anda sudah memiliki jadwal bimbingan lain dengan {$dosenName} {$timeInfo} (Status: {$statusLabel}).";

            if (
                !$isArrivalWindow
                && $conflict->scheduled_end_at
                && $conflict->scheduled_at->diffInMinutes($conflict->scheduled_end_at) > self::STUDENT_ARRIVAL_SLOT_MINUTES
                && $conflict->status === 'approved'
            ) {
                $msg .= ' Silakan konfirmasi jam kedatangan Anda terlebih dahulu pada sesi tersebut agar jam lainnya dapat digunakan untuk bimbingan dengan dosen lain.';
            }

            return $msg;
        }

        $displayStudent = $studentName ?: 'Mahasiswa';

        return "Mahasiswa {$displayStudent} sudah memiliki jadwal bimbingan lain dengan {$dosenName} {$timeInfo} (Status: {$statusLabel}).";
    }

    private function formatDosenConflictMessage(
        MentoringSession $conflict,
        string $context,
        ?string $fallbackDosenName = null
    ): string {
        $dosenName = $conflict->dosen?->name ?? $fallbackDosenName ?? 'Dosen yang dipilih';
        $dateStr = $conflict->scheduled_at->format('d/m/Y');
        $statusLabel = $this->formatStatusLabel($conflict->status);
        $detail = "pada {$dateStr} pukul {$conflict->time_range} (Status: {$statusLabel})";

        return match ($context) {
            'student_booking' => "Dosen pembimbing ({$dosenName}) sudah memiliki jadwal bimbingan lain {$detail}. Silakan pilih waktu di luar rentang tersebut.",
            'dosen_self' => "Anda sudah memiliki jadwal bimbingan lain yang bentrok {$detail}.",
            'update_dosen' => "Terdapat jadwal bimbingan lain yang bentrok untuk dosen pembimbing ini {$detail}.",
            default => "{$dosenName} sudah memiliki jadwal bimbingan lain yang bentrok {$detail}.",
        };
    }

    /**
     * Update / Reschedule an existing mentoring session (Single or Group),
     * optionally adding missed students atomically so notifications are only sent once
     * with the final saved schedule.
     */
    public function updateSession(MentoringSession $session, array $data)
    {
        $user = Auth::user();

        if ($session->status === 'completed') {
            throw new \Exception('Sesi bimbingan yang sudah selesai tidak dapat diubah / dijadwalkan ulang.');
        }

        $scheduledAt = \Carbon\Carbon::parse($data['scheduled_at'])->format('Y-m-d H:i:00');
        $scheduledEndAt = !empty($data['scheduled_end_at'])
            ? \Carbon\Carbon::parse($data['scheduled_end_at'])->format('Y-m-d H:i:00')
            : null;
        $data['scheduled_at'] = $scheduledAt;
        $data['scheduled_end_at'] = $scheduledEndAt;
        $targetDosenId = $session->dosen_id ?? Auth::id();
        $applyToGroup = !empty($data['apply_to_group']);
        $rawAddThesisIds = array_values(array_unique(array_filter(array_map('intval', $data['add_thesis_ids'] ?? []))));

        $session->loadMissing('thesis.student');

        if ($applyToGroup) {
            // Find all peer sessions of this lecturer at the exact same original scheduled_at (not completed)
            $targetSessions = MentoringSession::where('dosen_id', $targetDosenId)
                ->where('scheduled_at', $session->scheduled_at)
                ->where('status', '!=', 'completed')
                ->with('thesis.student')
                ->get();

            if (!$targetSessions->contains('id', $session->id)) {
                $targetSessions->push($session);
            }
        } else {
            $targetSessions = collect([$session]);
        }

        $targetSessionIds = $targetSessions->pluck('id')->toArray();

        $currentEndAt = $session->scheduled_end_at ? $session->scheduled_end_at->format('Y-m-d H:i:00') : null;
        $timeChanged = $session->scheduled_at->format('Y-m-d H:i:00') !== $scheduledAt
            || $currentEndAt !== $scheduledEndAt;
        $detailsChanged = $timeChanged
            || (string) $session->topic !== (string) $data['topic']
            || (string) $session->type !== (string) $data['type']
            || (string) ($session->location ?? '') !== (string) ($data['location'] ?? '')
            || (string) ($session->notes ?? '') !== (string) ($data['notes'] ?? '');

        // Resolve & validate any missed students staged for addition
        $thesesToAdd = collect();
        if (!empty($rawAddThesisIds)) {
            $enrolledThesisIds = $targetSessions->pluck('thesis_id')->filter()->unique()->toArray();
            if (!$timeChanged) {
                $siblingThesisIds = MentoringSession::where('dosen_id', $targetDosenId)
                    ->where('scheduled_at', $session->scheduled_at)
                    ->where('status', '!=', 'rejected')
                    ->pluck('thesis_id')
                    ->toArray();
                $enrolledThesisIds = array_values(array_unique(array_merge($enrolledThesisIds, $siblingThesisIds)));
            }

            $candidateThesisIds = array_values(array_diff($rawAddThesisIds, $enrolledThesisIds));

            if (!empty($candidateThesisIds)) {
                $thesesQuery = Thesis::with('student')
                    ->whereIn('id', $candidateThesisIds)
                    ->where('status', 'active');

                if ($user->role === 'dosen') {
                    $thesesQuery->where(function ($q) use ($user) {
                        $q->where('pembimbing1_id', $user->id)
                          ->orWhere('pembimbing2_id', $user->id);
                    });
                } elseif (in_array($user->role, ['admin', 'kaprodi']) && $targetDosenId) {
                    $thesesQuery->where(function ($q) use ($targetDosenId) {
                        $q->where('pembimbing1_id', $targetDosenId)
                          ->orWhere('pembimbing2_id', $targetDosenId);
                    });
                }

                $thesesToAdd = $thesesQuery->get();
            }

            if ($thesesToAdd->isEmpty()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'add_thesis_ids' => 'Mahasiswa yang dipilih tidak valid atau sudah terdaftar pada jadwal bimbingan ini.',
                ]);
            }
        }

        // 1. Check Dosen conflict at the new time range (excluding target sessions)
        $existingDosenSession = $this->findDosenConflict(
            (int) $targetDosenId,
            $scheduledAt,
            $scheduledEndAt,
            $targetSessionIds
        );

        if ($existingDosenSession) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'scheduled_at' => $this->formatDosenConflictMessage($existingDosenSession, 'update_dosen'),
            ]);
        }

        // 2. Check Student conflict for each existing student at the new time range
        foreach ($targetSessions as $existingSession) {
            $stThesis = $existingSession->thesis;
            if ($stThesis) {
                $existingStudentSession = $this->findStudentConflict(
                    (int) $stThesis->student_id,
                    $scheduledAt,
                    $scheduledEndAt,
                    $targetSessionIds
                );

                if ($existingStudentSession) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'scheduled_at' => $this->formatStudentConflictMessage($existingStudentSession, false, $stThesis->student?->name),
                    ]);
                }
            }
        }

        // 3. Check Student conflict for each newly added student at the new time range
        foreach ($thesesToAdd as $thesis) {
            $existingStudentSession = $this->findStudentConflict(
                (int) $thesis->student_id,
                $scheduledAt,
                $scheduledEndAt
            );

            if ($existingStudentSession) {
                $studentName = $thesis->student->name ?? 'Mahasiswa';
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'add_thesis_ids' => $this->formatStudentConflictMessage($existingStudentSession, false, $studentName),
                ]);
            }
        }

        $oldDate = $session->compact_date_time;
        $newDateRange = \Carbon\Carbon::parse($scheduledAt)->format('d/m/Y H:i')
            . ($scheduledEndAt ? ' - ' . \Carbon\Carbon::parse($scheduledEndAt)->format('H:i') : '');
        $shouldUpdateExisting = $detailsChanged || $thesesToAdd->isEmpty();
        $rescheduleNotifications = [];
        $addedNotifications = [];
        $createdSessions = collect();

        DB::transaction(function () use (
            $user,
            $session,
            $targetSessions,
            $thesesToAdd,
            $targetDosenId,
            $scheduledAt,
            $scheduledEndAt,
            $data,
            $timeChanged,
            $oldDate,
            $newDateRange,
            $shouldUpdateExisting,
            &$rescheduleNotifications,
            &$addedNotifications,
            &$createdSessions
        ) {
            if ($shouldUpdateExisting) {
                foreach ($targetSessions as $existingSession) {
                    $existingSession->update([
                        'scheduled_at'     => $scheduledAt,
                        'scheduled_end_at' => $scheduledEndAt,
                        'topic'            => $data['topic'],
                        'type'             => $data['type'],
                        'location'         => $data['location'] ?? null,
                        'notes'            => $data['notes'] ?? null,
                        'student_attendance_status' => ($timeChanged && in_array($user->role, ['dosen', 'admin', 'kaprodi'])) ? 'pending' : $existingSession->student_attendance_status,
                        'student_arrival_time'      => ($timeChanged && in_array($user->role, ['dosen', 'admin', 'kaprodi'])) ? null : $existingSession->student_arrival_time,
                        'student_attendance_reason' => ($timeChanged && in_array($user->role, ['dosen', 'admin', 'kaprodi'])) ? null : $existingSession->student_attendance_reason,
                        'student_confirmed_at'      => ($timeChanged && in_array($user->role, ['dosen', 'admin', 'kaprodi'])) ? null : $existingSession->student_confirmed_at,
                    ]);

                    if ($existingSession->thesis?->student) {
                        $rescheduleNotifications[] = [$existingSession->thesis->student, $existingSession];
                    }
                }

                if ($targetSessions->count() > 1) {
                    ActivityLog::log(
                        'Reschedule Bimbingan Bersama',
                        "{$user->name} memperbarui jadwal bimbingan bersama untuk {$targetSessions->count()} mahasiswa (dari {$oldDate} menjadi {$newDateRange}): {$data['topic']}",
                        'Bimbingan',
                        $session
                    );
                } else {
                    $studentName = $session->thesis?->student?->name ?? 'Mahasiswa';
                    ActivityLog::log(
                        'Reschedule Bimbingan',
                        "{$user->name} memperbarui jadwal bimbingan {$studentName} (dari {$oldDate} menjadi {$newDateRange}): {$data['topic']}",
                        'Bimbingan',
                        $session
                    );
                }
            }

            foreach ($thesesToAdd as $thesis) {
                $newSession = MentoringSession::create([
                    'thesis_id'                 => $thesis->id,
                    'dosen_id'                  => $targetDosenId,
                    'scheduled_at'              => $scheduledAt,
                    'scheduled_end_at'          => $scheduledEndAt,
                    'topic'                     => $data['topic'],
                    'type'                      => $data['type'],
                    'location'                  => $data['location'] ?? null,
                    'notes'                     => $data['notes'] ?? null,
                    'status'                    => 'approved',
                    'student_attendance_status' => 'pending',
                    'student_attendance_reason' => null,
                    'student_confirmed_at'      => null,
                ]);

                $createdSessions->push($newSession);

                ActivityLog::log(
                    'Penambahan Peserta Bimbingan',
                    "{$user->name} menambahkan {$thesis->student->name} ke jadwal bimbingan bersama ({$data['topic']})",
                    'Bimbingan',
                    $newSession
                );

                if ($thesis->student) {
                    $addedNotifications[] = [$thesis->student, $newSession];
                }
            }
        });

        // Dispatch notifications only after the transaction succeeds
        foreach ($rescheduleNotifications as [$student, $updatedSession]) {
            $student->notify(new MentoringRescheduledNotification($updatedSession));
        }

        foreach ($addedNotifications as [$student, $newSession]) {
            $student->notify(new MentoringScheduledByDosenNotification($newSession));
        }

        $totalSessionsCount = $targetSessions->count() + $createdSessions->count();

        return [
            'type'            => $totalSessionsCount > 1 ? 'group' : 'single',
            'count'           => $targetSessions->count(),
            'updated_count'   => $shouldUpdateExisting ? $targetSessions->count() : 0,
            'added_count'     => $createdSessions->count(),
            'added_students'  => $thesesToAdd->map(fn ($t) => $t->student?->name)->filter()->implode(', '),
            'details_changed' => $detailsChanged,
            'session'         => $session,
        ];
    }

    private function handleDosenStore(array $data)
    {
        $user = Auth::user();
        $scheduledAt = \Carbon\Carbon::parse($data['scheduled_at'])->format('Y-m-d H:i:00');
        $scheduledEndAt = !empty($data['scheduled_end_at'])
            ? \Carbon\Carbon::parse($data['scheduled_end_at'])->format('Y-m-d H:i:00')
            : null;
        $data['scheduled_at'] = $scheduledAt;
        $data['scheduled_end_at'] = $scheduledEndAt;

        // Normalize thesis IDs from either thesis_ids array or thesis_id string
        $thesisIds = $data['thesis_ids'] ?? (isset($data['thesis_id']) ? (is_array($data['thesis_id']) ? $data['thesis_id'] : [$data['thesis_id']]) : []);

        $isAll = in_array('all', $thesisIds);

        if ($isAll) {
            $thesesQuery = Thesis::with('student')->where('status', 'active');
            if ($user->role === 'dosen') {
                $thesesQuery->where(function($q) {
                    $q->where('pembimbing1_id', Auth::id())
                      ->orWhere('pembimbing2_id', Auth::id());
                });
            } elseif (in_array($user->role, ['admin', 'kaprodi']) && !empty($data['dosen_id'])) {
                if ($data['dosen_id'] === 'p2') {
                    $thesesQuery->whereNotNull('pembimbing2_id');
                } else {
                    $targetDosenId = $data['dosen_id'];
                    $thesesQuery->where(function($q) use ($targetDosenId) {
                        $q->where('pembimbing1_id', $targetDosenId)
                          ->orWhere('pembimbing2_id', $targetDosenId);
                    });
                }
            }
            $theses = $thesesQuery->get();
        } else {
            $theses = Thesis::with('student')->whereIn('id', $thesisIds)->where('status', 'active')->get();
        }

        if ($theses->isEmpty()) {
            throw new \Exception('Tidak ada mahasiswa bimbingan aktif yang dipilih.');
        }

        // 1. Check Dosen conflict at this time slot
        $targetDosenId = ($user->role === 'dosen') ? Auth::id() : null;
        if (in_array($user->role, ['admin', 'kaprodi']) && !empty($data['dosen_id']) && !in_array($data['dosen_id'], ['p1', 'p2'])) {
            $targetDosenId = $data['dosen_id'];
        }

        if ($targetDosenId) {
            $existingDosenSession = $this->findDosenConflict(
                (int) $targetDosenId,
                $scheduledAt,
                $scheduledEndAt
            );

            if ($existingDosenSession) {
                $dosenName = User::find($targetDosenId)?->name ?? 'Dosen yang dipilih';
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'scheduled_at' => $this->formatDosenConflictMessage(
                        $existingDosenSession,
                        $user->role === 'dosen' ? 'dosen_self' : 'dosen_other',
                        $dosenName
                    ),
                ]);
            }
        }

        // 2. Check each student for conflicting sessions at scheduled time range
        foreach ($theses as $thesis) {
            if ($user->role === 'dosen' && $thesis->pembimbing1_id !== Auth::id() && $thesis->pembimbing2_id !== Auth::id()) {
                throw new \Exception("Akses ditolak untuk skripsi mahasiswa {$thesis->student->name}.", 403);
            }

            $existingStudentSession = $this->findStudentConflict(
                (int) $thesis->student_id,
                $scheduledAt,
                $scheduledEndAt
            );

            if ($existingStudentSession) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'scheduled_at' => $this->formatStudentConflictMessage($existingStudentSession, false, $thesis->student?->name),
                ]);
            }
        }

        // 3. Create mentoring session for each student
        $createdSessions = collect();
        $isGroup = $theses->count() > 1;

        foreach ($theses as $thesis) {
            $session = $this->createSessionForThesis($thesis, $data, 'approved');
            $createdSessions->push($session);

            ActivityLog::log(
                $isGroup ? 'Jadwal Bimbingan Kelompok' : 'Jadwal Bimbingan', 
                "{$user->name} menjadwalkan bimbingan untuk {$thesis->student->name}: {$data['topic']}", 
                'Bimbingan', 
                $session
            );

            if ($thesis->student) {
                $thesis->student->notify(new MentoringScheduledByDosenNotification($session));
            }
        }

        if ($isGroup) {
            return ['count' => $theses->count(), 'type' => 'mass'];
        }

        return ['count' => 1, 'type' => 'single', 'session' => $createdSessions->first()];
    }

    private function handleStudentStore(array $data)
    {
        $thesis = Thesis::where('student_id', Auth::id())->firstOrFail();

        $allowedAdvisorIds = array_values(array_filter([
            $thesis->pembimbing1_id ? (int) $thesis->pembimbing1_id : null,
            $thesis->pembimbing2_id ? (int) $thesis->pembimbing2_id : null,
        ]));

        if (!in_array((int) $data['dosen_id'], $allowedAdvisorIds, true)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'dosen_id' => 'Dosen yang dipilih bukan dosen pembimbing resmi pada skripsi Anda.',
            ]);
        }
        
        $scheduledAt = \Carbon\Carbon::parse($data['scheduled_at'])->format('Y-m-d H:i:00');
        $scheduledEndAt = !empty($data['scheduled_end_at'])
            ? \Carbon\Carbon::parse($data['scheduled_end_at'])->format('Y-m-d H:i:00')
            : null;

        $existingStudentSession = $this->findStudentConflict(
            (int) Auth::id(),
            $scheduledAt,
            $scheduledEndAt
        );

        if ($existingStudentSession) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'scheduled_at' => $this->formatStudentConflictMessage($existingStudentSession, true),
            ]);
        }

        $existingDosenSession = $this->findDosenConflict(
            (int) $data['dosen_id'],
            $scheduledAt,
            $scheduledEndAt
        );

        if ($existingDosenSession) {
            $targetDosenName = User::find($data['dosen_id'])?->name ?? 'Dosen yang dipilih';
            throw \Illuminate\Validation\ValidationException::withMessages([
                'scheduled_at' => $this->formatDosenConflictMessage($existingDosenSession, 'student_booking', $targetDosenName),
            ]);
        }

        $session = MentoringSession::create([
            'thesis_id' => $thesis->id,
            'dosen_id' => $data['dosen_id'],
            'scheduled_at' => $scheduledAt,
            'scheduled_end_at' => $scheduledEndAt,
            'topic' => $data['topic'],
            'type' => $data['type'],
            'location' => $data['location'] ?? null,
            'notes' => $data['notes'] ?? null,
            'status' => 'pending',
            'student_attendance_status' => 'attending',
            'student_confirmed_at' => now(),
        ]);

        ActivityLog::log('Pengajuan Bimbingan', "Mahasiswa mengajukan bimbingan: {$data['topic']}", 'Bimbingan', $session);

        $dosen = User::find($data['dosen_id']);
        $dosen->notify(new GeneralNotification(
            'Pengajuan Bimbingan',
            "Mahasiswa " . Auth::user()->name . " mengajukan bimbingan: {$data['topic']}",
            route('mentoring-sessions.index'),
            'info'
        ));
        
        $dosen->notify(new \App\Notifications\MentoringRequested($session));
        
        return ['type' => 'student'];
    }

    private function createSessionForThesis(Thesis $thesis, array $data, string $status)
    {
        if (in_array(Auth::user()->role, ['admin', 'kaprodi'])) {
            if (!empty($data['dosen_id'])) {
                if ($data['dosen_id'] === 'p2') {
                    $dosenId = $thesis->pembimbing2_id ?? $thesis->pembimbing1_id ?? Auth::id();
                } else {
                    $dosenId = $data['dosen_id'];
                }
            } else {
                $dosenId = $thesis->pembimbing1_id ?? $thesis->pembimbing2_id ?? Auth::id();
            }
        } else {
            $dosenId = Auth::id();
        }

        return MentoringSession::create([
            'thesis_id' => $thesis->id,
            'dosen_id' => $dosenId,
            'scheduled_at' => $data['scheduled_at'],
            'scheduled_end_at' => $data['scheduled_end_at'] ?? null,
            'topic' => $data['topic'],
            'type' => $data['type'],
            'location' => $data['location'] ?? null,
            'notes' => $data['notes'] ?? null,
            'status' => $status,
            'student_attendance_status' => 'pending',
            'student_attendance_reason' => null,
            'student_confirmed_at' => null,
        ]);
    }

    /**
     * Confirm attendance by student.
     */
    public function confirmAttendance(MentoringSession $session, array $data)
    {
        $status = $data['status']; // 'attending' or 'permission'
        $reason = $status === 'permission' ? ($data['reason'] ?? null) : null;
        $arrivalTime = $status === 'attending' ? ($data['arrival_time'] ?? null) : null;

        if ($status === 'attending' && $arrivalTime && $session->scheduled_at) {
            $session->loadMissing('thesis');
            $studentId = $session->thesis?->student_id ?? Auth::id();
            $arrivalStart = $session->scheduled_at->copy()->setTimeFromTimeString($arrivalTime);
            $arrivalEnd = $arrivalStart->copy()->addMinutes(self::STUDENT_ARRIVAL_SLOT_MINUTES);

            if ($session->scheduled_end_at && $arrivalStart->lt($session->scheduled_end_at) && $arrivalEnd->gt($session->scheduled_end_at)) {
                $arrivalEnd = $session->scheduled_end_at->copy();
            }

            $conflict = $this->findStudentConflict(
                (int) $studentId,
                $arrivalStart->format('Y-m-d H:i:00'),
                $arrivalEnd->format('Y-m-d H:i:00'),
                [$session->id]
            );

            if ($conflict) {
                $dosenName = $conflict->dosen?->name ?? 'Dosen Pembimbing';
                $dateStr = $conflict->scheduled_at->format('d/m/Y');
                $statusLabel = $this->formatStatusLabel($conflict->status);
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'arrival_time' => "Jam kedatangan {$arrivalTime} WIB bentrok dengan jadwal bimbingan Anda bersama {$dosenName} pada {$dateStr} pukul {$conflict->time_range} (Status: {$statusLabel}). Silakan pilih jam kedatangan lain.",
                ]);
            }
        }

        $session->update([
            'student_attendance_status' => $status,
            'student_arrival_time' => $arrivalTime,
            'student_attendance_reason' => $reason,
            'student_confirmed_at' => now(),
        ]);

        $arrivalText = ($status === 'attending' && $arrivalTime) ? " (estimasi tiba pukul {$arrivalTime} WIB)" : '';
        $statusText = $status === 'attending' ? "Akan Hadir{$arrivalText}" : 'Izin (Berhalangan Hadir)';
        $studentName = $session->thesis->student->name ?? Auth::user()->name;

        // Log Activity
        ActivityLog::log(
            'Konfirmasi Kehadiran Bimbingan',
            "Mahasiswa {$studentName} mengonfirmasi: {$statusText} pada sesi bimbingan {$session->topic}" . ($reason ? " (Alasan: {$reason})" : ""),
            'Bimbingan',
            $session
        );

        // Notify Dosen
        if ($session->dosen) {
            $session->dosen->notify(new GeneralNotification(
                'Konfirmasi Kehadiran Mahasiswa',
                "Mahasiswa {$studentName} telah mengonfirmasi {$statusText} pada sesi bimbingan: {$session->topic}" . ($reason ? " (Alasan: {$reason})" : ""),
                route('mentoring-sessions.index'),
                $status === 'attending' ? 'success' : 'warning'
            ));
        }

        return $status === 'attending'
            ? ($arrivalTime
                ? "Terima kasih, konfirmasi kehadiran (Akan Hadir pukul {$arrivalTime} WIB) berhasil disimpan."
                : 'Terima kasih, konfirmasi kehadiran (Akan Hadir) berhasil disimpan.')
            : 'Konfirmasi izin berhasil dikirimkan ke Dosen Pembimbing.';
    }

    /**
     * Update status of a mentoring session.
     */
    public function updateStatus(MentoringSession $session, array $data)
    {
        // Determine whether to send WhatsApp notification to student:
        // 1. Explicit override if provided in $data['notify_student_wa'].
        // 2. Otherwise: if session is in the past (scheduled_at > 12 hours ago), default to FALSE (silent)
        //    to protect the WhatsApp gateway from mass bans during backlog cleanup.
        // 3. For current/future or upcoming sessions, default to TRUE.
        $isPastSession = $session->scheduled_at && $session->scheduled_at->lt(now()->subHours(12));
        $sendWhatsApp = array_key_exists('notify_student_wa', $data)
            ? (bool) $data['notify_student_wa']
            : ! $isPastSession;

        if ($data['status'] === 'absent') {
            $session->update([
                'status' => 'completed',
                'is_absent' => true,
                'feedback' => $data['feedback'] ?? null,
            ]);

            if ($session->thesis?->student) {
                $session->thesis->student->notify(new \App\Notifications\MentoringStatusUpdatedNotification(
                    $session,
                    'absent',
                    $data['feedback'] ?? null,
                    $sendWhatsApp
                ));
            }

            $message = 'Sesi bimbingan ditandai sebagai: Tidak Hadir.';
        } else {
            $oldStatus = $session->status;
            $wasAbsent = (bool) $session->is_absent;
            
            $updatePayload = [
                'status' => $data['status'],
                'is_absent' => false,
                'feedback' => array_key_exists('feedback', $data) ? $data['feedback'] : $session->feedback,
            ];

            if (array_key_exists('feedback_document_url', $data)) {
                $updatePayload['feedback_document_url'] = $data['feedback_document_url'] ?: null;
            }

            $session->update($updatePayload);

            // Jika status tetap completed (revisi catatan hasil bimbingan)
            if ($oldStatus === 'completed' && !$wasAbsent && $data['status'] === 'completed') {
                $studentName = $session->thesis?->student?->name ?? 'Mahasiswa';
                ActivityLog::log(
                    'Revisi Catatan Bimbingan',
                    "Dosen memperbarui catatan hasil bimbingan untuk {$studentName} ({$session->topic})",
                    'Bimbingan',
                    $session
                );

                if ($session->thesis?->student) {
                    $session->thesis->student->notify(new GeneralNotification(
                        'Catatan Bimbingan Diperbarui',
                        "Dosen pembimbing telah memperbarui catatan hasil bimbingan Anda: {$session->topic}",
                        route('mentoring-sessions.index'),
                        'info'
                    ));
                }

                return 'Catatan hasil bimbingan berhasil diperbarui.';
            }

            $session->thesis?->student?->notify(new GeneralNotification(
                'Status Bimbingan Diperbarui',
                "Status bimbingan Anda ({$session->topic}) diperbarui menjadi: " . strtoupper($data['status']),
                route('mentoring-sessions.index'),
                $data['status'] === 'approved' ? 'success' : ($data['status'] === 'rejected' ? 'danger' : 'info')
            ));

            if ($session->thesis?->student) {
                $session->thesis->student->notify(new \App\Notifications\MentoringStatusUpdatedNotification(
                    $session,
                    $data['status'],
                    $data['feedback'] ?? null,
                    $sendWhatsApp
                ));
            }

            if ($wasAbsent && $data['status'] === 'approved') {
                $message = 'Status tidak hadir berhasil dibatalkan dan jadwal bimbingan kembali aktif.';
            } else {
                $message = 'Status sesi bimbingan diperbarui menjadi: ' . ucfirst($data['status']);
            }
        }

        ActivityLog::log('Update Status Bimbingan', "Dosen memperbarui status bimbingan ({$session->topic}) menjadi: " . strtoupper($data['status']), 'Bimbingan', $session);

        return $message;
    }

    /**
     * Bulk update status of multiple mentoring sessions.
     */
    public function bulkUpdateStatus($sessions, array $data): array
    {
        $updatedCount = 0;
        $status = $data['status'];
        $notifyStudentWa = array_key_exists('notify_student_wa', $data)
            ? (bool) $data['notify_student_wa']
            : false; // default for bulk operations is FALSE to avoid blast bans

        \DB::transaction(function () use ($sessions, $data, $status, $notifyStudentWa, &$updatedCount) {
            foreach ($sessions as $session) {
                $this->updateStatus($session, [
                    'status' => $status,
                    'feedback' => $data['feedback'] ?? null,
                    'feedback_document_url' => $data['feedback_document_url'] ?? null,
                    'notify_student_wa' => $notifyStudentWa,
                ]);
                $updatedCount++;
            }
        });

        if ($status === 'absent') {
            $message = "Berhasil menandai {$updatedCount} mahasiswa sebagai Tidak Hadir (Absen).";
        } elseif ($status === 'completed') {
            $message = "Berhasil menyelesaikan bimbingan untuk {$updatedCount} mahasiswa secara massal.";
        } else {
            $message = "Berhasil memperbarui status {$updatedCount} jadwal bimbingan.";
        }

        return [
            'count' => $updatedCount,
            'message' => $message,
        ];
    }

    /**
     * Upload document for a mentoring session.
     */
    public function uploadDocument(MentoringSession $session, $url)
    {
        if (!$url) {
            throw new \Exception('Link Google Drive tidak ditemukan.');
        }

        if ($session->document_path && !filter_var($session->document_path, FILTER_VALIDATE_URL) && Storage::disk(config('filesystems.default'))->exists($session->document_path)) {
            Storage::disk(config('filesystems.default'))->delete($session->document_path);
        }

        $session->update([
            'document_path'          => $url,
            'document_original_name' => 'Link Google Drive',
        ]);

        try {
            ActivityLog::log('Upload Dokumen Bimbingan', "Mahasiswa melampirkan link dokumen bimbingan", 'Bimbingan', $session);
        } catch (\Exception $e) {
            // Abaikan error log aktivitas jika terjadi masalah (misal database atau koneksi)
        }

        return 'Link Google Drive';
    }

    /**
     * Delete document from a mentoring session.
     */
    public function deleteDocument(MentoringSession $session)
    {
        if ($session->document_path && !filter_var($session->document_path, FILTER_VALIDATE_URL) && Storage::disk('local')->exists($session->document_path)) {
            Storage::disk('local')->delete($session->document_path);
        }

        $session->update([
            'document_path'          => null,
            'document_original_name' => null,
        ]);
    }

    /**
     * Cancel / Delete a mentoring session (Single or Group).
     */
    public function cancelSession(MentoringSession $session, array $data)
    {
        $user = Auth::user();
        $reason = !empty($data['reason']) ? trim($data['reason']) : 'Tidak ada alasan khusus yang dicantumkan.';
        $applyToGroup = !empty($data['apply_to_group']);

        if ($session->status === 'completed') {
            throw new \Exception('Sesi bimbingan yang sudah selesai tidak dapat dibatalkan.');
        }

        if ($applyToGroup && in_array($user->role, ['dosen', 'admin', 'kaprodi'])) {
            $groupSessions = MentoringSession::where('dosen_id', $session->dosen_id)
                ->where('scheduled_at', $session->scheduled_at)
                ->where('status', '!=', 'completed')
                ->with(['thesis.student', 'dosen'])
                ->get();

            if (!$groupSessions->contains('id', $session->id)) {
                $groupSessions->push($session);
            }

            $count = $groupSessions->count();
            $formattedDate = $session->scheduled_at->locale('id')->translatedFormat('l, d F Y H:i');

            foreach ($groupSessions as $gSession) {
                $student = $gSession->thesis?->student;
                if ($student) {
                    $student->notify(new MentoringCancelledNotification($gSession, $user, $reason));
                }

                ActivityLog::log(
                    'Pembatalan Bimbingan Bersama',
                    "{$user->name} membatalkan sesi bimbingan bersama ({$gSession->topic}) untuk {$student?->name} pada {$formattedDate} WIB. Alasan: {$reason}",
                    'Bimbingan',
                    $gSession
                );

                if ($gSession->document_path && !filter_var($gSession->document_path, FILTER_VALIDATE_URL) && Storage::disk('local')->exists($gSession->document_path)) {
                    Storage::disk('local')->delete($gSession->document_path);
                }

                $gSession->delete();
            }

            return ['type' => 'group', 'count' => $count];
        }

        // Single cancellation
        $formattedDate = $session->scheduled_at->locale('id')->translatedFormat('l, d F Y H:i');
        $student = $session->thesis?->student;
        $dosen = $session->dosen ?? $session->thesis?->pembimbing1;

        // If cancelled by Dosen/Admin/Kaprodi -> notify Student
        // If cancelled by Student -> notify Dosen
        if (in_array($user->role, ['dosen', 'admin', 'kaprodi'])) {
            if ($student) {
                $student->notify(new MentoringCancelledNotification($session, $user, $reason));
            }
        } else {
            if ($dosen) {
                $dosen->notify(new MentoringCancelledNotification($session, $user, $reason));
            }
        }

        ActivityLog::log(
            'Pembatalan Bimbingan',
            "{$user->name} membatalkan sesi bimbingan ({$session->topic}) pada {$formattedDate} WIB. Alasan: {$reason}",
            'Bimbingan',
            $session
        );

        if ($session->document_path && !filter_var($session->document_path, FILTER_VALIDATE_URL) && Storage::disk('local')->exists($session->document_path)) {
            Storage::disk('local')->delete($session->document_path);
        }

        $session->delete();

        return ['type' => 'single', 'count' => 1];
    }

    /**
     * Add missed student(s) to an existing mentoring session.
     */
    public function addStudentsToSession(MentoringSession $session, array $thesisIds): array
    {
        $user = Auth::user();

        if ($session->status === 'completed' || $session->status === 'rejected') {
            throw new \Exception('Tidak dapat menambahkan mahasiswa ke sesi bimbingan yang sudah selesai atau dibatalkan.');
        }

        // Clean & normalize thesis IDs
        $thesisIds = array_values(array_filter(array_map('intval', $thesisIds)));
        if (empty($thesisIds)) {
            throw new \Exception('Pilih minimal satu mahasiswa bimbingan.');
        }

        // Fetch sibling sessions in the exact same slot to know who is already enrolled
        $existingSessionTheses = MentoringSession::where('dosen_id', $session->dosen_id)
            ->where('scheduled_at', $session->scheduled_at)
            ->where('status', '!=', 'rejected')
            ->pluck('thesis_id')
            ->toArray();

        // Filter out any thesis IDs that are already in this session
        $targetThesisIds = array_diff($thesisIds, $existingSessionTheses);
        if (empty($targetThesisIds)) {
            throw new \Exception('Semua mahasiswa yang dipilih sudah terdaftar pada jadwal bimbingan ini.');
        }

        // Query active theses
        $thesesQuery = Thesis::with('student')->whereIn('id', $targetThesisIds)->where('status', 'active');
        if ($user->role === 'dosen') {
            $thesesQuery->where(function ($q) use ($user) {
                $q->where('pembimbing1_id', $user->id)
                  ->orWhere('pembimbing2_id', $user->id);
            });
        }
        $theses = $thesesQuery->get();

        if ($theses->isEmpty()) {
            throw new \Exception('Mahasiswa yang dipilih tidak valid atau tidak aktif sebagai mahasiswa bimbingan Anda.');
        }

        // Check conflicts for each student at session's scheduled time range
        $sessionStart = $session->scheduled_at->format('Y-m-d H:i:00');
        $sessionEnd = $session->scheduled_end_at ? $session->scheduled_end_at->format('Y-m-d H:i:00') : null;

        foreach ($theses as $thesis) {
            $existingStudentSession = $this->findStudentConflict(
                (int) $thesis->student_id,
                $sessionStart,
                $sessionEnd
            );

            if ($existingStudentSession) {
                $studentName = $thesis->student->name ?? 'Mahasiswa';
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'thesis_ids' => $this->formatStudentConflictMessage($existingStudentSession, false, $studentName),
                ]);
            }
        }

        $createdSessions = collect();

        foreach ($theses as $thesis) {
            $newSession = MentoringSession::create([
                'thesis_id' => $thesis->id,
                'dosen_id' => $session->dosen_id,
                'scheduled_at' => $session->scheduled_at,
                'scheduled_end_at' => $session->scheduled_end_at,
                'topic' => $session->topic,
                'type' => $session->type,
                'location' => $session->location,
                'notes' => $session->notes,
                'status' => 'approved',
                'student_attendance_status' => 'pending',
                'student_attendance_reason' => null,
                'student_confirmed_at' => null,
            ]);

            $createdSessions->push($newSession);

            ActivityLog::log(
                'Penambahan Peserta Bimbingan',
                "{$user->name} menambahkan {$thesis->student->name} ke jadwal bimbingan bersama ({$session->topic})",
                'Bimbingan',
                $newSession
            );

            if ($thesis->student) {
                $thesis->student->notify(new MentoringScheduledByDosenNotification($newSession));
            }
        }

        return [
            'count' => $createdSessions->count(),
            'students' => $theses->map(fn($t) => $t->student->name)->implode(', '),
        ];
    }
}

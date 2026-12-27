<?php

namespace App\Services;

use App\Models\Thesis;
use App\Models\MentoringSession;
use App\Models\SeminarApplication;
use App\Models\ThesisDefenseApplication;
use App\Models\SeminarScheduleDetail;
use App\Models\ThesisDefenseScheduleDetail;
use App\Models\ThesisDefenseRevision;
use App\Models\Announcement;
use App\Models\User;
use App\Models\Wave; use App\Services\ThesisAnalyticsService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class DashboardService
{
    public function getStudentData($user)
    {
        $data = [
            'thesis' => null,
            'upcomingSessions' => collect(),
            'pastSessionsCount' => 0,
            'pastSessionsCountP1' => 0,
            'pastSessionsCountP2' => 0,
            'recentLogbooks' => collect(),
            'seminar' => null,
            'defense' => null,
            'graduation' => null,
            'mySeminarSchedule' => null,
            'myDefenseSchedule' => null,
            'daysSinceLastSession' => null,
            'isStale' => false,
            'isCriticalStale' => false,
            'progress' => $this->calculateStudentProgress(null, 0, null, null),
            'activeWaveInfo' => null,
            'studentActionCenter' => [
                'items' => [],
                'total_actions' => 0,
                'unconfirmed_count' => 0,
                'pending_seminar_revisions' => 0,
                'pending_defense_revisions' => 0,
                'rejected_count' => 0,
            ],
            'studentProfileChecklist' => $this->buildStudentProfileChecklist($user),
            'studentResearchKeywords' => ['query' => '', 'chips' => [], 'raw_title' => ''],
            'studentBookmarksCount' => \App\Models\JournalBookmark::where('user_id', $user->id)->count(),
        ];

        $data['thesis'] = Thesis::with(['pembimbing1', 'pembimbing2'])
            ->where('student_id', $user->id)->first();

        if ($data['thesis']) {
            $thesis = $data['thesis'];
            $data['upcomingSessions'] = MentoringSession::with('dosen')
                ->where('thesis_id', $thesis->id)
                ->where('scheduled_at', '>=', now())
                ->whereIn('status', ['pending', 'approved'])
                ->orderBy('scheduled_at', 'asc')
                ->take(5)->get();

            $data['pastSessionsCount'] = MentoringSession::where('thesis_id', $thesis->id)
                ->where('status', 'completed')->where('is_absent', false)->count();

            $data['pastSessionsCountP1'] = MentoringSession::where('thesis_id', $thesis->id)
                ->where('dosen_id', $thesis->pembimbing1_id)
                ->where('status', 'completed')->where('is_absent', false)->count();

            $data['pastSessionsCountP2'] = MentoringSession::where('thesis_id', $thesis->id)
                ->where('dosen_id', $thesis->pembimbing2_id)
                ->where('status', 'completed')->where('is_absent', false)->count();

            $data['recentLogbooks'] = MentoringSession::with(['dosen', 'thesis'])
                ->where('thesis_id', $thesis->id)
                ->where('status', 'completed')
                ->where(function ($q) {
                    $q->whereNotNull('notes')->orWhereNotNull('feedback');
                })
                ->orderBy('scheduled_at', 'desc')
                ->paginate(5, ['*'], 'logbook_page');

            $data['seminar'] = SeminarApplication::where('thesis_id', $thesis->id)->latest('id')->first();
            $data['defense'] = ThesisDefenseApplication::where('thesis_id', $thesis->id)->latest('id')->first();
            $data['graduation'] = \App\Models\Graduation::where('thesis_id', $thesis->id)->first();

            $data['mySeminarSchedule'] = SeminarScheduleDetail::with(['schedule', 'revisions', 'examiner1', 'examiner2', 'thesis.pembimbing1', 'thesis.pembimbing2'])
                ->where('thesis_id', $thesis->id)->latest('id')->first();
            
            $data['myDefenseSchedule'] = ThesisDefenseScheduleDetail::with(['schedule', 'revisions', 'examiner1', 'examiner2', 'thesis.pembimbing1', 'thesis.pembimbing2'])
                ->where('thesis_id', $thesis->id)->latest('id')->first();

            $lastSession = MentoringSession::where('thesis_id', $thesis->id)
                ->where('status', 'completed')->orderBy('scheduled_at', 'desc')->first();
            
            $data['daysSinceLastSession'] = $lastSession ? abs((int)now()->diffInDays($lastSession->scheduled_at, true)) : ($thesis->created_at ? abs((int)now()->diffInDays($thesis->created_at, true)) : null);
            $data['isStale'] = $data['daysSinceLastSession'] !== null && $data['daysSinceLastSession'] > 7;
            $data['isCriticalStale'] = $data['daysSinceLastSession'] !== null && $data['daysSinceLastSession'] > 14;

            // Calculate Progress Data
            $data['progress'] = $this->calculateStudentProgress(
                $thesis, 
                $data['pastSessionsCount'], 
                $data['seminar'], 
                $data['defense'], 
                $data['mySeminarSchedule'], 
                $data['myDefenseSchedule'],
                $data['graduation']
            );

            // Auto-sync Graduation
            if ($thesis->status !== 'completed' && $data['progress']['isGraduated']) {
                $thesis->update(['status' => 'completed']);
                try {
                    \App\Models\ThesisRepository::archiveFromThesis($thesis);
                } catch (\Throwable $e) {
                    // Silently continue
                }
            }

            // Build Student Action Center (unconfirmed attendance, pending revisions, rejected applications)
            $data['studentActionCenter'] = $this->buildStudentActionCenter(
                $data['upcomingSessions'],
                $data['seminar'],
                $data['defense'],
                $data['graduation'],
                $data['mySeminarSchedule'],
                $data['myDefenseSchedule']
            );

            // Extract AI research keywords from thesis title for quick journal recommendations
            $displayTitle = $thesis->final_title ?: $thesis->title;
            if (!empty($displayTitle)) {
                $extracted = app(JournalAiService::class)->extractKeywords($displayTitle);
                $extracted['chips'] = array_slice($extracted['chips'] ?? [], 0, 5);
                $data['studentResearchKeywords'] = $extracted;
            }
        }

        // Active Wave Info (consistent with Lecturer & Admin dashboards)
        $activeWave = Wave::getCurrentActive();
        if ($activeWave) {
            $endDate = $activeWave->end_date ? \Carbon\Carbon::parse($activeWave->end_date)->endOfDay() : null;
            $daysRemaining = $endDate ? (int) now()->startOfDay()->diffInDays($endDate, false) : null;
            $data['activeWaveInfo'] = [
                'id' => $activeWave->id,
                'name' => $activeWave->name,
                'start_date' => $activeWave->start_date,
                'end_date' => $activeWave->end_date,
                'days_remaining' => $daysRemaining,
                'is_active' => (bool) $activeWave->is_active,
                'is_expired' => $endDate ? $endDate->isPast() : false,
            ];
        }

        $data['topicTrends'] = $this->getTopicTrends();
        
        return $data;
    }

    /**
     * Build prioritized actionable tasks for the Student Action Center.
     */
    private function buildStudentActionCenter($upcomingSessions, $seminar, $defense, $graduation, $mySeminarSchedule, $myDefenseSchedule): array
    {
        $items = [];

        // 1. Approved upcoming mentoring sessions awaiting attendance confirmation
        $unconfirmedSessions = $upcomingSessions->filter(function ($session) {
            return $session->status === 'approved'
                && !in_array($session->student_attendance_status, ['attending', 'permission'], true);
        });

        foreach ($unconfirmedSessions->take(2) as $session) {
            $dosenName = $session->dosen?->name ?? 'Dosen Pembimbing';
            $dateStr = $session->scheduled_at
                ? $session->scheduled_at->locale('id')->translatedFormat('d M Y, H:i') . ' WIB'
                : '-';
            $items[] = [
                'type' => 'attendance',
                'tone' => 'amber',
                'badge' => 'Konfirmasi Kehadiran',
                'title' => "Konfirmasi jadwal bimbingan bersama {$dosenName}",
                'subtitle' => "{$session->topic} • {$dateStr}",
                'cta' => 'Konfirmasi Sekarang',
                'url' => route('mentoring.student_index', ['highlight' => $session->id]),
            ];
        }

        // 2. Rejected applications needing document revision
        $rejectedCount = 0;
        if ($seminar && $seminar->status === 'rejected') {
            $rejectedCount++;
            $items[] = [
                'type' => 'rejected_seminar',
                'tone' => 'rose',
                'badge' => 'Berkas Seminar Ditolak',
                'title' => 'Pendaftaran Seminar Proposal perlu perbaikan berkas',
                'subtitle' => $seminar->admin_feedback ? \Illuminate\Support\Str::limit($seminar->admin_feedback, 110) : 'Periksa catatan verifikator dan unggah ulang dokumen yang ditolak.',
                'cta' => 'Perbaiki Berkas',
                'url' => route('seminar-applications.index'),
            ];
        }

        if ($defense && $defense->status === 'rejected') {
            $rejectedCount++;
            $items[] = [
                'type' => 'rejected_defense',
                'tone' => 'rose',
                'badge' => 'Berkas Sidang Ditolak',
                'title' => 'Pendaftaran Sidang Skripsi perlu perbaikan berkas',
                'subtitle' => $defense->admin_feedback ? \Illuminate\Support\Str::limit($defense->admin_feedback, 110) : 'Periksa catatan verifikator dan unggah ulang dokumen yang ditolak.',
                'cta' => 'Perbaiki Berkas',
                'url' => route('thesis-defense-applications.index'),
            ];
        }

        if ($graduation && $graduation->status === 'rejected') {
            $rejectedCount++;
            $items[] = [
                'type' => 'rejected_graduation',
                'tone' => 'rose',
                'badge' => 'Yudisium Perlu Perbaikan',
                'title' => 'Berkas Bebas Tanggungan / Yudisium ditolak',
                'subtitle' => $graduation->rejection_reason ? \Illuminate\Support\Str::limit($graduation->rejection_reason, 110) : 'Lengkapi ulang syarat bebas tanggungan Anda.',
                'cta' => 'Lengkapi Berkas',
                'url' => route('student.graduation'),
            ];
        }

        // 3. Pending Seminar Revisions
        $pendingSemRev = 0;
        if ($mySeminarSchedule && $mySeminarSchedule->revisions->isNotEmpty()) {
            $pendingSemRev = $mySeminarSchedule->revisions->where('status', '!=', 'approved')->count();
            if ($pendingSemRev > 0) {
                $totalSemRev = $mySeminarSchedule->revisions->count();
                $items[] = [
                    'type' => 'seminar_revision',
                    'tone' => 'blue',
                    'badge' => 'Revisi Seminar',
                    'title' => "{$pendingSemRev} dari {$totalSemRev} penguji Seminar menunggu penyelesaian revisi",
                    'subtitle' => 'Buka ruang diskusi revisi untuk mengunggah perbaikan naskah dan meminta ACC.',
                    'cta' => 'Buka Ruang Revisi',
                    'url' => route('student-seminar-revisions.index'),
                ];
            }
        }

        // 4. Pending Defense Revisions
        $pendingDefRev = 0;
        if ($myDefenseSchedule && $myDefenseSchedule->revisions->isNotEmpty()) {
            $pendingDefRev = $myDefenseSchedule->revisions->where('status', '!=', 'approved')->count();
            if ($pendingDefRev > 0) {
                $totalDefRev = $myDefenseSchedule->revisions->count();
                $items[] = [
                    'type' => 'defense_revision',
                    'tone' => 'blue',
                    'badge' => 'Revisi Sidang',
                    'title' => "{$pendingDefRev} dari {$totalDefRev} penguji Sidang menunggu penyelesaian revisi",
                    'subtitle' => 'Selesaikan revisi sidang akhir agar dapat membuka tahap Yudisium & SKL.',
                    'cta' => 'Buka Revisi Sidang',
                    'url' => route('student-defense-revisions.index'),
                ];
            }
        }

        return [
            'items' => $items,
            'total_actions' => $unconfirmedSessions->count() + $rejectedCount + ($pendingSemRev > 0 ? 1 : 0) + ($pendingDefRev > 0 ? 1 : 0),
            'unconfirmed_count' => $unconfirmedSessions->count(),
            'pending_seminar_revisions' => $pendingSemRev,
            'pending_defense_revisions' => $pendingDefRev,
            'rejected_count' => $rejectedCount,
        ];
    }

    /**
     * Evaluate student profile completeness across 5 actionable items on /profile.
     */
    private function buildStudentProfileChecklist($user): array
    {
        $checks = [
            'Email Aktif' => !empty($user->email),
            'Nomor WhatsApp' => !empty($user->phone_number),
            'Tanggal Lahir' => !empty($user->birth_date),
            'Foto Profil' => !empty($user->avatar),
            'Tanda Tangan Digital' => !empty($user->signature),
        ];

        $total = count($checks);
        $completed = count(array_filter($checks));
        $missing = array_keys(array_filter($checks, fn ($ok) => !$ok));

        return [
            'completed_count' => $completed,
            'total_count' => $total,
            'percent' => (int) round(($completed / max(1, $total)) * 100),
            'is_complete' => $completed === $total,
            'missing_labels' => $missing,
            'items' => $checks,
        ];
    }

    public function calculateStudentProgress($thesis, $pastSessionsCount, $seminar, $defense, $mySeminarSchedule = null, $myDefenseSchedule = null, $graduation = null, ?array $defenseRevisionStats = null, bool $preloaded = false)
    {
        if ($thesis && !$preloaded && $graduation === null) {
            $graduation = \App\Models\Graduation::where('thesis_id', $thesis->id)->first();
        }

        $isGraduated = ($thesis && $thesis->status === 'completed') || ($graduation && $graduation->status === 'approved' && !empty($graduation->skl_number));
        $pastSessions = (int)($pastSessionsCount ?? 0);

        // Revisions Check
        $hasDefenseRevisions = false;
        $allDefenseRevisionsApproved = false;
        if ($thesis) {
            if ($defenseRevisionStats !== null) {
                $hasDefenseRevisions = (bool) ($defenseRevisionStats['has_revisions'] ?? false);
                $allDefenseRevisionsApproved = (bool) ($defenseRevisionStats['all_approved'] ?? false);
            } else {
                $hasDefenseRevisions = ThesisDefenseRevision::whereHas('detail', function ($q) use ($thesis) {
                    $q->where('thesis_id', $thesis->id);
                })->exists();

                if ($hasDefenseRevisions) {
                    $allDefenseRevisionsApproved = !ThesisDefenseRevision::whereHas('detail', function ($q) use ($thesis) {
                        $q->where('thesis_id', $thesis->id);
                    })->where('status', '!=', 'approved')->exists();
                }
            }
        }

        // Lazy load schedule details if not passed (skipped when caller explicitly preloaded in batch)
        if ($thesis && !$preloaded && $mySeminarSchedule === null) {
            $mySeminarSchedule = SeminarScheduleDetail::with(['schedule', 'revisions'])->where('thesis_id', $thesis->id)->first();
        }
        if ($thesis && !$preloaded && $myDefenseSchedule === null) {
            $myDefenseSchedule = ThesisDefenseScheduleDetail::with(['schedule', 'revisions'])->where('thesis_id', $thesis->id)->first();
        }

        // Check if seminar schedule has finished
        $isSeminarScheduleFinished = false;
        if ($mySeminarSchedule) {
            $semDate = \Carbon\Carbon::parse($mySeminarSchedule->schedule->date ?? now())->format('Y-m-d');
            $semEnd = \Carbon\Carbon::parse($semDate . ' ' . \Carbon\Carbon::parse($mySeminarSchedule->end_time)->format('H:i:s'));
            $isSeminarScheduleFinished = $mySeminarSchedule->isGraded()
                || $mySeminarSchedule->isAllRevisionsApproved()
                || ($semEnd->isPast() && $mySeminarSchedule->isRevisionStarted());
        }

        // Check if defense schedule has finished
        $isDefenseScheduleFinished = false;
        if ($myDefenseSchedule) {
            $defDate = \Carbon\Carbon::parse($myDefenseSchedule->schedule->date ?? now())->format('Y-m-d');
            $defEnd = \Carbon\Carbon::parse($defDate . ' ' . \Carbon\Carbon::parse($myDefenseSchedule->end_time)->format('H:i:s'));
            $isDefenseScheduleFinished = $myDefenseSchedule->isGraded()
                || ($defEnd->isPast() && $hasDefenseRevisions);
        }

        // 1. Stage 1 (1. Pengajuan Judul): Thesis exists and is active or completed
        $stage1Done = $thesis && in_array($thesis->status, ['active', 'completed']);

        // Check seminar revisions
        $hasSeminarRevisions = false;
        $allSeminarRevisionsApproved = false;
        if ($mySeminarSchedule) {
            $hasSeminarRevisions = $mySeminarSchedule->isRevisionStarted();
            $allSeminarRevisionsApproved = $mySeminarSchedule->isAllRevisionsApproved();
        }

        // Check if student reached sidang or beyond
        $hasReachedSidang = ($defense && in_array($defense->status, ['pending', 'approved', 'completed', 'finished']))
            || ($thesis && (($thesis->is_acc_sidang_p1 && $thesis->is_acc_sidang_p2) || $thesis->isAccSidangFinal()))
            || $myDefenseSchedule !== null
            || $hasDefenseRevisions
            || $isGraduated;

        // 2. Stage 2 (2. Pendaftaran Seminar):
        // Seminar application is approved / scheduled / completed, or has seminar schedule, or has reached beyond
        $hasSeminarScheduled = ($seminar && in_array($seminar->status, ['approved', 'completed', 'finished']))
            || $mySeminarSchedule !== null
            || $hasSeminarRevisions
            || $hasReachedSidang
            || $isGraduated;
        $stage2Done = $stage1Done && $hasSeminarScheduled;

        // 3. Stage 3 (3. Revisi Seminar):
        // Seminar revisions all approved OR student has progressed to sidang / graduated
        $stage3Done = $stage2Done && (
            $allSeminarRevisionsApproved 
            || (!$hasSeminarRevisions && $isSeminarScheduleFinished)
            || $hasReachedSidang 
            || $isGraduated
        );

        // 4. Stage 4 (4. Pendaftaran Sidang):
        // Defense application is approved / scheduled / completed, or has defense schedule, or defense revisions exist, or graduated
        $hasDefenseScheduled = ($defense && in_array($defense->status, ['approved', 'completed', 'finished']))
            || $myDefenseSchedule !== null
            || $hasDefenseRevisions
            || $isGraduated;
        $stage4Done = $stage3Done && $hasDefenseScheduled;

        // 5. Stage 5 (5. Revisi Sidang):
        // Defense exam passed AND (all revisions approved or no revisions needed and exam passed) or graduated
        $defenseExamPassed = ($defense && in_array($defense->status, ['completed', 'finished']))
            || $isDefenseScheduleFinished
            || $hasDefenseRevisions
            || $isGraduated;
        $defenseRevisionsDone = (!$hasDefenseRevisions && $defenseExamPassed) || ($hasDefenseRevisions && $allDefenseRevisionsApproved) || $isGraduated;
        $stage5Done = $stage4Done && $defenseExamPassed && $defenseRevisionsDone;

        // 6. Stage 6 (6. Yudisium & SKL):
        // Bebas Tanggungan approved & SKL official number issued, or graduated
        $stage6Done = ($graduation && $graduation->status === 'approved') || $isGraduated;

        // If graduated, all prior steps are completed
        if ($isGraduated) {
            $stage1Done = true;
            $stage2Done = true;
            $stage3Done = true;
            $stage4Done = true;
            $stage5Done = true;
            $stage6Done = true;
        }

        // Determine current active stage (1 to 6)
        if (!$stage1Done) {
            $currentStage = 1;
            $progressPercent = $thesis ? 10 : 0;
        } elseif (!$stage2Done) {
            $currentStage = 2;
            $progressPercent = 15 + min(15, ($pastSessions / 8) * 15) + ($seminar ? 5 : 0); // 15% - 35%
        } elseif (!$stage3Done) {
            $currentStage = 3;
            $progressPercent = 40 + ($allSeminarRevisionsApproved ? 10 : 5); // 40% - 50%
        } elseif (!$stage4Done) {
            $currentStage = 4;
            $progressPercent = 55 + min(15, ($pastSessions / 8) * 15) + ($defense ? 5 : 0); // 55% - 70%
        } elseif (!$stage5Done) {
            $currentStage = 5;
            $progressPercent = 75 + ($hasDefenseRevisions && $allDefenseRevisionsApproved ? 10 : 0); // 75% - 85%
        } elseif (!$stage6Done) {
            $currentStage = 6;
            $progressPercent = 90 + ($graduation ? 5 : 0); // 90% - 95%
        } else {
            $currentStage = 6;
            $progressPercent = 100;
        }

        // Determine Status Types ('completed', 'active', 'locked')
        $stage1Status = $stage1Done ? 'completed' : 'active';
        $stage2Status = $stage2Done ? 'completed' : ($stage1Done ? 'active' : 'locked');
        $stage3Status = $stage3Done ? 'completed' : ($stage2Done ? 'active' : 'locked');
        $stage4Status = $stage4Done ? 'completed' : ($stage3Done ? 'active' : 'locked');
        $stage5Status = $stage5Done ? 'completed' : ($stage4Done ? 'active' : 'locked');
        $stage6Status = $stage6Done ? 'completed' : ($stage5Done ? 'active' : 'locked');

        $stages = [
            [
                'number' => 1,
                'name' => '1. Pengajuan Judul',
                'short_name' => 'Pengajuan Judul',
                'desc' => 'Pengajuan judul & penetapan pembimbing skripsi',
                'url' => $thesis ? route('theses.index') : route('theses.create'),
                'status_type' => $stage1Status,
                'status_label' => $stage1Status === 'completed' ? 'Selesai' : 'Sedang Berjalan',
                'badge' => $stage1Done ? 'Disetujui' : ($thesis ? 'Menunggu ACC' : null),
                'is_completed' => $stage1Status === 'completed',
                'is_current' => $stage1Status === 'active',
                'is_locked' => false,
            ],
            [
                'number' => 2,
                'name' => '2. Pendaftaran Seminar',
                'short_name' => 'Pendaftaran Seminar',
                'desc' => 'Bimbingan berkala & pendaftaran jadwal Sempro',
                'url' => route('seminar-applications.index'),
                'status_type' => $stage2Status,
                'status_label' => $stage2Status === 'completed' ? 'Selesai' : ($stage2Status === 'active' ? 'Sedang Berjalan' : 'Terkunci'),
                'badge' => $stage2Status === 'completed' ? 'Terjadwal' : ($stage2Status === 'active' ? ($seminar ? ($seminar->status === 'approved' ? 'Terjadwal' : 'Diajukan') : ($pastSessions . '/8 Sesi')) : null),
                'is_completed' => $stage2Status === 'completed',
                'is_current' => $stage2Status === 'active',
                'is_locked' => $stage2Status === 'locked',
            ],
            [
                'number' => 3,
                'name' => '3. Revisi Seminar',
                'short_name' => 'Revisi Seminar',
                'desc' => 'Pelaksanaan ujian Sempro & approval revisi penguji',
                'url' => route('student-seminar-revisions.index'),
                'status_type' => $stage3Status,
                'status_label' => $stage3Status === 'completed' ? 'Selesai' : ($stage3Status === 'active' ? 'Sedang Berjalan' : 'Terkunci'),
                'badge' => $stage3Status === 'completed' ? 'Revisi Selesai' : ($stage3Status === 'active' ? ($allSeminarRevisionsApproved ? 'ACC' : 'Proses Revisi') : null),
                'is_completed' => $stage3Status === 'completed',
                'is_current' => $stage3Status === 'active',
                'is_locked' => $stage3Status === 'locked',
            ],
            [
                'number' => 4,
                'name' => '4. Pendaftaran Sidang',
                'short_name' => 'Pendaftaran Sidang',
                'desc' => 'Bimbingan Bab 4-5 & pendaftaran sidang skripsi',
                'url' => route('thesis-defense-applications.index'),
                'status_type' => $stage4Status,
                'status_label' => $stage4Status === 'completed' ? 'Selesai' : ($stage4Status === 'active' ? 'Sedang Berjalan' : 'Terkunci'),
                'badge' => $stage4Status === 'completed' ? 'Terjadwal' : ($stage4Status === 'active' ? ($defense ? ($defense->status === 'approved' ? 'Terjadwal' : 'Diajukan') : 'Bimbingan') : null),
                'is_completed' => $stage4Status === 'completed',
                'is_current' => $stage4Status === 'active',
                'is_locked' => $stage4Status === 'locked',
            ],
            [
                'number' => 5,
                'name' => '5. Revisi Sidang',
                'short_name' => 'Revisi Sidang',
                'desc' => 'Ujian sidang skripsi & approval revisi dosen penguji',
                'url' => route('student-defense-revisions.index'),
                'status_type' => $stage5Status,
                'status_label' => $stage5Status === 'completed' ? 'Selesai' : ($stage5Status === 'active' ? 'Sedang Berjalan' : 'Terkunci'),
                'badge' => $stage5Status === 'completed' ? 'Revisi Selesai' : ($stage5Status === 'active' ? ($hasDefenseRevisions ? ($allDefenseRevisionsApproved ? 'Revisi ACC' : 'Proses Revisi') : 'Persiapan') : null),
                'is_completed' => $stage5Status === 'completed',
                'is_current' => $stage5Status === 'active',
                'is_locked' => $stage5Status === 'locked',
            ],
            [
                'number' => 6,
                'name' => '6. Yudisium & SKL',
                'short_name' => 'Yudisium & SKL',
                'desc' => 'Verifikasi bebas tanggungan & Surat Keterangan Lulus',
                'url' => route('student.graduation'),
                'status_type' => $stage6Status,
                'status_label' => $stage6Status === 'completed' ? 'Selesai' : ($stage6Status === 'active' ? 'Sedang Berjalan' : 'Terkunci'),
                'badge' => $stage6Status === 'completed' ? 'SKL Terbit' : ($stage6Status === 'active' ? ($graduation ? ($graduation->status === 'approved' ? 'Lulus' : ($graduation->status === 'pending' ? 'Verifikasi' : 'Bebas Tanggungan')) : 'Bebas Tanggungan') : null),
                'is_completed' => $stage6Status === 'completed',
                'is_current' => $stage6Status === 'active',
                'is_locked' => $stage6Status === 'locked',
            ],
        ];

        return [
            'percent' => $progressPercent,
            'isGraduated' => $isGraduated,
            'seminarDone' => $stage3Done,
            'defenseDone' => $defenseExamPassed,
            'revisionDone' => $defenseRevisionsDone,
            'currentStage' => $currentStage,
            'stages' => $stages,
        ];
    }

    public function getDosenData($user)
    {
        $dosenId = $user->id;
        /** @var array<string, mixed> $data */
        $data = [];

        $activeWave = Wave::getCurrentActive();

        // Single-pass query for all Seminar & Defense schedule details involving this lecturer
        $allSemDetails = SeminarScheduleDetail::with(['schedule', 'thesis.student', 'revisions.messages'])
            ->where(function ($q) use ($dosenId) {
                $q->where('examiner1_id', $dosenId)
                    ->orWhere('examiner2_id', $dosenId)
                    ->orWhereHas('thesis', fn ($sq) => $sq->where('pembimbing1_id', $dosenId)->orWhere('pembimbing2_id', $dosenId))
                    ->orWhereHas('schedule', fn ($sq) => $sq->where('chairman_id', $dosenId)->orWhere('moderator_id', $dosenId));
            })
            ->orderBy('start_time', 'asc')
            ->get();

        $allDefDetails = ThesisDefenseScheduleDetail::with(['schedule', 'thesis.student', 'revisions.messages'])
            ->where(function ($q) use ($dosenId) {
                $q->where('examiner1_id', $dosenId)
                    ->orWhere('examiner2_id', $dosenId)
                    ->orWhereHas('thesis', fn ($sq) => $sq->where('pembimbing1_id', $dosenId)->orWhere('pembimbing2_id', $dosenId))
                    ->orWhereHas('schedule', fn ($sq) => $sq->where('chairman_id', $dosenId)->orWhere('moderator_id', $dosenId));
            })
            ->orderBy('start_time', 'asc')
            ->get();

        $todayStr = now()->toDateString();

        $data['examinerSeminarSchedules'] = $allSemDetails
            ->filter(function (SeminarScheduleDetail $detail) use ($activeWave, $dosenId, $todayStr) {
                if (!$detail->schedule || !$detail->thesis) {
                    return false;
                }
                if ($activeWave) {
                    $inWave = (int) $detail->schedule->wave_id === (int) $activeWave->id;
                    $isUpcoming = \Carbon\Carbon::parse($detail->schedule->date)->toDateString() >= $todayStr;
                    $hasUnapprovedRev = $detail->revisions->where('examiner_id', $dosenId)->where('status', '!=', 'approved')->isNotEmpty();
                    if (!$inWave && !$isUpcoming && !$hasUnapprovedRev) {
                        return false;
                    }
                }
                return true;
            })
            ->reject(function (SeminarScheduleDetail $detail) use ($dosenId) {
                $rev = $detail->getRevisionFor($dosenId);
                $semDate = \Carbon\Carbon::parse($detail->schedule->date)->format('Y-m-d');
                $semEnd = \Carbon\Carbon::parse($semDate . ' ' . \Carbon\Carbon::parse($detail->end_time)->format('H:i:s'));

                if ($semEnd->isFuture()) {
                    return false;
                }

                $isExaminer = $detail->examiner1_id === $dosenId || $detail->examiner2_id === $dosenId;
                $needsGrade = $isExaminer && !$detail->isGraded();
                $needsRev = $isExaminer && $rev && $rev->status !== 'approved';

                return !($needsGrade || $needsRev);
            })
            ->values();

        $data['examinerDefenseSchedules'] = $allDefDetails
            ->filter(function (ThesisDefenseScheduleDetail $detail) use ($activeWave, $dosenId, $todayStr) {
                if (!$detail->schedule || !$detail->thesis) {
                    return false;
                }
                if ($activeWave) {
                    $inWave = (int) $detail->schedule->wave_id === (int) $activeWave->id;
                    $isUpcoming = \Carbon\Carbon::parse($detail->schedule->date)->toDateString() >= $todayStr;
                    $hasUnapprovedRev = $detail->revisions->where('examiner_id', $dosenId)->where('status', '!=', 'approved')->isNotEmpty();
                    if (!$inWave && !$isUpcoming && !$hasUnapprovedRev) {
                        return false;
                    }
                }
                return true;
            })
            ->reject(function (ThesisDefenseScheduleDetail $detail) use ($dosenId) {
                $rev = $detail->getRevisionFor($dosenId);
                $defDate = \Carbon\Carbon::parse($detail->schedule->date)->format('Y-m-d');
                $defEnd = \Carbon\Carbon::parse($defDate . ' ' . \Carbon\Carbon::parse($detail->end_time)->format('H:i:s'));

                if ($defEnd->isFuture()) {
                    return false;
                }

                $isDefenseExaminer = $detail->examiner1_id === $dosenId
                    || $detail->examiner2_id === $dosenId
                    || ($detail->thesis && $detail->thesis->pembimbing1_id === $dosenId);
                $needsGrade = $isDefenseExaminer && !$detail->isGradingComplete();
                $needsRev = $isDefenseExaminer && $rev && $rev->status !== 'approved';

                return !($needsGrade || $needsRev);
            })
            ->values();

        // Unified Upcoming / Actionable Exam Agenda for Lecturer Dashboard Widget
        $upcomingExamsList = [];
        foreach ($data['examinerSeminarSchedules'] as $detail) {
            if (!$detail->schedule) {
                continue;
            }
            $semDate = \Carbon\Carbon::parse($detail->schedule->date)->format('Y-m-d');
            $semStart = \Carbon\Carbon::parse($semDate . ' ' . \Carbon\Carbon::parse($detail->start_time)->format('H:i:s'));
            $semEnd = \Carbon\Carbon::parse($semDate . ' ' . \Carbon\Carbon::parse($detail->end_time)->format('H:i:s'));
            $canOpenExaminer = $detail->examiner1_id === $dosenId || $detail->examiner2_id === $dosenId;

            if ($detail->examiner1_id === $dosenId) {
                $roleLabel = 'Penguji 1';
            } elseif ($detail->examiner2_id === $dosenId) {
                $roleLabel = 'Penguji 2';
            } elseif ($detail->thesis?->pembimbing1_id === $dosenId) {
                $roleLabel = 'Pembimbing 1';
            } elseif ($detail->thesis?->pembimbing2_id === $dosenId) {
                $roleLabel = 'Pembimbing 2';
            } elseif ($detail->schedule->chairman_id === $dosenId) {
                $roleLabel = 'Ketua Sidang';
            } else {
                $roleLabel = 'Moderator';
            }

            if (now()->between($semStart, $semEnd)) {
                $state = 'ongoing';
                $stateLabel = 'Berlangsung';
                $sortPriority = 0;
            } elseif ($semStart->isToday() && $semStart->isFuture()) {
                $state = 'today';
                $stateLabel = 'Hari Ini';
                $sortPriority = 1;
            } elseif ($semStart->isFuture()) {
                $state = 'upcoming';
                $stateLabel = 'Terjadwal';
                $sortPriority = 2;
            } else {
                $state = 'needs_action';
                $stateLabel = 'Perlu Nilai/Revisi';
                $sortPriority = 3;
            }

            $upcomingExamsList[] = [
                'type' => 'seminar',
                'category' => 'Seminar Proposal',
                'role_label' => $roleLabel,
                'can_open_examiner' => $canOpenExaminer,
                'student_name' => $detail->thesis?->student?->name ?? 'Mahasiswa',
                'student_identifier' => $detail->thesis?->student?->identifier ?? '-',
                'thesis_title' => $detail->thesis?->display_title ?? $detail->thesis?->title ?? '-',
                'date_iso' => $semStart->toIso8601String(),
                'date_formatted' => $semStart->locale('id')->translatedFormat('d M Y'),
                'day_short' => $semStart->locale('id')->translatedFormat('M'),
                'day_num' => $semStart->format('d'),
                'time_range' => $semStart->format('H:i') . ' - ' . $semEnd->format('H:i') . ' WIB',
                'location' => $detail->schedule->location ?: '-',
                'meeting_link' => ($state !== 'needs_action' && !empty($detail->schedule->meeting_link)) ? $detail->schedule->meeting_link : null,
                'state' => $state,
                'state_label' => $stateLabel,
                'sort_priority' => $sortPriority,
                'sort_timestamp' => $semStart->timestamp,
                'action_url' => $canOpenExaminer
                    ? route('seminar-examiner.show', $detail->id)
                    : route('seminar-schedules.index', ['my_schedules' => 1]),
                'action_label' => $canOpenExaminer
                    ? ($state === 'needs_action' ? 'Isi Nilai / Revisi' : 'Ruang Penguji')
                    : 'Lihat Jadwal',
            ];
        }

        foreach ($data['examinerDefenseSchedules'] as $detail) {
            if (!$detail->schedule) {
                continue;
            }
            $defDate = \Carbon\Carbon::parse($detail->schedule->date)->format('Y-m-d');
            $defStart = \Carbon\Carbon::parse($defDate . ' ' . \Carbon\Carbon::parse($detail->start_time)->format('H:i:s'));
            $defEnd = \Carbon\Carbon::parse($defDate . ' ' . \Carbon\Carbon::parse($detail->end_time)->format('H:i:s'));
            $canOpenExaminer = $detail->examiner1_id === $dosenId
                || $detail->examiner2_id === $dosenId
                || ($detail->thesis && $detail->thesis->pembimbing1_id === $dosenId);

            if ($detail->examiner1_id === $dosenId) {
                $roleLabel = 'Penguji 1';
            } elseif ($detail->examiner2_id === $dosenId) {
                $roleLabel = 'Penguji 2';
            } elseif ($detail->thesis?->pembimbing1_id === $dosenId) {
                $roleLabel = 'Pembimbing 1';
            } elseif ($detail->thesis?->pembimbing2_id === $dosenId) {
                $roleLabel = 'Pembimbing 2';
            } elseif ($detail->schedule->chairman_id === $dosenId) {
                $roleLabel = 'Ketua Sidang';
            } else {
                $roleLabel = 'Moderator';
            }

            if (now()->between($defStart, $defEnd)) {
                $state = 'ongoing';
                $stateLabel = 'Berlangsung';
                $sortPriority = 0;
            } elseif ($defStart->isToday() && $defStart->isFuture()) {
                $state = 'today';
                $stateLabel = 'Hari Ini';
                $sortPriority = 1;
            } elseif ($defStart->isFuture()) {
                $state = 'upcoming';
                $stateLabel = 'Terjadwal';
                $sortPriority = 2;
            } else {
                $state = 'needs_action';
                $stateLabel = 'Perlu Nilai/Revisi';
                $sortPriority = 3;
            }

            $upcomingExamsList[] = [
                'type' => 'defense',
                'category' => 'Sidang Skripsi',
                'role_label' => $roleLabel,
                'can_open_examiner' => $canOpenExaminer,
                'student_name' => $detail->thesis?->student?->name ?? 'Mahasiswa',
                'student_identifier' => $detail->thesis?->student?->identifier ?? '-',
                'thesis_title' => $detail->thesis?->display_title ?? $detail->thesis?->title ?? '-',
                'date_iso' => $defStart->toIso8601String(),
                'date_formatted' => $defStart->locale('id')->translatedFormat('d M Y'),
                'day_short' => $defStart->locale('id')->translatedFormat('M'),
                'day_num' => $defStart->format('d'),
                'time_range' => $defStart->format('H:i') . ' - ' . $defEnd->format('H:i') . ' WIB',
                'location' => $detail->schedule->location ?: '-',
                'meeting_link' => ($state !== 'needs_action' && !empty($detail->schedule->meeting_link)) ? $detail->schedule->meeting_link : null,
                'state' => $state,
                'state_label' => $stateLabel,
                'sort_priority' => $sortPriority,
                'sort_timestamp' => $defStart->timestamp,
                'action_url' => $canOpenExaminer
                    ? route('defense-examiner.show', $detail->id)
                    : route('thesis-defense-schedules.index', ['my_schedules' => 1]),
                'action_label' => $canOpenExaminer
                    ? ($state === 'needs_action' ? 'Isi Nilai / Revisi' : 'Ruang Penguji')
                    : 'Lihat Jadwal',
            ];
        }

        usort($upcomingExamsList, function ($a, $b) {
            if ($a['sort_priority'] !== $b['sort_priority']) {
                return $a['sort_priority'] <=> $b['sort_priority'];
            }
            return $a['sort_timestamp'] <=> $b['sort_timestamp'];
        });

        $data['dosenUpcomingExams'] = [
            'total_count' => count($upcomingExamsList),
            'seminar_count' => $data['examinerSeminarSchedules']->count(),
            'defense_count' => $data['examinerDefenseSchedules']->count(),
            'items' => array_slice($upcomingExamsList, 0, 5),
        ];

        $activeTheses = Thesis::where('status', '!=', 'completed')
            ->where('status', '!=', 'rejected')
            ->where(fn ($q) => $q->where('pembimbing1_id', $dosenId)->orWhere('pembimbing2_id', $dosenId))
            ->with(['student', 'mentoringSessions' => function ($q) {
                $q->where('status', 'completed')->where('is_absent', false)->orderBy('scheduled_at', 'desc');
            }])
            ->get();

        $graduatedThesesCount = Thesis::where('status', 'completed')
            ->where(fn ($q) => $q->where('pembimbing1_id', $dosenId)->orWhere('pembimbing2_id', $dosenId))
            ->count();

        $stalledIds = [];
        foreach ($activeTheses as $t) {
            if ($t->isAccSidangFinal()) {
                continue;
            }
            $completedCount = $t->mentoringSessions ? $t->mentoringSessions->count() : 0;
            if ($completedCount === 0) {
                $stalledIds[] = $t->id;
            } else {
                $lastSession = $t->mentoringSessions->first();
                if ($lastSession && $lastSession->scheduled_at) {
                    $daysSince = (int) \Carbon\Carbon::parse($lastSession->scheduled_at)->startOfDay()->diffInDays(now()->startOfDay());
                    if ($daysSince > 14) {
                        $stalledIds[] = $t->id;
                    }
                }
            }
        }
        $stalledCount = count($stalledIds);
        $data['stalledThesesCount'] = $stalledCount;
        $data['stalledCount'] = $stalledCount;

        $activeCount = $activeTheses->count();
        $data['activeThesesCount'] = $activeCount;
        $data['totalActiveStudentsP1'] = $activeTheses->where('pembimbing1_id', $dosenId)->count();
        $data['totalActiveStudentsP2'] = $activeTheses->where('pembimbing2_id', $dosenId)->count();

        $maxQuota = max(1, (int) ($user->max_quota ?: 10));
        $quotaPercent = min(100, (int) round(($activeCount / $maxQuota) * 100));
        $data['dosenQuotaInfo'] = [
            'active_count' => $activeCount,
            'max_quota' => $maxQuota,
            'remaining' => max(0, $maxQuota - $activeCount),
            'percent' => $quotaPercent,
            'is_full' => $activeCount >= $maxQuota,
            'is_near_full' => $quotaPercent >= 80 && $activeCount < $maxQuota,
            'graduated_total' => $graduatedThesesCount,
        ];

        $dosenThesisIds = $activeTheses->pluck('id');
        $sessionsThisWeekQuery = MentoringSession::whereIn('thesis_id', $dosenThesisIds)
            ->where('dosen_id', $dosenId)
            ->whereBetween('scheduled_at', [now()->startOfWeek(), now()->endOfWeek()]);

        $data['sessionsThisWeek'] = (clone $sessionsThisWeekQuery)->count();
        $data['pendingSessionsThisWeek'] = (clone $sessionsThisWeekQuery)->where('status', 'pending')->count();
        $data['approvedSessionsThisWeek'] = (clone $sessionsThisWeekQuery)->where('status', 'approved')->count();

        $data['totalCompletedSessions'] = MentoringSession::whereIn('thesis_id', $dosenThesisIds)
            ->where('dosen_id', $dosenId)
            ->where('status', 'completed')->where('is_absent', false)->count();

        // Today's Mentoring Agenda (rekap kehadiran & jam kedatangan mahasiswa hari ini)
        $todaySessions = MentoringSession::with(['thesis.student'])
            ->whereIn('thesis_id', $dosenThesisIds)
            ->where('dosen_id', $dosenId)
            ->whereDate('scheduled_at', $todayStr)
            ->whereIn('status', ['pending', 'approved'])
            ->orderBy('scheduled_at', 'asc')
            ->get();

        $data['dosenTodayAgenda'] = [
            'total' => $todaySessions->count(),
            'approved_count' => $todaySessions->where('status', 'approved')->count(),
            'pending_count' => $todaySessions->where('status', 'pending')->count(),
            'attending_count' => $todaySessions->where('student_attendance_status', 'attending')->count(),
            'permission_count' => $todaySessions->where('student_attendance_status', 'permission')->count(),
            'unconfirmed_count' => $todaySessions->filter(fn ($s) => $s->status === 'approved' && !in_array($s->student_attendance_status, ['attending', 'permission'], true))->count(),
            'items' => $todaySessions->take(4)->map(function ($s) {
                return [
                    'id' => $s->id,
                    'student_name' => $s->thesis?->student?->name ?? 'Mahasiswa',
                    'student_identifier' => $s->thesis?->student?->identifier ?? '-',
                    'topic' => $s->topic,
                    'time_range' => $s->time_range ?? ($s->scheduled_at->format('H:i') . ' WIB'),
                    'status' => $s->status,
                    'attendance_status' => $s->student_attendance_status ?? 'pending',
                    'arrival_time' => $s->student_arrival_time ? substr((string) $s->student_arrival_time, 0, 5) : null,
                    'location' => $s->location,
                    'type' => $s->type,
                    'url' => route('mentoring-sessions.index', ['highlight' => $s->id]),
                ];
            })->values()->all(),
        ];

        $data['upcomingSessions'] = MentoringSession::with(['thesis.student', 'dosen'])
            ->whereIn('thesis_id', $dosenThesisIds)
            ->where('dosen_id', $dosenId)
            ->where('scheduled_at', '>=', now())->whereIn('status', ['pending', 'approved'])
            ->orderBy('scheduled_at', 'asc')->take(5)->get();

        $data['recentLogbooks'] = MentoringSession::with(['thesis.student', 'dosen'])
            ->whereIn('thesis_id', $dosenThesisIds)
            ->where('dosen_id', $dosenId)
            ->whereNotNull('notes')->where('status', 'completed')
            ->orderBy('scheduled_at', 'desc')->paginate(5, ['*'], 'logbook_page');

        // Average Progress (batched: eliminates N+1 per active student)
        $data['averageStudentProgress'] = $this->batchCalculateAverageProgress($activeTheses);

        $judulCount = 0;
        $bimbinganCount = 0;
        $accSeminarCount = 0;
        $accSidangCount = 0;

        foreach ($activeTheses as $t) {
            if ($t->isAccSidangFinal()) {
                $accSidangCount++;
            } elseif ($t->isAccUpFinal()) {
                $accSeminarCount++;
            } elseif ($t->mentoringSessions && $t->mentoringSessions->isNotEmpty()) {
                $bimbinganCount++;
            } else {
                $judulCount++;
            }
        }

        $data['studentProgressDistribution'] = [
            'Judul' => $judulCount,
            'Bimbingan' => $bimbinganCount,
            'ACC Seminar' => $accSeminarCount,
            'ACC Sidang' => $accSidangCount,
        ];

        $data['monthlyMentoringCounts'] = $this->getMonthlyMentoringCounts($dosenThesisIds, $dosenId);

        // ACC Queue: Students ready for THIS lecturer's ACC (Seminar UP >= 4x / Sidang >= 8x or Partner already ACC'd)
        $accQueueItems = [];
        $accSeminarQueueCount = 0;
        $accDefenseQueueCount = 0;
        $accPartialCount = 0;

        foreach ($activeTheses as $t) {
            $student = $t->student;
            if (!$student) {
                continue;
            }
            $isP1 = (int) $t->pembimbing1_id === (int) $dosenId;
            $hasP2 = !empty($t->pembimbing2_id);
            $myAccUp = $isP1 ? (bool) $t->acc_up_p1 : (bool) $t->acc_up_p2;
            $partnerAccUp = $hasP2 ? ($isP1 ? (bool) $t->acc_up_p2 : (bool) $t->acc_up_p1) : false;
            $myAccSidang = $isP1 ? (bool) $t->acc_sidang_p1 : (bool) $t->acc_sidang_p2;
            $partnerAccSidang = $hasP2 ? ($isP1 ? (bool) $t->acc_sidang_p2 : (bool) $t->acc_sidang_p1) : false;
            $mySessions = $t->getCompletedMentoringCountForDosen($dosenId);
            $roleText = $isP1 ? 'Pembimbing 1' : 'Pembimbing 2';

            if (!$myAccSidang && ($myAccUp || $partnerAccSidang) && ($mySessions >= 8 || $partnerAccSidang)) {
                $accDefenseQueueCount++;
                if ($partnerAccSidang) {
                    $accPartialCount++;
                }
                $accQueueItems[] = [
                    'thesis_id' => $t->id,
                    'student_id' => $student->id,
                    'student_name' => $student->name,
                    'student_identifier' => $student->identifier ?? '-',
                    'title' => $t->display_title,
                    'role_text' => $roleText,
                    'stage_type' => 'defense',
                    'stage_label' => 'Siap ACC Sidang',
                    'my_sessions' => $mySessions,
                    'target_sessions' => 8,
                    'partner_already_acc' => $partnerAccSidang,
                    'url' => route('theses.index', ['search' => $student->identifier ?: $student->name]),
                ];
            } elseif (!$myAccUp && ($mySessions >= 4 || $partnerAccUp)) {
                $accSeminarQueueCount++;
                if ($partnerAccUp) {
                    $accPartialCount++;
                }
                $accQueueItems[] = [
                    'thesis_id' => $t->id,
                    'student_id' => $student->id,
                    'student_name' => $student->name,
                    'student_identifier' => $student->identifier ?? '-',
                    'title' => $t->display_title,
                    'role_text' => $roleText,
                    'stage_type' => 'seminar',
                    'stage_label' => 'Siap ACC Seminar',
                    'my_sessions' => $mySessions,
                    'target_sessions' => 4,
                    'partner_already_acc' => $partnerAccUp,
                    'url' => route('theses.index', ['search' => $student->identifier ?: $student->name]),
                ];
            }
        }

        usort($accQueueItems, function ($a, $b) {
            if ($a['partner_already_acc'] !== $b['partner_already_acc']) {
                return $b['partner_already_acc'] <=> $a['partner_already_acc'];
            }
            if ($a['stage_type'] !== $b['stage_type']) {
                return ($b['stage_type'] === 'defense') <=> ($a['stage_type'] === 'defense');
            }
            return $b['my_sessions'] <=> $a['my_sessions'];
        });

        $data['dosenAccQueue'] = [
            'total_count' => count($accQueueItems),
            'seminar_count' => $accSeminarQueueCount,
            'defense_count' => $accDefenseQueueCount,
            'partial_count' => $accPartialCount,
            'items' => array_slice($accQueueItems, 0, 5),
        ];

        // Privacy-safe Online Supervised Students (only this lecturer's active advisees)
        $onlineSupervised = [];
        $seenStudentIds = [];
        foreach ($activeTheses as $t) {
            $student = $t->student;
            if (!$student || isset($seenStudentIds[$student->id])) {
                continue;
            }
            $seenStudentIds[$student->id] = true;
            if ($student->is_online) {
                $onlineSupervised[] = [
                    'id' => $student->id,
                    'name' => $student->name,
                    'identifier' => $student->identifier ?? '-',
                    'avatar_url' => $student->avatar_url,
                    'role_short' => (int) $t->pembimbing1_id === (int) $dosenId ? 'P1' : 'P2',
                    'chat_url' => route('chat.show', $student->id),
                ];
            }
        }
        $data['onlineSupervisedStudents'] = $onlineSupervised;

        // Lecturer Profile Readiness Checklist
        $data['dosenProfileChecklist'] = $this->buildDosenProfileChecklist($user);

        // Early Warning System: Inactive Mentoring Students (> 7 days)
        $inactiveThesesList = [];
        $dosenWarningCount = 0;
        $dosenCriticalCount = 0;

        foreach ($activeTheses as $t) {
            $days = $t->getDaysSinceLastMentoringForDosen($dosenId);
            if ($days !== null && $days > 7 && !$t->isAccSidangFinal()) {
                $status = $days > 14 ? 'critical' : 'warning';
                if ($status === 'critical') {
                    $dosenCriticalCount++;
                } else {
                    $dosenWarningCount++;
                }

                $student = $t->student;
                $phone = $student ? preg_replace('/[^0-9]/', '', $student->phone_number ?? '') : '';
                if (str_starts_with($phone, '0')) {
                    $phone = '62' . substr($phone, 1);
                }

                $roleText = $t->pembimbing1_id == $dosenId ? 'Pembimbing 1' : 'Pembimbing 2';
                $studentName = $student->name ?? 'Mahasiswa';
                $studentIdentifier = $student->identifier ?? '-';
                $waMsg = "Halo {$studentName} ({$studentIdentifier}), saya {$user->name} sebagai {$roleText} skripsi Anda di SIBIMA. Menurut catatan sistem, Anda belum melakukan bimbingan selama {$days} hari. Sesuai standar prodi, mahasiswa wajib bimbingan minimal 1x per minggu. Silakan segera jadwalkan sesi bimbingan berikutnya.";

                $inactiveThesesList[] = [
                    'thesis_id' => $t->id,
                    'student_id' => $student->id ?? null,
                    'student_name' => $student->name ?? '-',
                    'student_npm' => $student->identifier ?? '-',
                    'title' => $t->display_title,
                    'role_text' => $roleText,
                    'days_inactive' => $days,
                    'status' => $status,
                    'phone' => $phone,
                    'wa_link' => $phone ? "https://wa.me/{$phone}?text=" . urlencode($waMsg) : null,
                    'chat_url' => $student?->id ? route('chat.show', $student->id) : null,
                ];
            }
        }

        usort($inactiveThesesList, fn ($a, $b) => $b['days_inactive'] <=> $a['days_inactive']);

        $data['earlyWarning'] = [
            'total_inactive' => count($inactiveThesesList),
            'stalled_count' => $stalledCount,
            'warning_count' => $dosenWarningCount,
            'critical_count' => $dosenCriticalCount,
            'students' => $inactiveThesesList,
        ];

        // Actionable Task Center for Dosen (scoped to active theses + includes P1 on Defense exams)
        $pendingMentoringCount = MentoringSession::whereIn('thesis_id', $dosenThesisIds)
            ->where('dosen_id', $dosenId)
            ->where('status', 'pending')
            ->count();
        $needInputList = [];
        $needReviewList = [];
        $seminarActionCount = 0;
        $defenseActionCount = 0;

        // 1. Seminar Exam Details as Examiner (reuse $allSemDetails)
        foreach ($allSemDetails as $detail) {
            if ($detail->examiner1_id !== $dosenId && $detail->examiner2_id !== $dosenId) {
                continue;
            }
            $student = $detail->thesis?->student;
            if (!$student || !$detail->schedule) {
                continue;
            }
            $semDate = \Carbon\Carbon::parse($detail->schedule->date ?? now())->format('Y-m-d');
            $semEnd = \Carbon\Carbon::parse($semDate . ' ' . \Carbon\Carbon::parse($detail->end_time)->format('H:i:s'));
            $rev = $detail->revisions->where('examiner_id', $dosenId)->first();
            if ($rev && $rev->status === 'approved') {
                continue;
            }

            $hasNotes = $rev && (!empty(trim($rev->revision_notes ?? '')) || !empty($rev->revision_file) || $rev->messages->where('sender_id', $dosenId)->isNotEmpty());
            $isMyGraded = $rev && $rev->isGraded();

            if ($semEnd->isPast() && !$hasNotes && !$isMyGraded && !$detail->isGraded()) {
                $seminarActionCount++;
                $needInputList[] = [
                    'type' => 'seminar',
                    'category' => 'Seminar Proposal',
                    'title' => 'Input Catatan & Nilai Seminar',
                    'student_name' => $student->name,
                    'student_identifier' => $student->identifier,
                    'thesis_title' => $detail->thesis?->title ?? '-',
                    'detail_id' => $detail->id,
                    'url' => route('seminar-examiner.show', $detail->id),
                    'date' => $detail->schedule->date,
                    'time' => \Carbon\Carbon::parse($detail->start_time)->format('H:i') . ' - ' . \Carbon\Carbon::parse($detail->end_time)->format('H:i') . ' WIB',
                    'location' => $detail->schedule->location ?? '-',
                ];
            } elseif ($rev) {
                $lastMsg = $rev->messages->sortBy('created_at')->last();
                $isResubmitted = ($rev->status === 'resubmitted') || ($lastMsg && $lastMsg->sender_id === $student->id);
                if ($isResubmitted) {
                    $seminarActionCount++;
                    $needReviewList[] = [
                        'type' => 'seminar',
                        'category' => 'Seminar Proposal',
                        'title' => 'Tinjau Revisi Seminar',
                        'student_name' => $student->name,
                        'student_identifier' => $student->identifier,
                        'thesis_title' => $detail->thesis?->title ?? '-',
                        'detail_id' => $detail->id,
                        'url' => route('seminar-examiner.show', $detail->id),
                        'date' => $rev->resubmitted_at ?? $rev->updated_at,
                        'time' => \Carbon\Carbon::parse($detail->start_time)->format('H:i') . ' WIB',
                        'location' => $detail->schedule->location ?? '-',
                    ];
                }
            }
        }

        // 2. Defense Exam Details as Examiner OR Pembimbing 1 (reuse $allDefDetails)
        foreach ($allDefDetails as $detail) {
            $isDefenseGrader = $detail->examiner1_id === $dosenId
                || $detail->examiner2_id === $dosenId
                || ($detail->thesis && $detail->thesis->pembimbing1_id === $dosenId);
            if (!$isDefenseGrader) {
                continue;
            }
            $student = $detail->thesis?->student;
            if (!$student || !$detail->schedule) {
                continue;
            }
            $defDate = \Carbon\Carbon::parse($detail->schedule->date ?? now())->format('Y-m-d');
            $defEnd = \Carbon\Carbon::parse($defDate . ' ' . \Carbon\Carbon::parse($detail->end_time)->format('H:i:s'));
            $rev = $detail->revisions->where('examiner_id', $dosenId)->first();
            if ($rev && $rev->status === 'approved') {
                continue;
            }

            $hasNotes = $rev && (!empty(trim($rev->revision_notes ?? '')) || !empty($rev->revision_file) || $rev->messages->where('sender_id', $dosenId)->isNotEmpty());
            $isMyGraded = $rev && $rev->isGraded();

            if ($defEnd->isPast() && !$hasNotes && !$isMyGraded && !$detail->isGradingComplete()) {
                $defenseActionCount++;
                $needInputList[] = [
                    'type' => 'defense',
                    'category' => 'Sidang Skripsi',
                    'title' => 'Input Catatan & Nilai Sidang',
                    'student_name' => $student->name,
                    'student_identifier' => $student->identifier,
                    'thesis_title' => $detail->thesis?->title ?? '-',
                    'detail_id' => $detail->id,
                    'url' => route('defense-examiner.show', $detail->id),
                    'date' => $detail->schedule->date,
                    'time' => \Carbon\Carbon::parse($detail->start_time)->format('H:i') . ' - ' . \Carbon\Carbon::parse($detail->end_time)->format('H:i') . ' WIB',
                    'location' => $detail->schedule->location ?? '-',
                ];
            } elseif ($rev) {
                $lastMsg = $rev->messages->sortBy('created_at')->last();
                $isResubmitted = ($rev->status === 'resubmitted') || ($lastMsg && $lastMsg->sender_id === $student->id);
                if ($isResubmitted) {
                    $defenseActionCount++;
                    $needReviewList[] = [
                        'type' => 'defense',
                        'category' => 'Sidang Skripsi',
                        'title' => 'Tinjau Revisi Sidang',
                        'student_name' => $student->name,
                        'student_identifier' => $student->identifier,
                        'thesis_title' => $detail->thesis?->title ?? '-',
                        'detail_id' => $detail->id,
                        'url' => route('defense-examiner.show', $detail->id),
                        'date' => $rev->resubmitted_at ?? $rev->updated_at,
                        'time' => \Carbon\Carbon::parse($detail->start_time)->format('H:i') . ' WIB',
                        'location' => $detail->schedule->location ?? '-',
                    ];
                }
            }
        }

        $data['dosenActionCenter'] = [
            'pending_mentoring_count' => $pendingMentoringCount,
            'need_input_revisions' => $needInputList,
            'need_input_count' => count($needInputList),
            'need_review_revisions' => $needReviewList,
            'need_review_count' => count($needReviewList),
            'seminar_action_count' => $seminarActionCount,
            'defense_action_count' => $defenseActionCount,
            'primary_examiner_route' => ($seminarActionCount === 0 && $defenseActionCount > 0)
                ? route('defense-examiner.index')
                : route('seminar-examiner.index'),
            'total_actions' => $pendingMentoringCount + count($needInputList) + count($needReviewList),
            'total_action_needed' => $pendingMentoringCount + count($needInputList) + count($needReviewList),
        ];

        // Active Wave Info for Dosen
        $activeWaveInfo = null;
        if ($activeWave) {
            $endDate = \Carbon\Carbon::parse($activeWave->end_date)->endOfDay();
            $daysRemaining = (int) now()->startOfDay()->diffInDays($endDate, false);
            $semCount = SeminarApplication::where('wave_id', $activeWave->id)->count();
            $defCount = ThesisDefenseApplication::where('wave_id', $activeWave->id)->count();
            $activeWaveInfo = [
                'id' => $activeWave->id,
                'name' => $activeWave->name,
                'academic_year' => $activeWave->academic_year,
                'semester' => $activeWave->semester,
                'start_date' => $activeWave->start_date,
                'end_date' => $activeWave->end_date,
                'days_remaining' => $daysRemaining,
                'is_active' => $activeWave->is_active,
                'is_expired' => $endDate->isPast(),
                'seminar_count' => $semCount,
                'seminar_applicant_count' => $semCount,
                'defense_count' => $defCount,
                'defense_applicant_count' => $defCount,
                'total_applicant_count' => $semCount + $defCount,
            ];
        }
        $data['activeWaveInfo'] = $activeWaveInfo;

        return $data;
    }

    /**
     * Evaluate lecturer profile & administrative readiness for Berita Acara, Smart Distribution, and WA Bot.
     */
    private function buildDosenProfileChecklist(User $user): array
    {
        $items = [
            [
                'key' => 'signature',
                'label' => 'Tanda Tangan Digital',
                'done' => !empty($user->signature),
                'critical' => true,
                'url' => route('profile.edit') . '#signature',
            ],
            [
                'key' => 'research_interests',
                'label' => 'Bidang Keahlian / Riset',
                'done' => !empty(trim((string) $user->research_interests)),
                'critical' => true,
                'url' => route('profile.edit') . '#research_interests',
            ],
            [
                'key' => 'phone_number',
                'label' => 'Nomor WhatsApp',
                'done' => !empty(trim((string) $user->phone_number)),
                'critical' => false,
                'url' => route('profile.edit') . '#phone_number',
            ],
            [
                'key' => 'avatar',
                'label' => 'Foto Profil',
                'done' => !empty($user->avatar),
                'critical' => false,
                'url' => route('profile.edit'),
            ],
            [
                'key' => 'birth_date',
                'label' => 'Tanggal Lahir',
                'done' => $user->birth_date !== null,
                'critical' => false,
                'url' => route('profile.edit') . '#birth_date',
            ],
        ];

        $completed = count(array_filter($items, fn ($item) => $item['done']));
        $total = count($items);
        $missingLabels = array_values(array_map(
            fn ($item) => $item['label'],
            array_filter($items, fn ($item) => !$item['done'])
        ));
        $missingCritical = array_values(array_filter($items, fn ($item) => !$item['done'] && $item['critical']));

        return [
            'completed_count' => $completed,
            'total_count' => $total,
            'percent' => $total > 0 ? (int) round(($completed / $total) * 100) : 100,
            'is_complete' => $completed === $total,
            'has_missing_critical' => count($missingCritical) > 0,
            'missing_labels' => $missingLabels,
            'items' => $items,
        ];
    }

    public function getAdminData()
    {
        /** @var array<string, mixed> $data */
        $data = [];
        $data['activeThesesCount'] = Thesis::where('status', 'active')->count();
        $data['sessionsThisWeek'] = MentoringSession::whereBetween('scheduled_at', [now()->startOfWeek(), now()->endOfWeek()])->count();
        $data['upcomingSessions'] = MentoringSession::where('scheduled_at', '>=', now())
            ->whereIn('status', ['pending', 'approved'])->orderBy('scheduled_at', 'asc')->take(5)->get();
        $data['recentLogbooks'] = MentoringSession::whereNotNull('notes')->where('status', 'completed')
            ->orderBy('scheduled_at', 'desc')->paginate(5, ['*'], 'logbook_page');

        $data['totalCompletedSessions'] = MentoringSession::where('status', 'completed')->where('is_absent', false)->count();

        $activeTheses = Thesis::where('status', 'active')->get();
        $data['averageStudentProgress'] = $this->batchCalculateAverageProgress($activeTheses);

        $statusCounts = Thesis::whereIn('status', ['active', 'completed', 'pending'])
            ->groupBy('status')
            ->selectRaw('status, COUNT(*) as total')
            ->pluck('total', 'status');

        $data['thesisStatusCounts'] = [
            'active' => (int) ($statusCounts['active'] ?? 0),
            'completed' => (int) ($statusCounts['completed'] ?? 0),
            'pending' => (int) ($statusCounts['pending'] ?? 0),
        ];

        $data['monthlyMentoringCounts'] = $this->getMonthlyMentoringCounts();

        $p1Counts = Thesis::where('status', 'active')->groupBy('pembimbing1_id')->selectRaw('pembimbing1_id, count(*) as total')->pluck('total', 'pembimbing1_id');
        $p2Counts = Thesis::where('status', 'active')->groupBy('pembimbing2_id')->selectRaw('pembimbing2_id, count(*) as total')->pluck('total', 'pembimbing2_id');
        
        $dosens = User::where('role', 'dosen')->where(function($q) use ($p1Counts, $p2Counts) {
            $q->whereIn('id', $p1Counts->keys())->orWhereIn('id', $p2Counts->keys());
        })->select('id', 'name')->get();

        $data['dosenWorkload'] = [];
        foreach ($dosens as $d) {
            $count = ($p1Counts[$d->id] ?? 0) + ($p2Counts[$d->id] ?? 0);
            if ($count > 0) $data['dosenWorkload'][$d->name] = $count;
        }
        arsort($data['dosenWorkload']);
        $data['dosenWorkload'] = array_slice($data['dosenWorkload'], 0, 10, true);

        // Historical Analytics (cached 5 min to avoid repeated full-table aggregations)
        $historicalAnalytics = Cache::remember('sibima_dashboard_admin_historical_analytics', 300, function () {
            $onTime = 0;
            $late = 0;
            $completed = Thesis::where('status', 'completed')->with('student:id,entry_year')->get();
            foreach ($completed as $t) {
                if ($t->student && $t->student->entry_year) {
                    ($t->updated_at->year - $t->student->entry_year <= 4) ? $onTime++ : $late++;
                }
            }

            $criticalThresholdYear = now()->year - 6;
            $studentHealthStats = [
                'Normal' => User::where('role', 'mahasiswa')->where('entry_year', '>', $criticalThresholdYear)->count(),
                'Kritis' => User::where('role', 'mahasiswa')->where('entry_year', '<=', $criticalThresholdYear)->whereHas('thesis', fn($q) => $q->where('status', '!=', 'completed'))->count(),
            ];

            $cohortCompletionData = [];
            $cohortYears = $completed->map(fn($t) => $t->student?->entry_year)->filter()->unique()->sort();
            foreach ($cohortYears as $year) {
                $thesesInCohort = $completed->filter(fn($t) => $t->student?->entry_year == $year);
                $count = $thesesInCohort->count();
                if ($count > 0) {
                    $avg = $thesesInCohort->sum(fn($t) => $t->updated_at->year - $year) / $count;
                    $cohortCompletionData["Angkatan " . $year] = round($avg, 1);
                }
            }

            $waveDurationStats = [];
            $waves = Wave::with(['defenseApplications.thesis' => function($q) {
                $q->where('status', 'completed');
            }])->get();
            foreach ($waves as $wave) {
                $completedTheses = $wave->defenseApplications->map(fn($app) => $app->thesis)->filter(fn($t) => $t && $t->status === 'completed');
                if ($completedTheses->count() > 0) {
                    $totalDays = $completedTheses->sum(function($t) {
                        return $t->created_at->diffInDays($t->updated_at);
                    });
                    $avgMonths = round(($totalDays / $completedTheses->count()) / 30, 1);
                    $waveDurationStats[$wave->name] = $avgMonths;
                }
            }

            $scoreDistribution = ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0, 'E' => 0];
            $defenseDetails = ThesisDefenseScheduleDetail::with(['thesis', 'revisions'])
                ->whereHas('thesis', fn($q) => $q->where('status', 'completed'))
                ->get();
            $monitoringService = app(\App\Services\MonitoringService::class);

            foreach ($defenseDetails as $detail) {
                $scores = $monitoringService->calculateDefenseScores($detail);
                $finalScore = $scores['finalScore'] ?? 0;

                if ($finalScore >= 80) $scoreDistribution['A']++;
                elseif ($finalScore >= 70) $scoreDistribution['B']++;
                elseif ($finalScore >= 60) $scoreDistribution['C']++;
                elseif ($finalScore >= 50) $scoreDistribution['D']++;
                else $scoreDistribution['E']++;
            }

            return [
                'onTimeStats' => ['Tepat Waktu' => $onTime, 'Terlambat' => $late],
                'studentHealthStats' => $studentHealthStats,
                'cohortCompletionData' => $cohortCompletionData,
                'waveDurationStats' => $waveDurationStats,
                'scoreDistribution' => $scoreDistribution,
            ];
        });

        $data['onTimeStats'] = $historicalAnalytics['onTimeStats'];
        $data['studentHealthStats'] = $historicalAnalytics['studentHealthStats'];
        $data['cohortCompletionData'] = $historicalAnalytics['cohortCompletionData'];
        $data['waveDurationStats'] = $historicalAnalytics['waveDurationStats'];
        $data['scoreDistribution'] = $historicalAnalytics['scoreDistribution'];

        $topicTrendsResult = $this->getTopicTrends();

        // Early Warning System: Global Inactive Mentoring Students (> 7 days)
        $allActiveTheses = Thesis::where('status', '!=', 'completed')
            ->where('status', '!=', 'rejected')
            ->with(['student', 'pembimbing1', 'pembimbing2', 'mentoringSessions' => function($q) {
                $q->where('status', 'completed')->where('is_absent', false)->orderBy('scheduled_at', 'desc');
            }])
            ->get();
        $globalInactiveList = [];
        $globalWarningCount = 0;
        $globalCriticalCount = 0;
        $globalStalledIds = [];

        foreach ($allActiveTheses as $t) {
            $completedCount = $t->mentoringSessions ? $t->mentoringSessions->count() : 0;
            if ($completedCount === 0) {
                $globalStalledIds[] = $t->id;
            } else {
                $lastSession = $t->mentoringSessions->first();
                if ($lastSession && $lastSession->scheduled_at) {
                    $daysSince = (int) \Carbon\Carbon::parse($lastSession->scheduled_at)->startOfDay()->diffInDays(now()->startOfDay());
                    if ($daysSince > 14) {
                        $globalStalledIds[] = $t->id;
                    }
                }
            }

            $days = $t->days_since_last_mentoring;
            if ($days !== null && $days > 7 && !$t->isAccSidangFinal()) {
                $status = $days > 14 ? 'critical' : 'warning';
                if ($status === 'critical') {
                    $globalCriticalCount++;
                } else {
                    $globalWarningCount++;
                }

                $student = $t->student;
                $phone = $student ? preg_replace('/[^0-9]/', '', $student->phone_number ?? '') : '';
                if (str_starts_with($phone, '0')) {
                    $phone = '62' . substr($phone, 1);
                }

                $p1Name = $t->pembimbing1->name ?? 'Belum ditentukan';
                $waMsg = "Halo {$student->name} ({$student->identifier}), saya Admin/Kaprodi SIBIMA. Berdasarkan sistem, Anda belum melakukan bimbingan skripsi selama {$days} hari. Sesuai standar prodi, mahasiswa wajib bimbingan minimal 1x per minggu. Silakan segera jadwalkan bimbingan dengan dosen pembimbing Anda ({$p1Name}).";

                $globalInactiveList[] = [
                    'thesis_id' => $t->id,
                    'student_id' => $student->id ?? null,
                    'student_name' => $student->name ?? '-',
                    'student_npm' => $student->identifier ?? '-',
                    'title' => $t->display_title,
                    'p1_name' => $p1Name,
                    'p2_name' => $t->pembimbing2->name ?? '-',
                    'days_inactive' => $days,
                    'status' => $status,
                    'phone' => $phone,
                    'wa_link' => $phone ? "https://wa.me/{$phone}?text=" . urlencode($waMsg) : null,
                ];
            }
        }

        $globalStalledCount = count($globalStalledIds);
        $data['stalledThesesCount'] = $globalStalledCount;
        $data['stalledCount'] = $globalStalledCount;

        usort($globalInactiveList, fn($a, $b) => $b['days_inactive'] <=> $a['days_inactive']);

        $data['earlyWarning'] = [
            'total_inactive' => count($globalInactiveList),
            'stalled_count' => $globalStalledCount,
            'warning_count' => $globalWarningCount,
            'critical_count' => $globalCriticalCount,
            'students' => $globalInactiveList,
        ];

        $data['topicTrends'] = $topicTrendsResult;

        // Pending Operational Approvals for Admin & Kaprodi
        $thesesPending = Thesis::where('status', 'pending')->count();
        $unassignedTheses = Thesis::where('status', 'active')->whereNull('pembimbing1_id')->count();
        $seminarsPending = SeminarApplication::where('status', 'pending')->count();
        $defensesPending = ThesisDefenseApplication::where('status', 'pending')->count();
        $graduationsPending = \App\Models\Graduation::where('status', 'pending')->count();

        $data['adminApprovals'] = [
            'theses' => $thesesPending,
            'pending_theses' => $thesesPending,
            'unassigned_theses' => $unassignedTheses,
            'seminars' => $seminarsPending,
            'pending_seminars' => $seminarsPending,
            'defenses' => $defensesPending,
            'pending_defenses' => $defensesPending,
            'graduations' => $graduationsPending,
            'pending_graduations' => $graduationsPending,
            'total' => $thesesPending + $unassignedTheses + $seminarsPending + $defensesPending + $graduationsPending,
            'total_pending' => $thesesPending + $unassignedTheses + $seminarsPending + $defensesPending + $graduationsPending,
        ];

        // Active Wave Info for Admin & Kaprodi
        $activeWave = Wave::getCurrentActive();
        $activeWaveInfo = null;
        if ($activeWave) {
            $endDate = \Carbon\Carbon::parse($activeWave->end_date)->endOfDay();
            $daysRemaining = (int)now()->startOfDay()->diffInDays($endDate, false);
            $semCount = SeminarApplication::where('wave_id', $activeWave->id)->count();
            $defCount = ThesisDefenseApplication::where('wave_id', $activeWave->id)->count();
            $activeWaveInfo = [
                'id' => $activeWave->id,
                'name' => $activeWave->name,
                'academic_year' => $activeWave->academic_year,
                'semester' => $activeWave->semester,
                'start_date' => $activeWave->start_date,
                'end_date' => $activeWave->end_date,
                'days_remaining' => $daysRemaining,
                'is_active' => $activeWave->is_active,
                'is_expired' => $endDate->isPast(),
                'seminar_count' => $semCount,
                'seminar_applicant_count' => $semCount,
                'defense_count' => $defCount,
                'defense_applicant_count' => $defCount,
                'total_applicant_count' => $semCount + $defCount,
            ];
        }
        $data['activeWaveInfo'] = $activeWaveInfo;
        
        return $data;
    }

    public function getCommonData()
    {
        return Cache::remember('sibima_dashboard_common_data', 15, function () {
            $onlineUsers = User::getOnlineUsers(true);

            $activeBirthdays = User::query()
                ->activeBirthdayCelebrants()
                ->selectRaw('id, name, role, identifier, email, birth_date, CASE WHEN avatar IS NOT NULL AND avatar != "" THEN 1 ELSE 0 END as has_avatar')
                ->orderByRaw("CASE WHEN role = 'dosen' THEN 1 WHEN role = 'kaprodi' THEN 2 ELSE 3 END")
                ->orderBy('name')
                ->get()
                ->each(function ($u) {
                    $u->birthday_label = ucfirst((string) $u->role);
                    $u->is_birthday_alumni = false;
                });

            $activeIds = $activeBirthdays->pluck('id')->all();
            $alumniBirthdays = User::query()
                ->graduatedAlumniBirthdayCelebrants()
                ->when(! empty($activeIds), fn ($q) => $q->whereNotIn('id', $activeIds))
                ->selectRaw('id, name, role, identifier, email, birth_date, CASE WHEN avatar IS NOT NULL AND avatar != "" THEN 1 ELSE 0 END as has_avatar')
                ->orderBy('name')
                ->get()
                ->each(function ($u) {
                    $u->birthday_label = 'Alumni';
                    $u->is_birthday_alumni = true;
                });

            $todayBirthdays = $activeBirthdays->concat($alumniBirthdays)->values();

            return [
                'announcements' => Announcement::where('is_active', true)->orderBy('created_at', 'desc')->take(3)->get(),
                'onlineUsers' => $onlineUsers,
                'onlineUsersCount' => $onlineUsers->count(),
                'onlineUsersByRole' => [
                    'mahasiswa' => $onlineUsers->where('role', 'mahasiswa')->count(),
                    'dosen' => $onlineUsers->where('role', 'dosen')->count(),
                    'kaprodi' => $onlineUsers->where('role', 'kaprodi')->count(),
                    'admin' => $onlineUsers->where('role', 'admin')->count(),
                ],
                'todayBirthdays' => $todayBirthdays,
            ];
        });
    }

    /**
     * Compute average progress across a collection of theses using 7 batched queries instead of N+1.
     */
    private function batchCalculateAverageProgress($theses): int
    {
        $count = $theses->count();
        if ($count === 0) {
            return 0;
        }

        $thesisIds = $theses->pluck('id')->all();

        $completedCounts = MentoringSession::whereIn('thesis_id', $thesisIds)
            ->where('status', 'completed')
            ->where('is_absent', false)
            ->groupBy('thesis_id')
            ->selectRaw('thesis_id, COUNT(*) as total')
            ->pluck('total', 'thesis_id');

        $seminars = SeminarApplication::whereIn('thesis_id', $thesisIds)
            ->get()
            ->unique('thesis_id')
            ->keyBy('thesis_id');

        $defenses = ThesisDefenseApplication::whereIn('thesis_id', $thesisIds)
            ->get()
            ->unique('thesis_id')
            ->keyBy('thesis_id');

        $graduations = \App\Models\Graduation::whereIn('thesis_id', $thesisIds)
            ->get()
            ->unique('thesis_id')
            ->keyBy('thesis_id');

        $seminarDetails = SeminarScheduleDetail::with(['schedule', 'revisions'])
            ->whereIn('thesis_id', $thesisIds)
            ->get()
            ->unique('thesis_id')
            ->keyBy('thesis_id');

        $defenseDetails = ThesisDefenseScheduleDetail::with(['schedule', 'revisions', 'thesis'])
            ->whereIn('thesis_id', $thesisIds)
            ->get()
            ->unique('thesis_id')
            ->keyBy('thesis_id');

        $defenseRevStats = \Illuminate\Support\Facades\DB::table('thesis_defense_revisions')
            ->join('thesis_defense_schedule_details', 'thesis_defense_revisions.thesis_defense_schedule_detail_id', '=', 'thesis_defense_schedule_details.id')
            ->whereIn('thesis_defense_schedule_details.thesis_id', $thesisIds)
            ->groupBy('thesis_defense_schedule_details.thesis_id')
            ->selectRaw(
                'thesis_defense_schedule_details.thesis_id as thesis_id, COUNT(*) as total, SUM(CASE WHEN thesis_defense_revisions.status != ? THEN 1 ELSE 0 END) as unapproved',
                ['approved']
            )
            ->get()
            ->keyBy('thesis_id');

        $totalProgressSum = 0;
        foreach ($theses as $t) {
            $tid = $t->id;
            $revRow = $defenseRevStats->get($tid);
            $revStats = [
                'has_revisions' => $revRow && ((int) $revRow->total > 0),
                'all_approved' => $revRow && ((int) $revRow->total > 0) && ((int) $revRow->unapproved === 0),
            ];

            $prog = $this->calculateStudentProgress(
                $t,
                (int) ($completedCounts[$tid] ?? 0),
                $seminars->get($tid),
                $defenses->get($tid),
                $seminarDetails->get($tid),
                $defenseDetails->get($tid),
                $graduations->get($tid),
                $revStats,
                true
            );
            $totalProgressSum += $prog['percent'];
        }

        return (int) round($totalProgressSum / $count);
    }

    /**
     * Compute monthly completed mentoring counts for the last 6 months in a single query.
     */
    private function getMonthlyMentoringCounts($thesisIds = null, ?int $dosenId = null): array
    {
        $startMonth = now()->subMonths(5)->startOfMonth();
        $buckets = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = now()->subMonths($i);
            $buckets[$m->format('Y-m')] = [
                'label' => $m->format('M'),
                'count' => 0,
            ];
        }

        $query = MentoringSession::where('status', 'completed')
            ->where('is_absent', false)
            ->where('scheduled_at', '>=', $startMonth);

        if ($thesisIds !== null) {
            $ids = is_array($thesisIds) ? $thesisIds : $thesisIds->all();
            if (empty($ids)) {
                return array_column($buckets, 'count', 'label');
            }
            $query->whereIn('thesis_id', $ids);
        }

        if ($dosenId !== null) {
            $query->where('dosen_id', $dosenId);
        }

        $sessions = $query->select('scheduled_at')->get();
        foreach ($sessions as $s) {
            if (!$s->scheduled_at) {
                continue;
            }
            $key = \Carbon\Carbon::parse($s->scheduled_at)->format('Y-m');
            if (isset($buckets[$key])) {
                $buckets[$key]['count']++;
            }
        }

        $result = [];
        foreach ($buckets as $bucket) {
            $result[$bucket['label']] = $bucket['count'];
        }

        return $result;
    }

    /**
     * Shared cached topic trends across Student, Dosen, and Admin dashboards (5-minute TTL).
     */
    private function getTopicTrends(): array
    {
        return Cache::remember('sibima_dashboard_topic_trends', 300, function () {
            $topicTrendsResult = [];
            $theses = Thesis::whereNotNull('topic')
                ->select('id', 'student_id', 'topic')
                ->with('student:id,entry_year')
                ->get();

            $cohorts = $theses->map(fn($t) => $t->student?->entry_year)->filter()->unique()->sort()->values();

            foreach ($cohorts as $year) {
                $cohortTheses = $theses->filter(fn($t) => $t->student?->entry_year == $year);
                $total = $cohortTheses->count();
                if ($total > 0) {
                    $topicTrends = $cohortTheses->groupBy('topic')->map(fn($g) => round(($g->count() / $total) * 100, 1));
                    $topicTrendsResult['Angkatan ' . $year] = $topicTrends;
                }
            }

            return $topicTrendsResult;
        });
    }
}

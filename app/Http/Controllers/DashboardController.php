<?php

namespace App\Http\Controllers;

use App\Models\BirthdayWish;
use App\Services\DashboardService;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    protected $dashboardService;

    public function __construct(DashboardService $dashboardService)
    {
        $this->dashboardService = $dashboardService;
    }

    public function index()
    {
        $user = Auth::user();
        $data = [];

        if ($user->role === 'mahasiswa') {
            $data = $this->dashboardService->getStudentData($user);
        } elseif ($user->role === 'dosen') {
            $data = $this->dashboardService->getDosenData($user);
        } elseif ($user->role === 'admin' || $user->role === 'kaprodi') {
            $data = $this->dashboardService->getAdminData();
        }

        $commonData = $this->dashboardService->getCommonData();
        
        $wishedUserIds = BirthdayWish::where('from_user_id', $user->id)
            ->where('year', now()->year)
            ->pluck('to_user_id')
            ->toArray();

        $myReceivedWishesCount = 0;
        $myReceivedWishes = collect();
        if ($user->is_birthday) {
            $myReceivedWishes = BirthdayWish::with('fromUser')
                ->where('to_user_id', $user->id)
                ->where('year', now()->year)
                ->latest()
                ->get();
            $myReceivedWishesCount = $myReceivedWishes->count();
        }

        $birthdayData = [
            'wishedUserIds' => $wishedUserIds,
            'myReceivedWishesCount' => $myReceivedWishesCount,
            'myReceivedWishes' => $myReceivedWishes,
        ];
        
        return view('dashboard', array_merge($this->getDefaultData(), $data, $commonData, $birthdayData));
    }

    private function getDefaultData()
    {
        return [
            'todayBirthdays' => collect(),
            'wishedUserIds' => [],
            'myReceivedWishesCount' => 0,
            'myReceivedWishes' => collect(),
            'thesis' => null,
            'upcomingSessions' => collect(),
            'pastSessionsCount' => 0,
            'pastSessionsCountP1' => 0,
            'pastSessionsCountP2' => 0,
            'recentLogbooks' => collect(),
            'activeThesesCount' => 0,
            'sessionsThisWeek' => 0,
            'seminar' => null,
            'defense' => null,
            'graduation' => null,
            'studentActionCenter' => [
                'items' => [],
                'total_actions' => 0,
                'unconfirmed_count' => 0,
                'pending_seminar_revisions' => 0,
                'pending_defense_revisions' => 0,
                'rejected_count' => 0,
            ],
            'studentProfileChecklist' => [
                'completed_count' => 0,
                'total_count' => 5,
                'percent' => 0,
                'is_complete' => false,
                'missing_labels' => [],
                'items' => [],
            ],
            'studentResearchKeywords' => ['query' => '', 'chips' => [], 'raw_title' => ''],
            'studentBookmarksCount' => 0,
            'thesisStatusCounts' => [],
            'monthlyMentoringCounts' => [],
            'studentProgressDistribution' => [],
            'dosenWorkload' => [],
            'totalActiveStudentsP1' => 0,
            'totalActiveStudentsP2' => 0,
            'pendingSessionsThisWeek' => 0,
            'approvedSessionsThisWeek' => 0,
            'totalCompletedSessions' => 0,
            'averageStudentProgress' => 0,
            'isStale' => false,
            'isCriticalStale' => false,
            'daysSinceLastSession' => null,
            'earlyWarning' => [
                'total_inactive' => 0,
                'warning_count' => 0,
                'critical_count' => 0,
                'students' => [],
            ],
            'mySeminarSchedule' => null,
            'myDefenseSchedule' => null,
            'examinerSeminarSchedules' => collect(),
            'examinerDefenseSchedules' => collect(),
            'onTimeStats' => null,
            'studentHealthStats' => null,
            'cohortCompletionData' => [],
            'topicTrends' => [],
            'onlineUsers' => collect(),
            'onlineUsersCount' => 0,
            'onlineUsersByRole' => ['mahasiswa' => 0, 'dosen' => 0, 'kaprodi' => 0, 'admin' => 0],
            'dosenActionCenter' => [
                'pending_mentoring_count' => 0,
                'need_input_revisions' => [],
                'need_input_count' => 0,
                'need_review_revisions' => [],
                'need_review_count' => 0,
                'seminar_action_count' => 0,
                'defense_action_count' => 0,
                'primary_examiner_route' => route('seminar-examiner.index'),
                'total_actions' => 0,
                'total_action_needed' => 0,
            ],
            'dosenUpcomingExams' => [
                'total_count' => 0,
                'seminar_count' => 0,
                'defense_count' => 0,
                'items' => [],
            ],
            'dosenQuotaInfo' => [
                'active_count' => 0,
                'max_quota' => 10,
                'remaining' => 10,
                'percent' => 0,
                'is_full' => false,
                'is_near_full' => false,
                'graduated_total' => 0,
            ],
            'dosenTodayAgenda' => [
                'total' => 0,
                'approved_count' => 0,
                'pending_count' => 0,
                'attending_count' => 0,
                'permission_count' => 0,
                'unconfirmed_count' => 0,
                'items' => [],
            ],
            'dosenAccQueue' => [
                'total_count' => 0,
                'seminar_count' => 0,
                'defense_count' => 0,
                'partial_count' => 0,
                'items' => [],
            ],
            'onlineSupervisedStudents' => [],
            'dosenProfileChecklist' => [
                'completed_count' => 0,
                'total_count' => 5,
                'percent' => 0,
                'is_complete' => false,
                'has_missing_critical' => false,
                'missing_labels' => [],
                'items' => [],
            ],
            'adminApprovals' => [
                'theses' => 0,
                'unassigned_theses' => 0,
                'seminars' => 0,
                'defenses' => 0,
                'graduations' => 0,
                'total' => 0,
            ],
            'activeWaveInfo' => null,
            'progress' => [
                'percent' => 0, 
                'isGraduated' => false, 
                'seminarDone' => false, 
                'defenseDone' => false,
                'currentStage' => 1,
                'stages' => [
                    ['number' => 1, 'name' => '1. Pengajuan Judul', 'short_name' => 'Pengajuan Judul', 'desc' => 'Pengajuan judul & penetapan pembimbing', 'url' => '#', 'status_type' => 'active', 'status_label' => 'Sedang Berjalan', 'badge' => null, 'is_completed' => false, 'is_current' => true, 'is_locked' => false],
                    ['number' => 2, 'name' => '2. Pendaftaran Seminar', 'short_name' => 'Pendaftaran Seminar', 'desc' => 'Bimbingan berkala & pendaftaran jadwal Sempro', 'url' => '#', 'status_type' => 'locked', 'status_label' => 'Terkunci', 'badge' => null, 'is_completed' => false, 'is_current' => false, 'is_locked' => true],
                    ['number' => 3, 'name' => '3. Revisi Seminar', 'short_name' => 'Revisi Seminar', 'desc' => 'Pelaksanaan ujian Sempro & approval revisi penguji', 'url' => '#', 'status_type' => 'locked', 'status_label' => 'Terkunci', 'badge' => null, 'is_completed' => false, 'is_current' => false, 'is_locked' => true],
                    ['number' => 4, 'name' => '4. Pendaftaran Sidang', 'short_name' => 'Pendaftaran Sidang', 'desc' => 'Bimbingan Bab 4-5 & pendaftaran sidang skripsi', 'url' => '#', 'status_type' => 'locked', 'status_label' => 'Terkunci', 'badge' => null, 'is_completed' => false, 'is_current' => false, 'is_locked' => true],
                    ['number' => 5, 'name' => '5. Revisi Sidang', 'short_name' => 'Revisi Sidang', 'desc' => 'Ujian sidang skripsi & approval revisi dosen penguji', 'url' => '#', 'status_type' => 'locked', 'status_label' => 'Terkunci', 'badge' => null, 'is_completed' => false, 'is_current' => false, 'is_locked' => true],
                    ['number' => 6, 'name' => '6. Yudisium & SKL', 'short_name' => 'Yudisium & SKL', 'desc' => 'Verifikasi bebas tanggungan & Surat Keterangan Lulus', 'url' => '#', 'status_type' => 'locked', 'status_label' => 'Terkunci', 'badge' => null, 'is_completed' => false, 'is_current' => false, 'is_locked' => true],
                ]
            ],
        ];
    }

    public function onlineUsers()
    {
        if (!in_array(Auth::user()?->role, ['admin', 'kaprodi'], true)) {
            abort(403, 'Akses terbatas untuk Administrator dan Kaprodi.');
        }

        $data = \Illuminate\Support\Facades\Cache::remember('dashboard_online_users_json', 15, function () {
            $onlineUsers = \App\Models\User::getOnlineUsers(false)->map(function($u) {
                return [
                    'id' => $u->id,
                    'name' => $u->name,
                    'role' => $u->role,
                    'avatar_url' => $u->avatar_url,
                    'identifier' => $u->identifier,
                    'chat_url' => route('chat.show', $u->id),
                ];
            });

            return [
                'count' => $onlineUsers->count(),
                'users' => $onlineUsers,
                'by_role' => [
                    'mahasiswa' => $onlineUsers->where('role', 'mahasiswa')->count(),
                    'dosen' => $onlineUsers->where('role', 'dosen')->count(),
                    'kaprodi' => $onlineUsers->where('role', 'kaprodi')->count(),
                    'admin' => $onlineUsers->where('role', 'admin')->count(),
                ]
            ];
        });

        return response()->json($data);
    }
}

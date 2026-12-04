<?php

namespace Tests\Feature;

use App\Models\MentoringSession;
use App\Models\SeminarSchedule;
use App\Models\SeminarScheduleDetail;
use App\Models\Thesis;
use App\Models\ThesisDefenseSchedule;
use App\Models\ThesisDefenseScheduleDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LecturerDashboardEnhancementTest extends TestCase
{
    use RefreshDatabase;

    public function test_lecturer_dashboard_renders_exams_today_agenda_acc_queue_early_warning_quota_and_profile_checklist(): void
    {
        $dosen = User::factory()->create([
            'role' => 'dosen',
            'is_active' => true,
            'max_quota' => 8,
            'signature' => null,
            'research_interests' => null,
            'phone_number' => '081234567890',
        ]);

        $coSupervisor = User::factory()->create([
            'role' => 'dosen',
            'is_active' => true,
        ]);

        // 1. Advisee ready for ACC Seminar (4 completed sessions, partner already ACC'd, active recently)
        $readyStudent = User::factory()->create([
            'role' => 'mahasiswa',
            'name' => 'Budi Siap Seminar',
            'identifier' => 'D1A220001',
            'is_active' => true,
            'phone_number' => '081111111111',
        ]);
        $readyThesis = Thesis::create([
            'student_id' => $readyStudent->id,
            'pembimbing1_id' => $dosen->id,
            'pembimbing2_id' => $coSupervisor->id,
            'title' => 'Sistem Informasi Akademik Berbasis Web',
            'status' => 'active',
            'acc_up_p1' => false,
            'acc_up_p2' => true,
        ]);
        for ($i = 1; $i <= 4; $i++) {
            MentoringSession::create([
                'thesis_id' => $readyThesis->id,
                'dosen_id' => $dosen->id,
                'topic' => 'Bimbingan Bab ' . $i,
                'notes' => 'Catatan revisi bab ' . $i,
                'status' => 'completed',
                'is_absent' => false,
                'scheduled_at' => now()->subDays($i),
            ]);
        }

        // Today's session + pending upcoming session for quick approve
        $todaySession = MentoringSession::create([
            'thesis_id' => $readyThesis->id,
            'dosen_id' => $dosen->id,
            'topic' => 'Review Draft Proposal Hari Ini',
            'status' => 'approved',
            'student_attendance_status' => 'attending',
            'student_arrival_time' => '10:30',
            'scheduled_at' => now()->setTime(10, 0),
        ]);
        $pendingSession = MentoringSession::create([
            'thesis_id' => $readyThesis->id,
            'dosen_id' => $dosen->id,
            'topic' => 'Pengajuan Bimbingan Besok',
            'status' => 'pending',
            'scheduled_at' => now()->addDay()->setTime(13, 0),
        ]);

        // 2. Inactive / Stalled advisee (>14 days since last session)
        $stalledStudent = User::factory()->create([
            'role' => 'mahasiswa',
            'name' => 'Citra Pasif Macet',
            'identifier' => 'D1A220002',
            'is_active' => true,
            'phone_number' => '082222222222',
        ]);
        $stalledThesis = Thesis::create([
            'student_id' => $stalledStudent->id,
            'pembimbing1_id' => $coSupervisor->id,
            'pembimbing2_id' => $dosen->id,
            'title' => 'Deteksi Anomali Jaringan Kampus',
            'status' => 'active',
        ]);
        MentoringSession::create([
            'thesis_id' => $stalledThesis->id,
            'dosen_id' => $dosen->id,
            'topic' => 'Diskusi Awal',
            'notes' => 'Belum lanjut',
            'status' => 'completed',
            'is_absent' => false,
            'scheduled_at' => now()->subDays(20),
        ]);

        // 3. Graduated advisee (also has a stale pending session that must NOT pollute active pending count)
        $alumniStudent = User::factory()->create([
            'role' => 'mahasiswa',
            'name' => 'Andi Lulusan',
            'identifier' => 'D1A200099',
            'is_active' => true,
        ]);
        $alumniThesis = Thesis::create([
            'student_id' => $alumniStudent->id,
            'pembimbing1_id' => $dosen->id,
            'title' => 'Skripsi Sudah Lulus',
            'status' => 'completed',
        ]);
        MentoringSession::create([
            'thesis_id' => $alumniThesis->id,
            'dosen_id' => $dosen->id,
            'topic' => 'Sesi Lama Alumni',
            'status' => 'pending',
            'scheduled_at' => now()->addDays(2),
        ]);

        // 4. Upcoming Seminar Exam (as Penguji 1) with Google Meet link
        $examStudent = User::factory()->create([
            'role' => 'mahasiswa',
            'name' => 'Dina Peserta Ujian',
            'identifier' => 'D1A220003',
            'is_active' => true,
        ]);
        $examThesis = Thesis::create([
            'student_id' => $examStudent->id,
            'pembimbing1_id' => $coSupervisor->id,
            'title' => 'Implementasi Machine Learning untuk Prediksi',
            'status' => 'active',
        ]);
        $semSchedule = SeminarSchedule::create([
            'title' => 'Seminar Proposal Gelombang 1',
            'date' => now()->addDays(2)->toDateString(),
            'location' => 'Ruang Lab 1',
            'meeting_link' => 'https://meet.google.com/abc-defg-hij',
            'created_by' => $coSupervisor->id,
        ]);
        $semDetail = SeminarScheduleDetail::create([
            'seminar_schedule_id' => $semSchedule->id,
            'thesis_id' => $examThesis->id,
            'start_time' => '09:00',
            'end_time' => '10:00',
            'examiner1_id' => $dosen->id,
            'order' => 1,
        ]);

        // 5. Past ungraded Defense Exam where lecturer is Pembimbing 1 (must appear in Action Center)
        $defSchedule = ThesisDefenseSchedule::create([
            'title' => 'Sidang Skripsi Gelombang 1',
            'date' => now()->subDays(2)->toDateString(),
            'location' => 'Ruang Sidang A',
            'created_by' => $coSupervisor->id,
        ]);
        $defDetail = ThesisDefenseScheduleDetail::create([
            'thesis_defense_schedule_id' => $defSchedule->id,
            'thesis_id' => $readyThesis->id,
            'start_time' => '08:00',
            'end_time' => '09:30',
            'examiner1_id' => $coSupervisor->id,
            'order' => 1,
        ]);

        // Mark supervised student online AND unrelated student online (privacy check)
        $otherStudent = User::factory()->create([
            'role' => 'mahasiswa',
            'name' => 'Mahasiswa Bukan Bimbingan',
            'identifier' => 'D1A229999',
            'is_active' => true,
        ]);
        User::markOnline($readyStudent->id);
        User::markOnline($otherStudent->id);

        $response = $this->actingAs($dosen)->get(route('dashboard'));
        $response->assertOk();

        // Quick Actions & Quota & Alumni
        $response->assertSee('Surat Tugas');
        $response->assertSee('Kuota 2/8');
        $response->assertSee('1 Mahasiswa');

        // Upcoming Exam Widget (Seminar + Meet link + Examiner link)
        $response->assertSee('Agenda Ujian Terdekat');
        $response->assertSee('Dina Peserta Ujian');
        $response->assertSee('Penguji 1');
        $response->assertSee('https://meet.google.com/abc-defg-hij');
        $response->assertSee(route('seminar-examiner.show', $semDetail->id));

        // Today Agenda & ACC Queue
        $response->assertSee('Bimbingan Hari Ini');
        $response->assertSee('Review Draft Proposal Hari Ini');
        $response->assertSee('Hadir 10:30');
        $response->assertSee('Siap ACC Seminar');
        $response->assertSee('Rekan Sudah ACC');
        $response->assertSee('Budi Siap Seminar');

        // Quick Approve form for pending session
        $response->assertSee(route('mentoring-sessions.status', $pendingSession->id));
        $response->assertSee('Setujui');

        // Early Warning Panel with Chat & WA
        $response->assertSee('Early Warning Bimbingan');
        $response->assertSee('Citra Pasif Macet');
        $response->assertSee('Ingatkan WA');

        // Lecturer Profile Readiness Checklist
        $response->assertSee('Kesiapan Profil Dosen');
        $response->assertSee('Tanda Tangan Digital');
        $response->assertSee('Bidang Keahlian / Riset');

        // Privacy & 403 Polling Fix:
        // Global Online Users widget and /dashboard/online-users polling MUST NOT appear for Dosen
        $response->assertDontSee('online-users-count-badge');
        $response->assertDontSee(route('dashboard.online-users'));
        // Only supervised online students appear in Bimbingan Online
        $response->assertSee('Bimbingan Online');
        $response->assertSee('Budi Siap Seminar');
        $response->assertDontSee('Mahasiswa Bukan Bimbingan');

        // Action Center Data Integrity:
        // Pending count is 1 (excludes completed alumni thesis's pending session)
        $actionCenter = $response->viewData('dosenActionCenter');
        $this->assertSame(1, $actionCenter['pending_mentoring_count']);
        // Past ungraded defense as Pembimbing 1 is caught in need_input_revisions
        $this->assertSame(1, $actionCenter['need_input_count']);
        $this->assertSame(route('defense-examiner.show', $defDetail->id), $actionCenter['need_input_revisions'][0]['url']);
        // Smart primary examiner route points to defense-examiner.index because only defense action is pending
        $this->assertSame(route('defense-examiner.index'), $actionCenter['primary_examiner_route']);
    }

    public function test_lecturer_dashboard_excludes_acc_sidang_final_from_stalled_and_counts_single_supervisor_acc(): void
    {
        $dosen = User::factory()->create([
            'role' => 'dosen',
            'is_active' => true,
            'signature' => 'data:image/png;base64,iVBORw0KGgo=',
            'research_interests' => 'AI, Web Engineering',
            'phone_number' => '081234567890',
            'avatar' => 'avatars/dosen.jpg',
            'birth_date' => '1988-05-10',
        ]);

        $student = User::factory()->create([
            'role' => 'mahasiswa',
            'name' => 'Eka Siap Sidang Tunggal',
            'identifier' => 'D1A220010',
            'is_active' => true,
        ]);

        // Single supervisor (pembimbing2_id = null), already ACC Sidang P1, last session 25 days ago
        $thesis = Thesis::create([
            'student_id' => $student->id,
            'pembimbing1_id' => $dosen->id,
            'pembimbing2_id' => null,
            'title' => 'Pengembangan Sistem Monitoring Kampus',
            'status' => 'active',
            'acc_up_p1' => true,
            'acc_sidang_p1' => true,
        ]);
        MentoringSession::create([
            'thesis_id' => $thesis->id,
            'dosen_id' => $dosen->id,
            'topic' => 'Finalisasi Bab 5',
            'notes' => 'Siap sidang',
            'status' => 'completed',
            'is_absent' => false,
            'scheduled_at' => now()->subDays(25),
        ]);

        $response = $this->actingAs($dosen)->get(route('dashboard'));
        $response->assertOk();

        // Must NOT be flagged as stalled or inactive because already ACC Sidang Final
        $this->assertSame(0, $response->viewData('stalledThesesCount'));
        $this->assertSame(0, $response->viewData('earlyWarning')['total_inactive']);

        // Single-supervisor ACC Sidang must be counted in distribution chart
        $dist = $response->viewData('studentProgressDistribution');
        $this->assertSame(1, $dist['ACC Sidang']);

        // Complete profile checklist (5/5) shows Kartu Dosen CTA
        $checklist = $response->viewData('dosenProfileChecklist');
        $this->assertTrue($checklist['is_complete']);
        $this->assertSame(5, $checklist['completed_count']);
        $response->assertSee('Kartu Dosen');
    }
}

<?php

namespace Tests\Feature;

use App\Models\Graduation;
use App\Models\JournalBookmark;
use App\Models\MentoringSession;
use App\Models\SeminarApplication;
use App\Models\SeminarRevision;
use App\Models\SeminarSchedule;
use App\Models\SeminarScheduleDetail;
use App\Models\Thesis;
use App\Models\User;
use App\Models\Wave;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentDashboardEnhancementTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_dashboard_renders_action_center_acc_wave_keywords_profile_and_logbooks(): void
    {
        $p1 = User::factory()->create(['name' => 'Dr. Pembimbing Satu', 'role' => 'dosen', 'is_active' => true]);
        $p2 = User::factory()->create(['name' => 'Rina Pembimbing Dua', 'role' => 'dosen', 'is_active' => true]);
        $examiner = User::factory()->create(['name' => 'Dr. Penguji Seminar', 'role' => 'dosen', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $student = User::factory()->create([
            'name' => 'Budi Mahasiswa',
            'role' => 'mahasiswa',
            'is_active' => true,
            'email_verified_at' => now(),
            'phone_number' => null,
            'birth_date' => null,
            'avatar' => null,
            'signature' => null,
        ]);

        $wave = Wave::create([
            'name' => 'Gelombang 1 Genap 2026/2027',
            'is_active' => true,
            'start_date' => now()->subDays(2)->toDateString(),
            'end_date' => now()->addDays(5)->toDateString(),
        ]);

        $thesis = Thesis::create([
            'student_id' => $student->id,
            'pembimbing1_id' => $p1->id,
            'pembimbing2_id' => $p2->id,
            'title' => 'Sistem Pendukung Keputusan Pemilihan Beasiswa Menggunakan Metode AHP dan TOPSIS',
            'status' => 'active',
            'acc_up_p1' => true,
            'acc_up_p2' => false,
            'acc_sidang_p1' => false,
            'acc_sidang_p2' => false,
        ]);

        // Unconfirmed approved upcoming session -> triggers Action Center + Konfirmasi CTA
        $upcoming = MentoringSession::create([
            'thesis_id' => $thesis->id,
            'dosen_id' => $p1->id,
            'scheduled_at' => now()->addDays(2)->setTime(10, 0),
            'scheduled_end_at' => now()->addDays(2)->setTime(12, 0),
            'topic' => 'Review BAB III Metodologi',
            'type' => 'offline',
            'status' => 'approved',
            'student_attendance_status' => 'pending',
        ]);

        // Completed session with lecturer feedback -> visible in Student Logbook card
        MentoringSession::create([
            'thesis_id' => $thesis->id,
            'dosen_id' => $p1->id,
            'scheduled_at' => now()->subDays(2),
            'topic' => 'Konsultasi BAB II',
            'notes' => 'Perbaikan tinjauan pustaka',
            'feedback' => 'Tambahkan minimal 5 referensi jurnal SINTA 2 terbaru',
            'status' => 'completed',
            'is_absent' => false,
        ]);

        // Rejected seminar application -> triggers Action Center
        SeminarApplication::create([
            'thesis_id' => $thesis->id,
            'wave_id' => $wave->id,
            'file_acc_pembimbing' => 'https://drive.google.com/file/d/acc',
            'file_pembayaran' => 'https://drive.google.com/file/d/bayar',
            'file_kartu_bimbingan' => 'https://drive.google.com/file/d/kartu',
            'file_skripsi' => 'https://drive.google.com/file/d/skripsi',
            'status' => 'rejected',
            'admin_feedback' => 'Bukti pembayaran buram, mohon unggah ulang.',
        ]);

        // Pending seminar revision -> triggers Action Center
        $schedule = SeminarSchedule::create([
            'title' => 'Seminar Proposal Ruang 201',
            'date' => now()->subDay()->toDateString(),
            'chairman_id' => $p1->id,
            'moderator_id' => $examiner->id,
            'location' => 'R. 201',
            'created_by' => $admin->id,
            'wave_id' => $wave->id,
        ]);
        $detail = SeminarScheduleDetail::create([
            'seminar_schedule_id' => $schedule->id,
            'thesis_id' => $thesis->id,
            'start_time' => '09:00',
            'end_time' => '09:50',
            'examiner1_id' => $examiner->id,
            'order' => 1,
        ]);
        SeminarRevision::create([
            'seminar_schedule_detail_id' => $detail->id,
            'examiner_id' => $examiner->id,
            'revision_notes' => 'Perjelas rumusan masalah dan diagram alir.',
            'status' => 'pending',
        ]);

        // Journal bookmark count
        JournalBookmark::create([
            'user_id' => $student->id,
            'journal_identifier' => 'openalex-test-1',
            'title' => 'Implementasi AHP dan TOPSIS',
            'source' => 'openalex',
        ]);

        $response = $this->actingAs($student)->get(route('dashboard'));
        $response->assertOk();

        // 1. Action Center items
        $response->assertSee('Perlu Tindakan Anda');
        $response->assertSee('Konfirmasi Kehadiran');
        $response->assertSee('Berkas Seminar Ditolak');
        $response->assertSee('Bukti pembayaran buram');
        $response->assertSee('Revisi Seminar');

        // 2. Quick Actions & Interactive Advisor Chat links
        $response->assertSee('Ajukan Bimbingan');
        $response->assertSee('Kartu Bimbingan');
        $response->assertSee('Logbook PDF');
        $response->assertSee(route('chat.show', $p1->id), false);
        $response->assertSee(route('chat.show', $p2->id), false);
        $response->assertSee('1/8 target');

        // 3. ACC Matrix & Active Wave Countdown
        $response->assertSee('Status ACC &amp; Gelombang Ujian', false);
        $response->assertSee('ACC Seminar UP');
        $response->assertSee('ACC Sidang Akhir');
        $response->assertSee('Gelombang 1 Genap 2026/2027');
        $response->assertSee('Hari Tersisa');

        // 4. AI Research Keywords, Bookmarks & Profile Checklist
        $response->assertSee('Referensi Jurnal untuk Judul Anda');
        $response->assertSee('AHP');
        $response->assertSee('TOPSIS');
        $response->assertSee('Bookmark Saya (1)');
        $response->assertSee('Kelengkapan Profil Akun');
        $response->assertSee('Nomor WhatsApp');
        $response->assertSee('Tanda Tangan Digital');

        // 5. Clickable Upcoming Session + Unlocked Student Logbook & Feedback card
        $response->assertSee(route('mentoring.student_index', ['highlight' => $upcoming->id]), false);
        $response->assertSee('Logbook &amp; Feedback Bimbingan Terbaru', false);
        $response->assertSee('Tambahkan minimal 5 referensi jurnal SINTA 2 terbaru');

        // 6. Dead hidden 2D stepper removed
        $response->assertDontSee("roadmapMode: '3d'", false);
    }

    public function test_graduated_student_card_displays_real_graduation_date_and_skl_download_link(): void
    {
        $p1 = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
        $student = User::factory()->create([
            'role' => 'mahasiswa',
            'is_active' => true,
            'email_verified_at' => now(),
            'phone_number' => '081234567890',
            'birth_date' => '2003-05-10',
            'avatar' => 'avatars/sample.jpg',
            'signature' => 'encrypted-sig',
        ]);

        $thesis = Thesis::create([
            'student_id' => $student->id,
            'pembimbing1_id' => $p1->id,
            'title' => 'Skripsi Lulus Uji',
            'status' => 'completed',
        ]);

        $graduation = Graduation::create([
            'thesis_id' => $thesis->id,
            'student_id' => $student->id,
            'status' => 'approved',
            'hardcover_collected' => true,
            'library_clearance' => true,
            'lab_clearance' => true,
            'cd_or_repository_collected' => true,
            'skl_number' => '042/SKL/FIK-US/2026',
            'graduation_date' => '2026-08-17',
            'gpa' => 3.88,
            'predicate' => 'Dengan Pujian (Cum Laude)',
            'verification_token' => 'skl-verify-token-xyz-12345',
        ]);

        $response = $this->actingAs($student)->get(route('dashboard'));
        $response->assertOk();
        $response->assertSee('17 Agustus 2026');
        $response->assertSee('042/SKL/FIK-US/2026');
        $response->assertSee('IPK 3.88');
        $response->assertSee('Unduh SKL Digital (PDF)');
        $response->assertSee(route('graduations.download-skl', $graduation), false);
        $response->assertSee('Lengkap (5/5)');
    }
}

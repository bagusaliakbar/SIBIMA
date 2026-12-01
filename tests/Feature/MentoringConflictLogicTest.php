<?php

namespace Tests\Feature;

use App\Models\MentoringSession;
use App\Models\Thesis;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class MentoringConflictLogicTest extends TestCase
{
    use RefreshDatabase;

    private function createStudentSetup(): array
    {
        $p1 = User::factory()->create(['role' => 'dosen', 'name' => 'Dr. Pembimbing Satu, M.Kom']);
        $p2 = User::factory()->create(['role' => 'dosen', 'name' => 'Maya Destriani, M.Kom']);
        $student = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Lia Kartika']);

        $thesis = Thesis::create([
            'student_id' => $student->id,
            'pembimbing1_id' => $p1->id,
            'pembimbing2_id' => $p2->id,
            'title' => 'Pengembangan Sistem Informasi Akademik',
            'status' => 'active',
        ]);

        return compact('p1', 'p2', 'student', 'thesis');
    }

    public function test_opsi_1_and_3_wide_range_session_shows_detailed_conflict_before_arrival_time_and_frees_other_hours_after_arrival_time_chosen(): void
    {
        Notification::fake();

        ['p1' => $p1, 'p2' => $p2, 'student' => $student, 'thesis' => $thesis] = $this->createStudentSetup();
        $date = now()->addDays(2)->format('Y-m-d');
        $dateFormatted = now()->addDays(2)->format('d/m/Y');

        // P1 opens a wide group session 09:00 - 16:00 (student hasn't confirmed arrival time yet)
        $p1Session = MentoringSession::create([
            'thesis_id' => $thesis->id,
            'dosen_id' => $p1->id,
            'scheduled_at' => "{$date} 09:00:00",
            'scheduled_end_at' => "{$date} 16:00:00",
            'topic' => 'Bimbingan Kelompok P1',
            'type' => 'offline',
            'status' => 'approved',
            'student_attendance_status' => 'pending',
        ]);

        // 1. Before choosing arrival time, booking P2 at 14:30 - 15:30 is blocked with detailed Opsi 1 message + hint
        $blockedRes = $this->actingAs($student)->post(route('mentoring-sessions.store'), [
            'dosen_id' => $p2->id,
            'scheduled_date' => $date,
            'scheduled_hour' => '14',
            'scheduled_minute' => '30',
            'scheduled_end_time' => '15:30',
            'topic' => 'Konsultasi Bab 3',
            'type' => 'offline',
        ]);

        $blockedRes->assertSessionHasErrors('scheduled_at');
        $errorMsg = session('errors')->first('scheduled_at');
        $this->assertStringContainsString('Dr. Pembimbing Satu, M.Kom', $errorMsg);
        $this->assertStringContainsString($dateFormatted, $errorMsg);
        $this->assertStringContainsString('09:00 - 16:00 WIB', $errorMsg);
        $this->assertStringContainsString('Disetujui', $errorMsg);
        $this->assertStringContainsString('konfirmasi jam kedatangan', $errorMsg);

        // 2. Student confirms attendance on P1 at arrival_time 09:30 (locks only 09:30 - 10:00)
        $this->actingAs($student)->postJson(route('mentoring-sessions.confirm-attendance', $p1Session->id), [
            'status' => 'attending',
            'arrival_time' => '09:30',
        ])->assertOk();

        // 3. Booking P2 at 09:00 - 10:00 (overlaps locked 09:30 - 10:00 slot) is STILL blocked with slot detail
        $slotConflictRes = $this->actingAs($student)->post(route('mentoring-sessions.store'), [
            'dosen_id' => $p2->id,
            'scheduled_date' => $date,
            'scheduled_hour' => '09',
            'scheduled_minute' => '00',
            'scheduled_end_time' => '10:00',
            'topic' => 'Bentrok Slot Kedatangan',
            'type' => 'offline',
        ]);

        $slotConflictRes->assertSessionHasErrors('scheduled_at');
        $slotErrorMsg = session('errors')->first('scheduled_at');
        $this->assertStringContainsString('slot kedatangan 09:30 - 10:00 WIB', $slotErrorMsg);

        // 4. Booking P2 at 10:00 - 11:00 (back-to-back right after 09:30 - 10:00) SUCCEEDS!
        $this->actingAs($student)->post(route('mentoring-sessions.store'), [
            'dosen_id' => $p2->id,
            'scheduled_date' => $date,
            'scheduled_hour' => '10',
            'scheduled_minute' => '00',
            'scheduled_end_time' => '11:00',
            'topic' => 'Konsultasi Bab 3 Pagi',
            'type' => 'offline',
        ])->assertRedirect(route('dashboard'))
            ->assertSessionHasNoErrors();

        // 5. Booking P2 at 14:30 - 15:30 (other hour within P1's 09:00 - 16:00 window) ALSO SUCCEEDS!
        $this->actingAs($student)->post(route('mentoring-sessions.store'), [
            'dosen_id' => $p2->id,
            'scheduled_date' => $date,
            'scheduled_hour' => '14',
            'scheduled_minute' => '30',
            'scheduled_end_time' => '15:30',
            'topic' => 'Konsultasi Bab 3 Sore',
            'type' => 'offline',
        ])->assertRedirect(route('dashboard'))
            ->assertSessionHasNoErrors();

        // 6. Changing P1 arrival_time to 14:30 now fails because student already booked P2 14:30 - 15:30
        $this->actingAs($student)->postJson(route('mentoring-sessions.confirm-attendance', $p1Session->id), [
            'status' => 'attending',
            'arrival_time' => '14:30',
        ])->assertStatus(422)
            ->assertJsonValidationErrors('arrival_time');
    }

    public function test_opsi_2_permission_and_completed_sessions_do_not_block_new_student_bookings(): void
    {
        Notification::fake();

        ['p1' => $p1, 'p2' => $p2, 'student' => $student, 'thesis' => $thesis] = $this->createStudentSetup();
        $date1 = now()->addDays(3)->format('Y-m-d');
        $date2 = now()->addDays(4)->format('Y-m-d');

        // Case A: Student confirmed Izin (permission) on P1 session 13:00 - 16:00
        MentoringSession::create([
            'thesis_id' => $thesis->id,
            'dosen_id' => $p1->id,
            'scheduled_at' => "{$date1} 13:00:00",
            'scheduled_end_at' => "{$date1} 16:00:00",
            'topic' => 'Sesi P1 Izin',
            'type' => 'offline',
            'status' => 'approved',
            'student_attendance_status' => 'permission',
            'student_attendance_reason' => 'Bentrok kuliah pengganti',
        ]);

        $this->actingAs($student)->post(route('mentoring-sessions.store'), [
            'dosen_id' => $p2->id,
            'scheduled_date' => $date1,
            'scheduled_hour' => '14',
            'scheduled_minute' => '30',
            'scheduled_end_time' => '15:30',
            'topic' => 'Bimbingan P2 Saat Izin P1',
            'type' => 'online',
        ])->assertRedirect(route('dashboard'))
            ->assertSessionHasNoErrors();

        // Case B: P1 session 09:00 - 15:00 already marked completed
        MentoringSession::create([
            'thesis_id' => $thesis->id,
            'dosen_id' => $p1->id,
            'scheduled_at' => "{$date2} 09:00:00",
            'scheduled_end_at' => "{$date2} 15:00:00",
            'topic' => 'Sesi P1 Sudah Selesai',
            'type' => 'offline',
            'status' => 'completed',
            'student_attendance_status' => 'attending',
        ]);

        $this->actingAs($student)->post(route('mentoring-sessions.store'), [
            'dosen_id' => $p2->id,
            'scheduled_date' => $date2,
            'scheduled_hour' => '14',
            'scheduled_minute' => '00',
            'scheduled_end_time' => '15:00',
            'topic' => 'Bimbingan P2 Setelah P1 Selesai',
            'type' => 'offline',
        ])->assertRedirect(route('dashboard'))
            ->assertSessionHasNoErrors();
    }

    public function test_opsi_1_dosen_conflict_message_shows_exact_range_and_status_for_student(): void
    {
        Notification::fake();

        ['p2' => $p2, 'student' => $student] = $this->createStudentSetup();
        $otherStudent = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Mahasiswa Lain']);
        $otherThesis = Thesis::create([
            'student_id' => $otherStudent->id,
            'pembimbing1_id' => $p2->id,
            'title' => 'Skripsi Mahasiswa Lain',
            'status' => 'active',
        ]);

        $date = now()->addDays(5)->format('Y-m-d');
        $dateFormatted = now()->addDays(5)->format('d/m/Y');

        // P2 already has a session with another student 14:00 - 15:00
        MentoringSession::create([
            'thesis_id' => $otherThesis->id,
            'dosen_id' => $p2->id,
            'scheduled_at' => "{$date} 14:00:00",
            'scheduled_end_at' => "{$date} 15:00:00",
            'topic' => 'Bimbingan Mahasiswa Lain',
            'type' => 'offline',
            'status' => 'approved',
        ]);

        $res = $this->actingAs($student)->post(route('mentoring-sessions.store'), [
            'dosen_id' => $p2->id,
            'scheduled_date' => $date,
            'scheduled_hour' => '14',
            'scheduled_minute' => '30',
            'scheduled_end_time' => '15:30',
            'topic' => 'Coba Daftar Jam Bentrok Dosen',
            'type' => 'offline',
        ]);

        $res->assertSessionHasErrors('scheduled_at');
        $errorMsg = session('errors')->first('scheduled_at');
        $this->assertStringContainsString('Maya Destriani, M.Kom', $errorMsg);
        $this->assertStringContainsString($dateFormatted, $errorMsg);
        $this->assertStringContainsString('14:00 - 15:00 WIB', $errorMsg);
        $this->assertStringContainsString('Disetujui', $errorMsg);
    }

    public function test_dosen_scheduling_respects_student_arrival_time_slot_window(): void
    {
        Notification::fake();

        ['p1' => $p1, 'p2' => $p2, 'student' => $student, 'thesis' => $thesis] = $this->createStudentSetup();
        $date = now()->addDays(6)->format('Y-m-d');

        // P1 has 09:00 - 15:00 and student already confirmed arrival at 09:30 (locks 09:30 - 10:00)
        MentoringSession::create([
            'thesis_id' => $thesis->id,
            'dosen_id' => $p1->id,
            'scheduled_at' => "{$date} 09:00:00",
            'scheduled_end_at' => "{$date} 15:00:00",
            'topic' => 'Bimbingan P1',
            'type' => 'offline',
            'status' => 'approved',
            'student_attendance_status' => 'attending',
            'student_arrival_time' => '09:30',
        ]);

        // P2 scheduling student at 09:30 - 10:30 is blocked with detailed slot message
        $blocked = $this->actingAs($p2)->post(route('mentoring-sessions.store'), [
            'thesis_id' => $thesis->id,
            'scheduled_date' => $date,
            'scheduled_hour' => '09',
            'scheduled_minute' => '30',
            'scheduled_end_time' => '10:30',
            'topic' => 'Bentrok Slot P1',
            'type' => 'offline',
        ]);
        $blocked->assertSessionHasErrors('scheduled_at');
        $this->assertStringContainsString('Lia Kartika', session('errors')->first('scheduled_at'));
        $this->assertStringContainsString('slot kedatangan 09:30 - 10:00 WIB', session('errors')->first('scheduled_at'));

        // P2 scheduling student at 13:00 - 14:00 succeeds
        $this->actingAs($p2)->post(route('mentoring-sessions.store'), [
            'thesis_id' => $thesis->id,
            'scheduled_date' => $date,
            'scheduled_hour' => '13',
            'scheduled_minute' => '00',
            'scheduled_end_time' => '14:00',
            'topic' => 'Bimbingan P2 Siang',
            'type' => 'offline',
        ])->assertRedirect(route('mentoring-sessions.index'))
            ->assertSessionHasNoErrors();
    }

    public function test_student_booking_without_duration_hides_duration_ui_and_enforces_exact_and_range_conflicts(): void
    {
        Notification::fake();

        ['p1' => $p1, 'p2' => $p2, 'student' => $student, 'thesis' => $thesis] = $this->createStudentSetup();
        $date = now()->addDays(7)->format('Y-m-d');

        // 1. Student create form does NOT render Durasi / Batas Selesai or scheduled_end_time input
        $studentForm = $this->actingAs($student)->get(route('mentoring-sessions.create'));
        $studentForm->assertOk();
        $studentForm->assertDontSee('Durasi / Batas Selesai');
        $studentForm->assertDontSee('name="scheduled_end_time"', false);

        // 2. Dosen create form STILL renders Durasi / Batas Selesai and scheduled_end_time input
        $dosenForm = $this->actingAs($p1)->get(route('mentoring-sessions.create'));
        $dosenForm->assertOk();
        $dosenForm->assertSee('Durasi / Batas Selesai');
        $dosenForm->assertSee('name="scheduled_end_time"', false);

        // 3. Student submits booking with start time ONLY (14:30) — succeeds with scheduled_end_at = null
        $this->actingAs($student)->post(route('mentoring-sessions.store'), [
            'dosen_id' => $p1->id,
            'scheduled_date' => $date,
            'scheduled_hour' => '14',
            'scheduled_minute' => '30',
            'topic' => 'Pengajuan Bimbingan P1',
            'type' => 'offline',
        ])->assertRedirect(route('dashboard'))
            ->assertSessionHasNoErrors();

        $firstSession = MentoringSession::where('thesis_id', $thesis->id)->where('dosen_id', $p1->id)->first();
        $this->assertNotNull($firstSession);
        $this->assertNull($firstSession->scheduled_end_at);
        $this->assertSame('14:30 WIB', $firstSession->time_range);

        // 4. Student cannot book exact same time (14:30) with P2
        $this->actingAs($student)->post(route('mentoring-sessions.store'), [
            'dosen_id' => $p2->id,
            'scheduled_date' => $date,
            'scheduled_hour' => '14',
            'scheduled_minute' => '30',
            'topic' => 'Bentrok Jam Sama P2',
            'type' => 'offline',
        ])->assertSessionHasErrors('scheduled_at');

        // 5. Student CAN book different hour on same date (15:00) with P2 without duration obstruction
        $this->actingAs($student)->post(route('mentoring-sessions.store'), [
            'dosen_id' => $p2->id,
            'scheduled_date' => $date,
            'scheduled_hour' => '15',
            'scheduled_minute' => '00',
            'topic' => 'Bimbingan P2 Jam Berbeda',
            'type' => 'offline',
        ])->assertRedirect(route('dashboard'))
            ->assertSessionHasNoErrors();

        // 6. Student point-in-time booking inside a dosen's active range (10:00 - 12:00) is STILL blocked
        $otherStudent = User::factory()->create(['role' => 'mahasiswa']);
        $otherThesis = Thesis::create([
            'student_id' => $otherStudent->id,
            'pembimbing1_id' => $p2->id,
            'title' => 'Skripsi Lain',
            'status' => 'active',
        ]);
        MentoringSession::create([
            'thesis_id' => $otherThesis->id,
            'dosen_id' => $p2->id,
            'scheduled_at' => "{$date} 10:00:00",
            'scheduled_end_at' => "{$date} 12:00:00",
            'topic' => 'Sesi Rentang Dosen P2',
            'type' => 'offline',
            'status' => 'approved',
        ]);

        $this->actingAs($student)->post(route('mentoring-sessions.store'), [
            'dosen_id' => $p2->id,
            'scheduled_date' => $date,
            'scheduled_hour' => '10',
            'scheduled_minute' => '30',
            'topic' => 'Menabrak Rentang Dosen P2',
            'type' => 'offline',
        ])->assertSessionHasErrors('scheduled_at');
    }

    public function test_slot_availability_for_student_shows_other_advisor_arrival_slot_and_protects_privacy(): void
    {
        ['p1' => $p1, 'p2' => $p2, 'student' => $student, 'thesis' => $thesis] = $this->createStudentSetup();
        $unrelatedDosen = User::factory()->create(['role' => 'dosen', 'name' => 'Dr. Dosen Lain']);
        $date = now()->addDays(8)->format('Y-m-d');

        // Student has P1 wide range 09:00-15:00 with confirmed arrival at 10:30 (locks 10:30-11:00 only)
        MentoringSession::create([
            'thesis_id' => $thesis->id,
            'dosen_id' => $p1->id,
            'scheduled_at' => "{$date} 09:00:00",
            'scheduled_end_at' => "{$date} 15:00:00",
            'topic' => 'Bimbingan P1',
            'type' => 'offline',
            'status' => 'approved',
            'student_attendance_status' => 'attending',
            'student_arrival_time' => '10:30',
        ]);

        // Permission & completed sessions must NOT appear as student conflicts
        MentoringSession::create([
            'thesis_id' => $thesis->id,
            'dosen_id' => $p1->id,
            'scheduled_at' => "{$date} 13:00:00",
            'scheduled_end_at' => "{$date} 14:00:00",
            'topic' => 'Sesi Izin',
            'type' => 'offline',
            'status' => 'approved',
            'student_attendance_status' => 'permission',
        ]);
        MentoringSession::create([
            'thesis_id' => $thesis->id,
            'dosen_id' => $p1->id,
            'scheduled_at' => "{$date} 16:00:00",
            'scheduled_end_at' => "{$date} 17:00:00",
            'topic' => 'Sesi Selesai',
            'type' => 'offline',
            'status' => 'completed',
        ]);

        // P2 has a group session with 2 OTHER students at 14:00-15:00 (must be deduplicated & privacy-redacted)
        foreach (['Mahasiswa Rahasia 1', 'Mahasiswa Rahasia 2'] as $name) {
            $otherStudent = User::factory()->create(['role' => 'mahasiswa', 'name' => $name]);
            $otherThesis = Thesis::create([
                'student_id' => $otherStudent->id,
                'pembimbing1_id' => $p2->id,
                'title' => "Skripsi {$name}",
                'status' => 'active',
            ]);
            MentoringSession::create([
                'thesis_id' => $otherThesis->id,
                'dosen_id' => $p2->id,
                'scheduled_at' => "{$date} 14:00:00",
                'scheduled_end_at' => "{$date} 15:00:00",
                'topic' => 'Topik Rahasia Mhs Lain',
                'type' => 'offline',
                'status' => 'approved',
            ]);
        }

        // Unrelated lecturer has a session at 08:00-09:00
        $otherUnrelatedStudent = User::factory()->create(['role' => 'mahasiswa']);
        $otherUnrelatedThesis = Thesis::create([
            'student_id' => $otherUnrelatedStudent->id,
            'pembimbing1_id' => $unrelatedDosen->id,
            'title' => 'Skripsi Unrelated',
            'status' => 'active',
        ]);
        MentoringSession::create([
            'thesis_id' => $otherUnrelatedThesis->id,
            'dosen_id' => $unrelatedDosen->id,
            'scheduled_at' => "{$date} 08:00:00",
            'scheduled_end_at' => "{$date} 09:00:00",
            'topic' => 'Sesi Dosen Lain',
            'type' => 'offline',
            'status' => 'approved',
        ]);

        // Student queries availability for P2
        $res = $this->actingAs($student)->getJson(route('mentoring-sessions.slot-availability', [
            'date' => $date,
            'dosen_id' => $p2->id,
        ]));

        $res->assertOk();
        $res->assertJsonCount(1, 'student_schedules');
        $res->assertJsonPath('student_schedules.0.advisor_code', 'P1');
        $res->assertJsonPath('student_schedules.0.dosen_name', 'Dr. Pembimbing Satu, M.Kom');
        $res->assertJsonPath('student_schedules.0.busy_start', '10:30');
        $res->assertJsonPath('student_schedules.0.busy_end', '11:00');
        $res->assertJsonPath('student_schedules.0.start_min', 630);
        $res->assertJsonPath('student_schedules.0.end_min', 660);
        $res->assertJsonPath('student_schedules.0.is_arrival_window', true);

        // P2 busy slot is deduplicated to 1 entry and leaks NO private info
        $res->assertJsonCount(1, 'dosen_schedules');
        $res->assertJsonPath('dosen_schedules.0.start_min', 840);
        $res->assertJsonPath('dosen_schedules.0.end_min', 900);
        $res->assertJsonPath('dosen_schedules.0.topic', null);
        $res->assertJsonPath('dosen_schedules.0.student_count', null);
        $this->assertStringNotContainsString('Topik Rahasia Mhs Lain', $res->getContent());
        $this->assertStringNotContainsString('Mahasiswa Rahasia', $res->getContent());

        // Student probing unrelated lecturer gets empty dosen_schedules
        $probe = $this->actingAs($student)->getJson(route('mentoring-sessions.slot-availability', [
            'date' => $date,
            'dosen_id' => $unrelatedDosen->id,
        ]));
        $probe->assertOk();
        $probe->assertJsonCount(0, 'dosen_schedules');

        // Group session with same selected lecturer without arrival time does not duplicate into dosen_schedules
        $groupDate = now()->addDays(12)->format('Y-m-d');
        $groupPeer = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Teman Grup']);
        $groupPeerThesis = Thesis::create([
            'student_id' => $groupPeer->id,
            'pembimbing1_id' => $p2->id,
            'title' => 'Skripsi Teman Grup',
            'status' => 'active',
        ]);
        MentoringSession::create([
            'thesis_id' => $thesis->id,
            'dosen_id' => $p2->id,
            'scheduled_at' => "{$groupDate} 09:30:00",
            'scheduled_end_at' => "{$groupDate} 20:30:00",
            'topic' => 'Bimbingan Bersama P2',
            'type' => 'offline',
            'status' => 'approved',
            'student_attendance_status' => 'pending',
        ]);
        MentoringSession::create([
            'thesis_id' => $groupPeerThesis->id,
            'dosen_id' => $p2->id,
            'scheduled_at' => "{$groupDate} 09:30:00",
            'scheduled_end_at' => "{$groupDate} 20:30:00",
            'topic' => 'Bimbingan Bersama P2',
            'type' => 'offline',
            'status' => 'approved',
            'student_attendance_status' => 'pending',
        ]);

        $sameGroupRes = $this->actingAs($student)->getJson(route('mentoring-sessions.slot-availability', [
            'date' => $groupDate,
            'dosen_id' => $p2->id,
        ]));
        $sameGroupRes->assertOk()
            ->assertJsonCount(1, 'student_schedules')
            ->assertJsonCount(0, 'dosen_schedules');
    }

    public function test_slot_availability_for_dosen_kaprodi_and_admin_scopes_correctly(): void
    {
        ['p1' => $p1, 'p2' => $p2, 'student' => $student, 'thesis' => $thesis] = $this->createStudentSetup();
        $kaprodi = User::factory()->create(['role' => 'kaprodi', 'name' => 'Kaprodi TI']);
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin Akademik']);
        $otherDosen = User::factory()->create(['role' => 'dosen', 'name' => 'Dr. Dosen C']);
        $date = now()->addDays(9)->format('Y-m-d');

        // Unrelated student (not advised by P2)
        $unrelatedStudent = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Mahasiswa Luar']);
        $unrelatedThesis = Thesis::create([
            'student_id' => $unrelatedStudent->id,
            'pembimbing1_id' => $otherDosen->id,
            'title' => 'Skripsi Luar',
            'status' => 'active',
        ]);
        MentoringSession::create([
            'thesis_id' => $unrelatedThesis->id,
            'dosen_id' => $otherDosen->id,
            'scheduled_at' => "{$date} 08:00:00",
            'scheduled_end_at' => "{$date} 09:00:00",
            'topic' => 'Sesi Luar',
            'type' => 'offline',
            'status' => 'approved',
        ]);

        // Lia has P1 session 10:00-12:00, and point-in-time request with P2 at 14:30
        MentoringSession::create([
            'thesis_id' => $thesis->id,
            'dosen_id' => $p1->id,
            'scheduled_at' => "{$date} 10:00:00",
            'scheduled_end_at' => "{$date} 12:00:00",
            'topic' => 'Bimbingan P1',
            'type' => 'offline',
            'status' => 'approved',
        ]);
        MentoringSession::create([
            'thesis_id' => $thesis->id,
            'dosen_id' => $p2->id,
            'scheduled_at' => "{$date} 14:30:00",
            'scheduled_end_at' => null,
            'topic' => 'Ajuan Titik P2',
            'type' => 'offline',
            'status' => 'pending',
        ]);

        // P2 queries with Lia + spoofed unrelatedThesis
        $dosenRes = $this->actingAs($p2)->getJson(route('mentoring-sessions.slot-availability', [
            'date' => $date,
            'selection_mode' => 'multiple',
            'thesis_ids' => [$thesis->id, $unrelatedThesis->id],
        ]));
        $dosenRes->assertOk();
        // Only Lia's P1 schedule appears in student_schedules (unrelated student excluded, P2 own session moved to dosen_schedules)
        $dosenRes->assertJsonCount(1, 'student_schedules');
        $dosenRes->assertJsonPath('student_schedules.0.student_name', 'Lia Kartika');
        $dosenRes->assertJsonPath('student_schedules.0.advisor_code', 'P1');
        $dosenRes->assertJsonPath('student_schedules.0.start_min', 600);
        $dosenRes->assertJsonPath('student_schedules.0.end_min', 720);
        // P2's own 14:30 point-in-time session appears in dosen_schedules
        $dosenRes->assertJsonCount(1, 'dosen_schedules');
        $dosenRes->assertJsonPath('dosen_schedules.0.start_min', 870);
        $dosenRes->assertJsonPath('dosen_schedules.0.end_min', null);
        $dosenRes->assertJsonPath('dosen_schedules.0.student_count', 1);

        // Kaprodi queries P2 with selection_mode=all
        $kaprodiRes = $this->actingAs($kaprodi)->getJson(route('mentoring-sessions.slot-availability', [
            'date' => $date,
            'dosen_id' => (string) $p2->id,
            'selection_mode' => 'all',
        ]));
        $kaprodiRes->assertOk();
        $kaprodiRes->assertJsonCount(1, 'student_schedules');
        $kaprodiRes->assertJsonCount(1, 'dosen_schedules');

        // Admin queries with auto-P1 (dosen_id empty) for Lia: resolves P1 as effective lecturer
        $adminRes = $this->actingAs($admin)->getJson(route('mentoring-sessions.slot-availability', [
            'date' => $date,
            'dosen_id' => '',
            'selection_mode' => 'multiple',
            'thesis_ids' => [$thesis->id],
        ]));
        $adminRes->assertOk();
        $adminRes->assertJsonCount(1, 'student_schedules');
        $adminRes->assertJsonPath('student_schedules.0.advisor_code', 'P2');
        $adminRes->assertJsonPath('student_schedules.0.start_min', 870);
        $adminRes->assertJsonCount(1, 'dosen_schedules');
        $adminRes->assertJsonPath('dosen_schedules.0.start_min', 600);
    }

    public function test_slot_availability_in_edit_mode_excludes_current_session_and_checks_staged_students(): void
    {
        ['p1' => $p1, 'p2' => $p2, 'student' => $lia, 'thesis' => $liaThesis] = $this->createStudentSetup();
        $date = now()->addDays(10)->format('Y-m-d');

        // Peer student B in same group session with P2
        $studentB = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Budi Peer']);
        $thesisB = Thesis::create([
            'student_id' => $studentB->id,
            'pembimbing1_id' => $p1->id,
            'pembimbing2_id' => $p2->id,
            'title' => 'Skripsi Budi',
            'status' => 'active',
        ]);

        // Missed student C who has a P1 session at 13:00-14:00
        $studentC = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Citra Susulan']);
        $thesisC = Thesis::create([
            'student_id' => $studentC->id,
            'pembimbing1_id' => $p1->id,
            'pembimbing2_id' => $p2->id,
            'title' => 'Skripsi Citra',
            'status' => 'active',
        ]);

        // Group session of P2 at 10:00-12:00 (Lia & Budi)
        $sessionLia = MentoringSession::create([
            'thesis_id' => $liaThesis->id,
            'dosen_id' => $p2->id,
            'scheduled_at' => "{$date} 10:00:00",
            'scheduled_end_at' => "{$date} 12:00:00",
            'topic' => 'Bimbingan Grup P2',
            'type' => 'offline',
            'status' => 'approved',
        ]);
        MentoringSession::create([
            'thesis_id' => $thesisB->id,
            'dosen_id' => $p2->id,
            'scheduled_at' => "{$date} 10:00:00",
            'scheduled_end_at' => "{$date} 12:00:00",
            'topic' => 'Bimbingan Grup P2',
            'type' => 'offline',
            'status' => 'approved',
        ]);

        // Another P2 session at 15:00-16:00
        MentoringSession::create([
            'thesis_id' => $thesisC->id,
            'dosen_id' => $p2->id,
            'scheduled_at' => "{$date} 15:00:00",
            'scheduled_end_at' => "{$date} 16:00:00",
            'topic' => 'Sesi P2 Sore',
            'type' => 'offline',
            'status' => 'approved',
        ]);

        // Citra has a P1 session at 13:00-14:00
        MentoringSession::create([
            'thesis_id' => $thesisC->id,
            'dosen_id' => $p1->id,
            'scheduled_at' => "{$date} 13:00:00",
            'scheduled_end_at' => "{$date} 14:00:00",
            'topic' => 'Bimbingan Citra P1',
            'type' => 'offline',
            'status' => 'approved',
        ]);

        // Edit page renders cleanly with live availability endpoint wired
        $this->actingAs($p2)->get(route('mentoring-sessions.edit', $sessionLia))
            ->assertOk()
            ->assertSee('mentoring-sessions-slot-availability')
            ->assertSee('Mahasiswa Ada Jadwal Lain');

        // Edit availability with apply_to_group=1 and Citra staged: excludes 10:00-12:00, shows 15:00-16:00 & Citra's 13:00-14:00
        $editGroupRes = $this->actingAs($p2)->getJson(route('mentoring-sessions.slot-availability', [
            'date' => $date,
            'editing_session_id' => $sessionLia->id,
            'apply_to_group' => 1,
            'add_thesis_ids' => [$thesisC->id],
        ]));
        $editGroupRes->assertOk();
        $editGroupRes->assertJsonCount(1, 'dosen_schedules');
        $editGroupRes->assertJsonPath('dosen_schedules.0.start_min', 900); // 15:00
        $editGroupRes->assertJsonCount(1, 'student_schedules');
        $editGroupRes->assertJsonPath('student_schedules.0.student_name', 'Citra Susulan');
        $editGroupRes->assertJsonPath('student_schedules.0.start_min', 780); // 13:00

        // Edit availability with apply_to_group=0: sibling Budi's 10:00-12:00 session now shows as dosen busy
        $editSingleRes = $this->actingAs($p2)->getJson(route('mentoring-sessions.slot-availability', [
            'date' => $date,
            'editing_session_id' => $sessionLia->id,
            'apply_to_group' => 0,
        ]));
        $editSingleRes->assertOk();
        $editSingleRes->assertJsonCount(2, 'dosen_schedules');
        $editSingleRes->assertJsonPath('dosen_schedules.0.start_min', 600); // 10:00 sibling
        $editSingleRes->assertJsonPath('dosen_schedules.1.start_min', 900); // 15:00

        // Unauthorized student or unrelated lecturer cannot probe editing_session_id
        $unrelatedDosen = User::factory()->create(['role' => 'dosen', 'name' => 'Dr. Tidak Terkait']);

        $this->actingAs($lia)->getJson(route('mentoring-sessions.slot-availability', [
            'date' => $date,
            'editing_session_id' => $sessionLia->id,
        ]))->assertForbidden();

        $this->actingAs($unrelatedDosen)->getJson(route('mentoring-sessions.slot-availability', [
            'date' => $date,
            'editing_session_id' => $sessionLia->id,
        ]))->assertForbidden();
    }

    public function test_student_mentoring_index_exposes_wide_arrival_modal_with_privacy_safe_peer_names(): void
    {
        ['p1' => $p1, 'student' => $lia, 'thesis' => $liaThesis] = $this->createStudentSetup();
        $date = now()->addDays(11)->format('Y-m-d');

        $peer = User::factory()->create([
            'role' => 'mahasiswa',
            'name' => 'Raka Pratama',
            'identifier' => '9988776655',
            'email' => 'raka.rahasia@example.test',
            'phone_number' => '089912345678',
        ]);
        $peerThesis = Thesis::create([
            'student_id' => $peer->id,
            'pembimbing1_id' => $p1->id,
            'title' => 'Judul Skripsi Rahasia Raka',
            'status' => 'active',
        ]);

        // Group session 09:30 - 15:00
        $liaSession = MentoringSession::create([
            'thesis_id' => $liaThesis->id,
            'dosen_id' => $p1->id,
            'scheduled_at' => "{$date} 09:30:00",
            'scheduled_end_at' => "{$date} 15:00:00",
            'topic' => 'Bimbingan Lanjutan',
            'type' => 'offline',
            'status' => 'approved',
            'student_attendance_status' => 'attending',
            'student_arrival_time' => '09:30',
        ]);

        MentoringSession::create([
            'thesis_id' => $peerThesis->id,
            'dosen_id' => $p1->id,
            'scheduled_at' => "{$date} 09:30:00",
            'scheduled_end_at' => "{$date} 15:00:00",
            'topic' => 'Bimbingan Lanjutan',
            'type' => 'offline',
            'status' => 'approved',
            'student_attendance_status' => 'attending',
            'student_arrival_time' => '09:45',
        ]);

        $res = $this->actingAs($lia)->get(route('mentoring.student_index'));

        $res->assertOk()
            ->assertSee('sm:max-w-3xl', false)
            ->assertSee('window.__sibimaPeerArrivalDetails', false)
            ->assertSee('Raka Pratama')
            ->assertSee('09:45')
            ->assertSee('Lihat Semua Slot')
            ->assertDontSee('9988776655')
            ->assertDontSee('raka.rahasia@example.test')
            ->assertDontSee('089912345678')
            ->assertDontSee('Judul Skripsi Rahasia Raka');

        $peerDetails = $res->viewData('peerArrivalDetails');
        $this->assertArrayHasKey($liaSession->id, $peerDetails);
        $this->assertCount(2, $peerDetails[$liaSession->id]);
        $this->assertSame(['name', 'arrival_time', 'is_self'], array_keys($peerDetails[$liaSession->id][0]));
    }
}

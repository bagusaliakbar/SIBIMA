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
}

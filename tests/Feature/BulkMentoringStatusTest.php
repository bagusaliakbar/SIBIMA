<?php

namespace Tests\Feature;

use App\Channels\FonnteChannel;
use App\Models\MentoringSession;
use App\Models\Thesis;
use App\Models\User;
use App\Models\WaTemplate;
use App\Notifications\MentoringStatusUpdatedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class BulkMentoringStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_dosen_can_bulk_mark_sessions_as_absent(): void
    {
        $dosen = User::factory()->create(['role' => 'dosen']);
        $student1 = User::factory()->create(['role' => 'mahasiswa']);
        $student2 = User::factory()->create(['role' => 'mahasiswa']);

        $thesis1 = Thesis::create(['title' => 'Skripsi A', 'student_id' => $student1->id, 'pembimbing1_id' => $dosen->id, 'status' => 'active']);
        $thesis2 = Thesis::create(['title' => 'Skripsi B', 'student_id' => $student2->id, 'pembimbing1_id' => $dosen->id, 'status' => 'active']);

        $session1 = MentoringSession::create([
            'thesis_id' => $thesis1->id,
            'dosen_id' => $dosen->id,
            'topic' => 'Topik 1',
            'type' => 'offline',
            'scheduled_at' => now()->addHours(2),
            'status' => 'approved',
            'is_absent' => false,
        ]);

        $session2 = MentoringSession::create([
            'thesis_id' => $thesis2->id,
            'dosen_id' => $dosen->id,
            'topic' => 'Topik 2',
            'type' => 'offline',
            'scheduled_at' => now()->addHours(2),
            'status' => 'approved',
            'is_absent' => false,
        ]);

        $response = $this->actingAs($dosen)->post(route('mentoring-sessions.bulk-status'), [
            'session_ids' => [$session1->id, $session2->id],
            'status' => 'absent',
            'feedback' => 'Tidak hadir tanpa konfirmasi.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $session1->refresh();
        $session2->refresh();

        $this->assertEquals('completed', $session1->status);
        $this->assertTrue((bool) $session1->is_absent);
        $this->assertEquals('completed', $session2->status);
        $this->assertTrue((bool) $session2->is_absent);
    }

    public function test_dosen_can_bulk_complete_sessions_with_feedback(): void
    {
        $dosen = User::factory()->create(['role' => 'dosen']);
        $student1 = User::factory()->create(['role' => 'mahasiswa']);
        $student2 = User::factory()->create(['role' => 'mahasiswa']);

        $thesis1 = Thesis::create(['title' => 'Skripsi A', 'student_id' => $student1->id, 'pembimbing1_id' => $dosen->id, 'status' => 'active']);
        $thesis2 = Thesis::create(['title' => 'Skripsi B', 'student_id' => $student2->id, 'pembimbing1_id' => $dosen->id, 'status' => 'active']);

        $session1 = MentoringSession::create([
            'thesis_id' => $thesis1->id,
            'dosen_id' => $dosen->id,
            'topic' => 'Topik 1',
            'type' => 'offline',
            'scheduled_at' => now()->addHours(2),
            'status' => 'approved',
            'is_absent' => false,
        ]);

        $session2 = MentoringSession::create([
            'thesis_id' => $thesis2->id,
            'dosen_id' => $dosen->id,
            'topic' => 'Topik 2',
            'type' => 'offline',
            'scheduled_at' => now()->addHours(2),
            'status' => 'approved',
            'is_absent' => false,
        ]);

        $response = $this->actingAs($dosen)->post(route('mentoring-sessions.bulk-status'), [
            'session_ids' => [$session1->id, $session2->id],
            'status' => 'completed',
            'feedback' => 'Bimbingan kelompok selesai. Revisi latar belakang.',
            'feedback_document_url' => 'https://drive.google.com/test-file',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $session1->refresh();
        $session2->refresh();

        $this->assertEquals('completed', $session1->status);
        $this->assertFalse((bool) $session1->is_absent);
        $this->assertEquals('Bimbingan kelompok selesai. Revisi latar belakang.', $session1->feedback);
        $this->assertEquals('https://drive.google.com/test-file', $session1->feedback_document_url);

        $this->assertEquals('completed', $session2->status);
        $this->assertFalse((bool) $session2->is_absent);
        $this->assertEquals('Bimbingan kelompok selesai. Revisi latar belakang.', $session2->feedback);
    }

    public function test_unauthorized_dosen_cannot_bulk_update_other_lecturers_sessions(): void
    {
        $dosenA = User::factory()->create(['role' => 'dosen']);
        $dosenB = User::factory()->create(['role' => 'dosen']);
        $student = User::factory()->create(['role' => 'mahasiswa']);

        $thesis = Thesis::create(['title' => 'Skripsi A', 'student_id' => $student->id, 'pembimbing1_id' => $dosenA->id, 'status' => 'active']);

        $session = MentoringSession::create([
            'thesis_id' => $thesis->id,
            'dosen_id' => $dosenA->id,
            'topic' => 'Topik A',
            'type' => 'offline',
            'scheduled_at' => now()->addHours(2),
            'status' => 'approved',
            'is_absent' => false,
        ]);

        // Dosen B attempts to update Dosen A's session
        $response = $this->actingAs($dosenB)->post(route('mentoring-sessions.bulk-status'), [
            'session_ids' => [$session->id],
            'status' => 'absent',
        ]);

        $response->assertForbidden();
    }

    public function test_bulk_status_validation_fails_with_empty_sessions(): void
    {
        $dosen = User::factory()->create(['role' => 'dosen']);

        $response = $this->actingAs($dosen)->post(route('mentoring-sessions.bulk-status'), [
            'session_ids' => [],
            'status' => 'absent',
        ]);

        $response->assertSessionHasErrors('session_ids');
    }

    public function test_mentoring_sessions_view_renders_bulk_attendance_elements(): void
    {
        $dosen = User::factory()->create(['role' => 'dosen']);
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $thesis = Thesis::create(['title' => 'Skripsi Test', 'student_id' => $student->id, 'pembimbing1_id' => $dosen->id, 'status' => 'active']);

        $session = MentoringSession::create([
            'thesis_id' => $thesis->id,
            'dosen_id' => $dosen->id,
            'topic' => 'Topik Uji',
            'type' => 'offline',
            'scheduled_at' => now()->addHours(2),
            'status' => 'approved',
            'is_absent' => false,
        ]);

        $response = $this->actingAs($dosen)->get(route('mentoring-sessions.index'));
        $response->assertOk();
        $response->assertSee('selectedSessionIds');
        $response->assertSee('Pilih Sesi Ini');
        $response->assertSee('Absen Massal');
        $response->assertSee('Selesai Massal');
        $response->assertSee('Dipilih untuk aksi massal');
    }

    public function test_kaprodi_handling_other_dosen_session_notes_kaprodi_in_notifications_and_keeps_wa_rules(): void
    {
        Notification::fake();

        WaTemplate::create([
            'code' => 'mentoring_status_updated',
            'name' => 'Status Bimbingan',
            'category' => 'Bimbingan',
            'content' => 'Halo {nama_mahasiswa}, bimbingan ({topik_bimbingan}) bersama {nama_dosen} telah {status_bimbingan}. Catatan: {catatan_dosen}',
            'is_active' => true,
        ]);

        $dosen = User::factory()->create(['role' => 'dosen', 'name' => 'Rakhmayudhi, M.Kom']);
        $kaprodi = User::factory()->create(['role' => 'kaprodi', 'name' => 'Bagus Ali Akbar, S.Si., M.Kom']);
        $student = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Binta Aulia Putri']);

        $thesis = Thesis::create([
            'title' => 'Sistem Informasi Skripsi',
            'student_id' => $student->id,
            'pembimbing1_id' => $dosen->id,
            'status' => 'active',
        ]);

        $upcomingSession = MentoringSession::create([
            'thesis_id' => $thesis->id,
            'dosen_id' => $dosen->id,
            'topic' => 'ACC Seminar dan Sidang',
            'type' => 'offline',
            'scheduled_at' => now()->addHours(2),
            'status' => 'approved',
            'is_absent' => false,
        ]);

        $pastSession = MentoringSession::create([
            'thesis_id' => $thesis->id,
            'dosen_id' => $dosen->id,
            'topic' => 'Bimbingan Lama',
            'type' => 'offline',
            'scheduled_at' => now()->subDays(2),
            'status' => 'approved',
            'is_absent' => false,
        ]);

        // 1. Kaprodi completes another dosen's upcoming session (single) -> WA + database, notes Kaprodi
        $this->actingAs($kaprodi)->patch(route('mentoring-sessions.status', $upcomingSession), [
            'status' => 'completed',
            'feedback' => 'Diselesaikan saat dosen cuti.',
        ])->assertRedirect()->assertSessionHas('success');

        Notification::assertSentTo(
            $student,
            MentoringStatusUpdatedNotification::class,
            function (MentoringStatusUpdatedNotification $notification) use ($student, $dosen, $kaprodi, $upcomingSession) {
                if ((int) $notification->session->id !== (int) $upcomingSession->id) {
                    return false;
                }
                $channels = $notification->via($student);
                $waMessage = $notification->toFonnte($student);
                $arrayData = $notification->toArray($student);

                return $channels === [FonnteChannel::class, 'database']
                    && str_contains($waMessage, $dosen->name)
                    && str_contains($waMessage, "DISELESAIKAN OLEH KAPRODI ({$kaprodi->name})")
                    && str_contains($arrayData['message'], "ditangani oleh Kaprodi: {$kaprodi->name}");
            }
        );

        // 2. Kaprodi completes another dosen's past session (>12h ago) without override -> database only (anti-spam preserved)
        $this->actingAs($kaprodi)->patch(route('mentoring-sessions.status', $pastSession), [
            'status' => 'completed',
            'feedback' => 'Cleanup backlog.',
        ])->assertRedirect()->assertSessionHas('success');

        Notification::assertSentTo(
            $student,
            MentoringStatusUpdatedNotification::class,
            function (MentoringStatusUpdatedNotification $notification) use ($student, $pastSession) {
                return (int) $notification->session->id === (int) $pastSession->id
                    && $notification->via($student) === ['database'];
            }
        );

        // 3. Bulk update keeps default WA silent (anti-spam preserved) while still noting Kaprodi
        $bulkSession = MentoringSession::create([
            'thesis_id' => $thesis->id,
            'dosen_id' => $dosen->id,
            'topic' => 'Sesi Massal Kaprodi',
            'type' => 'offline',
            'scheduled_at' => now()->addHours(4),
            'status' => 'approved',
            'is_absent' => false,
        ]);

        $this->actingAs($kaprodi)->post(route('mentoring-sessions.bulk-status'), [
            'session_ids' => [$bulkSession->id],
            'status' => 'completed',
            'feedback' => 'Diselesaikan massal oleh Kaprodi.',
        ])->assertRedirect()->assertSessionHas('success');

        Notification::assertSentTo(
            $student,
            MentoringStatusUpdatedNotification::class,
            function (MentoringStatusUpdatedNotification $notification) use ($student, $kaprodi, $bulkSession) {
                if ((int) $notification->session->id !== (int) $bulkSession->id) {
                    return false;
                }
                return $notification->via($student) === ['database']
                    && str_contains($notification->toFonnte($student), "DISELESAIKAN OLEH KAPRODI ({$kaprodi->name})");
            }
        );

        // 4. Dosen completes their own session (single) -> WA + SELESAI (without OLEH KAPRODI)
        $ownSession = MentoringSession::create([
            'thesis_id' => $thesis->id,
            'dosen_id' => $dosen->id,
            'topic' => 'Sesi Mandiri Dosen',
            'type' => 'offline',
            'scheduled_at' => now()->addHours(3),
            'status' => 'approved',
            'is_absent' => false,
        ]);

        $this->actingAs($dosen)->patch(route('mentoring-sessions.status', $ownSession), [
            'status' => 'completed',
            'feedback' => 'Lanjut bab 4.',
        ])->assertRedirect()->assertSessionHas('success');

        Notification::assertSentTo(
            $student,
            MentoringStatusUpdatedNotification::class,
            function (MentoringStatusUpdatedNotification $notification) use ($student, $ownSession) {
                if ((int) $notification->session->id !== (int) $ownSession->id) {
                    return false;
                }
                $waMessage = $notification->toFonnte($student);
                $arrayData = $notification->toArray($student);

                return $notification->via($student) === [FonnteChannel::class, 'database']
                    && str_contains($waMessage, 'SELESAI')
                    && ! str_contains($waMessage, 'OLEH KAPRODI')
                    && ! str_contains($arrayData['message'], 'ditangani oleh');
            }
        );
    }
}

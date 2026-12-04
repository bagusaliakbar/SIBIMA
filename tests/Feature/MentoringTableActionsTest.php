<?php

namespace Tests\Feature;

use App\Models\MentoringSession;
use App\Models\Thesis;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MentoringTableActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_table_mode_displays_absent_button_for_approved_session_and_undo_absent_after_marking(): void
    {
        $dosen = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
        $student = User::factory()->create([
            'role' => 'mahasiswa',
            'name' => 'Atang Hidayat',
            'identifier' => 'D1A230024',
            'is_active' => true,
        ]);

        $thesis = Thesis::create([
            'student_id' => $student->id,
            'pembimbing1_id' => $dosen->id,
            'title' => 'Sistem Informasi Pemesanan dan Pendistribusian',
            'status' => 'active',
        ]);

        $session = MentoringSession::create([
            'thesis_id' => $thesis->id,
            'dosen_id' => $dosen->id,
            'topic' => 'Revisi Dokumen',
            'type' => 'offline',
            'location' => 'Lab Komputer',
            'scheduled_at' => now()->addHours(2),
            'status' => 'approved',
            'is_absent' => false,
        ]);

        // 1. Approved session shows Absen action in table mode
        $response = $this->actingAs($dosen)->get(route('mentoring-sessions.index'));
        $response->assertOk();
        $response->assertSee('Tandai Mahasiswa Tidak Hadir (Absen)');
        $response->assertSee('Tandai Tidak Hadir (Absen)');
        $response->assertSee('value="absent"', false);

        // 2. Lecturer marks student absent
        $patchAbsent = $this->actingAs($dosen)->patch(route('mentoring-sessions.status', $session->id), [
            'status' => 'absent',
        ]);
        $patchAbsent->assertRedirect();

        $session->refresh();
        $this->assertSame('completed', $session->status);
        $this->assertTrue((bool) $session->is_absent);

        // 3. Table mode now displays Batal Absen / Batalkan Status Tidak Hadir
        $afterAbsent = $this->actingAs($dosen)->get(route('mentoring-sessions.index'));
        $afterAbsent->assertOk();
        $afterAbsent->assertSee('TIDAK HADIR');
        $afterAbsent->assertSee('Batal Absen');
        $afterAbsent->assertSee('Batalkan Status Tidak Hadir');
        $afterAbsent->assertDontSee('Tandai Mahasiswa Tidak Hadir (Absen)');

        // 4. Lecturer restores absent session back to approved
        $patchRestore = $this->actingAs($dosen)->patch(route('mentoring-sessions.status', $session->id), [
            'status' => 'approved',
        ]);
        $patchRestore->assertRedirect();

        $session->refresh();
        $this->assertSame('approved', $session->status);
        $this->assertFalse((bool) $session->is_absent);
    }

    public function test_table_mode_does_not_show_absent_controls_for_completed_present_session(): void
    {
        $dosen = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
        $student = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true]);

        $thesis = Thesis::create([
            'student_id' => $student->id,
            'pembimbing1_id' => $dosen->id,
            'title' => 'Sistem Evaluasi Bimbingan',
            'status' => 'active',
        ]);

        MentoringSession::create([
            'thesis_id' => $thesis->id,
            'dosen_id' => $dosen->id,
            'topic' => 'Bab 3 Metodologi',
            'type' => 'offline',
            'scheduled_at' => now()->subDay(),
            'status' => 'completed',
            'is_absent' => false,
            'feedback' => 'Sudah baik, lanjut Bab 4.',
        ]);

        $response = $this->actingAs($dosen)->get(route('mentoring-sessions.index'));
        $response->assertOk();
        $response->assertDontSee('Tandai Mahasiswa Tidak Hadir (Absen)');
        $response->assertDontSee('Batal Absen');
    }

    public function test_mentoring_schedule_alpine_scope_defines_is_syncing_and_live_helpers(): void
    {
        $dosen = User::factory()->create(['role' => 'dosen', 'is_active' => true]);

        $response = $this->actingAs($dosen)->get(route('mentoring-sessions.index'));
        $response->assertOk();

        $html = $response->getContent();
        $start = strpos($html, 'function mentoringSchedule()');
        $end = strpos($html, 'function mentoringLiveAttendance()');

        $this->assertNotFalse($start);
        $this->assertNotFalse($end);

        $scheduleScope = substr($html, $start, $end - $start);
        $this->assertStringContainsString('isSyncing: false', $scheduleScope);
        $this->assertStringContainsString('async fetchLiveAttendance(silent = false)', $scheduleScope);
        $this->assertStringContainsString('openLiveModal()', $scheduleScope);
        $this->assertStringContainsString('openCancelModalFromEl(el)', $scheduleScope);
    }
}

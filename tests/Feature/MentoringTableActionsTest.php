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

    public function test_kaprodi_sees_advisor_role_chip_on_sessions_while_regular_dosen_does_not(): void
    {
        $kaprodi = User::factory()->create(['role' => 'kaprodi', 'name' => 'Kaprodi Uji', 'is_active' => true]);
        $dosen1 = User::factory()->create(['role' => 'dosen', 'name' => 'Rakhmayudhi, M.Kom', 'is_active' => true]);
        $dosen2 = User::factory()->create(['role' => 'dosen', 'name' => 'Pembimbing Dua, M.Kom', 'is_active' => true]);
        $student = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Binta Aulia Putri', 'is_active' => true]);

        $thesis = Thesis::create([
            'student_id' => $student->id,
            'pembimbing1_id' => $dosen1->id,
            'pembimbing2_id' => $dosen2->id,
            'title' => 'Sistem Informasi Pengelolaan Data',
            'status' => 'active',
        ]);

        MentoringSession::create([
            'thesis_id' => $thesis->id,
            'dosen_id' => $dosen1->id,
            'topic' => 'Bimbingan P1',
            'type' => 'offline',
            'scheduled_at' => now()->addHours(2),
            'status' => 'approved',
            'is_absent' => false,
        ]);

        MentoringSession::create([
            'thesis_id' => $thesis->id,
            'dosen_id' => $dosen2->id,
            'topic' => 'Bimbingan P2',
            'type' => 'offline',
            'scheduled_at' => now()->addHours(4),
            'status' => 'pending',
            'is_absent' => false,
        ]);

        // Kaprodi sees P1 & P2 chips with advisor names, plus active filter highlight when dosen_id is set
        $kaprodiResp = $this->actingAs($kaprodi)->get(route('mentoring-sessions.index', ['dosen_id' => $dosen1->id]));
        $kaprodiResp->assertOk();
        $kaprodiResp->assertSee('data-advisor-chip="true"', false);
        $kaprodiResp->assertSee('Rakhmayudhi, M.Kom');
        $kaprodiResp->assertSee('Pembimbing Dua, M.Kom');
        $kaprodiResp->assertSee('border-orange-300', false);

        // Regular dosen does NOT see the Kaprodi-only advisor chip
        $dosenResp = $this->actingAs($dosen1)->get(route('mentoring-sessions.index'));
        $dosenResp->assertOk();
        $dosenResp->assertDontSee('data-advisor-chip="true"', false);
    }
}

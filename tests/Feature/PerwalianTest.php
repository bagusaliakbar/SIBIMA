<?php

use App\Models\AcademicAdvisor;
use App\Models\AcademicPeriod;
use App\Models\AdvisingSession;
use App\Models\User;
use App\Services\WhatsAppService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createActiveAcademicPeriod(): AcademicPeriod
{
    return AcademicPeriod::create([
        'code' => '20261',
        'name' => '2026/2027 Ganjil',
        'academic_year' => '2026/2027',
        'semester' => 'ganjil',
        'start_date' => '2026-09-01',
        'end_date' => '2027-01-31',
        'is_active' => true,
    ]);
}

test('admin and kaprodi can assign dosen pa and download template while student or lecturer gets 403', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $kaprodi = User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);
    $advisor = User::factory()->create(['role' => 'dosen', 'name' => 'Dr. Dosen PA', 'is_active' => true]);
    $student = User::factory()->create(['role' => 'mahasiswa', 'identifier' => '2210550001', 'is_active' => true]);

    $this->actingAs($student)
        ->get(route('perwalian.assignments.index'))
        ->assertForbidden();

    $this->actingAs($advisor)
        ->post(route('perwalian.assignments.store'), [
            'student_id' => $student->id,
            'advisor_id' => $advisor->id,
        ])
        ->assertForbidden();

    $this->actingAs($admin)
        ->get(route('perwalian.assignments.index'))
        ->assertOk()
        ->assertSee('Penetapan Dosen PA');

    $templateResponse = $this->actingAs($kaprodi)->get(route('perwalian.assignments.template'));
    $templateResponse->assertOk();
    expect($templateResponse->headers->get('content-type'))->toContain('text/csv');

    $this->actingAs($kaprodi)
        ->post(route('perwalian.assignments.store'), [
            'student_id' => $student->id,
            'advisor_id' => $advisor->id,
            'notes' => 'Penetapan PA semester ganjil',
        ])
        ->assertRedirect();

    $assignment = AcademicAdvisor::where('student_id', $student->id)->first();
    expect($assignment)->not->toBeNull();
    expect((int) $assignment->advisor_id)->toBe((int) $advisor->id);
    expect((int) $assignment->assigned_by)->toBe((int) $kaprodi->id);
});

test('student submits advising session and only assigned dosen or manager can review it', function () {
    $period = createActiveAcademicPeriod();
    $advisor = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen PA Utama', 'is_active' => true]);
    $otherAdvisor = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen Lain', 'is_active' => true]);
    $student = User::factory()->create(['role' => 'mahasiswa', 'identifier' => '2210550011', 'is_active' => true]);
    $otherStudent = User::factory()->create(['role' => 'mahasiswa', 'identifier' => '2210550012', 'is_active' => true]);

    AcademicAdvisor::create([
        'student_id' => $student->id,
        'advisor_id' => $advisor->id,
        'assigned_at' => now(),
    ]);

    $this->actingAs($student)
        ->post(route('perwalian.sessions.store'), [
            'academic_period_id' => $period->id,
            'session_type' => 'pra_krs',
            'session_date' => '2026-09-10',
            'ips_previous' => 3.55,
            'ipk_current' => 3.60,
            'sks_planned' => 22,
            'study_plan' => 'Mengambil mata kuliah wajib semester 5 dan 2 mata kuliah pilihan.',
            'student_notes' => 'Mohon arahan terkait pengambilan mata kuliah peminatan.',
        ])
        ->assertRedirect(route('perwalian.index'));

    $session = AdvisingSession::where('student_id', $student->id)->first();
    expect($session)->not->toBeNull();
    expect($session->status)->toBe('pending');
    expect((int) $session->advisor_id)->toBe((int) $advisor->id);

    // Other student cannot update someone else's session
    $this->actingAs($otherStudent)
        ->put(route('perwalian.sessions.update', $session), [
            'session_type' => 'pra_krs',
            'session_date' => '2026-09-11',
            'study_plan' => 'Percobaan ubah oleh mahasiswa lain.',
        ])
        ->assertForbidden();

    // Unassigned advisor cannot review
    $this->actingAs($otherAdvisor)
        ->post(route('perwalian.sessions.review', $session), [
            'status' => 'approved',
        ])
        ->assertForbidden();

    // Assigned advisor requests revision without notes -> validation error
    $this->actingAs($advisor)
        ->post(route('perwalian.sessions.review', $session), [
            'status' => 'revision',
            'advisor_notes' => '',
        ])
        ->assertSessionHasErrors('advisor_notes');

    // Assigned advisor approves session -> generates verification token
    $this->actingAs($advisor)
        ->post(route('perwalian.sessions.review', $session), [
            'status' => 'approved',
            'advisor_notes' => 'Disetujui mengambil 22 SKS sesuai rencana studi.',
        ])
        ->assertRedirect(route('perwalian.index'));

    $session->refresh();
    expect($session->status)->toBe('approved');
    expect($session->verification_token)->not->toBeNull();
    expect(strlen((string) $session->verification_token))->toBeGreaterThanOrEqual(32);
});

test('authorized users can download control card pdf and verify token publicly', function () {
    $period = createActiveAcademicPeriod();
    $advisor = User::factory()->create(['role' => 'dosen', 'name' => 'Dr. Pembimbing PA', 'is_active' => true]);
    $otherAdvisor = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $student = User::factory()->create([
        'role' => 'mahasiswa',
        'name' => 'Rina Kartika',
        'identifier' => '2210550021',
        'study_program' => 'Sistem Informasi',
        'is_active' => true,
    ]);

    AcademicAdvisor::create([
        'student_id' => $student->id,
        'advisor_id' => $advisor->id,
        'assigned_at' => now(),
    ]);

    $session = AdvisingSession::create([
        'academic_period_id' => $period->id,
        'student_id' => $student->id,
        'advisor_id' => $advisor->id,
        'session_type' => 'pra_krs',
        'session_date' => '2026-09-12',
        'ips_previous' => 3.70,
        'ipk_current' => 3.68,
        'sks_planned' => 24,
        'study_plan' => 'KRS penuh 24 SKS dengan topik konsentrasi Sistem Enterprise.',
        'status' => 'approved',
        'advisor_notes' => 'Disetujui PA.',
        'reviewed_at' => now(),
        'verification_token' => hash('sha256', 'valid-perwalian-token-test'),
    ]);

    // Unassigned lecturer gets 403
    $this->actingAs($otherAdvisor)
        ->get(route('perwalian.control-card', $student))
        ->assertForbidden();

    // Student downloads own control card PDF
    $studentPdf = $this->actingAs($student)->get(route('perwalian.control-card'));
    $studentPdf->assertOk();
    expect($studentPdf->headers->get('content-type'))->toContain('application/pdf');

    // Assigned advisor downloads advisee's control card PDF
    $advisorPdf = $this->actingAs($advisor)->get(route('perwalian.control-card', $student));
    $advisorPdf->assertOk();
    expect($advisorPdf->headers->get('content-type'))->toContain('application/pdf');

    // Public verification succeeds for valid token
    $this->get(route('perwalian.verify', $session->verification_token))
        ->assertOk()
        ->assertSee('Dokumen Perwalian Sah')
        ->assertSee('Rina Kartika')
        ->assertSee('Dr. Pembimbing PA');

    // Public verification renders invalid view for unknown token
    $this->get(route('perwalian.verify', 'token-tidak-terdaftar-12345'))
        ->assertOk()
        ->assertViewIs('verification.invalid');
});

test('admin and kaprodi can monitor advising status and send whatsapp reminder', function () {
    $period = createActiveAcademicPeriod();
    $kaprodi = User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);
    $advisor = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen PA Monitoring', 'is_active' => true]);
    $studentWithoutSession = User::factory()->create([
        'role' => 'mahasiswa',
        'name' => 'Andi Belum Perwalian',
        'identifier' => '2210550031',
        'study_program' => 'Sistem Informasi',
        'entry_year' => 2024,
        'phone_number' => '081234567890',
        'is_active' => true,
    ]);

    AcademicAdvisor::create([
        'student_id' => $studentWithoutSession->id,
        'advisor_id' => $advisor->id,
        'assigned_at' => now(),
    ]);

    $this->actingAs($kaprodi)
        ->get(route('perwalian.monitoring.index', ['period_id' => $period->id, 'status' => 'belum']))
        ->assertOk()
        ->assertSee('Andi Belum Perwalian')
        ->assertSee('Belum Perwalian');

    $mockWa = $this->mock(WhatsAppService::class);
    $mockWa->shouldReceive('sendMessage')
        ->once()
        ->with('081234567890', \Mockery::on(function ($message) {
            return str_contains($message, 'Andi Belum Perwalian')
                && str_contains($message, '2026/2027 Ganjil');
        }))
        ->andReturn(true);

    $this->actingAs($kaprodi)
        ->post(route('perwalian.monitoring.remind', $studentWithoutSession), [
            'period_id' => $period->id,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');
});

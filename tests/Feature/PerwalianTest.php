<?php

use App\Models\AcademicAdvisor;
use App\Models\AcademicPeriod;
use App\Models\AdvisingSession;
use App\Models\User;
use App\Services\WhatsAppService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createActiveAcademicPeriod(?string $advisingStart = null, ?string $advisingEnd = null): AcademicPeriod
{
    return AcademicPeriod::create([
        'code' => '20261',
        'name' => '2026/2027 Ganjil',
        'academic_year' => '2026/2027',
        'semester' => 'ganjil',
        'start_date' => '2026-09-01',
        'end_date' => '2027-01-31',
        'advising_start_date' => $advisingStart ?? now()->subDay()->toDateString(),
        'advising_end_date' => $advisingEnd ?? now()->addDays(5)->toDateString(),
        'advising_notes' => 'Perwalian wajib sebelum pengisian KRS.',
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
    expect($templateResponse->headers->get('content-type'))->toContain('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    $this->actingAs($student)
        ->get(route('perwalian.assignments.export'))
        ->assertForbidden();

    $this->actingAs($kaprodi)
        ->post(route('perwalian.assignments.store'), [
            'student_id' => $student->id,
            'advisor_id' => $advisor->id,
            'notes' => 'Penetapan PA semester ganjil',
        ])
        ->assertRedirect();

    $exportResponse = $this->actingAs($kaprodi)->get(route('perwalian.assignments.export'));
    $exportResponse->assertOk();
    expect($exportResponse->headers->get('content-type'))->toContain('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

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
    expect($session->status)->toBe('approved');
    expect($session->verification_token)->not->toBeNull();
    expect(strlen((string) $session->verification_token))->toBeGreaterThanOrEqual(32);
    expect((int) $session->advisor_id)->toBe((int) $advisor->id);

    // Other student cannot update someone else's session
    $this->actingAs($otherStudent)
        ->put(route('perwalian.sessions.update', $session), [
            'session_type' => 'pra_krs',
            'session_date' => '2026-09-11',
            'study_plan' => 'Percobaan ubah oleh mahasiswa lain.',
        ])
        ->assertForbidden();

    // Unassigned advisor cannot save advisor notes
    $this->actingAs($otherAdvisor)
        ->post(route('perwalian.sessions.review', $session), [
            'advisor_notes' => 'Catatan tidak sah.',
        ])
        ->assertForbidden();

    // Assigned advisor submitting empty notes -> validation error
    $this->actingAs($advisor)
        ->post(route('perwalian.sessions.review', $session), [
            'advisor_notes' => '',
        ])
        ->assertSessionHasErrors('advisor_notes');

    // Assigned advisor saves advisor notes cleanly
    $this->actingAs($advisor)
        ->post(route('perwalian.sessions.review', $session), [
            'advisor_notes' => 'Disetujui mengambil 22 SKS sesuai rencana studi.',
        ])
        ->assertRedirect(route('perwalian.index'));

    $session->refresh();
    expect($session->status)->toBe('approved');
    expect($session->advisor_notes)->toBe('Disetujui mengambil 22 SKS sesuai rencana studi.');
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

test('kaprodi sets advising schedule and students are limited to 1x mandatory perwalian within schedule while incidental consultation stays open', function () {
    $period = AcademicPeriod::create([
        'code' => '20262',
        'name' => '2026/2027 Genap',
        'academic_year' => '2026/2027',
        'semester' => 'genap',
        'start_date' => '2027-02-01',
        'end_date' => '2027-06-30',
        'is_active' => true,
    ]);

    $kaprodi = User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);
    $advisor = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $student = User::factory()->create(['role' => 'mahasiswa', 'identifier' => '2210550099', 'is_active' => true]);

    AcademicAdvisor::create([
        'student_id' => $student->id,
        'advisor_id' => $advisor->id,
        'assigned_at' => now(),
    ]);

    // Kaprodi/Admin can access schedule management page, while student & lecturer can view schedule but cannot mutate
    $this->actingAs($kaprodi)
        ->get(route('perwalian.schedule.index'))
        ->assertOk()
        ->assertSee('Jadwal Perwalian Akademik')
        ->assertSee('Tambah Jadwal Dosen PA')
        ->assertSee($period->name);

    $this->actingAs($student)
        ->get(route('perwalian.schedule.index'))
        ->assertOk()
        ->assertSee('Jadwal Perwalian Dosen PA Anda')
        ->assertDontSee('Tambah Jadwal Dosen PA');

    $this->actingAs($advisor)
        ->get(route('perwalian.schedule.index'))
        ->assertOk()
        ->assertSee('Jadwal Perwalian Anda')
        ->assertDontSee('Tambah Jadwal Dosen PA');

    $this->actingAs($student)
        ->post(route('perwalian.schedule.slots.store'), [
            'academic_period_id' => $period->id,
            'advisor_id' => $advisor->id,
            'schedule_date' => now()->toDateString(),
            'start_time' => '09:00',
            'class_type' => 'regular',
            'delivery_mode' => 'online',
        ])
        ->assertForbidden();

    // Kaprodi creates a per-advisor schedule slot (Reguler / Online) -> visible to student & advisor
    $this->actingAs($kaprodi)
        ->post(route('perwalian.schedule.slots.store'), [
            'academic_period_id' => $period->id,
            'advisor_id' => $advisor->id,
            'schedule_date' => now()->toDateString(),
            'start_time' => '09:30',
            'end_time' => '11:30',
            'class_type' => 'karyawan',
            'delivery_mode' => 'online',
            'location_or_link' => 'https://meet.google.com/sibima-pa',
            'notes' => 'Bawa draft KRS',
        ])
        ->assertRedirect(route('perwalian.schedule.index', ['period_id' => $period->id]))
        ->assertSessionHas('success');

    $this->actingAs($student)
        ->get(route('perwalian.schedule.index'))
        ->assertOk()
        ->assertSee('09:30 - 11:30 WIB')
        ->assertSee('Karyawan')
        ->assertSee('Online')
        ->assertSee('https://meet.google.com/sibima-pa');

    $this->actingAs($advisor)
        ->get(route('perwalian.schedule.index'))
        ->assertOk()
        ->assertSee('09:30 - 11:30 WIB')
        ->assertSee('Bawa draft KRS')
        ->assertSee('Isi Catatan Perwalian');

    $this->actingAs($student)
        ->put(route('perwalian.schedule.update'), [
            'academic_period_id' => $period->id,
            'advising_start_date' => now()->toDateString(),
            'advising_end_date' => now()->addDays(3)->toDateString(),
        ])
        ->assertForbidden();

    // Unscheduled period rejects mandatory advising, but allows incidental consultation
    $this->actingAs($student)
        ->post(route('perwalian.sessions.store'), [
            'academic_period_id' => $period->id,
            'session_type' => AdvisingSession::TYPE_MANDATORY,
            'session_date' => now()->toDateString(),
            'study_plan' => 'Rencana KRS semester genap.',
        ])
        ->assertRedirect(route('perwalian.index'))
        ->assertSessionHas('error');

    expect(AdvisingSession::where('student_id', $student->id)->where('session_type', AdvisingSession::TYPE_MANDATORY)->count())->toBe(0);

    $this->actingAs($student)
        ->post(route('perwalian.sessions.store'), [
            'academic_period_id' => $period->id,
            'session_type' => AdvisingSession::TYPE_CONSULTATION,
            'session_date' => now()->toDateString(),
            'study_plan' => 'Konsultasi insidental terkait mata kuliah pilihan.',
        ])
        ->assertSessionHasErrors('session_type');

    // Kaprodi sets closed/past schedule -> mandatory still rejected
    $this->actingAs($kaprodi)
        ->put(route('perwalian.schedule.update'), [
            'academic_period_id' => $period->id,
            'advising_start_date' => now()->subDays(10)->toDateString(),
            'advising_end_date' => now()->subDays(5)->toDateString(),
            'advising_notes' => 'Jadwal sudah lewat.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->actingAs($student)
        ->post(route('perwalian.sessions.store'), [
            'academic_period_id' => $period->id,
            'session_type' => AdvisingSession::TYPE_MANDATORY,
            'session_date' => now()->toDateString(),
            'study_plan' => 'Coba ajukan setelah jadwal lewat.',
        ])
        ->assertRedirect(route('perwalian.index'))
        ->assertSessionHas('error');

    // Kaprodi opens active schedule -> first mandatory advising succeeds, second mandatory fails (1x limit)
    $this->actingAs($kaprodi)
        ->put(route('perwalian.schedule.update'), [
            'academic_period_id' => $period->id,
            'advising_start_date' => now()->subDay()->toDateString(),
            'advising_end_date' => now()->addDays(4)->toDateString(),
            'advising_notes' => 'Silakan perwalian sebelum batas akhir.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->actingAs($student)
        ->post(route('perwalian.sessions.store'), [
            'academic_period_id' => $period->id,
            'session_type' => AdvisingSession::TYPE_MANDATORY,
            'session_date' => now()->toDateString(),
            'study_plan' => 'Rencana studi semester genap 22 SKS.',
        ])
        ->assertRedirect(route('perwalian.index'))
        ->assertSessionHas('success');

    $this->actingAs($student)
        ->post(route('perwalian.sessions.store'), [
            'academic_period_id' => $period->id,
            'session_type' => AdvisingSession::TYPE_MANDATORY,
            'session_date' => now()->toDateString(),
            'study_plan' => 'Percobaan perwalian wajib kedua kali.',
        ])
        ->assertRedirect(route('perwalian.index'))
        ->assertSessionHas('error');

    expect(AdvisingSession::where('student_id', $student->id)->where('session_type', AdvisingSession::TYPE_MANDATORY)->count())->toBe(1);
    expect(AdvisingSession::where('student_id', $student->id)->where('session_type', AdvisingSession::TYPE_CONSULTATION)->count())->toBe(0);
});

test('mahasiswa perwalian page scopes students strictly by logged-in dosen or kaprodi and forbids mahasiswa', function () {
    $period = createActiveAcademicPeriod();
    $dosenA = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen PA A', 'is_active' => true]);
    $dosenB = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen PA B', 'is_active' => true]);
    $kaprodi = User::factory()->create(['role' => 'kaprodi', 'name' => 'Kaprodi PA', 'is_active' => true]);

    $studentA = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Mahasiswa Milik A', 'identifier' => '2210550101', 'entry_year' => 2022, 'is_active' => true]);
    $studentB = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Mahasiswa Milik B', 'identifier' => '2210550102', 'entry_year' => 2022, 'is_active' => true]);
    $studentKaprodi = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Mahasiswa Milik Kaprodi', 'identifier' => '2210550103', 'entry_year' => 2023, 'is_active' => true]);

    AcademicAdvisor::create(['student_id' => $studentA->id, 'advisor_id' => $dosenA->id, 'assigned_at' => now()]);
    AcademicAdvisor::create(['student_id' => $studentB->id, 'advisor_id' => $dosenB->id, 'assigned_at' => now()]);
    AcademicAdvisor::create(['student_id' => $studentKaprodi->id, 'advisor_id' => $kaprodi->id, 'assigned_at' => now()]);

    // Mahasiswa cannot access Mahasiswa Perwalian list
    $this->actingAs($studentA)
        ->get(route('perwalian.students.index'))
        ->assertForbidden();

    // Dosen A only sees Mahasiswa Milik A and sidebar says Mahasiswa Perwalian (not Ringkasan Perwalian)
    $responseA = $this->actingAs($dosenA)->get(route('perwalian.students.index'));
    $responseA->assertOk()
        ->assertSee('Mahasiswa Perwalian')
        ->assertDontSee('Ringkasan Perwalian')
        ->assertSee('Mahasiswa Milik A')
        ->assertDontSee('Mahasiswa Milik B')
        ->assertDontSee('Mahasiswa Milik Kaprodi');

    // Kaprodi sees all assigned students and can filter by advisor_id
    $this->actingAs($kaprodi)
        ->get(route('perwalian.students.index'))
        ->assertOk()
        ->assertSee('Mahasiswa Milik Kaprodi')
        ->assertSee('Mahasiswa Milik A')
        ->assertSee('Mahasiswa Milik B');

    $this->actingAs($kaprodi)
        ->get(route('perwalian.students.index', ['advisor_id' => $dosenA->id]))
        ->assertOk()
        ->assertSee('Mahasiswa Milik A')
        ->assertDontSee('Mahasiswa Milik B');

    // Live JSON search filters Dosen A's own students accurately
    $liveJson = $this->actingAs($dosenA)
        ->withHeaders(['X-Live-Filter' => '1'])
        ->get(route('perwalian.students.index', ['search' => '2210550101']));

    $liveJson->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonStructure(['html', 'total', 'period_name', 'stats']);
    expect($liveJson->json('html'))->toContain('Mahasiswa Milik A')
        ->not->toContain('Mahasiswa Milik B');
});

test('perwalian dashboard renders distinct views for mahasiswa, dosen pa, and kaprodi', function () {
    $period = createActiveAcademicPeriod();
    $dosen = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen Dashboard', 'is_active' => true]);
    $kaprodi = User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);
    $student = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Mhs Dashboard', 'identifier' => '2210550201', 'entry_year' => 2022, 'is_active' => true]);

    AcademicAdvisor::create(['student_id' => $student->id, 'advisor_id' => $dosen->id, 'assigned_at' => now()]);

    AdvisingSession::create([
        'academic_period_id' => $period->id,
        'student_id' => $student->id,
        'advisor_id' => $dosen->id,
        'session_type' => AdvisingSession::TYPE_MANDATORY,
        'session_date' => now()->toDateString(),
        'study_plan' => 'Rencana studi semester berjalan.',
        'status' => 'pending',
    ]);

    $this->actingAs($student)->get(route('perwalian.index'))
        ->assertOk()
        ->assertSee('Status Perwalian Semester Ini')
        ->assertSee('Sudah Perwalian');

    $this->actingAs($dosen)->get(route('perwalian.index'))
        ->assertOk()
        ->assertSee('Sudah Perwalian Terbaru')
        ->assertSee('Status Perwalian Semester')
        ->assertSee('Sebaran IPK')
        ->assertSee('Mhs Dashboard');

    $this->actingAs($kaprodi)->get(route('perwalian.index'))
        ->assertOk()
        ->assertSee('Progres per Angkatan')
        ->assertSee('Kepatuhan per Dosen PA')
        ->assertSee('Angkatan 2022');
});

test('shared pages like profile and library preserve active perwalian module until user switches back to skripsi', function () {
    $dosen = User::factory()->create(['role' => 'dosen', 'is_active' => true]);

    $this->actingAs($dosen)->get(route('perwalian.index'))->assertOk();

    $this->actingAs($dosen)->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('Mahasiswa Perwalian')
        ->assertDontSee('Tahapan Skripsi');

    $this->actingAs($dosen)->get(route('repositories.index'))
        ->assertOk()
        ->assertSee('Mahasiswa Perwalian');

    $this->actingAs($dosen)->get(route('dashboard'))->assertOk();

    $this->actingAs($dosen)->get(route('profile.edit'))
        ->assertOk()
        ->assertDontSee('Mahasiswa Perwalian');
});

test('ews flags at-risk students on dashboards, exports excel/pdf enforce roles, and student history shows trend chart', function () {
    $prevPeriod = AcademicPeriod::create([
        'code' => '20252',
        'name' => '2025/2026 Genap',
        'academic_year' => '2025/2026',
        'semester' => 'Genap',
        'start_date' => '2026-02-01',
        'end_date' => '2026-07-31',
        'is_active' => false,
    ]);
    $activePeriod = AcademicPeriod::create([
        'code' => '20261',
        'name' => '2026/2027 Ganjil',
        'academic_year' => '2026/2027',
        'semester' => 'Ganjil',
        'start_date' => '2026-09-01',
        'end_date' => '2027-01-31',
        'is_active' => true,
    ]);

    $kaprodi = User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);
    $dosen = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $atRiskStudent = User::factory()->create([
        'role' => 'mahasiswa',
        'name' => 'Mahasiswa Berisiko EWS',
        'identifier' => 'D1A210001',
        'entry_year' => 2021,
        'is_active' => true,
    ]);

    AcademicAdvisor::create([
        'student_id' => $atRiskStudent->id,
        'advisor_id' => $dosen->id,
        'assigned_at' => now(),
    ]);

    \App\Models\StudentAcademicSnapshot::create([
        'academic_period_id' => $prevPeriod->id,
        'student_id' => $atRiskStudent->id,
        'nim' => 'D1A210001',
        'krs_submitted' => true,
        'krs_course_count' => 1,
        'krs_total_sks' => 3,
        'ips' => 2.80,
        'ipk' => 2.10,
        'synced_at' => now(),
    ]);

    \App\Models\StudentAcademicSnapshot::create([
        'academic_period_id' => $activePeriod->id,
        'student_id' => $atRiskStudent->id,
        'nim' => 'D1A210001',
        'krs_submitted' => true,
        'krs_course_count' => 1,
        'krs_total_sks' => 3,
        'krs_courses' => [['kode' => 'SI901', 'nama' => 'Proyek Akhir', 'sks' => 3, 'kelas' => 'A']],
        'ips' => 1.80,
        'ipk' => 1.92,
        'synced_at' => now(),
    ]);

    // Dosen PA & Kaprodi dashboards surface EWS flags
    $this->actingAs($dosen)->get(route('perwalian.index'))
        ->assertOk()
        ->assertSee('Early Warning System (EWS) Akademik')
        ->assertSee('Mahasiswa Berisiko EWS')
        ->assertSee('IPK 1.92')
        ->assertSee('IPS Turun -1.00')
        ->assertSee('Semester 11');

    $this->actingAs($kaprodi)->get(route('perwalian.index'))
        ->assertOk()
        ->assertSee('Early Warning System (EWS) Akademik')
        ->assertSee('Mahasiswa Berisiko EWS');

    // Student history shows SVG IPS/IPK trend chart & advising page shows KRS preview
    $this->actingAs($atRiskStudent)->get(route('perwalian.academic-history'))
        ->assertOk()
        ->assertSee('Grafik Tren IPS &amp; IPK per Semester', false)
        ->assertSee('1.92');

    $this->actingAs($atRiskStudent)->get(route('perwalian.index'))
        ->assertOk()
        ->assertSee('Salin Daftar MK ke Rencana Studi')
        ->assertSee('SI901');

    // Export Excel & PDF work for dosen/kaprodi and forbid mahasiswa
    $this->actingAs($atRiskStudent)->get(route('perwalian.export.excel'))->assertForbidden();
    $this->actingAs($atRiskStudent)->get(route('perwalian.export.pdf'))->assertForbidden();

    $this->actingAs($dosen)->get(route('perwalian.export.excel', ['period_id' => $activePeriod->id]))
        ->assertOk();

    $this->actingAs($kaprodi)->get(route('perwalian.export.pdf', ['period_id' => $activePeriod->id]))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});

test('advisor can record advising notes from scheduled slot directly into student control card', function () {
    $period = AcademicPeriod::create([
        'code' => '20261',
        'name' => '2026/2027 Ganjil',
        'academic_year' => '2026/2027',
        'semester' => 'Ganjil',
        'start_date' => now()->subMonth()->toDateString(),
        'end_date' => now()->addMonths(4)->toDateString(),
        'is_active' => true,
    ]);

    $advisor = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $otherAdvisor = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $student = User::factory()->create(['role' => 'mahasiswa', 'identifier' => 'D1A230555', 'is_active' => true]);

    AcademicAdvisor::create([
        'student_id' => $student->id,
        'advisor_id' => $advisor->id,
        'assigned_at' => now(),
    ]);

    $scheduleSlot = \App\Models\AdvisingSchedule::create([
        'academic_period_id' => $period->id,
        'advisor_id' => $advisor->id,
        'schedule_date' => now()->toDateString(),
        'start_time' => '10:00',
        'end_time' => '12:00',
        'class_type' => 'regular',
        'delivery_mode' => 'offline',
        'location_or_link' => 'Ruang Dosen Lt. 2',
    ]);

    $this->actingAs($student)
        ->post(route('perwalian.schedule.slots.notes.store', $scheduleSlot), [
            'student_id' => $student->id,
            'session_type' => AdvisingSession::TYPE_MANDATORY,
            'study_plan' => 'Rencana KRS',
            'advisor_notes' => 'Tidak sah',
        ])
        ->assertForbidden();

    $this->actingAs($otherAdvisor)
        ->post(route('perwalian.schedule.slots.notes.store', $scheduleSlot), [
            'student_id' => $student->id,
            'session_type' => AdvisingSession::TYPE_MANDATORY,
            'study_plan' => 'Rencana KRS',
            'advisor_notes' => 'Bukan dosen wali mahasiswa',
        ])
        ->assertForbidden();

    $this->actingAs($advisor)
        ->post(route('perwalian.schedule.slots.notes.store', $scheduleSlot), [
            'student_id' => $student->id,
            'session_type' => AdvisingSession::TYPE_MANDATORY,
            'study_plan' => 'Evaluasi rencana studi semester berjalan',
            'advisor_notes' => 'Disetujui mengambil 22 SKS dan fokus mata kuliah inti.',
        ])
        ->assertRedirect(route('perwalian.schedule.index', ['period_id' => $period->id]))
        ->assertSessionHas('success');

    $recordedSession = AdvisingSession::where('academic_period_id', $period->id)
        ->where('student_id', $student->id)
        ->where('session_type', AdvisingSession::TYPE_MANDATORY)
        ->first();

    expect($recordedSession)->not->toBeNull()
        ->and($recordedSession->status)->toBe('approved')
        ->and($recordedSession->advisor_notes)->toBe('Disetujui mengambil 22 SKS dan fokus mata kuliah inti.')
        ->and($recordedSession->verification_token)->not->toBeEmpty();

    $this->actingAs($student)
        ->get(route('perwalian.control-card'))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});

test('riwayat perwalian menu and page are accessible and properly scoped for mahasiswa, dosen, and kaprodi', function () {
    $period = createActiveAcademicPeriod();
    $kaprodi = User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);
    $dosenA = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen Riwayat A', 'is_active' => true]);
    $dosenB = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen Riwayat B', 'is_active' => true]);

    $studentA = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Mhs Riwayat A', 'identifier' => 'D1A240101', 'entry_year' => 2024, 'is_active' => true]);
    $studentB = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Mhs Riwayat B', 'identifier' => 'D1A240102', 'entry_year' => 2024, 'is_active' => true]);

    $sessionA = AdvisingSession::create([
        'academic_period_id' => $period->id,
        'student_id' => $studentA->id,
        'advisor_id' => $dosenA->id,
        'session_type' => AdvisingSession::TYPE_MANDATORY,
        'session_date' => now()->toDateString(),
        'study_plan' => 'Rencana studi milik mahasiswa A.',
        'advisor_notes' => 'Arahan PA untuk mahasiswa A.',
        'status' => 'approved',
        'reviewed_at' => now(),
    ]);

    AdvisingSession::create([
        'academic_period_id' => $period->id,
        'student_id' => $studentB->id,
        'advisor_id' => $dosenB->id,
        'session_type' => AdvisingSession::TYPE_MANDATORY,
        'session_date' => now()->toDateString(),
        'study_plan' => 'Rencana studi milik mahasiswa B.',
        'advisor_notes' => 'Arahan PA untuk mahasiswa B.',
        'status' => 'approved',
        'reviewed_at' => now(),
    ]);

    $this->actingAs($studentA)
        ->get(route('perwalian.history.index'))
        ->assertOk()
        ->assertSee('Riwayat Perwalian')
        ->assertSee('Rencana studi milik mahasiswa A.')
        ->assertDontSee('Rencana studi milik mahasiswa B.')
        ->assertDontSee(route('perwalian.sessions.destroy', $sessionA));

    $this->actingAs($dosenA)
        ->get(route('perwalian.history.index'))
        ->assertOk()
        ->assertSee('Riwayat Perwalian')
        ->assertSee('Mhs Riwayat A')
        ->assertDontSee('Mhs Riwayat B')
        ->assertDontSee(route('perwalian.sessions.destroy', $sessionA));

    $this->actingAs($kaprodi)
        ->get(route('perwalian.history.index'))
        ->assertOk()
        ->assertSee('Riwayat Perwalian')
        ->assertSee('Mhs Riwayat A')
        ->assertSee('Mhs Riwayat B')
        ->assertSee(route('perwalian.sessions.destroy', $sessionA));

    $this->actingAs($kaprodi)
        ->get(route('perwalian.history.index', ['advisor_id' => $dosenB->id, 'period_id' => $period->id]))
        ->assertOk()
        ->assertSee('Mhs Riwayat B')
        ->assertDontSee('Mhs Riwayat A');

    // Only admin/kaprodi can delete advising history
    $this->actingAs($studentA)
        ->delete(route('perwalian.sessions.destroy', $sessionA))
        ->assertForbidden();

    $this->actingAs($dosenA)
        ->delete(route('perwalian.sessions.destroy', $sessionA))
        ->assertForbidden();

    $this->actingAs($kaprodi)
        ->delete(route('perwalian.sessions.destroy', $sessionA))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(AdvisingSession::find($sessionA->id))->toBeNull();
});

test('PerwalianFromKrsSeeder marks students with submitted KRS as sudah perwalian idempotently', function () {
    $period = createActiveAcademicPeriod();
    $advisor = User::factory()->create(['role' => 'dosen', 'is_active' => true]);

    $studentWithKrs = User::factory()->create(['role' => 'mahasiswa', 'identifier' => 'D1A240201', 'is_active' => true]);
    $studentWithoutKrs = User::factory()->create(['role' => 'mahasiswa', 'identifier' => 'D1A240202', 'is_active' => true]);
    $studentNoAdvisor = User::factory()->create(['role' => 'mahasiswa', 'identifier' => 'D1A240203', 'is_active' => true]);

    AcademicAdvisor::create(['student_id' => $studentWithKrs->id, 'advisor_id' => $advisor->id, 'assigned_at' => now()]);
    AcademicAdvisor::create(['student_id' => $studentWithoutKrs->id, 'advisor_id' => $advisor->id, 'assigned_at' => now()]);

    \App\Models\StudentAcademicSnapshot::create([
        'academic_period_id' => $period->id,
        'student_id' => $studentWithKrs->id,
        'nim' => 'D1A240201',
        'krs_submitted' => true,
        'krs_course_count' => 7,
        'krs_total_sks' => 21,
        'ips' => 3.55,
        'ipk' => 3.60,
        'synced_at' => now(),
    ]);

    \App\Models\StudentAcademicSnapshot::create([
        'academic_period_id' => $period->id,
        'student_id' => $studentWithoutKrs->id,
        'nim' => 'D1A240202',
        'krs_submitted' => false,
        'krs_course_count' => 0,
        'krs_total_sks' => 0,
        'synced_at' => now(),
    ]);

    \App\Models\StudentAcademicSnapshot::create([
        'academic_period_id' => $period->id,
        'student_id' => $studentNoAdvisor->id,
        'nim' => 'D1A240203',
        'krs_submitted' => true,
        'krs_course_count' => 6,
        'krs_total_sks' => 18,
        'synced_at' => now(),
    ]);

    $this->seed(\Database\Seeders\PerwalianFromKrsSeeder::class);

    $seeded = AdvisingSession::where('academic_period_id', $period->id)
        ->where('student_id', $studentWithKrs->id)
        ->first();

    expect($seeded)->not->toBeNull()
        ->and($seeded->status)->toBe('approved')
        ->and($seeded->sks_planned)->toBe(21)
        ->and($seeded->verification_token)->not->toBeEmpty();

    expect(AdvisingSession::where('student_id', $studentWithoutKrs->id)->exists())->toBeFalse();
    expect(AdvisingSession::where('student_id', $studentNoAdvisor->id)->exists())->toBeFalse();

    // Idempotent when run a second time
    $this->seed(\Database\Seeders\PerwalianFromKrsSeeder::class);
    expect(AdvisingSession::where('academic_period_id', $period->id)->count())->toBe(1);

    // AdvisingAttendanceFromKrsSeeder marks studentWithKrs as hadir idempotently
    $this->seed(\Database\Seeders\AdvisingAttendanceFromKrsSeeder::class);
    $attendance = \App\Models\AdvisingAttendance::where('academic_period_id', $period->id)
        ->where('student_id', $studentWithKrs->id)
        ->first();

    expect($attendance)->not->toBeNull()
        ->and($attendance->status)->toBe('hadir')
        ->and(\App\Models\AdvisingAttendance::where('student_id', $studentWithoutKrs->id)->exists())->toBeFalse()
        ->and(\App\Models\AdvisingAttendance::where('student_id', $studentNoAdvisor->id)->exists())->toBeFalse();

    $this->seed(\Database\Seeders\AdvisingAttendanceFromKrsSeeder::class);
    expect(\App\Models\AdvisingAttendance::where('academic_period_id', $period->id)->count())->toBe(1);
});

test('advisor can mark quick & bulk attendance, open live QR/PIN session for student check-in, and download attendance PDF', function () {
    $period = createActiveAcademicPeriod();
    $advisor = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen Absensi', 'is_active' => true]);
    $otherAdvisor = User::factory()->create(['role' => 'dosen', 'is_active' => true]);

    $student1 = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Mhs Absen 1', 'identifier' => 'D1A240301', 'entry_year' => 2024, 'is_active' => true]);
    $student2 = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Mhs Absen 2', 'identifier' => 'D1A240302', 'entry_year' => 2024, 'is_active' => true]);
    $otherStudent = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Mhs Lain', 'identifier' => 'D1A240303', 'entry_year' => 2024, 'is_active' => true]);

    AcademicAdvisor::create(['student_id' => $student1->id, 'advisor_id' => $advisor->id, 'assigned_at' => now()]);
    AcademicAdvisor::create(['student_id' => $student2->id, 'advisor_id' => $advisor->id, 'assigned_at' => now()]);
    AcademicAdvisor::create(['student_id' => $otherStudent->id, 'advisor_id' => $otherAdvisor->id, 'assigned_at' => now()]);

    // Unassigned advisor cannot mark student1
    $this->actingAs($otherAdvisor)
        ->postJson(route('perwalian.attendance.mark'), [
            'academic_period_id' => $period->id,
            'student_ids' => [$student1->id],
            'status' => 'hadir',
        ])
        ->assertForbidden();

    // Assigned advisor marks student1 hadir -> auto-syncs AdvisingSession
    $this->actingAs($advisor)
        ->postJson(route('perwalian.attendance.mark'), [
            'academic_period_id' => $period->id,
            'student_ids' => [$student1->id],
            'status' => 'hadir',
            'notes' => 'Hadir tepat waktu',
        ])
        ->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('updated', 1);

    expect(\App\Models\AdvisingAttendance::where('student_id', $student1->id)->value('status'))->toBe('hadir');
    expect(AdvisingSession::where('student_id', $student1->id)->where('academic_period_id', $period->id)->exists())->toBeTrue();

    // Advisor opens live QR/PIN session
    $openRes = $this->actingAs($advisor)
        ->postJson(route('perwalian.attendance.session.open'), [
            'academic_period_id' => $period->id,
            'duration_minutes' => 60,
            'default_notes' => 'Arahan KRS semester ganjil',
        ])
        ->assertOk()
        ->assertJsonPath('is_active', true);

    $pinCode = $openRes->json('pin_code');
    $statusUrl = $openRes->json('status_url');
    $closeUrl = $openRes->json('close_url');
    $scanUrl = $openRes->json('scan_url');

    // Other student (different advisor) is rejected when trying this PIN
    $this->actingAs($otherStudent)
        ->post(route('perwalian.attendance.check-in'), ['pin_code' => $pinCode])
        ->assertRedirect(route('perwalian.index'))
        ->assertSessionHas('error');

    // Student2 checks in using PIN -> marked hadir & auto-creates AdvisingSession
    $this->actingAs($student2)
        ->post(route('perwalian.attendance.check-in'), [
            'pin_code' => $pinCode,
            'student_notes' => 'Mohon arahan MK pilihan',
        ])
        ->assertRedirect(route('perwalian.index'))
        ->assertSessionHas('success');

    expect(\App\Models\AdvisingAttendance::where('student_id', $student2->id)->value('check_in_method'))->toBe('pin');
    expect(AdvisingSession::where('student_id', $student2->id)->where('academic_period_id', $period->id)->exists())->toBeTrue();

    // Live polling status returns checked-in attendees
    $this->actingAs($advisor)
        ->getJson($statusUrl)
        ->assertOk()
        ->assertJsonPath('is_active', true)
        ->assertJsonPath('checked_in_count', 2);

    // Close QR session -> subsequent scan is rejected
    $this->actingAs($advisor)
        ->postJson($closeUrl)
        ->assertOk()
        ->assertJsonPath('ok', true);

    $this->actingAs($student2)
        ->get($scanUrl)
        ->assertRedirect(route('perwalian.index'))
        ->assertSessionHas('error');

    // Advisor downloads Daftar Hadir PDF
    $this->actingAs($advisor)
        ->get(route('perwalian.attendance.pdf', ['period_id' => $period->id]))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});


test('student distribution map enforces role scoping, filters, and caches geocoded regions', function () {
    $dosen = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen PA Satu', 'is_active' => true]);
    $otherDosen = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen PA Dua', 'is_active' => true]);
    $kaprodi = User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);

    $adviseeSubang = User::factory()->create([
        'role' => 'mahasiswa',
        'name' => 'Mahasiswa Subang',
        'identifier' => 'D1A240010',
        'study_program' => 'Sistem Informasi',
        'entry_year' => 2024,
        'address' => 'Jl. R.A. Kartini No. 12, RT 002/RW 005, Pasirkareumbi, Kec. Subang, Kab. Subang, 41211',
        'is_active' => true,
    ]);

    $adviseePagaden = User::factory()->create([
        'role' => 'mahasiswa',
        'name' => 'Mahasiswa Pagaden',
        'identifier' => 'D1A230011',
        'study_program' => 'Sistem Informasi',
        'entry_year' => 2023,
        'address' => 'Dusun Krajan, Kec. Pagaden, Kab. Subang, 41252',
        'is_active' => true,
    ]);

    $otherStudentCustom = User::factory()->create([
        'role' => 'mahasiswa',
        'name' => 'Mahasiswa Luar Wilayah',
        'identifier' => 'D1A240012',
        'study_program' => 'Ilmu Komputer',
        'entry_year' => 2024,
        'address' => 'Jl. Raya Nusantara, Kec. Cikarang Selatan, Kab. ContohBaru, 17530',
        'is_active' => true,
    ]);

    $noAddressStudent = User::factory()->create([
        'role' => 'mahasiswa',
        'name' => 'Mahasiswa Tanpa Alamat',
        'identifier' => 'D1A240013',
        'study_program' => 'Sistem Informasi',
        'entry_year' => 2024,
        'address' => null,
        'is_active' => true,
    ]);

    AcademicAdvisor::create(['student_id' => $adviseeSubang->id, 'advisor_id' => $dosen->id, 'assigned_at' => now()]);
    AcademicAdvisor::create(['student_id' => $adviseePagaden->id, 'advisor_id' => $dosen->id, 'assigned_at' => now()]);
    AcademicAdvisor::create(['student_id' => $otherStudentCustom->id, 'advisor_id' => $otherDosen->id, 'assigned_at' => now()]);
    AcademicAdvisor::create(['student_id' => $noAddressStudent->id, 'advisor_id' => $otherDosen->id, 'assigned_at' => now()]);

    // Mahasiswa cannot access map or geocode
    $this->actingAs($adviseeSubang)->get(route('perwalian.map.index'))->assertForbidden();
    $this->actingAs($adviseeSubang)->post(route('perwalian.map.geocode'))->assertForbidden();

    // Dosen only sees their own advisees' regions and cannot trigger geocode
    $this->actingAs($dosen)
        ->get(route('perwalian.map.index'))
        ->assertOk()
        ->assertSee('Peta Sebaran Mahasiswa')
        ->assertSee('Kec. Subang, Kab. Subang')
        ->assertSee('Kec. Pagaden, Kab. Subang')
        ->assertDontSee('Kec. Cikarang Selatan, Kab. Contohbaru');

    $this->actingAs($dosen)->post(route('perwalian.map.geocode'))->assertForbidden();

    // Kaprodi sees all students and can filter by study_program & advisor_id
    $this->actingAs($kaprodi)
        ->get(route('perwalian.map.index'))
        ->assertOk()
        ->assertSee('Kec. Subang, Kab. Subang')
        ->assertSee('Mahasiswa Tanpa Alamat')
        ->assertSee('Perbarui Koordinat (1 Wilayah)');

    $this->actingAs($kaprodi)
        ->get(route('perwalian.map.index', ['entry_year' => '2024', 'advisor_id' => $dosen->id]))
        ->assertOk()
        ->assertSee('Kec. Subang, Kab. Subang')
        ->assertDontSee('Kec. Pagaden, Kab. Subang');

    // Geocode caches coordinates from Nominatim for unmapped region
    \Illuminate\Support\Facades\Http::fake([
        'nominatim.openstreetmap.org/*' => \Illuminate\Support\Facades\Http::response([
            ['lat' => '-6.321000', 'lon' => '107.145000'],
        ], 200),
    ]);

    $this->actingAs($kaprodi)
        ->postJson(route('perwalian.map.geocode'))
        ->assertOk()
        ->assertJsonPath('result.resolved', 1);

    expect(\App\Models\RegionCoordinate::where('region_key', 'kec. cikarang selatan, kab. contohbaru')->exists())->toBeTrue();

    // Now the newly geocoded region appears on Kaprodi's map
    $this->actingAs($kaprodi)
        ->get(route('perwalian.map.index'))
        ->assertOk()
        ->assertSee('Kec. Cikarang Selatan, Kab. Contohbaru')
        ->assertDontSee('Perbarui Koordinat');
});


test('perwalian analytics page enforces kaprodi/admin role and filters metrics accurately', function () {
    $period = createActiveAcademicPeriod();
    $dosen = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen PA Analitik', 'is_active' => true]);
    $kaprodi = User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $student1 = User::factory()->create([
        'role' => 'mahasiswa',
        'identifier' => 'D1A240100',
        'study_program' => 'Sistem Informasi',
        'entry_year' => 2024,
        'is_active' => true,
    ]);

    $student2 = User::factory()->create([
        'role' => 'mahasiswa',
        'identifier' => 'D1A230101',
        'study_program' => 'Ilmu Komputer',
        'entry_year' => 2023,
        'is_active' => true,
    ]);

    AcademicAdvisor::create(['student_id' => $student1->id, 'advisor_id' => $dosen->id, 'assigned_at' => now()]);
    AcademicAdvisor::create(['student_id' => $student2->id, 'advisor_id' => $kaprodi->id, 'assigned_at' => now()]);

    AdvisingSession::create([
        'academic_period_id' => $period->id,
        'student_id' => $student1->id,
        'advisor_id' => $dosen->id,
        'session_type' => AdvisingSession::TYPE_MANDATORY,
        'session_date' => now()->toDateString(),
        'study_plan' => 'Rencana studi semester ganjil',
        'status' => 'approved',
        'reviewed_at' => now(),
    ]);

    \App\Models\StudentAcademicSnapshot::create([
        'academic_period_id' => $period->id,
        'student_id' => $student1->id,
        'nim' => 'D1A240100',
        'krs_submitted' => true,
        'krs_course_count' => 6,
        'krs_total_sks' => 20,
        'ips' => 3.55,
        'ipk' => 3.60,
        'synced_at' => now(),
    ]);

    // Mahasiswa and Dosen are forbidden
    $this->actingAs($student1)->get(route('perwalian.analytics.index'))->assertForbidden();
    $this->actingAs($dosen)->get(route('perwalian.analytics.index'))->assertForbidden();

    // Kaprodi and Admin can view full analytics and filter
    $this->actingAs($kaprodi)
        ->get(route('perwalian.analytics.index'))
        ->assertOk()
        ->assertSee('Grafik &amp; Analitik Perwalian', false)
        ->assertSee('Status Perwalian Semester')
        ->assertSee('Status Pengisian KRS')
        ->assertSee('Rekap Kehadiran Perwalian')
        ->assertSee('Tren Perwalian, KRS &amp; Rata-rata IPK Lintas Semester', false)
        ->assertSee('Capaian Perwalian per Angkatan')
        ->assertSee('Beban &amp; Capaian per Dosen PA', false)
        ->assertSee('Sebaran Rentang IPK Mahasiswa')
        ->assertSee('Distribusi Beban SKS KRS')
        ->assertSee('Profil Indikator Risiko Early Warning System (EWS)');

    $this->actingAs($admin)
        ->get(route('perwalian.analytics.index', [
            'period_id' => $period->id,
            'study_program' => 'Sistem Informasi',
            'entry_year' => '2024',
            'advisor_id' => $dosen->id,
        ]))
        ->assertOk()
        ->assertSee('3.60');
});

test('mahasiswa assigned to dosen pa can open chat and message dosen pa without thesis', function () {
    $advisor = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $assignedStudent = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true]);
    $unassignedStudent = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true]);

    AcademicAdvisor::create([
        'student_id' => $assignedStudent->id,
        'advisor_id' => $advisor->id,
        'assigned_at' => now(),
    ]);

    $this->actingAs($assignedStudent)
        ->get(route('chat.show', $advisor))
        ->assertOk()
        ->assertSee($advisor->name)
        ->assertSee('Dosen PA (Perwalian)');

    $this->actingAs($assignedStudent)
        ->post(route('chat.store', $advisor), [
            'message' => 'Selamat pagi Pak, mohon arahan perwalian KRS.',
        ])
        ->assertRedirect(route('chat.show', $advisor->id));

    $this->actingAs($advisor)
        ->get(route('chat.show', $assignedStudent))
        ->assertOk()
        ->assertSee('Mahasiswa Perwalian (PA)')
        ->assertSee('Selamat pagi Pak, mohon arahan perwalian KRS.');

    $this->actingAs($advisor)
        ->post(route('chat.store', $assignedStudent), [
            'message' => 'Silakan ajukan KRS terlebih dahulu.',
        ])
        ->assertRedirect(route('chat.show', $assignedStudent->id));

    $this->actingAs($unassignedStudent)
        ->get(route('chat.show', $advisor))
        ->assertForbidden();
});

test('perwalian history supports live ajax search and filtering for dosen', function () {
    $period1 = AcademicPeriod::create([
        'code' => '20261',
        'name' => '2026/2027 Ganjil',
        'academic_year' => '2026/2027',
        'semester' => 'ganjil',
        'start_date' => '2026-09-01',
        'end_date' => '2027-01-31',
        'is_active' => true,
    ]);
    $period2 = AcademicPeriod::create([
        'code' => '20252',
        'name' => '2025/2026 Genap',
        'academic_year' => '2025/2026',
        'semester' => 'genap',
        'start_date' => '2026-02-01',
        'end_date' => '2026-06-30',
        'is_active' => false,
    ]);

    $advisor = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen PA Live', 'is_active' => true]);
    $student2024 = User::factory()->create([
        'role' => 'mahasiswa',
        'name' => 'Rina Angkatan 24',
        'identifier' => 'D1A240901',
        'entry_year' => 2024,
        'is_active' => true,
    ]);
    $student2023 = User::factory()->create([
        'role' => 'mahasiswa',
        'name' => 'Budi Angkatan 23',
        'identifier' => 'D1A230902',
        'entry_year' => 2023,
        'is_active' => true,
    ]);

    AdvisingSession::create([
        'academic_period_id' => $period1->id,
        'student_id' => $student2024->id,
        'advisor_id' => $advisor->id,
        'session_date' => '2026-09-10',
        'session_type' => 'krs',
        'study_plan' => 'Rencana studi semester 5',
        'advisor_notes' => 'Fokus praktikum basis data',
        'status' => 'approved',
    ]);
    AdvisingSession::create([
        'academic_period_id' => $period2->id,
        'student_id' => $student2023->id,
        'advisor_id' => $advisor->id,
        'session_date' => '2026-03-05',
        'session_type' => 'krs',
        'study_plan' => 'Rencana studi semester 6',
        'advisor_notes' => 'Persiapan proposal skripsi',
        'status' => 'approved',
    ]);

    // Normal page render loads live Alpine bindings without manual Filter button, Detail, Export Excel, Cetak PDF, or Kartu PDF for dosen
    $this->actingAs($advisor)
        ->get(route('perwalian.history.index'))
        ->assertOk()
        ->assertSee('fetchHistory(url)', false)
        ->assertDontSee('Detail Riwayat Perwalian')
        ->assertDontSee('Kartu PDF')
        ->assertDontSee('Export Excel')
        ->assertDontSee('Cetak PDF')
        ->assertSee('Rina Angkatan 24')
        ->assertSee('Budi Angkatan 23');

    // AJAX search by name / notes
    $searchResp = $this->actingAs($advisor)
        ->getJson(route('perwalian.history.index', ['search' => 'basis data']), [
            'X-Requested-With' => 'XMLHttpRequest',
        ]);
    $searchResp->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('stats.total_sessions', 2);
    expect($searchResp->json('html'))->toContain('Rina Angkatan 24')
        ->not->toContain('Kartu PDF')
        ->not->toContain('openDetail(')
        ->not->toContain('Budi Angkatan 23');

    // AJAX filter by period_id
    $periodResp = $this->actingAs($advisor)
        ->getJson(route('perwalian.history.index', ['period_id' => $period2->id]), [
            'X-Requested-With' => 'XMLHttpRequest',
        ]);
    $periodResp->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('period_filtered', true)
        ->assertJsonPath('stats.total_sessions', 1);
    expect($periodResp->json('html'))->toContain('Budi Angkatan 23')
        ->not->toContain('Rina Angkatan 24');

    // AJAX filter by entry_year
    $yearResp = $this->actingAs($advisor)
        ->getJson(route('perwalian.history.index', ['entry_year' => 2024]), [
            'X-Requested-With' => 'XMLHttpRequest',
        ]);
    $yearResp->assertOk()->assertJsonPath('total', 1);
    expect($yearResp->json('html'))->toContain('Rina Angkatan 24')
        ->not->toContain('Budi Angkatan 23');
});

test('mahasiswa sidebar shows Perwalian with active advising & attendance page while Riwayat Perwalian lives in Riwayat Akademik & KRS', function () {
    $activePeriod = AcademicPeriod::create([
        'code' => '20261',
        'name' => '2026/2027 Ganjil',
        'academic_year' => '2026/2027',
        'semester' => 'ganjil',
        'start_date' => '2026-09-01',
        'end_date' => '2027-01-31',
        'advising_start_date' => now()->subDay()->toDateString(),
        'advising_end_date' => now()->addDays(5)->toDateString(),
        'is_active' => true,
    ]);
    $pastPeriod = AcademicPeriod::create([
        'code' => '20252',
        'name' => '2025/2026 Genap',
        'academic_year' => '2025/2026',
        'semester' => 'genap',
        'start_date' => '2026-02-01',
        'end_date' => '2026-06-30',
        'is_active' => false,
    ]);

    $advisor = User::factory()->create(['role' => 'dosen', 'name' => 'Dr. PA Aktif', 'identifier' => '0411223344', 'is_active' => true]);
    $student = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Siti Mahasiswa', 'identifier' => 'D1A240888', 'is_active' => true]);

    AcademicAdvisor::create([
        'student_id' => $student->id,
        'advisor_id' => $advisor->id,
        'assigned_at' => now(),
    ]);

    \App\Models\AdvisingSchedule::create([
        'academic_period_id' => $activePeriod->id,
        'advisor_id' => $advisor->id,
        'schedule_date' => now()->addDay()->toDateString(),
        'start_time' => '10:00',
        'end_time' => '11:30',
        'class_type' => 'regular',
        'delivery_mode' => 'offline',
        'location_or_link' => 'Ruang Fasilkom 201',
    ]);

    AdvisingSession::create([
        'academic_period_id' => $pastPeriod->id,
        'student_id' => $student->id,
        'advisor_id' => $advisor->id,
        'session_type' => AdvisingSession::TYPE_MANDATORY,
        'session_date' => '2026-02-15',
        'study_plan' => 'Rencana studi semester lalu arsip.',
        'advisor_notes' => 'Catatan PA semester lalu arsip.',
        'status' => 'approved',
        'reviewed_at' => now(),
    ]);

    $attendanceSession = \App\Models\AdvisingAttendanceSession::create([
        'academic_period_id' => $activePeriod->id,
        'advisor_id' => $advisor->id,
        'token' => 'tok-test-active-123456',
        'pin_code' => '654321',
        'expires_at' => now()->addMinutes(30),
    ]);

    // Mahasiswa sees "Perwalian" in sidebar and active advising + attendance + schedule page
    $studentPage = $this->actingAs($student)->get(route('perwalian.history.index'));
    $studentPage->assertOk()
        ->assertSee('<span class="sidebar-text">Perwalian</span>', false)
        ->assertDontSee('<span class="sidebar-text">Riwayat Perwalian</span>', false)
        ->assertSee('Perwalian Semester Aktif')
        ->assertSee('Dr. PA Aktif')
        ->assertSee('Absensi Perwalian')
        ->assertSee('Ruang Fasilkom 201')
        ->assertSee('Sesi Absensi Sedang Dibuka oleh Dosen PA');

    // Dosen still sees "Riwayat Perwalian" in sidebar
    $this->actingAs($advisor)
        ->get(route('perwalian.history.index'))
        ->assertOk()
        ->assertSee('<span class="sidebar-text">Riwayat Perwalian</span>', false);

    // Student PIN check-in with return_to=perwalian redirects back to perwalian.history.index and shows Hadir
    $this->actingAs($student)
        ->post(route('perwalian.attendance.check-in'), [
            'pin_code' => $attendanceSession->pin_code,
            'return_to' => 'perwalian',
        ])
        ->assertRedirect(route('perwalian.history.index'))
        ->assertSessionHas('success');

    $this->actingAs($student)
        ->get(route('perwalian.history.index'))
        ->assertOk()
        ->assertSee('PIN 6 Digit')
        ->assertSee('Hadir');

    // Student's Riwayat Akademik & KRS now contains Riwayat Perwalian archive across semesters
    $this->actingAs($student)
        ->get(route('perwalian.academic-history'))
        ->assertOk()
        ->assertSee('id="riwayat-perwalian"', false)
        ->assertSee('Riwayat Perwalian')
        ->assertSee('Rencana studi semester lalu arsip.')
        ->assertSee('Catatan PA semester lalu arsip.');

    // Live AJAX search & period filter on academic-history
    $searchResp = $this->actingAs($student)
        ->getJson(route('perwalian.academic-history', ['search' => 'arsip']), [
            'X-Requested-With' => 'XMLHttpRequest',
        ]);
    $searchResp->assertOk()
        ->assertJsonPath('total', 1);
    expect($searchResp->json('html'))->toContain('Rencana studi semester lalu arsip.');

    $periodResp = $this->actingAs($student)
        ->getJson(route('perwalian.academic-history', ['period_id' => $activePeriod->id, 'search' => 'arsip']), [
            'X-Requested-With' => 'XMLHttpRequest',
        ]);
    $periodResp->assertOk()
        ->assertJsonPath('total', 0);
});

test('per-semester krs history modal merges khs grades with krs courses and shows nilai column', function () {
    $period = createActiveAcademicPeriod();
    $advisor = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen PA Nilai', 'is_active' => true]);
    $student = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Mhs Nilai', 'identifier' => 'D1A240777', 'is_active' => true]);

    AcademicAdvisor::create([
        'student_id' => $student->id,
        'advisor_id' => $advisor->id,
        'assigned_at' => now(),
    ]);

    \App\Models\StudentAcademicSnapshot::create([
        'academic_period_id' => $period->id,
        'student_id' => $student->id,
        'nim' => 'D1A240777',
        'krs_submitted' => true,
        'krs_course_count' => 3,
        'krs_total_sks' => 9,
        'ips' => 3.00,
        'ipk' => 3.20,
        'krs_courses' => [
            ['kode' => 'SI101', 'nama' => 'Algoritma', 'kelas' => '1A', 'sks' => 3],
            ['kode' => 'SI102', 'nama' => 'Basis Data', 'kelas' => '1A', 'sks' => 3],
            ['kode' => 'SI103', 'nama' => 'Jaringan Komputer', 'kelas' => '1A', 'sks' => 3],
        ],
        'khs_courses' => [
            ['kode' => 'SI101', 'nama' => 'Algoritma', 'sks' => 3, 'nilai_huruf' => 'A', 'nilai_indeks' => 4.0],
            ['kode' => 'SI102', 'nama' => 'Basis Data', 'sks' => 3, 'nilai_huruf' => 'D', 'nilai_indeks' => 1.0],
        ],
        'synced_at' => now(),
    ]);

    $this->actingAs($advisor)
        ->get(route('perwalian.students.index'))
        ->assertOk()
        ->assertSee('Riwayat KRS per Semester (Neo Feeder)')
        ->assertSee('>Nilai</th>', false);

    $resp = $this->actingAs($advisor)
        ->getJson(route('perwalian.students.krs-history', $student))
        ->assertOk();

    $courses = collect($resp->json('history.0.courses'))->keyBy('kode');
    expect($courses->get('SI101')['kelas'])->toBe('1A');
    expect($courses->get('SI101')['nilai_huruf'])->toBe('A');
    expect($courses->get('SI101')['is_failed'])->toBeFalse();

    expect($courses->get('SI102')['nilai_huruf'])->toBe('D');
    expect($courses->get('SI102')['is_failed'])->toBeTrue();

    expect($courses->get('SI103')['kelas'])->toBe('1A');
    expect($courses->get('SI103')['nilai_huruf'])->toBeNull();
    expect($courses->get('SI103')['is_failed'])->toBeFalse();
});

test('pre-feeder period falls back to previous IPK and max SKS, suppresses false EWS no-krs warning, and supports optional SIAKAD KRS proof upload', function () {
    \Illuminate\Support\Facades\Storage::fake('public');

    $prevPeriod = AcademicPeriod::create([
        'code' => '20261',
        'name' => '2026/2027 Ganjil',
        'academic_year' => '2026/2027',
        'semester' => 'ganjil',
        'start_date' => '2026-09-01',
        'end_date' => '2027-01-31',
        'is_active' => false,
    ]);

    $activePeriod = AcademicPeriod::create([
        'code' => '20262',
        'name' => '2026/2027 Genap',
        'academic_year' => '2026/2027',
        'semester' => 'genap',
        'start_date' => '2027-02-01',
        'end_date' => '2027-06-30',
        'advising_start_date' => now()->subDay()->toDateString(),
        'advising_end_date' => now()->addDays(5)->toDateString(),
        'is_active' => true,
    ]);

    $advisor = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen PA Awal Semester', 'is_active' => true]);
    $student = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Mhs Awal Semester', 'identifier' => 'D1A240555', 'entry_year' => 2024, 'is_active' => true]);

    AcademicAdvisor::create([
        'student_id' => $student->id,
        'advisor_id' => $advisor->id,
        'assigned_at' => now(),
    ]);

    \App\Models\StudentAcademicSnapshot::create([
        'academic_period_id' => $prevPeriod->id,
        'student_id' => $student->id,
        'nim' => 'D1A240555',
        'krs_submitted' => true,
        'krs_course_count' => 7,
        'krs_total_sks' => 21,
        'ips' => 3.45,
        'ipk' => 3.52,
        'synced_at' => now(),
    ]);

    // 1. EWS must NOT flag no_krs when active period has zero feeder KRS rows
    $ews = app(\App\Services\PerwalianEarlyWarningService::class)->analyze([$student->id], $activePeriod->id);
    expect($ews['summary']['no_krs_count'])->toBe(0);

    // 2. Advisor view shows previous IPK fallback, recommended max SKS, and pre-feeder notice (not "KRS: Belum Ada Data")
    $this->actingAs($advisor)
        ->get(route('perwalian.students.index', ['period_id' => $activePeriod->id]))
        ->assertOk()
        ->assertSee('Maks. 24 SKS')
        ->assertSee('Feeder belum sinkron')
        ->assertSee('IPK 3.52')
        ->assertDontSee('KRS: Belum Ada Data');

    // 3. Student submits advising with optional SIAKAD KRS proof PDF
    $proof = \Illuminate\Http\UploadedFile::fake()->create('krs-siakad.pdf', 120, 'application/pdf');
    $this->actingAs($student)
        ->post(route('perwalian.sessions.store'), [
            'academic_period_id' => $activePeriod->id,
            'session_type' => AdvisingSession::TYPE_MANDATORY,
            'session_date' => now()->toDateString(),
            'ips_previous' => 3.45,
            'ipk_current' => 3.52,
            'sks_planned' => 22,
            'study_plan' => 'Rencana mengambil 22 SKS sesuai draft SIAKAD.',
            'return_to' => 'perwalian',
            'krs_proof' => $proof,
        ])
        ->assertRedirect(route('perwalian.history.index'))
        ->assertSessionHas('success');

    $session = AdvisingSession::where('student_id', $student->id)
        ->where('academic_period_id', $activePeriod->id)
        ->first();
    expect($session)->not->toBeNull();
    expect($session->krs_proof_path)->not->toBeNull();
    \Illuminate\Support\Facades\Storage::disk('public')->assertExists($session->krs_proof_path);

    // 4. Advisor now sees Rencana 22 SKS + Bukti KRS link, student sees Lihat Bukti KRS SIAKAD
    $this->actingAs($advisor)
        ->get(route('perwalian.students.index', ['period_id' => $activePeriod->id]))
        ->assertOk()
        ->assertSee('Rencana 22 SKS')
        ->assertSee('Menunggu Feeder')
        ->assertSee('Bukti KRS');

    $this->actingAs($student)
        ->get(route('perwalian.history.index'))
        ->assertOk()
        ->assertSee('Lihat Bukti KRS SIAKAD');

    $this->actingAs($student)
        ->get(route('perwalian.academic-history'))
        ->assertOk()
        ->assertSee('Lihat Bukti KRS SIAKAD');
});

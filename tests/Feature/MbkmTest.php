<?php

use App\Models\AcademicPeriod;
use App\Models\MbkmCourseConversion;
use App\Models\MbkmLogbook;
use App\Models\MbkmRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('mbkm phase 1 end-to-end workflow covers registration, approval, logbook, evaluation, conversion, and pdf', function () {
    Storage::fake('local');

    $period = AcademicPeriod::create([
        'code' => '20261',
        'name' => '2026/2027 Ganjil',
        'academic_year' => '2026/2027',
        'semester' => 'ganjil',
        'start_date' => '2026-09-01',
        'end_date' => '2027-01-31',
        'is_active' => true,
    ]);

    $kaprodi = User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);
    $dosen = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen DPL', 'is_active' => true]);
    $otherDosen = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen Lain', 'is_active' => true]);
    $mitra = User::factory()->create(['role' => 'mitra', 'name' => 'Mentor PT Subang Tech', 'is_active' => true]);
    $student = User::factory()->create(['role' => 'mahasiswa', 'identifier' => 'D1A230001', 'is_active' => true]);
    $otherStudent = User::factory()->create(['role' => 'mahasiswa', 'identifier' => 'D1A230002', 'is_active' => true]);

    // Dedicated Pendaftaran MBKM page is accessible for mahasiswa and forbidden for dosen/kaprodi
    $this->actingAs($student)->get(route('mbkm.create'))->assertOk()->assertSee('Pendaftaran MBKM');
    $this->actingAs($dosen)->get(route('mbkm.create'))->assertForbidden();
    $this->actingAs($kaprodi)->get(route('mbkm.create'))->assertForbidden();

    // 1. Student registers for Magang / Praktik Kerja
    $this->actingAs($student)
        ->post(route('mbkm.registrations.store'), [
            'academic_period_id' => $period->id,
            'program_type' => 'magang',
            'activity_title' => 'Backend Developer Intern',
            'partner_name' => 'PT Subang Tech',
            'partner_location' => 'Kab. Subang',
            'partner_mentor_name' => 'Budi Santoso',
            'start_date' => '2026-09-01',
            'end_date' => '2026-12-31',
            'loa_file' => UploadedFile::fake()->create('loa.pdf', 100, 'application/pdf'),
            'cv_file' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
            'commitment_letter_file' => UploadedFile::fake()->create('kesanggupan.pdf', 100, 'application/pdf'),
            'proposal_file' => UploadedFile::fake()->create('proposal.pdf', 150, 'application/pdf'),
        ])
        ->assertRedirect();

    $reg = MbkmRegistration::where('student_id', $student->id)->first();
    expect($reg)->not->toBeNull()
        ->and($reg->status)->toBe(MbkmRegistration::STATUS_PENDING)
        ->and($reg->loa_path)->not->toBeNull()
        ->and($reg->cv_path)->not->toBeNull()
        ->and($reg->commitment_letter_path)->not->toBeNull()
        ->and($reg->proposal_path)->not->toBeNull();

    $this->actingAs($student)
        ->get(route('mbkm.registrations.show', $reg))
        ->assertOk()
        ->assertSee('Unduh CV')
        ->assertSee('Unduh Surat Kesanggupan')
        ->assertSee('Unduh Proposal Rencana');

    // Other student and unassigned dosen cannot view it
    $this->actingAs($otherStudent)->get(route('mbkm.registrations.show', $reg))->assertForbidden();
    $this->actingAs($otherDosen)->get(route('mbkm.registrations.show', $reg))->assertForbidden();

    // 2. Kaprodi approves and assigns DPL & Mitra
    $this->actingAs($kaprodi)
        ->post(route('mbkm.registrations.review', $reg), [
            'status' => MbkmRegistration::STATUS_APPROVED,
            'supervisor_id' => $dosen->id,
            'mitra_user_id' => $mitra->id,
            'review_notes' => 'Disetujui untuk pelaksanaan KP semester ganjil.',
        ])
        ->assertRedirect(route('mbkm.registrations.show', $reg));

    $reg->refresh();
    expect($reg->status)->toBe(MbkmRegistration::STATUS_APPROVED)
        ->and((int) $reg->supervisor_id)->toBe($dosen->id)
        ->and((int) $reg->mitra_user_id)->toBe($mitra->id);

    // 3. Student submits logbook & assigned Mitra approves it
    $this->actingAs($student)
        ->post(route('mbkm.logbooks.store', $reg), [
            'log_date' => '2026-09-07',
            'week_number' => 1,
            'hours' => 8,
            'activity_summary' => 'Setup database dan API autentikasi sistem ERP.',
        ])
        ->assertRedirect(route('mbkm.registrations.show', $reg));

    $logbook = MbkmLogbook::where('mbkm_registration_id', $reg->id)->first();
    expect($logbook)->not->toBeNull();

    $this->actingAs($mitra)
        ->post(route('mbkm.logbooks.review', $logbook), [
            'status' => MbkmLogbook::STATUS_APPROVED,
            'reviewer_notes' => 'Pekerjaan rapi dan sesuai target.',
        ])
        ->assertRedirect(route('mbkm.registrations.show', $reg));

    $logbook->refresh();
    expect($logbook->supervisor2_status)->toBe(MbkmLogbook::STATUS_APPROVED)
        ->and($logbook->status)->toBe(MbkmLogbook::STATUS_PENDING);

    $this->actingAs($dosen)
        ->post(route('mbkm.logbooks.review', $logbook), [
            'status' => MbkmLogbook::STATUS_APPROVED,
            'reviewer_notes' => 'Disetujui Pembimbing 1.',
        ])
        ->assertRedirect(route('mbkm.registrations.show', $reg));

    $logbook->refresh();
    expect($logbook->supervisor1_status)->toBe(MbkmLogbook::STATUS_APPROVED)
        ->and($logbook->status)->toBe(MbkmLogbook::STATUS_APPROVED);

    // 4. Student uploads final report; Mitra + Dosen submit scores
    $this->actingAs($student)
        ->post(route('mbkm.registrations.final-submission', $reg), [
            'final_report_file' => UploadedFile::fake()->create('laporan.pdf', 200, 'application/pdf'),
        ])
        ->assertRedirect(route('mbkm.registrations.show', $reg));

    $this->actingAs($mitra)
        ->post(route('mbkm.registrations.evaluate', $reg), ['mitra_score' => 90])
        ->assertRedirect(route('mbkm.registrations.show', $reg));

    $this->actingAs($dosen)
        ->post(route('mbkm.registrations.evaluate', $reg), ['supervisor_score' => 86])
        ->assertRedirect(route('mbkm.registrations.show', $reg));

    $reg->refresh();
    expect((float) $reg->final_score)->toBe(88.0)
        ->and($reg->final_grade)->toBe('A');

    // 5. Kaprodi adds SKS conversion & marks completed, then downloads PDF
    $this->actingAs($kaprodi)
        ->post(route('mbkm.conversions.store', $reg), [
            'course_code' => 'SI401',
            'course_name' => 'Kerja Praktik / Magang Industri',
            'sks' => 4,
        ])
        ->assertRedirect(route('mbkm.registrations.show', $reg));

    $conv = MbkmCourseConversion::where('mbkm_registration_id', $reg->id)->first();
    expect($conv)->not->toBeNull()
        ->and($conv->grade_letter)->toBe('A');

    $this->actingAs($student)
        ->get(route('mbkm.registrations.conversion-pdf', $reg))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});


test('mbkm phase 2 supports partner directory crud, analytics charts, and excel/pdf exports for kaprodi/admin', function () {
    $kaprodi = User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);
    $dosen = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $student = User::factory()->create(['role' => 'mahasiswa', 'identifier' => 'D1A230099', 'entry_year' => 2023, 'is_active' => true]);

    // Student & Dosen are forbidden from Phase 2 manager routes
    $this->actingAs($student)->get(route('mbkm.partners.index'))->assertForbidden();
    $this->actingAs($dosen)->get(route('mbkm.analytics.index'))->assertForbidden();
    $this->actingAs($student)->get(route('mbkm.export.excel'))->assertForbidden();
    $this->actingAs($student)->get(route('mbkm.export.pdf'))->assertForbidden();

    // Kaprodi creates, updates, and sees partner
    $this->actingAs($kaprodi)
        ->post(route('mbkm.partners.store'), [
            'name' => 'PT Nusantara Digital',
            'category' => 'Perusahaan/Industri',
            'city' => 'Kab. Subang',
            'contact_person' => 'Andi Wijaya',
            'mou_number' => 'MOU/001/2026',
            'mou_start_date' => now()->subMonth()->toDateString(),
            'mou_end_date' => now()->addYear()->toDateString(),
            'is_active' => true,
        ])
        ->assertRedirect(route('mbkm.partners.index'));

    $partner = \App\Models\MbkmPartner::where('name', 'PT Nusantara Digital')->first();
    expect($partner)->not->toBeNull()
        ->and($partner->mou_status_badge['label'])->toBe('Aktif');

    // Student registers linking to partner
    $this->actingAs($student)
        ->post(route('mbkm.registrations.store'), [
            'mbkm_partner_id' => $partner->id,
            'program_type' => 'magang',
            'activity_title' => 'Cloud Engineer Intern',
            'partner_name' => $partner->name,
            'partner_location' => $partner->city,
            'start_date' => '2026-09-01',
            'end_date' => '2026-12-31',
        ])
        ->assertRedirect();

    $this->actingAs($kaprodi)
        ->get(route('mbkm.partners.index'))
        ->assertOk()
        ->assertSee('PT Nusantara Digital')
        ->assertSee('MOU/001/2026');

    $this->actingAs($kaprodi)
        ->get(route('mbkm.analytics.index'))
        ->assertOk()
        ->assertSee('Grafik Analitik MBKM &amp; Praktik Kerja', false)
        ->assertSee('Sebaran 8 Bentuk Kegiatan Pembelajaran (BKP)')
        ->assertSee('Top 10 Mitra / Instansi Penempatan');

    $this->actingAs($kaprodi)->get(route('mbkm.export.excel'))->assertOk();
    $this->actingAs($kaprodi)->get(route('mbkm.export.pdf'))->assertOk()->assertHeader('content-type', 'application/pdf');

    // Update & delete partner
    $this->actingAs($kaprodi)
        ->put(route('mbkm.partners.update', $partner), [
            'name' => 'PT Nusantara Digital Tbk',
            'category' => 'Perusahaan/Industri',
            'city' => 'Bandung',
            'is_active' => true,
        ])
        ->assertRedirect(route('mbkm.partners.index'));

    expect($partner->fresh()->name)->toBe('PT Nusantara Digital Tbk');

    $this->actingAs($kaprodi)
        ->delete(route('mbkm.partners.destroy', $partner))
        ->assertRedirect(route('mbkm.partners.index'));

    expect(\App\Models\MbkmPartner::find($partner->id))->toBeNull();
});


test('kaprodi can download mbkm import template and import google form excel/csv idempotently', function () {
    $period = AcademicPeriod::create([
        'code' => '20261',
        'name' => '2026/2027 Ganjil',
        'academic_year' => '2026/2027',
        'semester' => 'ganjil',
        'start_date' => '2026-09-01',
        'end_date' => '2027-01-31',
        'is_active' => true,
    ]);

    $kaprodi = User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);
    $dosen = User::factory()->create(['role' => 'dosen', 'name' => 'Bagus Ali Akbar', 'is_active' => true]);
    $student = User::factory()->create(['role' => 'mahasiswa', 'identifier' => 'D1A230500', 'is_active' => true]);

    $this->actingAs($student)->get(route('mbkm.import.template'))->assertForbidden();
    $this->actingAs($kaprodi)->get(route('mbkm.import.template'))->assertOk();

    $csv = implode("\n", [
        'npm,program_bkp,judul_kegiatan,nama_mitra,lokasi_mitra,pembimbing_lapangan,kontak_pembimbing_lapangan,tanggal_mulai,tanggal_selesai,dosen_pembimbing,status,link_berkas',
        'D1A230500,Magang / Praktik Kerja,UI/UX Designer Intern,PT Digital Subang,Subang,Rina,0812345,2026-09-01,2026-12-31,Bagus Ali Akbar,approved,https://drive.google.com/drive/folders/abc',
    ]);

    $file = UploadedFile::fake()->createWithContent('gform.csv', $csv);

    $this->actingAs($kaprodi)
        ->post(route('mbkm.import.store'), [
            'academic_period_id' => $period->id,
            'default_status' => MbkmRegistration::STATUS_APPROVED,
            'file' => $file,
        ])
        ->assertRedirect(route('mbkm.index'))
        ->assertSessionHas('success');

    $reg = MbkmRegistration::where('student_id', $student->id)->first();
    expect($reg)->not->toBeNull()
        ->and($reg->program_type)->toBe('magang')
        ->and((int) $reg->supervisor_id)->toBe($dosen->id)
        ->and($reg->status)->toBe(MbkmRegistration::STATUS_APPROVED)
        ->and($reg->external_docs_url)->toBe('https://drive.google.com/drive/folders/abc');

    $this->actingAs($kaprodi)
        ->get(route('mbkm.registrations.show', $reg))
        ->assertOk()
        ->assertSee('Buka Berkas Google Drive');

    // Re-importing same CSV skips duplicate
    $file2 = UploadedFile::fake()->createWithContent('gform.csv', $csv);
    $this->actingAs($kaprodi)
        ->post(route('mbkm.import.store'), [
            'academic_period_id' => $period->id,
            'default_status' => MbkmRegistration::STATUS_APPROVED,
            'file' => $file2,
        ])
        ->assertRedirect(route('mbkm.index'));

    expect(MbkmRegistration::where('student_id', $student->id)->count())->toBe(1);
});

test('kaprodi can assign pembimbing 1 (dosen) and pembimbing 2 (dosen or mitra) with logbook review, scoring, and import', function () {
    $period = AcademicPeriod::create([
        'code' => '20261',
        'name' => '2026/2027 Ganjil',
        'academic_year' => '2026/2027',
        'semester' => 'ganjil',
        'start_date' => '2026-09-01',
        'end_date' => '2027-01-31',
        'is_active' => true,
    ]);

    $kaprodi = User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);
    $dosen1 = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen Pembimbing 1', 'is_active' => true]);
    $dosen2 = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen Pembimbing 2', 'is_active' => true]);
    $mitra2 = User::factory()->create(['role' => 'mitra', 'name' => 'Mitra Pembimbing 2', 'is_active' => true]);
    $student = User::factory()->create(['role' => 'mahasiswa', 'identifier' => 'D1A230600', 'is_active' => true]);
    $studentImport = User::factory()->create(['role' => 'mahasiswa', 'identifier' => 'D1A230601', 'is_active' => true]);

    $registration = MbkmRegistration::create([
        'academic_period_id' => $period->id,
        'student_id' => $student->id,
        'program_type' => 'magang',
        'partner_name' => 'PT Maju Bersama',
        'activity_title' => 'Backend Developer Intern',
        'start_date' => '2026-09-01',
        'end_date' => '2026-12-31',
        'status' => MbkmRegistration::STATUS_PENDING,
    ]);

    // 1. Kaprodi assigns Pembimbing 1 (dosen) and Pembimbing 2 (dosen)
    $this->actingAs($kaprodi)
        ->post(route('mbkm.registrations.review', $registration), [
            'status' => MbkmRegistration::STATUS_APPROVED,
            'supervisor_id' => $dosen1->id,
            'supervisor2_id' => $dosen2->id,
            'review_notes' => 'Disetujui dengan 2 dosen pembimbing.',
        ])
        ->assertRedirect(route('mbkm.registrations.show', $registration));

    $registration->refresh();
    expect((int) $registration->supervisor_id)->toBe($dosen1->id)
        ->and((int) $registration->supervisor2_id)->toBe($dosen2->id)
        ->and($registration->mitra_user_id)->toBeNull();

    // Student adds a logbook
    $this->actingAs($student)
        ->post(route('mbkm.logbooks.store', $registration), [
            'log_date' => '2026-09-10',
            'hours' => 6,
            'activity_summary' => 'Membangun API autentikasi.',
        ])
        ->assertRedirect(route('mbkm.registrations.show', $registration));

    $logbook = \App\Models\MbkmLogbook::where('mbkm_registration_id', $registration->id)->firstOrFail();

    // Pembimbing 2 (dosen) can view registration, review logbook, and submit Nilai Pembimbing 2 (mitra_score)
    $this->actingAs($dosen2)
        ->get(route('mbkm.index'))
        ->assertOk()
        ->assertSee('Backend Developer Intern');

    $this->actingAs($dosen2)
        ->get(route('mbkm.registrations.show', $registration))
        ->assertOk()
        ->assertSee('Nilai Pembimbing 2');

    $this->actingAs($dosen2)
        ->post(route('mbkm.logbooks.review', $logbook), [
            'status' => 'approved',
            'reviewer_notes' => 'Bagus, lanjutkan.',
        ])
        ->assertRedirect(route('mbkm.registrations.show', $registration));

    $this->actingAs($dosen1)
        ->post(route('mbkm.registrations.evaluate', $registration), [
            'supervisor_score' => 90,
        ])
        ->assertRedirect(route('mbkm.registrations.show', $registration));

    $this->actingAs($dosen2)
        ->post(route('mbkm.registrations.evaluate', $registration), [
            'mitra_score' => 80,
        ])
        ->assertRedirect(route('mbkm.registrations.show', $registration));

    $registration->refresh();
    expect($registration->supervisor_score)->toBe(90.0)
        ->and($registration->mitra_score)->toBe(80.0)
        ->and($registration->final_score)->toBe(85.0)
        ->and($registration->final_grade)->toBe('A');

    // 2. Kaprodi reassigns Pembimbing 2 to a Mitra user
    $this->actingAs($kaprodi)
        ->post(route('mbkm.registrations.review', $registration), [
            'status' => MbkmRegistration::STATUS_APPROVED,
            'supervisor_id' => $dosen1->id,
            'supervisor2_id' => $mitra2->id,
        ])
        ->assertRedirect(route('mbkm.registrations.show', $registration));

    $registration->refresh();
    expect((int) $registration->supervisor2_id)->toBe($mitra2->id)
        ->and((int) $registration->mitra_user_id)->toBe($mitra2->id);

    $this->actingAs($mitra2)
        ->post(route('mbkm.registrations.evaluate', $registration), [
            'mitra_score' => 88,
        ])
        ->assertRedirect(route('mbkm.registrations.show', $registration));

    expect($registration->fresh()->mitra_score)->toBe(88.0);

    // 3. Import CSV using pembimbing_1 and pembimbing_2 columns
    $csv = implode("\n", [
        'npm,program_bkp,judul_kegiatan,nama_mitra,lokasi_mitra,pembimbing_lapangan,kontak_pembimbing_lapangan,tanggal_mulai,tanggal_selesai,pembimbing_1,pembimbing_2,status,link_berkas',
        'D1A230601,Magang / Praktik Kerja,Data Analyst Intern,PT Data Subang,Subang,Andi,08123456,2026-09-01,2026-12-31,Dosen Pembimbing 1,Dosen Pembimbing 2,approved,',
    ]);
    $file = UploadedFile::fake()->createWithContent('pembimbing2.csv', $csv);

    $this->actingAs($kaprodi)
        ->post(route('mbkm.import.store'), [
            'academic_period_id' => $period->id,
            'default_status' => MbkmRegistration::STATUS_APPROVED,
            'file' => $file,
        ])
        ->assertRedirect(route('mbkm.index'));

    $importedReg = MbkmRegistration::where('student_id', $studentImport->id)->first();
    expect($importedReg)->not->toBeNull()
        ->and((int) $importedReg->supervisor_id)->toBe($dosen1->id)
        ->and((int) $importedReg->supervisor2_id)->toBe($dosen2->id);
});

test('mbkm dashboard renders distinct role-specific layouts for mahasiswa, dosen, mitra, and kaprodi', function () {
    $period = AcademicPeriod::create([
        'code' => '20261',
        'name' => '2026/2027 Ganjil',
        'academic_year' => '2026/2027',
        'semester' => 'ganjil',
        'start_date' => '2026-09-01',
        'end_date' => '2027-01-31',
        'is_active' => true,
    ]);

    $kaprodi = User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);
    $dosen = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen Pengampu', 'is_active' => true]);
    $mitra = User::factory()->create(['role' => 'mitra', 'name' => 'PT Mitra Utama', 'is_active' => true]);
    $student = User::factory()->create(['role' => 'mahasiswa', 'identifier' => 'D1A230700', 'is_active' => true]);

    $reg = MbkmRegistration::create([
        'academic_period_id' => $period->id,
        'student_id' => $student->id,
        'supervisor_id' => $dosen->id,
        'supervisor2_id' => $mitra->id,
        'mitra_user_id' => $mitra->id,
        'program_type' => 'magang',
        'partner_name' => 'PT Mitra Utama',
        'activity_title' => 'Cloud Engineer Intern',
        'start_date' => '2026-09-01',
        'end_date' => '2026-12-31',
        'status' => MbkmRegistration::STATUS_APPROVED,
    ]);

    MbkmLogbook::create([
        'mbkm_registration_id' => $reg->id,
        'student_id' => $student->id,
        'log_date' => '2026-09-12',
        'hours' => 7,
        'activity_summary' => 'Konfigurasi pipeline CI/CD.',
        'status' => MbkmLogbook::STATUS_PENDING,
    ]);

    // Mahasiswa: Workspace MBKM + Tim Pembimbing + Checklist Luaran Akhir + Aktivitas Logbook Terbaru
    $this->actingAs($student)
        ->get(route('mbkm.index'))
        ->assertOk()
        ->assertSee('Workspace MBKM &amp; Praktik Kerja', false)
        ->assertDontSee('Progres Pelaksanaan MBKM')
        ->assertSee('Masa Pelaksanaan')
        ->assertSee('Tim Pembimbing')
        ->assertSee('Checklist Luaran Akhir')
        ->assertSee('Aktivitas Logbook Terbaru');

    // Dosen: Dashboard Bimbingan MBKM + Ringkasan Bimbingan + Antrean Validasi Logbook + Menunggu Input Nilai
    $this->actingAs($dosen)
        ->get(route('mbkm.index'))
        ->assertOk()
        ->assertSee('Dashboard Bimbingan MBKM')
        ->assertSee('Ringkasan Bimbingan')
        ->assertSee('Antrean Validasi Logbook')
        ->assertSee('Menunggu Input Nilai')
        ->assertDontSee('Daftar Mahasiswa Bimbingan MBKM');

    // Mitra: Portal Pembimbing Mitra MBKM + Daftar Peserta + Logbook Lapangan
    $this->actingAs($mitra)
        ->get(route('mbkm.index'))
        ->assertOk()
        ->assertSee('Portal Pembimbing Mitra MBKM')
        ->assertSee('Daftar Peserta Magang / MBKM')
        ->assertSee('Logbook Lapangan Menunggu Persetujuan');

    // Kaprodi/Admin: Command Center + Pusat Aksi + Sebaran 8 BKP
    $this->actingAs($kaprodi)
        ->get(route('mbkm.index'))
        ->assertOk()
        ->assertSee('Command Center MBKM &amp; Praktik Kerja', false)
        ->assertSee('Pusat Aksi &amp; Kesehatan Operasional', false)
        ->assertSee('Sebaran 8 BKP &amp; Status Pelaksanaan', false)
        ->assertSee(route('mbkm.students.index'))
        ->assertDontSee('Program MBKM &amp; KP', false);

    // Role-adapted Mahasiswa MBKM page (mbkm.students.index) redirects directly to active workspace
    $this->actingAs($student)
        ->get(route('mbkm.students.index'))
        ->assertRedirect(route('mbkm.registrations.show', $reg));

    $this->actingAs($student)
        ->get(route('mbkm.students.index', ['list' => 1]))
        ->assertOk()
        ->assertSee('Kegiatan MBKM Saya')
        ->assertSee('Total Jam Logbook')
        ->assertSee('Buka Workspace &amp; Logbook', false);

    $this->actingAs($dosen)
        ->get(route('mbkm.students.index'))
        ->assertOk()
        ->assertSee('Mahasiswa MBKM')
        ->assertSee('Peran Anda');

    $this->actingAs($mitra)
        ->get(route('mbkm.students.index'))
        ->assertOk()
        ->assertSee('Peserta MBKM');

    $this->actingAs($kaprodi)
        ->get(route('mbkm.students.index'))
        ->assertOk()
        ->assertSee('Daftar Mahasiswa MBKM')
        ->assertSee('Import Excel (GForm)');
});

test('mahasiswa cannot submit another mbkm registration in the same active semester unless previous is rejected', function () {
    $period = AcademicPeriod::create([
        'code' => '20261',
        'name' => '2026/2027 Ganjil',
        'academic_year' => '2026/2027',
        'semester' => 'ganjil',
        'start_date' => '2026-09-01',
        'end_date' => '2027-01-31',
        'is_active' => true,
    ]);

    $student = User::factory()->create(['role' => 'mahasiswa', 'identifier' => 'D1A230800', 'is_active' => true]);

    $existing = MbkmRegistration::create([
        'academic_period_id' => $period->id,
        'student_id' => $student->id,
        'program_type' => 'magang',
        'partner_name' => 'PT Awal Subang',
        'activity_title' => 'Frontend Intern',
        'start_date' => '2026-09-01',
        'end_date' => '2026-12-31',
        'status' => MbkmRegistration::STATUS_APPROVED,
    ]);

    // GET /mbkm/daftar hides form and shows active-semester notice
    $this->actingAs($student)
        ->get(route('mbkm.create'))
        ->assertOk()
        ->assertSee('Anda Sudah Terdaftar / Sedang Mengikuti MBKM di Semester Ini')
        ->assertDontSee('Kirim Pendaftaran MBKM');

    // POST /mbkm/registrations is blocked for the same academic period
    $this->actingAs($student)
        ->post(route('mbkm.registrations.store'), [
            'academic_period_id' => $period->id,
            'program_type' => 'studi_independen',
            'partner_name' => 'PT Kedua',
            'activity_title' => 'AI Engineer',
            'start_date' => '2026-09-05',
            'end_date' => '2026-12-31',
        ])
        ->assertRedirect(route('mbkm.create'))
        ->assertSessionHas('error');

    expect(MbkmRegistration::where('student_id', $student->id)->count())->toBe(1);

    // If previous registration is rejected, student can register again
    $existing->update(['status' => MbkmRegistration::STATUS_REJECTED]);

    $this->actingAs($student)
        ->get(route('mbkm.create'))
        ->assertOk()
        ->assertSee('Kirim Pendaftaran MBKM');

    $this->actingAs($student)
        ->post(route('mbkm.registrations.store'), [
            'academic_period_id' => $period->id,
            'program_type' => 'studi_independen',
            'partner_name' => 'PT Kedua',
            'activity_title' => 'AI Engineer',
            'start_date' => '2026-09-05',
            'end_date' => '2026-12-31',
        ])
        ->assertRedirect();

    expect(MbkmRegistration::where('student_id', $student->id)->count())->toBe(2);
});

test('admin and kaprodi can edit mahasiswa mbkm data from mahasiswa mbkm menu', function () {
    $period = AcademicPeriod::create([
        'code' => '20261',
        'name' => '2026/2027 Ganjil',
        'academic_year' => '2026/2027',
        'semester' => 'ganjil',
        'start_date' => '2026-09-01',
        'end_date' => '2027-01-31',
        'is_active' => true,
    ]);

    $kaprodi = User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);
    $dosen1 = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen P1', 'is_active' => true]);
    $mitra2 = User::factory()->create(['role' => 'mitra', 'name' => 'Mitra P2', 'is_active' => true]);
    $student = User::factory()->create(['role' => 'mahasiswa', 'identifier' => 'D1A230900', 'is_active' => true]);

    $reg = MbkmRegistration::create([
        'academic_period_id' => $period->id,
        'student_id' => $student->id,
        'program_type' => 'magang',
        'partner_name' => 'PT Lama',
        'activity_title' => 'Judul Lama',
        'start_date' => '2026-09-01',
        'end_date' => '2026-12-31',
        'status' => MbkmRegistration::STATUS_PENDING,
    ]);

    $this->actingAs($kaprodi)
        ->get(route('mbkm.students.index'))
        ->assertOk()
        ->assertSee('Edit Data Mahasiswa MBKM')
        ->assertSee('openEditModal');

    // Non-managers cannot update
    $this->actingAs($student)
        ->put(route('mbkm.registrations.update', $reg), [
            'academic_period_id' => $period->id,
            'program_type' => 'magang',
            'activity_title' => 'Hack',
            'partner_name' => 'PT Hack',
            'start_date' => '2026-09-01',
            'end_date' => '2026-12-31',
            'status' => MbkmRegistration::STATUS_APPROVED,
        ])
        ->assertForbidden();

    $this->actingAs($dosen1)
        ->put(route('mbkm.registrations.update', $reg), [
            'academic_period_id' => $period->id,
            'program_type' => 'magang',
            'activity_title' => 'Hack',
            'partner_name' => 'PT Hack',
            'start_date' => '2026-09-01',
            'end_date' => '2026-12-31',
            'status' => MbkmRegistration::STATUS_APPROVED,
        ])
        ->assertForbidden();

    // Kaprodi updates registration including P1 & P2 (mitra)
    $this->actingAs($kaprodi)
        ->put(route('mbkm.registrations.update', $reg), [
            'academic_period_id' => $period->id,
            'program_type' => 'studi_independen',
            'activity_title' => 'Cloud Architect Program',
            'partner_name' => 'PT Baru Nusantara',
            'partner_location' => 'Bandung',
            'start_date' => '2026-09-05',
            'end_date' => '2027-01-15',
            'supervisor_id' => $dosen1->id,
            'supervisor2_id' => $mitra2->id,
            'status' => MbkmRegistration::STATUS_APPROVED,
            'external_docs_url' => 'https://drive.google.com/drive/folders/updated',
            'review_notes' => 'Data diperbarui oleh kaprodi.',
        ])
        ->assertRedirect(route('mbkm.students.index'))
        ->assertSessionHas('success');

    $reg->refresh();
    expect($reg->program_type)->toBe('studi_independen')
        ->and($reg->activity_title)->toBe('Cloud Architect Program')
        ->and($reg->partner_name)->toBe('PT Baru Nusantara')
        ->and($reg->partner_location)->toBe('Bandung')
        ->and((int) $reg->supervisor_id)->toBe($dosen1->id)
        ->and((int) $reg->supervisor2_id)->toBe($mitra2->id)
        ->and((int) $reg->mitra_user_id)->toBe($mitra2->id)
        ->and($reg->status)->toBe(MbkmRegistration::STATUS_APPROVED)
        ->and($reg->external_docs_url)->toBe('https://drive.google.com/drive/folders/updated');
});

test('mahasiswa can submit logbook with start/end time auto-duration and print logbook pdf with 3 signatures', function () {
    $period = AcademicPeriod::create([
        'code' => '20261',
        'name' => '2026/2027 Ganjil',
        'academic_year' => '2026/2027',
        'semester' => 'ganjil',
        'start_date' => '2026-09-01',
        'end_date' => '2027-01-31',
        'is_active' => true,
    ]);

    $dosen = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen P1', 'is_active' => true]);
    $otherDosen = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen Lain', 'is_active' => true]);
    $mitra = User::factory()->create(['role' => 'mitra', 'name' => 'Mitra P2', 'is_active' => true]);
    $student = User::factory()->create(['role' => 'mahasiswa', 'identifier' => 'D1A230950', 'is_active' => true]);

    $reg = MbkmRegistration::create([
        'academic_period_id' => $period->id,
        'student_id' => $student->id,
        'supervisor_id' => $dosen->id,
        'supervisor2_id' => $mitra->id,
        'mitra_user_id' => $mitra->id,
        'program_type' => 'magang',
        'partner_name' => 'PT Subang Digital',
        'activity_title' => 'Software Engineer Intern',
        'start_date' => '2026-09-01',
        'end_date' => '2026-12-31',
        'status' => MbkmRegistration::STATUS_APPROVED,
    ]);

    $this->actingAs($student)
        ->post(route('mbkm.logbooks.store', $reg), [
            'log_date' => '2026-09-15',
            'start_time' => '08:00',
            'end_time' => '16:30',
            'activity_summary' => 'Integrasi modul pembayaran dan pengujian endpoint API.',
            'attachment_url' => 'https://drive.google.com/file/d/example/view',
        ])
        ->assertRedirect(route('mbkm.registrations.show', $reg));

    $logbook = MbkmLogbook::where('mbkm_registration_id', $reg->id)->first();
    expect($logbook)->not->toBeNull()
        ->and($logbook->start_time)->toBe('08:00')
        ->and($logbook->end_time)->toBe('16:30')
        ->and($logbook->hours)->toBe(8.5)
        ->and($logbook->attachment_path)->toBe('https://drive.google.com/file/d/example/view');

    $this->actingAs($student)
        ->get(route('mbkm.registrations.show', $reg))
        ->assertOk()
        ->assertSee('Cetak Logbook (PDF)')
        ->assertSee('08:00')
        ->assertSee('16:30')
        ->assertSee('Buka Bukti Google Drive');

    $this->actingAs($student)
        ->get(route('mbkm.registrations.logbook-pdf', $reg))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    $this->actingAs($dosen)
        ->get(route('mbkm.registrations.logbook-pdf', $reg))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    $this->actingAs($otherDosen)
        ->get(route('mbkm.registrations.logbook-pdf', $reg))
        ->assertForbidden();
});

test('kaprodi can sync partners from fasilkom kerjasama web idempotently', function () {
    $kaprodi = User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);
    $student = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true]);

    $page1Html = <<<'HTML'
    <html><body>
        <a href="/kerjasama?page=1">1</a>
        <a href="/kerjasama?page=2">2</a>
        <div class="partner-card">
            <span class="partner-type-badge">Industri</span>
            <h5 class="partner-name">PT Saungkode Inovatif</h5>
            <p class="partner-desc">Kerjasama Magang Bersertifikat MBKM</p>
            <span class="partner-agreement">PKS</span>
            <a href="https://saungkode.id" class="partner-link">Kunjungi</a>
        </div>
        <div class="partner-card">
            <span class="partner-type-badge">Akademik</span>
            <h5 class="partner-name">SMK Negeri 1 Subang</h5>
            <p class="partner-desc"></p>
            <span class="partner-agreement">MoU</span>
        </div>
    </body></html>
    HTML;

    $page2Html = <<<'HTML'
    <html><body>
        <div class="partner-card">
            <span class="partner-type-badge">Pemerintah</span>
            <h5 class="partner-name">Bumdes Pesona Karya Mandiri Desa Gambar Sari</h5>
            <p class="partner-desc">Perjanjian Kerjasama MBKM</p>
            <span class="partner-agreement">PKS</span>
        </div>
    </body></html>
    HTML;

    Http::fake([
        'https://fasilkom.unsub.ac.id/kerjasama?page=1' => Http::response($page1Html, 200),
        'https://fasilkom.unsub.ac.id/kerjasama?page=2' => Http::response($page2Html, 200),
    ]);

    $this->actingAs($student)
        ->post(route('mbkm.partners.sync-fasilkom'))
        ->assertForbidden();

    $this->actingAs($kaprodi)
        ->post(route('mbkm.partners.sync-fasilkom'))
        ->assertRedirect(route('mbkm.partners.index'))
        ->assertSessionHas('success');

    expect(\App\Models\MbkmPartner::count())->toBe(3);
    $pt = \App\Models\MbkmPartner::where('name', 'PT Saungkode Inovatif')->firstOrFail();
    expect($pt->category)->toBe('Perusahaan/Industri')
        ->and($pt->mou_number)->toBe('PKS (Web Fasilkom)')
        ->and($pt->notes)->toContain('https://saungkode.id');

    $smk = \App\Models\MbkmPartner::where('name', 'SMK Negeri 1 Subang')->firstOrFail();
    expect($smk->category)->toBe('Sekolah/Satuan Pendidikan');

    $bumdes = \App\Models\MbkmPartner::where('name', 'Bumdes Pesona Karya Mandiri Desa Gambar Sari')->firstOrFail();
    expect($bumdes->category)->toBe('Desa/Komunitas');

    // Re-running skips existing partners idempotently
    $this->actingAs($kaprodi)
        ->post(route('mbkm.partners.sync-fasilkom'))
        ->assertRedirect(route('mbkm.partners.index'))
        ->assertSessionHas('success');

    expect(\App\Models\MbkmPartner::count())->toBe(3);
});

test('mahasiswa can submit 6 google drive final document links with prototype conditional on studi independen', function () {
    $period = AcademicPeriod::create([
        'code' => '20261',
        'name' => '2026/2027 Ganjil',
        'academic_year' => '2026/2027',
        'semester' => 'ganjil',
        'start_date' => '2026-09-01',
        'end_date' => '2027-01-31',
        'is_active' => true,
    ]);

    $dosen = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $studentSi = User::factory()->create(['role' => 'mahasiswa', 'identifier' => 'D1A231001', 'is_active' => true]);
    $studentMagang = User::factory()->create(['role' => 'mahasiswa', 'identifier' => 'D1A231002', 'is_active' => true]);

    $regSi = MbkmRegistration::create([
        'academic_period_id' => $period->id,
        'student_id' => $studentSi->id,
        'supervisor_id' => $dosen->id,
        'program_type' => 'studi_independen',
        'partner_name' => 'Bangkit Academy',
        'activity_title' => 'Cloud Computing Cohort',
        'start_date' => '2026-09-01',
        'end_date' => '2026-12-31',
        'status' => MbkmRegistration::STATUS_APPROVED,
    ]);

    $regMagang = MbkmRegistration::create([
        'academic_period_id' => $period->id,
        'student_id' => $studentMagang->id,
        'supervisor_id' => $dosen->id,
        'program_type' => 'magang',
        'partner_name' => 'PT Subang Tech',
        'activity_title' => 'Web Intern',
        'start_date' => '2026-09-01',
        'end_date' => '2026-12-31',
        'status' => MbkmRegistration::STATUS_APPROVED,
    ]);

    // Magang does NOT see Aplikasi / Prototype, Sertifikat MBKM link input, or Nilai Pembimbing Lapangan
    $this->actingAs($studentMagang)
        ->get(route('mbkm.registrations.show', $regMagang))
        ->assertOk()
        ->assertSee('Laporan Akhir MBKM Final')
        ->assertSee('Video Dokumentasi')
        ->assertSee('Foto Dokumentasi')
        ->assertDontSee('Nilai Pembimbing Lapangan')
        ->assertDontSee('Aplikasi / Prototype');

    // Studi Independen sees all 6 fields and can submit all 6 Google Drive links
    $this->actingAs($studentSi)
        ->get(route('mbkm.registrations.show', $regSi))
        ->assertOk()
        ->assertSee('Aplikasi / Prototype');

    $this->actingAs($studentSi)
        ->post(route('mbkm.registrations.final-submission', $regSi), [
            'final_report_url' => 'https://drive.google.com/file/d/report/view',
            'video_doc_url' => 'https://drive.google.com/file/d/video/view',
            'photo_doc_url' => 'https://drive.google.com/drive/folders/photos',
            'certificate_url' => 'https://drive.google.com/file/d/cert/view',
            'prototype_url' => 'https://drive.google.com/drive/folders/prototype',
            'field_score_doc_url' => 'https://drive.google.com/file/d/score/view',
        ])
        ->assertRedirect(route('mbkm.registrations.show', $regSi))
        ->assertSessionHas('success');

    $regSi->refresh();
    expect($regSi->final_report_path)->toBe('https://drive.google.com/file/d/report/view')
        ->and($regSi->video_doc_url)->toBe('https://drive.google.com/file/d/video/view')
        ->and($regSi->photo_doc_url)->toBe('https://drive.google.com/drive/folders/photos')
        ->and($regSi->certificate_path)->toBe('https://drive.google.com/file/d/cert/view')
        ->and($regSi->prototype_url)->toBe('https://drive.google.com/drive/folders/prototype')
        ->and($regSi->field_score_doc_url)->toBe('https://drive.google.com/file/d/score/view');

    $this->actingAs($dosen)
        ->get(route('mbkm.registrations.show', $regSi))
        ->assertOk()
        ->assertSee('https://drive.google.com/file/d/report/view')
        ->assertSee('https://drive.google.com/drive/folders/prototype');
});

test('admin and kaprodi can import mbkm logbooks from excel/csv and word docx idempotently', function () {
    $period = AcademicPeriod::create([
        'code' => '20261',
        'name' => '2026/2027 Ganjil',
        'academic_year' => '2026/2027',
        'semester' => 'ganjil',
        'start_date' => '2026-09-01',
        'end_date' => '2027-01-31',
        'is_active' => true,
    ]);

    $kaprodi = User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);
    $student = User::factory()->create(['role' => 'mahasiswa', 'identifier' => 'D1A231100', 'is_active' => true]);

    $reg = MbkmRegistration::create([
        'academic_period_id' => $period->id,
        'student_id' => $student->id,
        'program_type' => 'magang',
        'partner_name' => 'PT Nusantara',
        'activity_title' => 'Backend Intern',
        'start_date' => '2026-09-01',
        'end_date' => '2026-12-31',
        'status' => MbkmRegistration::STATUS_APPROVED,
    ]);

    $this->actingAs($student)->get(route('mbkm.logbooks.import-template'))->assertForbidden();
    $this->actingAs($kaprodi)->get(route('mbkm.logbooks.import-template'))->assertOk();

    $csv = implode("\n", [
        'tanggal,jam_mulai,jam_selesai,durasi_jam,minggu_ke,penjelasan_kegiatan,link_gdrive',
        '2026-09-10,08:00,16:00,8,2,Membangun endpoint REST API modul transaksi,https://drive.google.com/file/d/log1/view',
    ]);
    $csvFile = UploadedFile::fake()->createWithContent('logbook.csv', $csv);

    $this->actingAs($student)
        ->post(route('mbkm.logbooks.import', $reg), [
            'default_status' => MbkmLogbook::STATUS_APPROVED,
            'file' => $csvFile,
        ])
        ->assertForbidden();

    $this->actingAs($kaprodi)
        ->post(route('mbkm.logbooks.import', $reg), [
            'default_status' => MbkmLogbook::STATUS_APPROVED,
            'file' => $csvFile,
        ])
        ->assertRedirect(route('mbkm.registrations.show', $reg))
        ->assertSessionHas('success');

    expect(MbkmLogbook::where('mbkm_registration_id', $reg->id)->count())->toBe(1);

    // Build a real .docx file via PhpWord containing a Word table
    if (! class_exists(\ZipArchive::class)) {
        \PhpOffice\PhpWord\Settings::setZipClass(\PhpOffice\PhpWord\Settings::PCLZIP);
    }
    $docxPath = tempnam(sys_get_temp_dir(), 'mbkm_logbook_') . '.docx';
    $phpWord = new \PhpOffice\PhpWord\PhpWord();
    $section = $phpWord->addSection();
    $table = $section->addTable();
    $table->addRow();
    $table->addCell(2000)->addText('Tanggal');
    $table->addCell(1500)->addText('Jam Mulai');
    $table->addCell(1500)->addText('Jam Selesai');
    $table->addCell(4000)->addText('Penjelasan Kegiatan');
    $table->addRow();
    $table->addCell(2000)->addText('Senin, 14 September 2026');
    $table->addCell(1500)->addText('08.00');
    $table->addCell(1500)->addText('16.30');
    $table->addCell(4000)->addText('Pengujian integrasi database dan dokumentasi API.');
    \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007')->save($docxPath);

    $docxFile = new UploadedFile($docxPath, 'logbook.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', null, true);

    $this->actingAs($kaprodi)
        ->post(route('mbkm.logbooks.import', $reg), [
            'default_status' => MbkmLogbook::STATUS_APPROVED,
            'file' => $docxFile,
        ])
        ->assertRedirect(route('mbkm.registrations.show', $reg))
        ->assertSessionHas('success');

    @unlink($docxPath);

    $wordEntry = MbkmLogbook::where('mbkm_registration_id', $reg->id)
        ->whereDate('log_date', '2026-09-14')
        ->first();

    expect(MbkmLogbook::where('mbkm_registration_id', $reg->id)->count())->toBe(2)
        ->and($wordEntry)->not->toBeNull()
        ->and($wordEntry->start_time)->toBe('08:00')
        ->and($wordEntry->end_time)->toBe('16:30')
        ->and($wordEntry->hours)->toBe(8.5)
        ->and($wordEntry->status)->toBe(MbkmLogbook::STATUS_APPROVED);

    // Non-managers cannot delete or clear logbooks
    $this->actingAs($student)->delete(route('mbkm.logbooks.destroy', $wordEntry))->assertForbidden();
    $this->actingAs($student)->delete(route('mbkm.logbooks.clear', $reg))->assertForbidden();

    // Kaprodi deletes single logbook
    $this->actingAs($kaprodi)
        ->delete(route('mbkm.logbooks.destroy', $wordEntry))
        ->assertRedirect(route('mbkm.registrations.show', $reg))
        ->assertSessionHas('success');
    expect(MbkmLogbook::where('mbkm_registration_id', $reg->id)->count())->toBe(1);

    // Kaprodi clears all remaining logbooks
    $this->actingAs($kaprodi)
        ->delete(route('mbkm.logbooks.clear', $reg))
        ->assertRedirect(route('mbkm.registrations.show', $reg))
        ->assertSessionHas('success');
    expect(MbkmLogbook::where('mbkm_registration_id', $reg->id)->count())->toBe(0);

    // Importing a CSV with bogus auto-fill minggu_ke (47..50) recalculates week_number from start_date
    $reg->update(['start_date' => '2026-09-07']);
    $bogusCsv = implode("\n", [
        'tanggal,jam_mulai,jam_selesai,minggu_ke,penjelasan_kegiatan',
        '2026-12-07,08:00,16:00,47,Apel pagi dan model D rekapitulasi',
        '2026-12-09,08:00,16:00,48,Mengerjakan model D hasil rekapitulasi',
        '2026-12-10,08:00,16:00,49,Berseka dan model D Dapil 5',
        '2026-12-14,08:00,16:00,50,Apel pagi dan rekapitulasi Dapil 5',
    ]);
    $bogusFile = UploadedFile::fake()->createWithContent('bogus_weeks.csv', $bogusCsv);

    $this->actingAs($kaprodi)
        ->post(route('mbkm.logbooks.import', $reg), [
            'default_status' => MbkmLogbook::STATUS_APPROVED,
            'file' => $bogusFile,
        ])
        ->assertRedirect(route('mbkm.registrations.show', $reg))
        ->assertSessionHas('success');

    $dec07 = MbkmLogbook::where('mbkm_registration_id', $reg->id)->whereDate('log_date', '2026-12-07')->firstOrFail();
    $dec09 = MbkmLogbook::where('mbkm_registration_id', $reg->id)->whereDate('log_date', '2026-12-09')->firstOrFail();
    $dec10 = MbkmLogbook::where('mbkm_registration_id', $reg->id)->whereDate('log_date', '2026-12-10')->firstOrFail();
    $dec14 = MbkmLogbook::where('mbkm_registration_id', $reg->id)->whereDate('log_date', '2026-12-14')->firstOrFail();

    expect($dec07->week_number)->toBe(14)
        ->and($dec09->week_number)->toBe(14)
        ->and($dec10->week_number)->toBe(14)
        ->and($dec14->week_number)->toBe(15);
});

test('mbkm course conversion seeder populates 6 courses (20 sks) with empty grades idempotently for ganjil 2026/2027', function () {
    $ganjil = AcademicPeriod::create([
        'code' => '20261',
        'name' => '2026/2027 Ganjil',
        'academic_year' => '2026/2027',
        'semester' => 'ganjil',
        'start_date' => '2026-09-01',
        'end_date' => '2027-01-31',
        'is_active' => true,
    ]);

    $genap = AcademicPeriod::create([
        'code' => '20262',
        'name' => '2026/2027 Genap',
        'academic_year' => '2026/2027',
        'semester' => 'genap',
        'start_date' => '2027-02-01',
        'end_date' => '2027-06-30',
        'is_active' => false,
    ]);

    User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);
    $s1 = User::factory()->create(['role' => 'mahasiswa', 'identifier' => 'D1A231201', 'is_active' => true]);
    $s2 = User::factory()->create(['role' => 'mahasiswa', 'identifier' => 'D1A231202', 'is_active' => true]);
    $s3 = User::factory()->create(['role' => 'mahasiswa', 'identifier' => 'D1A231203', 'is_active' => true]);

    $regActive = MbkmRegistration::create([
        'academic_period_id' => $ganjil->id,
        'student_id' => $s1->id,
        'program_type' => 'magang',
        'partner_name' => 'PT Satu',
        'activity_title' => 'Backend Intern',
        'start_date' => '2026-09-01',
        'end_date' => '2026-12-31',
        'status' => MbkmRegistration::STATUS_APPROVED,
    ]);

    $regRejected = MbkmRegistration::create([
        'academic_period_id' => $ganjil->id,
        'student_id' => $s2->id,
        'program_type' => 'magang',
        'partner_name' => 'PT Dua',
        'activity_title' => 'Ditolak Intern',
        'start_date' => '2026-09-01',
        'end_date' => '2026-12-31',
        'status' => MbkmRegistration::STATUS_REJECTED,
    ]);

    $regOtherPeriod = MbkmRegistration::create([
        'academic_period_id' => $genap->id,
        'student_id' => $s3->id,
        'program_type' => 'magang',
        'partner_name' => 'PT Tiga',
        'activity_title' => 'Genap Intern',
        'start_date' => '2027-02-01',
        'end_date' => '2027-05-31',
        'status' => MbkmRegistration::STATUS_APPROVED,
    ]);

    (new \Database\Seeders\MbkmCourseConversionSeeder())->run();

    $conversions = MbkmCourseConversion::where('mbkm_registration_id', $regActive->id)->get();
    expect($conversions)->toHaveCount(6)
        ->and((int) $conversions->sum('sks'))->toBe(20)
        ->and($conversions->every(fn ($c) => $c->numeric_score === null && $c->grade_letter === null))->toBeTrue()
        ->and(MbkmCourseConversion::where('mbkm_registration_id', $regRejected->id)->count())->toBe(0)
        ->and(MbkmCourseConversion::where('mbkm_registration_id', $regOtherPeriod->id)->count())->toBe(0);

    // Re-running is idempotent
    (new \Database\Seeders\MbkmCourseConversionSeeder())->run();
    expect(MbkmCourseConversion::where('mbkm_registration_id', $regActive->id)->count())->toBe(6);
});

test('mbkm mentoring workflow covers submission, review, role scoping, deletion, and pdf', function () {
    $period = AcademicPeriod::create([
        'code' => '20261',
        'name' => '2026/2027 Ganjil',
        'academic_year' => '2026/2027',
        'semester' => 'ganjil',
        'start_date' => '2026-09-01',
        'end_date' => '2027-01-31',
        'is_active' => true,
    ]);

    $kaprodi = User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);
    $dosen1 = User::factory()->create(['role' => 'dosen', 'name' => 'Pembimbing Satu', 'is_active' => true]);
    $otherDosen = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen Lain', 'is_active' => true]);
    $mitra2 = User::factory()->create(['role' => 'mitra', 'name' => 'Mitra Dua', 'is_active' => true]);
    $student = User::factory()->create(['role' => 'mahasiswa', 'identifier' => 'D1A230900', 'is_active' => true]);

    $registration = MbkmRegistration::create([
        'academic_period_id' => $period->id,
        'student_id' => $student->id,
        'program_type' => 'magang',
        'partner_name' => 'PT Nusantara Digital',
        'activity_title' => 'Backend Engineer Intern',
        'start_date' => '2026-09-01',
        'end_date' => '2026-12-31',
        'status' => MbkmRegistration::STATUS_APPROVED,
        'supervisor_id' => $dosen1->id,
        'supervisor2_id' => $mitra2->id,
    ]);

    // Student opens Bimbingan MBKM menu and submits a mentoring session
    $this->actingAs($student)
        ->get(route('mbkm.mentoring.index'))
        ->assertOk()
        ->assertSee('Bimbingan MBKM')
        ->assertSee('Ajukan Bimbingan');

    $this->actingAs($student)
        ->post(route('mbkm.mentoring.store'), [
            'mbkm_registration_id' => $registration->id,
            'supervisor_slot' => 'pembimbing_1',
            'session_date' => '2026-10-10',
            'topic' => 'Konsultasi Laporan Kemajuan',
            'category' => 'progres_kegiatan',
            'delivery_mode' => 'luring',
            'student_notes' => 'Menunjukkan progres modul API dan menanyakan format laporan.',
            'attachment_url' => 'https://drive.google.com/file/d/sample/view',
        ])
        ->assertRedirect(route('mbkm.mentoring.index'));

    $session = \App\Models\MbkmMentoringSession::first();
    expect($session)->not->toBeNull()
        ->and((int) $session->supervisor_id)->toBe($dosen1->id)
        ->and($session->status)->toBe(\App\Models\MbkmMentoringSession::STATUS_PENDING);

    // Unassigned dosen cannot review
    $this->actingAs($otherDosen)
        ->post(route('mbkm.mentoring.review', $session), [
            'status' => 'approved',
            'supervisor_feedback' => 'Tidak sah',
        ])
        ->assertForbidden();

    // Assigned dosen1 sees and approves the session
    $this->actingAs($dosen1)
        ->get(route('mbkm.mentoring.index'))
        ->assertOk()
        ->assertSee('Konsultasi Laporan Kemajuan');

    $this->actingAs($dosen1)
        ->post(route('mbkm.mentoring.review', $session), [
            'status' => 'approved',
            'supervisor_feedback' => 'Lanjutkan penyusunan Bab 3.',
        ])
        ->assertRedirect();

    $session->refresh();
    expect($session->status)->toBe(\App\Models\MbkmMentoringSession::STATUS_APPROVED)
        ->and($session->supervisor_feedback)->toBe('Lanjutkan penyusunan Bab 3.');

    // Student cannot delete an approved session, but kaprodi can
    $this->actingAs($student)
        ->delete(route('mbkm.mentoring.destroy', $session))
        ->assertForbidden();

    // Student and supervisor can print Kartu Bimbingan PDF
    $this->actingAs($student)
        ->get(route('mbkm.mentoring.pdf', $registration))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    // Tab filtering: approved session appears in history, not in active
    $this->actingAs($student)
        ->get(route('mbkm.mentoring.index', ['tab' => 'history']))
        ->assertOk()
        ->assertSee('Konsultasi Laporan Kemajuan');

    // Dosen creates a mentoring schedule for student, student updates notes
    $this->actingAs($dosen1)
        ->post(route('mbkm.mentoring.store'), [
            'mbkm_registration_ids' => [$registration->id],
            'session_date' => '2026-10-20',
            'session_time' => '10:00',
            'topic' => 'Monitoring Tengah Semester',
            'category' => 'progres_kegiatan',
            'delivery_mode' => 'daring',
            'location_or_link' => 'https://meet.google.com/abc-defg-hij',
        ])
        ->assertRedirect(route('mbkm.mentoring.index'));

    $scheduled = \App\Models\MbkmMentoringSession::where('topic', 'Monitoring Tengah Semester')->first();
    expect($scheduled)->not->toBeNull()
        ->and($scheduled->status)->toBe(\App\Models\MbkmMentoringSession::STATUS_SCHEDULED)
        ->and($scheduled->session_time)->toBe('10:00')
        ->and($scheduled->location_or_link)->toBe('https://meet.google.com/abc-defg-hij');

    $this->actingAs($student)
        ->put(route('mbkm.mentoring.notes', $scheduled), [
            'student_notes' => 'Draft laporan sudah diunggah sebelum sesi dimulai.',
            'attachment_url' => 'https://drive.google.com/file/d/draft/view',
        ])
        ->assertRedirect();

    $scheduled->refresh();
    expect($scheduled->student_notes)->toBe('Draft laporan sudah diunggah sebelum sesi dimulai.')
        ->and($scheduled->status)->toBe(\App\Models\MbkmMentoringSession::STATUS_PENDING);

    $this->actingAs($kaprodi)
        ->delete(route('mbkm.mentoring.destroy', $session))
        ->assertRedirect();

    expect(\App\Models\MbkmMentoringSession::count())->toBe(1);
});

test('mbkm seminar supports uts revision-only and uas 3-assessor scoring with schedule and berita acara pdf', function () {
    $period = AcademicPeriod::create([
        'code' => '20261',
        'name' => '2026/2027 Ganjil',
        'academic_year' => '2026/2027',
        'semester' => 'ganjil',
        'start_date' => '2026-09-01',
        'end_date' => '2027-01-31',
        'is_active' => true,
    ]);

    $kaprodi = User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);
    $dosen1 = User::factory()->create(['role' => 'dosen', 'name' => 'Pembimbing 1', 'is_active' => true]);
    $mitra2 = User::factory()->create(['role' => 'mitra', 'name' => 'Pembimbing 2 Mitra', 'is_active' => true]);
    $examiner = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen Penguji', 'is_active' => true]);
    $otherDosen = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen Luar', 'is_active' => true]);
    $student = User::factory()->create(['role' => 'mahasiswa', 'identifier' => 'D1A230950', 'is_active' => true]);

    $registration = MbkmRegistration::create([
        'academic_period_id' => $period->id,
        'student_id' => $student->id,
        'program_type' => 'magang',
        'partner_name' => 'PT Inovasi Nusantara',
        'activity_title' => 'Fullstack Intern',
        'start_date' => '2026-09-01',
        'end_date' => '2026-12-31',
        'status' => MbkmRegistration::STATUS_APPROVED,
        'supervisor_id' => $dosen1->id,
        'supervisor2_id' => $mitra2->id,
    ]);

    // Kaprodi schedules Seminar UTS and UAS
    $this->actingAs($kaprodi)
        ->post(route('mbkm.seminars.store'), [
            'mbkm_registration_ids' => [$registration->id],
            'stage' => 'uts',
            'seminar_date' => '2026-10-25',
            'start_time' => '09:00',
            'end_time' => '10:00',
            'delivery_mode' => 'luring',
            'room_or_link' => 'Lab Komputer 1',
            'examiner_id' => $examiner->id,
        ])
        ->assertRedirect(route('mbkm.seminars.index', ['stage' => 'uts']));

    $this->actingAs($kaprodi)
        ->post(route('mbkm.seminars.store'), [
            'mbkm_registration_ids' => [$registration->id],
            'stage' => 'uas',
            'seminar_date' => '2027-01-10',
            'start_time' => '13:00',
            'end_time' => '14:00',
            'delivery_mode' => 'daring',
            'room_or_link' => 'https://meet.google.com/uas-mbkm',
            'examiner_id' => $examiner->id,
        ])
        ->assertRedirect(route('mbkm.seminars.index', ['stage' => 'uas']));

    $uts = \App\Models\MbkmSeminar::where('stage', 'uts')->first();
    $uas = \App\Models\MbkmSeminar::where('stage', 'uas')->first();
    expect($uts)->not->toBeNull()->and($uas)->not->toBeNull();

    // Student views schedule and submits slide link
    $this->actingAs($student)
        ->get(route('mbkm.seminars.index', ['stage' => 'uts']))
        ->assertOk()
        ->assertSee('Lab Komputer 1');

    $this->actingAs($student)
        ->post(route('mbkm.seminars.presentation', $uts), [
            'presentation_url' => 'https://drive.google.com/file/d/slide-uts/view',
        ])
        ->assertRedirect();

    expect($uts->fresh()->presentation_url)->toBe('https://drive.google.com/file/d/slide-uts/view');

    // UTS: Pembimbing 1 and Penguji submit revision notes; scores remain null even if sent
    $this->actingAs($dosen1)
        ->post(route('mbkm.seminars.evaluate', $uts), [
            'status' => 'revision',
            'supervisor1_notes' => 'Perjelas arsitektur database pada Bab 2.',
            'supervisor1_score' => 95,
        ])
        ->assertRedirect();

    $this->actingAs($examiner)
        ->post(route('mbkm.seminars.evaluate', $uts), [
            'status' => 'revision',
            'examiner_notes' => 'Tambahkan screenshot pengujian API.',
        ])
        ->assertRedirect();

    $uts->refresh();
    expect($uts->status)->toBe('revision')
        ->and($uts->supervisor1_notes)->toBe('Perjelas arsitektur database pada Bab 2.')
        ->and($uts->examiner_notes)->toBe('Tambahkan screenshot pengujian API.')
        ->and($uts->supervisor1_score)->toBeNull()
        ->and($uts->final_score)->toBeNull();

    // Unassigned dosen cannot evaluate
    $this->actingAs($otherDosen)
        ->post(route('mbkm.seminars.evaluate', $uas), [
            'status' => 'completed',
            'examiner_score' => 50,
        ])
        ->assertForbidden();

    // UAS: P1 (90), P2/Mitra (84), Penguji (81) -> average = 85.00 (Grade A)
    $this->actingAs($dosen1)
        ->post(route('mbkm.seminars.evaluate', $uas), [
            'status' => 'completed',
            'supervisor1_score' => 90,
            'supervisor1_notes' => 'Laporan sangat baik.',
        ])
        ->assertRedirect();

    $this->actingAs($mitra2)
        ->post(route('mbkm.seminars.evaluate', $uas), [
            'status' => 'completed',
            'supervisor2_score' => 84,
            'supervisor2_notes' => 'Kinerja di mitra memuaskan.',
        ])
        ->assertRedirect();

    $this->actingAs($examiner)
        ->post(route('mbkm.seminars.evaluate', $uas), [
            'status' => 'completed',
            'examiner_score' => 81,
            'examiner_notes' => 'Presentasi jelas dan terstruktur.',
        ])
        ->assertRedirect();

    $uas->refresh();
    expect((float) $uas->final_score)->toBe(85.0)
        ->and($uas->final_grade)->toBe('A');

    // Schedule PDF and Berita Acara PDF
    $this->actingAs($kaprodi)
        ->get(route('mbkm.seminars.schedule-pdf', ['stage' => 'uas']))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    $this->actingAs($student)
        ->get(route('mbkm.seminars.berita-acara-pdf', $uas))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});

test('kaprodi can download seminar import template and import seminar schedule excel/csv idempotently', function () {
    $period = AcademicPeriod::create([
        'code' => '20261',
        'name' => '2026/2027 Ganjil',
        'academic_year' => '2026/2027',
        'semester' => 'ganjil',
        'start_date' => '2026-09-01',
        'end_date' => '2027-01-31',
        'is_active' => true,
    ]);

    $kaprodi = User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);
    $examiner = User::factory()->create(['role' => 'dosen', 'name' => 'Bagus Ali Akbar', 'is_active' => true]);
    $student = User::factory()->create(['role' => 'mahasiswa', 'identifier' => 'D1A230999', 'is_active' => true]);

    $reg = MbkmRegistration::create([
        'academic_period_id' => $period->id,
        'student_id' => $student->id,
        'program_type' => 'magang',
        'partner_name' => 'PT Subang Digital',
        'activity_title' => 'Data Analyst Intern',
        'start_date' => '2026-09-01',
        'end_date' => '2026-12-31',
        'status' => MbkmRegistration::STATUS_APPROVED,
    ]);

    $this->actingAs($kaprodi)
        ->get(route('mbkm.seminars.import-template'))
        ->assertOk();

    $this->actingAs($student)
        ->get(route('mbkm.seminars.import-template'))
        ->assertForbidden();

    $csv = implode("\n", [
        'npm,nama_mahasiswa,tahap,tanggal_seminar,jam_mulai,jam_selesai,metode,ruang_atau_link,penguji',
        'D1A230999,Mahasiswa Test,uts,2026-10-28,09:00,10:00,luring,Lab Komputer 2,Bagus Ali Akbar',
        'D1A230999,Mahasiswa Test,uas,2027-01-12,13:30,14:30,daring,https://meet.google.com/uas-999,Bagus Ali Akbar',
    ]);

    $file = UploadedFile::fake()->createWithContent('jadwal-seminar.csv', $csv);

    $this->actingAs($kaprodi)
        ->post(route('mbkm.seminars.import'), [
            'academic_period_id' => $period->id,
            'default_stage' => 'uts',
            'file' => $file,
        ])
        ->assertRedirect(route('mbkm.seminars.index', ['stage' => 'uts']))
        ->assertSessionHas('success');

    expect(\App\Models\MbkmSeminar::where('mbkm_registration_id', $reg->id)->count())->toBe(2);

    $uts = \App\Models\MbkmSeminar::where('mbkm_registration_id', $reg->id)->where('stage', 'uts')->first();
    expect($uts->delivery_mode)->toBe('luring')
        ->and($uts->room_or_link)->toBe('Lab Komputer 2')
        ->and((int) $uts->examiner_id)->toBe($examiner->id);

    // Re-importing same CSV updates idempotently without duplicating rows
    $file2 = UploadedFile::fake()->createWithContent('jadwal-seminar.csv', $csv);
    $this->actingAs($kaprodi)
        ->post(route('mbkm.seminars.import'), [
            'academic_period_id' => $period->id,
            'default_stage' => 'uts',
            'file' => $file2,
        ])
        ->assertRedirect();

    expect(\App\Models\MbkmSeminar::where('mbkm_registration_id', $reg->id)->count())->toBe(2);
});

test('mbkm whatsapp templates are seeded and notifications fire for status, supervisors, mentoring, seminars, and overdue logbooks', function () {
    $period = AcademicPeriod::create([
        'code' => '20261',
        'name' => '2026/2027 Ganjil',
        'academic_year' => '2026/2027',
        'semester' => 'ganjil',
        'start_date' => '2026-09-01',
        'end_date' => '2027-01-31',
        'is_active' => true,
    ]);

    $kaprodi = User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);
    $student = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true, 'phone_number' => '081234560001']);
    $compliantStudent = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true, 'phone_number' => '081234560002']);
    $sup1 = User::factory()->create(['role' => 'dosen', 'is_active' => true, 'phone_number' => '081234560011']);
    $sup2 = User::factory()->create(['role' => 'mitra', 'is_active' => true, 'phone_number' => '081234560012']);
    $examiner = User::factory()->create(['role' => 'dosen', 'is_active' => true, 'phone_number' => '081234560013']);

    // 1. Visiting wa-templates.index seeds all 9 MBKM templates under category MBKM
    $this->actingAs($kaprodi)
        ->get(route('wa-templates.index', ['category' => 'MBKM']))
        ->assertOk()
        ->assertSee('MBKM (9)')
        ->assertSee('mbkm_registration_approved')
        ->assertSee('mbkm_logbook_overdue');

    expect(\App\Models\WaTemplate::where('category', 'MBKM')->count())->toBe(9);

    // Mock WhatsAppService::sendMessage to capture outgoing messages
    $sent = [];
    $waMock = \Mockery::mock(\App\Services\WhatsAppService::class);
    $waMock->shouldReceive('sendMessage')
        ->andReturnUsing(function ($to, $message) use (&$sent) {
            $sent[] = ['to' => $to, 'message' => $message];
            return true;
        });
    app()->instance(\App\Services\WhatsAppService::class, $waMock);

    $reg = MbkmRegistration::create([
        'academic_period_id' => $period->id,
        'student_id' => $student->id,
        'program_type' => 'magang',
        'partner_name' => 'PT Telkom Indonesia',
        'activity_title' => 'Magang Backend Engineer',
        'start_date' => now()->subDays(20)->toDateString(),
        'end_date' => now()->addDays(60)->toDateString(),
        'status' => MbkmRegistration::STATUS_PENDING,
    ]);

    // 2. Review approval & supervisor assignment sends WA to student + P1 + P2
    $this->actingAs($kaprodi)
        ->post(route('mbkm.registrations.review', $reg), [
            'status' => MbkmRegistration::STATUS_APPROVED,
            'supervisor_id' => $sup1->id,
            'supervisor2_id' => $sup2->id,
            'review_notes' => 'Disetujui untuk pelaksanaan magang.',
        ])
        ->assertRedirect(route('mbkm.registrations.show', $reg));

    expect(collect($sent)->pluck('to')->all())
        ->toContain('081234560001', '081234560011', '081234560012');

    // 3. Supervisor scheduling mentoring & Kaprodi scheduling seminar send WA
    $sent = [];
    $this->actingAs($sup1)
        ->post(route('mbkm.mentoring.store'), [
            'mbkm_registration_ids' => [$reg->id],
            'session_date' => now()->addDay()->toDateString(),
            'session_time' => '10:00',
            'topic' => 'Evaluasi Progres Pekan 2',
            'category' => 'progres_kegiatan',
            'delivery_mode' => 'daring',
            'location_or_link' => 'https://meet.google.com/abc-defg-hij',
        ])
        ->assertRedirect(route('mbkm.mentoring.index'));

    $this->actingAs($kaprodi)
        ->post(route('mbkm.seminars.store'), [
            'mbkm_registration_ids' => [$reg->id],
            'stage' => 'uts',
            'seminar_date' => now()->addDay()->toDateString(),
            'start_time' => '13:00',
            'end_time' => '14:00',
            'delivery_mode' => 'luring',
            'room_or_link' => 'Ruang Sidang Fasilkom',
            'examiner_id' => $examiner->id,
        ])
        ->assertRedirect(route('mbkm.seminars.index', ['stage' => 'uts']));

    expect(collect($sent)->pluck('to')->all())
        ->toContain('081234560001', '081234560011', '081234560012', '081234560013');

    // 4. Compliant student with recent logbook is skipped; overdue student gets reminder
    $compliantReg = MbkmRegistration::create([
        'academic_period_id' => $period->id,
        'student_id' => $compliantStudent->id,
        'program_type' => 'magang',
        'partner_name' => 'PT Pos Indonesia',
        'activity_title' => 'Magang UI/UX',
        'start_date' => now()->subDays(20)->toDateString(),
        'end_date' => now()->addDays(60)->toDateString(),
        'status' => MbkmRegistration::STATUS_APPROVED,
    ]);
    \App\Models\MbkmLogbook::create([
        'mbkm_registration_id' => $compliantReg->id,
        'student_id' => $compliantStudent->id,
        'log_date' => now()->subDays(2)->toDateString(),
        'hours' => 8,
        'activity_summary' => 'Membuat wireframe halaman dashboard.',
        'status' => \App\Models\MbkmLogbook::STATUS_PENDING,
    ]);

    $sent = [];
    $this->artisan('app:send-mbkm-reminders', ['--logbook-days' => 7])
        ->assertExitCode(0);

    $overdueRecipients = collect($sent)
        ->filter(fn ($item) => str_contains($item['message'], 'LOGBOOK MBKM'))
        ->pluck('to')
        ->all();

    expect($overdueRecipients)->toContain('081234560001')
        ->not->toContain('081234560002');
});

test('mahasiswa can edit mbkm logbook needing revision while preserving approved supervisor slot', function () {
    $period = AcademicPeriod::create([
        'code' => '20261',
        'name' => '2026/2027 Ganjil',
        'academic_year' => '2026/2027',
        'semester' => 'ganjil',
        'start_date' => '2026-09-01',
        'end_date' => '2027-01-31',
        'is_active' => true,
    ]);

    $student = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true]);
    $sup1 = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $sup2 = User::factory()->create(['role' => 'mitra', 'is_active' => true]);

    $reg = MbkmRegistration::create([
        'academic_period_id' => $period->id,
        'student_id' => $student->id,
        'supervisor_id' => $sup1->id,
        'supervisor2_id' => $sup2->id,
        'mitra_user_id' => $sup2->id,
        'program_type' => 'magang',
        'partner_name' => 'KPU Kabupaten Subang',
        'activity_title' => 'Administrasi Arsip',
        'start_date' => '2026-09-01',
        'end_date' => '2026-12-31',
        'status' => MbkmRegistration::STATUS_APPROVED,
    ]);

    $logbook = MbkmLogbook::create([
        'mbkm_registration_id' => $reg->id,
        'student_id' => $student->id,
        'log_date' => '2026-12-15',
        'start_time' => '08:00',
        'end_time' => '15:00',
        'week_number' => 14,
        'hours' => 7.0,
        'activity_summary' => 'Scan arsip surat masuk',
        'status' => MbkmLogbook::STATUS_PENDING,
    ]);

    // P1 approves, P2 requests revision
    $this->actingAs($sup1)
        ->post(route('mbkm.logbooks.review', $logbook), ['status' => MbkmLogbook::STATUS_APPROVED])
        ->assertRedirect();

    $this->actingAs($sup2)
        ->post(route('mbkm.logbooks.review', $logbook), [
            'status' => MbkmLogbook::STATUS_REVISION,
            'reviewer_notes' => 'tambahkan keterangan',
        ])
        ->assertRedirect();

    expect($logbook->fresh()->status)->toBe(MbkmLogbook::STATUS_REVISION);

    // Student sees Perbaiki button and edits the logbook
    $this->actingAs($student)
        ->get(route('mbkm.registrations.show', $reg))
        ->assertOk()
        ->assertSee('Perbaiki');

    $this->actingAs($student)
        ->put(route('mbkm.logbooks.update', $logbook), [
            'log_date' => '2026-12-15',
            'start_time' => '08:00',
            'end_time' => '16:00',
            'week_number' => 14,
            'activity_summary' => 'Scan arsip surat masuk dan pengelompokan map berkas',
        ])
        ->assertRedirect(route('mbkm.registrations.show', $reg));

    $logbook->refresh();
    expect($logbook->activity_summary)->toBe('Scan arsip surat masuk dan pengelompokan map berkas')
        ->and($logbook->hours)->toBe(8.0)
        ->and($logbook->supervisor1_status)->toBe(MbkmLogbook::STATUS_APPROVED)
        ->and($logbook->supervisor2_status)->toBe(MbkmLogbook::STATUS_PENDING)
        ->and($logbook->status)->toBe(MbkmLogbook::STATUS_PENDING);

    // P2 approves after revision -> fully approved; student can no longer edit
    $this->actingAs($sup2)
        ->post(route('mbkm.logbooks.review', $logbook), ['status' => MbkmLogbook::STATUS_APPROVED])
        ->assertRedirect();

    expect($logbook->fresh()->status)->toBe(MbkmLogbook::STATUS_APPROVED);

    $this->actingAs($student)
        ->put(route('mbkm.logbooks.update', $logbook), [
            'log_date' => '2026-12-15',
            'start_time' => '08:00',
            'end_time' => '15:00',
            'activity_summary' => 'Coba ubah setelah disetujui',
        ])
        ->assertSessionHas('error');

    expect($logbook->fresh()->activity_summary)->toBe('Scan arsip surat masuk dan pengelompokan map berkas');

    // Pembimbing 2 can cancel approval (Batalkan Setujui) -> P2 and aggregate status return to pending
    $this->actingAs($sup2)
        ->post(route('mbkm.logbooks.review', $logbook), [
            'status' => MbkmLogbook::STATUS_PENDING,
            'validator_slot' => 'p2',
        ])
        ->assertRedirect(route('mbkm.registrations.show', $reg));

    $logbook->refresh();
    expect($logbook->supervisor1_status)->toBe(MbkmLogbook::STATUS_APPROVED)
        ->and($logbook->supervisor2_status)->toBe(MbkmLogbook::STATUS_PENDING)
        ->and($logbook->status)->toBe(MbkmLogbook::STATUS_PENDING);
});

test('admin and kaprodi can monitor all mbkm student logbooks while non managers are forbidden', function () {
    $period = AcademicPeriod::create([
        'code' => '20261',
        'name' => '2026/2027 Ganjil',
        'academic_year' => '2026/2027',
        'semester' => 'ganjil',
        'start_date' => '2026-09-01',
        'end_date' => '2027-01-31',
        'is_active' => true,
    ]);

    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $kaprodi = User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);
    $dosen = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $mitra = User::factory()->create(['role' => 'mitra', 'is_active' => true]);
    $student = User::factory()->create([
        'name' => 'Rina Mahasiswa',
        'identifier' => 'D1A239901',
        'role' => 'mahasiswa',
        'is_active' => true,
    ]);

    $reg = MbkmRegistration::create([
        'academic_period_id' => $period->id,
        'student_id' => $student->id,
        'supervisor_id' => $dosen->id,
        'program_type' => 'magang',
        'partner_name' => 'PT Monitor Mandiri',
        'activity_title' => 'Quality Assurance Intern',
        'start_date' => '2026-09-01',
        'end_date' => '2026-12-31',
        'status' => MbkmRegistration::STATUS_APPROVED,
    ]);

    MbkmLogbook::create([
        'mbkm_registration_id' => $reg->id,
        'student_id' => $student->id,
        'log_date' => now()->subDays(2)->toDateString(),
        'start_time' => '08:00',
        'end_time' => '16:00',
        'week_number' => 1,
        'hours' => 8,
        'activity_summary' => 'Melakukan pengujian API modul pembayaran',
        'status' => MbkmLogbook::STATUS_APPROVED,
        'supervisor1_status' => MbkmLogbook::STATUS_APPROVED,
    ]);

    $this->actingAs($student)->get(route('mbkm.logbooks.index'))->assertForbidden();
    $this->actingAs($dosen)->get(route('mbkm.logbooks.index'))->assertForbidden();
    $this->actingAs($mitra)->get(route('mbkm.logbooks.index'))->assertForbidden();

    $this->actingAs($kaprodi)
        ->get(route('mbkm.logbooks.index'))
        ->assertOk()
        ->assertSee('Monitoring Logbook MBKM')
        ->assertSee('Rina Mahasiswa')
        ->assertSee('PT Monitor Mandiri')
        ->assertSee('Melakukan pengujian API modul pembayaran');

    $this->actingAs($admin)
        ->get(route('mbkm.logbooks.index', ['status' => 'approved', 'tab' => 'entries']))
        ->assertOk()
        ->assertSee('Melakukan pengujian API modul pembayaran');
});

test('kaprodi and admin can bulk unapprove logbooks and student can edit again', function () {
    $period = AcademicPeriod::create([
        'code' => '20261',
        'name' => 'Ganjil 2026/2027',
        'academic_year' => '2026/2027',
        'semester' => 'ganjil',
        'start_date' => '2026-09-01',
        'end_date' => '2027-01-31',
        'is_active' => true,
    ]);

    $kaprodi = User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);
    $dosen1 = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $dosen2 = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $student = User::factory()->create([
        'name' => 'Budi Santoso',
        'identifier' => 'D1A239902',
        'role' => 'mahasiswa',
        'is_active' => true,
    ]);

    $reg = MbkmRegistration::create([
        'academic_period_id' => $period->id,
        'student_id' => $student->id,
        'supervisor_id' => $dosen1->id,
        'supervisor2_id' => $dosen2->id,
        'program_type' => 'magang',
        'partner_name' => 'PT Karya Digital',
        'activity_title' => 'Backend Intern',
        'start_date' => '2026-09-01',
        'end_date' => '2026-12-31',
        'status' => MbkmRegistration::STATUS_APPROVED,
    ]);

    $log1 = MbkmLogbook::create([
        'mbkm_registration_id' => $reg->id,
        'student_id' => $student->id,
        'log_date' => '2026-12-10',
        'start_time' => '08:00',
        'end_time' => '16:00',
        'week_number' => 14,
        'hours' => 8,
        'activity_summary' => 'Membuat laporan hari ke-1 (typo)',
        'status' => MbkmLogbook::STATUS_APPROVED,
        'supervisor1_status' => MbkmLogbook::STATUS_APPROVED,
        'supervisor2_status' => MbkmLogbook::STATUS_APPROVED,
    ]);

    $log2 = MbkmLogbook::create([
        'mbkm_registration_id' => $reg->id,
        'student_id' => $student->id,
        'log_date' => '2026-12-11',
        'start_time' => '08:00',
        'end_time' => '16:00',
        'week_number' => 14,
        'hours' => 8,
        'activity_summary' => 'Membuat laporan hari ke-2 (typo)',
        'status' => MbkmLogbook::STATUS_APPROVED,
        'supervisor1_status' => MbkmLogbook::STATUS_APPROVED,
        'supervisor2_status' => MbkmLogbook::STATUS_APPROVED,
    ]);

    // Mahasiswa dan dosen tidak boleh melakukan bulk-unapprove
    $this->actingAs($student)
        ->post(route('mbkm.logbooks.bulk-unapprove'), ['logbook_ids' => [$log1->id, $log2->id]])
        ->assertForbidden();
    $this->actingAs($dosen1)
        ->post(route('mbkm.logbooks.bulk-unapprove'), ['logbook_ids' => [$log1->id, $log2->id]])
        ->assertForbidden();

    // Kaprodi batalkan persetujuan massal
    $this->actingAs($kaprodi)
        ->from(route('mbkm.registrations.show', $reg))
        ->post(route('mbkm.logbooks.bulk-unapprove'), [
            'logbook_ids' => [$log1->id, $log2->id],
            'validator_slot' => 'both',
        ])
        ->assertRedirect(route('mbkm.registrations.show', $reg))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('mbkm_logbooks', [
        'id' => $log1->id,
        'status' => MbkmLogbook::STATUS_PENDING,
        'supervisor1_status' => MbkmLogbook::STATUS_PENDING,
        'supervisor2_status' => MbkmLogbook::STATUS_PENDING,
    ]);
    $this->assertDatabaseHas('mbkm_logbooks', [
        'id' => $log2->id,
        'status' => MbkmLogbook::STATUS_PENDING,
        'supervisor1_status' => MbkmLogbook::STATUS_PENDING,
        'supervisor2_status' => MbkmLogbook::STATUS_PENDING,
    ]);

    // Mahasiswa kini dapat mengedit typo kembali
    $this->actingAs($student)
        ->put(route('mbkm.logbooks.update', $log1), [
            'log_date' => '2026-12-10',
            'start_time' => '08:00',
            'end_time' => '16:00',
            'week_number' => 14,
            'activity_summary' => 'Membuat laporan hari ke-1 (sudah diperbaiki)',
        ])
        ->assertRedirect(route('mbkm.registrations.show', $reg));

    $this->assertDatabaseHas('mbkm_logbooks', [
        'id' => $log1->id,
        'activity_summary' => 'Membuat laporan hari ke-1 (sudah diperbaiki)',
    ]);
});

test('mitra evaluates using 5 criteria rubric with suggestion and auto computes 50/50 conversion scores with dosen p1', function () {
    $period = AcademicPeriod::create([
        'code' => '20261',
        'name' => 'Ganjil 2026/2027',
        'academic_year' => '2026/2027',
        'semester' => 'ganjil',
        'start_date' => '2026-09-01',
        'end_date' => '2027-01-31',
        'is_active' => true,
    ]);

    $dosen1 = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $mitra = User::factory()->create(['role' => 'mitra', 'is_active' => true]);
    $student = User::factory()->create([
        'identifier' => 'D1A239910',
        'role' => 'mahasiswa',
        'is_active' => true,
    ]);

    $reg = MbkmRegistration::create([
        'academic_period_id' => $period->id,
        'student_id' => $student->id,
        'supervisor_id' => $dosen1->id,
        'supervisor2_id' => $mitra->id,
        'mitra_user_id' => $mitra->id,
        'program_type' => 'magang',
        'partner_name' => 'PT Mitra Solusi',
        'activity_title' => 'Sistem Informasi Magang',
        'start_date' => '2026-09-01',
        'end_date' => '2026-12-31',
        'status' => MbkmRegistration::STATUS_APPROVED,
    ]);

    $conv1 = MbkmCourseConversion::create([
        'mbkm_registration_id' => $reg->id,
        'course_code' => 'IF701',
        'course_name' => 'Kerja Praktek',
        'sks' => 4,
    ]);
    $conv2 = MbkmCourseConversion::create([
        'mbkm_registration_id' => $reg->id,
        'course_code' => 'IF702',
        'course_name' => 'Analisis Sistem',
        'sks' => 3,
    ]);

    // Mitra melihat form 5 kriteria (bukan tabel MK konversi)
    $this->actingAs($mitra)
        ->get(route('mbkm.registrations.show', $reg))
        ->assertOk()
        ->assertSee('Integritas (Etika dan moral)')
        ->assertSee('Penyelesaian masalah berbasis Teknologi Informasi')
        ->assertDontSee('Penilaian Dosen Prodi per Mata Kuliah Konversi');

    // Mitra input 5 kriteria -> rata-rata = (90+88+92+85+95)/5 = 90.00
    $this->actingAs($mitra)
        ->post(route('mbkm.registrations.evaluate', $reg), [
            'mitra_criteria' => [
                'integritas' => 90,
                'kedisiplinan' => 88,
                'kerjasama' => 92,
                'analisis_masalah' => 85,
                'penyelesaian_ti' => 95,
            ],
            'mitra_suggestion' => 'Tingkatkan dokumentasi teknis proyek.',
        ])
        ->assertRedirect(route('mbkm.registrations.show', $reg));

    $reg->refresh();
    expect((float) $reg->mitra_score)->toBe(90.0);
    expect($reg->mitra_suggestion)->toBe('Tingkatkan dokumentasi teknis proyek.');
    expect($reg->mitra_evaluation_criteria)->toHaveCount(5);

    // Dosen P1 melihat tabel MK Konversi (bukan form edit 5 kriteria Mitra)
    $this->actingAs($dosen1)
        ->get(route('mbkm.registrations.show', $reg))
        ->assertOk()
        ->assertSee('Penilaian Dosen Prodi per Mata Kuliah Konversi')
        ->assertSee('Kerja Praktek')
        ->assertDontSee('Form Penilaian Pembimbing Lapangan (Mitra)');

    // Dosen P1 input nilai per MK Konversi: 80 dan 84 -> rata-rata P1 = 82.00
    $this->actingAs($dosen1)
        ->post(route('mbkm.registrations.evaluate', $reg), [
            'conversion_p1' => [
                $conv1->id => 80,
                $conv2->id => 84,
            ],
        ])
        ->assertRedirect(route('mbkm.registrations.show', $reg));

    $reg->refresh();
    $conv1->refresh();
    $conv2->refresh();

    expect((float) $reg->supervisor_score)->toBe(82.0);
    expect((float) $reg->final_score)->toBe(86.0);
    // 50% P1 + 50% Mitra(90): conv1 = 85.0 (A), conv2 = 87.0 (A)
    expect((float) $conv1->numeric_score)->toBe(85.0);
    expect($conv1->grade_letter)->toBe('A');
    expect((float) $conv2->numeric_score)->toBe(87.0);
    expect($conv2->grade_letter)->toBe('A');

    // Mitra dan Dosen P1 dapat mencetak Form Penilaian Mitra PDF
    $pdfMitra = $this->actingAs($mitra)
        ->get(route('mbkm.registrations.mitra-evaluation-pdf', $reg))
        ->assertOk();
    expect($pdfMitra->headers->get('Content-Type'))->toContain('application/pdf');

    $pdfDosen = $this->actingAs($dosen1)
        ->get(route('mbkm.registrations.mitra-evaluation-pdf', $reg))
        ->assertOk();
    expect($pdfDosen->headers->get('Content-Type'))->toContain('application/pdf');
});

test('dosen prodi p1 and p2 evaluate via conversion courses with 50/50 average and kaprodi can override final course score', function () {
    $period = AcademicPeriod::create([
        'code' => '20261',
        'name' => 'Ganjil 2026/2027',
        'academic_year' => '2026/2027',
        'semester' => 'ganjil',
        'start_date' => '2026-09-01',
        'end_date' => '2027-01-31',
        'is_active' => true,
    ]);

    $kaprodi = User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);
    $dosen1 = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $dosen2 = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $student = User::factory()->create([
        'identifier' => 'D1A239911',
        'role' => 'mahasiswa',
        'is_active' => true,
    ]);

    $reg = MbkmRegistration::create([
        'academic_period_id' => $period->id,
        'student_id' => $student->id,
        'supervisor_id' => $dosen1->id,
        'supervisor2_id' => $dosen2->id,
        'program_type' => 'kkn_tematik',
        'partner_name' => 'Pemkab Subang',
        'activity_title' => 'KKN Tematik Digital',
        'start_date' => '2026-09-01',
        'end_date' => '2026-12-31',
        'status' => MbkmRegistration::STATUS_APPROVED,
    ]);

    $conv = MbkmCourseConversion::create([
        'mbkm_registration_id' => $reg->id,
        'course_code' => 'IF801',
        'course_name' => 'Pengabdian Masyarakat',
        'sks' => 4,
    ]);

    // P2 adalah Dosen Prodi -> tidak melihat form Mitra 5 kriteria
    $this->actingAs($dosen2)
        ->get(route('mbkm.registrations.show', $reg))
        ->assertOk()
        ->assertSee('Penilaian Dosen Prodi per Mata Kuliah Konversi')
        ->assertDontSee('Form Penilaian Pembimbing Lapangan (Mitra)');

    $this->actingAs($dosen1)
        ->post(route('mbkm.registrations.evaluate', $reg), [
            'conversion_p1' => [$conv->id => 80],
        ])
        ->assertRedirect(route('mbkm.registrations.show', $reg));

    $this->actingAs($dosen2)
        ->post(route('mbkm.registrations.evaluate', $reg), [
            'conversion_p2' => [$conv->id => 90],
        ])
        ->assertRedirect(route('mbkm.registrations.show', $reg));

    $conv->refresh();
    expect((float) $conv->supervisor1_score)->toBe(80.0);
    expect((float) $conv->supervisor2_score)->toBe(90.0);
    expect((float) $conv->numeric_score)->toBe(85.0);
    expect($conv->grade_letter)->toBe('A');

    // Kaprodi dapat menyesuaikan nilai akhir MK secara manual
    $this->actingAs($kaprodi)
        ->put(route('mbkm.conversions.update', $conv), [
            'numeric_score' => 78,
        ])
        ->assertRedirect(route('mbkm.registrations.show', $reg));

    $conv->refresh();
    expect((float) $conv->numeric_score)->toBe(78.0);
    expect($conv->grade_letter)->toBe('B');
});

test('mbkm attendance supports geofence for magang, flexible mode for studi independen, auto logbook on checkout, and pdf export', function () {
    $period = AcademicPeriod::create([
        'code' => '20261',
        'name' => 'Ganjil 2026/2027',
        'academic_year' => '2026/2027',
        'semester' => 'ganjil',
        'start_date' => '2026-09-01',
        'end_date' => '2027-01-31',
        'is_active' => true,
    ]);

    $kaprodi = User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);
    $mitra = User::factory()->create(['role' => 'mitra', 'is_active' => true]);
    $magangStudent = User::factory()->create(['identifier' => 'D1A239920', 'role' => 'mahasiswa', 'is_active' => true]);
    $siStudent = User::factory()->create(['identifier' => 'D1A239921', 'role' => 'mahasiswa', 'is_active' => true]);

    // Kaprodi sets partner coordinates via Leaflet geofence form
    $this->actingAs($kaprodi)
        ->post(route('mbkm.partners.store'), [
            'name' => 'PT Lokasi Kantor',
            'category' => 'Perusahaan/Industri',
            'latitude' => -6.5715000,
            'longitude' => 107.7587000,
            'geofence_radius_m' => 200,
            'is_active' => true,
        ])
        ->assertRedirect(route('mbkm.partners.index'));

    $partner = \App\Models\MbkmPartner::where('name', 'PT Lokasi Kantor')->firstOrFail();
    expect($partner->hasGeofence())->toBeTrue();

    $magangReg = MbkmRegistration::create([
        'academic_period_id' => $period->id,
        'student_id' => $magangStudent->id,
        'mitra_user_id' => $mitra->id,
        'mbkm_partner_id' => $partner->id,
        'program_type' => 'magang',
        'partner_name' => $partner->name,
        'activity_title' => 'Magang Geofence',
        'start_date' => '2026-09-01',
        'end_date' => '2026-12-31',
        'status' => MbkmRegistration::STATUS_APPROVED,
    ]);

    $siReg = MbkmRegistration::create([
        'academic_period_id' => $period->id,
        'student_id' => $siStudent->id,
        'mbkm_partner_id' => $partner->id,
        'program_type' => 'studi_independen',
        'partner_name' => 'Dicoding Academy',
        'activity_title' => 'Studi Independen Remote',
        'start_date' => '2026-09-01',
        'end_date' => '2026-12-31',
        'status' => MbkmRegistration::STATUS_APPROVED,
    ]);

    expect($magangReg->usesGeofenceAttendance())->toBeTrue();
    expect($siReg->usesGeofenceAttendance())->toBeFalse();

    $samplePhoto = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    // Check-in present without photo is rejected
    $this->actingAs($magangStudent)
        ->post(route('mbkm.attendance.check-in', $magangReg), [
            'status' => 'present',
            'latitude' => -6.5850000,
            'longitude' => 107.7587000,
        ])
        ->assertSessionHasErrors('photo_data');

    // 1. Magang check-in OUTSIDE radius -> pending verification
    $this->actingAs($magangStudent)
        ->post(route('mbkm.attendance.check-in', $magangReg), [
            'status' => 'present',
            'latitude' => -6.5850000,
            'longitude' => 107.7587000,
            'location_note' => 'Dinas luar kota',
            'photo_data' => $samplePhoto,
        ])
        ->assertRedirect();

    $magangAtt = \App\Models\MbkmAttendance::where('mbkm_registration_id', $magangReg->id)->firstOrFail();
    expect($magangAtt->verification_status)->toBe('pending');
    expect($magangAtt->check_in_distance_m)->toBeGreaterThan(200);

    // Mitra approves pending attendance
    $this->actingAs($mitra)
        ->post(route('mbkm.attendance.verify', $magangAtt), [
            'verification_status' => 'approved',
        ])
        ->assertRedirect();
    expect($magangAtt->fresh()->verification_status)->toBe('approved');

    // 2. Studi Independen check-in anywhere -> auto-approved, check-out auto-creates logbook
    $this->actingAs($siStudent)
        ->post(route('mbkm.attendance.check-in', $siReg), [
            'status' => 'present',
            'latitude' => -6.2000000,
            'longitude' => 106.8000000,
            'location_note' => 'Coworking Space Jakarta',
            'photo_data' => $samplePhoto,
        ])
        ->assertRedirect();

    $siAtt = \App\Models\MbkmAttendance::where('mbkm_registration_id', $siReg->id)->firstOrFail();
    expect($siAtt->verification_status)->toBe('approved');

    $this->actingAs($siStudent)
        ->post(route('mbkm.attendance.check-out', $siReg), [
            'latitude' => -6.2000000,
            'longitude' => 106.8000000,
            'create_logbook' => 1,
            'activity_summary' => 'Mengerjakan capstone project modul REST API',
        ])
        ->assertRedirect();

    expect($siAtt->fresh()->check_out_at)->not->toBeNull();
    $this->assertDatabaseHas('mbkm_logbooks', [
        'mbkm_registration_id' => $siReg->id,
        'activity_summary' => 'Mengerjakan capstone project modul REST API',
    ]);

    // 3. Kaprodi can override attendance mode & stream attendance PDF
    $this->actingAs($kaprodi)
        ->post(route('mbkm.attendance.mode', $magangReg), ['attendance_mode' => 'flexible'])
        ->assertRedirect();
    expect($magangReg->fresh()->usesGeofenceAttendance())->toBeFalse();

    $pdfRes = $this->actingAs($kaprodi)
        ->get(route('mbkm.registrations.attendance-pdf', $magangReg))
        ->assertOk();
    expect($pdfRes->headers->get('Content-Type'))->toContain('application/pdf');

    // 4. Non-manager (mahasiswa) cannot delete attendance, while kaprodi/admin can
    $this->actingAs($siStudent)
        ->delete(route('mbkm.attendance.destroy', $siAtt))
        ->assertForbidden();

    $this->actingAs($kaprodi)
        ->delete(route('mbkm.attendance.destroy', $siAtt))
        ->assertRedirect();

    $this->assertDatabaseMissing('mbkm_attendances', ['id' => $siAtt->id]);

    // 5. Kaprodi can sync existing logbooks to attendance idempotently (Option 1)
    MbkmLogbook::create([
        'mbkm_registration_id' => $magangReg->id,
        'student_id' => $magangStudent->id,
        'log_date' => '2026-10-05',
        'start_time' => '08:00',
        'end_time' => '16:00',
        'week_number' => 1,
        'hours' => 8,
        'activity_summary' => 'Membuat rancangan antarmuka modul layanan publik',
        'status' => MbkmLogbook::STATUS_APPROVED,
        'reviewed_by' => $kaprodi->id,
        'reviewed_at' => now(),
    ]);

    $this->actingAs($magangStudent)
        ->post(route('mbkm.attendance.sync-logbooks', $magangReg))
        ->assertForbidden();

    $this->actingAs($kaprodi)
        ->post(route('mbkm.attendance.sync-logbooks', $magangReg))
        ->assertRedirect();

    $this->assertDatabaseHas('mbkm_attendances', [
        'mbkm_registration_id' => $magangReg->id,
        'attendance_date' => '2026-10-05 00:00:00',
        'check_in_location_note' => 'Sinkronisasi dari Logbook',
        'verification_status' => \App\Models\MbkmAttendance::VERIFICATION_APPROVED,
    ]);

    // Running sync a second time must not duplicate
    $countBefore = \App\Models\MbkmAttendance::where('mbkm_registration_id', $magangReg->id)->count();
    $this->actingAs($kaprodi)
        ->post(route('mbkm.attendance.sync-logbooks', $magangReg))
        ->assertRedirect();
    expect(\App\Models\MbkmAttendance::where('mbkm_registration_id', $magangReg->id)->count())->toBe($countBefore);

    // 6. Mahasiswa must check-in before submitting today's logbook (Option 2)
    $today = now()->toDateString();
    $this->actingAs($siStudent)
        ->post(route('mbkm.logbooks.store', $siReg), [
            'log_date' => $today,
            'start_time' => '08:00',
            'end_time' => '12:00',
            'activity_summary' => 'Mencoba isi logbook hari ini tanpa absen masuk',
        ])
        ->assertRedirect(route('mbkm.registrations.show', $siReg))
        ->assertSessionHas('error');

    $this->assertDatabaseMissing('mbkm_logbooks', [
        'mbkm_registration_id' => $siReg->id,
        'activity_summary' => 'Mencoba isi logbook hari ini tanpa absen masuk',
    ]);

    // After check-in today, submitting today's logbook succeeds
    $this->actingAs($siStudent)
        ->post(route('mbkm.attendance.check-in', $siReg), [
            'status' => \App\Models\MbkmAttendance::STATUS_PRESENT,
            'latitude' => -6.2000000,
            'longitude' => 106.8000000,
            'photo_data' => $samplePhoto,
        ])
        ->assertRedirect();

    // Clear earlier today's logbook from step 2 so we can test fresh logbook creation + duplicate prevention
    MbkmLogbook::where('mbkm_registration_id', $siReg->id)->whereDate('log_date', $today)->delete();

    $this->actingAs($siStudent)
        ->post(route('mbkm.logbooks.store', $siReg), [
            'log_date' => $today,
            'start_time' => '08:00',
            'end_time' => '12:00',
            'activity_summary' => 'Logbook hari ini setelah absen masuk berhasil',
        ])
        ->assertRedirect(route('mbkm.registrations.show', $siReg))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('mbkm_logbooks', [
        'mbkm_registration_id' => $siReg->id,
        'activity_summary' => 'Logbook hari ini setelah absen masuk berhasil',
    ]);

    // 7. Duplicate logbook entry on the same date is rejected
    $this->actingAs($siStudent)
        ->post(route('mbkm.logbooks.store', $siReg), [
            'log_date' => $today,
            'start_time' => '13:00',
            'end_time' => '17:00',
            'activity_summary' => 'Mencoba input logbook kedua di hari yang sama',
        ])
        ->assertRedirect(route('mbkm.registrations.show', $siReg))
        ->assertSessionHas('error');

    expect(MbkmLogbook::where('mbkm_registration_id', $siReg->id)->whereDate('log_date', $today)->count())->toBe(1);
});

test('kaprodi and admin can generate mbkm certificate pdf with qr verification while non managers are forbidden', function () {
    $period = AcademicPeriod::create([
        'code' => '20261',
        'name' => '2026/2027 Ganjil',
        'academic_year' => '2026/2027',
        'semester' => 'ganjil',
        'start_date' => '2026-09-01',
        'end_date' => '2027-01-31',
        'is_active' => true,
    ]);

    $kaprodi = User::factory()->create(['role' => 'kaprodi', 'name' => 'Kaprodi SI', 'identifier' => '0401018801']);
    $student = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Riska Nuril', 'identifier' => 'D1A230062', 'study_program' => 'Sistem Informasi']);
    $dosen = User::factory()->create(['role' => 'dosen']);

    $reg = MbkmRegistration::create([
        'academic_period_id' => $period->id,
        'student_id' => $student->id,
        'supervisor_id' => $dosen->id,
        'program_type' => 'magang',
        'partner_name' => 'Bawaslu Kabupaten Subang',
        'activity_title' => 'Pengembangan Sistem Informasi Pengawasan',
        'start_date' => '2026-09-14',
        'end_date' => '2027-01-09',
        'status' => MbkmRegistration::STATUS_COMPLETED,
        'final_score' => 91.5,
        'final_grade' => 'A',
    ]);

    MbkmCourseConversion::create([
        'mbkm_registration_id' => $reg->id,
        'course_code' => 'SI-MBKM01',
        'course_name' => 'Kerja Praktik',
        'sks' => 4,
        'final_score' => 91.5,
        'letter_grade' => 'A',
    ]);

    // Pending mahasiswa, dosen & other mahasiswa are forbidden
    $otherStudent = User::factory()->create(['role' => 'mahasiswa']);
    $reg->update(['status' => MbkmRegistration::STATUS_PENDING]);

    $this->actingAs($student)
        ->get(route('mbkm.registrations.certificate-pdf', $reg))
        ->assertForbidden();
    $this->actingAs($dosen)
        ->get(route('mbkm.registrations.certificate-pdf', $reg))
        ->assertForbidden();

    // Approved owner mahasiswa can download certificate PDF while other student cannot
    $reg->update(['status' => MbkmRegistration::STATUS_APPROVED]);

    $this->actingAs($otherStudent)
        ->get(route('mbkm.registrations.certificate-pdf', $reg))
        ->assertForbidden();

    $approvedStudentPdfRes = $this->actingAs($student)
        ->get(route('mbkm.registrations.certificate-pdf', $reg))
        ->assertOk();
    expect($approvedStudentPdfRes->headers->get('Content-Type'))->toContain('application/pdf');

    // Completed owner mahasiswa can also download certificate PDF
    $reg->update(['status' => MbkmRegistration::STATUS_COMPLETED]);

    $studentPdfRes = $this->actingAs($student)
        ->get(route('mbkm.registrations.certificate-pdf', $reg))
        ->assertOk();
    expect($studentPdfRes->headers->get('Content-Type'))->toContain('application/pdf');

    // Kaprodi can stream certificate PDF anytime
    $pdfRes = $this->actingAs($kaprodi)
        ->get(route('mbkm.registrations.certificate-pdf', $reg))
        ->assertOk();
    expect($pdfRes->headers->get('Content-Type'))->toContain('application/pdf');

    // Public verification works for valid HMAC token and rejects forged token
    $sig = strtoupper(substr(hash_hmac('sha256', 'mbkm-cert:' . $reg->id . ':' . $student->id, config('app.key')), 0, 10));
    $validToken = "MBKM-{$reg->id}-{$sig}";

    $this->get(route('mbkm.certificate.verify', $validToken))
        ->assertOk()
        ->assertSee('SERTIFIKAT SAH')
        ->assertSee('Riska Nuril')
        ->assertSee('Kerja Praktik');

    $this->get(route('mbkm.certificate.verify', 'MBKM-99999-DEADBEEF00'))
        ->assertOk()
        ->assertSee('Sertifikat Tidak Valid');
});

test('kaprodi, dosen, and mitra can monitor mbkm attendances, bulk complete registrations, export conversions excel, and view passive student radar', function () {
    $period = AcademicPeriod::create([
        'code' => '20261',
        'name' => '2026/2027 Ganjil',
        'academic_year' => '2026/2027',
        'semester' => 'ganjil',
        'start_date' => '2026-09-01',
        'end_date' => '2027-01-31',
        'is_active' => true,
    ]);

    $kaprodi = User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);
    $dosen = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $mitra = User::factory()->create(['role' => 'mitra', 'is_active' => true]);
    $student = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Pasif Mahasiswa', 'identifier' => 'D1A239999', 'is_active' => true]);

    $reg = MbkmRegistration::create([
        'academic_period_id' => $period->id,
        'student_id' => $student->id,
        'supervisor_id' => $dosen->id,
        'supervisor2_id' => $mitra->id,
        'mitra_user_id' => $mitra->id,
        'program_type' => 'magang',
        'partner_name' => 'PT Uji Coba',
        'activity_title' => 'Magang Monitoring',
        'start_date' => now()->subDays(15)->toDateString(),
        'end_date' => now()->addMonths(3)->toDateString(),
        'status' => MbkmRegistration::STATUS_APPROVED,
    ]);

    MbkmCourseConversion::create([
        'mbkm_registration_id' => $reg->id,
        'course_code' => 'SI-MBKM01',
        'course_name' => 'Kerja Praktik',
        'sks' => 4,
        'final_score' => 88.0,
        'letter_grade' => 'A',
    ]);

    // 1. Attendance monitoring access & Excel export
    $this->actingAs($student)->get(route('mbkm.attendances.index'))->assertForbidden();
    $this->actingAs($kaprodi)->get(route('mbkm.attendances.index'))->assertOk()->assertSee('Monitoring Absensi MBKM')->assertSee('Pasif Mahasiswa');
    $this->actingAs($dosen)->get(route('mbkm.attendances.index'))->assertOk()->assertSee('Pasif Mahasiswa');
    $this->actingAs($mitra)->get(route('mbkm.attendances.index'))->assertOk()->assertSee('Pasif Mahasiswa');

    $attExport = $this->actingAs($kaprodi)->get(route('mbkm.attendances.export'))->assertOk();
    expect($attExport->headers->get('Content-Disposition'))->toContain('.xlsx');

    // 2. Passive student radar shows on Kaprodi & Dosen dashboards
    $this->actingAs($kaprodi)->get(route('mbkm.index'))->assertOk()->assertSee('Radar Mahasiswa Pasif')->assertSee('Pasif Mahasiswa');
    $this->actingAs($dosen)->get(route('mbkm.index'))->assertOk()->assertSee('Radar Mahasiswa Pasif')->assertSee('Pasif Mahasiswa');

    // 3. Export SKS Conversions Excel
    $convExport = $this->actingAs($kaprodi)->get(route('mbkm.export.conversions-excel'))->assertOk();
    expect($convExport->headers->get('Content-Disposition'))->toContain('.xlsx');

    // 4. Bulk complete (mahasiswa forbidden, kaprodi succeeds)
    $this->actingAs($student)
        ->post(route('mbkm.registrations.bulk-complete'), ['registration_ids' => [$reg->id]])
        ->assertForbidden();

    $this->actingAs($kaprodi)
        ->post(route('mbkm.registrations.bulk-complete'), ['registration_ids' => [$reg->id]])
        ->assertRedirect();

    expect($reg->fresh()->status)->toBe(MbkmRegistration::STATUS_COMPLETED);
});

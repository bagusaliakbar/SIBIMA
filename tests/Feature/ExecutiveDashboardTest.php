<?php

use App\Models\AcademicPeriod;
use App\Models\AdvisingSession;
use App\Models\MbkmCourseConversion;
use App\Models\MbkmPartner;
use App\Models\MbkmRegistration;
use App\Models\SatisfactionSurvey;
use App\Models\StudentAcademicSnapshot;
use App\Models\Thesis;
use App\Models\TracerStudyResponse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('admin and kaprodi can access executive dashboard, workload, accreditation, and exports', function () {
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
    $student = User::factory()->create([
        'role' => 'mahasiswa',
        'identifier' => 'D1A230001',
        'is_active' => true,
        'study_program' => 'Sistem Informasi',
        'entry_year' => '2023',
    ]);

    AdvisingSession::create([
        'academic_period_id' => $period->id,
        'student_id' => $student->id,
        'advisor_id' => $dosen->id,
        'session_type' => AdvisingSession::TYPE_MANDATORY,
        'session_date' => now()->toDateString(),
        'study_plan' => 'Rencana studi semester ganjil 2026/2027',
        'status' => 'approved',
    ]);

    StudentAcademicSnapshot::create([
        'academic_period_id' => $period->id,
        'student_id' => $student->id,
        'nim' => $student->identifier,
        'ipk' => 3.55,
        'failed_course_count' => 0,
        'synced_at' => now(),
    ]);

    $reg = MbkmRegistration::create([
        'academic_period_id' => $period->id,
        'student_id' => $student->id,
        'supervisor_id' => $dosen->id,
        'program_type' => 'magang',
        'partner_name' => 'PT Telkom',
        'activity_title' => 'Magang Data Analyst',
        'start_date' => now()->subDays(10)->toDateString(),
        'end_date' => now()->addDays(60)->toDateString(),
        'status' => MbkmRegistration::STATUS_APPROVED,
    ]);

    MbkmCourseConversion::create([
        'mbkm_registration_id' => $reg->id,
        'course_code' => 'SI401',
        'course_name' => 'Praktik Kerja Lapangan',
        'sks' => 20,
    ]);

    TracerStudyResponse::create([
        'user_id' => $student->id,
        'academic_period_id' => $period->id,
        'survey_year' => 2026,
        'nim' => $student->identifier,
        'name' => $student->name,
        'study_program' => 'Sistem Informasi',
        'graduation_year' => 2026,
        'f8' => 1,
        'f502' => 2,
        'f505' => 5500000,
        'f14' => 1,
        'status' => 'approved',
    ]);

    SatisfactionSurvey::create([
        'academic_period_id' => $period->id,
        'survey_year' => 2026,
        'user_id' => $dosen->id,
        'category' => 'dosen',
        'respondent_name' => $dosen->name,
        'score_reliability' => 4,
        'score_responsiveness' => 4,
        'score_assurance' => 4,
        'score_empathy' => 4,
        'score_tangibles' => 4,
    ]);

    MbkmPartner::create([
        'name' => 'PT Mitra Contoh',
        'category' => 'Perusahaan',
        'mou_number' => 'MOU-001',
        'mou_end_date' => now()->addDays(20)->toDateString(),
        'is_active' => true,
    ]);

    Thesis::create([
        'student_id' => $student->id,
        'title' => 'Sistem Informasi Eksekutif',
        'pembimbing1_id' => $dosen->id,
        'status' => 'active',
    ]);

    foreach ([$admin, $kaprodi] as $manager) {
        $this->actingAs($manager)
            ->get(route('portal.index'))
            ->assertOk()
            ->assertSee('Dashboard Eksekutif')
            ->assertSee('href="' . route('portal.switch', 'executive') . '"', false);

        $this->actingAs($manager)
            ->get(route('portal.switch', 'executive'))
            ->assertRedirect(route('executive.index'));

        $this->actingAs($manager)
            ->get(route('executive.index'))
            ->assertOk()
            ->assertSee('Dashboard Eksekutif')
            ->assertSee('Funnel Akademik Lintas Modul')
            ->assertSee($dosen->name);

        $this->actingAs($manager)
            ->get(route('executive.workload'))
            ->assertOk()
            ->assertSee('Matriks Beban Kerja Dosen')
            ->assertSee($dosen->name);

        $this->actingAs($manager)
            ->get(route('executive.accreditation'))
            ->assertOk()
            ->assertSee('Laporan AMI &amp; Akreditasi (LKPS)', false)
            ->assertSee('Export Paket Excel LKPS (5 Sheet)')
            ->assertSee('Partisipasi &amp; Konversi SKS MBKM', false)
            ->assertSee('Capaian Tracer Study &amp; IKU 1', false)
            ->assertSee('Indeks Kepuasan Stakeholder (8 Kategori Standar Akreditasi)')
            ->assertSee('20')
            ->assertSee('PT Mitra Contoh');

        $this->actingAs($manager)
            ->get(route('executive.export.pdf'))
            ->assertOk();

        $this->actingAs($manager)
            ->get(route('executive.export.excel'))
            ->assertOk();
    }
});

test('mahasiswa, dosen, and mitra are forbidden from executive dashboard module', function () {
    $student = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true]);
    $dosen = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $mitra = User::factory()->create(['role' => 'mitra', 'is_active' => true]);

    foreach ([$student, $dosen, $mitra] as $user) {
        $this->actingAs($user)
            ->get(route('portal.index'))
            ->assertOk()
            ->assertDontSee('Dashboard Eksekutif');

        $this->actingAs($user)
            ->get(route('portal.switch', 'executive'))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('executive.index'))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('executive.workload'))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('executive.accreditation'))
            ->assertForbidden();
    }
});

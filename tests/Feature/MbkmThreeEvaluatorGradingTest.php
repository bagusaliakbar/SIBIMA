<?php

namespace Tests\Feature;

use App\Models\AcademicPeriod;
use App\Models\MbkmCourseConversion;
use App\Models\MbkmRegistration;
use App\Models\MbkmSeminar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MbkmThreeEvaluatorGradingTest extends TestCase
{
    use RefreshDatabase;

    public function test_penguji_1_can_grade_per_course_and_weighted_30_40_30_syncs_to_uas_seminar(): void
    {
        $period = AcademicPeriod::create([
            'code' => '20261',
            'name' => '2026/2027 Ganjil',
            'academic_year' => '2026/2027',
            'semester' => 'ganjil',
            'start_date' => now()->subMonth()->toDateString(),
            'end_date' => now()->addMonths(4)->toDateString(),
            'is_active' => true,
        ]);

        $student = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true]);
        $p1 = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
        $mitra = User::factory()->create(['role' => 'mitra', 'is_active' => true]);
        $examiner = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
        $unrelatedDosen = User::factory()->create(['role' => 'dosen', 'is_active' => true]);

        $registration = MbkmRegistration::create([
            'academic_period_id' => $period->id,
            'student_id' => $student->id,
            'program_type' => 'magang',
            'activity_title' => 'Magang Pengembangan Sistem Informasi',
            'partner_name' => 'BPS Subang',
            'start_date' => now()->subMonth()->toDateString(),
            'end_date' => now()->addMonths(3)->toDateString(),
            'supervisor_id' => $p1->id,
            'supervisor2_id' => $mitra->id,
            'mitra_user_id' => $mitra->id,
            'status' => MbkmRegistration::STATUS_APPROVED,
        ]);

        $conv1 = MbkmCourseConversion::create([
            'mbkm_registration_id' => $registration->id,
            'course_code' => 'SI001',
            'course_name' => 'Kerja Praktek',
            'sks' => 3,
        ]);

        $conv2 = MbkmCourseConversion::create([
            'mbkm_registration_id' => $registration->id,
            'course_code' => 'SI002',
            'course_name' => 'Analisis Sistem',
            'sks' => 4,
        ]);

        $uas = MbkmSeminar::create([
            'mbkm_registration_id' => $registration->id,
            'student_id' => $student->id,
            'stage' => MbkmSeminar::STAGE_UAS,
            'seminar_date' => now()->toDateString(),
            'start_time' => '09:00',
            'end_time' => '10:00',
            'delivery_mode' => 'luring',
            'room_or_link' => 'Lab 1',
            'examiner_id' => $examiner->id,
            'status' => MbkmSeminar::STATUS_SCHEDULED,
            'scheduled_by' => $p1->id,
        ]);

        // Unrelated dosen is forbidden
        $this->actingAs($unrelatedDosen)
            ->get(route('mbkm.registrations.show', $registration))
            ->assertForbidden();

        // Mitra submits 5 criteria averaging 80.00
        $this->actingAs($mitra)
            ->post(route('mbkm.registrations.evaluate', $registration), [
                'mitra_criteria' => [
                    'integritas' => 80,
                    'kedisiplinan' => 80,
                    'kerjasama' => 80,
                    'analisis_masalah' => 80,
                    'penyelesaian_ti' => 80,
                ],
            ])
            ->assertRedirect();

        // P1 submits per-course scores: conv1 = 90, conv2 = 70 (avg 80)
        $this->actingAs($p1)
            ->post(route('mbkm.registrations.evaluate', $registration), [
                'conversion_p1' => [
                    $conv1->id => 90,
                    $conv2->id => 70,
                ],
            ])
            ->assertRedirect();

        // Examiner (Penguji 1) can view show page and submit per-course scores: conv1 = 80, conv2 = 100 (avg 90)
        $this->actingAs($examiner)
            ->get(route('mbkm.registrations.show', ['registration' => $registration, 'tab' => 'evaluation']))
            ->assertOk()
            ->assertSee('Penguji 1 (30%)', false)
            ->assertSee('conversion_examiner', false);

        $this->actingAs($examiner)
            ->post(route('mbkm.registrations.evaluate', $registration), [
                'conversion_examiner' => [
                    $conv1->id => 80,
                    $conv2->id => 100,
                ],
            ])
            ->assertRedirect();

        // Verify conv1: 0.30*90 + 0.40*80 + 0.30*80 = 27 + 32 + 24 = 83.00 (A)
        $this->assertEqualsWithDelta(83.00, (float) $conv1->fresh()->numeric_score, 0.01);
        $this->assertSame('A', $conv1->fresh()->grade_letter);

        // Verify conv2: 0.30*70 + 0.40*80 + 0.30*100 = 21 + 32 + 30 = 83.00 (A)
        $this->assertEqualsWithDelta(83.00, (float) $conv2->fresh()->numeric_score, 0.01);
        $this->assertSame('A', $conv2->fresh()->grade_letter);

        // Verify registration summary: P1=80, Mitra=80, Examiner=90 => 0.30*80 + 0.40*80 + 0.30*90 = 83.00
        $freshReg = $registration->fresh();
        $this->assertEqualsWithDelta(80.00, (float) $freshReg->supervisor_score, 0.01);
        $this->assertEqualsWithDelta(80.00, (float) $freshReg->mitra_score, 0.01);
        $this->assertEqualsWithDelta(90.00, (float) $freshReg->examiner_score, 0.01);
        $this->assertEqualsWithDelta(83.00, (float) $freshReg->final_score, 0.01);
        $this->assertSame('A', $freshReg->final_grade);

        // Verify automatic sync to Seminar UAS for Berita Acara PDF
        $freshUas = $uas->fresh();
        $this->assertEqualsWithDelta(80.00, (float) $freshUas->supervisor1_score, 0.01);
        $this->assertEqualsWithDelta(80.00, (float) $freshUas->supervisor2_score, 0.01);
        $this->assertEqualsWithDelta(90.00, (float) $freshUas->examiner_score, 0.01);
        $this->assertEqualsWithDelta(83.00, (float) $freshUas->final_score, 0.01);
        $this->assertSame('A', $freshUas->final_grade);

        // Verify standard A-E grading scale boundaries (no plus/minus)
        $this->assertSame('A', MbkmRegistration::scoreToGrade(84.0));
        $this->assertSame('A', MbkmRegistration::scoreToGrade(80.0));
        $this->assertSame('B', MbkmRegistration::scoreToGrade(79.99));
        $this->assertSame('B', MbkmRegistration::scoreToGrade(70.0));
        $this->assertSame('C', MbkmRegistration::scoreToGrade(60.0));
        $this->assertSame('D', MbkmRegistration::scoreToGrade(50.0));
        $this->assertSame('E', MbkmRegistration::scoreToGrade(49.99));

        // Verify Berita Acara PDF endpoint responds OK
        $this->actingAs($examiner)
            ->get(route('mbkm.seminars.berita-acara-pdf', $uas))
            ->assertOk();
    }

    public function test_kaprodi_and_admin_can_reset_mbkm_evaluation_scores_by_scope_and_non_managers_are_forbidden(): void
    {
        $period = AcademicPeriod::create([
            'code' => '20262',
            'name' => '2026/2027 Genap',
            'academic_year' => '2026/2027',
            'semester' => 'genap',
            'start_date' => now()->subMonth()->toDateString(),
            'end_date' => now()->addMonths(4)->toDateString(),
            'is_active' => true,
        ]);

        $student = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true]);
        $p1 = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
        $mitra = User::factory()->create(['role' => 'mitra', 'is_active' => true]);
        $examiner = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
        $kaprodi = User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $registration = MbkmRegistration::create([
            'academic_period_id' => $period->id,
            'student_id' => $student->id,
            'supervisor_id' => $p1->id,
            'supervisor2_id' => $mitra->id,
            'mitra_user_id' => $mitra->id,
            'program_type' => 'magang',
            'partner_name' => 'PT Uji Reset',
            'activity_title' => 'Magang Reset Nilai',
            'start_date' => now()->subMonth()->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
            'status' => MbkmRegistration::STATUS_APPROVED,
            'supervisor_score' => 90,
            'mitra_score' => 80,
            'mitra_evaluation_criteria' => ['integritas' => 80, 'kedisiplinan' => 80, 'kerjasama' => 80, 'analisis_masalah' => 80, 'penyelesaian_ti' => 80],
            'mitra_suggestion' => 'Sangat baik',
            'examiner_score' => 70,
            'evaluation_notes' => 'Catatan awal',
        ]);
        $registration->recalculateFinalScore();
        $registration->save();

        $conv = MbkmCourseConversion::create([
            'mbkm_registration_id' => $registration->id,
            'course_code' => 'MK101',
            'course_name' => 'Praktik Industri',
            'sks' => 4,
            'supervisor1_score' => 90,
            'examiner_score' => 70,
        ]);
        $conv->recalculateScore($registration);
        $conv->save();

        $uas = MbkmSeminar::create([
            'mbkm_registration_id' => $registration->id,
            'student_id' => $student->id,
            'stage' => MbkmSeminar::STAGE_UAS,
            'seminar_date' => now()->toDateString(),
            'delivery_mode' => 'luring',
            'examiner_id' => $examiner->id,
            'status' => MbkmSeminar::STATUS_COMPLETED,
        ]);
        $registration->syncScoresToUasSeminar(true);

        // Non-managers are forbidden
        foreach ([$p1, $mitra, $student] as $unauthorized) {
            $this->actingAs($unauthorized)
                ->post(route('mbkm.registrations.reset-evaluation', $registration), ['scope' => 'all'])
                ->assertForbidden();
        }

        // Kaprodi resets examiner score only
        $this->actingAs($kaprodi)
            ->post(route('mbkm.registrations.reset-evaluation', $registration), ['scope' => 'examiner'])
            ->assertRedirect(route('mbkm.registrations.show', ['registration' => $registration, 'tab' => 'evaluation']));

        $freshReg = $registration->fresh();
        $freshConv = $conv->fresh();
        $freshUas = $uas->fresh();

        $this->assertEqualsWithDelta(90.00, (float) $freshReg->supervisor_score, 0.01);
        $this->assertEqualsWithDelta(80.00, (float) $freshReg->mitra_score, 0.01);
        $this->assertNull($freshReg->examiner_score);
        $this->assertNotNull($freshReg->final_score);
        $this->assertNull($freshConv->examiner_score);
        $this->assertEqualsWithDelta(90.00, (float) $freshConv->supervisor1_score, 0.01);
        $this->assertNull($freshUas->examiner_score);
        $this->assertEqualsWithDelta(90.00, (float) $freshUas->supervisor1_score, 0.01);
        $this->assertEqualsWithDelta(80.00, (float) $freshUas->supervisor2_score, 0.01);

        // Admin resets all scores
        $this->actingAs($admin)
            ->post(route('mbkm.registrations.reset-evaluation', $registration), ['scope' => 'all'])
            ->assertRedirect(route('mbkm.registrations.show', ['registration' => $registration, 'tab' => 'evaluation']));

        $freshReg = $registration->fresh();
        $freshConv = $conv->fresh();
        $freshUas = $uas->fresh();

        $this->assertNull($freshReg->supervisor_score);
        $this->assertNull($freshReg->mitra_score);
        $this->assertNull($freshReg->mitra_evaluation_criteria);
        $this->assertNull($freshReg->mitra_suggestion);
        $this->assertNull($freshReg->examiner_score);
        $this->assertNull($freshReg->evaluation_notes);
        $this->assertNull($freshReg->final_score);
        $this->assertNull($freshReg->final_grade);

        $this->assertNull($freshConv->supervisor1_score);
        $this->assertNull($freshConv->supervisor2_score);
        $this->assertNull($freshConv->examiner_score);
        $this->assertNull($freshConv->numeric_score);
        $this->assertNull($freshConv->grade_letter);

        $this->assertNull($freshUas->supervisor1_score);
        $this->assertNull($freshUas->supervisor2_score);
        $this->assertNull($freshUas->examiner_score);
        $this->assertNull($freshUas->final_score);
        $this->assertNull($freshUas->final_grade);
    }
}

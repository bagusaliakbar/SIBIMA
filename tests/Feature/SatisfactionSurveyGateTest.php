<?php

namespace Tests\Feature;

use App\Models\AcademicPeriod;
use App\Models\SatisfactionSurvey;
use App\Models\SatisfactionSurveyQuestion;
use App\Models\Setting;
use App\Models\Thesis;
use App\Models\User;
use App\Models\Wave;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SatisfactionSurveyGateTest extends TestCase
{
    use RefreshDatabase;

    private AcademicPeriod $period;
    private Wave $wave;
    private User $kaprodi;
    private User $dosen1;
    private User $dosen2;
    private User $student;
    private Thesis $thesis;

    protected function setUp(): void
    {
        parent::setUp();

        $this->period = AcademicPeriod::create([
            'code' => '20261',
            'name' => '2026/2027 Ganjil',
            'academic_year' => '2026/2027',
            'semester' => 'ganjil',
            'start_date' => '2026-09-01',
            'end_date' => '2027-01-31',
            'is_active' => true,
        ]);

        $this->wave = Wave::create([
            'name' => 'Gelombang 1',
            'is_active' => true,
            'start_date' => now()->subDay(),
            'end_date' => now()->addMonth(),
        ]);

        $this->kaprodi = User::factory()->create(['role' => 'kaprodi', 'name' => 'Kaprodi']);
        $this->dosen1 = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen P1']);
        $this->dosen2 = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen P2']);
        $this->student = User::factory()->create(['role' => 'mahasiswa', 'entry_year' => 2023, 'identifier' => 'D1A230099']);

        $this->thesis = Thesis::create([
            'student_id' => $this->student->id,
            'pembimbing1_id' => $this->dosen1->id,
            'pembimbing2_id' => $this->dosen2->id,
            'title' => 'Sistem Uji Gate Survei',
            'status' => 'active',
            'acc_up_p1' => true,
            'acc_up_p2' => true,
            'acc_sidang_p1' => true,
            'acc_sidang_p2' => true,
        ]);

        SatisfactionSurveyQuestion::create([
            'category' => 'mahasiswa',
            'section_title' => 'Umum',
            'question_key' => 'mhs_q1',
            'question_text' => 'Bagaimana kepuasan layanan kemahasiswaan?',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        SatisfactionSurveyQuestion::create([
            'category' => 'mahasiswa_pendidikan',
            'section_title' => 'Pendidikan',
            'question_key' => 'mhsp_q1',
            'question_text' => 'Bagaimana kepuasan proses pendidikan?',
            'sort_order' => 1,
            'is_active' => true,
        ]);
    }

    public function test_student_is_gated_on_seminar_and_defense_until_both_surveys_completed(): void
    {
        $this->actingAs($this->student)
            ->get(route('seminar-applications.index'))
            ->assertOk()
            ->assertSee('Prasyarat Wajib: Survei Kepuasan Mahasiswa')
            ->assertDontSee('Form Pendaftaran Seminar Proposal');

        $this->actingAs($this->student)
            ->get(route('thesis-defense-applications.index'))
            ->assertOk()
            ->assertSee('Prasyarat Wajib: Survei Kepuasan Mahasiswa')
            ->assertDontSee('Form Pendaftaran Sidang Skripsi');

        $this->actingAs($this->student)
            ->post(route('seminar-applications.store'), [])
            ->assertRedirect(route('seminar-applications.index'))
            ->assertSessionHas('error');

        $this->actingAs($this->student)
            ->post(route('thesis-defense-applications.store'), [])
            ->assertRedirect(route('thesis-defense-applications.index'))
            ->assertSessionHas('error');
    }

    public function test_completing_both_surveys_auto_returns_and_unlocks_both_forms(): void
    {
        $mhsAnswers = SatisfactionSurveyQuestion::groupedActiveForCategory('mahasiswa')
            ->flatten(1)
            ->mapWithKeys(fn ($q) => [$q->question_key => 4])
            ->all();

        // First survey redirects straight to the second survey with return_to preserved
        $this->actingAs($this->student)
            ->post(route('tracer-study.satisfaction.submit', 'mahasiswa'), [
                'return_to' => 'seminar',
                'answers' => $mhsAnswers,
            ])
            ->assertRedirect(route('tracer-study.satisfaction.form', [
                'category' => 'mahasiswa_pendidikan',
                'return_to' => 'seminar',
            ]));

        $mhspAnswers = SatisfactionSurveyQuestion::groupedActiveForCategory('mahasiswa_pendidikan')
            ->flatten(1)
            ->mapWithKeys(fn ($q) => [$q->question_key => 4])
            ->all();

        // Second survey redirects straight back to seminar registration
        $this->actingAs($this->student)
            ->post(route('tracer-study.satisfaction.submit', 'mahasiswa_pendidikan'), [
                'return_to' => 'seminar',
                'answers' => $mhspAnswers,
            ])
            ->assertRedirect(route('seminar-applications.index'));

        // Both seminar AND defense forms are now unlocked in the same active period
        $this->actingAs($this->student)
            ->get(route('seminar-applications.index'))
            ->assertOk()
            ->assertSee('Form Pendaftaran Seminar Proposal');

        $this->actingAs($this->student)
            ->get(route('thesis-defense-applications.index'))
            ->assertOk()
            ->assertSee('Form Pendaftaran Sidang Skripsi');

        $counts = SatisfactionSurvey::getStudentSurveyCountsForUsers([$this->student->id], $this->period);
        $this->assertSame(2, $counts[$this->student->id] ?? 0);
    }

    public function test_kaprodi_can_toggle_survey_gate_off_and_unlock_forms(): void
    {
        $this->assertTrue(SatisfactionSurvey::isSeminarDefenseGateEnabled());

        $this->actingAs($this->kaprodi)
            ->post(route('tracer-study.manage-surveys.toggle-seminar-defense-gate'))
            ->assertRedirect();

        $this->assertFalse((bool) Setting::get('require_survey_before_seminar_defense'));
        $this->assertFalse(SatisfactionSurvey::isSeminarDefenseGateEnabled());

        $this->actingAs($this->student)
            ->get(route('seminar-applications.index'))
            ->assertOk()
            ->assertSee('Form Pendaftaran Seminar Proposal');
    }
}

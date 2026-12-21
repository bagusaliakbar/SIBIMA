<?php

namespace Tests\Feature;

use App\Models\AcademicPeriod;
use App\Models\CapstoneMentoringLog;
use App\Models\CapstoneProject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CapstoneProjectTest extends TestCase
{
    use RefreshDatabase;

    private AcademicPeriod $period;
    private User $kaprodi;
    private User $dosen;
    private User $sem4;
    private User $sem5a;
    private User $sem5b;
    private User $sem7;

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

        // For 2026/2027 Ganjil:
        // entry_year 2025 => Sem 3, 2024 => Sem 5, 2023 => Sem 7
        $this->kaprodi = User::factory()->create(['role' => 'kaprodi', 'name' => 'Kaprodi Test']);
        $this->dosen = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen Pembimbing']);
        $this->sem4 = User::factory()->create(['role' => 'mahasiswa', 'entry_year' => 2025, 'identifier' => 'D1A250001']);
        $this->sem5a = User::factory()->create(['role' => 'mahasiswa', 'entry_year' => 2024, 'identifier' => 'D1A240001']);
        $this->sem5b = User::factory()->create(['role' => 'mahasiswa', 'entry_year' => 2024, 'identifier' => 'D1A240002']);
        $this->sem7 = User::factory()->create(['role' => 'mahasiswa', 'entry_year' => 2023, 'identifier' => 'D1A230001']);
    }

    public function test_non_semester_5_student_is_locked_on_portal_and_routes(): void
    {
        $this->assertFalse($this->sem4->isCapstoneEligible($this->period));
        $this->assertFalse($this->sem7->isCapstoneEligible($this->period));

        $this->actingAs($this->sem4)
            ->get(route('portal.index'))
            ->assertOk()
            ->assertSee('Khusus Semester 5');

        $this->actingAs($this->sem4)
            ->get(route('portal.switch', 'capstone'))
            ->assertRedirect(route('portal.index'))
            ->assertSessionHas('capstone_locked', true);

        $this->actingAs($this->sem7)
            ->get(route('capstone.index'))
            ->assertRedirect(route('portal.index'))
            ->assertSessionHas('capstone_locked', true);
    }

    public function test_semester_5_student_can_access_create_team_and_submit_log(): void
    {
        $this->assertTrue($this->sem5a->isCapstoneEligible($this->period));

        $this->actingAs($this->sem5a)
            ->get(route('portal.switch', 'capstone'))
            ->assertRedirect(route('capstone.index'));

        $this->actingAs($this->sem5a)
            ->post(route('capstone.projects.store'), [
                'team_name' => 'Tim Alpha',
                'title' => 'Sistem Smart Campus',
                'category' => 'Aplikasi Web',
                'member_ids' => [$this->sem5b->id],
            ])
            ->assertRedirect();

        $project = CapstoneProject::firstOrFail();
        $this->assertSame('Tim Alpha', $project->team_name);
        $this->assertFalse($project->is_legacy);
        $this->assertCount(2, $project->members);

        $this->actingAs($this->sem5a)
            ->post(route('capstone.logs.store', $project), [
                'session_date' => '2026-10-10',
                'milestone' => 'proposal',
                'topic' => 'Review proposal awal',
                'progress_notes' => 'Draft bab 1-3 selesai.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('capstone_mentoring_logs', [
            'capstone_project_id' => $project->id,
            'topic' => 'Review proposal awal',
            'status' => CapstoneMentoringLog::STATUS_PENDING,
        ]);
    }

    public function test_legacy_entry_by_kaprodi_unlocks_semester_above_5_student_and_supports_grading(): void
    {
        $this->assertFalse($this->sem7->isCapstoneEligible($this->period));

        $this->actingAs($this->kaprodi)
            ->post(route('capstone.projects.store'), [
                'team_name' => 'Tim Legacy 2023',
                'title' => 'Aplikasi Monitoring UMKM',
                'category' => 'Sistem Informasi',
                'is_legacy' => '1',
                'status' => CapstoneProject::STATUS_ACTIVE,
                'supervisor_id' => $this->dosen->id,
                'member_ids' => [$this->sem7->id],
                'leader_id' => $this->sem7->id,
            ])
            ->assertRedirect();

        $project = CapstoneProject::firstOrFail();
        $this->assertTrue($project->is_legacy);

        // Sem > 5 student is now automatically unlocked via Option B!
        $this->assertTrue($this->sem7->fresh()->isCapstoneEligible($this->period));
        $this->actingAs($this->sem7)
            ->get(route('capstone.projects.show', $project))
            ->assertOk()
            ->assertSee('Aplikasi Monitoring UMKM');

        // Student logs mentoring, supervisor approves and grades
        $this->actingAs($this->sem7)
            ->post(route('capstone.logs.store', $project), [
                'session_date' => '2026-10-15',
                'milestone' => 'final',
                'topic' => 'Final demo',
                'progress_notes' => 'Seluruh fitur selesai.',
            ])
            ->assertRedirect();

        $log = CapstoneMentoringLog::firstOrFail();

        $this->actingAs($this->dosen)
            ->post(route('capstone.mentoring.review', $log), [
                'status' => CapstoneMentoringLog::STATUS_APPROVED,
                'supervisor_feedback' => 'Siap sidang demo.',
            ])
            ->assertRedirect();

        $member = $project->members()->firstOrFail();

        $this->actingAs($this->dosen)
            ->post(route('capstone.projects.evaluate', $project), [
                'final_score' => 88,
                'evaluation_notes' => 'Sangat baik',
                'mark_completed' => '1',
                'member_scores' => [
                    $member->id => 90,
                ],
            ])
            ->assertRedirect();

        $project->refresh();
        $this->assertSame(CapstoneProject::STATUS_COMPLETED, $project->status);
        $this->assertSame('A', $project->final_grade);
        $this->assertSame('A', $member->fresh()->individual_grade);
    }
}

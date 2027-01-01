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
    private User $sem6a;
    private User $sem6b;
    private User $sem8;

    protected function setUp(): void
    {
        parent::setUp();

        $this->period = AcademicPeriod::create([
            'code' => '20262',
            'name' => '2026/2027 Genap',
            'academic_year' => '2026/2027',
            'semester' => 'genap',
            'start_date' => '2027-02-01',
            'end_date' => '2027-07-31',
            'is_active' => true,
        ]);

        // For 2026/2027 Genap:
        // entry_year 2025 => Sem 4, 2024 => Sem 6, 2023 => Sem 8
        $this->kaprodi = User::factory()->create(['role' => 'kaprodi', 'name' => 'Kaprodi Test']);
        $this->dosen = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen Pembimbing']);
        $this->sem4 = User::factory()->create(['role' => 'mahasiswa', 'entry_year' => 2025, 'identifier' => 'D1A250001']);
        $this->sem6a = User::factory()->create(['role' => 'mahasiswa', 'entry_year' => 2024, 'identifier' => 'D1A240001']);
        $this->sem6b = User::factory()->create(['role' => 'mahasiswa', 'entry_year' => 2024, 'identifier' => 'D1A240002']);
        $this->sem8 = User::factory()->create(['role' => 'mahasiswa', 'entry_year' => 2023, 'identifier' => 'D1A230001']);
    }

    public function test_non_semester_6_student_is_locked_on_portal_and_routes(): void
    {
        $this->assertFalse($this->sem4->isCapstoneEligible($this->period));
        $this->assertFalse($this->sem8->isCapstoneEligible($this->period));

        $this->actingAs($this->sem4)
            ->get(route('portal.index'))
            ->assertOk()
            ->assertSee('Khusus Semester 6');

        $this->actingAs($this->sem4)
            ->get(route('portal.switch', 'capstone'))
            ->assertRedirect(route('portal.index'))
            ->assertSessionHas('capstone_locked', true);

        $this->actingAs($this->sem8)
            ->get(route('capstone.index'))
            ->assertRedirect(route('portal.index'))
            ->assertSessionHas('capstone_locked', true);
    }

    public function test_semester_6_student_can_access_create_team_and_submit_log(): void
    {
        $this->assertTrue($this->sem6a->isCapstoneEligible($this->period));

        $this->actingAs($this->sem6a)
            ->get(route('portal.switch', 'capstone'))
            ->assertRedirect(route('capstone.index'));

        $this->actingAs($this->sem6a)
            ->post(route('capstone.projects.store'), [
                'team_name' => 'Tim Alpha',
                'title' => 'Sistem Smart Campus',
                'category' => 'Aplikasi Web',
                'member_ids' => [$this->sem6b->id],
            ])
            ->assertRedirect();

        $project = CapstoneProject::firstOrFail();
        $this->assertSame('Tim Alpha', $project->team_name);
        $this->assertFalse($project->is_legacy);
        $this->assertCount(2, $project->members);

        $this->actingAs($this->sem6a)
            ->post(route('capstone.logs.store', $project), [
                'session_date' => '2027-03-10',
                'milestone' => 'proposal',
                'topic' => 'Review proposal awal',
                'progress_notes' => 'Draft bab 1-3 selesai.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('capstone_mentoring_logs', [
            'capstone_project_id' => $project->id,
            'topic' => 'Review proposal awal',
            'status' => CapstoneMentoringLog::STATUS_APPROVED,
        ]);
    }

    public function test_legacy_entry_by_kaprodi_unlocks_semester_above_6_student_and_supports_grading(): void
    {
        $this->assertFalse($this->sem8->isCapstoneEligible($this->period));

        $this->actingAs($this->kaprodi)
            ->post(route('capstone.projects.store'), [
                'team_name' => 'Tim Legacy 2023',
                'title' => 'Aplikasi Monitoring UMKM',
                'category' => 'Sistem Informasi',
                'is_legacy' => '1',
                'status' => CapstoneProject::STATUS_ACTIVE,
                'supervisor_id' => $this->dosen->id,
                'member_ids' => [$this->sem8->id],
                'leader_id' => $this->sem8->id,
            ])
            ->assertRedirect();

        $project = CapstoneProject::firstOrFail();
        $this->assertTrue($project->is_legacy);

        // Sem > 6 student is now automatically unlocked via Option B!
        $this->assertTrue($this->sem8->fresh()->isCapstoneEligible($this->period));

        // Students are redirected away from standalone projects.show to dedicated menus
        $this->actingAs($this->sem8)
            ->get(route('capstone.projects.show', $project))
            ->assertRedirect(route('capstone.groups.index'));

        $this->actingAs($this->sem8)
            ->get(route('capstone.projects.show', ['project' => $project, 'tab' => 'logs']))
            ->assertRedirect(route('capstone.mentoring.index'));

        $this->actingAs($this->sem8)
            ->get(route('capstone.projects.show', ['project' => $project, 'tab' => 'evaluation']))
            ->assertRedirect(route('capstone.evaluations.index'));

        // Student sees log input form on Log Bimbingan menu, deliverables only on Luaran Capstone, and grades on Penilaian Capstone
        $this->actingAs($this->sem8)
            ->get(route('capstone.mentoring.index'))
            ->assertOk()
            ->assertSee('Tambah Log Bimbingan');

        $this->actingAs($this->sem8)
            ->get(route('capstone.deliverables.index'))
            ->assertOk()
            ->assertSee('Luaran Capstone')
            ->assertSee('Aplikasi Monitoring UMKM')
            ->assertSee('Daftar Output Capstone (Wajib)')
            ->assertDontSee('Simpan Penilaian');

        $this->actingAs($this->sem8)
            ->get(route('capstone.evaluations.index'))
            ->assertOk()
            ->assertSee('Penilaian Capstone')
            ->assertSee('Capstone Project')
            ->assertSee('APSI Lanjut')
            ->assertSee('Workshop Pemrograman')
            ->assertDontSee('Simpan Penilaian');

        // Legacy URL redirects cleanly to Luaran Capstone
        $this->actingAs($this->sem8)
            ->get('/capstone/luaran-penilaian')
            ->assertRedirect('/capstone/luaran');

        // Student CANNOT submit partial deliverables (all 10 outputs are required)
        $this->actingAs($this->sem8)
            ->put(route('capstone.projects.deliverables', $project), [
                'repo_url' => 'https://github.com/example/umkm',
                'final_report_url' => 'https://drive.google.com/file/d/123',
            ])
            ->assertSessionHasErrors([
                'proposal_url',
                'prototype_url',
                'testing_doc_url',
                'user_guide_url',
                'article_doc_url',
                'loa_doc_url',
                'journal_url',
                'partner_letter_url',
            ]);

        // Student can update deliverables once all 10 required links are provided
        $this->actingAs($this->sem8)
            ->put(route('capstone.projects.deliverables', $project), [
                'proposal_url' => 'https://drive.google.com/file/d/01-analisis',
                'repo_url' => 'https://github.com/example/umkm',
                'prototype_url' => 'https://drive.google.com/file/d/03-figma',
                'testing_doc_url' => 'https://drive.google.com/file/d/04-pengujian',
                'user_guide_url' => 'https://drive.google.com/file/d/05-user-guide',
                'final_report_url' => 'https://drive.google.com/file/d/06-laporan-akhir',
                'article_doc_url' => 'https://drive.google.com/file/d/07-artikel',
                'loa_doc_url' => 'https://drive.google.com/file/d/08-loa',
                'journal_url' => 'https://drive.google.com/file/d/09-jurnal',
                'partner_letter_url' => 'https://drive.google.com/file/d/10-surat-mitra',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(10, $project->fresh()->filledDeliverablesCount());

        // Student logs mentoring, supervisor approves and grades
        $this->actingAs($this->sem8)
            ->post(route('capstone.logs.store', $project), [
                'session_date' => '2027-03-15',
                'milestone' => 'final',
                'topic' => 'Final demo',
                'progress_notes' => 'Seluruh fitur selesai.',
            ])
            ->assertRedirect();

        $log = CapstoneMentoringLog::firstOrFail();

        \App\Models\CapstoneLecturer::create([
            'dosen_id' => $this->dosen->id,
            'course_key' => \App\Models\CapstoneEvaluation::COURSE_CAPSTONE,
            'assigned_by' => $this->kaprodi->id,
            'is_active' => true,
        ]);

        $this->actingAs($this->dosen)
            ->post(route('capstone.mentoring.review', $log), [
                'status' => CapstoneMentoringLog::STATUS_APPROVED,
                'supervisor_feedback' => 'Siap sidang demo.',
            ])
            ->assertRedirect();

        $member = $project->members()->firstOrFail();

        $this->actingAs($this->dosen)
            ->get(route('capstone.evaluations.index', ['project_id' => $project->id]))
            ->assertOk()
            ->assertSee('Penilaian Capstone')
            ->assertSee('Simpan Penilaian');

        $this->actingAs($this->dosen)
            ->get(route('capstone.deliverables.index', ['project_id' => $project->id]))
            ->assertOk()
            ->assertSee('Luaran Capstone')
            ->assertDontSee('Simpan Penilaian');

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

    public function test_student_can_submit_and_update_role_interest_and_kaprodi_sees_recap(): void
    {
        $this->actingAs($this->sem6a)
            ->get(route('capstone.role-interest.index'))
            ->assertOk()
            ->assertSee('Minat Peran Mahasiswa')
            ->assertSee('hanya dapat diisi 1 kali')
            ->assertSee('Programmer / Developer')
            ->assertSee('Keahlian Teknis Koding');

        // Store initial response (locks automatically)
        $this->actingAs($this->sem6a)
            ->post(route('capstone.role-interest.store'), [
                'full_name' => 'Mahasiswa Uji',
                'npm' => 'D1A240001',
                'email' => 'uji@unsub.ac.id',
                'whatsapp' => '081234567890',
                'preferred_role' => 'programmer',
                'skill_coding' => 5,
                'skill_project_manager' => 3,
                'skill_analyst' => 4,
                'skill_uiux' => 2,
                'has_it_experience' => '1',
                'experience_role' => 'Backend Developer proyek kampus',
            ])
            ->assertRedirect(route('capstone.role-interest.index'))
            ->assertSessionHas('success');

        $interest = \App\Models\CapstoneRoleInterest::where('student_id', $this->sem6a->id)->firstOrFail();

        $this->assertDatabaseHas('capstone_role_interests', [
            'id' => $interest->id,
            'student_id' => $this->sem6a->id,
            'preferred_role' => 'programmer',
            'skill_coding' => 5,
            'has_it_experience' => 1,
            'experience_role' => 'Backend Developer proyek kampus',
            'is_unlocked' => 0,
        ]);

        // Student sees locked summary & reopen request card
        $this->actingAs($this->sem6a)
            ->get(route('capstone.role-interest.index'))
            ->assertOk()
            ->assertSee('Terkunci')
            ->assertSee('Ajukan Buka Kunci ke Dosen / Kaprodi');

        // Direct update while locked is blocked
        $this->actingAs($this->sem6a)
            ->post(route('capstone.role-interest.store'), [
                'full_name' => 'Mahasiswa Uji',
                'npm' => 'D1A240001',
                'email' => 'uji@unsub.ac.id',
                'whatsapp' => '081234567899',
                'preferred_role' => 'project_manager',
                'skill_coding' => 4,
                'skill_project_manager' => 5,
                'skill_analyst' => 4,
                'skill_uiux' => 3,
                'has_it_experience' => '0',
            ])
            ->assertRedirect(route('capstone.role-interest.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('capstone_role_interests', [
            'id' => $interest->id,
            'preferred_role' => 'programmer',
        ]);

        // Student cannot unlock own submission
        $this->actingAs($this->sem6a)
            ->post(route('capstone.role-interest.unlock', $interest))
            ->assertForbidden();

        // Student submits reopen request
        $this->actingAs($this->sem6a)
            ->post(route('capstone.role-interest.request-reopen'), [
                'reopen_reason' => 'Salah memilih peran utama saat pengisian pertama.',
            ])
            ->assertRedirect(route('capstone.role-interest.index'))
            ->assertSessionHas('success');

        $interest->refresh();
        $this->assertNotNull($interest->reopen_requested_at);
        $this->assertSame('Salah memilih peran utama saat pengisian pertama.', $interest->reopen_reason);

        // Plot dosen so dosen can review & unlock
        \App\Models\CapstoneLecturer::create([
            'dosen_id' => $this->dosen->id,
            'course_key' => \App\Models\CapstoneEvaluation::COURSE_CAPSTONE,
            'assigned_by' => $this->kaprodi->id,
            'is_active' => true,
        ]);

        $this->actingAs($this->dosen)
            ->get(route('capstone.role-interest.index'))
            ->assertOk()
            ->assertSee('Ajukan Buka Kunci')
            ->assertSee('Setujui Buka');

        $this->actingAs($this->dosen)
            ->post(route('capstone.role-interest.unlock', $interest))
            ->assertRedirect(route('capstone.role-interest.index'))
            ->assertSessionHas('success');

        $interest->refresh();
        $this->assertTrue($interest->is_unlocked);
        $this->assertSame($this->dosen->id, $interest->unlocked_by);
        $this->assertNull($interest->reopen_requested_at);

        // Student can now update once, which automatically locks again
        $this->actingAs($this->sem6a)
            ->post(route('capstone.role-interest.store'), [
                'full_name' => 'Mahasiswa Uji',
                'npm' => 'D1A240001',
                'email' => 'uji@unsub.ac.id',
                'whatsapp' => '081234567899',
                'preferred_role' => 'project_manager',
                'skill_coding' => 4,
                'skill_project_manager' => 5,
                'skill_analyst' => 4,
                'skill_uiux' => 3,
                'has_it_experience' => '0',
                'experience_role' => 'Seharusnya direset',
            ])
            ->assertRedirect(route('capstone.role-interest.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('capstone_role_interests', [
            'id' => $interest->id,
            'student_id' => $this->sem6a->id,
            'preferred_role' => 'project_manager',
            'whatsapp' => '081234567899',
            'has_it_experience' => 0,
            'experience_role' => null,
            'is_unlocked' => 0,
        ]);

        // Kaprodi sees recap and delete action
        $this->actingAs($this->kaprodi)
            ->get(route('capstone.role-interest.index'))
            ->assertOk()
            ->assertSee('Daftar Isian Minat Peran Mahasiswa')
            ->assertSee('Mahasiswa Uji')
            ->assertSee('Project Manager')
            ->assertSee('Hapus');

        // Student cannot delete role interest entry
        $this->actingAs($this->sem6a)
            ->delete(route('capstone.role-interest.destroy', $interest))
            ->assertForbidden();

        // Kaprodi can delete role interest entry
        $this->actingAs($this->kaprodi)
            ->delete(route('capstone.role-interest.destroy', $interest))
            ->assertRedirect(route('capstone.role-interest.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('capstone_role_interests', [
            'id' => $interest->id,
        ]);
    }

    public function test_only_plotted_dosen_can_access_capstone_module(): void
    {
        // Unplotted dosen is locked on portal and redirected from /capstone
        $this->assertFalse($this->dosen->isCapstoneEligible($this->period));

        $this->actingAs($this->dosen)
            ->get(route('portal.index'))
            ->assertOk()
            ->assertSee('Khusus Dosen Capstone');

        $this->actingAs($this->dosen)
            ->get(route('capstone.index'))
            ->assertRedirect(route('portal.index'))
            ->assertSessionHas('capstone_locked', true);

        // Kaprodi plots dosen
        $this->actingAs($this->kaprodi)
            ->get(route('capstone.lecturers.index'))
            ->assertOk()
            ->assertSee('Plot Dosen Capstone');

        $this->actingAs($this->kaprodi)
            ->post(route('capstone.lecturers.store'), [
                'dosen_id' => $this->dosen->id,
                'notes' => 'Koordinator Capstone Kelas A',
            ])
            ->assertRedirect(route('capstone.lecturers.index'))
            ->assertSessionHas('success');

        $plot = \App\Models\CapstoneLecturer::where('dosen_id', $this->dosen->id)->firstOrFail();
        $this->assertTrue($this->dosen->fresh()->isCapstoneEligible($this->period));

        // Plotted dosen can now open /capstone
        $this->actingAs($this->dosen)
            ->get(route('capstone.index'))
            ->assertOk();

        // Kaprodi revokes plot -> dosen is locked again
        $this->actingAs($this->kaprodi)
            ->delete(route('capstone.lecturers.destroy', $plot))
            ->assertRedirect(route('capstone.lecturers.index'));

        $this->assertFalse($this->dosen->fresh()->isCapstoneEligible($this->period));
        $this->actingAs($this->dosen)
            ->get(route('capstone.index'))
            ->assertRedirect(route('portal.index'))
            ->assertSessionHas('capstone_locked', true);
    }

    public function test_kaprodi_can_plot_auto_plot_export_and_reset_capstone_students(): void
    {
        // Mahasiswa is redirected (locked/forbidden) or gets 403
        $this->actingAs($this->sem6a)
            ->get(route('capstone.student-plots.index'))
            ->assertForbidden();

        // Plotted dosen also gets 403 (manager only)
        \App\Models\CapstoneLecturer::create([
            'dosen_id' => $this->dosen->id,
            'course_key' => \App\Models\CapstoneEvaluation::COURSE_CAPSTONE,
            'assigned_by' => $this->kaprodi->id,
            'is_active' => true,
        ]);

        $this->actingAs($this->dosen)
            ->get(route('capstone.student-plots.index'))
            ->assertForbidden();

        // Kaprodi can view Plot Mahasiswa Capstone matrix
        $this->actingAs($this->kaprodi)
            ->get(route('capstone.student-plots.index'))
            ->assertOk()
            ->assertSee('Plot Mahasiswa Capstone')
            ->assertSee('Matriks Plot Kelompok Mahasiswa')
            ->assertSee('Project Manager')
            ->assertSee('System / Business Analyst')
            ->assertSee('Programmer / Developer')
            ->assertSee('UI/UX')
            ->assertSee('Kelompok 1');

        // Manual plot into Kelompok 1 Project Manager
        $this->actingAs($this->kaprodi)
            ->post(route('capstone.student-plots.store'), [
                'academic_period_id' => $this->period->id,
                'group_number' => 1,
                'role_slot' => \App\Models\CapstoneStudentPlot::SLOT_PROJECT_MANAGER,
                'student_id' => $this->sem6a->id,
                'notes' => 'Dipilih manual',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $plot = \App\Models\CapstoneStudentPlot::where('student_id', $this->sem6a->id)->firstOrFail();

        $this->actingAs($this->kaprodi)
            ->get(route('capstone.student-plots.index'))
            ->assertOk()
            ->assertSee($this->sem6a->name);

        // Export CSV contains matrix header and student name
        $exportResponse = $this->actingAs($this->kaprodi)
            ->get(route('capstone.student-plots.export', ['period_id' => $this->period->id]));
        $exportResponse->assertOk();
        $csvContent = $exportResponse->streamedContent();
        $this->assertStringContainsString('Kelompok 1', $csvContent);
        $this->assertStringContainsString('Project Manager', $csvContent);
        $this->assertStringContainsString($this->sem6a->name, $csvContent);

        // Delete single plot
        $this->actingAs($this->kaprodi)
            ->delete(route('capstone.student-plots.destroy', $plot))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('capstone_student_plots', ['id' => $plot->id]);

        // Auto-plot from CapstoneRoleInterest records (5 students -> 1 group w/ 4 core + 1 additional)
        $students = [
            [$this->sem6a, 'project_manager', 3, 5, 3, 2],
            [$this->sem6b, 'analyst', 3, 3, 5, 3],
            [User::factory()->create(['role' => 'mahasiswa', 'entry_year' => 2024, 'identifier' => 'D1A240003', 'name' => 'Dev Satu']), 'programmer', 5, 2, 3, 3],
            [User::factory()->create(['role' => 'mahasiswa', 'entry_year' => 2024, 'identifier' => 'D1A240004', 'name' => 'Desainer Satu']), 'uiux', 2, 2, 3, 5],
            [User::factory()->create(['role' => 'mahasiswa', 'entry_year' => 2024, 'identifier' => 'D1A240005', 'name' => 'Tambahan Lima']), 'programmer', 4, 2, 2, 2],
        ];

        foreach ($students as [$student, $role, $sc, $spm, $sa, $su]) {
            \App\Models\CapstoneRoleInterest::create([
                'academic_period_id' => $this->period->id,
                'student_id' => $student->id,
                'full_name' => $student->name,
                'npm' => $student->identifier,
                'email' => $student->email,
                'whatsapp' => '081234567890',
                'preferred_role' => $role,
                'skill_coding' => $sc,
                'skill_project_manager' => $spm,
                'skill_analyst' => $sa,
                'skill_uiux' => $su,
                'has_it_experience' => false,
                'submitted_at' => now(),
            ]);
        }

        $this->actingAs($this->kaprodi)
            ->post(route('capstone.student-plots.auto-plot'), [
                'academic_period_id' => $this->period->id,
                'group_count' => 1,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseCount('capstone_student_plots', 5);
        $this->assertDatabaseHas('capstone_student_plots', [
            'group_number' => 1,
            'role_slot' => 'project_manager',
            'student_id' => $this->sem6a->id,
        ]);
        $this->assertDatabaseHas('capstone_student_plots', [
            'group_number' => 1,
            'role_slot' => 'analyst',
            'student_id' => $this->sem6b->id,
        ]);
        $this->assertDatabaseHas('capstone_student_plots', [
            'group_number' => 1,
            'role_slot' => 'additional',
            'student_id' => $students[4][0]->id,
        ]);

        // Reset all plots
        $this->actingAs($this->kaprodi)
            ->delete(route('capstone.student-plots.reset'), [
                'academic_period_id' => $this->period->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseCount('capstone_student_plots', 0);
    }

    public function test_student_and_plotted_dosen_can_view_capstone_groups_list(): void
    {
        // Unplotted dosen and Sem 4 student are redirected to portal
        $this->actingAs($this->dosen)
            ->get(route('capstone.groups.index'))
            ->assertRedirect(route('portal.index'))
            ->assertSessionHas('capstone_locked', true);

        $this->actingAs($this->sem4)
            ->get(route('capstone.groups.index'))
            ->assertRedirect(route('portal.index'))
            ->assertSessionHas('capstone_locked', true);

        // Plot two students into Kelompok 1
        \App\Models\CapstoneStudentPlot::create([
            'academic_period_id' => $this->period->id,
            'group_number' => 1,
            'role_slot' => \App\Models\CapstoneStudentPlot::SLOT_PROJECT_MANAGER,
            'student_id' => $this->sem6a->id,
            'assigned_by' => $this->kaprodi->id,
        ]);

        \App\Models\CapstoneStudentPlot::create([
            'academic_period_id' => $this->period->id,
            'group_number' => 1,
            'role_slot' => \App\Models\CapstoneStudentPlot::SLOT_ANALYST,
            'student_id' => $this->sem6b->id,
            'assigned_by' => $this->kaprodi->id,
        ]);

        // Plot a third student into Kelompok 2
        $otherStudent = User::factory()->create([
            'role' => 'mahasiswa',
            'entry_year' => 2024,
            'identifier' => 'D1A240099',
            'name' => 'Mahasiswa Kelompok Dua',
        ]);

        \App\Models\CapstoneStudentPlot::create([
            'academic_period_id' => $this->period->id,
            'group_number' => 2,
            'role_slot' => \App\Models\CapstoneStudentPlot::SLOT_PROGRAMMER,
            'student_id' => $otherStudent->id,
            'assigned_by' => $this->kaprodi->id,
        ]);

        // Sem 6 student sees ONLY their own group (Kelompok 1), not Kelompok 2
        $this->actingAs($this->sem6a)
            ->get(route('capstone.groups.index'))
            ->assertOk()
            ->assertSee('Kelompok Capstone')
            ->assertSee('Kelompok Anda')
            ->assertSee('Kelompok 1')
            ->assertSee('Project Manager')
            ->assertSee($this->sem6b->name)
            ->assertDontSee('Kelompok 2')
            ->assertDontSee($otherStudent->name);

        // Plot dosen so dosen can access module and view ALL groups
        \App\Models\CapstoneLecturer::create([
            'dosen_id' => $this->dosen->id,
            'course_key' => \App\Models\CapstoneEvaluation::COURSE_CAPSTONE,
            'assigned_by' => $this->kaprodi->id,
            'is_active' => true,
        ]);

        $this->actingAs($this->dosen)
            ->get(route('capstone.groups.index'))
            ->assertOk()
            ->assertSee('Daftar Kelompok Capstone')
            ->assertSee('Kelompok 1')
            ->assertSee('Kelompok 2')
            ->assertSee($this->sem6a->name)
            ->assertSee($this->sem6b->name)
            ->assertSee($otherStudent->name);
    }

    public function test_capstone_dashboard_renders_role_specific_views_for_student_dosen_and_kaprodi(): void
    {
        // Kaprodi dashboard
        $this->actingAs($this->kaprodi)
            ->get(route('capstone.index'))
            ->assertOk()
            ->assertSee('Ringkasan Operasional Capstone')
            ->assertSee('Plot Mahasiswa Capstone')
            ->assertSee('Plot Dosen Capstone')
            ->assertSee('Daftar Tim Capstone Project');

        // Plotted dosen dashboard
        \App\Models\CapstoneLecturer::create([
            'dosen_id' => $this->dosen->id,
            'course_key' => \App\Models\CapstoneEvaluation::COURSE_CAPSTONE,
            'assigned_by' => $this->kaprodi->id,
            'is_active' => true,
        ]);

        $this->actingAs($this->dosen)
            ->get(route('capstone.index'))
            ->assertOk()
            ->assertSee('Tim Bimbingan')
            ->assertSee('Total Log Bimbingan')
            ->assertDontSee('Antrean Review Log Bimbingan')
            ->assertSee('Daftar Tim Bimbingan Anda');

        // Sem 6 student dashboard
        $this->actingAs($this->sem6a)
            ->get(route('capstone.index'))
            ->assertOk()
            ->assertDontSee('Tahapan Capstone Anda')
            ->assertSee('Proyek Capstone Anda')
            ->assertSee('Kelompok Capstone Anda')
            ->assertSee('Progres Milestone')
            ->assertSee('Output Capstone')
            ->assertDontSee('Ajukan Proyek Tim');
    }

    public function test_project_manager_can_submit_group_project_and_tech_stack_while_other_members_cannot(): void
    {
        // Plot sem6a as PM and sem6b as Analyst in Kelompok 1
        \App\Models\CapstoneStudentPlot::create([
            'academic_period_id' => $this->period->id,
            'group_number' => 1,
            'role_slot' => \App\Models\CapstoneStudentPlot::SLOT_PROJECT_MANAGER,
            'student_id' => $this->sem6a->id,
            'assigned_by' => $this->kaprodi->id,
        ]);

        \App\Models\CapstoneStudentPlot::create([
            'academic_period_id' => $this->period->id,
            'group_number' => 1,
            'role_slot' => \App\Models\CapstoneStudentPlot::SLOT_ANALYST,
            'student_id' => $this->sem6b->id,
            'assigned_by' => $this->kaprodi->id,
        ]);

        // Non-PM sees waiting notice and gets 403 on submit
        $this->actingAs($this->sem6b)
            ->get(route('capstone.groups.index'))
            ->assertOk()
            ->assertSee('Menunggu Input dari Project Manager')
            ->assertSee($this->sem6a->name);

        $this->actingAs($this->sem6b)
            ->post(route('capstone.groups.project.save'), [
                'academic_period_id' => $this->period->id,
                'title' => 'Project Ilegal Non-PM',
                'category' => 'Aplikasi Web',
                'tech_languages' => 'PHP',
                'tech_frameworks' => 'Laravel',
                'tech_databases' => 'MySQL',
            ])
            ->assertForbidden();

        // PM submits project and environment tech stack
        $this->actingAs($this->sem6a)
            ->post(route('capstone.groups.project.save'), [
                'academic_period_id' => $this->period->id,
                'title' => 'Sistem Smart Inventory Kampus',
                'category' => 'Aplikasi Web',
                'description' => 'Mengelola peminjaman dan stok alat laboratorium.',
                'tech_languages' => 'PHP, JavaScript',
                'tech_frameworks' => 'Laravel, Tailwind CSS',
                'tech_databases' => 'MySQL',
                'tech_tools' => 'GitHub, Figma',
                'repo_url' => 'https://github.com/example/smart-inventory',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $project = CapstoneProject::where('group_number', 1)->firstOrFail();
        $this->assertSame('Kelompok 1', $project->team_name);
        $this->assertSame('Sistem Smart Inventory Kampus', $project->title);
        $this->assertSame('Laravel, Tailwind CSS', $project->tech_frameworks);
        $this->assertDatabaseHas('capstone_members', [
            'capstone_project_id' => $project->id,
            'student_id' => $this->sem6a->id,
            'member_role' => 'leader',
        ]);
        $this->assertDatabaseHas('capstone_members', [
            'capstone_project_id' => $project->id,
            'student_id' => $this->sem6b->id,
            'member_role' => 'member',
        ]);

        // Non-PM now sees submitted project read-only
        $this->actingAs($this->sem6b)
            ->get(route('capstone.groups.index'))
            ->assertOk()
            ->assertSee('Sistem Smart Inventory Kampus')
            ->assertSee('Laravel, Tailwind CSS');

        // After approval (status = active), PM can no longer edit
        $project->update(['status' => CapstoneProject::STATUS_ACTIVE]);

        $this->actingAs($this->sem6a)
            ->post(route('capstone.groups.project.save'), [
                'academic_period_id' => $this->period->id,
                'title' => 'Ubah Setelah Disetujui',
                'category' => 'Aplikasi Web',
                'tech_languages' => 'PHP',
                'tech_frameworks' => 'Laravel',
                'tech_databases' => 'MySQL',
            ])
            ->assertForbidden();
    }

    public function test_plotted_dosen_and_kaprodi_can_validate_project_and_tech_stack(): void
    {
        \App\Models\CapstoneStudentPlot::create([
            'academic_period_id' => $this->period->id,
            'group_number' => 1,
            'role_slot' => \App\Models\CapstoneStudentPlot::SLOT_PROJECT_MANAGER,
            'student_id' => $this->sem6a->id,
            'assigned_by' => $this->kaprodi->id,
        ]);

        $this->actingAs($this->sem6a)
            ->post(route('capstone.groups.project.save'), [
                'academic_period_id' => $this->period->id,
                'title' => 'Platform Analitik UMKM',
                'category' => 'Aplikasi Web',
                'tech_languages' => 'PHP, TypeScript',
                'tech_frameworks' => 'Laravel, React',
                'tech_databases' => 'PostgreSQL',
            ])
            ->assertRedirect();

        $project = CapstoneProject::where('group_number', 1)->firstOrFail();

        // Student cannot validate
        $this->actingAs($this->sem6a)
            ->post(route('capstone.projects.review', $project), [
                'status' => CapstoneProject::STATUS_ACTIVE,
            ])
            ->assertForbidden();

        // Unplotted dosen is redirected to portal
        $this->actingAs($this->dosen)
            ->post(route('capstone.projects.review', $project), [
                'status' => CapstoneProject::STATUS_ACTIVE,
            ])
            ->assertRedirect(route('portal.index'));

        // Plot 2 active lecturers -> ALL plotted lecturers must approve before project activates
        $dosen2 = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen Capstone Dua']);

        \App\Models\CapstoneLecturer::create([
            'dosen_id' => $this->dosen->id,
            'course_key' => \App\Models\CapstoneEvaluation::COURSE_CAPSTONE,
            'assigned_by' => $this->kaprodi->id,
            'is_active' => true,
        ]);
        \App\Models\CapstoneLecturer::create([
            'dosen_id' => $dosen2->id,
            'assigned_by' => $this->kaprodi->id,
            'is_active' => true,
        ]);

        $this->actingAs($this->dosen)
            ->get(route('capstone.projects.show', $project))
            ->assertOk()
            ->assertSee('Platform Analitik UMKM')
            ->assertSee('PostgreSQL')
            ->assertSee('0/2 Disetujui')
            ->assertSee($this->dosen->name);

        // Plotted lecturers automatically appear as Dosen Pembimbing on student dashboard & dosen dashboard
        $this->actingAs($this->sem6a)
            ->get(route('capstone.index'))
            ->assertOk()
            ->assertSee($this->dosen->name)
            ->assertSee($dosen2->name)
            ->assertDontSee('Belum ditetapkan');

        $this->actingAs($this->dosen)
            ->get(route('capstone.index'))
            ->assertOk()
            ->assertSee('Platform Analitik UMKM');

        $this->actingAs($this->dosen)
            ->get(route('capstone.groups.index'))
            ->assertOk()
            ->assertSee('Validasi')
            ->assertSee('0/2 Dosen');

        // First lecturer approves -> project MUST remain pending (1/2)
        $this->actingAs($this->dosen)
            ->post(route('capstone.projects.review', $project), [
                'status' => CapstoneProject::STATUS_ACTIVE,
                'review_notes' => 'Tech stack disetujui Dosen 1.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $project->refresh();
        $this->assertSame(CapstoneProject::STATUS_PENDING, $project->status);
        $this->assertNull($project->supervisor_id);

        // Lecturer 1 sees "Anda sudah menyetujui" and no Validasi button for self
        $this->actingAs($this->dosen)
            ->get(route('capstone.groups.index'))
            ->assertOk()
            ->assertSee('1/2 Dosen')
            ->assertSee('Anda sudah menyetujui')
            ->assertDontSee('openValidateModal(1)', false);

        // Kaprodi sets supervisor_id without overriding plotted lecturers -> stays pending (1/2)
        $this->actingAs($this->kaprodi)
            ->post(route('capstone.projects.review', $project), [
                'status' => CapstoneProject::STATUS_ACTIVE,
                'supervisor_id' => $this->dosen->id,
                'validate_all_lecturers' => '0',
                'review_notes' => 'Pembimbing ditetapkan Kaprodi.',
            ])
            ->assertRedirect();

        $project->refresh();
        $this->assertSame(CapstoneProject::STATUS_PENDING, $project->status);
        $this->assertSame($this->dosen->id, $project->supervisor_id);

        // Second lecturer requests revision -> project becomes revision
        $this->actingAs($dosen2)
            ->post(route('capstone.projects.review', $project), [
                'status' => CapstoneProject::STATUS_REVISION,
                'review_notes' => 'Perjelas penggunaan PostgreSQL untuk skala demo.',
            ])
            ->assertRedirect();

        $project->refresh();
        $this->assertSame(CapstoneProject::STATUS_REVISION, $project->status);

        // Second lecturer approves -> now 2/2 approved -> project automatically becomes active!
        $this->actingAs($dosen2)
            ->post(route('capstone.projects.review', $project), [
                'status' => CapstoneProject::STATUS_ACTIVE,
                'review_notes' => 'Oke, disetujui Dosen 2.',
            ])
            ->assertRedirect();

        $project->refresh();
        $this->assertSame(CapstoneProject::STATUS_ACTIVE, $project->status);

        // Validasi button is hidden for everyone once active (Detail remains)
        $this->actingAs($this->kaprodi)
            ->get(route('capstone.groups.index'))
            ->assertOk()
            ->assertSee('2/2 Dosen')
            ->assertDontSee('openValidateModal(1)', false)
            ->assertSee('Detail');
    }

    public function test_kaprodi_can_directly_validate_for_all_plotted_lecturers(): void
    {
        $dosen2 = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen Capstone Dua']);
        $dosen3 = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen Capstone Tiga']);

        foreach ([$this->dosen, $dosen2, $dosen3] as $d) {
            \App\Models\CapstoneLecturer::create([
                'dosen_id' => $d->id,
                'assigned_by' => $this->kaprodi->id,
                'is_active' => true,
            ]);
        }

        \App\Models\CapstoneStudentPlot::create([
            'academic_period_id' => $this->period->id,
            'group_number' => 1,
            'role_slot' => \App\Models\CapstoneStudentPlot::SLOT_PROJECT_MANAGER,
            'student_id' => $this->sem6a->id,
            'assigned_by' => $this->kaprodi->id,
        ]);

        $this->actingAs($this->sem6a)
            ->post(route('capstone.groups.project.save'), [
                'academic_period_id' => $this->period->id,
                'title' => 'SI Surat',
                'category' => 'Aplikasi Web',
                'tech_languages' => 'PHP',
                'tech_frameworks' => 'Laravel',
                'tech_databases' => 'PostgreSQL',
            ])
            ->assertRedirect();

        $project = CapstoneProject::where('group_number', 1)->firstOrFail();

        // Dosen 1 approves first -> 1/3, still pending
        $this->actingAs($this->dosen)
            ->post(route('capstone.projects.review', $project), [
                'status' => CapstoneProject::STATUS_ACTIVE,
                'review_notes' => 'OK dari Dosen 1',
            ])
            ->assertRedirect();

        $project->refresh();
        $this->assertSame(CapstoneProject::STATUS_PENDING, $project->status);

        // Kaprodi sees checkbox UI on groups & show pages
        $this->actingAs($this->kaprodi)
            ->get(route('capstone.groups.index'))
            ->assertOk()
            ->assertSee('Validasi Atas Nama Dosen Pembimbing')
            ->assertSee($dosen2->name)
            ->assertSee($dosen3->name);

        $this->actingAs($this->kaprodi)
            ->get(route('capstone.projects.show', $project))
            ->assertOk()
            ->assertSee('Validasi Atas Nama Dosen Pembimbing')
            ->assertSee('Setujui Project &amp; Tech Stack (Aktif Berjalan)', false);

        // Kaprodi validates directly on behalf of all 3 plotted lecturers (default behavior)
        $this->actingAs($this->kaprodi)
            ->post(route('capstone.projects.review', $project), [
                'status' => CapstoneProject::STATUS_ACTIVE,
                'review_notes' => 'Disetujui langsung oleh Kaprodi.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $project->refresh();
        $this->assertSame(CapstoneProject::STATUS_ACTIVE, $project->status);

        // All 3 lecturers are approved; Dosen 1's original note is preserved
        $this->assertDatabaseHas('capstone_project_validations', [
            'capstone_project_id' => $project->id,
            'validator_id' => $this->dosen->id,
            'decision' => \App\Models\CapstoneProjectValidation::DECISION_APPROVED,
            'notes' => 'OK dari Dosen 1',
        ]);
        $this->assertDatabaseHas('capstone_project_validations', [
            'capstone_project_id' => $project->id,
            'validator_id' => $dosen2->id,
            'decision' => \App\Models\CapstoneProjectValidation::DECISION_APPROVED,
            'notes' => 'Disetujui langsung oleh Kaprodi.',
        ]);
        $this->assertDatabaseHas('capstone_project_validations', [
            'capstone_project_id' => $project->id,
            'validator_id' => $dosen3->id,
            'decision' => \App\Models\CapstoneProjectValidation::DECISION_APPROVED,
            'notes' => 'Disetujui langsung oleh Kaprodi.',
        ]);

        // Groups page now shows 3/3 Dosen and hides the Validasi button
        $this->actingAs($this->kaprodi)
            ->get(route('capstone.groups.index'))
            ->assertOk()
            ->assertSee('3/3 Dosen')
            ->assertDontSee('openValidateModal(1)', false);
    }

    public function test_capstone_attendance_workflow_manual_sessions_student_checkin_and_lecturer_validation(): void
    {
        $dosen2 = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen Capstone Dua']);
        \App\Models\CapstoneLecturer::create([
            'dosen_id' => $this->dosen->id,
            'course_key' => \App\Models\CapstoneEvaluation::COURSE_CAPSTONE,
            'assigned_by' => $this->kaprodi->id,
            'is_active' => true,
        ]);
        \App\Models\CapstoneLecturer::create([
            'dosen_id' => $dosen2->id,
            'assigned_by' => $this->kaprodi->id,
            'is_active' => true,
        ]);

        \App\Models\CapstoneStudentPlot::create([
            'academic_period_id' => $this->period->id,
            'group_number' => 2,
            'role_slot' => \App\Models\CapstoneStudentPlot::SLOT_PROJECT_MANAGER,
            'student_id' => $this->sem6a->id,
            'assigned_by' => $this->kaprodi->id,
        ]);
        \App\Models\CapstoneStudentPlot::create([
            'academic_period_id' => $this->period->id,
            'group_number' => 2,
            'role_slot' => \App\Models\CapstoneStudentPlot::SLOT_UIUX,
            'student_id' => $this->sem6b->id,
            'assigned_by' => $this->kaprodi->id,
        ]);

        // Lecturer adds manual session "Bimbingan ke-1"
        $this->actingAs($this->dosen)
            ->post(route('capstone.attendance.sessions.store'), [
                'academic_period_id' => $this->period->id,
                'title' => 'Bimbingan ke-1',
                'session_date' => '2026-12-24',
                'is_open' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $session = \App\Models\CapstoneAttendanceSession::firstOrFail();

        // Student checks in as hadir -> pending validation
        $this->actingAs($this->sem6a)
            ->post(route('capstone.attendance.check-in', $session), [
                'status' => \App\Models\CapstoneAttendance::STATUS_HADIR,
                'notes' => 'Hadir tepat waktu',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('capstone_attendances', [
            'capstone_attendance_session_id' => $session->id,
            'student_id' => $this->sem6a->id,
            'status' => 'hadir',
            'validation_status' => 'pending',
        ]);

        // Any ONE plotted lecturer validates via approve-all
        $this->actingAs($dosen2)
            ->post(route('capstone.attendance.sessions.approve-all', $session))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('capstone_attendances', [
            'capstone_attendance_session_id' => $session->id,
            'student_id' => $this->sem6a->id,
            'validation_status' => 'approved',
            'validated_by' => $dosen2->id,
        ]);

        // Already validated -> student cannot overwrite check-in
        $this->actingAs($this->sem6a)
            ->post(route('capstone.attendance.check-in', $session), [
                'status' => \App\Models\CapstoneAttendance::STATUS_IZIN,
            ])
            ->assertSessionHasErrors('status');

        // Lecturer directly records sem6b as tidak_hadir
        $this->actingAs($this->dosen)
            ->post(route('capstone.attendance.record'), [
                'session_id' => $session->id,
                'student_id' => $this->sem6b->id,
                'status' => \App\Models\CapstoneAttendance::STATUS_TIDAK_HADIR,
                'validation_status' => 'approved',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('capstone_attendances', [
            'capstone_attendance_session_id' => $session->id,
            'student_id' => $this->sem6b->id,
            'status' => 'tidak_hadir',
            'validation_status' => 'approved',
        ]);

        // CSV export contains matrix columns & attendance values
        $csv = $this->actingAs($this->dosen)
            ->get(route('capstone.attendance.export', ['period_id' => $this->period->id]))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('Kelompok', $csv);
        $this->assertStringContainsString('Nama Project', $csv);
        $this->assertStringContainsString('Environment', $csv);
        $this->assertStringContainsString('Bimbingan ke-1', $csv);
        $this->assertStringContainsString('Hadir', $csv);
        $this->assertStringContainsString('Tidak Hadir', $csv);

        // Link a mentoring log (catatan hasil bimbingan) to the attendance session
        $project = CapstoneProject::create([
            'academic_period_id' => $this->period->id,
            'group_number' => 2,
            'team_name' => 'Kelompok 2',
            'title' => 'Sistem Monitoring Capstone',
            'category' => 'Aplikasi Web',
            'status' => CapstoneProject::STATUS_ACTIVE,
            'created_by' => $this->sem6a->id,
        ]);
        \App\Models\CapstoneMember::create([
            'capstone_project_id' => $project->id,
            'student_id' => $this->sem6a->id,
            'member_role' => 'leader',
        ]);

        $this->actingAs($this->sem6a)
            ->post(route('capstone.logs.store', $project), [
                'capstone_attendance_session_id' => $session->id,
                'session_date' => '2026-12-24',
                'milestone' => 'design',
                'topic' => 'Review ERD & Wireframe',
                'progress_notes' => 'ERD disepakati dan wireframe awal selesai.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('capstone_mentoring_logs', [
            'capstone_project_id' => $project->id,
            'capstone_attendance_session_id' => $session->id,
            'topic' => 'Review ERD & Wireframe',
        ]);

        $this->actingAs($this->sem6a)
            ->get(route('capstone.attendance.index', ['period_id' => $this->period->id]))
            ->assertOk()
            ->assertSee('Review ERD & Wireframe');

        $this->actingAs($this->dosen)
            ->get(route('capstone.attendance.index', ['period_id' => $this->period->id]))
            ->assertOk()
            ->assertSee('1 Catatan Bimbingan');

        $this->actingAs($this->dosen)
            ->get(route('capstone.mentoring.index', ['session_id' => $session->id]))
            ->assertOk()
            ->assertSee('Review ERD & Wireframe')
            ->assertSee('Bimbingan ke-1');
    }

    public function test_capstone_milestone_gantt_permissions_and_progress_sync(): void
    {
        $project = CapstoneProject::create([
            'academic_period_id' => $this->period->id,
            'group_number' => 1,
            'team_name' => 'Kelompok 1',
            'title' => 'Sistem Gantt Capstone',
            'category' => 'Aplikasi Web',
            'status' => CapstoneProject::STATUS_ACTIVE,
            'created_by' => $this->sem6a->id,
        ]);

        \App\Models\CapstoneMember::create([
            'capstone_project_id' => $project->id,
            'student_id' => $this->sem6a->id,
            'member_role' => 'leader',
        ]);
        \App\Models\CapstoneMember::create([
            'capstone_project_id' => $project->id,
            'student_id' => $this->sem6b->id,
            'member_role' => 'member',
        ]);

        \App\Models\CapstoneLecturer::create([
            'dosen_id' => $this->dosen->id,
            'course_key' => \App\Models\CapstoneEvaluation::COURSE_CAPSTONE,
            'assigned_by' => $this->kaprodi->id,
            'is_active' => true,
        ]);

        // Non-PM member cannot seed template or add milestone
        $this->actingAs($this->sem6b)
            ->post(route('capstone.milestones.template', $project))
            ->assertForbidden();

        $this->actingAs($this->sem6b)
            ->post(route('capstone.milestones.store', $project), [
                'phase' => 'proposal',
                'title' => 'Ilegal oleh non-PM',
                'start_date' => '2026-12-21',
                'end_date' => '2026-12-28',
                'status' => 'todo',
            ])
            ->assertForbidden();

        // PM can seed standard 8-stage template (20 weeks)
        $this->actingAs($this->sem6a)
            ->post(route('capstone.milestones.template', $project))
            ->assertRedirect(route('capstone.milestones.index', ['project_id' => $project->id]))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('capstone_milestones', 8);

        // PM adds milestone assigned to sem6b (PIC)
        $this->actingAs($this->sem6a)
            ->post(route('capstone.milestones.store', $project), [
                'phase' => 'design',
                'title' => 'Desain ERD & Wireframe',
                'pic_student_id' => $this->sem6b->id,
                'start_date' => '2026-12-24',
                'end_date' => '2027-01-04',
                'progress' => 20,
                'status' => 'in_progress',
            ])
            ->assertRedirect(route('capstone.milestones.index', ['project_id' => $project->id]));

        $memberTask = \App\Models\CapstoneMilestone::where('title', 'Desain ERD & Wireframe')->firstOrFail();
        $pmTask = \App\Models\CapstoneMilestone::where('phase', 'persiapan')->firstOrFail();

        // PM edits milestone
        $this->actingAs($this->sem6a)
            ->put(route('capstone.milestones.update', $memberTask), [
                'phase' => 'design',
                'title' => 'Desain ERD & Wireframe v2',
                'pic_student_id' => $this->sem6b->id,
                'start_date' => '2026-12-24',
                'end_date' => '2027-01-05',
                'progress' => 40,
                'status' => 'in_progress',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('capstone_milestones', [
            'id' => $memberTask->id,
            'title' => 'Desain ERD & Wireframe v2',
            'progress' => 40,
        ]);

        // Non-PM member (PIC) cannot edit details or delete or update another member's task
        $this->actingAs($this->sem6b)
            ->put(route('capstone.milestones.update', $memberTask), [
                'phase' => 'design',
                'title' => 'Diubah Ilegal',
                'start_date' => '2026-12-24',
                'end_date' => '2027-01-05',
                'progress' => 50,
                'status' => 'in_progress',
            ])
            ->assertForbidden();

        $this->actingAs($this->sem6b)
            ->delete(route('capstone.milestones.destroy', $memberTask))
            ->assertForbidden();

        $this->actingAs($this->sem6b)
            ->patch(route('capstone.milestones.progress', $pmTask), [
                'progress' => 50,
                'status' => 'in_progress',
            ])
            ->assertForbidden();

        // Non-PM member (PIC) CAN update progress on their own assigned task (100% auto-sets status done)
        $this->actingAs($this->sem6b)
            ->patch(route('capstone.milestones.progress', $memberTask), [
                'progress' => 100,
                'status' => 'in_progress',
                'description' => 'Wireframe selesai disetujui.',
            ])
            ->assertRedirect();

        $memberTask->refresh();
        $this->assertSame(100, $memberTask->progress);
        $this->assertSame(\App\Models\CapstoneMilestone::STATUS_DONE, $memberTask->status);

        // Project milestone_progress now reflects average across 9 milestones (100/9 = 11%)
        $this->assertSame(11, $project->fresh()->milestone_progress);

        // Gantt & list views render cleanly for student, plotted dosen, and kaprodi
        $this->actingAs($this->sem6a)
            ->get(route('capstone.milestones.index'))
            ->assertOk()
            ->assertSee('Gantt Chart Mingguan')
            ->assertSee('Desain ERD & Wireframe v2');

        $this->actingAs($this->sem6b)
            ->get(route('capstone.milestones.index', ['view' => 'list']))
            ->assertOk()
            ->assertSee('Desain ERD & Wireframe v2')
            ->assertSee('Update Progres');

        $this->actingAs($this->dosen)
            ->get(route('capstone.milestones.index'))
            ->assertOk()
            ->assertSee('Mode Monitoring (Read-Only)')
            ->assertSee('Kelompok 1');

        $this->actingAs($this->kaprodi)
            ->get(route('capstone.milestones.index'))
            ->assertOk()
            ->assertSee('Milestone Project')
            ->assertSee('Kelompok 1');

        // Dosen and Kaprodi are read-only on milestone write endpoints
        $this->actingAs($this->dosen)
            ->post(route('capstone.milestones.store', $project), [
                'phase' => 'testing',
                'title' => 'Ilegal oleh dosen',
                'start_date' => '2026-12-24',
                'end_date' => '2027-01-05',
                'status' => 'todo',
            ])
            ->assertForbidden();

        // PM can delete milestone
        $this->actingAs($this->sem6a)
            ->delete(route('capstone.milestones.destroy', $memberTask))
            ->assertRedirect();

        $this->assertDatabaseMissing('capstone_milestones', ['id' => $memberTask->id]);
    }

    public function test_capstone_live_report_editor_review_and_exports(): void
    {
        $project = CapstoneProject::create([
            'academic_period_id' => $this->period->id,
            'group_number' => 1,
            'team_name' => 'Kelompok Laporan',
            'title' => 'Sistem Informasi Laporan Capstone',
            'category' => 'Aplikasi Web',
            'status' => CapstoneProject::STATUS_ACTIVE,
            'created_by' => $this->sem6a->id,
        ]);

        \App\Models\CapstoneMember::create([
            'capstone_project_id' => $project->id,
            'student_id' => $this->sem6a->id,
            'member_role' => 'leader',
        ]);
        \App\Models\CapstoneMember::create([
            'capstone_project_id' => $project->id,
            'student_id' => $this->sem6b->id,
            'member_role' => 'member',
        ]);

        $nonMember = User::factory()->create([
            'role' => 'mahasiswa',
            'entry_year' => 2024,
            'identifier' => 'D1A240088',
        ]);

        \App\Models\CapstoneLecturer::create([
            'dosen_id' => $this->dosen->id,
            'course_key' => \App\Models\CapstoneEvaluation::COURSE_CAPSTONE,
            'assigned_by' => $this->kaprodi->id,
            'is_active' => true,
        ]);

        // Both team members can open report editor without leaked JS from x-data attribute
        $editorRes = $this->actingAs($this->sem6a)
            ->get(route('capstone.report.index', ['section' => 'bab_1']))
            ->assertOk()
            ->assertSee('Halaman Sampul')
            ->assertSee('Lembar Pengesahan')
            ->assertSee('Daftar Isi')
            ->assertSee('Daftar Gambar')
            ->assertSee('Daftar Tabel')
            ->assertSee('BAB I Pendahuluan')
            ->assertSee('1.1 Latar Belakang Permasalahan')
            ->assertSee('Abstract &amp; Keyword', false)
            ->assertSee('x-data="capstoneReportEditor(', false);

        $htmlWithoutScripts = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $editorRes->getContent()) ?? '';
        $this->assertStringNotContainsString('insertTable() {', $htmlWithoutScripts);
        $this->assertStringNotContainsString('addTableRow() {', $htmlWithoutScripts);
        $this->assertStringNotContainsString('insertFigureBlock(url', $htmlWithoutScripts);

        // Save abstrak via AJAX JSON
        $resA = $this->actingAs($this->sem6a)
            ->putJson(route('capstone.report.save', ['project' => $project->id, 'sectionKey' => 'abstrak']), [
                'content' => '<p>Abstrak proyek capstone yang menjelaskan tujuan dan hasil sistem.</p><script>alert(1)</script>',
                'keywords' => 'Capstone, Sistem Informasi, Laravel',
                'status' => 'ready',
            ]);

        // Save English abstract via AJAX JSON
        $this->actingAs($this->sem6a)
            ->putJson(route('capstone.report.save', ['project' => $project->id, 'sectionKey' => 'abstract_en']), [
                'content' => '<p>English abstract describing the capstone project goals and outcomes.</p>',
                'keywords' => 'Capstone, Information System, Laravel',
                'status' => 'ready',
            ])
            ->assertOk()
            ->assertJson(['ok' => true, 'status' => 'ready']);

        $resA->assertOk()->assertJson(['ok' => true, 'status' => 'ready']);
        $saved = \App\Models\CapstoneReportSection::where('capstone_project_id', $project->id)
            ->where('section_key', 'abstrak')
            ->firstOrFail();

        $this->assertSame($this->sem6a->id, $saved->last_edited_by);
        $this->assertStringNotContainsString('<script', (string) $saved->content);

        // Concurrent edit conflict detection for teammate with stale timestamp
        $this->actingAs($this->sem6b)
            ->putJson(route('capstone.report.save', ['project' => $project->id, 'sectionKey' => 'abstrak']), [
                'content' => '<p>Isi bentrok</p>',
                'expected_updated_at' => '2020-01-01T00:00:00+00:00',
            ])
            ->assertStatus(409);

        // Teammate saves another chapter cleanly (including figure layout + caption sanitization + rich Word/Docs tags + TinyMCE safe inline styles + XML special chars)
        $this->actingAs($this->sem6b)
            ->putJson(route('capstone.report.save', ['project' => $project->id, 'sectionKey' => 'bab_3']), [
                'content' => '<h3>3.1 Analisis &amp; Perancangan</h3><p class="text-justify fs-16 font-arial lh-15 evil-class">Analisis <span class="tc-blue bad-span" style="font-size: 16pt; color: #2563eb; position: fixed; background-image: url(javascript:alert(1));">biru</span> <s>lama</s> <sup>2</sup> <sub>a</sub> <mark>penting</mark>.</p><pre><code>if ($a &amp;&amp; $b &lt; $c) { echo "ok"; }</code></pre><p style="text-align: center; color: red;">Tengah</p><hr><figure class="image"><img src="/capstone/laporan/' . $project->id . '/image/test.png" alt="Old Alt" /><figcaption>Diagram Arsitektur Sistem</figcaption></figure><table><thead><tr><th>Kode</th><th>Kebutuhan</th></tr></thead><tbody><tr><td>SRS-01</td><td>Login &amp; Register</td></tr></tbody></table>',
                'status' => 'draft',
            ])
            ->assertOk();

        $savedBab3 = \App\Models\CapstoneReportSection::where('capstone_project_id', $project->id)
            ->where('section_key', 'bab_3')
            ->firstOrFail();
        $this->assertStringContainsString('class="text-justify fs-16 font-arial lh-15"', (string) $savedBab3->content);
        $this->assertStringContainsString('class="tc-blue"', (string) $savedBab3->content);
        $this->assertStringContainsString('font-size: 16pt', (string) $savedBab3->content);
        $this->assertStringContainsString('color: #2563eb', (string) $savedBab3->content);
        $this->assertStringContainsString('<s>lama</s>', (string) $savedBab3->content);
        $this->assertStringContainsString('<sup>2</sup>', (string) $savedBab3->content);
        $this->assertStringContainsString('<sub>a</sub>', (string) $savedBab3->content);
        $this->assertStringContainsString('<mark>penting</mark>', (string) $savedBab3->content);
        $this->assertStringContainsString('<hr>', (string) $savedBab3->content);
        $this->assertStringContainsString('class="image"', (string) $savedBab3->content);
        $this->assertStringContainsString('<figcaption>Diagram Arsitektur Sistem</figcaption>', (string) $savedBab3->content);
        $this->assertStringNotContainsString('evil-class', (string) $savedBab3->content);
        $this->assertStringNotContainsString('bad-span', (string) $savedBab3->content);
        $this->assertStringNotContainsString('position:', (string) $savedBab3->content);
        $this->assertStringNotContainsString('javascript:', (string) $savedBab3->content);
        $this->assertStringContainsString('class="text-center"', (string) $savedBab3->content);

        // Non-member student cannot edit or preview other group's report
        $this->actingAs($nonMember)
            ->putJson(route('capstone.report.save', ['project' => $project->id, 'sectionKey' => 'bab_1']), [
                'content' => '<p>Ilegal</p>',
            ])
            ->assertForbidden();

        $this->actingAs($nonMember)
            ->get(route('capstone.report.preview', $project))
            ->assertForbidden();

        // Student cannot review section
        $this->actingAs($this->sem6a)
            ->post(route('capstone.report.review', ['project' => $project->id, 'sectionKey' => 'abstrak']), [
                'status' => 'approved',
                'reviewer_notes' => 'Approve sendiri',
            ])
            ->assertForbidden();

        // Plotted dosen reviews section
        $this->actingAs($this->dosen)
            ->post(route('capstone.report.review', ['project' => $project->id, 'sectionKey' => 'abstrak']), [
                'status' => 'approved',
                'reviewer_notes' => 'Abstrak sudah jelas dan ringkas.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('capstone_report_sections', [
            'capstone_project_id' => $project->id,
            'section_key' => 'abstrak',
            'status' => 'approved',
            'reviewed_by' => $this->dosen->id,
        ]);

        // Customizing auto-generated front-matter page (Lembar Pengesahan) overrides preview/export
        $this->actingAs($this->sem6a)
            ->putJson(route('capstone.report.save', ['project' => $project->id, 'sectionKey' => 'lembar_pengesahan']), [
                'content' => '<p class="text-justify">Pengesahan khusus tim laporan untuk pengujian.</p>',
                'status' => 'draft',
            ])
            ->assertOk();

        // Live preview renders all official headings and customized front-matter
        $this->actingAs($this->sem6a)
            ->get(route('capstone.report.preview', $project))
            ->assertOk()
            ->assertSee('LEMBAR PENGESAHAN')
            ->assertSee('Pengesahan khusus tim laporan untuk pengujian.')
            ->assertSee('ABSTRACT')
            ->assertSee('DAFTAR GAMBAR')
            ->assertSee('Diagram Arsitektur Sistem')
            ->assertSee('DAFTAR TABEL (JIKA ADA)')
            ->assertSee('BAB III Analisis Sistem')
            ->assertSee('BAB V Implementasi Sistem')
            ->assertSee('BAB VI Pengujian Sistem')
            ->assertSee('Daftar Pustaka (Minimal 20 Referensi dan Menggunakan Mendeley)');

        // Export PDF & Word succeed
        $pdfRes = $this->actingAs($this->sem6a)->get(route('capstone.report.export-pdf', $project));
        $pdfRes->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('Content-Type'));

        $wordRes = $this->actingAs($this->sem6a)->get(route('capstone.report.export-word', $project));
        $wordRes->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            (string) $wordRes->headers->get('Content-Type')
        );
        $docxPath = $wordRes->baseResponse->getFile()->getPathname();
        $this->assertFileExists($docxPath);
        $docxBytes = (string) file_get_contents($docxPath);
        $this->assertGreaterThan(1000, strlen($docxBytes));
        $this->assertStringStartsWith("PK\x03\x04", $docxBytes);
    }

    public function test_capstone_course_rubric_uts_uas_individual_grading_and_lecturer_isolation(): void
    {
        $dosenB = User::factory()->create([
            'role' => 'dosen',
            'name' => 'Dosen APSI Lanjut',
            'is_active' => true,
        ]);

        // Kaprodi plots Dosen A as Capstone Project lecturer and Dosen B initially unassigned
        $this->actingAs($this->kaprodi)
            ->post(route('capstone.lecturers.store'), [
                'dosen_id' => $this->dosen->id,
                'course_key' => \App\Models\CapstoneEvaluation::COURSE_CAPSTONE,
                'notes' => 'Pengampu Capstone',
            ])
            ->assertRedirect(route('capstone.lecturers.index'));

        $this->actingAs($this->kaprodi)
            ->post(route('capstone.lecturers.store'), [
                'dosen_id' => $dosenB->id,
                'notes' => 'Pengampu sementara',
            ])
            ->assertRedirect(route('capstone.lecturers.index'));

        $lecturerBPlot = \App\Models\CapstoneLecturer::where('dosen_id', $dosenB->id)->firstOrFail();
        $this->actingAs($this->kaprodi)
            ->patch(route('capstone.lecturers.update', $lecturerBPlot), [
                'course_key' => \App\Models\CapstoneEvaluation::COURSE_APSI,
            ])
            ->assertRedirect(route('capstone.lecturers.index'));

        $this->assertSame(\App\Models\CapstoneEvaluation::COURSE_APSI, $lecturerBPlot->fresh()->course_key);

        // Create team project with 2 members
        $project = CapstoneProject::create([
            'academic_period_id' => $this->period->id,
            'group_number' => 1,
            'team_name' => 'Tim Rubrik 1',
            'title' => 'Sistem Informasi Terintegrasi Kampus',
            'status' => CapstoneProject::STATUS_ACTIVE,
            'created_by' => $this->sem6a->id,
        ]);

        $member1 = \App\Models\CapstoneMember::create([
            'capstone_project_id' => $project->id,
            'student_id' => $this->sem6a->id,
            'member_role' => \App\Models\CapstoneMember::ROLE_LEADER,
        ]);

        $member2 = \App\Models\CapstoneMember::create([
            'capstone_project_id' => $project->id,
            'student_id' => $this->sem6b->id,
            'member_role' => \App\Models\CapstoneMember::ROLE_MEMBER,
        ]);

        // Dosen A can grade Capstone Project UTS individually with distinct scores per member
        $this->actingAs($this->dosen)
            ->post(route('capstone.projects.rubric-evaluate', $project), [
                'course_key' => \App\Models\CapstoneEvaluation::COURSE_CAPSTONE,
                'stage' => \App\Models\CapstoneEvaluation::STAGE_UTS,
                'members' => [
                    $member1->id => [
                        'scores' => [
                            'rencana_capaian_milestone' => 4,
                            'pengendalian_integrasi_awal' => 4,
                            'etika_kerja_tim' => 4,
                            'presentasi_progres' => 4,
                        ], // 16/16 = 100
                        'notes' => 'Progres sangat baik',
                    ],
                    $member2->id => [
                        'scores' => [
                            'rencana_capaian_milestone' => 3,
                            'pengendalian_integrasi_awal' => 3,
                            'etika_kerja_tim' => 2,
                            'presentasi_progres' => 2,
                        ], // 10/16 = 62.5
                        'notes' => 'Perlu peningkatan presentasi',
                    ],
                ],
            ])
            ->assertRedirect();

        // Dosen A is BLOCKED (403) from grading APSI Lanjut
        $this->actingAs($this->dosen)
            ->post(route('capstone.projects.rubric-evaluate', $project), [
                'course_key' => \App\Models\CapstoneEvaluation::COURSE_APSI,
                'stage' => \App\Models\CapstoneEvaluation::STAGE_UTS,
                'members' => [
                    $member1->id => [
                        'scores' => [
                            'identifikasi_kebutuhan' => 4,
                            'analisis_proses_bisnis' => 4,
                            'pemodelan_awal_uml_bpmn' => 4,
                            'draf_srs' => 4,
                        ],
                    ],
                ],
            ])
            ->assertForbidden();

        // Dosen A only sees their assigned course (Capstone Project) even if requesting another course via query param
        $this->actingAs($this->dosen)
            ->get(route('capstone.evaluations.index', [
                'project_id' => $project->id,
                'course' => \App\Models\CapstoneEvaluation::COURSE_APSI,
                'stage' => \App\Models\CapstoneEvaluation::STAGE_UTS,
            ]))
            ->assertOk()
            ->assertSee('Simpan Penilaian UTS Capstone Project')
            ->assertSee('Rencana dan capaian milestone (15.1)')
            ->assertSee('Pengendalian dan integrasi awal (15.2)')
            ->assertSee('Etika dan kerja tim (16.1)')
            ->assertSee('Presentasi progres (16.2)')
            ->assertSee('Bobot 15')
            ->assertSee('Bobot 10')
            ->assertSee('Bobot 8')
            ->assertSee('Bobot 7')
            ->assertDontSee('Simpan Penilaian UTS APSI Lanjut')
            ->assertDontSee('Workshop Pemrograman');

        // Dosen A sees the 5 Sub-CPMK aspects on UAS Capstone Project
        $this->actingAs($this->dosen)
            ->get(route('capstone.evaluations.index', [
                'project_id' => $project->id,
                'course' => \App\Models\CapstoneEvaluation::COURSE_CAPSTONE,
                'stage' => \App\Models\CapstoneEvaluation::STAGE_UAS,
            ]))
            ->assertOk()
            ->assertSee('Integrasi dan kesiapan produk (15.2)')
            ->assertSee('Evaluasi dan nilai solusi (15.3)')
            ->assertSee('Laporan dan presentasi akhir (16.2)')
            ->assertSee('Artikel ilmiah (14.1)')
            ->assertSee('Orisinalitas dan kontribusi individu (16.1)')
            ->assertSee('Bobot 18')
            ->assertSee('Bobot 7')
            ->assertSee('Bobot 5')
            ->assertSee('Bobot 15')
            ->assertSee('CPL-2')
            ->assertSee('CPMK-14')
            ->assertSee('CPMK-15')
            ->assertSee('CPMK-16');

        // Dosen A recap only shows Capstone Project column
        $this->actingAs($this->dosen)
            ->get(route('capstone.evaluations.index', [
                'project_id' => $project->id,
                'stage' => 'recap',
            ]))
            ->assertOk()
            ->assertSee('Capstone Project')
            ->assertDontSee('Rata-rata Akhir')
            ->assertDontSee('Workshop Pemrograman');

        // Unassigned plotted dosen sees warning and NO rubric cards
        $dosenUnassigned = User::factory()->create([
            'role' => 'dosen',
            'name' => 'Dosen Belum Diplot MK',
            'is_active' => true,
        ]);
        \App\Models\CapstoneLecturer::create([
            'dosen_id' => $dosenUnassigned->id,
            'course_key' => null,
            'assigned_by' => $this->kaprodi->id,
            'is_active' => true,
        ]);
        $this->actingAs($dosenUnassigned)
            ->get(route('capstone.evaluations.index', ['project_id' => $project->id]))
            ->assertOk()
            ->assertSee('Mata Kuliah Pengampu Belum Ditetapkan')
            ->assertDontSee('Simpan Penilaian')
            ->assertDontSee('Pedoman Rubrik');

        // Create 1 attendance session: member1 hadir & approved (100%), member2 absent (0%)
        $attSession = \App\Models\CapstoneAttendanceSession::create([
            'academic_period_id' => $project->academic_period_id,
            'title' => 'Pertemuan 1',
            'session_date' => '2027-03-01',
            'sort_order' => 1,
            'is_open' => true,
            'created_by' => $this->dosen->id,
        ]);
        \App\Models\CapstoneAttendance::create([
            'capstone_attendance_session_id' => $attSession->id,
            'student_id' => $member1->student_id,
            'status' => \App\Models\CapstoneAttendance::STATUS_HADIR,
            'validation_status' => \App\Models\CapstoneAttendance::VAL_APPROVED,
            'validated_by' => $this->dosen->id,
            'validated_at' => now(),
        ]);

        // Dosen A grades Capstone Project UAS individually
        $this->actingAs($this->dosen)
            ->post(route('capstone.projects.rubric-evaluate', $project), [
                'course_key' => \App\Models\CapstoneEvaluation::COURSE_CAPSTONE,
                'stage' => \App\Models\CapstoneEvaluation::STAGE_UAS,
                'members' => [
                    $member1->id => [
                        'scores' => [
                            'integrasi_kesiapan_produk' => 4,
                            'evaluasi_nilai_solusi' => 4,
                            'laporan_presentasi_akhir' => 3,
                            'artikel_ilmiah' => 3,
                            'orisinalitas_kontribusi_individu' => 4,
                        ], // 18/20 = 90.0 -> 40%*100 + 55%*90 + 5%*100 = 94.5 (A)
                    ],
                    $member2->id => [
                        'scores' => [
                            'integrasi_kesiapan_produk' => 3,
                            'evaluasi_nilai_solusi' => 3,
                            'laporan_presentasi_akhir' => 3,
                            'artikel_ilmiah' => 3,
                            'orisinalitas_kontribusi_individu' => 3,
                        ], // 15/20 = 75.0 -> 40%*62.5 + 55%*75 + 5%*0 = 66.25 (C)
                    ],
                ],
            ])
            ->assertRedirect();

        // Check weighted UTS (15,10,8,7=40) & UAS (18,7,5,15,5=50) + 40%/55%/5% Absensi sync
        $this->assertEquals(94.5, $member1->fresh()->individual_score);
        $this->assertSame('A', $member1->fresh()->individual_grade);
        $this->assertEquals(67.5, $member2->fresh()->individual_score);
        $this->assertSame('C', $member2->fresh()->individual_grade);
        $this->assertEquals(81.0, $project->fresh()->final_score);
        $this->assertSame('A', $project->fresh()->final_grade);

        // Verify OBE per-CPMK breakdown for member1 (total weight 95, attendance /8 fixed target)
        $m1Uts = \App\Models\CapstoneEvaluation::where('capstone_member_id', $member1->id)
            ->where('course_key', \App\Models\CapstoneEvaluation::COURSE_CAPSTONE)
            ->where('stage', \App\Models\CapstoneEvaluation::STAGE_UTS)
            ->first();
        $m1Uas = \App\Models\CapstoneEvaluation::where('capstone_member_id', $member1->id)
            ->where('course_key', \App\Models\CapstoneEvaluation::COURSE_CAPSTONE)
            ->where('stage', \App\Models\CapstoneEvaluation::STAGE_UAS)
            ->first();
        $cpmk = \App\Models\CapstoneEvaluation::computeCapstoneCpmkBreakdown($m1Uts, $m1Uas, 1);
        $this->assertTrue($cpmk['is_complete']);
        $this->assertEquals(95.0, $cpmk['total_weight']);
        $this->assertEquals(85.63, $cpmk['total_points']);
        $this->assertSame(1, $cpmk['attendance_present']);
        $this->assertSame(8, $cpmk['attendance_target']);
        $this->assertEquals(11.25, $cpmk['cpmk']['CPMK-14']['points']);
        $this->assertEquals(75.0, $cpmk['cpmk']['CPMK-14']['score_100']);
        $this->assertEquals(50.0, $cpmk['cpmk']['CPMK-15']['points']);
        $this->assertEquals(100.0, $cpmk['cpmk']['CPMK-15']['score_100']);
        $this->assertEquals(24.38, $cpmk['cpmk']['CPMK-16']['points']);
        $this->assertEquals(81.25, $cpmk['cpmk']['CPMK-16']['score_100']);

        // Exact parity with OBE Excel: all 4s + 4/8 sessions => CPMK-14=100, CPMK-15=100, CPMK-16=91.67
        $allFourUts = new \App\Models\CapstoneEvaluation(['scores' => [
            'rencana_capaian_milestone' => 4,
            'pengendalian_integrasi_awal' => 4,
            'etika_kerja_tim' => 4,
            'presentasi_progres' => 4,
        ]]);
        $allFourUas = new \App\Models\CapstoneEvaluation(['scores' => [
            'integrasi_kesiapan_produk' => 4,
            'evaluasi_nilai_solusi' => 4,
            'laporan_presentasi_akhir' => 4,
            'artikel_ilmiah' => 4,
            'orisinalitas_kontribusi_individu' => 4,
        ]]);
        $excelParity4 = \App\Models\CapstoneEvaluation::computeCapstoneCpmkBreakdown($allFourUts, $allFourUas, 4);
        $this->assertEquals(100.0, $excelParity4['cpmk']['CPMK-14']['score_100']);
        $this->assertEquals(100.0, $excelParity4['cpmk']['CPMK-15']['score_100']);
        $this->assertEquals(91.67, $excelParity4['cpmk']['CPMK-16']['score_100']);

        $excelParity8 = \App\Models\CapstoneEvaluation::computeCapstoneCpmkBreakdown($allFourUts, $allFourUas, 8);
        $this->assertEquals(100.0, $excelParity8['cpmk']['CPMK-16']['score_100']);

        // Verify official UNSUB/FASILKOM grade scale (A, B, C, D, E, T only)
        $this->assertSame('A', \App\Models\CapstoneProject::scoreToGrade(80.0));
        $this->assertSame('B', \App\Models\CapstoneProject::scoreToGrade(79.99));
        $this->assertSame('B', \App\Models\CapstoneProject::scoreToGrade(70.0));
        $this->assertSame('C', \App\Models\CapstoneProject::scoreToGrade(60.0));
        $this->assertSame('D', \App\Models\CapstoneProject::scoreToGrade(55.0));
        $this->assertSame('E', \App\Models\CapstoneProject::scoreToGrade(54.99));
        $this->assertSame('E', \App\Models\CapstoneProject::scoreToGrade(0.0));
        $this->assertNull(\App\Models\CapstoneProject::scoreToGrade(null));

        $incomplete = \App\Models\CapstoneEvaluation::combineCourseScore(80.0, null, 100.0);
        $this->assertFalse($incomplete['is_complete']);
        $this->assertSame('T', $incomplete['grade']);

        $empty = \App\Models\CapstoneEvaluation::combineCourseScore(null, null, 0.0);
        $this->assertFalse($empty['is_complete']);
        $this->assertNull($empty['grade']);

        // Workshop Pemrograman uses 25% UTS + 70% UAS + 5% Absensi
        $wsCombined = \App\Models\CapstoneEvaluation::combineCourseScore(
            80.0,
            100.0,
            100.0,
            \App\Models\CapstoneEvaluation::COURSE_WORKSHOP
        );
        $this->assertTrue($wsCombined['is_complete']);
        $this->assertEquals(95.0, $wsCombined['score']);
        $this->assertSame('A', $wsCombined['grade']);

        // Kaprodi can override / grade ANY course (e.g. Workshop Pemrograman)
        $this->actingAs($this->kaprodi)
            ->post(route('capstone.projects.rubric-evaluate', $project), [
                'course_key' => \App\Models\CapstoneEvaluation::COURSE_WORKSHOP,
                'stage' => \App\Models\CapstoneEvaluation::STAGE_UTS,
                'members' => [
                    $member1->id => [
                        'scores' => [
                            'logika_struktur_penguasaan_kode' => 4,
                            'lingkungan_arsitektur_git' => 3,
                            'prototype_modul_dasar' => 3,
                        ], // total_points = 10; weighted: ((4/4*10)+(3/4*5)+(3/4*10))/25*100 = 85.0
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('capstone_evaluations', [
            'capstone_member_id' => $member1->id,
            'course_key' => \App\Models\CapstoneEvaluation::COURSE_WORKSHOP,
            'stage' => \App\Models\CapstoneEvaluation::STAGE_UTS,
            'total_points' => 10,
            'evaluator_id' => $this->kaprodi->id,
        ]);

        // Verify Workshop Pemrograman OBE per-CPMK breakdown (CPMK-09: 25, CPMK-10: 60, CPMK-11: 10, total 95)
        $wsAllFourUts = new \App\Models\CapstoneEvaluation(['scores' => [
            'logika_struktur_penguasaan_kode' => 4,
            'lingkungan_arsitektur_git' => 4,
            'prototype_modul_dasar' => 4,
        ]]);
        $wsAllFourUas = new \App\Models\CapstoneEvaluation(['scores' => [
            'kualitas_keamanan_kode' => 4,
            'fungsionalitas_sistem_api' => 4,
            'pengujian_std_str_bug' => 4,
            'deployment_dokumentasi_teknis' => 4,
            'fitur_pendukung_ai_iot' => 4,
        ]]);
        $wsCpmk = \App\Models\CapstoneEvaluation::computeCourseCpmkBreakdown(
            \App\Models\CapstoneEvaluation::COURSE_WORKSHOP,
            $wsAllFourUts,
            $wsAllFourUas,
            0
        );
        $this->assertNotNull($wsCpmk);
        $this->assertFalse($wsCpmk['has_attendance']);
        $this->assertTrue($wsCpmk['is_complete']);
        $this->assertEquals(95.0, $wsCpmk['total_weight']);
        $this->assertEquals(95.0, $wsCpmk['total_points']);
        $this->assertEquals(25.0, $wsCpmk['cpmk']['CPMK-09']['weight']);
        $this->assertEquals(60.0, $wsCpmk['cpmk']['CPMK-10']['weight']);
        $this->assertEquals(10.0, $wsCpmk['cpmk']['CPMK-11']['weight']);
        $this->assertEquals(100.0, $wsCpmk['cpmk']['CPMK-09']['score_100']);
        $this->assertEquals(100.0, $wsCpmk['cpmk']['CPMK-10']['score_100']);
        $this->assertEquals(100.0, $wsCpmk['cpmk']['CPMK-11']['score_100']);

        // Verify APSI Lanjut OBE per-CPMK breakdown (CPMK-07: 60, CPMK-08: 25, CPMK-16: 10, total 95)
        $apsiAllFourUts = new \App\Models\CapstoneEvaluation(['scores' => [
            'identifikasi_kebutuhan' => 4,
            'analisis_proses_bisnis' => 4,
            'pemodelan_awal_uml_bpmn' => 4,
            'draf_srs' => 4,
        ]]);
        $apsiAllFourUas = new \App\Models\CapstoneEvaluation(['scores' => [
            'konsistensi_model_sistem' => 4,
            'arsitektur_basis_data_ui' => 4,
            'kelengkapan_srs_sdd' => 4,
            'ketertelusuran_kesesuaian_implementasi' => 4,
            'argumentasi_kolaborasi' => 4,
        ]]);
        $apsiCpmk = \App\Models\CapstoneEvaluation::computeCourseCpmkBreakdown(
            \App\Models\CapstoneEvaluation::COURSE_APSI,
            $apsiAllFourUts,
            $apsiAllFourUas,
            0
        );
        $this->assertNotNull($apsiCpmk);
        $this->assertFalse($apsiCpmk['has_attendance']);
        $this->assertTrue($apsiCpmk['is_complete']);
        $this->assertEquals(95.0, $apsiCpmk['total_weight']);
        $this->assertEquals(95.0, $apsiCpmk['total_points']);
        $this->assertEquals(60.0, $apsiCpmk['cpmk']['CPMK-07']['weight']);
        $this->assertEquals(25.0, $apsiCpmk['cpmk']['CPMK-08']['weight']);
        $this->assertEquals(10.0, $apsiCpmk['cpmk']['CPMK-16']['weight']);
        $this->assertEquals(100.0, $apsiCpmk['cpmk']['CPMK-07']['score_100']);
        $this->assertEquals(100.0, $apsiCpmk['cpmk']['CPMK-08']['score_100']);
        $this->assertEquals(100.0, $apsiCpmk['cpmk']['CPMK-16']['score_100']);

        // Student sees Nilai per CPMK tab (without legacy Rekap Nilai Akhir Individu per Mata Kuliah card)
        $this->actingAs($this->sem6a)
            ->get(route('capstone.evaluations.index', ['stage' => 'recap']))
            ->assertOk()
            ->assertSee('Nilai per CPMK')
            ->assertSee('CPMK-14')
            ->assertSee('CPMK-15')
            ->assertSee('CPMK-16')
            ->assertSee('81.25')
            ->assertSee('85.63 / 95')
            ->assertDontSee('Rekap Nilai Akhir Individu per Mata Kuliah');

        // Kaprodi marks project completed from recap footer meta form
        $this->actingAs($this->kaprodi)
            ->post(route('capstone.projects.rubric-evaluate', $project), [
                'course_key' => \App\Models\CapstoneEvaluation::COURSE_CAPSTONE,
                'stage' => \App\Models\CapstoneEvaluation::STAGE_UTS,
                'has_project_meta' => '1',
                'presentation_date' => '2027-06-20',
                'mark_completed' => '1',
                'members' => [],
            ])
            ->assertRedirect();

        $this->assertSame(CapstoneProject::STATUS_COMPLETED, $project->fresh()->status);
    }

    public function test_capstone_evaluation_excel_and_pdf_exports_for_lecturer_and_kaprodi(): void
    {
        \App\Models\CapstoneLecturer::create([
            'dosen_id' => $this->dosen->id,
            'course_key' => \App\Models\CapstoneEvaluation::COURSE_CAPSTONE,
            'assigned_by' => $this->kaprodi->id,
            'is_active' => true,
        ]);

        $dosenUnassigned = User::factory()->create([
            'role' => 'dosen',
            'name' => 'Dosen Tanpa MK Export',
            'is_active' => true,
        ]);
        \App\Models\CapstoneLecturer::create([
            'dosen_id' => $dosenUnassigned->id,
            'course_key' => null,
            'assigned_by' => $this->kaprodi->id,
            'is_active' => true,
        ]);

        $project = CapstoneProject::create([
            'academic_period_id' => $this->period->id,
            'group_number' => 1,
            'team_name' => 'Tim Export 1',
            'title' => 'Aplikasi Rekap Nilai',
            'status' => CapstoneProject::STATUS_ACTIVE,
            'created_by' => $this->sem6a->id,
        ]);

        $member = \App\Models\CapstoneMember::create([
            'capstone_project_id' => $project->id,
            'student_id' => $this->sem6a->id,
            'member_role' => \App\Models\CapstoneMember::ROLE_LEADER,
        ]);

        \App\Models\CapstoneEvaluation::create([
            'capstone_project_id' => $project->id,
            'capstone_member_id' => $member->id,
            'course_key' => \App\Models\CapstoneEvaluation::COURSE_CAPSTONE,
            'stage' => \App\Models\CapstoneEvaluation::STAGE_UTS,
            'evaluator_id' => $this->dosen->id,
            'scores' => [
                'rencana_capaian_milestone' => 4,
                'pengendalian_integrasi_awal' => 4,
                'etika_kerja_tim' => 3,
                'presentasi_progres' => 3,
            ],
            'total_points' => 14,
            'score_100' => 87.5,
            'grade' => 'A',
            'evaluated_at' => now(),
        ]);

        \App\Models\CapstoneEvaluation::create([
            'capstone_project_id' => $project->id,
            'capstone_member_id' => $member->id,
            'course_key' => \App\Models\CapstoneEvaluation::COURSE_CAPSTONE,
            'stage' => \App\Models\CapstoneEvaluation::STAGE_UAS,
            'evaluator_id' => $this->dosen->id,
            'scores' => [
                'integrasi_kesiapan_produk' => 4,
                'evaluasi_nilai_solusi' => 4,
                'laporan_presentasi_akhir' => 4,
                'artikel_ilmiah' => 4,
                'orisinalitas_kontribusi_individu' => 4,
            ],
            'total_points' => 20,
            'score_100' => 100,
            'grade' => 'A',
            'evaluated_at' => now(),
        ]);

        // Student & unassigned lecturer are forbidden
        $this->actingAs($this->sem6a)->get(route('capstone.evaluations.export-excel'))->assertForbidden();
        $this->actingAs($this->sem6a)->get(route('capstone.evaluations.export-pdf'))->assertForbidden();
        $this->actingAs($dosenUnassigned)->get(route('capstone.evaluations.export-excel'))->assertForbidden();
        $this->actingAs($dosenUnassigned)->get(route('capstone.evaluations.export-pdf'))->assertForbidden();

        // Assigned lecturer can export Excel & PDF scoped to their course
        $dosenXlsx = $this->actingAs($this->dosen)->get(route('capstone.evaluations.export-excel', ['course' => 'apsi_lanjut']));
        $dosenXlsx->assertOk();
        $this->assertStringContainsString('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', (string) $dosenXlsx->headers->get('Content-Type'));
        $this->assertStringContainsString('capstone-project', (string) $dosenXlsx->headers->get('Content-Disposition'));
        $this->assertStringStartsWith("PK\x03\x04", $dosenXlsx->streamedContent());

        // Verify export dataset eager-loads evaluation scores and computes CPMK values
        $this->actingAs($this->dosen);
        $exportReq = \Illuminate\Http\Request::create(route('capstone.evaluations.export-excel'), 'GET');
        $refMethod = new \ReflectionMethod(\App\Http\Controllers\CapstoneProjectController::class, 'buildEvaluationsExportDataset');
        $refMethod->setAccessible(true);
        $exportDataset = $refMethod->invoke(app(\App\Http\Controllers\CapstoneProjectController::class), $exportReq);
        $firstRow = $exportDataset['rows'][0];
        $this->assertSame(4, $firstRow['capstone_raw_scores']['rencana_capaian_milestone']);
        $this->assertSame(4, $firstRow['capstone_raw_scores']['artikel_ilmiah']);
        $this->assertTrue($firstRow['capstone_cpmk']['is_complete']);
        $this->assertEquals(100.0, $firstRow['capstone_cpmk']['cpmk']['CPMK-14']['score_100']);

        $dosenPdf = $this->actingAs($this->dosen)->get(route('capstone.evaluations.export-pdf', ['course' => 'apsi_lanjut']));
        $dosenPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $dosenPdf->headers->get('Content-Type'));
        $this->assertStringContainsString('capstone-project', (string) $dosenPdf->headers->get('Content-Disposition'));
        $this->assertNotEmpty($dosenPdf->getContent());

        // Kaprodi can export combined 3 courses AND single course in Excel & PDF
        $kapXlsxAll = $this->actingAs($this->kaprodi)->get(route('capstone.evaluations.export-excel', ['course' => 'all']));
        $kapXlsxAll->assertOk();
        $this->assertStringContainsString('gabungan-3-mk', (string) $kapXlsxAll->headers->get('Content-Disposition'));
        $this->assertStringStartsWith("PK\x03\x04", $kapXlsxAll->streamedContent());

        $kapPdfAll = $this->actingAs($this->kaprodi)->get(route('capstone.evaluations.export-pdf', ['course' => 'all']));
        $kapPdfAll->assertOk();
        $this->assertStringContainsString('gabungan-3-mk', (string) $kapPdfAll->headers->get('Content-Disposition'));
        $this->assertNotEmpty($kapPdfAll->getContent());

        $kapXlsxOne = $this->actingAs($this->kaprodi)->get(route('capstone.evaluations.export-excel', ['course' => \App\Models\CapstoneEvaluation::COURSE_CAPSTONE]));
        $kapXlsxOne->assertOk();
        $this->assertStringContainsString('capstone-project', (string) $kapXlsxOne->headers->get('Content-Disposition'));
        $this->assertStringStartsWith("PK\x03\x04", $kapXlsxOne->streamedContent());
    }

    public function test_capstone_mentoring_eligibility_badges_for_pre_uts_and_post_uts(): void
    {
        $project = CapstoneProject::create([
            'academic_period_id' => $this->period->id,
            'group_number' => 1,
            'team_name' => 'Tim Syarat Bimbingan',
            'title' => 'Sistem Monitoring Kehadiran Bimbingan',
            'status' => CapstoneProject::STATUS_ACTIVE,
            'created_by' => $this->sem6a->id,
        ]);

        \App\Models\CapstoneMember::create([
            'capstone_project_id' => $project->id,
            'student_id' => $this->sem6a->id,
            'member_role' => \App\Models\CapstoneMember::ROLE_LEADER,
        ]);

        // 1. Add 2 pre-UTS logs -> Kurang 2 Bimbingan UTS
        foreach (['persiapan', 'analisis_perancangan'] as $i => $ms) {
            CapstoneMentoringLog::create([
                'capstone_project_id' => $project->id,
                'submitted_by' => $this->sem6a->id,
                'session_date' => now()->subDays(10 - $i)->toDateString(),
                'milestone' => $ms,
                'topic' => "Bimbingan Pra-UTS {$i}",
                'progress_notes' => 'Progres awal',
                'status' => CapstoneMentoringLog::STATUS_APPROVED,
            ]);
        }

        $this->actingAs($this->sem6a)
            ->get(route('capstone.index'))
            ->assertOk()
            ->assertSee('Kurang 2 Bimbingan UTS')
            ->assertSee('Syarat Minimal Bimbingan');

        $this->actingAs($this->kaprodi)
            ->get(route('capstone.index'))
            ->assertOk()
            ->assertSee('Kurang 2 Bimbingan UTS');

        $this->actingAs($this->kaprodi)
            ->get(route('capstone.evaluations.index', ['project_id' => $project->id, 'stage' => 'uas']))
            ->assertOk()
            ->assertSee('Peringatan Syarat UAS');

        // 2. Add 2 approved attendance sessions (total = 4) -> Layak UTS · Kurang 4 UAS
        foreach ([1, 2] as $num) {
            $sess = \App\Models\CapstoneAttendanceSession::create([
                'academic_period_id' => $this->period->id,
                'title' => "Sesi Bimbingan #{$num}",
                'session_date' => now()->subDays($num)->toDateString(),
                'sort_order' => $num,
                'is_open' => true,
                'created_by' => $this->kaprodi->id,
            ]);
            \App\Models\CapstoneAttendance::create([
                'capstone_attendance_session_id' => $sess->id,
                'student_id' => $this->sem6a->id,
                'status' => \App\Models\CapstoneAttendance::STATUS_HADIR,
                'validation_status' => \App\Models\CapstoneAttendance::VAL_APPROVED,
            ]);
        }
        // Still only 2 logs + 2 attendance = 2 max(2 logs, 2 att) -> add 2 more attendance sessions to reach 4
        foreach ([3, 4] as $num) {
            $sess = \App\Models\CapstoneAttendanceSession::create([
                'academic_period_id' => $this->period->id,
                'title' => "Sesi Bimbingan #{$num}",
                'session_date' => now()->subDays($num)->toDateString(),
                'sort_order' => $num,
                'is_open' => true,
                'created_by' => $this->kaprodi->id,
            ]);
            \App\Models\CapstoneAttendance::create([
                'capstone_attendance_session_id' => $sess->id,
                'student_id' => $this->sem6a->id,
                'status' => \App\Models\CapstoneAttendance::STATUS_HADIR,
                'validation_status' => \App\Models\CapstoneAttendance::VAL_APPROVED,
            ]);
        }

        $this->actingAs($this->kaprodi)
            ->get(route('capstone.evaluations.index', ['project_id' => $project->id, 'stage' => 'uas']))
            ->assertOk()
            ->assertSee('Peringatan Syarat UAS');

        // 3. Complete remaining 2 pre-UTS logs + 4 post-UTS logs -> Layak UAS & UAS warning disappears
        foreach (['implementasi_awal', 'uts'] as $i => $ms) {
            CapstoneMentoringLog::create([
                'capstone_project_id' => $project->id,
                'submitted_by' => $this->sem6a->id,
                'session_date' => now()->subDays(2 - $i)->toDateString(),
                'milestone' => $ms,
                'topic' => "Bimbingan Pra-UTS Lanjutan {$i}",
                'progress_notes' => 'Progres pra-UTS lengkap',
                'status' => CapstoneMentoringLog::STATUS_APPROVED,
            ]);
        }
        foreach (['pengembangan_lanjutan', 'pengujian_evaluasi', 'uas', 'finalisasi'] as $i => $ms) {
            CapstoneMentoringLog::create([
                'capstone_project_id' => $project->id,
                'submitted_by' => $this->sem6a->id,
                'session_date' => now()->addDays($i + 1)->toDateString(),
                'milestone' => $ms,
                'topic' => "Bimbingan Pasca-UTS {$i}",
                'progress_notes' => 'Progres lanjutan',
                'status' => CapstoneMentoringLog::STATUS_APPROVED,
            ]);
        }

        $this->actingAs($this->sem6a)
            ->get(route('capstone.index'))
            ->assertOk()
            ->assertSee('Layak UAS');

        $this->actingAs($this->kaprodi)
            ->get(route('capstone.evaluations.index', ['project_id' => $project->id, 'stage' => 'uas']))
            ->assertOk()
            ->assertDontSee('Peringatan Syarat UAS');
    }

    public function test_capstone_peer_review_confidentiality_and_lecturer_visibility(): void
    {
        \App\Models\CapstoneLecturer::create([
            'dosen_id' => $this->dosen->id,
            'course_key' => \App\Models\CapstoneEvaluation::COURSE_CAPSTONE,
            'assigned_by' => $this->kaprodi->id,
            'is_active' => true,
        ]);

        $project = CapstoneProject::create([
            'academic_period_id' => $this->period->id,
            'group_number' => 1,
            'team_name' => 'Tim Peer Review',
            'title' => 'Sistem Kolaborasi Capstone',
            'status' => CapstoneProject::STATUS_ACTIVE,
            'created_by' => $this->sem6a->id,
        ]);

        $m1 = \App\Models\CapstoneMember::create([
            'capstone_project_id' => $project->id,
            'student_id' => $this->sem6a->id,
            'member_role' => \App\Models\CapstoneMember::ROLE_LEADER,
        ]);
        $m2 = \App\Models\CapstoneMember::create([
            'capstone_project_id' => $project->id,
            'student_id' => $this->sem6b->id,
            'member_role' => \App\Models\CapstoneMember::ROLE_MEMBER,
        ]);

        // Self-review is rejected
        $this->actingAs($this->sem6a)
            ->post(route('capstone.projects.peer-review', $project), [
                'stage' => 'uts',
                'reviews' => [
                    $m1->id => ['score' => 5, 'comment' => 'Nilai diri sendiri'],
                ],
            ])
            ->assertSessionHasErrors('reviews');

        // Student A reviews Student B confidentially
        $this->actingAs($this->sem6a)
            ->post(route('capstone.projects.peer-review', $project), [
                'stage' => 'uts',
                'reviews' => [
                    $m2->id => ['score' => 2, 'comment' => 'Jarang ikut rapat dan telat kirim tugas'],
                ],
            ])
            ->assertRedirect();

        // Student B CANNOT see Student A's confidential review or comment
        $this->actingAs($this->sem6b)
            ->get(route('capstone.evaluations.index', ['stage' => 'peer_review', 'peer_stage' => 'uts']))
            ->assertOk()
            ->assertDontSee('Jarang ikut rapat dan telat kirim tugas')
            ->assertDontSee('Perlu Perhatian');

        // Plotted dosen & Kaprodi CAN see the confidential peer review & PR badge on rubric table
        $this->actingAs($this->dosen)
            ->get(route('capstone.evaluations.index', ['project_id' => $project->id, 'stage' => 'peer_review']))
            ->assertOk()
            ->assertSee('2.00 / 5')
            ->assertSee('Perlu Perhatian')
            ->assertSee('Jarang ikut rapat dan telat kirim tugas');

        $this->actingAs($this->dosen)
            ->get(route('capstone.evaluations.index', ['project_id' => $project->id, 'stage' => 'uts']))
            ->assertOk()
            ->assertSee('PR: 2.0/5');
    }

    public function test_capstone_presentation_schedule_and_berita_acara_pdf(): void
    {
        \App\Models\CapstoneLecturer::create([
            'dosen_id' => $this->dosen->id,
            'course_key' => \App\Models\CapstoneEvaluation::COURSE_CAPSTONE,
            'assigned_by' => $this->kaprodi->id,
            'is_active' => true,
        ]);

        $project = CapstoneProject::create([
            'academic_period_id' => $this->period->id,
            'group_number' => 1,
            'team_name' => 'Tim Presentasi 1',
            'title' => 'Sistem Informasi Akademik Terpadu',
            'status' => CapstoneProject::STATUS_ACTIVE,
            'created_by' => $this->sem6a->id,
        ]);

        \App\Models\CapstoneMember::create([
            'capstone_project_id' => $project->id,
            'student_id' => $this->sem6a->id,
            'member_role' => \App\Models\CapstoneMember::ROLE_LEADER,
        ]);

        // Student cannot create presentations
        $this->actingAs($this->sem6a)
            ->post(route('capstone.presentations.store'), [
                'capstone_project_id' => $project->id,
                'stage' => 'uts',
                'scheduled_date' => '2027-04-10',
                'start_time' => '09:00',
                'mode' => 'offline',
                'status' => 'scheduled',
            ])
            ->assertForbidden();

        // Kaprodi schedules UTS presentation with examiners
        $this->actingAs($this->kaprodi)
            ->post(route('capstone.presentations.store'), [
                'capstone_project_id' => $project->id,
                'stage' => 'uts',
                'scheduled_date' => '2027-04-10',
                'start_time' => '09:00',
                'end_time' => '10:00',
                'mode' => 'offline',
                'location' => 'Lab Komputer 1',
                'examiner_capstone_id' => $this->dosen->id,
                'status' => 'scheduled',
                'minutes_notes' => 'Perbaiki ERD pada BAB III.',
            ])
            ->assertRedirect();

        $pres = \App\Models\CapstonePresentation::firstOrFail();

        // Student sees their presentation schedule and can download Berita Acara PDF
        $this->actingAs($this->sem6a)
            ->get(route('capstone.presentations.index'))
            ->assertOk()
            ->assertSee('Tim Presentasi 1')
            ->assertSee('Lab Komputer 1');

        $pdfResp = $this->actingAs($this->kaprodi)
            ->get(route('capstone.presentations.berita-acara', $pres));
        $pdfResp->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResp->headers->get('Content-Type'));
        $this->assertNotEmpty($pdfResp->getContent());

        // Student cannot delete presentation; Kaprodi can
        $this->actingAs($this->sem6a)
            ->delete(route('capstone.presentations.destroy', $pres))
            ->assertForbidden();

        $this->actingAs($this->kaprodi)
            ->delete(route('capstone.presentations.destroy', $pres))
            ->assertRedirect();

        $this->assertDatabaseMissing('capstone_presentations', ['id' => $pres->id]);
    }

    public function test_capstone_dummy_data_seeder_only_includes_active_2024_d1a24_students(): void
    {
        $genap = AcademicPeriod::firstOrCreate(
            ['code' => '20262'],
            [
                'name' => '2026/2027 Genap',
                'academic_year' => '2026/2027',
                'semester' => 'genap',
                'start_date' => '2027-02-01',
                'end_date' => '2027-06-30',
                'is_active' => false,
            ]
        );
        AcademicPeriod::setModuleOverride('capstone', $genap->id);

        $existingActiveD1a24 = User::where('role', 'mahasiswa')
            ->where('is_active', true)
            ->where(fn ($q) => $q->where('entry_year', 2024)->orWhere('identifier', 'like', 'D1A24%'))
            ->count();

        // Create 10 active 2024 / D1A24 students
        $activeIds = [];
        for ($i = 1; $i <= 10; $i++) {
            $u = User::factory()->create([
                'role' => 'mahasiswa',
                'is_active' => true,
                'entry_year' => 2024,
                'identifier' => 'D1A24' . str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'pddikti_status' => $i % 2 === 0 ? 'Aktif' : null,
            ]);
            $activeIds[] = $u->id;
        }

        // Excluded students: inactive, Cuti, Non-Aktif, different cohort
        $inactive = User::factory()->create(['role' => 'mahasiswa', 'is_active' => false, 'entry_year' => 2024, 'identifier' => 'D1A249001']);
        $cuti = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true, 'entry_year' => 2024, 'identifier' => 'D1A249002', 'pddikti_status' => 'Cuti']);
        $nonAktif = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true, 'entry_year' => 2024, 'identifier' => 'D1A249003', 'pddikti_status' => 'Non-Aktif']);
        $otherCohort = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true, 'entry_year' => 2023, 'identifier' => 'D1A239001']);

        // Run seeder twice to confirm idempotency
        (new \Database\Seeders\CapstoneDummyDataSeeder())->run();
        (new \Database\Seeders\CapstoneDummyDataSeeder())->run();

        $expectedCount = $existingActiveD1a24 + 10;
        $this->assertSame($expectedCount, \App\Models\CapstoneRoleInterest::where('academic_period_id', $genap->id)->count());
        $this->assertSame($expectedCount, \App\Models\CapstoneStudentPlot::where('academic_period_id', $genap->id)->count());
        $this->assertSame($expectedCount % 4, \App\Models\CapstoneStudentPlot::where('academic_period_id', $genap->id)->where('role_slot', \App\Models\CapstoneStudentPlot::SLOT_ADDITIONAL)->count());

        foreach ($activeIds as $sid) {
            $this->assertDatabaseHas('capstone_role_interests', ['academic_period_id' => $genap->id, 'student_id' => $sid]);
            $this->assertDatabaseHas('capstone_student_plots', ['academic_period_id' => $genap->id, 'student_id' => $sid]);
        }

        foreach ([$inactive, $cuti, $nonAktif, $otherCohort] as $excluded) {
            $this->assertDatabaseMissing('capstone_role_interests', ['student_id' => $excluded->id]);
            $this->assertDatabaseMissing('capstone_student_plots', ['student_id' => $excluded->id]);
        }
    }
}

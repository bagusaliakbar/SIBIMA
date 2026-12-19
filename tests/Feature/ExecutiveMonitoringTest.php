<?php

namespace Tests\Feature;

use App\Models\AcademicPeriod;
use App\Models\LmsCourseAudit;
use App\Models\MbkmPartner;
use App\Models\MbkmRegistration;
use App\Models\MentoringSession;
use App\Models\Thesis;
use App\Models\User;
use App\Services\MoodleLmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExecutiveMonitoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_and_kaprodi_can_access_executive_monitoring_pages(): void
    {
        $mahasiswa = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true]);
        $dosen = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
        $kaprodi = User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);

        $this->actingAs($mahasiswa)->get(route('executive.ta.index', 'funnel'))->assertForbidden();
        $this->actingAs($dosen)->get(route('executive.mbkm.index', 'ringkasan'))->assertForbidden();

        $this->actingAs($kaprodi)->get(route('executive.ta.index', 'funnel'))->assertOk();
        $this->actingAs($kaprodi)->get(route('executive.mbkm.index', 'ringkasan'))->assertOk();
        $this->actingAs($kaprodi)->get(route('executive.ta.index', 'invalid-section'))->assertNotFound();
        $this->actingAs($kaprodi)->get(route('executive.mbkm.index', 'invalid-section'))->assertNotFound();
    }

    public function test_all_tugas_akhir_and_mbkm_monitoring_sections_render_real_data(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $dosen = User::factory()->create(['role' => 'dosen', 'is_active' => true, 'name' => 'Dosen Pengampu Test']);
        $student = User::factory()->create([
            'role' => 'mahasiswa',
            'is_active' => true,
            'name' => 'Mahasiswa Uji Eksekutif',
            'identifier' => 'D1A230999',
            'entry_year' => 2023,
            'study_program' => 'S1 Sistem Informasi',
        ]);

        $period = AcademicPeriod::create([
            'code' => '20261',
            'name' => '2026/2027 Ganjil',
            'academic_year' => '2026/2027',
            'semester' => 'Ganjil',
            'start_date' => '2026-09-01',
            'end_date' => '2027-01-31',
            'is_active' => true,
        ]);

        $thesis = Thesis::create([
            'student_id' => $student->id,
            'pembimbing1_id' => $dosen->id,
            'title' => 'Implementasi Dashboard Eksekutif SIBIMA',
            'status' => 'active',
        ]);

        MentoringSession::create([
            'thesis_id' => $thesis->id,
            'dosen_id' => $dosen->id,
            'scheduled_at' => now()->subDays(5),
            'topic' => 'Bimbingan Bab 1',
            'status' => 'completed',
            'is_absent' => false,
        ]);

        $partner = MbkmPartner::create([
            'name' => 'PT Mitra Teknologi Nusantara',
            'city' => 'Subang',
            'is_active' => true,
        ]);

        MbkmRegistration::create([
            'academic_period_id' => $period->id,
            'student_id' => $student->id,
            'supervisor_id' => $dosen->id,
            'mbkm_partner_id' => $partner->id,
            'program_type' => 'magang',
            'partner_name' => $partner->name,
            'activity_title' => 'Pengembangan Sistem Informasi',
            'start_date' => '2026-09-01',
            'end_date' => '2027-01-31',
            'status' => MbkmRegistration::STATUS_APPROVED,
        ]);

        foreach (['funnel', 'bimbingan', 'kritis', 'seminar-sidang', 'kelulusan', 'beban', 'masa-studi', 'belum-judul'] as $section) {
            $this->actingAs($admin)
                ->get(route('executive.ta.index', $section))
                ->assertOk();
        }

        $this->actingAs($admin)
            ->get(route('executive.ta.index', 'bimbingan'))
            ->assertSee('Mahasiswa Uji Eksekutif')
            ->assertSee('Implementasi Dashboard Eksekutif SIBIMA');

        foreach (['ringkasan', 'logbook-absensi', 'bimbingan-seminar', 'nilai-konversi', 'mitra-mou', 'beban'] as $section) {
            $this->actingAs($admin)
                ->get(route('executive.mbkm.index', $section))
                ->assertOk();
        }

        $this->actingAs($admin)
            ->get(route('executive.mbkm.index', 'mitra-mou'))
            ->assertSee('PT Mitra Teknologi Nusantara');
    }

    public function test_perwalian_perkuliahan_lms_audit_and_alumni_pillars_work(): void
    {
        $kaprodi = User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);
        $period = AcademicPeriod::create([
            'code' => '20261',
            'name' => '2026/2027 Ganjil',
            'academic_year' => '2026/2027',
            'semester' => 'Ganjil',
            'start_date' => '2026-09-01',
            'end_date' => '2027-01-31',
            'is_active' => true,
        ]);

        foreach (['cakupan', 'ews', 'krs-ipk', 'kinerja-pa', 'wilayah', 'tren'] as $section) {
            $this->actingAs($kaprodi)
                ->get(route('executive.perwalian.index', $section))
                ->assertOk();
        }

        foreach (['alumni', 'tracer', 'kepuasan', 'masukan'] as $section) {
            $this->actingAs($kaprodi)
                ->get(route('executive.alumni.index', $section))
                ->assertOk();
        }

        app(MoodleLmsService::class)->saveConfig([
            'url' => 'https://lms.unsub.ac.id',
            'service' => 'moodle_mobile_app',
            'token' => 'valid-token-123',
            'enabled' => true,
        ]);

        Http::fake(function ($request) {
            $fn = $request->data()['wsfunction'] ?? '';

            if ($fn === 'core_course_get_courses_by_field') {
                return Http::response([
                    'courses' => [
                        ['id' => 1247, 'shortname' => 'SI12627-UNI121', 'fullname' => 'Pendidikan Pancasila', 'categoryid' => 25, 'categoryname' => 'Sistem Informasi - Semester Ganjil', 'visible' => 1],
                    ],
                ], 200);
            }

            if ($fn === 'core_enrol_get_enrolled_users') {
                return Http::response([
                    ['id' => 10, 'fullname' => 'Ujang Charda', 'username' => '0411107702', 'email' => 'ujangch@unsub.ac.id', 'lastaccess' => time() - 3600, 'roles' => [['shortname' => 'editingteacher']]],
                    ['id' => 21, 'fullname' => 'fauzi febrian', 'username' => 'd1a260001', 'email' => 'fauzi@unsub.ac.id', 'lastaccess' => time() - 3600, 'roles' => [['shortname' => 'student']]],
                ], 200);
            }

            if ($fn === 'core_course_get_contents') {
                return Http::response([
                    ['id' => 1, 'name' => 'Pertemuan 1', 'section' => 1, 'modules' => [
                        ['id' => 101, 'name' => 'RPS', 'modname' => 'resource'],
                        ['id' => 102, 'name' => 'Tugas 1', 'modname' => 'assign'],
                    ]],
                ], 200);
            }

            return Http::response([], 200);
        });

        $this->actingAs($kaprodi)
            ->postJson(route('executive.pbm.sync-audit'), [
                'academic_period_id' => $period->id,
                'category_id' => 25,
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('stats.courses_audited', 1);

        $this->assertDatabaseHas('lms_course_audits', [
            'academic_period_id' => $period->id,
            'moodle_course_id' => 1247,
            'shortname' => 'SI12627-UNI121',
            'assignment_count' => 1,
            'resource_count' => 1,
        ]);

        foreach (['audit-kelas', 'dosen', 'mahasiswa', 'evaluasi', 'progres', 'export'] as $section) {
            $this->actingAs($kaprodi)
                ->get(route('executive.pbm.index', $section))
                ->assertOk();
        }

        $this->actingAs($kaprodi)
            ->get(route('executive.pbm.export-excel'))
            ->assertOk();

        $this->actingAs($kaprodi)
            ->get(route('analytics.index'))
            ->assertOk()
            ->assertSee('chartGraduationRepo')
            ->assertSee('chartCriticalRevisions');
    }
}

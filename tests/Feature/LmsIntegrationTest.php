<?php

namespace Tests\Feature;

use App\Models\AcademicAdvisor;
use App\Models\AcademicPeriod;
use App\Models\LmsStudentSnapshot;
use App\Models\Setting;
use App\Models\User;
use App\Services\MoodleLmsService;
use App\Services\PerwalianEarlyWarningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LmsIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role): User
    {
        return User::factory()->create([
            'role' => $role,
            'is_active' => true,
        ]);
    }

    public function test_only_admin_and_kaprodi_can_access_lms_integration(): void
    {
        $mahasiswa = $this->createUser('mahasiswa');
        $dosen = $this->createUser('dosen');
        $kaprodi = $this->createUser('kaprodi');
        $admin = $this->createUser('admin');

        $this->actingAs($mahasiswa)->get(route('system-management.lms.index'))->assertForbidden();
        $this->actingAs($dosen)->get(route('system-management.lms.index'))->assertForbidden();
        $this->actingAs($kaprodi)->get(route('system-management.lms.index'))->assertOk();
        $this->actingAs($admin)->get(route('system-management.lms.index'))->assertOk();
    }

    public function test_config_update_encrypts_token_and_preserves_when_blank(): void
    {
        $kaprodi = $this->createUser('kaprodi');

        $this->actingAs($kaprodi)
            ->put(route('system-management.lms.update'), [
                'lms_url' => 'https://lms.unsub.ac.id/',
                'lms_service' => 'moodle_mobile_app',
                'lms_token' => 'secret-moodle-token-1234567890abcd',
                'lms_category_id' => 12,
                'lms_enabled' => '1',
            ])
            ->assertRedirect(route('system-management.lms.index'));

        $rawStored = Setting::where('key', 'lms_moodle_token')->value('value');
        $this->assertNotNull($rawStored);
        $this->assertNotSame('secret-moodle-token-1234567890abcd', $rawStored);
        $this->assertSame('secret-moodle-token-1234567890abcd', Crypt::decryptString($rawStored));
        $this->assertSame('https://lms.unsub.ac.id', Setting::get('lms_moodle_url'));

        // Updating without lms_token keeps existing token
        $this->actingAs($kaprodi)
            ->put(route('system-management.lms.update'), [
                'lms_url' => 'https://lms.unsub.ac.id',
                'lms_service' => 'moodle_mobile_app',
                'lms_token' => '',
                'lms_category_id' => 15,
                'lms_enabled' => '1',
            ])
            ->assertRedirect(route('system-management.lms.index'));

        $this->assertSame('secret-moodle-token-1234567890abcd', app(MoodleLmsService::class)->getToken());
        $this->assertSame('15', Setting::get('lms_moodle_category_id'));
    }

    public function test_generate_token_fetches_and_verifies_moodle_token(): void
    {
        $admin = $this->createUser('admin');

        Http::fake([
            'https://lms.unsub.ac.id/login/token.php' => Http::response([
                'token' => 'generated-token-9988776655443322',
            ], 200),
            'https://lms.unsub.ac.id/webservice/rest/server.php' => Http::response([
                'sitename' => 'E-Learning Universitas Subang',
                'username' => 'fasilkom_mgr',
                'fullname' => 'Manager Fasilkom',
                'userid' => 42,
                'release' => '4.5.1',
                'version' => '2024100701',
                'functions' => [
                    ['name' => 'core_course_get_categories'],
                    ['name' => 'core_course_get_courses_by_field'],
                    ['name' => 'core_enrol_get_enrolled_users'],
                ],
            ], 200),
        ]);

        $this->actingAs($admin)
            ->post(route('system-management.lms.generate-token'), [
                'lms_url' => 'https://lms.unsub.ac.id',
                'lms_service' => 'moodle_mobile_app',
                'moodle_username' => 'fasilkom_mgr',
                'moodle_password' => 'top-secret-password',
            ])
            ->assertRedirect(route('system-management.lms.index'))
            ->assertSessionHas('success');

        $service = app(MoodleLmsService::class);
        $this->assertSame('generated-token-9988776655443322', $service->getToken());

        $config = $service->getConfig();
        $this->assertTrue($config['enabled']);
        $this->assertSame('E-Learning Universitas Subang', $config['last_site_info']['sitename']);
        $this->assertTrue($config['last_site_info']['capabilities']['categories']);
        $this->assertFalse($config['last_site_info']['capabilities']['grades']);
    }

    public function test_explorer_endpoints_return_normalized_data_and_handle_permission_fallback(): void
    {
        $kaprodi = $this->createUser('kaprodi');
        app(MoodleLmsService::class)->saveConfig([
            'url' => 'https://lms.unsub.ac.id',
            'service' => 'moodle_mobile_app',
            'token' => 'valid-token-123',
            'enabled' => true,
        ]);

        Http::fake(function ($request) {
            $fn = $request->data()['wsfunction'] ?? '';

            if ($fn === 'core_course_get_categories') {
                return Http::response([
                    ['id' => 5, 'name' => 'Fakultas Ilmu Komputer', 'parent' => 0, 'coursecount' => 18, 'depth' => 1],
                ], 200);
            }

            if ($fn === 'core_course_get_courses_by_field') {
                return Http::response([
                    'exception' => 'moodle_exception',
                    'errorcode' => 'accessexception',
                    'message' => 'Access control exception',
                ], 200);
            }

            if ($fn === 'core_webservice_get_site_info') {
                return Http::response([
                    'sitename' => 'E-Learning Universitas Subang',
                    'userid' => 42,
                    'username' => 'fasilkom_mgr',
                    'fullname' => 'Manager Fasilkom',
                    'functions' => [],
                ], 200);
            }

            if ($fn === 'core_enrol_get_users_courses') {
                return Http::response([
                    ['id' => 101, 'shortname' => 'SI-401', 'fullname' => 'Sistem Informasi Manajemen', 'category' => 5, 'enrolledusercount' => 35, 'visible' => 1],
                ], 200);
            }

            if ($fn === 'core_enrol_get_enrolled_users') {
                return Http::response([
                    ['id' => 10, 'fullname' => 'Bagus Ali Akbar', 'username' => 'dosen01', 'email' => 'bagus@unsub.ac.id', 'lastaccess' => time() - 3600, 'roles' => [['shortname' => 'editingteacher']]],
                    ['id' => 20, 'fullname' => 'Riska Nuril', 'username' => 'D1A230062', 'email' => 'riska@unsub.ac.id', 'lastaccess' => 0, 'roles' => [['shortname' => 'student']]],
                ], 200);
            }

            if ($fn === 'core_course_get_contents') {
                return Http::response([
                    ['id' => 1, 'name' => 'Pertemuan 1', 'section' => 1, 'modules' => [['id' => 55, 'name' => 'RPS & Kontrak Kuliah', 'modname' => 'resource', 'visible' => 1]]],
                ], 200);
            }

            if ($fn === 'mod_assign_get_assignments') {
                return Http::response([
                    'courses' => [
                        ['id' => 101, 'assignments' => [['id' => 9, 'name' => 'Tugas Analisis Proses Bisnis', 'duedate' => time() + 86400, 'grade' => 100]]],
                    ],
                ], 200);
            }

            return Http::response([], 200);
        });

        $this->actingAs($kaprodi)
            ->getJson(route('system-management.lms.explore.categories'))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('items.0.name', 'Fakultas Ilmu Komputer');

        $this->actingAs($kaprodi)
            ->getJson(route('system-management.lms.explore.courses'))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('source', 'user_enrolled')
            ->assertJsonPath('items.0.shortname', 'SI-401');

        $this->actingAs($kaprodi)
            ->getJson(route('system-management.lms.explore.course-detail', 101))
            ->assertOk()
            ->assertJsonPath('teachers.0.fullname', 'Bagus Ali Akbar')
            ->assertJsonPath('students.0.lastaccess_human', 'Belum pernah akses')
            ->assertJsonPath('sections.0.modules.0.modname', 'resource')
            ->assertJsonPath('assignments.0.name', 'Tugas Analisis Proses Bisnis');
    }

    public function test_sync_perwalian_matches_npm_flags_default_email_and_feeds_ews_and_filters(): void
    {
        $kaprodi = $this->createUser('kaprodi');
        $dosen = $this->createUser('dosen');
        $period = AcademicPeriod::create([
            'code' => '20261',
            'name' => '2026/2027 Ganjil',
            'academic_year' => '2026/2027',
            'semester' => 'Ganjil',
            'start_date' => '2026-09-01',
            'end_date' => '2027-01-31',
            'is_active' => true,
        ]);

        $activeStudent = User::factory()->create([
            'role' => 'mahasiswa',
            'is_active' => true,
            'name' => 'Fauzi Febrian',
            'identifier' => 'D1A260001',
            'entry_year' => 2026,
        ]);
        $passiveStudent = User::factory()->create([
            'role' => 'mahasiswa',
            'is_active' => true,
            'name' => 'Rangga Bambang',
            'identifier' => 'D1A260003',
            'entry_year' => 2026,
        ]);

        AcademicAdvisor::create(['student_id' => $activeStudent->id, 'advisor_id' => $dosen->id]);
        AcademicAdvisor::create(['student_id' => $passiveStudent->id, 'advisor_id' => $dosen->id]);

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
                        ['id' => 1247, 'shortname' => 'SI12627-UNI121', 'fullname' => 'Pendidikan Pancasila', 'categoryid' => 25, 'categoryname' => 'Sistem Informasi - Semester Ganjil TA 2026-2027', 'visible' => 1],
                    ],
                ], 200);
            }

            if ($fn === 'core_enrol_get_enrolled_users') {
                return Http::response([
                    ['id' => 10, 'fullname' => 'Ujang Charda', 'username' => '0411107702', 'email' => 'ujangch@unsub.ac.id', 'lastaccess' => time() - 3600, 'roles' => [['shortname' => 'editingteacher']]],
                    ['id' => 21, 'fullname' => 'fauzi febrian', 'username' => 'd1a260001', 'email' => 'fauzi@unsub.ac.id', 'lastaccess' => time() - 86400, 'roles' => [['shortname' => 'student']]],
                    ['id' => 22, 'fullname' => 'rangga bambang', 'username' => 'd1a260003', 'email' => 'd1a260003@tolong.diganti.emailnya', 'lastaccess' => time() - (20 * 86400), 'roles' => [['shortname' => 'student']]],
                    ['id' => 23, 'fullname' => 'unknown student', 'username' => 'd1a999999', 'email' => 'x@unsub.ac.id', 'lastaccess' => 0, 'roles' => [['shortname' => 'student']]],
                ], 200);
            }

            return Http::response([], 200);
        });

        $this->actingAs($kaprodi)
            ->postJson(route('system-management.lms.sync-perwalian'), [
                'academic_period_id' => $period->id,
                'category_id' => 25,
                'category_name' => 'Sistem Informasi - Semester Ganjil TA 2026-2027',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('stats.courses_scanned', 1)
            ->assertJsonPath('stats.matched_students', 2)
            ->assertJsonPath('stats.unmatched_students', 1)
            ->assertJsonPath('stats.passive_count', 1)
            ->assertJsonPath('stats.email_default_count', 1);

        $this->assertDatabaseHas('lms_student_snapshots', [
            'academic_period_id' => $period->id,
            'student_id' => $passiveStudent->id,
            'email_needs_update' => true,
            'course_count' => 1,
        ]);

        // Verify Perwalian students page displays badges and filters properly
        $this->actingAs($dosen)
            ->get(route('perwalian.students.index', ['period_id' => $period->id, 'lms_status' => 'email_default']))
            ->assertOk()
            ->assertSee('Rangga Bambang')
            ->assertSee('Email LMS Default')
            ->assertDontSee('Fauzi Febrian');

        // Verify Early Warning Service flags passive LMS student
        $ews = app(PerwalianEarlyWarningService::class)->analyze([$activeStudent->id, $passiveStudent->id], $period->id);
        $this->assertSame(1, $ews['summary']['lms_passive_count']);
        $this->assertArrayHasKey($passiveStudent->id, $ews['by_student']);
        $this->assertSame('lms_passive', $ews['by_student'][$passiveStudent->id]['reasons'][0]['code']);
    }
}

<?php

namespace Tests\Feature;

use App\Models\AcademicPeriod;
use App\Models\AlumniProfile;
use App\Models\EmployerSatisfactionSurvey;
use App\Models\SatisfactionSurvey;
use App\Models\SatisfactionSurveyQuestion;
use App\Models\TracerStudyResponse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TracerStudyTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role, array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'name' => ucfirst($role) . ' Test',
            'identifier' => strtoupper($role) . '-' . uniqid(),
            'email' => $role . '-' . uniqid() . '@example.com',
            'role' => $role,
            'is_active' => true,
            'study_program' => 'Sistem Informasi',
            'entry_year' => 2020,
        ], $overrides));
    }

    public function test_tracer_study_access_control_and_graduation_gating(): void
    {
        $activeStudent = $this->createUser('mahasiswa');
        $this->actingAs($activeStudent)
            ->get('/portal/switch/tracer_study')
            ->assertRedirect('/tracer-study/survei-pengguna');

        $this->actingAs($activeStudent)
            ->get('/tracer-study/kuesioner')
            ->assertRedirect('/tracer-study/survei-pengguna');

        $graduatedStudent = $this->createUser('mahasiswa', ['pddikti_status' => 'Lulus']);
        $this->actingAs($graduatedStudent)
            ->get('/portal/switch/tracer_study')
            ->assertRedirect('/tracer-study/kuesioner');

        $this->actingAs($graduatedStudent)
            ->get('/tracer-study/kuesioner')
            ->assertOk()
            ->assertSee('Tracer Study')
            ->assertSee('Survei Kepuasan')
            ->assertDontSee('Rekap Tracer Study');

        $dosen = $this->createUser('dosen');
        $this->actingAs($dosen)
            ->get('/portal/switch/tracer_study')
            ->assertRedirect('/tracer-study/survei-pengguna');

        $this->actingAs($dosen)
            ->get('/tracer-study/survei-pengguna')
            ->assertOk()
            ->assertSee('Survei Kepuasan Dosen Terhadap Layanan Manajemen Fakultas')
            ->assertDontSee('Survei Kepuasan Pengguna Lulusan Terhadap Manajemen Fakultas')
            ->assertDontSee('Survei Kepuasan Mahasiswa Terhadap Manajemen dari Segi Layanan Kemahasiswaan')
            ->assertDontSee('Rekap Tracer Study');

        foreach (['kaprodi', 'admin'] as $role) {
            $user = $this->createUser($role);
            $this->actingAs($user)
                ->get('/portal/switch/tracer_study')
                ->assertRedirect('/tracer-study');

            $this->actingAs($user)
                ->get('/tracer-study')
                ->assertOk()
                ->assertSee('Rekap Tracer Study');
        }

        $mitra = $this->createUser('mitra');
        $this->actingAs($mitra)
            ->get('/portal/switch/tracer_study')
            ->assertRedirect('/tracer-study/survei-pengguna');
    }

    private function dosenSurveyPayload(array $overrides = []): array
    {
        $answers = [];
        foreach (SatisfactionSurvey::DOSEN_SECTIONS as $section) {
            foreach (array_keys($section['items']) as $key) {
                $answers[$key] = 4;
            }
        }

        return array_merge([
            'answers' => $answers,
            'feedback' => 'Pelayanan tata pamong sangat baik.',
        ], $overrides);
    }

    public function test_role_based_satisfaction_survey_permissions_and_public_forms(): void
    {
        $scores = [
            'score_reliability' => 4,
            'score_responsiveness' => 4,
            'score_assurance' => 3,
            'score_empathy' => 4,
            'score_tangibles' => 4,
            'feedback' => 'Layanan baik.',
        ];

        $dosen = $this->createUser('dosen');
        $this->actingAs($dosen)
            ->get('/tracer-study/survei-kepuasan/dosen/isi')
            ->assertOk()
            ->assertSee('SEGI TATA PAMONG, TATA KELOLA, DAN KEPEMIMPINAN')
            ->assertSee('Dharma Pendidikan (Pengajaran)');
        $this->actingAs($dosen)->get('/tracer-study/survei-kepuasan/mahasiswa/isi')->assertForbidden();
        $this->actingAs($dosen)->post('/tracer-study/survei-kepuasan/dosen', $this->dosenSurveyPayload())->assertRedirect('/tracer-study/survei-pengguna');
        $this->actingAs($dosen)->post('/tracer-study/survei-kepuasan/mahasiswa', $scores)->assertForbidden();
        $this->actingAs($dosen)->post('/tracer-study/survei-kepuasan/mitra', $scores)->assertForbidden();
        $this->actingAs($dosen)->post('/tracer-study/survei-kepuasan/alumni', $scores)->assertForbidden();

        $this->assertDatabaseHas('satisfaction_surveys', [
            'category' => 'dosen',
            'user_id' => $dosen->id,
            'respondent_name' => $dosen->name,
            'faculty' => 'Fakultas Ilmu Komputer',
            'respondent_unit' => 'Program Studi Sistem Informasi',
        ]);

        $admin = $this->createUser('admin');
        $this->actingAs($admin)
            ->get('/tracer-study/survei-pengguna')
            ->assertOk()
            ->assertSee('Hasil Survei Kepuasan')
            ->assertSee('Rincian Hasil Survei Kepuasan Dosen (20 Indikator)')
            ->assertSee('Pelayanan tata pamong sangat baik.');

        $activeStudent = $this->createUser('mahasiswa');
        $this->actingAs($activeStudent)->post('/tracer-study/survei-kepuasan/mahasiswa', $scores)->assertRedirect('/tracer-study/survei-pengguna');
        $this->actingAs($activeStudent)->post('/tracer-study/survei-kepuasan/dosen', $scores)->assertForbidden();
        $this->actingAs($activeStudent)->post('/tracer-study/survei-kepuasan/alumni', $scores)->assertForbidden();

        $alumni = $this->createUser('mahasiswa', ['pddikti_status' => 'Lulus']);
        $this->actingAs($alumni)
            ->get('/tracer-study/survei-kepuasan/alumni/isi')
            ->assertOk()
            ->assertSee('KUALITAS LAYANAN MANAJEMEN FAKULTAS')
            ->assertSee('SEGI INPUT, PROSES, DAN HASIL/MANFAAT YANG DIDAPATKAN')
            ->assertSee('Input (SDM/ dana/ sarpras/ informasi)');
        $this->actingAs($alumni)->post('/tracer-study/survei-kepuasan/alumni', [
            'answers' => [
                'score_reliability' => 4,
                'score_responsiveness' => 4,
                'score_assurance' => 3,
                'score_empathy' => 4,
                'score_tangibles' => 4,
                'alumni_input' => 4,
                'alumni_proses' => 3,
                'alumni_hasil_manfaat' => 4,
            ],
            'feedback' => 'Layanan alumni sangat membantu.',
        ])->assertRedirect('/tracer-study/survei-pengguna');
        $this->actingAs($alumni)->post('/tracer-study/survei-kepuasan/mahasiswa', $scores)->assertForbidden();
        $this->actingAs($alumni)->post('/tracer-study/survei-kepuasan/dosen', $scores)->assertForbidden();

        $mitra = $this->createUser('mitra');
        $this->actingAs($mitra)->post('/tracer-study/survei-kepuasan/mitra', $scores)->assertRedirect('/tracer-study/survei-pengguna');
        $this->actingAs($mitra)->post('/tracer-study/survei-kepuasan/dosen', $scores)->assertForbidden();

        $this->get('/survei-kepuasan/tendik')->assertOk()->assertSee('Tenaga Pendidikan');
        $this->post('/survei-kepuasan/tendik', array_merge($scores, [
            'respondent_name' => 'Staf Akademik',
            'respondent_unit' => 'BAAK Fasilkom',
        ]))->assertRedirect('/survei-kepuasan/tendik');

        $this->assertDatabaseHas('satisfaction_surveys', [
            'category' => 'tendik',
            'respondent_name' => 'Staf Akademik',
        ]);
    }

    public function test_graduated_student_submits_questionnaire_and_syncs_alumni_profile(): void
    {
        $student = $this->createUser('mahasiswa', [
            'name' => 'Alumni Tracer',
            'identifier' => 'D1A200201',
            'pddikti_status' => 'Lulus',
        ]);

        $this->actingAs($student)
            ->get('/tracer-study/kuesioner')
            ->assertOk()
            ->assertSee('Kuesioner Tracer Study')
            ->assertSee('Standar Nasional Kemdiktisaintek')
            ->assertSee('F1201')
            ->assertSee('F21–F27')
            ->assertSee('F301')
            ->assertSee('Bagaimana Anda menggambarkan situasi Anda saat ini?')
            ->assertSee('Menurut Anda seberapa besar penekanan pada metode pembelajaran')
            ->assertSee('Sangat Besar')
            ->assertSee('Tidak Sama Sekali');

        $this->actingAs($student)
            ->post('/tracer-study/kuesioner', [
                'survey_year' => 2026,
                'nik' => '3213010101010001',
                'npwp' => '123456789012345',
                'name' => 'Alumni Tracer',
                'study_program' => 'Sistem Informasi',
                'graduation_year' => 2026,
                'email' => 'tracer@example.com',
                'phone_number' => '081234567890',
                'f8' => 1,
                'f502' => 2,
                'f505' => 7000000,
                'f5a1' => 'Jawa Barat',
                'f5a2' => 'Bandung',
                'f1101' => 3,
                'company_name' => 'PT Digital Nusantara',
                'job_title' => 'Product Engineer',
                'f14' => 1,
                'f15' => 2,
                'competencies' => [
                    'etika' => 5,
                    'keahlian' => 4,
                ],
                'extra_answers' => [
                    'f504' => '1',
                    'f5d' => '2',
                    'f1201' => '1',
                    'f1762' => '5',
                    'f21' => '4',
                    'f301' => '1',
                    'f302' => '3',
                    'f404' => '1',
                    'f6' => '10',
                    'f7' => '4',
                    'f7a' => '2',
                    'f901' => '1',
                    'f1001' => '1',
                ],
            ])
            ->assertRedirect('/tracer-study/kuesioner');

        $this->assertDatabaseHas('tracer_study_responses', [
            'nim' => 'D1A200201',
            'nik' => '3213010101010001',
            'npwp' => '123456789012345',
            'survey_year' => 2026,
            'f8' => 1,
            'f502' => 2,
            'company_name' => 'PT Digital Nusantara',
        ]);

        $saved = TracerStudyResponse::where('nim', 'D1A200201')->firstOrFail();
        $this->assertSame('1', (string) ($saved->extra_answers['f504'] ?? ''));
        $this->assertSame(5, $saved->extra_answers['f1761'] ?? null);
        $this->assertSame('5', (string) ($saved->extra_answers['f1762'] ?? ''));
        $this->assertSame('10', (string) ($saved->extra_answers['f6'] ?? ''));
        $this->assertSame('1', (string) ($saved->extra_answers['f901'] ?? ''));

        $this->assertDatabaseHas('alumni_profiles', [
            'nim' => 'D1A200201',
            'employment_status' => 'working',
            'company_name' => 'PT Digital Nusantara',
            'field_relevance' => 'tinggi',
            'waiting_period_months' => 2,
        ]);
    }

    public function test_manager_can_verify_import_kemdikti_csv_and_export_excel_pdf(): void
    {
        $admin = $this->createUser('admin');

        $this->actingAs($admin)
            ->get('/tracer-study/import-template')
            ->assertOk();

        $csv = implode("\n", [
            'tahun_survei,nimhsmsmh,nmmhsmsmh,prodi,tahun_lulus,emailmsmh,telpomsmh,f8,f502,f505,f5a1,f5a2,f1101,perusahaan,jabatan,f14,f15',
            '2026,D1A190301,Citra Alumni,Teknik Informatika,2024,citra@example.com,081111222333,3,1,9000000,Jawa Barat,Subang,4,CV Kreasi Mandiri,CEO,1,2',
        ]);

        $file = UploadedFile::fake()->createWithContent('kemdikti_tracer.csv', $csv);

        $this->actingAs($admin)
            ->post('/tracer-study/import', ['file' => $file])
            ->assertRedirect('/tracer-study');

        $this->assertDatabaseHas('tracer_study_responses', [
            'nim' => 'D1A190301',
            'f8' => 3,
            'status' => 'approved',
        ]);
        $this->assertDatabaseHas('alumni_profiles', [
            'nim' => 'D1A190301',
            'employment_status' => 'entrepreneur',
        ]);

        // Test manual verify flow
        $pending = TracerStudyResponse::create([
            'survey_year' => 2026,
            'nim' => 'D1A190302',
            'name' => 'Pending Alumni',
            'f8' => 1,
            'status' => 'submitted',
        ]);

        $this->actingAs($admin)
            ->post('/tracer-study/' . $pending->id . '/verify')
            ->assertRedirect();

        $this->assertDatabaseHas('tracer_study_responses', [
            'id' => $pending->id,
            'status' => 'approved',
        ]);

        $this->actingAs($admin)->get('/tracer-study/export/excel')->assertOk();
        $this->actingAs($admin)->get('/tracer-study/export/pdf')->assertOk();
    }

    public function test_public_employer_satisfaction_survey_submission_and_lkps_view(): void
    {
        AlumniProfile::create([
            'nim' => 'D1A200401',
            'name' => 'Alumni Dinilai',
        ]);

        $this->get('/survei-pengguna-lulusan')
            ->assertOk()
            ->assertSee('Survei Kepuasan Pengguna Lulusan');

        $this->post('/survei-pengguna-lulusan', [
            'alumni_name' => 'Alumni Dinilai',
            'alumni_nim' => 'D1A200401',
            'study_program' => 'Sistem Informasi',
            'graduation_year' => 2024,
            'respondent_name' => 'Pak HRD',
            'respondent_position' => 'Engineering Manager',
            'company_name' => 'PT Maju Bersama',
            'score_ethics' => 4,
            'score_expertise' => 4,
            'score_english' => 3,
            'score_it' => 4,
            'score_communication' => 4,
            'score_teamwork' => 4,
            'score_development' => 3,
            'feedback' => 'Sangat baik dalam pengembangan sistem.',
        ])->assertRedirect('/survei-pengguna-lulusan');

        $this->assertDatabaseHas('employer_satisfaction_surveys', [
            'alumni_nim' => 'D1A200401',
            'company_name' => 'PT Maju Bersama',
        ]);

        $kaprodi = $this->createUser('kaprodi');
        $this->actingAs($kaprodi)
            ->get('/tracer-study/survei-pengguna')
            ->assertOk()
            ->assertSee('Hasil Survei Kepuasan')
            ->assertSee('PT Maju Bersama')
            ->assertSee('Tabel 8.e.2 LKPS');
    }

    public function test_satisfaction_survey_and_tracer_study_are_scoped_per_academic_period(): void
    {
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

        $dosen = $this->createUser('dosen');
        $alumni = $this->createUser('mahasiswa', [
            'identifier' => 'D1A200999',
            'pddikti_status' => 'Lulus',
        ]);

        $scores = [
            'score_reliability' => 4,
            'score_responsiveness' => 4,
            'score_assurance' => 4,
            'score_empathy' => 4,
            'score_tangibles' => 4,
        ];

        $this->actingAs($dosen)->post('/tracer-study/survei-kepuasan/dosen', $this->dosenSurveyPayload())->assertRedirect();
        $this->actingAs($alumni)->post('/tracer-study/kuesioner', [
            'survey_year' => 2026,
            'name' => $alumni->name,
            'f8' => 1,
            'f502' => 1,
        ])->assertRedirect();

        // Switch active period to Genap
        $ganjil->update(['is_active' => false]);
        $genap->update(['is_active' => true]);

        $this->actingAs($dosen)->post('/tracer-study/survei-kepuasan/dosen', $this->dosenSurveyPayload())->assertRedirect();
        $this->actingAs($alumni)->post('/tracer-study/kuesioner', [
            'survey_year' => 2026,
            'name' => $alumni->name,
            'f8' => 1,
            'f502' => 1,
        ])->assertRedirect();

        $this->assertDatabaseHas('satisfaction_surveys', [
            'user_id' => $dosen->id,
            'category' => 'dosen',
            'academic_period_id' => $ganjil->id,
        ]);
        $this->assertDatabaseHas('satisfaction_surveys', [
            'user_id' => $dosen->id,
            'category' => 'dosen',
            'academic_period_id' => $genap->id,
        ]);
        $this->assertDatabaseHas('tracer_study_responses', [
            'nim' => 'D1A200999',
            'academic_period_id' => $ganjil->id,
        ]);
        $this->assertDatabaseHas('tracer_study_responses', [
            'nim' => 'D1A200999',
            'academic_period_id' => $genap->id,
        ]);
    }

    public function test_admin_and_kaprodi_can_manage_dynamic_survey_questions_and_points(): void
    {
        $dosen = $this->createUser('dosen');
        $mahasiswa = $this->createUser('mahasiswa');
        $kaprodi = $this->createUser('kaprodi');

        $this->actingAs($dosen)->get('/tracer-study/kelola-survei')->assertForbidden();
        $this->actingAs($mahasiswa)->get('/tracer-study/kelola-survei')->assertForbidden();

        $this->actingAs($kaprodi)
            ->get('/tracer-study/kelola-survei?category=mahasiswa')
            ->assertOk()
            ->assertSee('Kelola Survei Kepuasan');

        $this->actingAs($kaprodi)
            ->post('/tracer-study/kelola-survei', [
                'category' => 'mahasiswa',
                'section_title' => 'LAYANAN DIGITAL KAMPUS',
                'question_text' => 'Kemudahan akses SIBIMA dan KRS online',
                'sort_order' => 6,
                'scale_scores' => [5, 4, 3, 2, 1],
                'scale_labels' => ['Sangat Setuju', 'Setuju', 'Netral', 'Tidak Setuju', 'Sangat Tidak Setuju'],
            ])
            ->assertRedirect('/tracer-study/kelola-survei?category=mahasiswa');

        $created = SatisfactionSurveyQuestion::where('category', 'mahasiswa')
            ->where('question_text', 'Kemudahan akses SIBIMA dan KRS online')
            ->firstOrFail();

        $this->actingAs($kaprodi)
            ->put('/tracer-study/kelola-survei/' . $created->id, [
                'section_title' => 'LAYANAN DIGITAL KAMPUS',
                'question_text' => 'Kemudahan akses SIBIMA versi terbaru',
                'sort_order' => 6,
                'is_active' => 1,
                'scale_scores' => [5, 4, 3, 2, 1],
                'scale_labels' => ['Sangat Setuju', 'Setuju', 'Netral', 'Tidak Setuju', 'Sangat Tidak Setuju'],
            ])
            ->assertRedirect('/tracer-study/kelola-survei?category=mahasiswa');

        $this->actingAs($mahasiswa)
            ->get('/tracer-study/survei-kepuasan/mahasiswa/isi')
            ->assertOk()
            ->assertSee('Layanan bimbingan dan konseling.')
            ->assertSee('Kemudahan akses SIBIMA versi terbaru')
            ->assertSee('Sangat Setuju')
            ->assertSee('(5 Poin)');

        $allQuestions = SatisfactionSurveyQuestion::groupedActiveForCategory('mahasiswa')->flatten(1);
        $answers = [];
        foreach ($allQuestions as $q) {
            $answers[$q->question_key] = $q->id === $created->id ? 5 : 4;
        }

        $this->actingAs($mahasiswa)
            ->post('/tracer-study/survei-kepuasan/mahasiswa', [
                'answers' => $answers,
                'feedback' => 'Pertanyaan dinamis berfungsi baik.',
            ])
            ->assertRedirect('/tracer-study/survei-pengguna');

        $this->assertDatabaseHas('satisfaction_surveys', [
            'category' => 'mahasiswa',
            'user_id' => $mahasiswa->id,
            'feedback' => 'Pertanyaan dinamis berfungsi baik.',
        ]);
    }

    public function test_dosen_survey_reminder_on_portal_and_participation_monitoring(): void
    {
        AcademicPeriod::create([
            'code' => '20261',
            'name' => '2026/2027 Ganjil',
            'academic_year' => '2026/2027',
            'semester' => 'ganjil',
            'start_date' => '2026-09-01',
            'end_date' => '2027-01-31',
            'is_active' => true,
        ]);

        $dosen = $this->createUser('dosen', ['name' => 'Dosen Partisipan']);
        $kaprodi = $this->createUser('kaprodi');

        // Dosen sees reminder banner on portal before filling
        $this->actingAs($dosen)
            ->get('/portal')
            ->assertOk()
            ->assertSee('Himbauan Pengisian Survei Kepuasan Dosen');

        // Kaprodi turns reminder OFF -> hidden on portal
        $this->actingAs($kaprodi)
            ->post('/tracer-study/kelola-survei/toggle-reminder')
            ->assertRedirect();

        $this->actingAs($dosen)
            ->get('/portal')
            ->assertOk()
            ->assertDontSee('Himbauan Pengisian Survei Kepuasan Dosen');

        // Kaprodi turns reminder back ON -> visible again
        $this->actingAs($kaprodi)
            ->post('/tracer-study/kelola-survei/toggle-reminder')
            ->assertRedirect();

        // Kaprodi sees Dosen as Belum Mengisi on Hasil Survei Kepuasan
        $this->actingAs($kaprodi)
            ->get('/tracer-study/survei-pengguna')
            ->assertOk()
            ->assertSee('Monitoring Partisipasi Survei Kepuasan Dosen')
            ->assertSee('Dosen Partisipan')
            ->assertSee('Belum Mengisi (1)');

        // Dosen submits survey -> reminder disappears and status becomes Sudah Mengisi
        $this->actingAs($dosen)
            ->post('/tracer-study/survei-kepuasan/dosen', $this->dosenSurveyPayload())
            ->assertRedirect('/tracer-study/survei-pengguna');

        $this->actingAs($dosen)
            ->get('/portal')
            ->assertOk()
            ->assertDontSee('Himbauan Pengisian Survei Kepuasan Dosen');

        $this->actingAs($kaprodi)
            ->get('/tracer-study/survei-pengguna')
            ->assertOk()
            ->assertSee('Sudah Mengisi (1)')
            ->assertSee('Belum Mengisi (0)');
    }

    public function test_mahasiswa_can_fill_proses_pendidikan_survey_and_other_roles_forbidden(): void
    {
        $mahasiswa = $this->createUser('mahasiswa');
        $dosen = $this->createUser('dosen');
        $alumni = $this->createUser('mahasiswa', ['pddikti_status' => 'Lulus']);
        $kaprodi = $this->createUser('kaprodi');

        $this->actingAs($dosen)->get('/tracer-study/survei-kepuasan/mahasiswa_pendidikan/isi')->assertForbidden();
        $this->actingAs($alumni)->get('/tracer-study/survei-kepuasan/mahasiswa_pendidikan/isi')->assertForbidden();

        $this->actingAs($mahasiswa)
            ->get('/tracer-study/survei-kepuasan/mahasiswa_pendidikan/isi')
            ->assertOk()
            ->assertSee('Survey Kepuasan Mahasiswa Terhadap Proses Pendidikan')
            ->assertSee('I. Keandalan (Reliability)')
            ->assertSee('Kemampuan dosen, tendik (staf) dalam memberikan pelayanan.');

        $questions = SatisfactionSurveyQuestion::groupedActiveForCategory('mahasiswa_pendidikan')->flatten(1);
        $answers = [];
        foreach ($questions as $q) {
            $answers[$q->question_key] = 4;
        }

        $this->actingAs($mahasiswa)
            ->post('/tracer-study/survei-kepuasan/mahasiswa_pendidikan', [
                'answers' => $answers,
                'feedback' => 'Proses pembelajaran berjalan baik.',
            ])
            ->assertRedirect('/tracer-study/survei-pengguna');

        $this->assertDatabaseHas('satisfaction_surveys', [
            'category' => 'mahasiswa_pendidikan',
            'user_id' => $mahasiswa->id,
            'feedback' => 'Proses pembelajaran berjalan baik.',
        ]);

        $this->actingAs($kaprodi)
            ->get('/tracer-study/kelola-survei?category=mahasiswa_pendidikan')
            ->assertOk()
            ->assertSee('Mahasiswa — Proses Pendidikan')
            ->assertSee('Kemampuan dosen, tendik (staf) dalam memberikan pelayanan.');
    }

    public function test_mahasiswa_survey_reminder_on_portal_and_participation_monitoring(): void
    {
        AcademicPeriod::create([
            'code' => '20261',
            'name' => '2026/2027 Ganjil',
            'academic_year' => '2026/2027',
            'semester' => 'ganjil',
            'start_date' => '2026-09-01',
            'end_date' => '2027-01-31',
            'is_active' => true,
        ]);

        $mahasiswa = $this->createUser('mahasiswa', ['name' => 'Mahasiswa Partisipan']);
        $kaprodi = $this->createUser('kaprodi');

        // Active student sees reminder banner on portal
        $this->actingAs($mahasiswa)
            ->get('/portal')
            ->assertOk()
            ->assertSee('Himbauan Pengisian Survei Kepuasan Mahasiswa');

        // Kaprodi toggles mahasiswa reminder OFF -> hidden on portal
        $this->actingAs($kaprodi)
            ->post('/tracer-study/kelola-survei/toggle-mahasiswa-reminder')
            ->assertRedirect();

        $this->actingAs($mahasiswa)
            ->get('/portal')
            ->assertOk()
            ->assertDontSee('Himbauan Pengisian Survei Kepuasan Mahasiswa');

        // Toggle back ON -> visible again
        $this->actingAs($kaprodi)
            ->post('/tracer-study/kelola-survei/toggle-mahasiswa-reminder')
            ->assertRedirect();

        // Kaprodi sees student as Belum Mengisi on Hasil Survei Kepuasan
        $this->actingAs($kaprodi)
            ->get('/tracer-study/survei-pengguna')
            ->assertOk()
            ->assertSee('Monitoring Partisipasi Survei Kepuasan Mahasiswa')
            ->assertSee('Mahasiswa Partisipan')
            ->assertSee('Belum Mengisi (1)');

        // Student submits BOTH surveys -> reminder disappears and status becomes Sudah Mengisi
        foreach (['mahasiswa', 'mahasiswa_pendidikan'] as $cat) {
            $questions = SatisfactionSurveyQuestion::groupedActiveForCategory($cat)->flatten(1);
            $answers = [];
            foreach ($questions as $q) {
                $answers[$q->question_key] = 4;
            }
            $this->actingAs($mahasiswa)
                ->post('/tracer-study/survei-kepuasan/' . $cat, ['answers' => $answers])
                ->assertRedirect('/tracer-study/survei-pengguna');
        }

        $this->actingAs($mahasiswa)
            ->get('/portal')
            ->assertOk()
            ->assertDontSee('Himbauan Pengisian Survei Kepuasan Mahasiswa');

        $this->actingAs($kaprodi)
            ->get('/tracer-study/survei-pengguna?category=mahasiswa')
            ->assertOk()
            ->assertSee('Sudah Mengisi (1)')
            ->assertSee('Belum Mengisi (0)');
    }

    public function test_public_tendik_survey_uses_dynamic_17_questions_and_saves_answers(): void
    {
        $kaprodi = $this->createUser('kaprodi');

        $this->get('/survei-kepuasan/tendik')
            ->assertOk()
            ->assertSee('SEGI TATA PAMONG, TATA KELOLA, DAN KEPEMIMPINAN')
            ->assertSee('Kebijakan kepegawaian (SDM)')
            ->assertSee('Kesejahteraan Pegawai');

        $questions = SatisfactionSurveyQuestion::groupedActiveForCategory('tendik')->flatten(1);
        $this->assertCount(17, $questions);

        $answers = [];
        foreach ($questions as $q) {
            $answers[$q->question_key] = 4;
        }

        $this->post('/survei-kepuasan/tendik', [
            'respondent_name' => 'Staf Akademik Fasilkom',
            'respondent_unit' => 'Subbagian Akademik',
            'respondent_identifier' => '198901012015041001',
            'answers' => $answers,
            'feedback' => 'Sarana IT sudah sangat memadai.',
        ])->assertRedirect('/survei-kepuasan/tendik');

        $this->assertDatabaseHas('satisfaction_surveys', [
            'category' => 'tendik',
            'respondent_name' => 'Staf Akademik Fasilkom',
            'respondent_unit' => 'Subbagian Akademik',
            'feedback' => 'Sarana IT sudah sangat memadai.',
        ]);

        $this->actingAs($kaprodi)
            ->get('/tracer-study/kelola-survei?category=tendik')
            ->assertOk()
            ->assertSee('Kesejahteraan Pegawai')
            ->assertSee('Kebijakan kepegawaian (SDM)');
    }

    public function test_public_survey_forms_enforce_cloudflare_turnstile_when_configured(): void
    {
        config()->set('services.turnstile.site_key', 'test-site-key');
        config()->set('services.turnstile.secret_key', 'test-secret-key');
        config()->set('services.turnstile.enforce_in_testing', true);

        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response(['success' => true], 200),
        ]);

        $this->get('/survei-kepuasan/tendik')
            ->assertOk()
            ->assertSee('challenges.cloudflare.com/turnstile/v0/api.js');

        $this->get('/survei-pengguna-lulusan')
            ->assertOk()
            ->assertSee('challenges.cloudflare.com/turnstile/v0/api.js');

        $questions = SatisfactionSurveyQuestion::groupedActiveForCategory('tendik')->flatten(1);
        $answers = [];
        foreach ($questions as $q) {
            $answers[$q->question_key] = 4;
        }

        // Missing Turnstile token -> rejected
        $this->post('/survei-kepuasan/tendik', [
            'respondent_name' => 'Staf Uji',
            'respondent_unit' => 'BAAK',
            'answers' => $answers,
        ])->assertSessionHasErrors('cf-turnstile-response');

        $employerPayload = [
            'alumni_name' => 'Alumni Uji',
            'respondent_name' => 'HRD Uji',
            'respondent_position' => 'Manager',
            'company_name' => 'PT Uji',
            'score_ethics' => 4,
            'score_expertise' => 4,
            'score_english' => 4,
            'score_it' => 4,
            'score_communication' => 4,
            'score_teamwork' => 4,
            'score_development' => 4,
        ];

        $this->post('/survei-pengguna-lulusan', $employerPayload)
            ->assertSessionHasErrors('cf-turnstile-response');

        // Valid Turnstile token -> accepted
        $this->post('/survei-kepuasan/tendik', [
            'respondent_name' => 'Staf Uji',
            'respondent_unit' => 'BAAK',
            'answers' => $answers,
            'cf-turnstile-response' => 'valid-token',
        ])->assertRedirect('/survei-kepuasan/tendik');

        $this->post('/survei-pengguna-lulusan', array_merge($employerPayload, [
            'cf-turnstile-response' => 'valid-token',
        ]))->assertRedirect('/survei-pengguna-lulusan');

        $this->assertDatabaseHas('satisfaction_surveys', [
            'category' => 'tendik',
            'respondent_name' => 'Staf Uji',
        ]);
        $this->assertDatabaseHas('employer_satisfaction_surveys', [
            'company_name' => 'PT Uji',
            'alumni_name' => 'Alumni Uji',
        ]);
    }

    public function test_public_pengguna_lulusan_survey_uses_dynamic_10_questions_and_saves_answers(): void
    {
        $kaprodi = $this->createUser('kaprodi');

        // 1. Survei Kepuasan Pengguna Lulusan Terhadap Manajemen Fakultas (10 butir)
        $this->get('/survei-kepuasan/pengguna_lulusan')
            ->assertOk()
            ->assertSee('SEGI INPUT, PROSES, DAN HASIL/MANFAAT')
            ->assertSee('Input (SDM / dana / sarpras / informasi)')
            ->assertSee('Efisiensi dan Efektivitas');

        $mgmtQuestions = SatisfactionSurveyQuestion::groupedActiveForCategory('pengguna_lulusan')->flatten(1);
        $this->assertCount(10, $mgmtQuestions);

        $mgmtAnswers = [];
        foreach ($mgmtQuestions as $q) {
            $mgmtAnswers[$q->question_key] = 4;
        }

        $this->post('/survei-kepuasan/pengguna_lulusan', [
            'respondent_name' => 'Budi Santoso',
            'respondent_unit' => 'PT Nusantara Digital',
            'respondent_identifier' => 'IT Director',
            'answers' => $mgmtAnswers,
            'feedback' => 'Tata kelola fakultas sangat baik.',
        ])->assertRedirect('/survei-kepuasan/pengguna_lulusan');

        $this->assertDatabaseHas('satisfaction_surveys', [
            'category' => 'pengguna_lulusan',
            'respondent_name' => 'Budi Santoso',
            'respondent_unit' => 'PT Nusantara Digital',
            'feedback' => 'Tata kelola fakultas sangat baik.',
        ]);

        // 2. Survei Kepuasan Pengguna Lulusan (9 kompetensi lulusan)
        $this->get('/survei-pengguna-lulusan')
            ->assertOk()
            ->assertSee('Keahlian pada bidang ilmu (kompetensi utama)')
            ->assertSee('Berfikir Kritis')
            ->assertSee('Kreatifitas');

        $compQuestions = SatisfactionSurveyQuestion::groupedActiveForCategory('pengguna_lulusan_kompetensi')->flatten(1);
        $this->assertCount(9, $compQuestions);

        $compAnswers = [];
        foreach ($compQuestions as $q) {
            $compAnswers[$q->question_key] = 4;
        }

        $this->post('/survei-pengguna-lulusan', [
            'respondent_name' => 'Siti Aminah',
            'respondent_position' => 'HR Manager',
            'company_name' => 'PT Teknologi Maju',
            'alumni_name' => 'Andi Wijaya',
            'answers' => $compAnswers,
            'feedback' => 'Lulusan sangat adaptif.',
        ])->assertRedirect('/survei-pengguna-lulusan');

        $this->assertDatabaseHas('employer_satisfaction_surveys', [
            'respondent_name' => 'Siti Aminah',
            'company_name' => 'PT Teknologi Maju',
            'alumni_name' => 'Andi Wijaya',
            'feedback' => 'Lulusan sangat adaptif.',
        ]);

        // 3. Both categories manageable in Kelola Survei
        $this->actingAs($kaprodi)
            ->get('/tracer-study/kelola-survei?category=pengguna_lulusan')
            ->assertOk()
            ->assertSee('Input (SDM / dana / sarpras / informasi)');

        $this->actingAs($kaprodi)
            ->get('/tracer-study/kelola-survei?category=pengguna_lulusan_kompetensi')
            ->assertOk()
            ->assertSee('Berfikir Kritis')
            ->assertSee('Kreatifitas');
    }

    public function test_mitra_survey_uses_dynamic_3_questions_for_public_and_logged_in_mitra(): void
    {
        $mitra = $this->createUser('mitra', ['name' => 'Mitra Fasilkom']);
        $kaprodi = $this->createUser('kaprodi');

        // 1. Public Mitra form displays 3 items matching official Google Form
        $this->get('/survei-kepuasan/mitra')
            ->assertOk()
            ->assertSee('SEGI INPUT, PROSES, DAN HASIL/MANFAAT YANG DIDAPATKAN')
            ->assertSee('Input (SDM / dana / sarpras / informasi)')
            ->assertSee('Hasil / Manfaat');

        $questions = SatisfactionSurveyQuestion::groupedActiveForCategory('mitra')->flatten(1);
        $this->assertCount(3, $questions);

        $answers = [];
        foreach ($questions as $q) {
            $answers[$q->question_key] = 4;
        }

        // 2. Public submission saves dynamic answers
        $this->post('/survei-kepuasan/mitra', [
            'respondent_name' => 'Rina Kartika',
            'respondent_unit' => 'PT Mitra Solusi',
            'respondent_identifier' => 'HR Lead',
            'answers' => $answers,
            'feedback' => 'Kerja sama sangat lancar.',
        ])->assertRedirect('/survei-kepuasan/mitra');

        $this->assertDatabaseHas('satisfaction_surveys', [
            'category' => 'mitra',
            'respondent_name' => 'Rina Kartika',
            'respondent_unit' => 'PT Mitra Solusi',
            'feedback' => 'Kerja sama sangat lancar.',
        ]);

        // 3. Logged-in Mitra user fills via authenticated route
        $this->actingAs($mitra)
            ->get('/tracer-study/survei-kepuasan/mitra/isi')
            ->assertOk()
            ->assertSee('Input (SDM / dana / sarpras / informasi)');

        $this->actingAs($mitra)
            ->post('/tracer-study/survei-kepuasan/mitra', [
                'answers' => $answers,
                'feedback' => 'Sangat mendukung program magang.',
            ])
            ->assertRedirect('/tracer-study/survei-pengguna');

        $this->assertDatabaseHas('satisfaction_surveys', [
            'category' => 'mitra',
            'user_id' => $mitra->id,
            'feedback' => 'Sangat mendukung program magang.',
        ]);

        $this->actingAs($kaprodi)
            ->get('/tracer-study/kelola-survei?category=mitra')
            ->assertOk()
            ->assertSee('Input (SDM / dana / sarpras / informasi)')
            ->assertSee('Hasil / Manfaat');
    }

    public function test_public_tracer_study_form_for_old_alumni_and_full_kemdikti_excel_import_export(): void
    {
        config([
            'services.turnstile.site_key' => null,
            'services.turnstile.secret_key' => null,
        ]);

        $kaprodi = $this->createUser('kaprodi');

        $this->actingAs($kaprodi)
            ->get('/tracer-study')
            ->assertOk()
            ->assertSee('Salin Link Publik Tracer');

        $this->get('/tracer-study-publik')
            ->assertOk()
            ->assertSee('Kuesioner Tracer Study Alumni')
            ->assertSee('angkatan sebelum tahun 2020');

        $this->post('/tracer-study-publik', [
            'nim' => 'D1A170055',
            'nik' => '3213011705980001',
            'npwp' => '098765432109876',
            'name' => 'Alumni Angkatan 2017',
            'study_program' => 'Sistem Informasi',
            'graduation_year' => 2019,
            'survey_year' => 2026,
            'email' => 'alumni2017@example.com',
            'phone_number' => '081299998888',
            'f8' => 1,
            'f502' => 1,
            'f505' => 9000000,
            'f5a1' => 'Jawa Barat',
            'f5a2' => 'Subang',
            'f1101' => 3,
            'company_name' => 'PT Solusi Lama',
            'job_title' => 'Tech Lead',
            'f14' => 1,
            'f15' => 2,
            'competencies' => ['etika' => 5, 'keahlian' => 5],
            'extra_answers' => [
                'f504' => '1',
                'f1201' => '1',
                'f1762' => '5',
                'f21' => '1',
                'f301' => '1',
                'f302' => '2',
                'f404' => '1',
                'f6' => '5',
                'f7' => '2',
                'f7a' => '2',
                'f902' => '1',
                'f1001' => '1',
            ],
            'suggestions' => 'Jejaring alumni 2017 sangat mendukung.',
        ])->assertSessionHasNoErrors()->assertRedirect('/tracer-study-publik');

        $this->assertDatabaseHas('tracer_study_responses', [
            'nim' => 'D1A170055',
            'nik' => '3213011705980001',
            'user_id' => null,
            'graduation_year' => 2019,
            'source' => 'public',
            'company_name' => 'PT Solusi Lama',
        ]);

        $this->assertDatabaseHas('alumni_profiles', [
            'nim' => 'D1A170055',
            'graduation_year' => 2019,
            'company_name' => 'PT Solusi Lama',
            'employment_status' => 'working',
        ]);

        // Full Kemdikti CSV import with extra F-codes
        $csv = implode("\n", [
            'tahun_survei,nimhsmsmh,nik,nmmhsmsmh,prodi,tahun_lulus,emailmsmh,telpomsmh,f8,f504,f502,f505,f5b,jabatan,f1201,f1761,f1762,f21,f301,f6,f7,f7a,f1001,saran',
            '2026,D1A160010,3213011601970002,Alumni 2016,Sistem Informasi,2018,al16@example.com,081311112222,3,1,3,11000000,CV Karya Mandiri,Founder,1,5,5,2,3,0,0,0,1,Mantap',
        ]);
        $file = UploadedFile::fake()->createWithContent('full_kemdikti.csv', $csv);

        $this->actingAs($kaprodi)
            ->post('/tracer-study/import', ['file' => $file])
            ->assertRedirect('/tracer-study');

        $imported = TracerStudyResponse::where('nim', 'D1A160010')->firstOrFail();
        $this->assertSame('3213011601970002', $imported->nik);
        $this->assertSame('1', (string) ($imported->extra_answers['f504'] ?? ''));
        $this->assertSame(5, $imported->competencies['etika'] ?? null);
        $this->assertSame('Mantap', $imported->suggestions);

        $this->actingAs($kaprodi)->get(route('tracer-study.import-template'))->assertOk();
        $this->actingAs($kaprodi)->get(route('tracer-study.export-excel'))->assertOk();
    }

    public function test_import_excel_reports_missing_headers_and_row_level_errors_clearly(): void
    {
        $kaprodi = $this->createUser('kaprodi');

        // 1. Missing required header columns
        $badHeaderCsv = implode("\n", [
            'kolom_asal,tahun_lulus',
            'abc,2020',
        ]);
        $badHeaderFile = UploadedFile::fake()->createWithContent('bad_header.csv', $badHeaderCsv);

        $this->actingAs($kaprodi)
            ->post('/tracer-study/import', ['file' => $badHeaderFile])
            ->assertRedirect()
            ->assertSessionHas('error');

        // 2. Valid row + invalid row (missing NIM & invalid f8)
        $mixedCsv = implode("\n", [
            'tahun_survei,nimhsmsmh,nmmhsmsmh,f8',
            '2026,D1A200777,Alumni Valid,1',
            '2026,,Tanpa NIM,1',
            '2026,D1A200888,Status Salah,99',
        ]);
        $mixedFile = UploadedFile::fake()->createWithContent('mixed.csv', $mixedCsv);

        $this->actingAs($kaprodi)
            ->post('/tracer-study/import', ['file' => $mixedFile])
            ->assertRedirect('/tracer-study')
            ->assertSessionHas('success')
            ->assertSessionHas('import_errors');

        $this->assertDatabaseHas('tracer_study_responses', [
            'nim' => 'D1A200777',
            'name' => 'Alumni Valid',
        ]);
        $this->assertDatabaseMissing('tracer_study_responses', [
            'nim' => 'D1A200888',
        ]);
    }

    public function test_import_real_xlsx_template_streams_successfully(): void
    {
        $kaprodi = $this->createUser('kaprodi');

        $binary = \Maatwebsite\Excel\Facades\Excel::raw(
            new \App\Exports\TracerStudyImportTemplateExport(),
            \Maatwebsite\Excel\Excel::XLSX
        );
        $tmpPath = tempnam(sys_get_temp_dir(), 'tracer_xlsx_') . '.xlsx';
        file_put_contents($tmpPath, $binary);

        $xlsxFile = new UploadedFile(
            $tmpPath,
            'template_tracer_study.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        try {
            $res = $this->actingAs($kaprodi)
                ->post('/tracer-study/import', ['file' => $xlsxFile]);
            $this->assertNull(session('error'), (string) session('error'));
            $res->assertSessionHasNoErrors()
                ->assertRedirect('/tracer-study')
                ->assertSessionHas('success');
        } finally {
            @unlink($tmpPath);
        }

        $this->assertDatabaseHas('tracer_study_responses', [
            'nim' => 'D1A180001',
            'nik' => '3213010101990001',
            'graduation_year' => 2019,
            'company_name' => 'PT Nusantara Digital',
            'source' => 'import',
        ]);

        $raka = TracerStudyResponse::where('nim', 'D1A180001')->firstOrFail();
        $this->assertSame('1', (string) ($raka->extra_answers['f504'] ?? ''));
        $this->assertSame(5, $raka->competencies['etika'] ?? null);
        $this->assertSame('8', (string) ($raka->extra_answers['f6'] ?? ''));
    }

    public function test_kaprodi_and_admin_can_open_full_edit_page_and_update_tracer_study(): void
    {
        $kaprodi = $this->createUser('kaprodi');
        $student = $this->createUser('mahasiswa', ['pddikti_status' => 'Lulus']);

        $response = TracerStudyResponse::create([
            'survey_year' => 2026,
            'nim' => 'D1A100016',
            'name' => 'Bagus Ali Akbar',
            'study_program' => 'Sistem Informasi',
            'graduation_year' => 2014,
            'f8' => 1,
            'f502' => 1,
            'f505' => 1000000,
            'company_name' => 'Universitas Subang',
            'status' => 'submitted',
            'source' => 'import',
        ]);

        $this->actingAs($student)->get(route('tracer-study.edit', $response))->assertForbidden();

        $this->actingAs($kaprodi)
            ->get(route('tracer-study.edit', $response))
            ->assertOk()
            ->assertSee('Edit Data Tracer Study')
            ->assertSee('Bagus Ali Akbar')
            ->assertSee('Simpan Perubahan Tracer Study');

        $this->actingAs($kaprodi)
            ->put(route('tracer-study.update', $response), [
                'nim' => 'D1A100016',
                'nik' => '3213010101900001',
                'name' => 'Bagus Ali Akbar, S.SI., M.Kom',
                'study_program' => 'Sistem Informasi',
                'graduation_year' => 2014,
                'survey_year' => 2026,
                'f8' => 1,
                'f502' => 1,
                'f505' => 5000000,
                'company_name' => 'Universitas Subang',
                'job_title' => 'Dosen & Kaprodi',
                'f14' => 1,
                'f15' => 1,
                'status' => 'approved',
                'extra_answers' => [
                    'f504' => '1',
                    'f5d' => '2',
                ],
            ])
            ->assertRedirect('/tracer-study')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('tracer_study_responses', [
            'id' => $response->id,
            'nik' => '3213010101900001',
            'name' => 'Bagus Ali Akbar, S.SI., M.Kom',
            'job_title' => 'Dosen & Kaprodi',
            'f505' => 5000000,
            'status' => 'approved',
        ]);

        $this->assertDatabaseHas('alumni_profiles', [
            'nim' => 'D1A100016',
            'name' => 'Bagus Ali Akbar, S.SI., M.Kom',
            'job_title' => 'Dosen & Kaprodi',
        ]);
    }

    public function test_public_tracer_study_npm_lookup_prevents_duplication_and_protects_privacy(): void
    {
        config([
            'services.turnstile.site_key' => null,
            'services.turnstile.secret_key' => null,
        ]);

        AcademicPeriod::create([
            'code' => '20261',
            'name' => 'Ganjil 2026/2027',
            'academic_year' => '2026/2027',
            'semester' => 'ganjil',
            'start_date' => '2026-09-01',
            'end_date' => '2027-01-31',
            'is_active' => true,
        ]);

        // 1. Existing tracer response with spaces in NIM & null academic_period_id (e.g. from import)
        TracerStudyResponse::create([
            'academic_period_id' => null,
            'survey_year' => (int) date('Y'),
            'academic_year' => '2024-2025',
            'nim' => ' D1A 180001 ',
            'nik' => '3213019999990001',
            'npwp' => '998877665544332',
            'name' => 'Raka Pratama',
            'study_program' => 'Sistem Informasi',
            'graduation_year' => 2022,
            'email' => 'raka.pratama@example.com',
            'phone_number' => '081234567890',
            'f8' => 1,
            'f502' => 2,
            'f505' => 9500000,
            'company_name' => 'PT Nusantara',
            'competencies' => ['etika' => 5],
            'extra_answers' => ['f21' => 2, 'f1761' => 5],
            'suggestions' => 'Mantap',
            'status' => 'approved',
        ]);

        // 2. Alumni profile only (not yet filled tracer)
        AlumniProfile::create([
            'nim' => 'D1A190055',
            'name' => 'Dina Marlina',
            'study_program' => 'Sistem Informasi',
            'graduation_year' => 2023,
            'email' => 'dina.marlina@example.com',
            'phone_number' => '081398765432',
        ]);

        $this->get('/tracer-study-publik')
            ->assertOk()
            ->assertSee('Langkah 1: Cek Data Alumni dengan NPM / NIM')
            ->assertSee('Cari Data NPM');

        $alreadyRes = $this->getJson('/tracer-study-publik/cek-npm?nim=d1a180001')
            ->assertOk()
            ->assertJsonPath('status', 'already_filled')
            ->assertJsonPath('name', 'Raka Pratama')
            ->assertJsonPath('existing_meta.academic_year', '2024-2025')
            ->assertJsonPath('answers.f8', 1)
            ->assertJsonPath('answers.f502', 2)
            ->assertJsonPath('answers.company_name', 'PT Nusantara')
            ->assertJsonPath('answers.competencies.etika', 5)
            ->assertJsonPath('answers.extra_answers.f21', 2)
            ->assertJsonPath('answers.suggestions', 'Mantap');
        $alreadyJson = $alreadyRes->json();
        $this->assertArrayNotHasKey('nik', $alreadyJson);
        $this->assertArrayNotHasKey('npwp', $alreadyJson);
        $this->assertArrayNotHasKey('f505', $alreadyJson);
        $this->assertArrayNotHasKey('email', $alreadyJson);
        $this->assertArrayNotHasKey('phone_number', $alreadyJson);
        $this->assertArrayNotHasKey('f505', $alreadyJson['answers']);
        $this->assertSame('ra***@example.com', $alreadyJson['masked_email']);
        $this->assertSame('0812****7890', $alreadyJson['masked_phone']);

        $this->getJson('/tracer-study-publik/cek-npm?nim=d1a190055')
            ->assertOk()
            ->assertJsonPath('status', 'found_alumni')
            ->assertJsonPath('name', 'Dina Marlina')
            ->assertJsonPath('graduation_year', 2023);

        $this->getJson('/tracer-study-publik/cek-npm?nim=D1A120001')
            ->assertOk()
            ->assertJsonPath('status', 'not_found')
            ->assertJsonPath('nim', 'D1A120001');

        // Submitting lowercase d1a180001 without re-entering sensitive fields updates existing record & preserves sensitive values
        $this->post('/tracer-study-publik', [
            'nim' => 'd1a180001',
            'name' => 'Raka Pratama Updated',
            'study_program' => 'Sistem Informasi',
            'graduation_year' => 2022,
            'survey_year' => (int) date('Y'),
            'academic_year' => '2025-2026',
            'f8' => 3,
        ])->assertSessionHasNoErrors()->assertRedirect('/tracer-study-publik');

        $this->assertSame(1, TracerStudyResponse::where('nim', 'D1A180001')->count());
        $this->assertDatabaseHas('tracer_study_responses', [
            'nim' => 'D1A180001',
            'name' => 'Raka Pratama Updated',
            'academic_year' => '2025-2026',
            'email' => 'raka.pratama@example.com',
            'phone_number' => '081234567890',
            'nik' => '3213019999990001',
            'npwp' => '998877665544332',
            'f505' => 9500000,
            'f8' => 3,
        ]);
    }

    public function test_academic_year_periode_ta_supported_across_forms_filter_and_import(): void
    {
        config([
            'services.turnstile.site_key' => null,
            'services.turnstile.secret_key' => null,
        ]);

        $kaprodi = $this->createUser('kaprodi');
        $alumni = $this->createUser('mahasiswa', [
            'identifier' => 'D1A210077',
            'pddikti_status' => 'Lulus',
        ]);

        // 1. Public & Alumni questionnaire render Periode / TA dropdown
        $this->get('/tracer-study-publik')
            ->assertOk()
            ->assertSee('Periode / TA')
            ->assertSee('2025-2026');

        $this->actingAs($alumni)
            ->get('/tracer-study/kuesioner')
            ->assertOk()
            ->assertSee('Periode / TA')
            ->assertSee('2025-2026');

        // 2. Alumni submit with academic_year
        $this->actingAs($alumni)
            ->post('/tracer-study/kuesioner', [
                'survey_year' => 2026,
                'academic_year' => '2025-2026',
                'name' => $alumni->name,
                'study_program' => 'Sistem Informasi',
                'graduation_year' => 2025,
                'f8' => 1,
            ])
            ->assertRedirect('/tracer-study/kuesioner');

        $resp = TracerStudyResponse::where('nim', 'D1A210077')->firstOrFail();
        $this->assertSame('2025-2026', $resp->academic_year);

        // 3. Admin edit updates academic_year
        $this->actingAs($kaprodi)
            ->put('/tracer-study/' . $resp->id, [
                'nim' => 'D1A210077',
                'name' => $alumni->name,
                'study_program' => 'Sistem Informasi',
                'graduation_year' => 2025,
                'survey_year' => 2026,
                'academic_year' => '2026-2027',
                'f8' => 1,
                'status' => 'approved',
            ])
            ->assertRedirect('/tracer-study');

        $this->assertDatabaseHas('tracer_study_responses', [
            'id' => $resp->id,
            'academic_year' => '2026-2027',
        ]);

        // 4. Filter by academic_year on Rekap page
        TracerStudyResponse::create([
            'survey_year' => 2025,
            'academic_year' => '2024-2025',
            'nim' => 'D1A200088',
            'name' => 'Alumni TA Lama',
            'study_program' => 'Sistem Informasi',
            'graduation_year' => 2024,
            'f8' => 1,
            'status' => 'approved',
        ]);

        $this->actingAs($kaprodi)
            ->get('/tracer-study?academic_year=2026-2027')
            ->assertOk()
            ->assertSee('TA 2026-2027')
            ->assertSee('D1A210077')
            ->assertDontSee('D1A200088');

        // 5. CSV Import with periode_ta column
        $csvContent = "tahun_survei,periode_ta,nimhsmsmh,nmmhsmsmh,prodi,tahun_lulus,f8\n2026,2025-2026,D1A170099,Alumni Import TA,Sistem Informasi,2021,1\n";
        $csvFile = \Illuminate\Http\UploadedFile::fake()->createWithContent('tracer_ta.csv', $csvContent);

        $this->actingAs($kaprodi)
            ->post('/tracer-study/import', ['file' => $csvFile])
            ->assertRedirect();

        $this->assertDatabaseHas('tracer_study_responses', [
            'nim' => 'D1A170099',
            'academic_year' => '2025-2026',
        ]);
    }

    public function test_mitra_survey_reminder_on_portal_and_participation_monitoring(): void
    {
        AcademicPeriod::create([
            'code' => '20261',
            'name' => 'Ganjil 2026/2027',
            'academic_year' => '2026/2027',
            'semester' => 'ganjil',
            'start_date' => '2026-09-01',
            'end_date' => '2027-01-31',
            'is_active' => true,
        ]);

        $mitra = $this->createUser('mitra', ['name' => 'Mitra DKUPP Subang']);
        $kaprodi = $this->createUser('kaprodi');

        // Mitra sees reminder banner on portal before filling
        $this->actingAs($mitra)
            ->get('/portal')
            ->assertOk()
            ->assertSee('Himbauan Pengisian Survei Kepuasan Mitra');

        // Kaprodi turns reminder OFF -> hidden on portal
        $this->actingAs($kaprodi)
            ->post('/tracer-study/kelola-survei/toggle-mitra-reminder')
            ->assertRedirect();

        $this->actingAs($mitra)
            ->get('/portal')
            ->assertOk()
            ->assertDontSee('Himbauan Pengisian Survei Kepuasan Mitra');

        // Kaprodi turns reminder back ON -> visible again
        $this->actingAs($kaprodi)
            ->post('/tracer-study/kelola-survei/toggle-mitra-reminder')
            ->assertRedirect();

        // Kaprodi sees Mitra as Belum Mengisi on Hasil Survei Kepuasan
        $this->actingAs($kaprodi)
            ->get('/tracer-study/survei-pengguna')
            ->assertOk()
            ->assertSee('Monitoring Partisipasi Survei Kepuasan Mitra')
            ->assertSee('Mitra DKUPP Subang')
            ->assertSee('Belum Mengisi (1)');

        // Mitra submits survey -> reminder disappears and status becomes Sudah Mengisi
        $questions = SatisfactionSurveyQuestion::groupedActiveForCategory('mitra')->flatten(1);
        $answers = [];
        foreach ($questions as $q) {
            $answers[$q->question_key] = 4;
        }

        $this->actingAs($mitra)
            ->post('/tracer-study/survei-kepuasan/mitra', [
                'respondent_name' => $mitra->name,
                'respondent_institution' => 'DKUPP Kabupaten Subang',
                'answers' => $answers,
                'feedback' => 'Kerja sama berjalan sangat baik.',
            ])
            ->assertRedirect('/tracer-study/survei-pengguna');

        $this->actingAs($mitra)
            ->get('/portal')
            ->assertOk()
            ->assertDontSee('Himbauan Pengisian Survei Kepuasan Mitra');

        $this->actingAs($kaprodi)
            ->get('/tracer-study/survei-pengguna')
            ->assertOk()
            ->assertSee('Sudah Mengisi (1)')
            ->assertSee('Belum Mengisi (0)');
    }

    public function test_kaprodi_can_export_download_template_and_import_satisfaction_surveys_excel(): void
    {
        $kaprodi = $this->createUser('kaprodi');
        $dosen = $this->createUser('dosen', [
            'name' => 'Dosen Import',
            'identifier' => '0411223344',
        ]);

        // Non-manager forbidden
        $this->actingAs($dosen)->get('/tracer-study/survei-kepuasan/dosen/export-excel')->assertForbidden();
        $this->actingAs($dosen)->get('/tracer-study/survei-kepuasan/dosen/import-template')->assertForbidden();

        // Download template & export for dosen and pengguna_lulusan_kompetensi
        $tplRes = $this->actingAs($kaprodi)->get('/tracer-study/survei-kepuasan/dosen/import-template')->assertOk();
        expect($tplRes->headers->get('content-disposition'))->toContain('template-import-survei-dosen.xlsx');

        $expDosen = $this->actingAs($kaprodi)->get('/tracer-study/survei-kepuasan/dosen/export-excel')->assertOk();
        expect($expDosen->headers->get('content-disposition'))->toContain('survei-kepuasan-dosen-');

        $expEmp = $this->actingAs($kaprodi)->get('/tracer-study/survei-kepuasan/pengguna_lulusan_kompetensi/export-excel')->assertOk();
        expect($expEmp->headers->get('content-disposition'))->toContain('survei-kepuasan-pengguna_lulusan_kompetensi-');

        // Import CSV for dosen (supports numeric + text scale & links user_id by identifier)
        $dosenQuestions = SatisfactionSurveyQuestion::groupedActiveForCategory('dosen')->flatten(1);
        $firstKey = $dosenQuestions->first()->question_key;
        $csvDosen = "tahun_survei,nama_responden,identifier,fakultas,unit_instansi,{$firstKey},saran_masukan\n"
            . date('Y') . ",Dosen Import,0411223344,Fakultas Ilmu Komputer,Program Studi Sistem Informasi,Sangat Puas,Layanan sangat baik.\n";
        $dosenFile = \Illuminate\Http\UploadedFile::fake()->createWithContent('survei_dosen.csv', $csvDosen);

        $this->actingAs($kaprodi)
            ->post('/tracer-study/survei-kepuasan/dosen/import', ['file' => $dosenFile])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('satisfaction_surveys', [
            'category' => 'dosen',
            'user_id' => $dosen->id,
            'respondent_name' => 'Dosen Import',
            'feedback' => 'Layanan sangat baik.',
        ]);

        // Import CSV for pengguna_lulusan_kompetensi
        $csvEmp = "nama_responden,jabatan,perusahaan,sektor,email,no_hp,nama_alumni,nim_alumni,prodi,tahun_lulus,score_ethics,score_expertise,saran_masukan\n"
            . "HR Manager,Manager,PT Maju Jaya,TI,hr@majujaya.id,081234567890,Raka,D1A180001,Sistem Informasi,2022,4,Sangat Baik,Pertahankan kualitas.\n";
        $empFile = \Illuminate\Http\UploadedFile::fake()->createWithContent('survei_pengguna.csv', $csvEmp);

        $this->actingAs($kaprodi)
            ->post('/tracer-study/survei-kepuasan/pengguna_lulusan_kompetensi/import', ['file' => $empFile])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('employer_satisfaction_surveys', [
            'respondent_name' => 'HR Manager',
            'company_name' => 'PT Maju Jaya',
            'score_ethics' => 4,
            'score_expertise' => 4,
            'feedback' => 'Pertahankan kualitas.',
        ]);
    }
}

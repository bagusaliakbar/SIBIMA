<?php

namespace Tests\Feature;

use App\Models\AlumniCareer;
use App\Models\AlumniProfile;
use App\Models\Graduation;
use App\Models\Thesis;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AlumniTest extends TestCase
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

    public function test_alumni_module_accessible_for_allowed_roles_and_blocked_for_mitra(): void
    {
        $activeStudent = $this->createUser('mahasiswa');
        $this->actingAs($activeStudent)
            ->get('/portal')
            ->assertOk()
            ->assertSee('Khusus Lulusan')
            ->assertSee('Anda Belum Berstatus Alumni');

        $this->actingAs($activeStudent)
            ->get('/portal/switch/alumni')
            ->assertRedirect('/portal')
            ->assertSessionHas('alumni_locked', true);

        $this->actingAs($activeStudent)
            ->get('/alumni')
            ->assertRedirect('/portal')
            ->assertSessionHas('alumni_locked', true);

        $graduatedStudent = $this->createUser('mahasiswa', ['pddikti_status' => 'Lulus']);
        $this->actingAs($graduatedStudent)
            ->get('/portal/switch/alumni')
            ->assertRedirect('/alumni');

        $this->actingAs($graduatedStudent)
            ->get('/alumni')
            ->assertOk()
            ->assertSee('Direktori');

        foreach (['dosen', 'kaprodi', 'admin'] as $role) {
            $user = $this->createUser($role);
            $this->actingAs($user)
                ->get('/portal/switch/alumni')
                ->assertRedirect('/alumni');

            $this->actingAs($user)
                ->get('/alumni')
                ->assertOk()
                ->assertSee('Direktori');
        }

        $mitra = $this->createUser('mitra');
        $this->actingAs($mitra)
            ->get('/portal/switch/alumni')
            ->assertForbidden();
        $this->actingAs($mitra)
            ->get('/alumni')
            ->assertForbidden();
    }

    public function test_sync_graduates_is_idempotent_and_preserves_manual_career_edits(): void
    {
        $admin = $this->createUser('admin');
        $dosen = $this->createUser('dosen');

        $gradStudent = $this->createUser('mahasiswa', [
            'name' => 'Lulusan Yudisium',
            'identifier' => 'D1A200101',
            'email' => 'yudisium@example.com',
        ]);
        $thesis = Thesis::create([
            'student_id' => $gradStudent->id,
            'title' => 'Judul Awal Skripsi',
            'final_title' => 'Judul Final Skripsi',
            'abstract' => 'Abstrak singkat',
            'pembimbing1_id' => $dosen->id,
            'status' => 'completed',
        ]);
        Graduation::create([
            'thesis_id' => $thesis->id,
            'student_id' => $gradStudent->id,
            'status' => 'approved',
            'graduation_date' => '2026-08-20',
            'gpa' => 3.85,
            'predicate' => 'Dengan Pujian',
            'approved_by' => $admin->id,
            'approved_at' => now(),
        ]);

        $pddiktiStudent = $this->createUser('mahasiswa', [
            'name' => 'Lulusan PDDIKTI',
            'identifier' => 'D1A200102',
            'pddikti_status' => 'Lulus',
        ]);

        $this->actingAs($admin)
            ->post('/alumni/sync-graduates')
            ->assertRedirect('/alumni');

        $this->assertDatabaseHas('alumni_profiles', [
            'nim' => 'D1A200101',
            'name' => 'Lulusan Yudisium',
            'graduation_year' => 2026,
            'predicate' => 'Dengan Pujian',
        ]);
        $this->assertDatabaseHas('alumni_profiles', [
            'nim' => 'D1A200102',
            'name' => 'Lulusan PDDIKTI',
            'user_id' => $pddiktiStudent->id,
        ]);

        // Manual edit must not be overwritten on second sync
        $profile = AlumniProfile::where('nim', 'D1A200101')->firstOrFail();
        $profile->update([
            'employment_status' => 'working',
            'company_name' => 'PT Mandiri Tech',
        ]);

        $this->actingAs($admin)
            ->post('/alumni/sync-graduates')
            ->assertRedirect('/alumni');

        $this->assertEquals(1, AlumniProfile::where('nim', 'D1A200101')->count());
        $this->assertDatabaseHas('alumni_profiles', [
            'nim' => 'D1A200101',
            'employment_status' => 'working',
            'company_name' => 'PT Mandiri Tech',
        ]);
    }

    public function test_import_template_and_csv_import_work_idempotently(): void
    {
        $kaprodi = $this->createUser('kaprodi');

        $this->actingAs($kaprodi)
            ->get('/alumni/import-template')
            ->assertOk();

        $csvContent = implode("\n", [
            'nim,nama,program_studi,angkatan,tahun_lulus,ipk,predikat,judul_skripsi,email,no_hp,kota,status_kerja,perusahaan,jabatan,sektor_industri,skala_perusahaan,kesesuaian_bidang,masa_tunggu_bulan,linkedin_url',
            'D1A180001,Alumni Lama Satu,Sistem Informasi,2018,2022,3.55,Sangat Memuaskan,Judul Lama,lama1@example.com,08123456789,Jakarta,working,PT Maju Jaya,Backend Engineer,IT,nasional,tinggi,3,https://linkedin.com/in/alumnilama1',
        ]);

        $file = UploadedFile::fake()->createWithContent('alumni_lama.csv', $csvContent);

        $this->actingAs($kaprodi)
            ->post('/alumni/import', ['file' => $file])
            ->assertRedirect('/alumni');

        $this->assertDatabaseHas('alumni_profiles', [
            'nim' => 'D1A180001',
            'name' => 'Alumni Lama Satu',
            'employment_status' => 'working',
            'company_name' => 'PT Maju Jaya',
            'company_scale' => 'nasional',
            'field_relevance' => 'tinggi',
            'waiting_period_months' => 3,
        ]);

        // Re-import updates without duplicating
        $csvUpdated = implode("\n", [
            'nim,nama,program_studi,angkatan,tahun_lulus,ipk,predikat,judul_skripsi,email,no_hp,kota,status_kerja,perusahaan,jabatan,sektor_industri,skala_perusahaan,kesesuaian_bidang,masa_tunggu_bulan,linkedin_url',
            'D1A180001,Alumni Lama Satu,Sistem Informasi,2018,2022,3.55,Sangat Memuaskan,Judul Lama,lama1@example.com,08123456789,Bandung,entrepreneur,Startup Sendiri,Founder,IT,lokal,tinggi,2,',
        ]);
        $file2 = UploadedFile::fake()->createWithContent('alumni_lama_update.csv', $csvUpdated);

        $this->actingAs($kaprodi)
            ->post('/alumni/import', ['file' => $file2])
            ->assertRedirect('/alumni');

        $this->assertEquals(1, AlumniProfile::where('nim', 'D1A180001')->count());
        $this->assertDatabaseHas('alumni_profiles', [
            'nim' => 'D1A180001',
            'employment_status' => 'entrepreneur',
            'company_name' => 'Startup Sendiri',
            'current_city' => 'Bandung',
        ]);
    }

    public function test_student_self_service_career_and_contact_privacy(): void
    {
        $student = $this->createUser('mahasiswa', [
            'name' => 'Budi Alumni',
            'identifier' => 'D1A210005',
            'pddikti_status' => 'Lulus',
        ]);
        $otherStudent = $this->createUser('mahasiswa', [
            'name' => 'Mahasiswa Lain',
            'identifier' => 'D1A220009',
            'pddikti_status' => 'Lulus',
        ]);
        $admin = $this->createUser('admin');

        $this->actingAs($student)
            ->get('/alumni/my-profile')
            ->assertOk();

        $this->actingAs($student)
            ->post('/alumni/my-profile', [
                'name' => 'Budi Alumni',
                'study_program' => 'Sistem Informasi',
                'entry_year' => 2021,
                'graduation_year' => 2025,
                'current_city' => 'Subang',
                'employment_status' => 'working',
                'company_name' => 'PT Tech Nusantara',
                'job_title' => 'Data Analyst',
                'company_scale' => 'nasional',
                'field_relevance' => 'tinggi',
                'waiting_period_months' => 1,
                'email' => 'rahasia.budi@example.com',
                'phone_number' => '089999888777',
                'is_public_contact' => 0,
            ])
            ->assertRedirect('/alumni/my-profile');

        $this->actingAs($student)
            ->post('/alumni/careers', [
                'company_name' => 'PT Tech Nusantara',
                'job_title' => 'Data Analyst',
                'city' => 'Subang',
                'start_year' => 2025,
                'is_current' => 1,
            ])
            ->assertRedirect();

        $career = AlumniCareer::firstOrFail();

        // Other student must not see private contact
        $this->actingAs($otherStudent)
            ->get('/alumni')
            ->assertOk()
            ->assertSee('Budi Alumni')
            ->assertSee('Kontak Privat')
            ->assertDontSee('rahasia.budi@example.com')
            ->assertDontSee('089999888777');

        // Admin must see private contact
        $this->actingAs($admin)
            ->get('/alumni')
            ->assertOk()
            ->assertSee('rahasia.budi@example.com')
            ->assertSee('089999888777');

        // Delete career works for owner
        $this->actingAs($student)
            ->delete('/alumni/careers/' . $career->id)
            ->assertRedirect();

        $this->assertDatabaseMissing('alumni_careers', ['id' => $career->id]);
    }

    public function test_analytics_and_exports_return_ok(): void
    {
        $admin = $this->createUser('admin');
        AlumniProfile::create([
            'nim' => 'D1A190010',
            'name' => 'Alumni Analitik',
            'study_program' => 'Teknik Informatika',
            'entry_year' => 2019,
            'graduation_year' => 2023,
            'employment_status' => 'working',
            'company_name' => 'PT Global',
            'job_title' => 'Engineer',
            'company_scale' => 'multinasional',
            'field_relevance' => 'tinggi',
            'waiting_period_months' => 2,
        ]);

        $this->actingAs($admin)
            ->get('/alumni/analytics')
            ->assertOk()
            ->assertSee('Analitik Keterserapan');

        $this->actingAs($admin)
            ->get('/alumni/export/excel')
            ->assertOk();

        $this->actingAs($admin)
            ->get('/alumni/export/pdf')
            ->assertOk();
    }
}

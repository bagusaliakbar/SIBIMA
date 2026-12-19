<?php

namespace Tests\Feature;

use App\Models\AcademicPeriod;
use App\Models\MbkmPartner;
use App\Models\MbkmRegistration;
use App\Models\Thesis;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

        Thesis::create([
            'student_id' => $student->id,
            'pembimbing1_id' => $dosen->id,
            'title' => 'Implementasi Dashboard Eksekutif SIBIMA',
            'status' => 'active',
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

        foreach (['funnel', 'bimbingan', 'kritis', 'seminar-sidang', 'kelulusan', 'beban'] as $section) {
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
}

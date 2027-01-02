<?php

namespace Tests\Feature;

use App\Models\SeminarSchedule;
use App\Models\SeminarScheduleDetail;
use App\Models\Thesis;
use App\Models\ThesisDefenseSchedule;
use App\Models\ThesisDefenseScheduleDetail;
use App\Models\User;
use App\Models\Wave;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SkripsiTourVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_skripsi_tour_help_button_is_visible_for_mahasiswa_and_dosen_only(): void
    {
        $mahasiswa = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true]);
        $dosen = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
        $kaprodi = User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($mahasiswa)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-tour="topbar-help-btn"', false)
            ->assertSee('mhs-alur-skripsi', false)
            ->assertSee('mhs-pengajuan-judul', false)
            ->assertSee('mhs-revisi-seminar', false)
            ->assertSee('mhs-revisi-sidang', false)
            ->assertSee('mhs-yudisium-skl', false);

        $this->actingAs($dosen)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-tour="topbar-help-btn"', false)
            ->assertSee('dosen-dashboard', false)
            ->assertSee('dosen-acc-seminar-sidang', false)
            ->assertSee('dosen-surat-tugas', false)
            ->assertSee('dosen-jadwal-seminar', false)
            ->assertSee('dosen-jadwal-sidang', false)
            ->assertSee('dosen-penguji-seminar', false)
            ->assertSee('Memberikan Revisi Seminar', false)
            ->assertDontSee('Nilai Seminar', false)
            ->assertSee('dosen-nilai-sidang', false)
            ->assertSee('dosen-revisi-sidang', false);

        $this->actingAs($kaprodi)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('data-tour="topbar-help-btn"', false);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('data-tour="topbar-help-btn"', false);
    }

    public function test_dosen_examiner_tour_falls_back_to_previous_populated_wave(): void
    {
        $dosen = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
        $student = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true]);

        $previousWave = Wave::create([
            'name' => 'Gelombang Lalu',
            'is_active' => false,
            'start_date' => now()->subMonths(2)->toDateString(),
            'end_date' => now()->subMonth()->toDateString(),
        ]);

        Wave::create([
            'name' => 'Gelombang Sekarang Kosong',
            'is_active' => true,
            'start_date' => now()->subDays(5)->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
        ]);

        $thesis = Thesis::create([
            'student_id' => $student->id,
            'title' => 'Judul Skripsi Uji Tour',
            'status' => 'active',
            'pembimbing1_id' => $dosen->id,
        ]);

        $seminarSchedule = SeminarSchedule::create([
            'title' => 'Seminar Gelombang Lalu',
            'date' => now()->subMonth()->toDateString(),
            'location' => 'Ruang A',
            'created_by' => $dosen->id,
            'wave_id' => $previousWave->id,
        ]);
        SeminarScheduleDetail::create([
            'seminar_schedule_id' => $seminarSchedule->id,
            'thesis_id' => $thesis->id,
            'examiner1_id' => $dosen->id,
            'start_time' => '08:00:00',
            'end_time' => '09:00:00',
            'order' => 1,
        ]);

        $defenseSchedule = ThesisDefenseSchedule::create([
            'title' => 'Sidang Gelombang Lalu',
            'date' => now()->subMonth()->toDateString(),
            'location' => 'Ruang B',
            'created_by' => $dosen->id,
            'wave_id' => $previousWave->id,
        ]);
        ThesisDefenseScheduleDetail::create([
            'thesis_defense_schedule_id' => $defenseSchedule->id,
            'thesis_id' => $thesis->id,
            'examiner1_id' => $dosen->id,
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'order' => 1,
        ]);

        Cache::forget('u_' . $dosen->id . '_tour_examiner_waves');

        $this->actingAs($dosen)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('seminar-examiner?wave_id=' . $previousWave->id, false)
            ->assertSee('defense-examiner?wave_id=' . $previousWave->id, false);
    }

    public function test_perwalian_tour_help_button_is_visible_for_mahasiswa_and_dosen_only(): void
    {
        $mahasiswa = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true]);
        $dosen = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
        $kaprodi = User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($mahasiswa)
            ->get(route('perwalian.index'))
            ->assertOk()
            ->assertSee('data-tour="topbar-help-btn"', false)
            ->assertSee('perwalian-mhs-dashboard', false)
            ->assertSee('perwalian-mhs-jadwal', false)
            ->assertSee('perwalian-mhs-aktif', false)
            ->assertSee('perwalian-mhs-riwayat-akademik', false);

        $this->actingAs($dosen)
            ->get(route('perwalian.index'))
            ->assertOk()
            ->assertSee('data-tour="topbar-help-btn"', false)
            ->assertSee('perwalian-dosen-dashboard', false)
            ->assertSee('perwalian-dosen-jadwal', false)
            ->assertSee('perwalian-dosen-mahasiswa', false)
            ->assertSee('perwalian-dosen-absensi-qr', false)
            ->assertSee('perwalian-dosen-riwayat', false)
            ->assertSee('perwalian-dosen-peta', false);

        $this->actingAs($kaprodi)
            ->get(route('perwalian.index'))
            ->assertOk()
            ->assertDontSee('data-tour="topbar-help-btn"', false);

        $this->actingAs($admin)
            ->get(route('perwalian.index'))
            ->assertOk()
            ->assertDontSee('data-tour="topbar-help-btn"', false);
    }

    public function test_mbkm_tour_help_button_is_visible_for_mahasiswa_dosen_and_mitra_only(): void
    {
        $mahasiswa = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true]);
        $dosen = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
        $mitra = User::factory()->create(['role' => 'mitra', 'is_active' => true]);
        $kaprodi = User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($mahasiswa)
            ->get(route('mbkm.index'))
            ->assertOk()
            ->assertSee('data-tour="topbar-help-btn"', false)
            ->assertSee('mbkm-mhs-dashboard', false)
            ->assertSee('mbkm-mhs-daftar', false)
            ->assertSee('mbkm-mhs-kegiatan', false)
            ->assertSee('mbkm-mhs-bimbingan', false)
            ->assertSee('mbkm-mhs-seminar', false);

        $this->actingAs($dosen)
            ->get(route('mbkm.index'))
            ->assertOk()
            ->assertSee('data-tour="topbar-help-btn"', false)
            ->assertSee('mbkm-dosen-dashboard', false)
            ->assertSee('mbkm-dosen-mahasiswa', false)
            ->assertSee('mbkm-dosen-bimbingan', false)
            ->assertSee('mbkm-dosen-seminar', false)
            ->assertSee('mbkm-dosen-absensi', false);

        $this->actingAs($mitra)
            ->get(route('mbkm.index'))
            ->assertOk()
            ->assertSee('data-tour="topbar-help-btn"', false)
            ->assertSee('mbkm-mitra-dashboard', false)
            ->assertSee('mbkm-mitra-peserta', false)
            ->assertDontSee('mbkm-mitra-seminar', false)
            ->assertSee('mbkm-mitra-absensi', false);

        $this->actingAs($kaprodi)
            ->get(route('mbkm.index'))
            ->assertOk()
            ->assertDontSee('data-tour="topbar-help-btn"', false);

        $this->actingAs($admin)
            ->get(route('mbkm.index'))
            ->assertOk()
            ->assertDontSee('data-tour="topbar-help-btn"', false);
    }
}

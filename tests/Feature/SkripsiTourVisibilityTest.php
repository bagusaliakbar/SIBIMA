<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}

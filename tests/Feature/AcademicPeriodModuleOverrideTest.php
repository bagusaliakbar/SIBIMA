<?php

use App\Models\AcademicPeriod;
use App\Models\CapstoneLecturer;
use App\Models\CapstoneProject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('per-module active period overrides follow global default, enforce role access, block deleting overridden period, and auto-clear on global activation', function () {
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

    $kaprodi = User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);
    $dosen = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $mahasiswa = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true]);

    // Default: all modules follow global active period
    expect(AcademicPeriod::activeFor('perwalian')?->id)->toBe($ganjil->id);
    expect(AcademicPeriod::activeFor('capstone')?->id)->toBe($ganjil->id);
    expect(AcademicPeriod::activeFor('mbkm')?->id)->toBe($ganjil->id);
    expect(AcademicPeriod::activeFor('tracer')?->id)->toBe($ganjil->id);

    // Non-managers are forbidden
    $this->actingAs($mahasiswa)
        ->put(route('admin.academic-periods.module-overrides'), ['overrides' => ['capstone' => $genap->id]])
        ->assertForbidden();
    $this->actingAs($dosen)
        ->put(route('admin.academic-periods.module-overrides'), ['overrides' => ['capstone' => $genap->id]])
        ->assertForbidden();

    // Kaprodi sets override for Capstone only -> 2026/2027 Genap
    $this->actingAs($kaprodi)
        ->put(route('admin.academic-periods.module-overrides'), [
            'overrides' => [
                'perwalian' => '',
                'capstone' => $genap->id,
                'mbkm' => $ganjil->id, // same as global -> stored as null
                'tracer' => '',
            ],
        ])
        ->assertRedirect(route('admin.academic-periods.index'))
        ->assertSessionHas('success');

    expect(AcademicPeriod::moduleOverrideId('capstone'))->toBe($genap->id);
    expect(AcademicPeriod::moduleOverrideId('mbkm'))->toBeNull();
    expect(AcademicPeriod::activeFor('capstone')?->id)->toBe($genap->id);
    expect(AcademicPeriod::activeFor('perwalian')?->id)->toBe($ganjil->id);

    // Master page displays override badge and active count
    $this->actingAs($kaprodi)
        ->get(route('admin.academic-periods.index'))
        ->assertOk()
        ->assertSee('Periode Aktif per Modul (Override Opsional)')
        ->assertSee('1 override aktif')
        ->assertSee('Override: Capstone Project');

    // Data entered while overridden is stored under Genap period ID
    CapstoneLecturer::create([
        'academic_period_id' => $genap->id,
        'dosen_id' => $dosen->id,
        'course_key' => 'capstone_project',
        'is_active' => true,
        'plotted_by' => $kaprodi->id,
    ]);

    $project = CapstoneProject::create([
        'academic_period_id' => $genap->id,
        'team_name' => 'Kelompok Transisi Genap',
        'title' => 'Sistem Uji Override Periode',
        'status' => 'active',
    ]);

    // Capstone dashboard uses overridden Genap period
    $this->actingAs($kaprodi)
        ->get(route('capstone.index'))
        ->assertOk()
        ->assertSee('2026/2027 Genap');

    // Cannot delete a period currently used as module override
    $this->actingAs($kaprodi)
        ->delete(route('admin.academic-periods.destroy', $genap))
        ->assertRedirect(route('admin.academic-periods.index'))
        ->assertSessionHas('error');
    expect(AcademicPeriod::find($genap->id))->not->toBeNull();

    // Activating Genap as Global auto-clears the Capstone override while keeping all Genap data intact
    $this->actingAs($kaprodi)
        ->post(route('admin.academic-periods.activate', $genap))
        ->assertRedirect(route('admin.academic-periods.index'))
        ->assertSessionHas('success');

    expect(AcademicPeriod::active()?->id)->toBe($genap->id);
    expect(AcademicPeriod::moduleOverrideId('capstone'))->toBeNull();
    expect(AcademicPeriod::activeFor('capstone')?->id)->toBe($genap->id);
    expect(CapstoneProject::find($project->id)?->academic_period_id)->toBe($genap->id);
});

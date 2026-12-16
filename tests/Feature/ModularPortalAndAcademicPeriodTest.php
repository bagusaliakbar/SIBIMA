<?php

use App\Models\AcademicPeriod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('mahasiswa sees perwalian active and mbkm coming soon non-clickable card while skripsi remains active', function () {
    AcademicPeriod::create([
        'code' => '20261',
        'name' => '2026/2027 Ganjil',
        'academic_year' => '2026/2027',
        'semester' => 'ganjil',
        'start_date' => '2026-09-01',
        'end_date' => '2027-01-31',
        'is_active' => true,
    ]);

    $student = User::factory()->create([
        'role' => 'mahasiswa',
        'is_active' => true,
    ]);

    $portalResponse = $this->actingAs($student)->get(route('portal.index'));
    $portalResponse->assertOk();
    $portalResponse->assertSee('Bimbingan Akademik &amp; Non Akademik', false);
    $portalResponse->assertSee('Bimbingan MBKM / PDPS');
    $portalResponse->assertSee('Bimbingan Tugas Akhir');
    $portalResponse->assertSee('Pengelolaan Alumni');
    $portalResponse->assertSee('Tracer Study &amp; Survei Kepuasan', false);
    $portalResponse->assertDontSee('Dashboard Eksekutif');
    $portalResponse->assertSee('Khusus Lulusan');

    $kaprodi = User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);
    $this->actingAs($kaprodi)
        ->get(route('portal.index'))
        ->assertOk()
        ->assertSee('Dashboard Eksekutif');
    $portalResponse->assertSee('2026/2027 Ganjil');
    $portalResponse->assertSee('href="' . route('portal.switch', 'skripsi') . '"', false);
    $portalResponse->assertSee('href="' . route('portal.switch', 'perwalian') . '"', false);
    $portalResponse->assertSee('href="' . route('portal.switch', 'mbkm') . '"', false);

    $this->actingAs($student)
        ->get(route('portal.switch', 'perwalian'))
        ->assertRedirect(route('perwalian.index'));

    $this->actingAs($student)
        ->get(route('perwalian.index'))
        ->assertOk()
        ->assertSee('Perwalian Akademik (Dosen PA)');

    $this->actingAs($student)
        ->get(route('portal.switch', 'mbkm'))
        ->assertRedirect(route('mbkm.index'));

    $this->actingAs($student)
        ->get(route('mbkm.index'))
        ->assertOk()
        ->assertSee('Workspace MBKM &amp; Praktik Kerja', false);

    $this->actingAs($student)
        ->get(route('portal.switch', 'skripsi'))
        ->assertRedirect(route('dashboard'));

    $this->actingAs($student)
        ->get(route('portal.switch', 'tidak-ada'))
        ->assertNotFound();
});

test('mitra role only sees mbkm coming soon card on portal and is blocked from skripsi and perwalian', function () {
    $mitra = User::factory()->create([
        'role' => 'mitra',
        'is_active' => true,
    ]);

    $portalRes = $this->actingAs($mitra)->get(route('portal.index'));
    $portalRes->assertOk();
    $portalRes->assertSee('Bimbingan MBKM / PDPS');
    $portalRes->assertSee('href="' . route('portal.switch', 'mbkm') . '"', false);
    $portalRes->assertDontSee('Coming Soon');
    $portalRes->assertDontSee('Bimbingan Tugas Akhir');
    $portalRes->assertDontSee('Bimbingan Akademik &amp; Non Akademik', false);
    $portalRes->assertDontSee('Dashboard Eksekutif');

    $this->actingAs($mitra)
        ->get(route('portal.switch', 'skripsi'))
        ->assertForbidden();

    $this->actingAs($mitra)
        ->get(route('portal.switch', 'perwalian'))
        ->assertForbidden();

    $this->actingAs($mitra)
        ->get(route('portal.switch', 'mbkm'))
        ->assertRedirect(route('mbkm.index'));
});

test('admin and kaprodi can create update activate and safely delete academic periods', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
        'is_active' => true,
    ]);
    $kaprodi = User::factory()->create([
        'role' => 'kaprodi',
        'is_active' => true,
    ]);

    $this->actingAs($admin)->post(route('admin.academic-periods.store'), [
        'code' => '20261',
        'name' => '2026/2027 Ganjil',
        'academic_year' => '2026/2027',
        'semester' => 'ganjil',
        'start_date' => '2026-09-01',
        'end_date' => '2027-01-31',
        'is_active' => '1',
    ])->assertRedirect(route('admin.academic-periods.index'));

    $first = AcademicPeriod::where('code', '20261')->firstOrFail();
    expect($first->is_active)->toBeTrue();

    // Kaprodi creates second period without activating immediately
    $this->actingAs($kaprodi)->post(route('admin.academic-periods.store'), [
        'code' => '20262',
        'name' => '2026/2027 Genap',
        'academic_year' => '2026/2027',
        'semester' => 'genap',
        'start_date' => '2027-02-01',
        'end_date' => '2027-06-30',
    ])->assertRedirect(route('admin.academic-periods.index'));

    $second = AcademicPeriod::where('code', '20262')->firstOrFail();
    expect($second->is_active)->toBeFalse();

    // Kaprodi updates second period
    $this->actingAs($kaprodi)->put(route('admin.academic-periods.update', $second), [
        'code' => '20262',
        'name' => '2026/2027 Genap Revisi',
        'academic_year' => '2026/2027',
        'semester' => 'genap',
        'start_date' => '2027-02-01',
        'end_date' => '2027-07-15',
        'notes' => 'Perpanjangan masa yudisium',
    ])->assertRedirect(route('admin.academic-periods.index'));

    expect($second->fresh()->name)->toBe('2026/2027 Genap Revisi');

    // Admin activates second period -> first period automatically becomes inactive
    $this->actingAs($admin)
        ->post(route('admin.academic-periods.activate', $second))
        ->assertRedirect(route('admin.academic-periods.index'));

    expect($second->fresh()->is_active)->toBeTrue();
    expect($first->fresh()->is_active)->toBeFalse();

    // Active period cannot be deleted
    $this->actingAs($admin)
        ->delete(route('admin.academic-periods.destroy', $second))
        ->assertRedirect(route('admin.academic-periods.index'))
        ->assertSessionHas('error');
    expect(AcademicPeriod::find($second->id))->not->toBeNull();

    // Inactive period can be deleted
    $this->actingAs($admin)
        ->delete(route('admin.academic-periods.destroy', $first))
        ->assertRedirect(route('admin.academic-periods.index'))
        ->assertSessionHas('success');
    expect(AcademicPeriod::find($first->id))->toBeNull();
});

test('mahasiswa and dosen are forbidden from managing academic periods', function () {
    $student = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true]);
    $dosen = User::factory()->create(['role' => 'dosen', 'is_active' => true]);

    $this->actingAs($student)
        ->get(route('admin.academic-periods.index'))
        ->assertForbidden();

    $this->actingAs($dosen)
        ->get(route('admin.academic-periods.index'))
        ->assertForbidden();
});

test('manajemen sistem portal module is accessible only to admin and kaprodi', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $kaprodi = User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);
    $student = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true]);
    $dosen = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $mitra = User::factory()->create(['role' => 'mitra', 'is_active' => true]);

    foreach ([$admin, $kaprodi] as $manager) {
        $this->actingAs($manager)
            ->get(route('portal.index'))
            ->assertOk()
            ->assertSee('Manajemen Sistem')
            ->assertSee('href="' . route('portal.switch', 'sistem') . '"', false);

        $this->actingAs($manager)
            ->get(route('portal.switch', 'sistem'))
            ->assertRedirect(route('system-management.index'));

        $this->actingAs($manager)
            ->get(route('system-management.index'))
            ->assertOk()
            ->assertSee('Manajemen Sistem')
            ->assertSee('Data Pengguna')
            ->assertSee('Periode Akademik')
            ->assertSee('Mode Pemeliharaan')
            ->assertSee('Integrasi Neo Feeder');
    }

    foreach ([$student, $dosen, $mitra] as $nonManager) {
        $this->actingAs($nonManager)
            ->get(route('portal.index'))
            ->assertOk()
            ->assertDontSee('Manajemen Sistem');

        $this->actingAs($nonManager)
            ->get(route('portal.switch', 'sistem'))
            ->assertForbidden();

        $this->actingAs($nonManager)
            ->get(route('system-management.index'))
            ->assertForbidden();
    }
});

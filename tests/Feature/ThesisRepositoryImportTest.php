<?php

use App\Imports\ThesisRepositoriesImport;
use App\Models\ThesisRepository;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('extractYearFromIdentifier accurately parses UNSUB and general NPM formats', function () {
    expect(ThesisRepository::extractYearFromIdentifier('D1A190403'))->toBe(2019);
    expect(ThesisRepository::extractYearFromIdentifier('D1A180012'))->toBe(2018);
    expect(ThesisRepository::extractYearFromIdentifier('D1A170404'))->toBe(2017);
    expect(ThesisRepository::extractYearFromIdentifier('D1A200049'))->toBe(2020);
    expect(ThesisRepository::extractYearFromIdentifier('D1A201000'))->toBe(2020);
    expect(ThesisRepository::extractYearFromIdentifier('D1A210702'))->toBe(2021);
    expect(ThesisRepository::extractYearFromIdentifier('D1A20052'))->toBe(2020);
    expect(ThesisRepository::extractYearFromIdentifier('D1A.19.0403'))->toBe(2019);
    expect(ThesisRepository::extractYearFromIdentifier('211011003'))->toBe(2021);
    expect(ThesisRepository::extractYearFromIdentifier('IF2021001'))->toBe(2021);
});

test('ThesisRepositoriesImport accepts user spreadsheet header aliases and deduplicates re-imports', function () {
    $importer = new ThesisRepositoriesImport;

    $rows = collect([
        collect([
            'no' => 1,
            'nama' => 'Agus Suhartono',
            'npm' => 'D1A190403',
            'angkatan' => '2019*',
            'judul_skripsi' => 'Sistem Informasi Promosi Produk Umkm Berbasis Website',
            'dosen_pembimbing_1' => 'Tazkia Salsabila Ardan, M.Kom',
            'dosen_pembimbing_2' => 'Mutia Fakhrunnisa Maruf, S.E., M.Ak',
        ]),
        collect([
            'no' => 70,
            'nama' => 'HARTO',
            'npm' => 'D1A200049',
            'angkatan' => '2026',
            'judul_skripsi' => 'Sistem Informasi Pengelolaan Pemeliharaan Alat Produksi',
            'dosen_pembimbing_1' => 'Ir. Syarif Hidayat, MT',
            'dosen_pembimbing_2' => 'Rusnedi AG, S.Kom., M.AP',
        ]),
    ]);

    $importer->collection($rows);
    $importer->collection($rows); // Re-import should update without duplicating

    expect(ThesisRepository::count())->toBe(2);

    $agus = ThesisRepository::where('identifier', 'D1A190403')->first();
    expect($agus)->not->toBeNull();
    expect($agus->name)->toBe('Agus Suhartono');
    expect((int) $agus->year)->toBe(2019);
    expect($agus->pembimbing1)->toBe('Tazkia Salsabila Ardan, M.Kom');

    $harto = ThesisRepository::where('identifier', 'D1A200049')->first();
    expect($harto)->not->toBeNull();
    expect((int) $harto->year)->toBe(2020);
});

test('admin can fix mismatched 2026 repository years via fix-years endpoint and mahasiswa is forbidden', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $student = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true]);

    $r1 = ThesisRepository::create(['identifier' => 'D1A190403', 'name' => 'Agus', 'year' => 2019, 'title' => 'Judul 1']);
    $r2 = ThesisRepository::create(['identifier' => 'D1A200049', 'name' => 'Harto', 'year' => 2020, 'title' => 'Judul 2']);
    $r3 = ThesisRepository::create(['identifier' => 'D1A210702', 'name' => 'Teguh', 'year' => 2021, 'title' => 'Judul 3']);

    // Simulate broken year=2026 persisted in database bypassing model events
    ThesisRepository::whereIn('id', [$r1->id, $r2->id, $r3->id])->update(['year' => 2026]);

    $this->actingAs($student)
        ->post(route('repositories.fix-years'))
        ->assertForbidden();

    $response = $this->actingAs($admin)->post(route('repositories.fix-years'));
    $response->assertRedirect(route('repositories.index'));
    $response->assertSessionHas('success');

    expect((int) $r1->fresh()->year)->toBe(2019);
    expect((int) $r2->fresh()->year)->toBe(2020);
    expect((int) $r3->fresh()->year)->toBe(2021);
});

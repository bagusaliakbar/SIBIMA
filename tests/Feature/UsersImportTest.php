<?php

use App\Imports\UsersImport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('users import skips duplicate username even when identifier differs and handles intra-file duplicates cleanly', function () {
    User::factory()->create([
        'name' => 'Existing User',
        'email' => 'existing@example.com',
        'username' => 'D1A230010',
        'identifier' => 'OLD-D1A230010',
        'role' => 'mahasiswa',
        'is_active' => true,
    ]);

    $rows = collect([
        ['Nama', 'Email', 'Peran', 'NPM/NIDN', 'Angkatan', 'No WA', 'Status', 'Tanggal Lahir'],
        ['FAUZAN FACHRUL ROZY', 'FauzanFR@gmail.com', 'mahasiswa', 'D1A230010', '2023', '081234567890', 'aktif', '2005-03-02'],
        ['BUDI BARU', 'budi.baru@example.com', 'mahasiswa', 'D1A230011', '2023', '081234567891', 'aktif', '2005-04-01'],
        ['BUDI DUPLIKAT', 'BUDI.BARU@example.com', 'mahasiswa', 'D1A230012', '2023', '081234567892', 'aktif', '2005-05-01'],
    ]);

    $import = new UsersImport();
    $import->collection($rows);

    expect($import->importedCount)->toBe(1);
    expect($import->skippedCount)->toBe(2);
    expect($import->skippedDetails[0]['identifier'])->toBe('D1A230010');
    expect($import->skippedDetails[0]['reason'])->toContain('Username');
    expect(User::where('identifier', 'D1A230011')->where('email', 'budi.baru@example.com')->exists())->toBeTrue();
});

<?php

use App\Models\AcademicAdvisor;
use App\Models\AcademicPeriod;
use App\Models\AdvisingSession;
use App\Models\NeoFeederSetting;
use App\Models\StudentAcademicSnapshot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('admin and kaprodi can save encrypted neo feeder config while mahasiswa and dosen are forbidden', function () {
    $kaprodi = User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);
    $dosen = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $student = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true]);

    $this->actingAs($student)
        ->get(route('perwalian.neo-feeder.index'))
        ->assertForbidden();

    $this->actingAs($dosen)
        ->put(route('perwalian.neo-feeder.update'), [
            'ws_url' => 'http://feeder.unsub.ac.id:8100/ws/live2.php',
        ])
        ->assertForbidden();

    $this->actingAs($kaprodi)
        ->put(route('perwalian.neo-feeder.update'), [
            'ws_url' => 'http://feeder.unsub.ac.id:8100/ws/live2.php',
            'username' => '041010',
            'password' => 'rahasia-feeder-123',
            'prodi_ids_text' => 'prodi-si-1, prodi-ilkom-2',
            'is_enabled' => '1',
        ])
        ->assertRedirect(route('perwalian.neo-feeder.index'))
        ->assertSessionHas('success');

    $setting = NeoFeederSetting::first();
    expect($setting)->not->toBeNull();
    expect($setting->ws_url)->toBe('http://feeder.unsub.ac.id:8100/ws/live2.php');
    expect($setting->username)->toBe('041010');
    expect($setting->password)->toBe('rahasia-feeder-123');
    expect($setting->prodi_ids)->toBe(['prodi-si-1', 'prodi-ilkom-2']);
    expect($setting->is_enabled)->toBeTrue();

    // Ensure raw column in DB is encrypted (not plaintext)
    $rawPassword = DB::table('neo_feeder_settings')->where('id', $setting->id)->value('password');
    expect($rawPassword)->not->toBe('rahasia-feeder-123');
});

test('test connection verifies credentials and retrieves prodi list via neo feeder web service', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    NeoFeederSetting::create([
        'ws_url' => 'http://feeder.unsub.ac.id:8100/ws/live2.php',
        'username' => '041010',
        'password' => 'rahasia-feeder-123',
        'is_enabled' => true,
    ]);

    Http::fake([
        'http://feeder.unsub.ac.id:8100/ws/live2.php' => function ($request) {
            $act = $request['act'] ?? '';

            if ($act === 'GetToken') {
                return Http::response([
                    'error_code' => 0,
                    'error_desc' => '',
                    'data' => ['token' => 'fake-feeder-token'],
                ]);
            }

            if ($act === 'GetProdi') {
                return Http::response([
                    'error_code' => 0,
                    'error_desc' => '',
                    'data' => [
                        [
                            'id_prodi' => 'uuid-si',
                            'kode_program_studi' => '57201',
                            'nama_program_studi' => 'Sistem Informasi',
                            'nama_jenjang_pendidikan' => 'S1',
                        ],
                    ],
                ]);
            }

            return Http::response(['error_code' => 0, 'data' => []]);
        },
    ]);

    $this->actingAs($admin)
        ->post(route('perwalian.neo-feeder.test'))
        ->assertRedirect(route('perwalian.neo-feeder.index'))
        ->assertSessionHas('success');

    $setting = NeoFeederSetting::first();
    expect($setting->last_test_status)->toBe('ok');
    expect($setting->last_test_message)->toContain('1 program studi');
});

test('sync period pulls krs and akm into snapshots and surfaces them across perwalian views', function () {
    $period = AcademicPeriod::create([
        'code' => '20261',
        'name' => '2026/2027 Ganjil',
        'academic_year' => '2026/2027',
        'semester' => 'ganjil',
        'start_date' => '2026-09-01',
        'end_date' => '2027-01-31',
        'advising_start_date' => now()->subDay()->toDateString(),
        'advising_end_date' => now()->addDays(5)->toDateString(),
        'is_active' => true,
    ]);

    $kaprodi = User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);
    $dosen = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $studentWithKrs = User::factory()->create([
        'role' => 'mahasiswa',
        'name' => 'Mahasiswa Sudah KRS',
        'identifier' => 'D1A230001',
        'is_active' => true,
    ]);
    $studentWithoutKrs = User::factory()->create([
        'role' => 'mahasiswa',
        'name' => 'Mahasiswa Belum KRS',
        'identifier' => 'D1A230002',
        'is_active' => true,
    ]);

    AcademicAdvisor::create(['student_id' => $studentWithKrs->id, 'advisor_id' => $dosen->id, 'assigned_at' => now()]);
    AcademicAdvisor::create(['student_id' => $studentWithoutKrs->id, 'advisor_id' => $dosen->id, 'assigned_at' => now()]);

    NeoFeederSetting::create([
        'ws_url' => 'http://feeder.unsub.ac.id:8100/ws/live2.php',
        'username' => '041010',
        'password' => 'rahasia-feeder-123',
        'is_enabled' => true,
    ]);

    Http::fake([
        'http://feeder.unsub.ac.id:8100/ws/live2.php' => function ($request) {
            $act = $request['act'] ?? '';
            $filter = $request['filter'] ?? '';

            if ($act === 'GetToken') {
                return Http::response([
                    'error_code' => 0,
                    'data' => ['token' => 'fake-sync-token'],
                ]);
            }

            if ($act === 'GetKRSMahasiswa') {
                return Http::response([
                    'error_code' => 0,
                    'data' => [
                        [
                            'id_registrasi_mahasiswa' => 'reg-1',
                            'nim' => 'D1A230001',
                            'kode_mata_kuliah' => 'SI501',
                            'nama_mata_kuliah' => 'Sistem Informasi Manajemen',
                            'sks_mata_kuliah' => 3,
                            'nama_kelas_kuliah' => 'A',
                        ],
                        [
                            'id_registrasi_mahasiswa' => 'reg-1',
                            'nim' => 'D1A230001',
                            'kode_mata_kuliah' => 'SI502',
                            'nama_mata_kuliah' => 'Basis Data Lanjut',
                            'sks_mata_kuliah' => 4,
                            'nama_kelas_kuliah' => 'A',
                        ],
                    ],
                ]);
            }

            if ($act === 'GetListPerkuliahanMahasiswa') {
                if (str_contains($filter, "'20252'")) {
                    return Http::response([
                        'error_code' => 0,
                        'data' => [
                            [
                                'id_registrasi_mahasiswa' => 'reg-1',
                                'nim' => 'D1A230001',
                                'nama_status_mahasiswa' => 'Aktif',
                                'ips' => '3.75',
                                'ipk' => '3.68',
                                'sks_semester' => 20,
                                'sks_total' => 88,
                            ],
                        ],
                    ]);
                }

                return Http::response(['error_code' => 0, 'data' => []]);
            }

            return Http::response(['error_code' => 0, 'data' => []]);
        },
    ]);

    $this->actingAs($kaprodi)
        ->post(route('perwalian.neo-feeder.sync'), ['academic_period_id' => $period->id])
        ->assertRedirect(route('perwalian.neo-feeder.index'))
        ->assertSessionHas('success');

    $snapYes = StudentAcademicSnapshot::where('student_id', $studentWithKrs->id)->where('academic_period_id', $period->id)->first();
    $snapNo = StudentAcademicSnapshot::where('student_id', $studentWithoutKrs->id)->where('academic_period_id', $period->id)->first();

    expect($snapYes)->not->toBeNull();
    expect($snapYes->krs_submitted)->toBeTrue();
    expect($snapYes->krs_course_count)->toBe(2);
    expect($snapYes->krs_total_sks)->toBe(7);
    expect((float) $snapYes->ips)->toBe(3.75);
    expect((float) $snapYes->ipk)->toBe(3.68);

    expect($snapNo)->not->toBeNull();
    expect($snapNo->krs_submitted)->toBeFalse();
    expect($snapNo->krs_total_sks)->toBe(0);

    // Visible on Dosen Mahasiswa Perwalian & Kaprodi Monitoring
    $this->actingAs($dosen)
        ->get(route('perwalian.students.index'))
        ->assertOk()
        ->assertSee('KRS (7 SKS)')
        ->assertSee('KRS: Belum Ada Data')
        ->assertSee('IPK 3.68');

    $this->actingAs($kaprodi)
        ->get(route('perwalian.monitoring.index', ['period_id' => $period->id]))
        ->assertOk()
        ->assertSee('KRS (7 SKS)')
        ->assertSee('KRS: Belum Ada Data');

    // Auto-prefilled in student Perwalian workspace + KRS courses table
    $this->actingAs($studentWithKrs)
        ->get(route('perwalian.index'))
        ->assertOk()
        ->assertSee('Sudah KRS (7 SKS)')
        ->assertSee('IPK 3.68')
        ->assertSee('Mata Kuliah KRS Semester Ini')
        ->assertSee('Sistem Informasi Manajemen');

    // Create advising session so Dosen PA review modal includes KRS courses payload
    AdvisingSession::create([
        'academic_period_id' => $period->id,
        'student_id' => $studentWithKrs->id,
        'advisor_id' => $dosen->id,
        'session_type' => AdvisingSession::TYPE_MANDATORY,
        'session_date' => now()->toDateString(),
        'study_plan' => 'Konsultasi rencana studi 7 SKS.',
        'status' => 'pending',
    ]);

    $this->actingAs($dosen)
        ->get(route('perwalian.index'))
        ->assertOk()
        ->assertSee('Data KRS Neo Feeder')
        ->assertSee('SI501')
        ->assertSee('Sistem Informasi Manajemen')
        ->assertSee('Basis Data Lanjut');

    $this->actingAs($dosen)
        ->get(route('perwalian.students.index'))
        ->assertOk()
        ->assertSee('SI501')
        ->assertSee('Sistem Informasi Manajemen');

    // Student dedicated Riwayat Akademik & KRS page shows active + historical courses, while Dosen gets 403
    $this->actingAs($studentWithKrs)
        ->get(route('perwalian.academic-history'))
        ->assertOk()
        ->assertSee('Riwayat Akademik &amp; KRS', false)
        ->assertSee('SI501')
        ->assertSee('Sistem Informasi Manajemen')
        ->assertSee('Basis Data Lanjut')
        ->assertSee('7 SKS');

    $this->actingAs($dosen)
        ->get(route('perwalian.academic-history'))
        ->assertForbidden();

    // Student Profile Akademik & KRS tab scopes to previous semesters only (excludes active semester)
    $this->actingAs($studentWithKrs)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('Akademik &amp; KRS', false)
        ->assertSee('Riwayat Akademik Semester Sebelumnya', false)
        ->assertDontSee('SI501');

    $this->actingAs($dosen)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertDontSee('Riwayat Akademik Semester Sebelumnya', false);
});

test('per-student and multi-semester krs history sync stores multiple periods and enforces access control', function () {
    $activePeriod = AcademicPeriod::create([
        'code' => '20261',
        'name' => '2026/2027 Ganjil',
        'academic_year' => '2026/2027',
        'semester' => 'ganjil',
        'start_date' => '2026-09-01',
        'end_date' => '2027-01-31',
        'is_active' => true,
    ]);

    $kaprodi = User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);
    $assignedDosen = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $otherDosen = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $student = User::factory()->create([
        'role' => 'mahasiswa',
        'name' => 'Mahasiswa Multi Semester',
        'identifier' => 'D1A230088',
        'is_active' => true,
    ]);

    AcademicAdvisor::create(['student_id' => $student->id, 'advisor_id' => $assignedDosen->id, 'assigned_at' => now()]);

    NeoFeederSetting::create([
        'ws_url' => 'http://feeder.unsub.ac.id:8100/ws/live2.php',
        'username' => '041010',
        'password' => 'rahasia-feeder-123',
        'is_enabled' => true,
    ]);

    Http::fake([
        'http://feeder.unsub.ac.id:8100/ws/live2.php' => function ($request) {
            $act = $request['act'] ?? '';

            if ($act === 'GetToken') {
                return Http::response(['error_code' => 0, 'data' => ['token' => 'fake-history-token']]);
            }

            if ($act === 'GetKRSMahasiswa') {
                return Http::response([
                    'error_code' => 0,
                    'data' => [
                        [
                            'id_periode' => '20241',
                            'id_registrasi_mahasiswa' => 'reg-88',
                            'nim' => 'D1A230088',
                            'kode_mata_kuliah' => 'SI101',
                            'nama_mata_kuliah' => 'Algoritma & Pemrograman',
                            'sks_mata_kuliah' => 3,
                            'nama_kelas_kuliah' => 'A',
                        ],
                        [
                            'id_periode' => '20242',
                            'id_registrasi_mahasiswa' => 'reg-88',
                            'nim' => 'D1A230088',
                            'kode_mata_kuliah' => 'SI201',
                            'nama_mata_kuliah' => 'Struktur Data',
                            'sks_mata_kuliah' => 4,
                            'nama_kelas_kuliah' => 'B',
                        ],
                    ],
                ]);
            }

            if ($act === 'GetListPerkuliahanMahasiswa') {
                return Http::response([
                    'error_code' => 0,
                    'data' => [
                        [
                            'id_semester' => '20241',
                            'id_registrasi_mahasiswa' => 'reg-88',
                            'nim' => 'D1A230088',
                            'nama_status_mahasiswa' => 'Aktif',
                            'ips' => '3.40',
                            'ipk' => '3.40',
                            'sks_semester' => 3,
                            'sks_total' => 3,
                        ],
                        [
                            'id_semester' => '20242',
                            'id_registrasi_mahasiswa' => 'reg-88',
                            'nim' => 'D1A230088',
                            'nama_status_mahasiswa' => 'Aktif',
                            'ips' => '3.80',
                            'ipk' => '3.63',
                            'sks_semester' => 4,
                            'sks_total' => 7,
                        ],
                    ],
                ]);
            }

            return Http::response(['error_code' => 0, 'data' => []]);
        },
    ]);

    // Unassigned dosen & student cannot trigger sync; unassigned dosen cannot view history
    $this->actingAs($student)
        ->post(route('perwalian.students.sync-krs-history', $student))
        ->assertForbidden();

    $this->actingAs($otherDosen)
        ->post(route('perwalian.students.sync-krs-history', $student))
        ->assertForbidden();

    $this->actingAs($otherDosen)
        ->get(route('perwalian.students.krs-history', $student))
        ->assertForbidden();

    // Assigned dosen syncs student's multi-semester KRS history
    $syncResponse = $this->actingAs($assignedDosen)
        ->post(route('perwalian.students.sync-krs-history', $student));

    $syncResponse->assertOk()
        ->assertJsonPath('summary.periods_synced', 2)
        ->assertJsonCount(2, 'history')
        ->assertJsonPath('history.0.period_code', '20242')
        ->assertJsonPath('history.1.period_code', '20241');

    // Active period stays untouched while historical periods were auto-created inactive
    expect(AcademicPeriod::active()?->id)->toBe($activePeriod->id);
    expect(AcademicPeriod::where('code', '20241')->value('is_active'))->toBeFalsy();
    expect(AcademicPeriod::where('code', '20242')->value('is_active'))->toBeFalsy();

    // History JSON endpoint works for student and assigned dosen
    $this->actingAs($student)
        ->get(route('perwalian.students.krs-history', $student))
        ->assertOk()
        ->assertJsonCount(2, 'history')
        ->assertJsonPath('history.0.courses.0.kode', 'SI201');

    // Student Profile shows previous semesters only, while dedicated menu shows full academic history
    $this->actingAs($student)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('Riwayat Akademik Semester Sebelumnya')
        ->assertSee('Ringkasan Riwayat KRS')
        ->assertSee('2024/2025 Genap')
        ->assertSee('2024/2025 Ganjil')
        ->assertSee('Struktur Data')
        ->assertSee('Algoritma')
        ->assertViewHas('academicSnapshots', fn ($snapshots) => $snapshots->count() === 2 && $snapshots->every(fn ($s) => ! (bool) $s->academicPeriod?->is_active));

    $this->actingAs($student)
        ->get(route('perwalian.academic-history'))
        ->assertOk()
        ->assertSee('2024/2025 Genap')
        ->assertSee('2024/2025 Ganjil')
        ->assertSee('Struktur Data')
        ->assertSee('Algoritma');

    // Kaprodi can run multi-semester history sync from Neo Feeder settings
    $this->actingAs($kaprodi)
        ->post(route('perwalian.neo-feeder.sync-history'), [
            'period_codes_text' => '20241, 20242',
        ])
        ->assertRedirect(route('perwalian.neo-feeder.index'))
        ->assertSessionHas('success');

    // Sync uses chunked NIM IN (...) filter and omits empty historical snapshots for newer students
    $newerStudent = User::factory()->create([
        'role' => 'mahasiswa',
        'name' => 'Mahasiswa Angkatan Baru',
        'identifier' => 'D1A260040',
        'entry_year' => 2026,
        'is_active' => true,
    ]);
    AcademicAdvisor::create(['student_id' => $newerStudent->id, 'advisor_id' => $assignedDosen->id, 'assigned_at' => now()]);

    Http::assertSent(function ($request) {
        $act = $request['act'] ?? '';
        $filter = $request['filter'] ?? '';

        return $act === 'GetKRSMahasiswa'
            && str_contains($filter, 'nim IN (')
            && str_contains($filter, 'D1A230088');
    });

    $historical20241 = AcademicPeriod::where('code', '20241')->first();
    expect(
        StudentAcademicSnapshot::where('academic_period_id', $historical20241->id)
            ->where('student_id', $newerStudent->id)
            ->exists()
    )->toBeFalse();

    // Dosen PA views student KRS history without per-student syncUrl button
    $dosenStudentsHtml = $this->actingAs($assignedDosen)
        ->get(route('perwalian.students.index'))
        ->assertOk()
        ->getContent();
    expect($dosenStudentsHtml)
        ->toContain('&quot;syncUrl&quot;:&quot;&quot;')
        ->not->toContain('sync-krs-history');
});

test('neofeeder:sync artisan command skips when disabled and syncs active period when configured', function () {
    $this->artisan('neofeeder:sync')
        ->expectsOutputToContain('belum aktif')
        ->assertSuccessful();

    $period = AcademicPeriod::create([
        'code' => '20261',
        'name' => '2026/2027 Ganjil',
        'academic_year' => '2026/2027',
        'semester' => 'Ganjil',
        'start_date' => '2026-09-01',
        'end_date' => '2027-01-31',
        'is_active' => true,
    ]);

    $student = User::factory()->create([
        'role' => 'mahasiswa',
        'name' => 'Auto Sync Student',
        'identifier' => 'D1A230123',
        'entry_year' => 2023,
        'is_active' => true,
    ]);

    NeoFeederSetting::current()->update([
        'ws_url' => 'http://feeder.unsub.ac.id:8100/ws/live2.php',
        'username' => 'prodi_si',
        'password' => 'secret123',
        'prodi_ids' => ['prodi-uuid-si'],
        'is_enabled' => true,
    ]);

    Http::fake([
        'http://feeder.unsub.ac.id:8100/ws/live2.php' => function ($request) {
            $act = $request['act'] ?? '';

            if ($act === 'GetToken') {
                return Http::response(['error_code' => 0, 'data' => ['token' => 'auto-tok']]);
            }

            if ($act === 'GetKRSMahasiswa') {
                return Http::response([
                    'error_code' => 0,
                    'data' => [
                        ['nim' => 'D1A230123', 'id_registrasi_mahasiswa' => 'reg-123', 'kode_mata_kuliah' => 'SI401', 'nama_mata_kuliah' => 'Rekayasa Perangkat Lunak', 'sks_mata_kuliah' => 3, 'nama_kelas_kuliah' => 'A'],
                    ],
                ]);
            }

            if ($act === 'GetListPerkuliahanMahasiswa') {
                return Http::response([
                    'error_code' => 0,
                    'data' => [
                        ['nim' => 'D1A230123', 'id_registrasi_mahasiswa' => 'reg-123', 'nama_status_mahasiswa' => 'Aktif', 'ips' => '3.70', 'ipk' => '3.65', 'sks_semester' => 3, 'sks_total' => 84],
                    ],
                ]);
            }

            if ($act === 'GetListMahasiswa') {
                return Http::response([
                    'error_code' => 0,
                    'data' => [
                        ['id_mahasiswa' => 'mhs-123', 'nim' => 'D1A230123', 'nama_mahasiswa' => 'Auto Sync Student', 'nama_program_studi' => 'Sistem Informasi', 'id_periode' => '20231', 'nama_status_mahasiswa' => 'Lulus'],
                    ],
                ]);
            }

            return Http::response(['error_code' => 0, 'data' => []]);
        },
    ]);

    $this->artisan('neofeeder:sync')
        ->expectsOutputToContain('Status PDDIKTI: 1 cocok')
        ->assertSuccessful();

    $snap = StudentAcademicSnapshot::where('academic_period_id', $period->id)
        ->where('student_id', $student->id)
        ->first();

    $student->refresh();

    expect($snap)->not->toBeNull()
        ->and($snap->krs_submitted)->toBeTrue()
        ->and((float) $snap->ipk)->toBe(3.65)
        ->and($student->pddikti_status)->toBe('Lulus')
        ->and($student->is_active)->toBeFalse()
        ->and(NeoFeederSetting::current()->last_sync_summary)->toContain('Status PDDIKTI:');
});

test('sync period pulls KHS grades, detects D/E repeat courses in EWS and academic history, and sync-students updates PDDIKTI status', function () {
    $period = AcademicPeriod::create([
        'code' => '20261',
        'name' => '2026/2027 Ganjil',
        'academic_year' => '2026/2027',
        'semester' => 'ganjil',
        'start_date' => '2026-09-01',
        'end_date' => '2027-01-31',
        'is_active' => true,
    ]);

    $kaprodi = User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);
    $dosen = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $student = User::factory()->create([
        'role' => 'mahasiswa',
        'name' => 'Mahasiswa Nilai DE',
        'identifier' => 'D1A230777',
        'entry_year' => null,
        'study_program' => null,
        'is_active' => true,
    ]);
    $graduatedStudent = User::factory()->create([
        'role' => 'mahasiswa',
        'name' => 'Alumni Lulus',
        'identifier' => 'D1A190001',
        'is_active' => true,
    ]);

    AcademicAdvisor::create(['student_id' => $student->id, 'advisor_id' => $dosen->id, 'assigned_at' => now()]);

    NeoFeederSetting::create([
        'ws_url' => 'http://feeder.unsub.ac.id:8100/ws/live2.php',
        'username' => '041010',
        'password' => 'rahasia-feeder-123',
        'is_enabled' => true,
    ]);

    Http::fake([
        'http://feeder.unsub.ac.id:8100/ws/live2.php' => function ($request) {
            $act = $request['act'] ?? '';

            if ($act === 'GetToken') {
                return Http::response(['error_code' => 0, 'data' => ['token' => 'tok-khs']]);
            }

            if ($act === 'GetKRSMahasiswa') {
                return Http::response([
                    'error_code' => 0,
                    'data' => [
                        ['nim' => 'D1A230777', 'id_registrasi_mahasiswa' => 'reg-777', 'kode_mata_kuliah' => 'SI201', 'nama_mata_kuliah' => 'Algoritma & Struktur Data', 'sks_mata_kuliah' => 3, 'nama_kelas_kuliah' => 'A'],
                        ['nim' => 'D1A230777', 'id_registrasi_mahasiswa' => 'reg-777', 'kode_mata_kuliah' => 'SI202', 'nama_mata_kuliah' => 'Pemrograman Web', 'sks_mata_kuliah' => 3, 'nama_kelas_kuliah' => 'A'],
                    ],
                ]);
            }

            if ($act === 'GetRekapKHSMahasiswa') {
                return Http::response([
                    'error_code' => 0,
                    'data' => [
                        ['nim' => 'D1A230777', 'kode_mata_kuliah' => 'SI201', 'nama_mata_kuliah' => 'Algoritma & Struktur Data', 'sks_mata_kuliah' => 3, 'nilai_huruf' => 'D', 'nilai_indeks' => 1.00],
                        ['nim' => 'D1A230777', 'kode_mata_kuliah' => '', 'nama_mata_kuliah' => 'Pemrograman Web', 'sks_mata_kuliah' => 3, 'nilai_huruf' => 'A', 'nilai_indeks' => 4.00],
                    ],
                ]);
            }

            if ($act === 'GetListPerkuliahanMahasiswa') {
                return Http::response([
                    'error_code' => 0,
                    'data' => [
                        ['nim' => 'D1A230777', 'id_registrasi_mahasiswa' => 'reg-777', 'nama_status_mahasiswa' => 'Aktif', 'ips' => '2.50', 'ipk' => '2.65', 'sks_semester' => 6, 'sks_total' => 44],
                    ],
                ]);
            }

            if ($act === 'GetListMahasiswa') {
                return Http::response([
                    'error_code' => 0,
                    'data' => [
                        ['id_mahasiswa' => 'mhs-uuid-777', 'nim' => 'D1A230777', 'nama_status_mahasiswa' => 'Aktif', 'nama_program_studi' => 'Sistem Informasi', 'id_periode' => '20231'],
                        ['id_mahasiswa' => 'mhs-uuid-001', 'nim' => 'D1A190001', 'nama_status_mahasiswa' => 'Lulus', 'nama_program_studi' => 'Sistem Informasi', 'id_periode' => '20191'],
                    ],
                ]);
            }

            if ($act === 'GetBiodataMahasiswa') {
                return Http::response([
                    'error_code' => 0,
                    'data' => [
                        [
                            'id_mahasiswa' => 'mhs-uuid-777',
                            'jalan' => 'Jl. R.A. Kartini No. 12',
                            'dusun' => '',
                            'rt' => '02',
                            'rw' => '05',
                            'kelurahan' => 'Pasirkareumbi',
                            'nama_wilayah' => 'Kec. Subang, Kab. Subang',
                            'kode_pos' => '41211',
                            'handphone' => '081234567891',
                            'telepon' => '',
                            'tempat_lahir' => 'Subang',
                            'tanggal_lahir' => '2004-05-14',
                        ],
                    ],
                ]);
            }

            return Http::response(['error_code' => 0, 'data' => []]);
        },
    ]);

    $this->actingAs($kaprodi)
        ->post(route('perwalian.neo-feeder.sync'), ['academic_period_id' => $period->id])
        ->assertRedirect(route('perwalian.neo-feeder.index'))
        ->assertSessionHas('success');

    $snap = StudentAcademicSnapshot::where('student_id', $student->id)
        ->where('academic_period_id', $period->id)
        ->first();

    expect($snap)->not->toBeNull()
        ->and($snap->failed_course_count)->toBe(1)
        ->and($snap->sks_lulus)->toBe(3)
        ->and($snap->khs_courses)->toHaveCount(2);

    // Student academic history shows grades, merged kode/kelas from KRS, and repeat course alert
    $this->actingAs($student)
        ->get(route('perwalian.academic-history'))
        ->assertOk()
        ->assertSee('SI202')
        ->assertSee('Pemrograman Web')
        ->assertSee('Mata Kuliah Perlu Diulang (Nilai D / E)')
        ->assertSee('Algoritma &amp; Struktur Data', false);

    // Dosen dashboard EWS flags 1 MK Nilai D/E
    $this->actingAs($dosen)
        ->get(route('perwalian.index'))
        ->assertOk()
        ->assertSee('1 MK Nilai D/E');

    // Sync student statuses from GetListMahasiswa
    $this->actingAs($kaprodi)
        ->post(route('perwalian.neo-feeder.sync-students'))
        ->assertRedirect(route('perwalian.neo-feeder.index'))
        ->assertSessionHas('success');

    $student->refresh();
    $graduatedStudent->refresh();

    expect($student->is_active)->toBeTrue()
        ->and($student->study_program)->toBe('Sistem Informasi')
        ->and((int) $student->entry_year)->toBe(2023)
        ->and($student->address)->toBe('Jl. R.A. Kartini No. 12, RT 002/RW 005, Pasirkareumbi, Kec. Subang, Kab. Subang, 41211')
        ->and($student->phone_number)->toBe('081234567891')
        ->and($student->birth_place)->toBe('Subang')
        ->and($student->birth_date?->toDateString())->toBe('2004-05-14')
        ->and($graduatedStudent->is_active)->toBeFalse();

    // Sequential JSON mode for sync-history returns per-period JSON without 504 timeout
    $this->actingAs($kaprodi)
        ->postJson(route('perwalian.neo-feeder.sync-history'), ['period_codes_text' => '20252'])
        ->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('period_code', '20252');
});


test('import students by cohort creates missing users, fills existing blank biodata, and surfaces pddikti status in Data Pengguna', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $kaprodi = User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);
    $dosen = User::factory()->create(['role' => 'dosen', 'is_active' => true]);

    $existingStudent = User::factory()->create([
        'role' => 'mahasiswa',
        'name' => 'Mahasiswa Lama',
        'identifier' => 'D1A210001',
        'email' => 'lama@student.unsub.ac.id',
        'entry_year' => 2021,
        'study_program' => null,
        'address' => null,
        'is_active' => true,
        'pddikti_status' => null,
    ]);

    NeoFeederSetting::create([
        'ws_url' => 'https://feeder.unsub.ac.id/ws/live2.php',
        'username' => 'feeder_admin',
        'password' => 'feeder_secret',
        'is_enabled' => true,
    ]);

    Http::fake([
        'feeder.unsub.ac.id/*' => function (\Illuminate\Http\Client\Request $req) {
            $body = $req->data();
            $act = $body['act'] ?? '';

            if ($act === 'GetToken') {
                return Http::response(['error_code' => 0, 'data' => ['token' => 'tok-import']]);
            }

            if ($act === 'GetListMahasiswa') {
                return Http::response([
                    'error_code' => 0,
                    'data' => [
                        [
                            'id_mahasiswa' => 'mhs-existing',
                            'nim' => 'D1A210001',
                            'nama_mahasiswa' => 'Mahasiswa Lama',
                            'nama_program_studi' => 'Sistem Informasi',
                            'id_periode' => '20211',
                            'nama_status_mahasiswa' => 'Lulus',
                        ],
                        [
                            'id_mahasiswa' => 'mhs-new-active',
                            'nim' => 'D1A210002',
                            'nama_mahasiswa' => 'Mahasiswa Baru Aktif',
                            'nama_program_studi' => 'Sistem Informasi',
                            'id_periode' => '20211',
                            'nama_status_mahasiswa' => 'Aktif',
                        ],
                        [
                            'id_mahasiswa' => 'mhs-new-do',
                            'nim' => 'D1A210003',
                            'nama_mahasiswa' => 'Mahasiswa Baru DO',
                            'nama_program_studi' => 'Ilmu Komputer',
                            'id_periode' => '20211',
                            'nama_status_mahasiswa' => 'Dikeluarkan',
                        ],
                    ],
                ]);
            }

            if ($act === 'GetBiodataMahasiswa') {
                return Http::response([
                    'error_code' => 0,
                    'data' => [
                        [
                            'id_mahasiswa' => 'mhs-existing',
                            'jalan' => 'Jl. Ahmad Yani No. 1',
                            'kelurahan' => 'Karanganyar',
                            'nama_wilayah' => 'Kec. Subang, Kab. Subang',
                            'handphone' => '081200001111',
                            'email' => 'baru.ignored@example.com',
                        ],
                        [
                            'id_mahasiswa' => 'mhs-new-active',
                            'jalan' => 'Jl. Veteran No. 5',
                            'kelurahan' => 'Sukamelang',
                            'nama_wilayah' => 'Kec. Subang, Kab. Subang',
                            'handphone' => '081200002222',
                            'tempat_lahir' => 'Subang',
                            'tanggal_lahir' => '2003-04-10',
                            'email' => 'd1a210002@student.unsub.ac.id',
                        ],
                    ],
                ]);
            }

            return Http::response(['error_code' => 0, 'data' => []]);
        },
    ]);

    // Dosen cannot trigger import
    $this->actingAs($dosen)
        ->postJson(route('perwalian.neo-feeder.import-students'), ['entry_year' => 2021])
        ->assertForbidden();

    // Kaprodi triggers import for 2021
    $this->actingAs($kaprodi)
        ->postJson(route('perwalian.neo-feeder.import-students'), ['entry_year' => 2021])
        ->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('summary.created', 2)
        ->assertJsonPath('summary.updated_existing', 1);

    // Existing student preserved email/name, filled blank prodi/address, updated pddikti_status & deactivated (Lulus)
    $existingStudent->refresh();
    expect($existingStudent->email)->toBe('lama@student.unsub.ac.id')
        ->and($existingStudent->study_program)->toBe('Sistem Informasi')
        ->and($existingStudent->address)->toContain('Kec. Subang, Kab. Subang')
        ->and($existingStudent->pddikti_status)->toBe('Lulus')
        ->and($existingStudent->is_active)->toBeFalse();

    // New active student created with NIM password, biodata, and Aktif status
    $newActive = User::where('identifier', 'D1A210002')->first();
    expect($newActive)->not->toBeNull()
        ->and($newActive->role)->toBe('mahasiswa')
        ->and($newActive->pddikti_status)->toBe('Aktif')
        ->and($newActive->is_active)->toBeTrue()
        ->and(\Illuminate\Support\Facades\Hash::check('D1A210002', $newActive->password))->toBeTrue()
        ->and($newActive->address)->toContain('Sukamelang');

    // New DO student created as inactive with Dikeluarkan status
    $newDo = User::where('identifier', 'D1A210003')->first();
    expect($newDo)->not->toBeNull()
        ->and($newDo->pddikti_status)->toBe('Dikeluarkan')
        ->and($newDo->is_active)->toBeFalse();

    // Data Pengguna displays PDDIKTI badges and filters by pddikti_status
    $this->actingAs($admin)
        ->get(route('users.index', ['role' => 'mahasiswa', 'pddikti_status' => 'Lulus']))
        ->assertOk()
        ->assertSee('Mahasiswa Lama')
        ->assertSee('PDDIKTI: Lulus')
        ->assertDontSee('Mahasiswa Baru Aktif');
});


test('sync thesis titles from feeder aktivitas mahasiswa deduplicates by normalized NIM and title without overwriting active data', function () {
    $kaprodi = User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);
    $dosen = User::factory()->create(['role' => 'dosen', 'is_active' => true]);

    // Existing repository entry with dotted NPM and empty pembimbing2
    $existingRepo = \App\Models\ThesisRepository::create([
        'identifier' => 'D1A.20.0001',
        'name' => 'Mahasiswa Repositori Lama',
        'year' => 2020,
        'title' => 'Judul Asli Repositori UNSUB',
        'pembimbing1' => 'Dosen Satu, M.Kom',
        'pembimbing2' => null,
        'file_path' => 'repositories/existing.pdf',
    ]);

    // Existing repository entry with same normalized title under different NIM
    \App\Models\ThesisRepository::create([
        'identifier' => 'D1A200099',
        'name' => 'Mahasiswa Judul Sama',
        'year' => 2020,
        'title' => 'Implementasi Sistem Informasi Akademik',
    ]);

    NeoFeederSetting::create([
        'ws_url' => 'https://feeder.unsub.ac.id/ws/live2.php',
        'username' => 'feeder_admin',
        'password' => 'feeder_secret',
        'is_enabled' => true,
    ]);

    Http::fake([
        'feeder.unsub.ac.id/*' => function (\Illuminate\Http\Client\Request $req) {
            $body = $req->data();
            $act = $body['act'] ?? '';

            if ($act === 'GetToken') {
                return Http::response(['error_code' => 0, 'data' => ['token' => 'tok-thesis']]);
            }

            if ($act === 'GetListAktivitasMahasiswa') {
                return Http::response([
                    'error_code' => 0,
                    'data' => [
                        [
                            'id_aktivitas' => 'akt-existing-nim',
                            'nama_jenis_aktivitas' => 'Skripsi',
                            'judul' => 'Judul Baru Dari Feeder Yang Harus Diabaikan',
                        ],
                        [
                            'id_aktivitas' => 'akt-dup-title',
                            'nama_jenis_aktivitas' => 'Tugas Akhir',
                            'judul' => 'Implementasi Sistem Informasi Akademik!',
                        ],
                        [
                            'id_aktivitas' => 'akt-kkn-ignored',
                            'nama_jenis_aktivitas' => 'Kuliah Kerja Nyata (KKN)',
                            'judul' => 'Pengabdian Masyarakat Desa',
                        ],
                        [
                            'id_aktivitas' => 'akt-new-skripsi',
                            'nama_jenis_aktivitas' => 'Skripsi',
                            'judul' => 'Analisis Sentimen Berbasis Machine Learning',
                        ],
                    ],
                ]);
            }

            if ($act === 'GetListAnggotaAktivitasMahasiswa') {
                return Http::response([
                    'error_code' => 0,
                    'data' => [
                        ['id_aktivitas' => 'akt-existing-nim', 'nim' => 'D1A200001', 'nama_mahasiswa' => 'Mahasiswa Repositori Lama'],
                        ['id_aktivitas' => 'akt-dup-title', 'nim' => 'D1A200002', 'nama_mahasiswa' => 'Mahasiswa Dua'],
                        ['id_aktivitas' => 'akt-new-skripsi', 'nim' => 'D1A200003', 'nama_mahasiswa' => 'Mahasiswa Baru Skripsi'],
                    ],
                ]);
            }

            if ($act === 'GetListBimbingMahasiswa') {
                return Http::response([
                    'error_code' => 0,
                    'data' => [
                        ['id_aktivitas' => 'akt-existing-nim', 'pembimbing_ke' => 1, 'nama_dosen' => 'Dosen Feeder Satu'],
                        ['id_aktivitas' => 'akt-existing-nim', 'pembimbing_ke' => 2, 'nama_dosen' => 'Dosen Dua, M.Kom'],
                        ['id_aktivitas' => 'akt-new-skripsi', 'pembimbing_ke' => 1, 'nama_dosen' => 'Bagus Ali Akbar, M.Kom'],
                        ['id_aktivitas' => 'akt-new-skripsi', 'pembimbing_ke' => 2, 'nama_dosen' => 'Pembimbing Kedua, M.T'],
                    ],
                ]);
            }

            return Http::response(['error_code' => 0, 'data' => []]);
        },
    ]);

    $this->actingAs($dosen)
        ->postJson(route('perwalian.neo-feeder.sync-thesis-titles'), ['year' => 2020])
        ->assertForbidden();

    $this->actingAs($kaprodi)
        ->postJson(route('perwalian.neo-feeder.sync-thesis-titles'), ['year' => 2020])
        ->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('summary.activities_found', 3)
        ->assertJsonPath('summary.created', 1)
        ->assertJsonPath('summary.updated_existing', 1)
        ->assertJsonPath('summary.skipped_duplicate', 1);

    // Existing record kept its original title, file_path, pembimbing1, and filled pembimbing2
    $existingRepo->refresh();
    expect($existingRepo->title)->toBe('Judul Asli Repositori UNSUB')
        ->and($existingRepo->file_path)->toBe('repositories/existing.pdf')
        ->and($existingRepo->pembimbing1)->toBe('Dosen Satu, M.Kom')
        ->and($existingRepo->pembimbing2)->toBe('Dosen Dua, M.Kom');

    // Duplicate title and KKN were not inserted
    expect(\App\Models\ThesisRepository::where('identifier', 'D1A200002')->exists())->toBeFalse()
        ->and(\App\Models\ThesisRepository::where('title', 'Pengabdian Masyarakat Desa')->exists())->toBeFalse();

    // New Skripsi inserted cleanly with advisors
    $newRepo = \App\Models\ThesisRepository::where('identifier', 'D1A200003')->first();
    expect($newRepo)->not->toBeNull()
        ->and($newRepo->title)->toBe('Analisis Sentimen Berbasis Machine Learning')
        ->and($newRepo->pembimbing1)->toBe('Bagus Ali Akbar, M.Kom')
        ->and($newRepo->pembimbing2)->toBe('Pembimbing Kedua, M.T')
        ->and((int) $newRepo->year)->toBe(2020);
});

test('sync period computes weighted semester IPK when KHS history is missing and feeder AKM IPK is stale', function () {
    $history = [
        ['code' => '20241', 'name' => '2024/2025 Ganjil', 'year' => '2024/2025', 'sem' => 'ganjil', 'sks' => 18, 'ips' => 3.89, 'ipk' => 3.89],
        ['code' => '20242', 'name' => '2024/2025 Genap', 'year' => '2024/2025', 'sem' => 'genap', 'sks' => 20, 'ips' => 3.90, 'ipk' => 3.89],
        ['code' => '20251', 'name' => '2025/2026 Ganjil', 'year' => '2025/2026', 'sem' => 'ganjil', 'sks' => 21, 'ips' => 3.81, 'ipk' => 3.86],
        ['code' => '20252', 'name' => '2025/2026 Genap', 'year' => '2025/2026', 'sem' => 'genap', 'sks' => 20, 'ips' => 4.00, 'ipk' => 3.89],
    ];

    $student = User::factory()->create([
        'role' => 'mahasiswa',
        'name' => 'Mahasiswa IPK Stale',
        'identifier' => 'D1A240555',
        'is_active' => true,
    ]);

    foreach ($history as $i => $h) {
        $p = AcademicPeriod::create([
            'code' => $h['code'],
            'name' => $h['name'],
            'academic_year' => $h['year'],
            'semester' => $h['sem'],
            'start_date' => now()->subMonths((4 - $i) * 6)->toDateString(),
            'end_date' => now()->subMonths((4 - $i) * 6 - 5)->toDateString(),
            'is_active' => false,
        ]);

        StudentAcademicSnapshot::create([
            'academic_period_id' => $p->id,
            'student_id' => $student->id,
            'nim' => 'D1A240555',
            'krs_submitted' => true,
            'krs_total_sks' => $h['sks'],
            'sks_semester' => $h['sks'],
            'ips' => $h['ips'],
            'ipk' => $h['ipk'],
            'khs_courses' => null,
        ]);
    }

    $activePeriod = AcademicPeriod::create([
        'code' => '20261',
        'name' => '2026/2027 Ganjil',
        'academic_year' => '2026/2027',
        'semester' => 'ganjil',
        'start_date' => '2026-09-01',
        'end_date' => '2027-01-31',
        'is_active' => true,
    ]);

    $setting = NeoFeederSetting::create([
        'ws_url' => 'http://feeder.unsub.ac.id:8100/ws/live2.php',
        'username' => '041010',
        'password' => 'rahasia-feeder-123',
        'is_enabled' => true,
    ]);

    Http::fake([
        'http://feeder.unsub.ac.id:8100/ws/live2.php' => function ($request) {
            $act = $request['act'] ?? '';

            if ($act === 'GetToken') {
                return Http::response(['error_code' => 0, 'data' => ['token' => 'tok-weighted']]);
            }

            if ($act === 'GetListPerkuliahanMahasiswa') {
                return Http::response([
                    'error_code' => 0,
                    'data' => [
                        [
                            'nim' => 'D1A240555',
                            'id_registrasi_mahasiswa' => 'reg-555',
                            'nama_status_mahasiswa' => 'Aktif',
                            'ips' => '4.00',
                            'ipk' => '3.04',
                            'sks_semester' => 22,
                            'sks_total' => 101,
                        ],
                    ],
                ]);
            }

            return Http::response(['error_code' => 0, 'data' => []]);
        },
    ]);

    app(\App\Services\NeoFeederService::class)->syncPeriod($setting, $activePeriod);

    $snap = StudentAcademicSnapshot::where('academic_period_id', $activePeriod->id)
        ->where('student_id', $student->id)
        ->firstOrFail();

    expect((float) $snap->ips)->toBe(4.00)
        ->and((float) $snap->ipk)->toBe(3.92)
        ->and((int) $snap->sks_total)->toBe(101);
});

test('syncStudentHistory ignores ungraded placeholder rows in transcript and rejects mathematically stale IPK', function () {
    $student = User::factory()->create([
        'role' => 'mahasiswa',
        'name' => 'Mahasiswa Transkrip Placeholder',
        'identifier' => 'D1A240888',
        'is_active' => true,
    ]);

    AcademicPeriod::create([
        'code' => '20261',
        'name' => '2026/2027 Ganjil',
        'academic_year' => '2026/2027',
        'semester' => 'ganjil',
        'start_date' => '2026-09-01',
        'end_date' => '2027-01-31',
        'is_active' => true,
    ]);

    $setting = NeoFeederSetting::create([
        'ws_url' => 'http://feeder.unsub.ac.id:8100/ws/live2.php',
        'username' => '041010',
        'password' => 'rahasia-feeder-123',
        'is_enabled' => true,
    ]);

    Http::fake([
        'http://feeder.unsub.ac.id:8100/ws/live2.php' => function ($request) {
            $act = $request['act'] ?? '';

            if ($act === 'GetToken') {
                return Http::response(['error_code' => 0, 'data' => ['token' => 'tok-placeholder']]);
            }

            if ($act === 'GetListPerkuliahanMahasiswa') {
                return Http::response([
                    'error_code' => 0,
                    'data' => [
                        ['nim' => 'D1A240888', 'id_registrasi_mahasiswa' => 'reg-888', 'id_semester' => '20241', 'nama_status_mahasiswa' => 'Aktif', 'ips' => '3.89', 'ipk' => '3.89', 'sks_semester' => 18, 'sks_total' => 18],
                        ['nim' => 'D1A240888', 'id_registrasi_mahasiswa' => 'reg-888', 'id_semester' => '20242', 'nama_status_mahasiswa' => 'Aktif', 'ips' => '4.00', 'ipk' => '3.95', 'sks_semester' => 20, 'sks_total' => 38],
                        ['nim' => 'D1A240888', 'id_registrasi_mahasiswa' => 'reg-888', 'id_semester' => '20251', 'nama_status_mahasiswa' => 'Aktif', 'ips' => '4.00', 'ipk' => '3.97', 'sks_semester' => 21, 'sks_total' => 59],
                        ['nim' => 'D1A240888', 'id_registrasi_mahasiswa' => 'reg-888', 'id_semester' => '20252', 'nama_status_mahasiswa' => 'Aktif', 'ips' => '4.00', 'ipk' => '3.98', 'sks_semester' => 20, 'sks_total' => 79],
                        ['nim' => 'D1A240888', 'id_registrasi_mahasiswa' => 'reg-888', 'id_semester' => '20261', 'nama_status_mahasiswa' => 'Aktif', 'ips' => '4.00', 'ipk' => '3.11', 'sks_semester' => 22, 'sks_total' => 101],
                    ],
                ]);
            }

            if ($act === 'GetTranskripMahasiswa') {
                return Http::response([
                    'error_code' => 0,
                    'data' => [
                        ['id_registrasi_mahasiswa' => 'reg-888', 'kode_mata_kuliah' => 'MK1', 'sks_mata_kuliah' => 18, 'nilai_huruf' => 'A-', 'nilai_indeks' => 3.89],
                        ['id_registrasi_mahasiswa' => 'reg-888', 'kode_mata_kuliah' => 'MK2', 'sks_mata_kuliah' => 61, 'nilai_huruf' => 'A', 'nilai_indeks' => 4.00],
                        // Placeholder ungraded active semester courses that previously caused 314.02/101 = 3.11
                        ['id_registrasi_mahasiswa' => 'reg-888', 'kode_mata_kuliah' => 'MK3', 'sks_mata_kuliah' => 11, 'nilai_huruf' => '-', 'nilai_indeks' => 0],
                        ['id_registrasi_mahasiswa' => 'reg-888', 'kode_mata_kuliah' => 'MK4', 'sks_mata_kuliah' => 11, 'nilai_huruf' => 'T', 'nilai_indeks' => 0],
                    ],
                ]);
            }

            return Http::response(['error_code' => 0, 'data' => []]);
        },
    ]);

    app(\App\Services\NeoFeederService::class)->syncStudentHistory($setting, $student);

    $activePeriod = AcademicPeriod::where('code', '20261')->firstOrFail();
    $snap = StudentAcademicSnapshot::where('academic_period_id', $activePeriod->id)
        ->where('student_id', $student->id)
        ->firstOrFail();

    expect((float) $snap->ips)->toBe(4.00)
        ->and((float) $snap->ipk)->toBe(3.97)
        ->and((int) $snap->sks_total)->toBe(79);

    // Sanity guard also rejects mathematically stale AKM IPK when period code uses a dash (2025-2 vs 20261)
    $dashPeriod = AcademicPeriod::where('code', '20252')->firstOrFail();
    $dashPeriod->update(['code' => '2025-2']);

    $resolved = \App\Services\NeoFeederService::resolveCumulativeIpk(
        ['ipk' => 3.11, 'sks_total' => 101],
        ['ipk' => 3.11, 'sks_total' => 101],
        ['ipk' => 3.98, 'sks_total' => 101, 'min_ips' => 3.89, 'semester_count' => 5],
        3.11,
        101,
        true
    );

    expect($resolved[0])->toBe(3.98);
});

test('recalculate local IPK fixes stale snapshot IPK without calling Neo Feeder and restricts access', function () {
    Http::preventStrayRequests();

    $kaprodi = User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);
    $dosen = User::factory()->create(['role' => 'dosen', 'is_active' => true]);

    $p1 = AcademicPeriod::create(['code' => '20241', 'name' => '2024/2025 Ganjil', 'academic_year' => '2024/2025', 'semester' => 'ganjil', 'start_date' => '2024-09-01', 'end_date' => '2025-01-31', 'is_active' => false]);
    $p2 = AcademicPeriod::create(['code' => '20242', 'name' => '2024/2025 Genap', 'academic_year' => '2024/2025', 'semester' => 'genap', 'start_date' => '2025-02-01', 'end_date' => '2025-07-31', 'is_active' => false]);
    $p3 = AcademicPeriod::create(['code' => '20251', 'name' => '2025/2026 Ganjil', 'academic_year' => '2025/2026', 'semester' => 'ganjil', 'start_date' => '2025-09-01', 'end_date' => '2026-01-31', 'is_active' => false]);
    $p4 = AcademicPeriod::create(['code' => '20252', 'name' => '2025/2026 Genap', 'academic_year' => '2025/2026', 'semester' => 'genap', 'start_date' => '2026-02-01', 'end_date' => '2026-07-31', 'is_active' => false]);
    $p5 = AcademicPeriod::create(['code' => '20261', 'name' => '2026/2027 Ganjil', 'academic_year' => '2026/2027', 'semester' => 'ganjil', 'start_date' => '2026-09-01', 'end_date' => '2027-01-31', 'is_active' => true]);

    // Student A: 3.04 -> 3.92
    $studentA = User::factory()->create(['role' => 'mahasiswa', 'identifier' => 'D1A240101', 'is_active' => true]);
    foreach ([
        [$p1, 18, 3.89, 3.89, 18],
        [$p2, 20, 3.90, 3.89, 38],
        [$p3, 21, 3.81, 3.86, 59],
        [$p4, 20, 4.00, 3.89, 79],
        [$p5, 22, 4.00, 3.04, 101],
    ] as [$p, $sks, $ips, $ipk, $tot]) {
        StudentAcademicSnapshot::create([
            'academic_period_id' => $p->id,
            'student_id' => $studentA->id,
            'nim' => 'D1A240101',
            'krs_submitted' => true,
            'krs_total_sks' => $sks,
            'sks_semester' => $sks,
            'sks_total' => $tot,
            'ips' => $ips,
            'ipk' => $ipk,
        ]);
    }

    // Student B: 3.11 -> 3.98
    $studentB = User::factory()->create(['role' => 'mahasiswa', 'identifier' => 'D1A240102', 'is_active' => true]);
    foreach ([
        [$p1, 18, 3.89, 3.89, 18],
        [$p2, 20, 4.00, 3.95, 38],
        [$p3, 21, 4.00, 3.97, 59],
        [$p4, 20, 4.00, 3.98, 79],
        [$p5, 22, 4.00, 3.11, 101],
    ] as [$p, $sks, $ips, $ipk, $tot]) {
        StudentAcademicSnapshot::create([
            'academic_period_id' => $p->id,
            'student_id' => $studentB->id,
            'nim' => 'D1A240102',
            'krs_submitted' => true,
            'krs_total_sks' => $sks,
            'sks_semester' => $sks,
            'sks_total' => $tot,
            'ips' => $ips,
            'ipk' => $ipk,
        ]);
    }

    // Mahasiswa & dosen cannot trigger recalculation
    $this->actingAs($studentA)->post(route('perwalian.neo-feeder.recalculate-ipk'))->assertForbidden();
    $this->actingAs($dosen)->post(route('perwalian.neo-feeder.recalculate-ipk'))->assertForbidden();

    // Kaprodi triggers 1-click recalculation without any HTTP calls
    $this->actingAs($kaprodi)
        ->post(route('perwalian.neo-feeder.recalculate-ipk'))
        ->assertRedirect(route('perwalian.neo-feeder.index'))
        ->assertSessionHas('success');

    $snapA = StudentAcademicSnapshot::where('academic_period_id', $p5->id)->where('student_id', $studentA->id)->firstOrFail();
    $snapB = StudentAcademicSnapshot::where('academic_period_id', $p5->id)->where('student_id', $studentB->id)->firstOrFail();

    expect((float) $snapA->ipk)->toBe(3.92)
        ->and((float) $snapB->ipk)->toBe(3.98);
});

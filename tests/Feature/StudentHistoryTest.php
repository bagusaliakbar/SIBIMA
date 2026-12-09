<?php

use App\Models\ActivityLog;
use App\Models\MentoringSession;
use App\Models\Thesis;
use App\Models\User;
use App\Services\DashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('mahasiswa without a thesis sees clean empty state on student history page', function () {
    $student = User::factory()->create([
        'role' => 'mahasiswa',
        'is_active' => true,
    ]);

    $response = $this->actingAs($student)->get(route('student.history'));

    $response->assertOk();
    $response->assertSee('Belum Ada Data Skripsi');
    $response->assertViewHas('thesis', null);
});

test('mahasiswa with thesis renders 3D Journey Helix stage and safely strips sensitive log properties', function () {
    $student = User::factory()->create([
        'role' => 'mahasiswa',
        'is_active' => true,
    ]);
    $pembimbing1 = User::factory()->create([
        'role' => 'dosen',
        'name' => 'Bagus Ali Akbar, S.SI., M.Kom',
        'is_active' => true,
    ]);

    $thesis = Thesis::create([
        'student_id' => $student->id,
        'title' => 'Sistem Informasi Monitoring Skripsi Berbasis Web',
        'status' => 'active',
        'pembimbing1_id' => $pembimbing1->id,
        'acc_up_p1' => true,
    ]);

    MentoringSession::create([
        'thesis_id' => $thesis->id,
        'dosen_id' => $pembimbing1->id,
        'scheduled_at' => now()->subDays(2),
        'topic' => 'Review Bab 1 dan Bab 2',
        'type' => 'offline',
        'status' => 'completed',
    ]);

    ActivityLog::create([
        'user_id' => $pembimbing1->id,
        'activity' => 'ACC Seminar Proposal oleh Pembimbing 1',
        'description' => 'Pembimbing 1 menyetujui pengajuan seminar proposal.',
        'module' => 'Thesis',
        'subject_type' => Thesis::class,
        'subject_id' => $thesis->id,
        'properties' => [
            'old' => 'Menunggu ACC',
            'new' => 'Siap Seminar UP',
            'password' => 'LEAKED_SECRET_PASSWORD',
            'api_token' => 'LEAKED_API_TOKEN',
            'tahap' => 'Seminar UP',
        ],
    ]);

    $expectedProgress = app(DashboardService::class)->calculateStudentProgress(
        $thesis,
        1,
        null,
        null,
        null,
        null,
        null,
        null,
        true
    );
    $expectedPercent = (int) round((float) $expectedProgress['percent']);

    $response = $this->actingAs($student)->get(route('student.history'));

    $response->assertOk();
    $response->assertSee('Sistem Informasi Monitoring Skripsi Berbasis Web');
    $response->assertSee('3D Journey Helix');
    $response->assertSee('journey-3d-canvas', false);
    $response->assertSee('Reset Sudut');
    $response->assertSee('Putar Tur');
    $response->assertSee('Pengajuan Judul');
    $response->assertSee('Pendaftaran Seminar');
    $response->assertSee('Revisi Seminar');
    $response->assertSee('Pendaftaran Sidang');
    $response->assertSee('Revisi Sidang');
    $response->assertSee('Yudisium &amp; SKL', false);
    $response->assertViewHas('progressPercent', $expectedPercent);
    $response->assertViewHas('stages', fn ($stages) => count($stages) === 6);
    $response->assertSee('ACC Seminar Proposal oleh Pembimbing 1');
    $response->assertDontSee('LEAKED_SECRET_PASSWORD');
    $response->assertDontSee('LEAKED_API_TOKEN');
});

test('non mahasiswa user is forbidden from student history page', function () {
    $dosen = User::factory()->create([
        'role' => 'dosen',
        'is_active' => true,
    ]);

    $this->actingAs($dosen)
        ->get(route('student.history'))
        ->assertForbidden();
});

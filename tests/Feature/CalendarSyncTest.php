<?php

use App\Models\AcademicAdvisor;
use App\Models\AcademicPeriod;
use App\Models\AdvisingSchedule;
use App\Models\AdvisingSession;
use App\Models\MbkmMentoringSession;
use App\Models\MbkmRegistration;
use App\Models\MbkmSeminar;
use App\Models\User;
use App\Models\Wave;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('calendar events sync across skripsi, perwalian, and mbkm with module filtering and role scoping', function () {
    $period = AcademicPeriod::create([
        'code' => '20261',
        'name' => '2026/2027 Ganjil',
        'academic_year' => '2026/2027',
        'semester' => 'ganjil',
        'start_date' => now()->startOfMonth()->toDateString(),
        'end_date' => now()->endOfMonth()->toDateString(),
        'is_active' => true,
    ]);

    $dosen = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $student = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true]);
    $otherStudent = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true]);

    AcademicAdvisor::create([
        'student_id' => $student->id,
        'advisor_id' => $dosen->id,
        'assigned_at' => now(),
    ]);

    // 1. Skripsi wave
    Wave::create([
        'name' => 'Gelombang 1',
        'start_date' => now()->startOfMonth()->addDays(2)->toDateString(),
        'end_date' => now()->startOfMonth()->addDays(4)->toDateString(),
        'is_active' => true,
    ]);

    // 2. Perwalian schedule & session
    AdvisingSchedule::create([
        'academic_period_id' => $period->id,
        'advisor_id' => $dosen->id,
        'schedule_date' => now()->startOfMonth()->addDays(5)->toDateString(),
        'start_time' => '09:00',
        'end_time' => '11:00',
        'class_type' => AdvisingSchedule::CLASS_REGULAR,
        'delivery_mode' => AdvisingSchedule::MODE_OFFLINE,
        'location_or_link' => 'Ruang PA 1',
    ]);

    AdvisingSession::create([
        'academic_period_id' => $period->id,
        'student_id' => $student->id,
        'advisor_id' => $dosen->id,
        'session_type' => AdvisingSession::TYPE_MANDATORY,
        'session_date' => now()->startOfMonth()->addDays(6)->toDateString(),
        'study_plan' => 'Rencana KRS',
        'status' => 'approved',
    ]);

    // 3. MBKM mentoring & seminar
    $reg = MbkmRegistration::create([
        'academic_period_id' => $period->id,
        'student_id' => $student->id,
        'supervisor_id' => $dosen->id,
        'program_type' => 'magang',
        'partner_name' => 'PT Mitra Kalendar',
        'activity_title' => 'Magang Fullstack',
        'start_date' => now()->startOfMonth()->toDateString(),
        'end_date' => now()->endOfMonth()->toDateString(),
        'status' => MbkmRegistration::STATUS_APPROVED,
    ]);

    MbkmMentoringSession::create([
        'mbkm_registration_id' => $reg->id,
        'student_id' => $student->id,
        'supervisor_id' => $dosen->id,
        'supervisor_slot' => 'pembimbing_1',
        'session_date' => now()->startOfMonth()->addDays(7)->toDateString(),
        'session_time' => '10:00',
        'topic' => 'Review Progres MBKM',
        'category' => 'progres_kegiatan',
        'delivery_mode' => 'daring',
        'status' => MbkmMentoringSession::STATUS_SCHEDULED,
    ]);

    MbkmSeminar::create([
        'mbkm_registration_id' => $reg->id,
        'student_id' => $student->id,
        'stage' => MbkmSeminar::STAGE_UTS,
        'seminar_date' => now()->startOfMonth()->addDays(8)->toDateString(),
        'start_time' => '13:00',
        'end_time' => '14:00',
        'delivery_mode' => 'luring',
        'room_or_link' => 'Lab 1',
        'status' => MbkmSeminar::STATUS_SCHEDULED,
    ]);

    $range = [
        'start' => now()->startOfMonth()->toDateString(),
        'end' => now()->endOfMonth()->toDateString(),
    ];

    // Student sees Skripsi + Perwalian + MBKM events
    $allIds = collect($this->actingAs($student)->getJson(route('calendar.events', $range))->assertOk()->json())->pluck('id');
    expect($allIds->contains(fn ($id) => str_starts_with($id, 'wave_')))->toBeTrue()
        ->and($allIds->contains(fn ($id) => str_starts_with($id, 'perwalian_schedule_')))->toBeTrue()
        ->and($allIds->contains(fn ($id) => str_starts_with($id, 'perwalian_session_')))->toBeTrue()
        ->and($allIds->contains(fn ($id) => str_starts_with($id, 'mbkm_mentoring_')))->toBeTrue()
        ->and($allIds->contains(fn ($id) => str_starts_with($id, 'mbkm_seminar_')))->toBeTrue();

    // Filter module=perwalian returns only perwalian events
    $perwalianOnly = collect($this->actingAs($student)->getJson(route('calendar.events', $range + ['module' => 'perwalian']))->assertOk()->json());
    expect($perwalianOnly->every(fn ($ev) => ($ev['extendedProps']['module'] ?? '') === 'perwalian'))->toBeTrue()
        ->and($perwalianOnly->count())->toBe(2);

    // Filter module=mbkm returns only mbkm events
    $mbkmOnly = collect($this->actingAs($student)->getJson(route('calendar.events', $range + ['module' => 'mbkm']))->assertOk()->json());
    expect($mbkmOnly->every(fn ($ev) => ($ev['extendedProps']['module'] ?? '') === 'mbkm'))->toBeTrue()
        ->and($mbkmOnly->count())->toBe(2);

    // Unassigned otherStudent cannot see student's Perwalian or MBKM events
    $otherIds = collect($this->actingAs($otherStudent)->getJson(route('calendar.events', $range))->assertOk()->json())->pluck('id');
    expect($otherIds->contains(fn ($id) => str_starts_with($id, 'perwalian_')))->toBeFalse()
        ->and($otherIds->contains(fn ($id) => str_starts_with($id, 'mbkm_')))->toBeFalse();
});

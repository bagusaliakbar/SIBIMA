<?php

use App\Exports\SafeExcelValueBinder;
use App\Http\Controllers\ImpersonationController;
use App\Models\AdvisorDecree;
use App\Models\Graduation;
use App\Models\LetterSetting;
use App\Models\SeminarSchedule;
use App\Models\SeminarScheduleDetail;
use App\Models\Thesis;
use App\Models\ThesisDefenseSchedule;
use App\Models\ThesisDefenseScheduleDetail;
use App\Models\User;
use App\Models\Wave;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

uses(RefreshDatabase::class);

test('dosen cannot access advisor decree create or store endpoints and cannot exhaust sk_pembimbing sequence', function () {
    $dosen = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $student = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true]);

    $thesis = Thesis::create([
        'student_id' => $student->id,
        'title' => 'Thesis Test',
        'status' => 'active',
        'pembimbing1_id' => $dosen->id,
    ]);

    LetterSetting::create([
        'type' => 'sk_pembimbing',
        'title' => 'SK Pembimbing',
        'format' => '[NUMBER]/D/FIK-US/[ROMAN_MONTH]/[YEAR]',
        'last_number' => 10,
    ]);

    $this->actingAs($dosen)->get(route('advisor-decrees.create'))->assertForbidden();

    $this->actingAs($dosen)->post(route('advisor-decrees.store'), [
        'title' => 'SK Palsu',
        'academic_year' => '2025/2026',
        'semester' => 'Genap',
        'decree_date' => '2026-06-01',
        'signatory_title' => 'Dekan',
        'signatory_name' => 'Dekan FIK',
        'selected_theses' => [$thesis->id],
    ])->assertForbidden();

    expect(LetterSetting::where('type', 'sk_pembimbing')->value('last_number'))->toBe(10);
});

test('dosen cannot delete staff-issued individual decrees or force stamp via query parameter', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $dosen = User::factory()->create(['role' => 'dosen', 'is_active' => true]);

    $staffDecree = AdvisorDecree::create([
        'decree_number' => '001/D/FIK-US/XII/2026',
        'title' => 'Surat Tugas Staff',
        'academic_year' => '2025/2026',
        'semester' => 'Ganjil',
        'target_type' => 'individual_dosen',
        'dosen_id' => $dosen->id,
        'decree_date' => now()->toDateString(),
        'signatory_title' => 'Dekan',
        'signatory_name' => 'Dekan FIK',
        'include_stamp' => false,
        'theses_data' => [],
        'total_students' => 1,
        'verification_token' => 'token-staff-decree-1',
        'created_by' => $admin->id,
    ]);

    // #14: Dosen cannot delete a decree issued by admin/kaprodi
    $this->actingAs($dosen)
        ->delete(route('advisor-decrees.destroy', $staffDecree))
        ->assertForbidden();

    expect(AdvisorDecree::find($staffDecree->id))->not->toBeNull();

    // #15: ?stamp=1 must not enable stamp for non-staff on an unstamped decree
    $capturedIncludeStamp = null;
    $mockPdf = Mockery::mock(\Barryvdh\DomPDF\PDF::class);
    $mockPdf->shouldReceive('setPaper')->andReturnSelf();
    $mockPdf->shouldReceive('stream')->andReturn(new Response('%PDF-fake', 200, ['Content-Type' => 'application/pdf']));

    Pdf::shouldReceive('loadView')
        ->once()
        ->withArgs(function ($view, $data) use (&$capturedIncludeStamp) {
            $capturedIncludeStamp = $data['includeStamp'] ?? null;

            return true;
        })
        ->andReturn($mockPdf);

    $this->actingAs($dosen)
        ->get(route('advisor-decrees.pdf', ['advisorDecree' => $staffDecree->id, 'stamp' => '1']))
        ->assertOk();

    expect($capturedIncludeStamp)->toBeFalse();

    // Dosen CAN still delete self-created individual draft
    $selfDraft = AdvisorDecree::create([
        'decree_number' => 'ST-001/D/FIK-US/XII/2026',
        'title' => 'Draft Dosen',
        'academic_year' => '2025/2026',
        'semester' => 'Ganjil',
        'target_type' => 'individual_dosen',
        'dosen_id' => $dosen->id,
        'decree_date' => now()->toDateString(),
        'signatory_title' => 'Dekan',
        'signatory_name' => 'Dekan FIK',
        'include_stamp' => true,
        'theses_data' => [],
        'total_students' => 1,
        'verification_token' => 'token-self-draft-1',
        'created_by' => $dosen->id,
    ]);

    $this->actingAs($dosen)
        ->delete(route('advisor-decrees.destroy', $selfDraft))
        ->assertRedirect(route('advisor-decrees.surat-tugas'));

    expect(AdvisorDecree::find($selfDraft->id))->toBeNull();
});

test('SafeExcelValueBinder neutralizes formula payloads and keeps numbers numeric', function () {
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $binder = new SafeExcelValueBinder();

    expect(config('excel.value_binder.default'))->toBe(SafeExcelValueBinder::class);

    foreach (['=CMD|calc', '+1+1', '-1+1', '@SUM(A1:A2)', "\t=1", "\r=1"] as $idx => $payload) {
        $coord = 'A' . ($idx + 1);
        $binder->bindValue($sheet->getCell($coord), $payload);
        expect($sheet->getCell($coord)->getDataType())->toBe(DataType::TYPE_STRING);
        expect(str_starts_with((string) $sheet->getCell($coord)->getValue(), "'"))->toBeTrue();
    }

    $binder->bindValue($sheet->getCell('B1'), 42);
    expect($sheet->getCell('B1')->getDataType())->toBe(DataType::TYPE_NUMERIC);
    expect($sheet->getCell('B1')->getValue())->toBe(42);
});

test('graduations skl download restricts dosen strictly to supervised students', function () {
    $student = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true, 'identifier' => '2110555222']);
    $p1 = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $unrelatedDosen = User::factory()->create(['role' => 'dosen', 'is_active' => true]);

    $thesis = Thesis::create([
        'student_id' => $student->id,
        'title' => 'Skripsi SKL',
        'status' => 'completed',
        'pembimbing1_id' => $p1->id,
    ]);

    $graduation = Graduation::create([
        'thesis_id' => $thesis->id,
        'student_id' => $student->id,
        'status' => 'approved',
        'skl_number' => 'SKL-001/2026',
        'graduation_date' => now()->toDateString(),
        'gpa' => 3.85,
        'predicate' => 'Cum Laude',
        'verification_token' => 'skl-token-123',
    ]);

    $this->actingAs($unrelatedDosen)
        ->get(route('graduations.download-skl', $graduation))
        ->assertForbidden();

    $mockPdf = Mockery::mock(\Barryvdh\DomPDF\PDF::class);
    $mockPdf->shouldReceive('setPaper')->andReturnSelf();
    $mockPdf->shouldReceive('stream')->andReturn(new Response('%PDF-skl', 200, ['Content-Type' => 'application/pdf']));
    Pdf::shouldReceive('loadView')->twice()->andReturn($mockPdf);

    $this->actingAs($p1)->get(route('graduations.download-skl', $graduation))->assertOk();
    $this->actingAs($student)->get(route('graduations.download-skl', $graduation))->assertOk();
});

test('batch berita acara and revisions export never writes zip archives into public storage', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $p1 = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $p2 = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $u1 = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $u2 = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $student = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true, 'identifier' => '2110555333']);

    $wave = Wave::create(['name' => 'Wave Zip', 'is_active' => true, 'start_date' => now()->subDay(), 'end_date' => now()->addDay()]);
    $thesis = Thesis::create(['student_id' => $student->id, 'title' => 'Zip Thesis', 'status' => 'active', 'pembimbing1_id' => $p1->id]);
    $schedule = ThesisDefenseSchedule::create([
        'title' => 'Sidang Zip',
        'date' => now()->toDateString(),
        'location' => 'R1',
        'wave_id' => $wave->id,
        'chairman_id' => $p1->id,
        'moderator_id' => $p2->id,
        'created_by' => $admin->id,
    ]);
    $detail = ThesisDefenseScheduleDetail::create([
        'thesis_defense_schedule_id' => $schedule->id,
        'thesis_id' => $thesis->id,
        'activity_name' => 'Sidang Skripsi',
        'start_time' => now()->setTime(9, 0),
        'end_time' => now()->setTime(10, 0),
        'examiner1_id' => $u1->id,
        'examiner2_id' => $u2->id,
        'order' => 1,
    ]);

    $publicZipsBefore = glob(storage_path('app/public/*.zip')) ?: [];

    if (!class_exists(\ZipArchive::class)) {
        $controllerSource = file_get_contents(app_path('Http/Controllers/MonitoringController.php'));
        expect($controllerSource)->not->toContain("storage_path('app/public/' . \$zipName)");
        expect($controllerSource)->toContain("storage_path('app/private/temp_exports')");
        expect($controllerSource)->toContain("=== 'seminar' ? 'seminar' : 'defense'");

        return;
    }

    $mockPdf = Mockery::mock(\Barryvdh\DomPDF\PDF::class);
    $mockPdf->shouldReceive('output')->andReturn('%PDF-mock-content');
    Pdf::shouldReceive('loadView')->twice()->andReturn($mockPdf);

    $res1 = $this->actingAs($admin)->get(route('monitoring.batch-export-berita-acara', [
        'ids' => $detail->id,
        'category' => '../../evil',
    ]));
    $res1->assertOk();

    $res2 = $this->actingAs($admin)->get(route('monitoring.batch-export-revisions', [
        'ids' => $detail->id,
        'category' => '../../evil',
    ]));
    $res2->assertOk();

    $publicZipsAfter = glob(storage_path('app/public/*.zip')) ?: [];
    expect($publicZipsAfter)->toBe($publicZipsBefore);
    expect(File::glob(storage_path('app/public/*evil*')))->toBeEmpty();
});

test('mahasiswa cannot export seminar or defense schedule pdf unless listed as participant', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $p1 = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $p2 = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $u1 = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $u2 = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $participant = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true]);
    $outsider = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true]);

    $wave = Wave::create(['name' => 'Wave Sched', 'is_active' => true, 'start_date' => now()->subDay(), 'end_date' => now()->addDay()]);
    $thesis = Thesis::create(['student_id' => $participant->id, 'title' => 'Sched Thesis', 'status' => 'active', 'pembimbing1_id' => $p1->id]);

    $semSchedule = SeminarSchedule::create([
        'title' => 'Sem Sched',
        'date' => now()->toDateString(),
        'location' => 'R1',
        'wave_id' => $wave->id,
        'chairman_id' => $p1->id,
        'moderator_id' => $p2->id,
        'created_by' => $admin->id,
    ]);
    SeminarScheduleDetail::create([
        'seminar_schedule_id' => $semSchedule->id,
        'thesis_id' => $thesis->id,
        'activity_name' => 'Seminar Proposal',
        'start_time' => now()->setTime(9, 0),
        'end_time' => now()->setTime(10, 0),
        'examiner1_id' => $u1->id,
        'examiner2_id' => $u2->id,
        'order' => 1,
    ]);

    $defSchedule = ThesisDefenseSchedule::create([
        'title' => 'Def Sched',
        'date' => now()->toDateString(),
        'location' => 'R2',
        'wave_id' => $wave->id,
        'chairman_id' => $p1->id,
        'moderator_id' => $p2->id,
        'created_by' => $admin->id,
    ]);
    ThesisDefenseScheduleDetail::create([
        'thesis_defense_schedule_id' => $defSchedule->id,
        'thesis_id' => $thesis->id,
        'activity_name' => 'Sidang Skripsi',
        'start_time' => now()->setTime(11, 0),
        'end_time' => now()->setTime(12, 0),
        'examiner1_id' => $u1->id,
        'examiner2_id' => $u2->id,
        'order' => 1,
    ]);

    $this->actingAs($outsider)->get(route('seminar-schedules.export-pdf', $semSchedule))->assertForbidden();
    $this->actingAs($outsider)->get(route('thesis-defense-schedules.export-pdf', $defSchedule))->assertForbidden();

    $mockPdf = Mockery::mock(\Barryvdh\DomPDF\PDF::class);
    $mockPdf->shouldReceive('setPaper')->andReturnSelf();
    $mockPdf->shouldReceive('download')->andReturn(new Response('%PDF-sched', 200, ['Content-Type' => 'application/pdf']));
    Pdf::shouldReceive('loadView')->twice()->andReturn($mockPdf);

    $this->actingAs($participant)->get(route('seminar-schedules.export-pdf', $semSchedule))->assertOk();
    $this->actingAs($participant)->get(route('thesis-defense-schedules.export-pdf', $defSchedule))->assertOk();
});

test('active impersonation session is terminated immediately if impersonator is deactivated or demoted', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $student = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true]);

    $this->actingAs($admin)
        ->post(route('users.impersonate', $student))
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($student);
    expect(session(ImpersonationController::SESSION_IMPERSONATOR_ID))->toBe($admin->id);

    // Deactivate principal impersonator while Login As session is active
    $admin->update(['is_active' => false]);

    $this->get(route('dashboard'))
        ->assertRedirect(route('login'));

    $this->assertGuest();

    // Also verify demotion terminates an active impersonation session
    $kaprodi = User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);
    $this->actingAs($kaprodi)
        ->post(route('users.impersonate', $student))
        ->assertRedirect(route('dashboard'));

    $kaprodi->update(['role' => 'dosen']);

    $this->get(route('dashboard'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

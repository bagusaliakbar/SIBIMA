<?php

use App\Models\Graduation;
use App\Models\MentoringSession;
use App\Models\SeminarApplication;
use App\Models\SeminarSchedule;
use App\Models\Setting;
use App\Models\Thesis;
use App\Models\ThesisDefenseApplication;
use App\Models\ThesisDefenseRevision;
use App\Models\ThesisDefenseSchedule;
use App\Models\ThesisDefenseScheduleDetail;
use App\Models\ThesisRepository;
use App\Models\User;
use App\Models\Wave;
use App\Services\ExaminerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('repository chapter pdf caching writes to private local disk and cleans up on destroy', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $student = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true]);
    $remoteUrl = 'https://93.184.216.34/test-doc-wave2b.pdf';
    $cacheRelPath = 'theses_cache/bab1/' . md5($remoteUrl) . '.pdf';

    Storage::disk('local')->delete($cacheRelPath);
    Storage::disk('public')->delete($cacheRelPath);

    $repo = ThesisRepository::create([
        'name' => 'Repo Student',
        'identifier' => '2110555401',
        'title' => 'Private Cache Thesis',
        'year' => 2026,
        'pembimbing1' => 'Dr. Pembimbing',
        'file_path' => $remoteUrl,
    ]);

    Http::fake([
        $remoteUrl => Http::response('%PDF-1.4 fake-pdf-body', 200, ['Content-Type' => 'application/pdf']),
    ]);

    try {
        $res = $this->actingAs($student)->get(route('repositories.bab1', $repo));
        $res->assertOk();
        expect($res->headers->get('Cache-Control'))->toContain('private');
        expect(Storage::disk('local')->exists($cacheRelPath))->toBeTrue();
        expect(Storage::disk('public')->exists($cacheRelPath))->toBeFalse();

        // Deleting repository cleans cached PDF from local storage
        $this->actingAs($admin)->delete(route('repositories.destroy', $repo))->assertRedirect();
        expect(Storage::disk('local')->exists($cacheRelPath))->toBeFalse();
    } finally {
        Storage::disk('local')->delete($cacheRelPath);
        Storage::disk('public')->delete($cacheRelPath);
    }
});

test('defense graduation requires complete passing grades >=60 and locks finalized grades and approved yudisium', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $p1 = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $p2 = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $u1 = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $u2 = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $student = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true]);

    $wave = Wave::create(['name' => 'Wave Grad', 'is_active' => true, 'start_date' => now()->subDay(), 'end_date' => now()->addDay()]);
    $thesis = Thesis::create([
        'student_id' => $student->id,
        'title' => 'Thesis Kelulusan',
        'status' => 'active',
        'pembimbing1_id' => $p1->id,
        'pembimbing2_id' => $p2->id,
    ]);

    $schedule = ThesisDefenseSchedule::create([
        'title' => 'Sidang Kelulusan',
        'date' => now()->subDay()->toDateString(),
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
        'start_time' => now()->subDay()->setTime(9, 0),
        'end_time' => now()->subDay()->setTime(10, 0),
        'examiner1_id' => $u1->id,
        'examiner2_id' => $u2->id,
        'order' => 1,
    ]);

    // Approved revisions with FAILING score (<60) must NOT complete thesis or grant Yudisium
    ThesisDefenseRevision::create([
        'thesis_defense_schedule_detail_id' => $detail->id,
        'examiner_id' => $p1->id,
        'score_presentation' => 45,
        'score_explanation' => 45,
        'score_writing' => 45,
        'status' => 'approved',
    ]);
    ThesisDefenseRevision::create([
        'thesis_defense_schedule_detail_id' => $detail->id,
        'examiner_id' => $u1->id,
        'score_presentation' => 50,
        'score_explanation' => 50,
        'score_writing' => 50,
        'status' => 'approved',
    ]);
    ThesisDefenseRevision::create([
        'thesis_defense_schedule_detail_id' => $detail->id,
        'examiner_id' => $u2->id,
        'score_presentation' => 50,
        'score_explanation' => 50,
        'score_writing' => 50,
        'status' => 'approved',
    ]);

    $service = app(ExaminerService::class);
    $service->checkGraduation($detail);

    expect($thesis->fresh()->status)->toBe('active');

    $this->actingAs($student)->post(route('student.graduation.store'), [
        'final_thesis_file' => 'https://drive.google.com/file/d/thesis123/view',
        'journal_article_file' => 'https://drive.google.com/file/d/journal123/view',
    ])->assertForbidden();

    // Update all scores to >= 60 via staff & finalize graduation
    ThesisDefenseRevision::where('thesis_defense_schedule_detail_id', $detail->id)->update([
        'score_presentation' => 85,
        'score_explanation' => 85,
        'score_writing' => 85,
    ]);

    $service->checkGraduation($detail->fresh());
    expect($thesis->fresh()->status)->toBe('completed');

    $graduation = Graduation::create([
        'thesis_id' => $thesis->id,
        'student_id' => $student->id,
        'status' => 'approved',
        'final_thesis_file' => 'https://drive.google.com/file/d/approved/view',
        'journal_article_file' => 'https://drive.google.com/file/d/journal-approved/view',
    ]);

    // #24: Non-staff examiner cannot mutate grades or unapprove revision post-graduation
    $this->actingAs($u1);
    expect(fn () => $service->storeGrading(ThesisDefenseRevision::class, $detail, [
        'score_presentation' => 10,
        'score_explanation' => 10,
        'score_writing' => 10,
    ], $u1))->toThrow(Exception::class);

    $revU1 = ThesisDefenseRevision::where('thesis_defense_schedule_detail_id', $detail->id)
        ->where('examiner_id', $u1->id)->first();
    expect(fn () => $service->unapproveRevision($revU1))->toThrow(Exception::class);

    // #25: Student cannot overwrite approved Yudisium clearance files
    $this->actingAs($student)->post(route('student.graduation.store'), [
        'final_thesis_file' => 'https://evil.example.com/tampered.pdf',
        'journal_article_file' => 'https://evil.example.com/tampered-j.pdf',
    ])->assertForbidden();

    expect($graduation->fresh()->final_thesis_file)->toBe('https://drive.google.com/file/d/approved/view');
});

test('students cannot delete approved mentoring sessions, alter completed logbooks, or mutate post-ACC thesis titles', function () {
    $student = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true]);
    $dosen = User::factory()->create(['role' => 'dosen', 'is_active' => true]);

    $thesis = Thesis::create([
        'student_id' => $student->id,
        'title' => 'Approved Original Title',
        'final_title' => 'Approved Original Title',
        'status' => 'active',
        'pembimbing1_id' => $dosen->id,
        'acc_up_p1' => true,
    ]);

    $approvedSession = MentoringSession::create([
        'thesis_id' => $thesis->id,
        'dosen_id' => $dosen->id,
        'scheduled_at' => now()->addDay(),
        'topic' => 'Sesi Approved',
        'type' => 'offline',
        'status' => 'approved',
    ]);

    $completedSession = MentoringSession::create([
        'thesis_id' => $thesis->id,
        'dosen_id' => $dosen->id,
        'scheduled_at' => now()->subDay(),
        'topic' => 'Sesi Completed',
        'type' => 'offline',
        'status' => 'completed',
    ]);

    // #26: Student cannot delete approved or upload/delete document on completed sessions
    expect($student->can('delete', $approvedSession))->toBeFalse();
    expect($student->can('uploadDocument', $completedSession))->toBeFalse();
    expect($student->can('deleteDocument', $completedSession))->toBeFalse();

    // #32: Student cannot mutate thesis title after advisor ACC
    expect($student->can('update', $thesis))->toBeFalse();
    $this->actingAs($student)->put(route('theses.update', $thesis), [
        'title' => 'Forged Diploma Title',
    ])->assertForbidden();

    expect($thesis->fresh()->title)->toBe('Approved Original Title');
});

test('schedule creation eligibility excludes pending and rejected applications', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $p1 = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $p2 = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $pendingStudent = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true]);
    $approvedStudent = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true]);

    $wave = Wave::create(['name' => 'Wave Sched Elig', 'is_active' => true, 'start_date' => now()->subDay(), 'end_date' => now()->addDay()]);

    $pendingThesis = Thesis::create([
        'student_id' => $pendingStudent->id,
        'title' => 'Pending Thesis',
        'status' => 'active',
        'pembimbing1_id' => $p1->id,
        'pembimbing2_id' => $p2->id,
        'acc_up_p1' => true,
        'acc_up_p2' => true,
    ]);
    SeminarApplication::create([
        'thesis_id' => $pendingThesis->id,
        'wave_id' => $wave->id,
        'status' => 'pending',
        'file_acc_pembimbing' => 'a', 'file_pembayaran' => 'b', 'file_kartu_bimbingan' => 'c', 'file_skripsi' => 'd', 'file_formulir' => 'e',
    ]);

    $approvedThesis = Thesis::create([
        'student_id' => $approvedStudent->id,
        'title' => 'Approved Thesis',
        'status' => 'active',
        'pembimbing1_id' => $p1->id,
        'pembimbing2_id' => $p2->id,
        'acc_up_p1' => true,
        'acc_up_p2' => true,
    ]);
    SeminarApplication::create([
        'thesis_id' => $approvedThesis->id,
        'wave_id' => $wave->id,
        'status' => 'approved',
        'file_acc_pembimbing' => 'a', 'file_pembayaran' => 'b', 'file_kartu_bimbingan' => 'c', 'file_skripsi' => 'd', 'file_formulir' => 'e',
    ]);

    $res = $this->actingAs($admin)->get(route('seminar-schedules.create', ['wave_id' => $wave->id]));
    $res->assertOk();
    $res->assertViewHas('theses', function ($theses) use ($pendingThesis, $approvedThesis) {
        return $theses->contains('id', $approvedThesis->id) && !$theses->contains('id', $pendingThesis->id);
    });
});

test('clear-cache blocks same-site and cross-origin referer triggers, bug report checks toggle, conflict check caps dosen_ids, and signature verify redacts raw image', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $student = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true]);

    // #27: Same-site and cross-origin Referer blocked on GET /clear-cache
    $this->actingAs($admin)
        ->withHeaders(['Sec-Fetch-Site' => 'same-site', 'Sec-Fetch-Mode' => 'no-cors'])
        ->get('/clear-cache')
        ->assertForbidden();

    $this->actingAs($admin)
        ->withHeaders(['Referer' => 'https://attacker.example.com/csrf.html'])
        ->get('/clear-cache')
        ->assertForbidden();

    // Direct admin navigation works
    $this->flushHeaders()
        ->actingAs($admin)
        ->withHeaders(['Sec-Fetch-Site' => 'same-origin', 'Sec-Fetch-Mode' => 'navigate'])
        ->get('/clear-cache')
        ->assertOk();

    // #29: BugReportController honors feature toggle for non-staff
    Setting::setBugReportEnabled(false);
    $this->actingAs($student)->post(route('bug-reports.store'), [
        'title' => 'Disabled feature test',
        'category' => 'ui_ux',
        'severity' => 'low',
        'description' => 'Should be forbidden',
    ])->assertForbidden();

    // #30: ScheduleConflictController caps dosen_ids to 20
    $dosen = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $this->actingAs($dosen)->postJson(route('check-dosen-availability'), [
        'dosen_ids' => array_fill(0, 25, $dosen->id),
        'date' => now()->toDateString(),
        'start_time' => '09:00',
        'end_time' => '10:00',
        'schedule_type' => 'seminar',
    ])->assertStatus(422)->assertJsonValidationErrors('dosen_ids');

    // #31: Public signature verification hides raw specimen and rejects deactivated accounts
    $secretBlob = 'data:image/png;base64,UNIQUE_SIGNATURE_SPECIMEN_XYZ';
    $dosen->update([
        'signature' => Crypt::encrypt($secretBlob),
        'signature_token' => 'verify-sig-token-wave2b',
    ]);

    $this->post(route('logout'));
    $verifyRes = $this->get(route('signature.verify', 'verify-sig-token-wave2b'));
    $verifyRes->assertOk();
    $verifyRes->assertSee('SIBIMA Digital Signature Verified');
    $verifyRes->assertDontSee('UNIQUE_SIGNATURE_SPECIMEN_XYZ', false);
    $verifyRes->assertDontSee('<img src="data:image', false);

    $dosen->update(['is_active' => false]);
    $deactivatedRes = $this->get(route('signature.verify', 'verify-sig-token-wave2b'));
    $deactivatedRes->assertOk();
    $deactivatedRes->assertDontSee('SIBIMA Digital Signature Verified');
});

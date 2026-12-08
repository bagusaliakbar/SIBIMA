<?php

use App\Models\ActivityLog;
use App\Models\MentoringSession;
use App\Models\SeminarApplication;
use App\Models\SeminarSchedule;
use App\Models\SeminarScheduleDetail;
use App\Models\Thesis;
use App\Models\ThesisDefenseApplication;
use App\Models\ThesisDefenseSchedule;
use App\Models\ThesisDefenseScheduleDetail;
use App\Models\User;
use App\Models\Wave;
use App\Services\BackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('database backup routes are restricted strictly to admin and exclude ephemeral table rows', function () {
    $kaprodi = User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    DB::table('sessions')->insert([
        'id' => 'secret-session-row-should-not-dump',
        'user_id' => $admin->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'TestAgent',
        'payload' => base64_encode('top-secret-session-payload'),
        'last_activity' => now()->timestamp,
    ]);

    $this->actingAs($kaprodi)->get(route('admin.backups.index'))->assertForbidden();
    $this->actingAs($kaprodi)->post(route('admin.backups.create'), ['custom_name' => 'kaprodi_dump'])->assertForbidden();
    $this->actingAs($kaprodi)->get(route('admin.backups.download', 'anything.sql'))->assertForbidden();

    $customName = 'wave1b_test_' . uniqid();
    $this->actingAs($admin)
        ->post(route('admin.backups.create'), ['custom_name' => $customName])
        ->assertRedirect(route('admin.backups.index'));

    $service = app(BackupService::class);
    $created = collect($service->getBackupsList())->first(fn ($b) => str_contains($b['filename'], $customName));
    expect($created)->not->toBeNull();

    try {
        $sql = file_get_contents($created['path']);
        expect($sql)->toContain('CREATE TABLE');
        expect($sql)->not->toContain('secret-session-row-should-not-dump');
        expect($sql)->toContain('dilewati demi keamanan');
    } finally {
        if ($created && file_exists($created['path'])) {
            @unlink($created['path']);
        }
    }
});

test('download controller removes unscoped fallback and blocks backup or arbitrary private paths', function () {
    $disk = Storage::disk(config('filesystems.default'));
    $disk->put('backups/secret_backup_test.sql', 'SELECT 1;');
    $disk->put('internal/unmapped_secret.txt', 'confidential');

    $kaprodi = User::factory()->create(['role' => 'kaprodi', 'is_active' => true]);
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $student = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true, 'identifier' => '2110555111']);
    $dosen = User::factory()->create(['role' => 'dosen', 'is_active' => true]);

    try {
        $this->actingAs($kaprodi)
            ->get(route('download.private', ['path' => 'backups/secret_backup_test.sql']))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('download.private', ['path' => 'backups/secret_backup_test.sql']))
            ->assertForbidden();

        $this->actingAs($kaprodi)
            ->get(route('download.private', ['path' => 'internal/unmapped_secret.txt']))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('download.private', ['path' => 'internal/unmapped_secret.txt']))
            ->assertForbidden();

        // Legitimate mapped private file download still succeeds
        $thesis = Thesis::create([
            'student_id' => $student->id,
            'title' => 'Skripsi Test',
            'status' => 'active',
            'pembimbing1_id' => $dosen->id,
        ]);
        $sessionPath = 'session-documents/valid_doc_' . uniqid() . '.pdf';
        $disk->put($sessionPath, '%PDF-1.4 valid');

        MentoringSession::create([
            'thesis_id' => $thesis->id,
            'dosen_id' => $dosen->id,
            'scheduled_at' => now()->addDay(),
            'topic' => 'Bab 1',
            'type' => 'offline',
            'status' => 'approved',
            'document_path' => $sessionPath,
            'document_original_name' => 'bab1.pdf',
        ]);

        $this->actingAs($student)
            ->get(route('download.private', ['path' => $sessionPath]))
            ->assertOk();
    } finally {
        $disk->delete('backups/secret_backup_test.sql');
        $disk->delete('internal/unmapped_secret.txt');
        if (isset($sessionPath)) {
            $disk->delete($sessionPath);
        }
    }
});

test('co-supervisor P2 cannot update, grade status, add students, or delete P1 mentoring session', function () {
    $student = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true]);
    $otherStudent = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true]);
    $p1 = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $p2 = User::factory()->create(['role' => 'dosen', 'is_active' => true]);

    $thesis = Thesis::create([
        'student_id' => $student->id,
        'title' => 'Thesis Utama',
        'status' => 'active',
        'pembimbing1_id' => $p1->id,
        'pembimbing2_id' => $p2->id,
    ]);

    $otherThesis = Thesis::create([
        'student_id' => $otherStudent->id,
        'title' => 'Thesis Lain P2',
        'status' => 'active',
        'pembimbing1_id' => $p2->id,
    ]);

    $session = MentoringSession::create([
        'thesis_id' => $thesis->id,
        'dosen_id' => $p1->id,
        'scheduled_at' => now()->addDays(2),
        'scheduled_end_at' => now()->addDays(2)->addHour(),
        'topic' => 'Bimbingan P1',
        'type' => 'offline',
        'status' => 'approved',
    ]);

    // P2 can view via policy, but must get 403 on all mutating actions
    expect($p2->can('view', $session))->toBeTrue();
    expect($p2->can('update', $session))->toBeFalse();
    expect($p2->can('updateStatus', $session))->toBeFalse();
    expect($p2->can('delete', $session))->toBeFalse();

    $this->actingAs($p2)->put(route('mentoring-sessions.update', $session), [
        'scheduled_at' => now()->addDays(3)->format('Y-m-d H:i'),
        'scheduled_end_at' => now()->addDays(3)->addHour()->format('Y-m-d H:i'),
        'topic' => 'Dibajak P2',
        'type' => 'online',
    ])->assertForbidden();

    $this->actingAs($p2)->patch(route('mentoring-sessions.status', $session), [
        'status' => 'completed',
        'feedback' => 'Palsu',
    ])->assertForbidden();

    $this->actingAs($p2)->post(route('mentoring-sessions.add-students', $session), [
        'thesis_ids' => [$otherThesis->id],
    ])->assertForbidden();

    $this->actingAs($p2)->delete(route('mentoring-sessions.destroy', $session), [
        'reason' => 'Hapus paksa',
    ])->assertForbidden();

    expect($session->fresh())->not->toBeNull();
    expect($session->fresh()->topic)->toBe('Bimbingan P1');

    // Owner P1 still holds full mutation permissions
    expect($p1->can('update', $session))->toBeTrue();
    expect($p1->can('updateStatus', $session))->toBeTrue();
    expect($p1->can('delete', $session))->toBeTrue();
});

test('student deleting rejected or pending application cannot cascade-delete published schedule details', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $p1 = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $p2 = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $u1 = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $u2 = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $student = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true]);

    $thesis = Thesis::create([
        'student_id' => $student->id,
        'title' => 'Thesis Terjadwal',
        'status' => 'active',
        'pembimbing1_id' => $p1->id,
        'pembimbing2_id' => $p2->id,
    ]);

    $wave = Wave::create([
        'name' => 'Wave 1',
        'is_active' => true,
        'start_date' => now()->subDay(),
        'end_date' => now()->addDays(5),
    ]);

    // Scheduled seminar exists
    $semAppRejected = SeminarApplication::create([
        'thesis_id' => $thesis->id,
        'wave_id' => $wave->id,
        'status' => 'rejected',
        'file_acc_pembimbing' => 'https://drive.google.com/file/d/acc1/view',
        'file_pembayaran' => 'https://drive.google.com/file/d/pay1/view',
        'file_kartu_bimbingan' => 'https://drive.google.com/file/d/card1/view',
        'file_skripsi' => 'https://drive.google.com/file/d/draft1/view',
        'file_formulir' => 'https://drive.google.com/file/d/form1/view',
    ]);
    $semSchedule = SeminarSchedule::create([
        'title' => 'Jadwal Seminar',
        'date' => now()->addDays(3)->toDateString(),
        'location' => 'R1',
        'wave_id' => $wave->id,
        'chairman_id' => $p1->id,
        'moderator_id' => $p2->id,
        'created_by' => $admin->id,
    ]);
    $semDetail = SeminarScheduleDetail::create([
        'seminar_schedule_id' => $semSchedule->id,
        'thesis_id' => $thesis->id,
        'activity_name' => 'Seminar Proposal',
        'start_time' => now()->addDays(3)->setTime(9, 0),
        'end_time' => now()->addDays(3)->setTime(9, 45),
        'examiner1_id' => $u1->id,
        'examiner2_id' => $u2->id,
        'order' => 1,
    ]);

    $this->actingAs($student)
        ->delete(route('seminar-applications.destroy', $semAppRejected))
        ->assertRedirect()
        ->assertSessionHas('error');

    expect(SeminarScheduleDetail::find($semDetail->id))->not->toBeNull();
    expect(SeminarApplication::find($semAppRejected->id))->not->toBeNull();

    // Same guard for defense applications
    $defAppRejected = ThesisDefenseApplication::create([
        'thesis_id' => $thesis->id,
        'wave_id' => $wave->id,
        'status' => 'rejected',
        'file_formulir' => 'def/form.pdf',
        'file_transkrip' => 'def/transkrip.pdf',
        'file_acc_pembimbing' => 'def/acc.pdf',
        'file_logbook' => 'def/logbook.pdf',
        'file_pembayaran' => 'def/pay.pdf',
        'file_skripsi' => 'def/skripsi.pdf',
        'file_ktm' => 'def/ktm.pdf',
        'file_pkkmb_univ' => 'def/pkkmb_u.pdf',
        'file_pkkmb_fak' => 'def/pkkmb_f.pdf',
        'file_makrab' => 'def/makrab.pdf',
        'file_cisco' => 'def/cisco.pdf',
        'file_workshop' => 'def/workshop.pdf',
        'file_organisasi' => 'def/org.pdf',
        'file_toefl' => 'def/toefl.pdf',
        'file_kewirausahaan' => 'def/kwu.pdf',
        'file_tahsin' => 'def/tahsin.pdf',
        'file_komputer' => 'def/komp.pdf',
        'file_perpus_pinjam' => 'def/pinjam.pdf',
        'file_perpus_sumbang' => 'def/sumbang.pdf',
        'file_ijazah' => 'def/ijazah.pdf',
    ]);
    $defSchedule = ThesisDefenseSchedule::create([
        'title' => 'Jadwal Sidang',
        'date' => now()->addDays(5)->toDateString(),
        'location' => 'R2',
        'wave_id' => $wave->id,
        'chairman_id' => $p1->id,
        'moderator_id' => $p2->id,
        'created_by' => $admin->id,
    ]);
    $defDetail = ThesisDefenseScheduleDetail::create([
        'thesis_defense_schedule_id' => $defSchedule->id,
        'thesis_id' => $thesis->id,
        'activity_name' => 'Sidang Skripsi',
        'start_time' => now()->addDays(5)->setTime(10, 0),
        'end_time' => now()->addDays(5)->setTime(11, 0),
        'examiner1_id' => $u1->id,
        'examiner2_id' => $u2->id,
        'order' => 1,
    ]);

    $this->actingAs($student)
        ->delete(route('thesis-defense-applications.destroy', $defAppRejected))
        ->assertRedirect()
        ->assertSessionHas('error');

    expect(ThesisDefenseScheduleDetail::find($defDetail->id))->not->toBeNull();
    expect(ThesisDefenseApplication::find($defAppRejected->id))->not->toBeNull();

    // Clean student with NO schedule or approved app CAN still cancel pending app and creates audit log
    $cleanStudent = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true]);
    $cleanThesis = Thesis::create([
        'student_id' => $cleanStudent->id,
        'title' => 'Thesis Pending',
        'status' => 'active',
        'pembimbing1_id' => $p1->id,
    ]);
    $pendingApp = SeminarApplication::create([
        'thesis_id' => $cleanThesis->id,
        'wave_id' => $wave->id,
        'status' => 'pending',
        'file_acc_pembimbing' => 'https://drive.google.com/file/d/acc2/view',
        'file_pembayaran' => 'https://drive.google.com/file/d/pay2/view',
        'file_kartu_bimbingan' => 'https://drive.google.com/file/d/card2/view',
        'file_skripsi' => 'https://drive.google.com/file/d/draft2/view',
        'file_formulir' => 'https://drive.google.com/file/d/form2/view',
    ]);

    $this->actingAs($cleanStudent)
        ->delete(route('seminar-applications.destroy', $pendingApp))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(SeminarApplication::find($pendingApp->id))->toBeNull();
    expect(ActivityLog::where('user_id', $cleanStudent->id)->where('activity', 'like', 'Pembatalan%Mandiri')->exists())->toBeTrue();
});

test('self-service account deletion blocks staff and students with institutional records while logging allowed deletions', function () {
    foreach (['admin', 'kaprodi', 'dosen'] as $role) {
        $staff = User::factory()->create(['role' => $role, 'is_active' => true]);

        $this->actingAs($staff)
            ->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrorsIn('userDeletion', 'password');

        expect($staff->fresh())->not->toBeNull();
    }

    // Student with a thesis record is also blocked
    $studentWithThesis = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true]);
    Thesis::create([
        'student_id' => $studentWithThesis->id,
        'title' => 'Institutional Thesis',
        'status' => 'active',
    ]);

    $this->actingAs($studentWithThesis)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHasErrorsIn('userDeletion', 'password');

    expect($studentWithThesis->fresh())->not->toBeNull();

    // Fresh student without institutional records can still self-delete and is audited under actor ID
    $freshStudent = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true]);
    $freshId = $freshStudent->id;

    $this->actingAs($freshStudent)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertRedirect('/');

    $this->assertGuest();
    expect(User::find($freshId))->toBeNull();
    expect(
        ActivityLog::where('subject_id', $freshId)
            ->where('activity', 'Hapus Akun Mandiri')
            ->exists()
    )->toBeTrue();
});

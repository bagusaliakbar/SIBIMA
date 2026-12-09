<?php

use App\Models\MentoringSession;
use App\Models\SeminarRevision;
use App\Models\SeminarSchedule;
use App\Models\SeminarScheduleDetail;
use App\Models\Thesis;
use App\Models\User;
use App\Models\Wave;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;

uses(RefreshDatabase::class);

test('unsigned GET confirmAttendance does not mutate attendance while signed GET works', function () {
    $student = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true]);
    $dosen = User::factory()->create(['role' => 'dosen', 'is_active' => true]);

    $thesis = Thesis::create([
        'student_id' => $student->id,
        'title' => 'Confirm Attendance Thesis',
        'status' => 'active',
        'pembimbing1_id' => $dosen->id,
    ]);

    $session = MentoringSession::create([
        'thesis_id' => $thesis->id,
        'dosen_id' => $dosen->id,
        'scheduled_at' => now()->addDay(),
        'topic' => 'Bimbingan',
        'type' => 'offline',
        'status' => 'approved',
        'student_attendance_status' => 'pending',
    ]);

    // Unsigned GET with status=permission must NOT mutate attendance state
    $this->actingAs($student)
        ->get(route('mentoring-sessions.confirm-attendance', [
            'session' => $session->id,
            'status' => 'permission',
            'reason' => 'CSRF forged',
        ]))
        ->assertRedirect();

    expect($session->fresh()->student_attendance_status)->toBe('pending');

    // Valid signed GET URL still succeeds
    $signedUrl = URL::signedRoute('mentoring-sessions.confirm-attendance', [
        'session' => $session->id,
        'status' => 'attending',
    ]);

    $this->actingAs($student)->get($signedUrl)->assertRedirect();
    expect($session->fresh()->student_attendance_status)->toBe('attending');
});

test('inactive user login omits password oracle and login throttle shares bucket across aliases', function () {
    $inactive = User::factory()->create([
        'username' => 'inactive.user',
        'identifier' => '2110555888',
        'email' => 'inactive.user@unsub.ac.id',
        'password' => Hash::make('SecretPass123!'),
        'is_active' => false,
    ]);

    // Wrong password for an inactive user gives the exact same inactive message (no password oracle)
    $wrongRes = $this->from(route('login'))->post(route('login'), [
        'username' => 'inactive.user',
        'password' => 'WrongPassword!',
    ]);
    $wrongRes->assertSessionHasErrors('username');
    $wrongMsg = session('errors')->first('username');

    // Clear throttle before alias test
    RateLimiter::clear('user:' . $inactive->id . '|127.0.0.1');
    RateLimiter::clear('login_account|user:' . $inactive->id);

    $rightRes = $this->from(route('login'))->post(route('login'), [
        'username' => 'inactive.user',
        'password' => 'SecretPass123!',
    ]);
    $rightRes->assertSessionHasErrors('username');
    $rightMsg = session('errors')->first('username');

    expect($wrongMsg)->toBe($rightMsg)->toContain('belum aktif');

    // #35: Throttle across username, identifier, and email shares the same user:{id} bucket
    RateLimiter::clear('user:' . $inactive->id . '|127.0.0.1');
    RateLimiter::clear('login_account|user:' . $inactive->id);

    $active = User::factory()->create([
        'username' => 'active.alias',
        'identifier' => '2110555889',
        'email' => 'active.alias@unsub.ac.id',
        'password' => Hash::make('RealPass123!'),
        'is_active' => true,
    ]);

    // Hit 3 times via username + 2 times via identifier = 5 attempts total on shared IP bucket
    foreach (['active.alias', 'active.alias', 'active.alias', '2110555889', '2110555889'] as $alias) {
        $this->post(route('login'), [
            'username' => $alias,
            'password' => 'WrongPass!',
        ]);
    }

    // 6th attempt using email alias MUST be rate-limited immediately
    $lockedRes = $this->post(route('login'), [
        'username' => 'active.alias@unsub.ac.id',
        'password' => 'WrongPass!',
    ]);
    $lockedRes->assertSessionHasErrors('username');
    expect(session('errors')->first('username'))->toContain('Terlalu banyak percobaan masuk');
});

test('419 token mismatch does not open-redirect to external referer host', function () {
    $handler = app(\Illuminate\Contracts\Debug\ExceptionHandler::class);

    // Guest POST /reset-password with malicious Referer
    $guestRequest = \Illuminate\Http\Request::create('/reset-password', 'POST', [], [], [], [
        'HTTP_REFERER' => 'https://evil.example.com/phish',
        'HTTP_HOST' => 'sibima.test',
    ]);
    app('url')->setRequest($guestRequest);
    $guestResponse = $handler->render($guestRequest, new \Illuminate\Session\TokenMismatchException('CSRF mismatch'));
    $guestLocation = (string) $guestResponse->headers->get('Location', '');
    expect($guestLocation)->not->toContain('evil.example.com');
    expect($guestLocation)->toContain('/login');

    // Authenticated POST with malicious Referer must fall back to dashboard
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $this->actingAs($admin);
    $authRequest = \Illuminate\Http\Request::create('/profile', 'PATCH', [], [], [], [
        'HTTP_REFERER' => 'https://evil.example.com/phish',
        'HTTP_HOST' => 'sibima.test',
    ]);
    $authRequest->setUserResolver(fn () => $admin);
    app('url')->setRequest($authRequest);
    $authResponse = $handler->render($authRequest, new \Illuminate\Session\TokenMismatchException('CSRF mismatch'));
    $authLocation = (string) $authResponse->headers->get('Location', '');
    expect($authLocation)->not->toContain('evil.example.com');
    expect($authLocation)->toContain('/dashboard');
});

test('birthday wishes index blocks cross-user enumeration for non-birthday and inactive targets', function () {
    $viewer = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true]);
    $notBirthday = User::factory()->create([
        'role' => 'dosen',
        'is_active' => true,
        'birth_date' => now()->subDay()->subYears(30),
    ]);
    $birthdayToday = User::factory()->create([
        'role' => 'dosen',
        'is_active' => true,
        'birth_date' => now()->subYears(30),
    ]);

    $this->actingAs($viewer)
        ->getJson(route('birthday-wishes.index', $notBirthday))
        ->assertForbidden();

    $this->actingAs($viewer)
        ->getJson(route('birthday-wishes.index', $birthdayToday))
        ->assertOk()
        ->assertJson(['success' => true]);
});

test('students cannot reopen final approved revisions via reply endpoint or submit applications to closed waves', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $p1 = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $p2 = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $u1 = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $u2 = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
    $student = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true]);

    $closedWave = Wave::create([
        'name' => 'Expired Wave',
        'is_active' => true,
        'start_date' => now()->subDays(20),
        'end_date' => now()->subDays(2),
    ]);

    $thesis = Thesis::create([
        'student_id' => $student->id,
        'title' => 'Locked Revision Thesis',
        'status' => 'active',
        'pembimbing1_id' => $p1->id,
        'pembimbing2_id' => $p2->id,
        'acc_up_p1' => true,
        'acc_up_p2' => true,
    ]);

    // #40: Submitting seminar application when only active wave has closed end_date must be rejected
    $this->actingAs($student)->post(route('seminar-applications.store'), [
        'birth_place' => 'Subang',
        'birth_date' => '2003-01-01',
        'study_program' => 'Sistem Informasi / S1',
        'semester_number' => 8,
        'academic_year' => 'Ganjil 2026/2027',
        'address' => 'Jl Test',
        'postal_code' => '41211',
        'home_phone' => '0260111222',
        'email' => $student->email,
        'phone_number' => '08123456789',
        'statement_agreed' => '1',
        'file_pembayaran' => 'https://drive.google.com/file/d/p/view',
        'file_acc_pembimbing' => 'https://drive.google.com/file/d/a/view',
        'file_kartu_bimbingan' => 'https://drive.google.com/file/d/k/view',
        'file_skripsi' => 'https://drive.google.com/file/d/s/view',
    ])->assertRedirect()->assertSessionHas('error');

    // #39: Approved SeminarRevision cannot be reopened back to resubmitted
    $schedule = SeminarSchedule::create([
        'title' => 'Seminar',
        'date' => now()->subDay()->toDateString(),
        'location' => 'R1',
        'wave_id' => $closedWave->id,
        'chairman_id' => $p1->id,
        'moderator_id' => $p2->id,
        'created_by' => $admin->id,
    ]);
    $detail = SeminarScheduleDetail::create([
        'seminar_schedule_id' => $schedule->id,
        'thesis_id' => $thesis->id,
        'activity_name' => 'Seminar Proposal',
        'start_time' => now()->subDay()->setTime(9, 0),
        'end_time' => now()->subDay()->setTime(10, 0),
        'examiner1_id' => $u1->id,
        'examiner2_id' => $u2->id,
        'order' => 1,
    ]);
    $revision = SeminarRevision::create([
        'seminar_schedule_detail_id' => $detail->id,
        'examiner_id' => $u1->id,
        'status' => 'approved',
    ]);

    $this->actingAs($student)
        ->post(route('student-seminar-revisions.store-reply', $revision), [
            'student_notes' => 'Reopen please',
        ])
        ->assertRedirect()
        ->assertSessionHas('error');

    expect($revision->fresh()->status)->toBe('approved');
});

test('student draft persistence uses sessionStorage and htaccess blocks AGENTS.md', function () {
    $seminarBlade = file_get_contents(resource_path('views/seminars/student_index.blade.php'));
    $defenseBlade = file_get_contents(resource_path('views/thesis_defenses/student_index.blade.php'));
    $htaccess = file_get_contents(base_path('.htaccess'));

    expect($seminarBlade)->not->toContain('localStorage.setItem');
    expect($seminarBlade)->toContain('sessionStorage.setItem');
    expect($defenseBlade)->not->toContain('localStorage.setItem');
    expect($defenseBlade)->toContain('sessionStorage.setItem');

    expect($htaccess)->toContain('AGENTS\.md');
});

test('patched alpine views do not use addslashes and student application index aligns with Wave::active()', function () {
    $patchedViews = [
        resource_path('views/repositories/partials/filter-bar.blade.php'),
        resource_path('views/repositories/partials/journal-scripts.blade.php'),
        resource_path('views/repositories/partials/bookmark-list.blade.php'),
        resource_path('views/monitoring/index.blade.php'),
        resource_path('views/monitoring/weekly.blade.php'),
        resource_path('views/components/birthday-board.blade.php'),
        resource_path('views/dashboard/partials/banners.blade.php'),
        resource_path('views/mentoring/create.blade.php'),
    ];

    foreach ($patchedViews as $path) {
        expect(file_get_contents($path))->not->toContain('addslashes(');
    }

    $student = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true]);
    $dosen = User::factory()->create(['role' => 'dosen', 'is_active' => true]);

    // Reflected search payload on /repositories must be safely JSON-encoded in Alpine x-data
    $repoRes = $this->actingAs($student)->get(route('repositories.index', ['search' => "';alert(1)//"]));
    $repoRes->assertOk();
    $repoRes->assertDontSee("q: '';alert(1)//", false);

    // Expired wave (is_active=true, end_date in the past) must show $activeWave === null on student index views
    Wave::create([
        'name' => 'Expired Wave UI Check',
        'is_active' => true,
        'start_date' => now()->subDays(15),
        'end_date' => now()->subDays(2),
    ]);

    Thesis::create([
        'student_id' => $student->id,
        'title' => 'Active Wave UI Check',
        'status' => 'active',
        'pembimbing1_id' => $dosen->id,
        'acc_up_p1' => true,
        'acc_up_p2' => true,
        'acc_sidang_p1' => true,
        'acc_sidang_p2' => true,
    ]);

    $this->actingAs($student)
        ->get(route('seminar-applications.index'))
        ->assertOk()
        ->assertViewHas('activeWave', null);

    $this->actingAs($student)
        ->get(route('thesis-defense-applications.index'))
        ->assertOk()
        ->assertViewHas('activeWave', null);
});

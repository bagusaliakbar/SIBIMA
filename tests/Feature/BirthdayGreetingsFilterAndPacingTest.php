<?php

namespace Tests\Feature;

use App\Models\AlumniProfile;
use App\Models\Setting;
use App\Models\Thesis;
use App\Models\User;
use App\Notifications\BirthdayNotification;
use Database\Seeders\WaTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class BirthdayGreetingsFilterAndPacingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        (new WaTemplateSeeder())->run();
        Setting::setBirthdayStudentScope('all_active');
        Setting::setBirthdayAlumniEnabled(true);
    }

    public function test_portal_birthday_strip_only_shows_active_students_and_lecturers(): void
    {
        $today = now()->subYears(21)->toDateString();

        $activeStudent = User::factory()->create([
            'name' => 'Budi Aktif',
            'role' => 'mahasiswa',
            'is_active' => true,
            'pddikti_status' => 'Aktif',
            'birth_date' => $today,
            'phone_number' => '081234567801',
        ]);

        $activeLecturer = User::factory()->create([
            'name' => 'Dr. Sari Dosen',
            'role' => 'dosen',
            'is_active' => true,
            'birth_date' => $today,
            'phone_number' => '081234567802',
        ]);

        $alumni = User::factory()->create([
            'name' => 'Gilang Lulusan',
            'identifier' => 'D1A210001',
            'role' => 'mahasiswa',
            'is_active' => false,
            'pddikti_status' => 'Lulus',
            'birth_date' => $today,
            'phone_number' => '081234567803',
        ]);
        AlumniProfile::create([
            'user_id' => $alumni->id,
            'name' => $alumni->name,
            'nim' => $alumni->identifier,
            'graduation_year' => 2025,
        ]);

        $withdrawn = User::factory()->create([
            'name' => 'Rina Mengundurkan',
            'role' => 'mahasiswa',
            'is_active' => true,
            'pddikti_status' => 'Mengundurkan Diri',
            'birth_date' => $today,
            'phone_number' => '081234567804',
        ]);

        $droppedOut = User::factory()->create([
            'name' => 'Doni DO',
            'role' => 'mahasiswa',
            'is_active' => true,
            'pddikti_status' => 'DO',
            'birth_date' => $today,
            'phone_number' => '081234567805',
        ]);

        $thesisDone = User::factory()->create([
            'name' => 'Tono Skripsi Selesai',
            'role' => 'mahasiswa',
            'is_active' => true,
            'pddikti_status' => 'Aktif',
            'birth_date' => $today,
            'phone_number' => '081234567806',
        ]);
        Thesis::create([
            'student_id' => $thesisDone->id,
            'title' => 'Skripsi Selesai',
            'status' => 'completed',
        ]);

        $response = $this->actingAs($activeLecturer)->get(route('portal.index'));
        $response->assertOk();
        $response->assertSee($activeStudent->name);
        $response->assertSee($activeLecturer->name);
        $response->assertDontSee($alumni->name);
        $response->assertDontSee($withdrawn->name);
        $response->assertDontSee($droppedOut->name);
        $response->assertDontSee($thesisDone->name);
    }

    public function test_send_birthday_greetings_distinguishes_alumni_skips_withdrawn_and_staggers_fonnte_schedule(): void
    {
        Notification::fake();
        $today = now()->subYears(22)->toDateString();

        // 3 active students + 1 lecturer + 2 alumni = 6 celebrants (tests cooling-off jump on 6th)
        $activeStudents = [];
        for ($i = 1; $i <= 3; $i++) {
            $activeStudents[] = User::factory()->create([
                'name' => "Mhs Aktif {$i}",
                'role' => 'mahasiswa',
                'is_active' => true,
                'pddikti_status' => 'Aktif',
                'birth_date' => $today,
                'phone_number' => "08120000000{$i}",
            ]);
        }

        $lecturer = User::factory()->create([
            'name' => 'Dosen Aktif',
            'role' => 'dosen',
            'is_active' => true,
            'birth_date' => $today,
            'phone_number' => '081200000010',
        ]);

        $alumni1 = User::factory()->create([
            'name' => 'Alumni Lulus 1',
            'role' => 'mahasiswa',
            'is_active' => false,
            'pddikti_status' => 'Lulus',
            'birth_date' => $today,
            'phone_number' => '081200000021',
        ]);
        $alumni2 = User::factory()->create([
            'name' => 'Alumni Lulus 2',
            'identifier' => 'D1A210002',
            'role' => 'mahasiswa',
            'is_active' => true,
            'pddikti_status' => 'Aktif',
            'birth_date' => $today,
            'phone_number' => '081200000022',
        ]);
        AlumniProfile::create([
            'user_id' => $alumni2->id,
            'name' => $alumni2->name,
            'nim' => $alumni2->identifier,
            'graduation_year' => 2025,
        ]);

        $withdrawn = User::factory()->create([
            'name' => 'Mhs Keluar',
            'role' => 'mahasiswa',
            'is_active' => false,
            'pddikti_status' => 'Mengundurkan Diri',
            'birth_date' => $today,
            'phone_number' => '081200000099',
        ]);

        $pendingResign = User::factory()->create([
            'name' => 'Mhs Mengajukan Pengunduran',
            'role' => 'mahasiswa',
            'is_active' => true,
            'pddikti_status' => 'Mengajukan Pengunduran Diri',
            'birth_date' => $today,
            'phone_number' => '081200000098',
        ]);

        $this->assertSame('rose', $pendingResign->pddikti_status_badge['type']);

        $this->artisan('app:send-birthday-greetings')->assertSuccessful();

        Notification::assertNotSentTo($withdrawn, BirthdayNotification::class);
        Notification::assertNotSentTo($pendingResign, BirthdayNotification::class);

        $timestamps = [];
        foreach ($activeStudents as $s) {
            Notification::assertSentTo($s, BirthdayNotification::class, function (BirthdayNotification $n) use ($s, &$timestamps) {
                $timestamps[] = $n->fonnteScheduleTimestamp();
                return $n->recipientType === 'student' && str_contains($n->toFonnte($s), 'kelancaran');
            });
        }

        Notification::assertSentTo($lecturer, BirthdayNotification::class, function (BirthdayNotification $n) use (&$timestamps) {
            $timestamps[] = $n->fonnteScheduleTimestamp();
            return $n->recipientType === 'lecturer';
        });

        foreach ([$alumni1, $alumni2] as $a) {
            Notification::assertSentTo($a, BirthdayNotification::class, function (BirthdayNotification $n) use ($a, &$timestamps) {
                $timestamps[] = $n->fonnteScheduleTimestamp();
                return $n->recipientType === 'alumni' && str_contains($n->toFonnte($a), 'Ikatan Alumni');
            });
        }

        sort($timestamps);
        $this->assertCount(6, $timestamps);
        for ($i = 1; $i < count($timestamps); $i++) {
            $diff = $timestamps[$i] - $timestamps[$i - 1];
            $this->assertGreaterThanOrEqual(180, $diff, 'Every birthday WA must be spaced at least 3 minutes apart.');
        }
        // 6th message includes cooling-off pause (>= 1080 seconds after 5th)
        $this->assertGreaterThanOrEqual(1080, $timestamps[5] - $timestamps[4]);
    }

    public function test_alumni_birthday_wa_can_be_disabled(): void
    {
        Notification::fake();
        Setting::setBirthdayAlumniEnabled(false);

        $alumni = User::factory()->create([
            'name' => 'Alumni Disabled',
            'role' => 'mahasiswa',
            'is_active' => false,
            'pddikti_status' => 'Lulus',
            'birth_date' => now()->subYears(24)->toDateString(),
            'phone_number' => '081299999999',
        ]);

        $this->artisan('app:send-birthday-greetings')->assertSuccessful();

        Notification::assertNotSentTo($alumni, BirthdayNotification::class);
    }

    public function test_mengajukan_pengunduran_diri_is_excluded_from_birthday_scopes_and_portal(): void
    {
        $today = now()->subYears(21)->toDateString();

        $activeStudent = User::factory()->create([
            'name' => 'Budi Aktif Pengunduran Test',
            'role' => 'mahasiswa',
            'is_active' => true,
            'pddikti_status' => 'Aktif',
            'birth_date' => $today,
            'phone_number' => '081234567811',
        ]);

        $pendingResign = User::factory()->create([
            'name' => 'Sinta Pengunduran',
            'role' => 'mahasiswa',
            'is_active' => true,
            'pddikti_status' => 'Mengajukan Pengunduran Diri',
            'birth_date' => $today,
            'phone_number' => '081234567812',
        ]);

        $activeLecturer = User::factory()->create([
            'role' => 'dosen',
            'is_active' => true,
        ]);

        $this->assertTrue(User::activeBirthdayCelebrants()->pluck('id')->contains($activeStudent->id));
        $this->assertFalse(User::activeBirthdayCelebrants()->pluck('id')->contains($pendingResign->id));
        $this->assertFalse(User::graduatedAlumniBirthdayCelebrants()->pluck('id')->contains($pendingResign->id));
        $this->assertSame('rose', $pendingResign->pddikti_status_badge['type']);

        $response = $this->actingAs($activeLecturer)->get(route('portal.index'));
        $response->assertOk();
        $response->assertSee($activeStudent->name);
        $response->assertDontSee($pendingResign->name);
    }

    public function test_withdrawn_pddikti_student_is_blocked_from_whatsapp_and_deactivated_by_migration(): void
    {
        $activeStudent = User::factory()->create([
            'role' => 'mahasiswa',
            'is_active' => true,
            'pddikti_status' => 'Aktif',
            'phone_number' => '081234567821',
        ]);

        $pendingResign = User::factory()->create([
            'role' => 'mahasiswa',
            'is_active' => true,
            'pddikti_status' => 'Mengajukan Pengunduran Diri',
            'phone_number' => '081234567822',
        ]);

        $droppedOut = User::factory()->create([
            'role' => 'mahasiswa',
            'is_active' => true,
            'pddikti_status' => 'DO',
            'phone_number' => '081234567823',
        ]);

        $alumni = User::factory()->create([
            'role' => 'mahasiswa',
            'is_active' => false,
            'pddikti_status' => 'Lulus',
            'phone_number' => '081234567824',
        ]);

        $this->assertTrue($pendingResign->isWithdrawnPddiktiStatus());
        $this->assertTrue($droppedOut->isWithdrawnPddiktiStatus());
        $this->assertFalse($activeStudent->isWithdrawnPddiktiStatus());
        $this->assertFalse($alumni->isWithdrawnPddiktiStatus());

        $this->assertNull($pendingResign->routeNotificationForFonnte(new BirthdayNotification('student')));
        $this->assertNull($droppedOut->routeNotificationForFonnte(new BirthdayNotification('student')));
        $this->assertNotNull($activeStudent->routeNotificationForFonnte(new BirthdayNotification('student')));
        $this->assertNotNull($alumni->routeNotificationForFonnte(new BirthdayNotification('alumni')));

        $migration = require database_path('migrations/2027_01_02_095000_deactivate_withdrawn_pddikti_students.php');
        $migration->up();

        $this->assertFalse((bool) $pendingResign->fresh()->is_active);
        $this->assertFalse((bool) $droppedOut->fresh()->is_active);
        $this->assertTrue((bool) $activeStudent->fresh()->is_active);
        $this->assertFalse((bool) $alumni->fresh()->is_active);
    }
}

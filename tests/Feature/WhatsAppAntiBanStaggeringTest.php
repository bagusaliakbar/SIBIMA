<?php

namespace Tests\Feature;

use App\Models\AcademicPeriod;
use App\Models\MbkmRegistration;
use App\Models\Setting;
use App\Models\User;
use App\Services\WhatsAppService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsAppAntiBanStaggeringTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.whatsapp.token', 'test-fonnte-token');
        config()->set('services.whatsapp.base_url', 'https://api.fonnte.com/send');

        Setting::setWhatsAppEnabled(true);
        Setting::resetWhatsAppCircuit();
        Cache::forget('wa_next_dispatch_timestamp');
        Cache::forget('wa_dispatch_batch_counter');
        Cache::forget('wa_hourly_sent_count_' . now()->format('YmdH'));
        Cache::forget('wa_daily_sent_count_' . now()->format('Ymd'));
    }

    public function test_bulk_whatsapp_messages_use_staggered_fonnte_schedule_timestamps(): void
    {
        Http::fake([
            'https://api.fonnte.com/send' => Http::response(['status' => true], 200),
        ]);

        $wa = new WhatsAppService();
        $now = now()->timestamp;

        $this->assertTrue($wa->sendMessage('081234567890', 'Pesan 1', null, true));
        $this->assertTrue($wa->sendMessage('081234567891', 'Pesan 2', null, true));
        $this->assertTrue($wa->sendMessage('081234567892', 'Pesan 3', null, true));

        $recorded = Http::recorded();
        $this->assertCount(3, $recorded);

        $schedules = [];
        foreach ($recorded as [$request]) {
            $data = $request->data();
            $this->assertArrayHasKey('schedule', $data);
            $this->assertIsInt($data['schedule']);
            $this->assertSame('2-5', $data['delay']);
            $schedules[] = $data['schedule'];
        }

        $this->assertGreaterThanOrEqual($now + 70, $schedules[0]);
        $gap1 = $schedules[1] - $schedules[0];
        $gap2 = $schedules[2] - $schedules[1];

        $this->assertGreaterThanOrEqual(75, $gap1);
        $this->assertLessThanOrEqual(150, $gap1);
        $this->assertGreaterThanOrEqual(75, $gap2);
        $this->assertLessThanOrEqual(150, $gap2);
    }

    public function test_bulk_whatsapp_adds_cooling_off_pause_every_10_messages(): void
    {
        Http::fake([
            'https://api.fonnte.com/send' => Http::response(['status' => true], 200),
        ]);

        $wa = new WhatsAppService();

        for ($i = 1; $i <= 10; $i++) {
            $this->assertTrue($wa->sendMessage('0812000000' . str_pad((string) $i, 2, '0', STR_PAD_LEFT), "Pesan {$i}", null, true));
        }

        $recorded = Http::recorded();
        $this->assertCount(10, $recorded);

        $schedule9 = $recorded[8][0]->data()['schedule'];
        $schedule10 = $recorded[9][0]->data()['schedule'];
        $pauseGap = $schedule10 - $schedule9;

        // 75-150s base interval + 300-480s cooling-off pause = 375-630s
        $this->assertGreaterThanOrEqual(375, $pauseGap);
        $this->assertLessThanOrEqual(630, $pauseGap);
    }

    public function test_whatsapp_enforces_hourly_hard_cap(): void
    {
        config()->set('services.whatsapp.max_hourly', 2);

        Http::fake([
            'https://api.fonnte.com/send' => Http::response(['status' => true], 200),
        ]);

        $wa = new WhatsAppService();

        $this->assertTrue($wa->sendMessage('081200000001', 'Pesan 1'));
        $this->assertTrue($wa->sendMessage('081200000002', 'Pesan 2'));
        $this->assertFalse($wa->sendMessage('081200000003', 'Pesan 3 melebihi batas'));
        Http::assertSentCount(2);
    }

    public function test_fonnte_http_200_with_status_false_trips_circuit_breaker(): void
    {
        Http::fake([
            'https://api.fonnte.com/send' => Http::response([
                'status' => false,
                'reason' => 'device disconnected',
            ], 200),
        ]);

        $wa = new WhatsAppService();
        $result = $wa->sendMessage('081234567890', 'Tes pesan', null, true);

        $this->assertFalse($result);
        $this->assertTrue(Setting::isWhatsAppCircuitTripped());
    }

    public function test_mbkm_overdue_logbook_reminder_staggers_and_enforces_cooldown_and_batch_limit(): void
    {
        Http::fake([
            'https://api.fonnte.com/send' => Http::response(['status' => true], 200),
        ]);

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
        $this->actingAs($kaprodi)->get(route('wa-templates.index', ['category' => 'MBKM']))->assertOk();

        $registrations = [];
        for ($i = 1; $i <= 3; $i++) {
            $student = User::factory()->create([
                'role' => 'mahasiswa',
                'is_active' => true,
                'phone_number' => '0812999900' . $i,
            ]);

            $registrations[] = MbkmRegistration::create([
                'academic_period_id' => $period->id,
                'student_id' => $student->id,
                'program_type' => 'magang',
                'partner_name' => 'PT Mitra ' . $i,
                'activity_title' => 'Magang ' . $i,
                'start_date' => now()->subDays(20)->toDateString(),
                'end_date' => now()->addDays(60)->toDateString(),
                'status' => MbkmRegistration::STATUS_APPROVED,
            ]);
        }

        // Batch limit = 2 -> only 2 of 3 students sent on first click, with staggered schedules
        $this->actingAs($kaprodi)
            ->post('/mbkm/remind-overdue-logbooks', ['days' => 7, 'limit' => 2])
            ->assertRedirect(route('mbkm.students.index'))
            ->assertSessionHas('success');

        $recordedFirst = Http::recorded();
        $this->assertCount(2, $recordedFirst);
        $s1 = $recordedFirst[0][0]->data()['schedule'];
        $s2 = $recordedFirst[1][0]->data()['schedule'];
        $this->assertGreaterThanOrEqual(30, $s2 - $s1);

        // Second click immediately -> 2 skipped by 3-day cooldown, only the 3rd student receives reminder
        $this->actingAs($kaprodi)
            ->post('/mbkm/remind-overdue-logbooks', ['days' => 7, 'limit' => 2])
            ->assertRedirect(route('mbkm.students.index'))
            ->assertSessionHas('success');

        $recordedTotal = Http::recorded();
        $this->assertCount(3, $recordedTotal);

        // Third click -> all 3 skipped by 3-day cooldown (0 additional HTTP requests)
        $this->actingAs($kaprodi)
            ->post('/mbkm/remind-overdue-logbooks', ['days' => 7, 'limit' => 2])
            ->assertRedirect(route('mbkm.students.index'))
            ->assertSessionHas('success');

        $this->assertCount(3, Http::recorded());
    }

    public function test_portal_displays_whatsapp_maintenance_alert_when_disabled_or_circuit_tripped(): void
    {
        $user = User::factory()->create(['role' => 'mahasiswa', 'is_active' => true]);

        // 1. WA enabled & healthy -> no maintenance alert
        Setting::setWhatsAppEnabled(true);
        Setting::resetWhatsAppCircuit();

        $this->actingAs($user)
            ->get('/portal')
            ->assertOk()
            ->assertDontSee('Layanan Notifikasi WhatsApp Sedang Maintenance');

        // 2. WA globally disabled -> maintenance alert shown
        Setting::setWhatsAppEnabled(false);

        $this->actingAs($user)
            ->get('/portal')
            ->assertOk()
            ->assertSee('Layanan Notifikasi WhatsApp Sedang Maintenance')
            ->assertSee('Seluruh notifikasi WhatsApp SIBIMA sedang dimatikan sementara');

        // 3. WA enabled but circuit breaker tripped -> maintenance alert shown
        Setting::setWhatsAppEnabled(true);
        Cache::put('wa_circuit_breaker_tripped', true, now()->addMinutes(30));

        $this->actingAs($user)
            ->get('/portal')
            ->assertOk()
            ->assertSee('Layanan Notifikasi WhatsApp Sedang Maintenance');
    }
}

<?php

namespace Tests\Feature;

use App\Models\MentoringSession;
use App\Models\Thesis;
use App\Models\User;
use App\Notifications\MentoringReminderNotification;
use App\Notifications\MentoringRequested;
use App\Notifications\SupervisorAssigned;
use App\Notifications\ThesisAccepted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationNullSafetyTest extends TestCase
{
    use RefreshDatabase;

    public function test_mentoring_requested_notification_resolves_student_via_thesis_without_null_error(): void
    {
        $student = User::factory()->create(['name' => 'Rina Mahasiswa', 'role' => 'mahasiswa', 'is_active' => true]);
        $dosen = User::factory()->create(['name' => 'Dr. Andi Dosen', 'role' => 'dosen', 'is_active' => true]);

        $thesis = Thesis::create([
            'student_id' => $student->id,
            'pembimbing1_id' => $dosen->id,
            'title' => 'Sistem Informasi Akademik',
            'status' => 'active',
        ]);

        $session = MentoringSession::create([
            'thesis_id' => $thesis->id,
            'dosen_id' => $dosen->id,
            'scheduled_at' => now()->addDay(),
            'topic' => 'Review BAB II',
            'type' => 'offline',
            'status' => 'pending',
        ]);

        $notification = new MentoringRequested($session);
        $payload = $notification->toArray($dosen);

        $this->assertSame($session->id, $payload['mentoring_id']);
        $this->assertStringContainsString('Rina Mahasiswa', $payload['message']);
        $this->assertStringContainsString('Review BAB II', $payload['message']);
        $this->assertSame('Pengajuan Bimbingan Baru', $payload['title']);

        $waMessage = $notification->toFonnte($dosen);
        $this->assertIsString($waMessage);
    }

    public function test_thesis_accepted_and_supervisor_assigned_handle_missing_relations_safely(): void
    {
        $student = User::factory()->create(['name' => 'Budi Mahasiswa', 'role' => 'mahasiswa', 'is_active' => true]);
        $dosen1 = User::factory()->create(['name' => 'Dr. Siti Pembimbing', 'role' => 'dosen', 'is_active' => true]);

        // Thesis without pembimbing2_id
        $thesis = Thesis::create([
            'student_id' => $student->id,
            'pembimbing1_id' => $dosen1->id,
            'pembimbing2_id' => null,
            'title' => 'Pengembangan Aplikasi SIBIMA',
            'status' => 'active',
        ]);

        $accepted = new ThesisAccepted($thesis);
        $acceptedArray = $accepted->toArray($student);
        $this->assertStringContainsString('Dr. Siti Pembimbing', $acceptedArray['message']);
        $this->assertStringNotContainsString('&', $acceptedArray['message']);

        $assigned = new SupervisorAssigned($thesis, 'Pembimbing 1');
        $assignedArray = $assigned->toArray($dosen1);
        $this->assertStringContainsString('Budi Mahasiswa', $assignedArray['message']);

        $session = MentoringSession::create([
            'thesis_id' => $thesis->id,
            'dosen_id' => $dosen1->id,
            'scheduled_at' => now()->addDay(),
            'topic' => 'Bimbingan BAB III',
            'type' => 'online',
            'status' => 'approved',
        ]);

        $reminder = new MentoringReminderNotification($session, 'student');
        $this->assertIsString($reminder->toFonnte($student));
    }
}

<?php

namespace App\Services;

use App\Models\MbkmMentoringSession;
use App\Models\MbkmRegistration;
use App\Models\MbkmSeminar;
use App\Models\User;
use App\Models\WaTemplate;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Pengirim notifikasi WhatsApp khusus Modul MBKM / PDPS.
 * Semua template dapat diedit/dinonaktifkan dari menu Template WA (kategori "MBKM").
 */
class MbkmWhatsAppNotifier
{
    public function __construct(protected WhatsAppService $wa)
    {
    }

    public function send(?User $user, string $code, array $data, bool $isBulk = false): bool
    {
        if (! $user || empty($user->phone_number)) {
            return false;
        }

        try {
            $message = WaTemplate::parse($code, $data);
            if ($message === '') {
                return false;
            }

            return (bool) $this->wa->sendMessage($user->phone_number, $message, null, $isBulk);
        } catch (\Throwable $e) {
            Log::warning("MBKM WA [{$code}] gagal: " . $e->getMessage());

            return false;
        }
    }

    protected function programLabel(MbkmRegistration $reg): string
    {
        return collect(config('modules.mbkm_programs', []))
            ->firstWhere('code', $reg->program_type)['name'] ?? (string) $reg->program_type;
    }

    /** Status pendaftaran berubah (Disetujui / Revisi / Ditolak / Selesai). */
    public function registrationStatus(MbkmRegistration $reg): void
    {
        $reg->loadMissing(['student', 'supervisor', 'supervisor2']);

        $code = match ($reg->status) {
            MbkmRegistration::STATUS_APPROVED => 'mbkm_registration_approved',
            MbkmRegistration::STATUS_REVISION => 'mbkm_registration_revision',
            MbkmRegistration::STATUS_REJECTED => 'mbkm_registration_rejected',
            default => null,
        };
        if (! $code) {
            return;
        }

        $this->send($reg->student, $code, [
            'nama_mahasiswa' => $reg->student?->name,
            'program_mbkm' => $this->programLabel($reg),
            'judul_kegiatan' => $reg->activity_title,
            'mitra' => $reg->partner_name,
            'pembimbing_1' => $reg->supervisor?->name ?? '-',
            'pembimbing_2' => $reg->supervisor2?->name ?? '-',
            'catatan' => $reg->review_notes ?: '-',
            'link_mbkm' => route('mbkm.registrations.show', $reg),
        ]);
    }

    /** Pemberitahuan penetapan sebagai Pembimbing 1/2 kepada dosen/mitra. */
    public function supervisorAssigned(MbkmRegistration $reg, ?int $oldSup1 = null, ?int $oldSup2 = null): void
    {
        $reg->loadMissing(['student', 'supervisor', 'supervisor2']);

        $targets = [];
        if ($reg->supervisor_id && (int) $reg->supervisor_id !== (int) $oldSup1) {
            $targets[] = [$reg->supervisor, 'Pembimbing 1'];
        }
        if ($reg->supervisor2_id && (int) $reg->supervisor2_id !== (int) $oldSup2) {
            $targets[] = [$reg->supervisor2, 'Pembimbing 2'];
        }

        foreach ($targets as [$sup, $slot]) {
            $this->send($sup, 'mbkm_supervisor_assigned', [
                'nama_dosen' => $sup?->name,
                'peran' => $slot,
                'nama_mahasiswa' => $reg->student?->name,
                'nim' => $reg->student?->identifier,
                'program_mbkm' => $this->programLabel($reg),
                'judul_kegiatan' => $reg->activity_title,
                'mitra' => $reg->partner_name,
                'link_mbkm' => route('mbkm.registrations.show', $reg),
            ]);
        }
    }

    protected function sessionData(MbkmMentoringSession $s): array
    {
        return [
            'nama_mahasiswa' => $s->student?->name,
            'nama_pembimbing' => $s->supervisor?->name ?? '-',
            'tanggal' => $s->session_date?->translatedFormat('l, d F Y'),
            'waktu' => $s->session_time ?: '-',
            'topik' => $s->topic,
            'metode' => MbkmMentoringSession::DELIVERY_MODES[$s->delivery_mode] ?? $s->delivery_mode,
            'lokasi' => $s->location_or_link ?: '-',
            'link_bimbingan' => route('mbkm.mentoring.index'),
        ];
    }

    public function mentoringScheduled(MbkmMentoringSession $s): void
    {
        $s->loadMissing(['student', 'supervisor']);
        $this->send($s->student, 'mbkm_mentoring_scheduled', $this->sessionData($s));
    }

    public function mentoringReminder(MbkmMentoringSession $s): void
    {
        $s->loadMissing(['student', 'supervisor']);
        $data = $this->sessionData($s);
        $this->send($s->student, 'mbkm_mentoring_reminder', $data + ['penerima' => $s->student?->name]);
        $this->send($s->supervisor, 'mbkm_mentoring_reminder', $data + ['penerima' => $s->supervisor?->name]);
    }

    protected function seminarRecipients(MbkmSeminar $sem): array
    {
        $sem->loadMissing(['student', 'examiner', 'registration.supervisor', 'registration.supervisor2']);

        return collect([
            $sem->student,
            $sem->registration?->supervisor,
            $sem->registration?->supervisor2,
            $sem->examiner,
        ])->filter()->unique('id')->values()->all();
    }

    protected function seminarData(MbkmSeminar $sem): array
    {
        $time = trim(($sem->start_time ?: '') . ($sem->end_time ? ' - ' . $sem->end_time : ''));

        return [
            'tahap_seminar' => $sem->stage_label,
            'nama_mahasiswa' => $sem->student?->name,
            'nim' => $sem->student?->identifier,
            'tanggal' => $sem->seminar_date?->translatedFormat('l, d F Y'),
            'waktu' => $time !== '' ? $time . ' WIB' : '-',
            'metode' => MbkmSeminar::DELIVERY_MODES[$sem->delivery_mode] ?? $sem->delivery_mode,
            'lokasi' => $sem->room_or_link ?: '-',
            'penguji' => $sem->examiner?->name ?? '-',
            'link_seminar' => route('mbkm.seminars.index', ['stage' => $sem->stage]),
        ];
    }

    public function seminarScheduled(MbkmSeminar $sem): void
    {
        $data = $this->seminarData($sem);
        foreach ($this->seminarRecipients($sem) as $u) {
            $this->send($u, 'mbkm_seminar_scheduled', $data + ['penerima' => $u->name]);
        }
    }

    public function seminarReminder(MbkmSeminar $sem): void
    {
        $data = $this->seminarData($sem);
        foreach ($this->seminarRecipients($sem) as $u) {
            $this->send($u, 'mbkm_seminar_reminder', $data + ['penerima' => $u->name]);
        }
    }

    public function isLogbookRecentlyReminded(MbkmRegistration $reg): bool
    {
        return Cache::has("mbkm_logbook_reminded_{$reg->id}");
    }

    public function logbookOverdue(MbkmRegistration $reg, ?string $lastDate, int $days, bool $isBulk = true): bool
    {
        if ($this->isLogbookRecentlyReminded($reg)) {
            return false;
        }

        $reg->loadMissing('student');

        $sent = $this->send($reg->student, 'mbkm_logbook_overdue', [
            'nama_mahasiswa' => $reg->student?->name,
            'judul_kegiatan' => $reg->activity_title,
            'mitra' => $reg->partner_name,
            'logbook_terakhir' => $lastDate ?: 'Belum pernah mengisi',
            'jumlah_hari' => $days,
            'link_mbkm' => route('mbkm.registrations.show', $reg),
        ], $isBulk);

        if ($sent) {
            Cache::put("mbkm_logbook_reminded_{$reg->id}", now()->toDateTimeString(), now()->addDays(3));
        }

        return $sent;
    }
}

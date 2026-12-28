<?php

namespace App\Notifications;

use App\Channels\FonnteChannel;
use App\Models\MentoringSession;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class MentoringStatusUpdatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public $session;
    public $status;
    public $feedback;
    public $sendWhatsApp;
    public $actorName;
    public $actorRole;

    /**
     * Create a new notification instance.
     *
     * @param MentoringSession $session
     * @param string $status
     * @param string|null $feedback
     * @param bool $sendWhatsApp
     * @param string|null $actorName
     * @param string|null $actorRole
     */
    public function __construct(
        MentoringSession $session,
        string $status,
        ?string $feedback = null,
        bool $sendWhatsApp = true,
        ?string $actorName = null,
        ?string $actorRole = null
    ) {
        $this->session = $session;
        $this->status = $status;
        $this->feedback = $feedback;
        $this->sendWhatsApp = $sendWhatsApp;
        $this->actorName = $actorName;
        $this->actorRole = $actorRole;
    }

    private function handledByOtherRoleLabel(): ?string
    {
        return match ($this->actorRole) {
            'kaprodi' => 'Kaprodi',
            'admin' => 'Admin',
            default => null,
        };
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        return $this->sendWhatsApp 
            ? [FonnteChannel::class, 'database'] 
            : ['database'];
    }

    /**
     * Get the Fonnte / WhatsApp representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return string
     */
    public function toFonnte($notifiable)
    {
        $dosenName = $this->session->dosen->name ?? 'Dosen Pembimbing';
        $topic = $this->session->topic ?? '-';
        $roleLabel = $this->handledByOtherRoleLabel();

        if ($roleLabel !== null) {
            $roleUpper = strtoupper($roleLabel);
            $actorSuffix = $this->actorName ? " ({$this->actorName})" : '';
            $statusText = match ($this->status) {
                'approved'  => "DISETUJUI OLEH {$roleUpper}{$actorSuffix}",
                'rejected'  => "DITOLAK OLEH {$roleUpper}{$actorSuffix}",
                'absent'    => "DITANDAI TIDAK HADIR OLEH {$roleUpper}{$actorSuffix}",
                'completed' => "DISELESAIKAN OLEH {$roleUpper}{$actorSuffix}",
                default     => strtoupper($this->status) . " OLEH {$roleUpper}{$actorSuffix}",
            };
        } else {
            $statusText = match ($this->status) {
                'approved'  => 'DISETUJUI',
                'rejected'  => 'DITOLAK',
                'absent'    => 'DITANDAI TIDAK HADIR',
                'completed' => 'SELESAI',
                default     => strtoupper($this->status),
            };
        }

        return \App\Models\WaTemplate::parse('mentoring_status_updated', [
            'nama_mahasiswa' => $notifiable->name,
            'topik_bimbingan' => $topic,
            'nama_dosen' => $dosenName,
            'status_bimbingan' => $statusText,
            'catatan_dosen' => $this->feedback ?? 'Tidak ada catatan.',
            'link_mentoring' => url('/mentoring-sessions'),
        ]);
    }

    /**
     * Get the array representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function toArray($notifiable)
    {
        $statusText = match ($this->status) {
            'approved'  => 'Disetujui',
            'rejected'  => 'Ditolak',
            'absent'    => 'Tidak Hadir',
            'completed' => 'Selesai',
            default     => ucfirst($this->status),
        };

        $type = match ($this->status) {
            'approved', 'completed' => 'success',
            'rejected', 'absent'    => 'danger',
            default                 => 'info',
        };

        $dosenName = $this->session->dosen->name ?? 'Dosen Pembimbing';
        $roleLabel = $this->handledByOtherRoleLabel();
        $handlerNote = $roleLabel !== null
            ? ' (ditangani oleh ' . $roleLabel . ($this->actorName ? ": {$this->actorName}" : '') . ')'
            : '';

        return [
            'mentoring_id' => $this->session->id,
            'title'        => 'Status Bimbingan: ' . $statusText,
            'message'      => "Bimbingan \"{$this->session->topic}\" bersama {$dosenName} telah {$statusText}{$handlerNote}.",
            'url'          => route('mentoring-sessions.index', ['highlight' => $this->session->id]) . '#session-' . $this->session->id,
            'type'         => $type,
        ];
    }
}

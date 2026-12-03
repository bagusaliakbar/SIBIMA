<?php

namespace App\Notifications;

use App\Channels\FonnteChannel;
use App\Models\MentoringSession;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Carbon\Carbon;

class MentoringRequested extends Notification implements ShouldQueue
{
    use Queueable;

    public $mentoringSession;

    /**
     * Create a new notification instance.
     *
     * @param MentoringSession $session
     */
    public function __construct(MentoringSession $session)
    {
        $this->mentoringSession = $session;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        return [FonnteChannel::class, 'database'];
    }

    /**
     * Get the Fonnte / WhatsApp representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return string
     */
    public function toFonnte($notifiable)
    {
        $studentName = $this->mentoringSession->thesis?->student?->name ?? 'Mahasiswa';
        $date = $this->mentoringSession->formatted_date_time;
        $topic = $this->mentoringSession->topic ?? '-';

        return \App\Models\WaTemplate::parse('mentoring_requested', [
            'nama_dosen' => $notifiable->name ?? 'Dosen Pembimbing',
            'nama_mahasiswa' => $studentName,
            'tanggal_bimbingan' => $date,
            'topik_bimbingan' => $topic,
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
        $studentName = $this->mentoringSession->thesis?->student?->name ?? 'Mahasiswa';
        $date = $this->mentoringSession->formatted_date_time;
        $topic = $this->mentoringSession->topic ?? '-';

        return [
            'mentoring_id' => $this->mentoringSession->id,
            'title' => 'Pengajuan Bimbingan Baru',
            'message' => "Pengajuan bimbingan dari {$studentName} ({$date} WIB — Topik: {$topic})",
            'url' => route('mentoring-sessions.index'),
            'type' => 'info',
        ];
    }
}

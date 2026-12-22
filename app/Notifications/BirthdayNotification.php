<?php

namespace App\Notifications;

use App\Channels\FonnteChannel;
use App\Models\WaTemplate;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class BirthdayNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        public string $recipientType = 'auto',
        public ?int $scheduledTimestamp = null
    ) {
        //
    }

    public function fonnteScheduleTimestamp(): ?int
    {
        return $this->scheduledTimestamp;
    }

    private function resolveRecipientType($notifiable): string
    {
        if (in_array($this->recipientType, ['student', 'alumni', 'lecturer'], true)) {
            return $this->recipientType;
        }

        if ($notifiable->role === 'mahasiswa') {
            return (method_exists($notifiable, 'isAlumniEligible') && $notifiable->isAlumniEligible())
                ? 'alumni'
                : 'student';
        }

        return 'lecturer';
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
        $todayFormatted = Carbon::now()->locale('id')->translatedFormat('l, d F Y');
        $age = $notifiable->age ? "{$notifiable->age} tahun" : '';
        $type = $this->resolveRecipientType($notifiable);

        if ($type === 'alumni') {
            $gradYear = $notifiable->alumniProfile?->graduation_year
                ?? $notifiable->graduations->where('status', 'approved')->sortByDesc('id')->first()?->graduation_year
                ?? '-';

            return WaTemplate::parse('birthday_alumni', [
                'nama_alumni' => $notifiable->name,
                'umur'        => $age,
                'prodi'       => $notifiable->study_program ?: 'FASILKOM UNSUB',
                'angkatan'    => $notifiable->entry_year ?: '-',
                'tahun_lulus' => $gradYear,
                'hari_ini'    => $todayFormatted,
            ]);
        }

        if ($type === 'student') {
            $thesis = $notifiable->thesis;
            $thesisTitle = $thesis ? ($thesis->final_title ?: $thesis->title) : '-';
            $p1Name = $thesis?->pembimbing1?->name ?: 'Dosen Pembimbing';

            return WaTemplate::parse('birthday_student', [
                'nama_mahasiswa'   => $notifiable->name,
                'umur'             => $age,
                'prodi'            => $notifiable->study_program ?: 'FASILKOM UNSUB',
                'angkatan'         => $notifiable->entry_year ?: '-',
                'judul_skripsi'    => $thesisTitle,
                'nama_pembimbing1' => $p1Name,
                'hari_ini'         => $todayFormatted,
            ]);
        }

        // Dosen / Kaprodi
        return WaTemplate::parse('birthday_lecturer', [
            'nama_dosen' => $notifiable->name,
            'umur'       => $age,
            'hari_ini'   => $todayFormatted,
        ]);
    }

    /**
     * Get the array representation of the notification for database storage.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function toArray($notifiable)
    {
        $type = $this->resolveRecipientType($notifiable);

        $message = match ($type) {
            'alumni' => "Selamat ulang tahun, {$notifiable->name}! Semoga selalu sehat, sukses dalam karier & karya, serta silaturahmi bersama Ikatan Alumni FASILKOM UNSUB selalu terjaga!",
            'student' => "Selamat ulang tahun, {$notifiable->name}! Semoga selalu sehat, diberi kelancaran dalam studi serta bimbingan akademik di FASILKOM UNSUB!",
            default => "Selamat bertambah usia, {$notifiable->name}! Terima kasih atas dedikasi dan bimbingan yang tulus bagi kemajuan mahasiswa.",
        };

        return [
            'title' => 'Selamat Ulang Tahun! 🎂🎉',
            'message' => $message,
            'icon' => 'cake',
            'type' => 'birthday',
            'url' => route('portal.index'),
        ];
    }
}

<?php

namespace App\Console\Commands;

use App\Models\MbkmMentoringSession;
use App\Models\MbkmRegistration;
use App\Models\MbkmSeminar;
use App\Models\Setting;
use App\Services\MbkmWhatsAppNotifier;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendMbkmReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:send-mbkm-reminders
                            {--logbook-days=7 : Jumlah hari tanpa logbook untuk pengingat}
                            {--limit=30 : Maksimal pengiriman pengingat logbook per eksekusi}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Kirim pengingat WhatsApp H-1 Bimbingan MBKM, H-1 Seminar MBKM, dan tunggakan logbook mahasiswa MBKM';

    /**
     * Execute the console command.
     */
    public function handle(MbkmWhatsAppNotifier $notifier): int
    {
        $tomorrow = Carbon::tomorrow()->toDateString();

        // 1. Pengingat H-1 Bimbingan MBKM
        $sessions = MbkmMentoringSession::whereDate('session_date', $tomorrow)
            ->whereIn('status', [MbkmMentoringSession::STATUS_SCHEDULED, MbkmMentoringSession::STATUS_PENDING])
            ->with(['student', 'supervisor'])
            ->get();

        foreach ($sessions as $session) {
            $notifier->mentoringReminder($session);
        }

        // 2. Pengingat H-1 Seminar MBKM (UTS & UAS)
        $seminars = MbkmSeminar::whereDate('seminar_date', $tomorrow)
            ->where('status', '!=', MbkmSeminar::STATUS_COMPLETED)
            ->with(['student', 'examiner', 'registration.supervisor', 'registration.supervisor2'])
            ->get();

        foreach ($seminars as $seminar) {
            $notifier->seminarReminder($seminar);
        }

        // 3. Pengingat mahasiswa aktif yang menunggak pengisian logbook
        $days = max(1, (int) $this->option('logbook-days'));
        $maxBatch = max(1, min(50, (int) $this->option('limit')));
        $cutoff = Carbon::today()->subDays($days);

        $activeRegs = MbkmRegistration::where('status', MbkmRegistration::STATUS_APPROVED)
            ->with(['student'])
            ->withMax('logbooks', 'log_date')
            ->get();

        $overdueCount = 0;
        foreach ($activeRegs as $reg) {
            if (Setting::isWhatsAppCircuitTripped()) {
                $this->warn('Circuit breaker WhatsApp aktif; sisa pengiriman pengingat logbook dijeda.');
                break;
            }

            if ($overdueCount >= $maxBatch) {
                break;
            }

            if ($reg->start_date && $reg->start_date->gt(Carbon::today())) {
                continue;
            }

            $lastLogDate = $reg->logbooks_max_log_date
                ? Carbon::parse($reg->logbooks_max_log_date)->startOfDay()
                : null;

            if ($lastLogDate) {
                if ($lastLogDate->gt($cutoff)) {
                    continue;
                }
                $daysSince = (int) $lastLogDate->diffInDays(Carbon::today());
                $formattedLast = $lastLogDate->translatedFormat('d M Y');
            } else {
                $baseline = ($reg->start_date ?? $reg->created_at)?->copy()->startOfDay();
                if (! $baseline || $baseline->gt($cutoff)) {
                    continue;
                }
                $daysSince = (int) $baseline->diffInDays(Carbon::today());
                $formattedLast = null;
            }

            if ($notifier->isLogbookRecentlyReminded($reg)) {
                continue;
            }

            if ($notifier->logbookOverdue($reg, $formattedLast, $daysSince, true)) {
                $overdueCount++;
            }
        }

        $this->info("Pengingat MBKM selesai: {$sessions->count()} bimbingan, {$seminars->count()} seminar, {$overdueCount} tunggakan logbook.");

        return self::SUCCESS;
    }
}

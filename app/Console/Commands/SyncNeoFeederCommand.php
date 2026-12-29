<?php

namespace App\Console\Commands;

use App\Models\AcademicPeriod;
use App\Models\ActivityLog;
use App\Models\NeoFeederSetting;
use App\Services\NeoFeederService;
use Illuminate\Console\Command;

class SyncNeoFeederCommand extends Command
{
    protected $signature = 'neofeeder:sync {--period= : Kode periode akademik tertentu (default: periode aktif)} {--skip-status : Lewati sinkronisasi status PDDIKTI dan biodata mahasiswa}';

    protected $description = 'Sinkronisasi otomatis data KRS, KHS, AKM, dan status PDDIKTI mahasiswa dari Neo Feeder';

    public function handle(NeoFeederService $neoFeederService): int
    {
        $setting = NeoFeederSetting::current();
        if (! $setting->is_enabled || ! $setting->hasCredentials()) {
            $this->info('Neo Feeder belum aktif atau belum dikonfigurasi. Sinkronisasi dilewati.');

            return self::SUCCESS;
        }

        $periodCode = trim((string) $this->option('period'));
        $period = $periodCode !== ''
            ? AcademicPeriod::where('code', $periodCode)->first()
            : AcademicPeriod::activeFor('perwalian');

        if (! $period) {
            $this->warn('Periode akademik aktif tidak ditemukan.');

            return self::SUCCESS;
        }

        try {
            $summary = $neoFeederService->syncPeriod($setting, $period);
            $summaryText = "Periode {$period->name} ({$period->code}): {$summary['krs_submitted']} sudah isi KRS, {$summary['krs_not_submitted']} belum KRS, {$summary['akm_updated']} data IPS/IPK diperbarui.";

            if (! $this->option('skip-status')) {
                try {
                    $statusSummary = $neoFeederService->syncStudentStatuses($setting);
                    $summaryText .= " Status PDDIKTI: {$statusSummary['matched']} cocok, {$statusSummary['deactivated']} dinonaktifkan, {$statusSummary['profile_updated']} biodata dilengkapi.";
                } catch (\Throwable $statusError) {
                    $this->warn('Sinkronisasi status PDDIKTI dilewati karena gagal: ' . $statusError->getMessage());
                }
            }

            $setting->update([
                'last_synced_at' => now(),
                'last_sync_summary' => '[Auto-Sync] ' . $summaryText,
            ]);

            ActivityLog::log(
                'Auto-Sync Neo Feeder',
                $summaryText,
                'Perwalian',
                $period
            );

            $this->info("Sinkronisasi Neo Feeder {$period->name} berhasil: {$summaryText}");

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Gagal sinkronisasi Neo Feeder: ' . $e->getMessage());

            return self::FAILURE;
        }
    }
}

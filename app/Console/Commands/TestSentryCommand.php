<?php

namespace App\Console\Commands;

use App\Services\SentryReporter;
use Illuminate\Console\Command;

class TestSentryCommand extends Command
{
    protected $signature = 'analytics:test-sentry {--message=SIBIMA Sentry test event}';

    protected $description = 'Mengirim event uji coba ke Sentry DSN untuk memverifikasi koneksi error monitoring SIBIMA.';

    public function handle(SentryReporter $reporter): int
    {
        $parsed = $reporter->parseDsn();

        if ($parsed === null) {
            $this->error('SENTRY_LARAVEL_DSN belum dikonfigurasi atau format DSN tidak valid.');
            $this->line('Isi SENTRY_LARAVEL_DSN di file .env dengan DSN dari Project Settings > Client Keys (DSN) di Sentry.');
            return self::FAILURE;
        }

        $this->info("Mengirim test event ke {$parsed['host']} (Project #{$parsed['project_id']})...");

        $eventId = $reporter->sendTestEvent((string) $this->option('message'));

        if ($eventId) {
            $this->info("Berhasil! Event terkirim ke Sentry dengan Event ID: {$eventId}");
            return self::SUCCESS;
        }

        $this->error('Gagal mengirim test event ke Sentry. Periksa konektivitas internet server atau validitas SENTRY_LARAVEL_DSN.');
        return self::FAILURE;
    }
}

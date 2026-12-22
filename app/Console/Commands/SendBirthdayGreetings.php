<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\BirthdayNotification;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendBirthdayGreetings extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:send-birthday-greetings {--dry-run : Jalankan simulasi tanpa mengirim notifikasi nyata}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Kirim ucapan selamat ulang tahun otomatis via WhatsApp dan in-app notification untuk mahasiswa skripsi dan dosen';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $isDryRun = (bool) $this->option('dry-run');
        $currentYear = Carbon::now()->year;
        $todayStr = Carbon::now()->locale('id')->translatedFormat('d F');

        $this->info("=== SIBIMA Birthday Greetings Checker [{$todayStr}] ===");
        if ($isDryRun) {
            $this->warn("Mode SIMULASI (--dry-run) aktif. Tidak ada pesan WA yang akan terkirim.");
        }

        // 1. Ambil Mahasiswa Aktif Berulang Tahun Hari Ini (sesuai pengaturan cakupan di Template WA)
        $scope = \App\Models\Setting::getBirthdayStudentScope();

        $studentQuery = User::query()
            ->activeBirthdayCelebrants()
            ->where('role', 'mahasiswa')
            ->where(function ($q) use ($currentYear) {
                $q->whereNull('last_birthday_wished_year')
                    ->orWhere('last_birthday_wished_year', '!=', $currentYear);
            })
            ->whereNotNull('phone_number')
            ->where('phone_number', '!=', '')
            ->with(['thesis.pembimbing1']);

        if ($scope === 'thesis_only') {
            $studentQuery->whereHas('thesis', function ($q) {
                $q->where('status', '!=', 'completed');
            });
        }

        $students = $studentQuery->get();

        // 2. Ambil Dosen & Kaprodi Aktif Berulang Tahun Hari Ini
        $lecturers = User::whereIn('role', ['dosen', 'kaprodi'])
            ->where('is_active', true)
            ->birthdayToday()
            ->where(function ($q) use ($currentYear) {
                $q->whereNull('last_birthday_wished_year')
                    ->orWhere('last_birthday_wished_year', '!=', $currentYear);
            })
            ->whereNotNull('phone_number')
            ->where('phone_number', '!=', '')
            ->get();

        // 3. Ambil Alumni / Lulusan Terverifikasi (jika diaktifkan; memblokir total DO / Mengundurkan Diri / Keluar / Wafat)
        $alumniEnabled = \App\Models\Setting::isBirthdayAlumniEnabled();
        $alumni = collect();
        if ($alumniEnabled) {
            $activeStudentIds = $students->pluck('id')->all();
            $alumni = User::query()
                ->graduatedAlumniBirthdayCelebrants()
                ->when(! empty($activeStudentIds), fn ($q) => $q->whereNotIn('id', $activeStudentIds))
                ->where(function ($q) use ($currentYear) {
                    $q->whereNull('last_birthday_wished_year')
                        ->orWhere('last_birthday_wished_year', '!=', $currentYear);
                })
                ->whereNotNull('phone_number')
                ->where('phone_number', '!=', '')
                ->with(['alumniProfile', 'graduations'])
                ->get();
        }

        $queue = collect()
            ->concat($students->map(fn ($u) => ['user' => $u, 'type' => 'student', 'label' => 'Mahasiswa Aktif']))
            ->concat($lecturers->map(fn ($u) => ['user' => $u, 'type' => 'lecturer', 'label' => ucfirst($u->role)]))
            ->concat($alumni->map(fn ($u) => ['user' => $u, 'type' => 'alumni', 'label' => 'Alumni']));

        $totalCount = $queue->count();

        $this->info("Ditemukan {$students->count()} Mahasiswa Aktif, {$lecturers->count()} Dosen/Kaprodi, dan {$alumni->count()} Alumni yang berulang tahun hari ini.");
        if (! $alumniEnabled) {
            $this->line("Pengiriman WA ulang tahun untuk Alumni sedang NONAKTIF.");
        }

        if ($totalCount === 0) {
            $this->line("Tidak ada civitas akademika yang berulang tahun hari ini atau ucapan sudah terkirim.");
            return Command::SUCCESS;
        }

        // Jadwalkan bertahap via Fonnte `schedule` timestamp agar tidak pernah terkirim serentak:
        // - Penerima pertama: +1 s.d. 3 menit dari sekarang
        // - Antar penerima: jeda acak 3 s.d. 7 menit (180–420 detik)
        // - Setiap kelipatan 5 pesan: jeda pendinginan tambahan 15 s.d. 25 menit (900–1500 detik)
        $previousScheduledTs = now()->timestamp;
        $sentIndex = 0;

        foreach ($queue as $entry) {
            $user = $entry['user'];
            $type = $entry['type'];
            $roleLabel = $entry['label'];
            $ageStr = $user->age ? "({$user->age} thn)" : '';

            $sentIndex++;
            if ($sentIndex === 1) {
                $gapSeconds = random_int(60, 180);
            } else {
                $gapSeconds = random_int(180, 420);
                if (($sentIndex - 1) % 5 === 0) {
                    $gapSeconds += random_int(900, 1500);
                }
            }

            $scheduledTs = max($previousScheduledTs + 120, $previousScheduledTs + $gapSeconds);
            if ($sentIndex === 1) {
                $scheduledTs = now()->timestamp + $gapSeconds;
            }
            $previousScheduledTs = $scheduledTs;
            $scheduledLabel = Carbon::createFromTimestamp($scheduledTs, 'Asia/Jakarta')->format('H:i:s') . ' WIB';

            if ($isDryRun) {
                $this->line("[SIMULASI] {$roleLabel}: {$user->name} {$ageStr} - WA: {$user->phone_number} -> Jadwal: {$scheduledLabel}");
                continue;
            }

            try {
                $notification = new BirthdayNotification($type, $scheduledTs);
                $user->notify($notification);

                // Tandai tahun ucapan agar tidak terjadi duplikasi pada hari yang sama
                $user->update([
                    'last_birthday_wished_year' => $currentYear,
                ]);

                $this->info("✓ Terjadwal untuk {$roleLabel}: {$user->name} {$ageStr} -> {$scheduledLabel}");
            } catch (\Throwable $e) {
                $this->error("✗ Gagal mengirim ucapan ke {$user->name}: " . $e->getMessage());
            }
        }

        $this->info("Selesai memproses seluruh ucapan selamat ulang tahun.");
        return Command::SUCCESS;
    }
}

<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// 1. Pengingat H-1 & H-3 Seminar UP / Sidang Akhir (Setiap hari jam 07:00 WIB)
Schedule::command('app:send-schedule-reminders')->dailyAt('07:00');

// 2. Ucapan Selamat Ulang Tahun Mahasiswa Skripsi & Dosen (Setiap hari jam 07:10 WIB)
Schedule::command('app:send-birthday-greetings')->dailyAt('07:10');

// 3. Pengingat H-1 Jadwal Bimbingan Skripsi (Setiap hari jam 07:20 WIB)
Schedule::command('app:send-mentoring-reminders')->dailyAt('07:20');

// 3b. Pengingat H-1 Bimbingan/Seminar MBKM & Tunggakan Logbook MBKM (Setiap hari jam 07:35 WIB)
Schedule::command('app:send-mbkm-reminders')->dailyAt('07:35');

// 3. Pengingat Mahasiswa Semester Kritis (Semester 13-14+) & Laporan Kaprodi (Setiap tanggal 1 jam 08:00 WIB)
Schedule::command('app:send-critical-student-reminders')->monthlyOn(1, '08:00');

// 4. Pembersihan Otomatis Cache PDF Repositori Skripsi (>7 hari) setiap hari Minggu jam 02:00 WIB
Schedule::command('repositories:clean-cache --days=7')->weeklyOn(0, '02:00');

// 5. Sinkronisasi Otomatis Artikel Jurnal GLOBAL FASILKOM UNSUB setiap hari Minggu jam 03:00 WIB
Schedule::command('journals:sync-fasilkom')->weeklyOn(0, '03:00');

// 6. Sinkronisasi Otomatis KRS & AKM Neo Feeder PDDIKTI setiap hari jam 02:30 WIB
Schedule::command('neofeeder:sync')->dailyAt('02:30')->withoutOverlapping();


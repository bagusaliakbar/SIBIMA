<?php

namespace Database\Seeders;

use App\Models\AcademicPeriod;
use App\Models\MbkmCourseConversion;
use App\Models\MbkmRegistration;
use App\Models\User;
use Illuminate\Database\Seeder;

class MbkmCourseConversionSeeder extends Seeder
{
    /**
     * Daftar 6 mata kuliah konversi MBKM (total 20 SKS) dengan nilai awal kosong.
     *
     * @var array<int, array{code: string, name: string, sks: int}>
     */
    public const COURSES = [
        ['code' => 'D1A73001', 'name' => 'KERJA PRAKTEK', 'sks' => 3],
        ['code' => 'D1A72002', 'name' => 'METODOLOGI PENELITIAN DAN PENULISAN ILMIAH', 'sks' => 2],
        ['code' => 'D1A74102', 'name' => 'PRAKTEK ANALISIS DAN PERANCANGAN SISTEM LANJUT', 'sks' => 4],
        ['code' => 'D1A74101', 'name' => 'PRAKTEK COMMUNICATION SKILLS', 'sks' => 4],
        ['code' => 'D1A74103', 'name' => 'PRAKTEK IMPLEMENTASI DAN PENGUJIAN SISTEM LANJUT', 'sks' => 4],
        ['code' => 'D1A74104', 'name' => 'PRAKTEK MANAJEMEN LANJUT', 'sks' => 3],
    ];

    public function run(): void
    {
        $period = AcademicPeriod::query()
            ->where('code', '20261')
            ->orWhere(function ($q) {
                $q->where('academic_year', '2026/2027')
                    ->where('semester', 'ganjil');
            })
            ->orWhere(function ($q) {
                $q->where('name', 'like', '%2026/2027%')
                    ->where('name', 'like', '%Ganjil%');
            })
            ->orderByDesc('is_active')
            ->first();

        if (! $period) {
            $this->command?->warn('Periode akademik Ganjil 2026/2027 tidak ditemukan. Seeder dilewati.');

            return;
        }

        $approverId = User::query()
            ->whereIn('role', ['kaprodi', 'admin'])
            ->where('is_active', true)
            ->orderByRaw("CASE WHEN role = 'kaprodi' THEN 0 ELSE 1 END")
            ->value('id');

        $registrations = MbkmRegistration::query()
            ->where('academic_period_id', $period->id)
            ->where('status', '!=', MbkmRegistration::STATUS_REJECTED)
            ->get(['id']);

        if ($registrations->isEmpty()) {
            $this->command?->info("Tidak ada pendaftaran MBKM aktif/terdaftar pada periode {$period->name}.");

            return;
        }

        $regIds = $registrations->pluck('id')->all();
        $existingPairs = MbkmCourseConversion::query()
            ->whereIn('mbkm_registration_id', $regIds)
            ->get(['mbkm_registration_id', 'course_code'])
            ->mapWithKeys(fn (MbkmCourseConversion $c) => [$c->mbkm_registration_id . '|' . strtoupper(trim($c->course_code)) => true])
            ->all();

        $created = 0;
        $skipped = 0;

        foreach ($registrations as $registration) {
            foreach (self::COURSES as $course) {
                $pairKey = $registration->id . '|' . strtoupper($course['code']);
                if (isset($existingPairs[$pairKey])) {
                    $skipped++;
                    continue;
                }

                MbkmCourseConversion::create([
                    'mbkm_registration_id' => $registration->id,
                    'course_code' => $course['code'],
                    'course_name' => $course['name'],
                    'sks' => $course['sks'],
                    'numeric_score' => null,
                    'grade_letter' => null,
                    'approved_by' => $approverId,
                ]);

                $existingPairs[$pairKey] = true;
                $created++;
            }
        }

        $this->command?->info(
            "Seeder konversi SKS MBKM ({$period->name}) selesai: {$registrations->count()} mahasiswa diproses, {$created} mata kuliah ditambahkan, {$skipped} sudah ada dilewati."
        );
    }
}

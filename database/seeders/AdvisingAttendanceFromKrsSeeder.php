<?php

namespace Database\Seeders;

use App\Models\AcademicAdvisor;
use App\Models\AcademicPeriod;
use App\Models\AdvisingAttendance;
use App\Models\StudentAcademicSnapshot;
use Illuminate\Database\Seeder;

class AdvisingAttendanceFromKrsSeeder extends Seeder
{
    /**
     * Backfill advising attendance (hadir) for active students who already submitted KRS in Neo Feeder.
     */
    public function run(?string $periodCode = null): void
    {
        $targetCode = $periodCode ?: (env('PERWALIAN_SEED_PERIOD') ?: '20261');

        $period = AcademicPeriod::where('code', $targetCode)->first()
            ?? AcademicPeriod::active();

        if (! $period) {
            $this->command?->warn("Periode akademik (kode {$targetCode}) tidak ditemukan.");

            return;
        }

        $summary = $this->seedForPeriod($period);

        $this->command?->info(
            "AdvisingAttendanceFromKrsSeeder [{$period->name} ({$period->code})]: "
            . "{$summary['created']} dibuat hadir, "
            . "{$summary['skipped_existing']} sudah ada, "
            . "{$summary['skipped_no_advisor']} dilewati (belum ada Dosen PA)."
        );
    }

    public function seedForPeriod(AcademicPeriod $period): array
    {
        $snapshots = StudentAcademicSnapshot::query()
            ->where('academic_period_id', $period->id)
            ->where('krs_submitted', true)
            ->whereHas('student', fn ($q) => $q->where('role', 'mahasiswa')->where('is_active', true))
            ->get();

        $advisorByStudent = AcademicAdvisor::pluck('advisor_id', 'student_id')->all();

        $existingStudentIds = AdvisingAttendance::query()
            ->where('academic_period_id', $period->id)
            ->pluck('student_id')
            ->flip()
            ->all();

        $checkedInAt = $period->advising_start_date
            ?? $period->start_date
            ?? now();

        $created = 0;
        $skippedExisting = 0;
        $skippedNoAdvisor = 0;

        foreach ($snapshots as $snapshot) {
            $studentId = (int) $snapshot->student_id;

            if (isset($existingStudentIds[$studentId])) {
                $skippedExisting++;
                continue;
            }

            $advisorId = $advisorByStudent[$studentId] ?? null;
            if (! $advisorId) {
                $skippedNoAdvisor++;
                continue;
            }

            AdvisingAttendance::create([
                'academic_period_id' => $period->id,
                'advisor_id' => (int) $advisorId,
                'student_id' => $studentId,
                'status' => AdvisingAttendance::STATUS_HADIR,
                'check_in_method' => 'manual',
                'checked_in_at' => $checkedInAt,
                'notes' => "Tercatat hadir otomatis dari data KRS Neo Feeder ({$period->name}).",
            ]);

            $existingStudentIds[$studentId] = true;
            $created++;
        }

        return [
            'created' => $created,
            'skipped_existing' => $skippedExisting,
            'skipped_no_advisor' => $skippedNoAdvisor,
        ];
    }
}

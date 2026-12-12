<?php

namespace Database\Seeders;

use App\Models\AcademicAdvisor;
use App\Models\AcademicPeriod;
use App\Models\AdvisingSession;
use App\Models\StudentAcademicSnapshot;
use Illuminate\Database\Seeder;

class PerwalianFromKrsSeeder extends Seeder
{
    /**
     * Backfill mandatory perwalian sessions for active students who already submitted KRS in Neo Feeder.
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
            "PerwalianFromKrsSeeder [{$period->name} ({$period->code})]: "
            . "{$summary['created']} dibuat, "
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

        $existingStudentIds = AdvisingSession::query()
            ->where('academic_period_id', $period->id)
            ->where('session_type', AdvisingSession::TYPE_MANDATORY)
            ->pluck('student_id')
            ->flip()
            ->all();

        $sessionDate = $period->advising_start_date
            ?? $period->start_date
            ?? now()->toDateString();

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

            $session = AdvisingSession::create([
                'academic_period_id' => $period->id,
                'student_id' => $studentId,
                'advisor_id' => (int) $advisorId,
                'session_type' => AdvisingSession::TYPE_MANDATORY,
                'session_date' => $sessionDate,
                'ips_previous' => $snapshot->ips,
                'ipk_current' => $snapshot->ipk,
                'sks_planned' => $snapshot->krs_total_sks > 0 ? min(255, (int) $snapshot->krs_total_sks) : null,
                'study_plan' => "Perwalian {$period->name} (tercatat otomatis dari data KRS Neo Feeder: {$snapshot->krs_course_count} MK, {$snapshot->krs_total_sks} SKS).",
                'advisor_notes' => "Perwalian semester {$period->name} telah dilaksanakan (sinkronisasi data awal dari KRS Feeder).",
                'status' => 'approved',
                'reviewed_at' => now(),
            ]);

            $session->ensureVerificationToken();
            $existingStudentIds[$studentId] = true;
            $created++;
        }

        (new AdvisingAttendanceFromKrsSeeder())->seedForPeriod($period);

        return [
            'created' => $created,
            'skipped_existing' => $skippedExisting,
            'skipped_no_advisor' => $skippedNoAdvisor,
        ];
    }
}

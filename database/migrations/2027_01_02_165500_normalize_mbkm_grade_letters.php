<?php

use App\Models\MbkmRegistration;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('mbkm_registrations')) {
            DB::table('mbkm_registrations')
                ->whereNotNull('final_score')
                ->select('id', 'final_score', 'final_grade')
                ->orderBy('id')
                ->chunkById(200, function ($rows): void {
                    foreach ($rows as $row) {
                        $normalized = MbkmRegistration::scoreToGrade((float) $row->final_score);
                        if ($row->final_grade !== $normalized) {
                            DB::table('mbkm_registrations')
                                ->where('id', $row->id)
                                ->update(['final_grade' => $normalized]);
                        }
                    }
                });
        }

        if (Schema::hasTable('mbkm_course_conversions')) {
            DB::table('mbkm_course_conversions')
                ->whereNotNull('numeric_score')
                ->select('id', 'numeric_score', 'grade_letter')
                ->orderBy('id')
                ->chunkById(200, function ($rows): void {
                    foreach ($rows as $row) {
                        $normalized = MbkmRegistration::scoreToGrade((float) $row->numeric_score);
                        if ($row->grade_letter !== $normalized) {
                            DB::table('mbkm_course_conversions')
                                ->where('id', $row->id)
                                ->update(['grade_letter' => $normalized]);
                        }
                    }
                });
        }

        if (Schema::hasTable('mbkm_seminars')) {
            DB::table('mbkm_seminars')
                ->whereNotNull('final_score')
                ->select('id', 'final_score', 'final_grade')
                ->orderBy('id')
                ->chunkById(200, function ($rows): void {
                    foreach ($rows as $row) {
                        $normalized = MbkmRegistration::scoreToGrade((float) $row->final_score);
                        if ($row->final_grade !== $normalized) {
                            DB::table('mbkm_seminars')
                                ->where('id', $row->id)
                                ->update(['final_grade' => $normalized]);
                        }
                    }
                });
        }
    }

    public function down(): void
    {
        // One-way data normalization to standard A-E grading scale without plus/minus.
    }
};

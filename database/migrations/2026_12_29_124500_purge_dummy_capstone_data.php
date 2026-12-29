<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tables = [
            'capstone_attendances',
            'capstone_mentoring_logs',
            'capstone_attendance_sessions',
            'capstone_project_validations',
            'capstone_milestones',
            'capstone_report_sections',
            'capstone_evaluations',
            'capstone_peer_reviews',
            'capstone_presentations',
            'capstone_members',
            'capstone_projects',
            'capstone_role_interests',
            'capstone_student_plots',
            'capstone_lecturers',
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->delete();
            }
        }
    }

    public function down(): void
    {
        // Intentionally non-destructive: purged dummy/trial data is not restored on rollback.
    }
};

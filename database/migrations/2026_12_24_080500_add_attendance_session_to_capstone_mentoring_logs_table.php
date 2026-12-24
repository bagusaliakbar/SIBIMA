<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('capstone_mentoring_logs', function (Blueprint $table) {
            $table->foreignId('capstone_attendance_session_id')
                ->nullable()
                ->after('capstone_project_id')
                ->constrained('capstone_attendance_sessions')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('capstone_mentoring_logs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('capstone_attendance_session_id');
        });
    }
};

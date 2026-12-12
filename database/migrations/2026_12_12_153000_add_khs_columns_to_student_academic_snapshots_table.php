<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_academic_snapshots', function (Blueprint $table) {
            $table->json('khs_courses')->nullable()->after('krs_courses');
            $table->unsignedSmallInteger('failed_course_count')->default(0)->after('sks_total');
            $table->unsignedSmallInteger('sks_lulus')->nullable()->after('failed_course_count');
        });
    }

    public function down(): void
    {
        Schema::table('student_academic_snapshots', function (Blueprint $table) {
            $table->dropColumn(['khs_courses', 'failed_course_count', 'sks_lulus']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lms_course_audits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_period_id')->constrained('academic_periods')->cascadeOnDelete();
            $table->unsignedBigInteger('lms_category_id')->nullable();
            $table->string('lms_category_name', 191)->nullable();
            $table->unsignedBigInteger('moodle_course_id');
            $table->string('shortname', 100)->nullable();
            $table->string('fullname', 255);
            $table->json('teachers')->nullable();
            $table->timestamp('teacher_last_access_at')->nullable();
            $table->unsignedInteger('student_count')->default(0);
            $table->unsignedInteger('active_student_count')->default(0);
            $table->unsignedInteger('passive_student_count')->default(0);
            $table->unsignedSmallInteger('section_count')->default(0);
            $table->unsignedSmallInteger('filled_section_count')->default(0);
            $table->unsignedSmallInteger('resource_count')->default(0);
            $table->unsignedSmallInteger('assignment_count')->default(0);
            $table->unsignedSmallInteger('quiz_count')->default(0);
            $table->unsignedSmallInteger('forum_count')->default(0);
            $table->unsignedSmallInteger('total_modules')->default(0);
            $table->unsignedTinyInteger('completeness_score')->default(0);
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->unique(['academic_period_id', 'moodle_course_id'], 'lms_course_audit_period_course_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lms_course_audits');
    }
};

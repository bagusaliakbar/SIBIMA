<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lms_student_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_period_id')->constrained('academic_periods')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('moodle_user_id')->nullable();
            $table->string('moodle_username', 100)->nullable();
            $table->string('moodle_email', 191)->nullable();
            $table->boolean('email_needs_update')->default(false);
            $table->unsignedBigInteger('lms_category_id')->nullable();
            $table->string('lms_category_name', 191)->nullable();
            $table->unsignedSmallInteger('course_count')->default(0);
            $table->json('courses')->nullable();
            $table->timestamp('last_access_at')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->unique(['academic_period_id', 'student_id'], 'lms_snap_period_student_unique');
            $table->index('last_access_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lms_student_snapshots');
    }
};

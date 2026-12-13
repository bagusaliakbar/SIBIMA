<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mbkm_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_period_id')->nullable()->constrained('academic_periods')->nullOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('supervisor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('mitra_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('program_type', 50)->index();
            $table->string('partner_name', 200);
            $table->string('partner_location', 255)->nullable();
            $table->string('partner_mentor_name', 150)->nullable();
            $table->string('partner_mentor_contact', 100)->nullable();
            $table->string('activity_title', 255);
            $table->text('description')->nullable();
            $table->date('start_date');
            $table->date('end_date');
            $table->string('loa_path', 255)->nullable();
            $table->string('final_report_path', 255)->nullable();
            $table->string('certificate_path', 255)->nullable();
            $table->string('status', 30)->default('pending')->index();
            $table->text('review_notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->decimal('supervisor_score', 5, 2)->nullable();
            $table->decimal('mitra_score', 5, 2)->nullable();
            $table->decimal('final_score', 5, 2)->nullable();
            $table->string('final_grade', 5)->nullable();
            $table->text('evaluation_notes')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('mbkm_logbooks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mbkm_registration_id')->constrained('mbkm_registrations')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->date('log_date');
            $table->unsignedSmallInteger('week_number')->nullable();
            $table->decimal('hours', 4, 1)->default(4.0);
            $table->text('activity_summary');
            $table->text('output_notes')->nullable();
            $table->string('attachment_path', 255)->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->text('reviewer_notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('mbkm_course_conversions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mbkm_registration_id')->constrained('mbkm_registrations')->cascadeOnDelete();
            $table->string('course_code', 30);
            $table->string('course_name', 200);
            $table->unsignedTinyInteger('sks')->default(3);
            $table->decimal('numeric_score', 5, 2)->nullable();
            $table->string('grade_letter', 5)->nullable();
            $table->string('notes', 255)->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mbkm_course_conversions');
        Schema::dropIfExists('mbkm_logbooks');
        Schema::dropIfExists('mbkm_registrations');
    }
};

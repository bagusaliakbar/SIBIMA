<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('advising_attendance_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_period_id')->constrained('academic_periods')->cascadeOnDelete();
            $table->foreignId('advisor_id')->constrained('users')->cascadeOnDelete();
            $table->string('pin_code', 8)->index();
            $table->string('token', 64)->unique();
            $table->text('default_notes')->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(['academic_period_id', 'advisor_id']);
        });

        Schema::create('advising_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_period_id')->constrained('academic_periods')->cascadeOnDelete();
            $table->foreignId('advisor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('attendance_session_id')->nullable()->constrained('advising_attendance_sessions')->nullOnDelete();
            $table->string('status', 20)->default('hadir');
            $table->string('check_in_method', 20)->default('manual');
            $table->timestamp('checked_in_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['academic_period_id', 'student_id']);
            $table->index(['academic_period_id', 'advisor_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('advising_attendances');
        Schema::dropIfExists('advising_attendance_sessions');
    }
};

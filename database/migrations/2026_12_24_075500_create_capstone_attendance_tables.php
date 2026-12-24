<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('capstone_attendance_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_period_id')->nullable()->constrained('academic_periods')->nullOnDelete();
            $table->string('title', 120);
            $table->date('session_date')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->boolean('is_open')->default(true);
            $table->string('notes', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['academic_period_id', 'sort_order'], 'cas_period_order_idx');
        });

        Schema::create('capstone_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('capstone_attendance_session_id')->constrained('capstone_attendance_sessions')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 20);
            $table->string('notes', 255)->nullable();
            $table->string('validation_status', 20)->default('pending');
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();

            $table->unique(['capstone_attendance_session_id', 'student_id'], 'ca_session_student_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('capstone_attendances');
        Schema::dropIfExists('capstone_attendance_sessions');
    }
};

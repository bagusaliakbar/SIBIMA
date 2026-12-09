<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_advisors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->foreignId('advisor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assigned_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('advisor_id');
        });

        Schema::create('advising_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_period_id')->constrained('academic_periods')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('advisor_id')->constrained('users')->cascadeOnDelete();
            $table->string('session_type', 30)->default('pra_krs');
            $table->date('session_date');
            $table->decimal('ips_previous', 3, 2)->nullable();
            $table->decimal('ipk_current', 3, 2)->nullable();
            $table->unsignedTinyInteger('sks_planned')->nullable();
            $table->text('study_plan');
            $table->text('student_notes')->nullable();
            $table->text('advisor_notes')->nullable();
            $table->string('status', 20)->default('pending');
            $table->timestamp('reviewed_at')->nullable();
            $table->string('verification_token', 64)->nullable()->unique();
            $table->timestamps();

            $table->index(['academic_period_id', 'status']);
            $table->index(['student_id', 'academic_period_id']);
            $table->index(['advisor_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('advising_sessions');
        Schema::dropIfExists('academic_advisors');
    }
};

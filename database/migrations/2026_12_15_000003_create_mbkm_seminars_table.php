<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mbkm_seminars', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mbkm_registration_id')->constrained('mbkm_registrations')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->string('stage', 10);
            $table->date('seminar_date');
            $table->string('start_time', 10)->nullable();
            $table->string('end_time', 10)->nullable();
            $table->string('delivery_mode', 20)->default('luring');
            $table->string('room_or_link', 255)->nullable();
            $table->foreignId('examiner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('presentation_url', 500)->nullable();
            $table->string('status', 20)->default('scheduled');
            $table->text('supervisor1_notes')->nullable();
            $table->text('supervisor2_notes')->nullable();
            $table->text('examiner_notes')->nullable();
            $table->decimal('supervisor1_score', 5, 2)->nullable();
            $table->decimal('supervisor2_score', 5, 2)->nullable();
            $table->decimal('examiner_score', 5, 2)->nullable();
            $table->decimal('final_score', 5, 2)->nullable();
            $table->string('final_grade', 5)->nullable();
            $table->foreignId('scheduled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['mbkm_registration_id', 'stage']);
            $table->index(['stage', 'seminar_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mbkm_seminars');
    }
};

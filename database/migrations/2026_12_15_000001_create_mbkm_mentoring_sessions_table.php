<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mbkm_mentoring_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mbkm_registration_id')->constrained('mbkm_registrations')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('supervisor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('supervisor_slot', 20)->default('pembimbing_1');
            $table->date('session_date');
            $table->string('topic', 200);
            $table->string('category', 40)->default('progres_kegiatan');
            $table->string('delivery_mode', 20)->default('luring');
            $table->text('student_notes');
            $table->string('attachment_url', 500)->nullable();
            $table->string('status', 20)->default('pending');
            $table->text('supervisor_feedback')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['mbkm_registration_id', 'session_date']);
            $table->index(['supervisor_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mbkm_mentoring_sessions');
    }
};

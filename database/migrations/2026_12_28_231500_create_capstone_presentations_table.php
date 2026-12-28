<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('capstone_presentations')) {
            return;
        }

        Schema::create('capstone_presentations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('capstone_project_id')->constrained('capstone_projects')->cascadeOnDelete();
            $table->string('stage', 10);
            $table->date('scheduled_date');
            $table->string('start_time', 10);
            $table->string('end_time', 10)->nullable();
            $table->string('mode', 20)->default('offline');
            $table->string('location', 255)->nullable();
            $table->foreignId('examiner_capstone_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('examiner_apsi_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('examiner_workshop_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('scheduled');
            $table->text('minutes_notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['capstone_project_id', 'stage'], 'capstone_presentation_proj_stage_unique');
            $table->index(['stage', 'scheduled_date'], 'capstone_presentation_stage_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('capstone_presentations');
    }
};

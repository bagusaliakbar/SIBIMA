<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('advising_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_period_id')->constrained('academic_periods')->cascadeOnDelete();
            $table->foreignId('advisor_id')->constrained('users')->cascadeOnDelete();
            $table->date('schedule_date');
            $table->string('start_time', 10);
            $table->string('end_time', 10)->nullable();
            $table->string('class_type', 20)->default('regular');
            $table->string('delivery_mode', 20)->default('offline');
            $table->string('location_or_link', 255)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['academic_period_id', 'advisor_id']);
            $table->index(['academic_period_id', 'schedule_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('advising_schedules');
    }
};

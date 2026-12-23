<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('capstone_role_interests')) {
            return;
        }

        Schema::create('capstone_role_interests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_period_id')->nullable()->constrained('academic_periods')->nullOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->string('full_name', 150);
            $table->string('npm', 40);
            $table->string('email', 150);
            $table->string('whatsapp', 30);
            $table->string('preferred_role', 40);
            $table->unsignedTinyInteger('skill_coding');
            $table->unsignedTinyInteger('skill_project_manager');
            $table->unsignedTinyInteger('skill_analyst');
            $table->unsignedTinyInteger('skill_uiux');
            $table->boolean('has_it_experience')->default(false);
            $table->string('experience_role', 255)->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();

            $table->unique(['academic_period_id', 'student_id'], 'capstone_role_interests_period_student_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('capstone_role_interests');
    }
};

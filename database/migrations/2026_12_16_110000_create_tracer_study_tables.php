<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tracer_study_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alumni_profile_id')->nullable()->constrained('alumni_profiles')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedSmallInteger('survey_year')->index();
            $table->string('nim', 40)->index();
            $table->string('name', 180);
            $table->string('study_program', 120)->nullable()->index();
            $table->unsignedSmallInteger('graduation_year')->nullable()->index();
            $table->string('email', 180)->nullable();
            $table->string('phone_number', 40)->nullable();
            $table->unsignedTinyInteger('f8')->default(1)->index();
            $table->unsignedSmallInteger('f502')->nullable();
            $table->unsignedBigInteger('f505')->nullable();
            $table->string('f5a1', 120)->nullable();
            $table->string('f5a2', 120)->nullable();
            $table->unsignedTinyInteger('f1101')->nullable();
            $table->string('company_name', 180)->nullable();
            $table->string('job_title', 150)->nullable();
            $table->unsignedTinyInteger('f14')->nullable();
            $table->unsignedTinyInteger('f15')->nullable();
            $table->json('competencies')->nullable();
            $table->text('suggestions')->nullable();
            $table->string('status', 24)->default('submitted')->index();
            $table->string('source', 24)->default('web');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->unique(['nim', 'survey_year']);
        });

        Schema::create('employer_satisfaction_surveys', function (Blueprint $table) {
            $table->id();
            $table->string('token', 64)->unique();
            $table->foreignId('alumni_profile_id')->nullable()->constrained('alumni_profiles')->nullOnDelete();
            $table->string('alumni_name', 180);
            $table->string('alumni_nim', 40)->nullable();
            $table->string('study_program', 120)->nullable()->index();
            $table->unsignedSmallInteger('graduation_year')->nullable();
            $table->string('respondent_name', 180);
            $table->string('respondent_position', 150);
            $table->string('company_name', 180);
            $table->string('company_sector', 120)->nullable();
            $table->string('respondent_email', 180)->nullable();
            $table->string('respondent_phone', 40)->nullable();
            $table->unsignedTinyInteger('score_ethics');
            $table->unsignedTinyInteger('score_expertise');
            $table->unsignedTinyInteger('score_english');
            $table->unsignedTinyInteger('score_it');
            $table->unsignedTinyInteger('score_communication');
            $table->unsignedTinyInteger('score_teamwork');
            $table->unsignedTinyInteger('score_development');
            $table->text('feedback')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employer_satisfaction_surveys');
        Schema::dropIfExists('tracer_study_responses');
    }
};

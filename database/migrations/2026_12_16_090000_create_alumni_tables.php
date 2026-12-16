<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alumni_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('nim', 40)->unique();
            $table->string('name', 180);
            $table->string('study_program', 120)->nullable()->index();
            $table->unsignedSmallInteger('entry_year')->nullable()->index();
            $table->unsignedSmallInteger('graduation_year')->nullable()->index();
            $table->date('graduation_date')->nullable();
            $table->decimal('gpa', 3, 2)->nullable();
            $table->string('predicate', 60)->nullable();
            $table->text('thesis_title')->nullable();
            $table->string('email', 180)->nullable();
            $table->string('phone_number', 40)->nullable();
            $table->string('current_city', 120)->nullable();
            $table->string('employment_status', 32)->default('other')->index();
            $table->string('company_name', 180)->nullable();
            $table->string('job_title', 150)->nullable();
            $table->string('industry_sector', 120)->nullable();
            $table->string('company_scale', 32)->nullable();
            $table->string('field_relevance', 32)->nullable();
            $table->unsignedSmallInteger('waiting_period_months')->nullable();
            $table->string('linkedin_url', 255)->nullable();
            $table->string('portfolio_url', 255)->nullable();
            $table->boolean('is_public_contact')->default(false);
            $table->string('source', 24)->default('manual');
            $table->foreignId('last_updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('alumni_careers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alumni_profile_id')->constrained('alumni_profiles')->cascadeOnDelete();
            $table->string('company_name', 180);
            $table->string('job_title', 150);
            $table->string('industry_sector', 120)->nullable();
            $table->string('company_scale', 32)->nullable();
            $table->string('city', 120)->nullable();
            $table->unsignedSmallInteger('start_year');
            $table->unsignedSmallInteger('end_year')->nullable();
            $table->boolean('is_current')->default(false);
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alumni_careers');
        Schema::dropIfExists('alumni_profiles');
    }
};

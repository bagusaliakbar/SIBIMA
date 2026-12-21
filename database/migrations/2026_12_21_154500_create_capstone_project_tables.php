<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('capstone_projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_period_id')->nullable()->constrained('academic_periods')->nullOnDelete();
            $table->string('team_name');
            $table->string('title');
            $table->string('category', 80)->nullable();
            $table->text('description')->nullable();
            $table->string('partner_name')->nullable();
            $table->foreignId('supervisor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 30)->default('pending');
            $table->boolean('is_legacy')->default(false);
            $table->string('proposal_url')->nullable();
            $table->string('prototype_url')->nullable();
            $table->string('repo_url')->nullable();
            $table->string('final_report_url')->nullable();
            $table->date('presentation_date')->nullable();
            $table->text('review_notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->decimal('final_score', 5, 2)->nullable();
            $table->string('final_grade', 5)->nullable();
            $table->text('evaluation_notes')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('capstone_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('capstone_project_id')->constrained('capstone_projects')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->string('member_role', 20)->default('member');
            $table->decimal('individual_score', 5, 2)->nullable();
            $table->string('individual_grade', 5)->nullable();
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->unique(['capstone_project_id', 'student_id']);
        });

        Schema::create('capstone_mentoring_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('capstone_project_id')->constrained('capstone_projects')->cascadeOnDelete();
            $table->foreignId('submitted_by')->constrained('users')->cascadeOnDelete();
            $table->date('session_date');
            $table->string('milestone', 30)->default('proposal');
            $table->string('topic');
            $table->text('progress_notes');
            $table->text('next_plan')->nullable();
            $table->string('attachment_url')->nullable();
            $table->string('status', 20)->default('pending');
            $table->text('supervisor_feedback')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('capstone_mentoring_logs');
        Schema::dropIfExists('capstone_members');
        Schema::dropIfExists('capstone_projects');
    }
};

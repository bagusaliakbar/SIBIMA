<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('capstone_evaluations')) {
            return;
        }

        Schema::create('capstone_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('capstone_project_id')->constrained('capstone_projects')->cascadeOnDelete();
            $table->foreignId('capstone_member_id')->constrained('capstone_members')->cascadeOnDelete();
            $table->string('course_key', 40);
            $table->string('stage', 10);
            $table->foreignId('evaluator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('scores');
            $table->unsignedTinyInteger('total_points');
            $table->decimal('score_100', 5, 2);
            $table->string('grade', 4);
            $table->text('notes')->nullable();
            $table->timestamp('evaluated_at')->nullable();
            $table->timestamps();

            $table->unique(['capstone_member_id', 'course_key', 'stage'], 'capstone_eval_member_course_stage_unique');
            $table->index(['capstone_project_id', 'course_key', 'stage'], 'capstone_eval_proj_course_stage_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('capstone_evaluations');
    }
};

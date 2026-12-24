<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('capstone_milestones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('capstone_project_id')->constrained('capstone_projects')->cascadeOnDelete();
            $table->string('phase', 32);
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->foreignId('pic_student_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedTinyInteger('progress')->default(0);
            $table->string('status', 20)->default('todo');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['capstone_project_id', 'phase', 'start_date'], 'capstone_milestones_proj_phase_start_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('capstone_milestones');
    }
};

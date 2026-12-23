<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('capstone_student_plots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_period_id')->nullable()->constrained('academic_periods')->nullOnDelete();
            $table->unsignedSmallInteger('group_number');
            $table->string('role_slot', 30);
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->unique(['academic_period_id', 'student_id'], 'csp_period_student_unique');
            $table->unique(['academic_period_id', 'group_number', 'role_slot'], 'csp_period_group_role_unique');
            $table->index(['academic_period_id', 'group_number'], 'csp_period_group_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('capstone_student_plots');
    }
};

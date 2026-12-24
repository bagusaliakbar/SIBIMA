<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('capstone_report_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('capstone_project_id')->constrained('capstone_projects')->cascadeOnDelete();
            $table->string('section_key', 32);
            $table->longText('content')->nullable();
            $table->string('keywords', 255)->nullable();
            $table->string('status', 20)->default('draft');
            $table->text('reviewer_notes')->nullable();
            $table->foreignId('last_edited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('last_edited_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['capstone_project_id', 'section_key'], 'capstone_report_proj_section_uniq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('capstone_report_sections');
    }
};

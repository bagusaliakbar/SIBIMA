<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('capstone_peer_reviews')) {
            return;
        }

        Schema::create('capstone_peer_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('capstone_project_id')->constrained('capstone_projects')->cascadeOnDelete();
            $table->string('stage', 10);
            $table->foreignId('reviewer_member_id')->constrained('capstone_members')->cascadeOnDelete();
            $table->foreignId('target_member_id')->constrained('capstone_members')->cascadeOnDelete();
            $table->unsignedTinyInteger('score');
            $table->text('comment')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();

            $table->unique(['reviewer_member_id', 'target_member_id', 'stage'], 'capstone_peer_review_unique');
            $table->index(['capstone_project_id', 'stage'], 'capstone_peer_review_proj_stage_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('capstone_peer_reviews');
    }
};

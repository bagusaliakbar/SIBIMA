<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('satisfaction_survey_questions', function (Blueprint $table) {
            $table->id();
            $table->string('category', 32)->index();
            $table->string('section_title', 255);
            $table->string('question_key', 64);
            $table->text('question_text');
            $table->json('scale_options')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->unique(['category', 'question_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('satisfaction_survey_questions');
    }
};

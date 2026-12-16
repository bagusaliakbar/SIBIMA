<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('satisfaction_surveys', function (Blueprint $table) {
            $table->id();
            $table->string('category', 32)->index();
            $table->unsignedSmallInteger('survey_year')->index();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('respondent_name', 180);
            $table->string('respondent_identifier', 80)->nullable();
            $table->string('respondent_unit', 150)->nullable();
            $table->unsignedTinyInteger('score_reliability');
            $table->unsignedTinyInteger('score_responsiveness');
            $table->unsignedTinyInteger('score_assurance');
            $table->unsignedTinyInteger('score_empathy');
            $table->unsignedTinyInteger('score_tangibles');
            $table->text('feedback')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('satisfaction_surveys');
    }
};

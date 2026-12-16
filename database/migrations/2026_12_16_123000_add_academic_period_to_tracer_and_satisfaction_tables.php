<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tracer_study_responses', function (Blueprint $table) {
            $table->dropUnique(['nim', 'survey_year']);
            $table->index(['nim', 'survey_year']);
            $table->foreignId('academic_period_id')
                ->nullable()
                ->after('user_id')
                ->constrained('academic_periods')
                ->nullOnDelete();
            $table->index(['nim', 'academic_period_id']);
        });

        Schema::table('satisfaction_surveys', function (Blueprint $table) {
            $table->foreignId('academic_period_id')
                ->nullable()
                ->after('survey_year')
                ->constrained('academic_periods')
                ->nullOnDelete();
            $table->index(['category', 'academic_period_id']);
        });

        Schema::table('employer_satisfaction_surveys', function (Blueprint $table) {
            $table->foreignId('academic_period_id')
                ->nullable()
                ->after('token')
                ->constrained('academic_periods')
                ->nullOnDelete();
            $table->index('academic_period_id');
        });
    }

    public function down(): void
    {
        Schema::table('employer_satisfaction_surveys', function (Blueprint $table) {
            $table->dropIndex(['academic_period_id']);
            $table->dropConstrainedForeignId('academic_period_id');
        });

        Schema::table('satisfaction_surveys', function (Blueprint $table) {
            $table->dropIndex(['category', 'academic_period_id']);
            $table->dropConstrainedForeignId('academic_period_id');
        });

        Schema::table('tracer_study_responses', function (Blueprint $table) {
            $table->dropIndex(['nim', 'academic_period_id']);
            $table->dropConstrainedForeignId('academic_period_id');
            $table->dropIndex(['nim', 'survey_year']);
            $table->unique(['nim', 'survey_year']);
        });
    }
};

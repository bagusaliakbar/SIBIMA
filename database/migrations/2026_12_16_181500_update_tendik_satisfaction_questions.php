<?php

use App\Models\SatisfactionSurveyQuestion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('satisfaction_survey_questions')) {
            return;
        }

        SatisfactionSurveyQuestion::where('category', 'tendik')->delete();
        SatisfactionSurveyQuestion::ensureSeededForCategory('tendik');
    }

    public function down(): void
    {
        // Keep dynamic questions intact on rollback
    }
};

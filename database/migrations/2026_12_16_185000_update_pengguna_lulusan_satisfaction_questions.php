<?php

use App\Models\SatisfactionSurveyQuestion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('employer_satisfaction_surveys') && ! Schema::hasColumn('employer_satisfaction_surveys', 'answers')) {
            Schema::table('employer_satisfaction_surveys', function (Blueprint $table) {
                $table->json('answers')->nullable()->after('score_development');
            });
        }

        if (Schema::hasTable('satisfaction_survey_questions')) {
            SatisfactionSurveyQuestion::where('category', 'pengguna_lulusan')->delete();
            SatisfactionSurveyQuestion::ensureSeededForCategory('pengguna_lulusan');
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('employer_satisfaction_surveys') && Schema::hasColumn('employer_satisfaction_surveys', 'answers')) {
            Schema::table('employer_satisfaction_surveys', function (Blueprint $table) {
                $table->dropColumn('answers');
            });
        }
    }
};

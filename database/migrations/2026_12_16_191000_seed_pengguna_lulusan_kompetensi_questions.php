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

        SatisfactionSurveyQuestion::ensureSeededForCategory('pengguna_lulusan');
        SatisfactionSurveyQuestion::where('category', 'pengguna_lulusan_kompetensi')->delete();
        SatisfactionSurveyQuestion::ensureSeededForCategory('pengguna_lulusan_kompetensi');
    }

    public function down(): void
    {
        if (Schema::hasTable('satisfaction_survey_questions')) {
            SatisfactionSurveyQuestion::where('category', 'pengguna_lulusan_kompetensi')->delete();
        }
    }
};

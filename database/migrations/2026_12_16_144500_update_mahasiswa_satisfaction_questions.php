<?php

use App\Models\SatisfactionSurvey;
use App\Models\SatisfactionSurveyQuestion;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        SatisfactionSurveyQuestion::where('category', 'mahasiswa')
            ->whereIn('question_key', array_keys(SatisfactionSurvey::ASPECTS))
            ->delete();

        $order = 1;
        foreach (SatisfactionSurvey::MAHASISWA_ITEMS as $key => $text) {
            SatisfactionSurveyQuestion::updateOrCreate(
                [
                    'category' => 'mahasiswa',
                    'question_key' => $key,
                ],
                [
                    'section_title' => 'LAYANAN KEMAHASISWAAN',
                    'question_text' => $text,
                    'scale_options' => SatisfactionSurveyQuestion::DEFAULT_SCALE_OPTIONS,
                    'sort_order' => $order++,
                    'is_active' => true,
                ]
            );
        }
    }

    public function down(): void
    {
        // Keep dynamic questions intact on rollback
    }
};

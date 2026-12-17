<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('tracer_study_responses', 'academic_year')) {
            Schema::table('tracer_study_responses', function (Blueprint $table) {
                $table->string('academic_year', 20)->nullable()->after('survey_year');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('tracer_study_responses', 'academic_year')) {
            Schema::table('tracer_study_responses', function (Blueprint $table) {
                $table->dropColumn('academic_year');
            });
        }
    }
};

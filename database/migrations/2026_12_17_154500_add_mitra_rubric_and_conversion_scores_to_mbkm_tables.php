<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mbkm_registrations', function (Blueprint $table) {
            if (! Schema::hasColumn('mbkm_registrations', 'mitra_evaluation_criteria')) {
                $table->json('mitra_evaluation_criteria')->nullable()->after('mitra_score');
            }
            if (! Schema::hasColumn('mbkm_registrations', 'mitra_suggestion')) {
                $table->text('mitra_suggestion')->nullable()->after('mitra_evaluation_criteria');
            }
        });

        Schema::table('mbkm_course_conversions', function (Blueprint $table) {
            if (! Schema::hasColumn('mbkm_course_conversions', 'supervisor1_score')) {
                $table->decimal('supervisor1_score', 5, 2)->nullable()->after('sks');
            }
            if (! Schema::hasColumn('mbkm_course_conversions', 'supervisor2_score')) {
                $table->decimal('supervisor2_score', 5, 2)->nullable()->after('supervisor1_score');
            }
        });
    }

    public function down(): void
    {
        Schema::table('mbkm_registrations', function (Blueprint $table) {
            if (Schema::hasColumn('mbkm_registrations', 'mitra_suggestion')) {
                $table->dropColumn('mitra_suggestion');
            }
            if (Schema::hasColumn('mbkm_registrations', 'mitra_evaluation_criteria')) {
                $table->dropColumn('mitra_evaluation_criteria');
            }
        });

        Schema::table('mbkm_course_conversions', function (Blueprint $table) {
            if (Schema::hasColumn('mbkm_course_conversions', 'supervisor2_score')) {
                $table->dropColumn('supervisor2_score');
            }
            if (Schema::hasColumn('mbkm_course_conversions', 'supervisor1_score')) {
                $table->dropColumn('supervisor1_score');
            }
        });
    }
};

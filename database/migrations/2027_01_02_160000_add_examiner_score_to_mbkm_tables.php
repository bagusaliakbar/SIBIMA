<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('mbkm_course_conversions', 'examiner_score')) {
            Schema::table('mbkm_course_conversions', function (Blueprint $table) {
                $table->decimal('examiner_score', 5, 2)->nullable()->after('supervisor2_score');
            });
        }

        if (! Schema::hasColumn('mbkm_registrations', 'examiner_score')) {
            Schema::table('mbkm_registrations', function (Blueprint $table) {
                $table->decimal('examiner_score', 5, 2)->nullable()->after('mitra_score');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('mbkm_course_conversions', 'examiner_score')) {
            Schema::table('mbkm_course_conversions', function (Blueprint $table) {
                $table->dropColumn('examiner_score');
            });
        }

        if (Schema::hasColumn('mbkm_registrations', 'examiner_score')) {
            Schema::table('mbkm_registrations', function (Blueprint $table) {
                $table->dropColumn('examiner_score');
            });
        }
    }
};

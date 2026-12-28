<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('capstone_lecturers') || Schema::hasColumn('capstone_lecturers', 'course_key')) {
            return;
        }

        Schema::table('capstone_lecturers', function (Blueprint $table) {
            $table->string('course_key', 40)->nullable()->after('dosen_id');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('capstone_lecturers') || ! Schema::hasColumn('capstone_lecturers', 'course_key')) {
            return;
        }

        Schema::table('capstone_lecturers', function (Blueprint $table) {
            $table->dropColumn('course_key');
        });
    }
};

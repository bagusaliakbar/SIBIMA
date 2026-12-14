<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mbkm_mentoring_sessions', function (Blueprint $table) {
            $table->string('session_time', 20)->nullable()->after('session_date');
            $table->string('location_or_link', 255)->nullable()->after('delivery_mode');
            $table->text('student_notes')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('mbkm_mentoring_sessions', function (Blueprint $table) {
            $table->dropColumn(['session_time', 'location_or_link']);
        });
    }
};

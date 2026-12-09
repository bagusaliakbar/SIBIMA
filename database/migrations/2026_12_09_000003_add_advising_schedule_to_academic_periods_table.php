<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('academic_periods', function (Blueprint $table) {
            $table->date('advising_start_date')->nullable()->after('end_date');
            $table->date('advising_end_date')->nullable()->after('advising_start_date');
            $table->text('advising_notes')->nullable()->after('advising_end_date');
        });
    }

    public function down(): void
    {
        Schema::table('academic_periods', function (Blueprint $table) {
            $table->dropColumn(['advising_start_date', 'advising_end_date', 'advising_notes']);
        });
    }
};

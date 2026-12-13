<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mbkm_logbooks', function (Blueprint $table) {
            if (! Schema::hasColumn('mbkm_logbooks', 'start_time')) {
                $table->string('start_time', 5)->nullable()->after('log_date');
            }
            if (! Schema::hasColumn('mbkm_logbooks', 'end_time')) {
                $table->string('end_time', 5)->nullable()->after('start_time');
            }
        });
    }

    public function down(): void
    {
        Schema::table('mbkm_logbooks', function (Blueprint $table) {
            if (Schema::hasColumn('mbkm_logbooks', 'end_time')) {
                $table->dropColumn('end_time');
            }
            if (Schema::hasColumn('mbkm_logbooks', 'start_time')) {
                $table->dropColumn('start_time');
            }
        });
    }
};

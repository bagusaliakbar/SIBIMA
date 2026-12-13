<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mbkm_registrations', function (Blueprint $table) {
            if (! Schema::hasColumn('mbkm_registrations', 'supervisor2_id')) {
                $table->foreignId('supervisor2_id')
                    ->nullable()
                    ->after('supervisor_id')
                    ->constrained('users')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('mbkm_registrations', function (Blueprint $table) {
            if (Schema::hasColumn('mbkm_registrations', 'supervisor2_id')) {
                $table->dropConstrainedForeignId('supervisor2_id');
            }
        });
    }
};

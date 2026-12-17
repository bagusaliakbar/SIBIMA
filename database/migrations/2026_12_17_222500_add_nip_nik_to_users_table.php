<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'nip_nik')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('nip_nik', 50)->nullable()->after('identifier');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'nip_nik')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('nip_nik');
            });
        }
    }
};

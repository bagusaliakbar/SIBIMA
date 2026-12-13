<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mbkm_registrations', function (Blueprint $table) {
            $table->string('cv_path', 255)->nullable()->after('loa_path');
            $table->string('commitment_letter_path', 255)->nullable()->after('cv_path');
            $table->string('proposal_path', 255)->nullable()->after('commitment_letter_path');
        });
    }

    public function down(): void
    {
        Schema::table('mbkm_registrations', function (Blueprint $table) {
            $table->dropColumn(['cv_path', 'commitment_letter_path', 'proposal_path']);
        });
    }
};

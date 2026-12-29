<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('advising_sessions') && ! Schema::hasColumn('advising_sessions', 'krs_proof_path')) {
            Schema::table('advising_sessions', function (Blueprint $table) {
                $table->string('krs_proof_path')->nullable()->after('student_notes');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('advising_sessions') && Schema::hasColumn('advising_sessions', 'krs_proof_path')) {
            Schema::table('advising_sessions', function (Blueprint $table) {
                $table->dropColumn('krs_proof_path');
            });
        }
    }
};

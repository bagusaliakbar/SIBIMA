<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'github_id')) {
                $table->string('github_id', 64)->nullable()->unique()->after('google_email');
            }
            if (!Schema::hasColumn('users', 'github_email')) {
                $table->string('github_email', 255)->nullable()->after('github_id');
            }
            if (!Schema::hasColumn('users', 'github_username')) {
                $table->string('github_username', 100)->nullable()->after('github_email');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'github_id')) {
                $table->dropUnique(['github_id']);
                $table->dropColumn('github_id');
            }
            if (Schema::hasColumn('users', 'github_email')) {
                $table->dropColumn('github_email');
            }
            if (Schema::hasColumn('users', 'github_username')) {
                $table->dropColumn('github_username');
            }
        });
    }
};

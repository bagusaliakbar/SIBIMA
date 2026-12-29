<?php

use Database\Seeders\CapstoneDummyDataSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('capstone_role_interests') && Schema::hasTable('capstone_student_plots')) {
            (new CapstoneDummyDataSeeder())->run();
        }
    }

    public function down(): void
    {
        // Intentionally non-destructive: preserve user-modified Capstone plots/interests on rollback.
    }
};

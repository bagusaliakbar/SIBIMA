<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('capstone_projects', function (Blueprint $table) {
            $table->unsignedSmallInteger('group_number')->nullable()->after('academic_period_id');
            $table->string('tech_languages', 255)->nullable()->after('category');
            $table->string('tech_frameworks', 255)->nullable()->after('tech_languages');
            $table->string('tech_databases', 255)->nullable()->after('tech_frameworks');
            $table->string('tech_tools', 255)->nullable()->after('tech_databases');

            $table->index(['academic_period_id', 'group_number'], 'cp_period_group_idx');
        });
    }

    public function down(): void
    {
        Schema::table('capstone_projects', function (Blueprint $table) {
            $table->dropIndex('cp_period_group_idx');
            $table->dropColumn([
                'group_number',
                'tech_languages',
                'tech_frameworks',
                'tech_databases',
                'tech_tools',
            ]);
        });
    }
};

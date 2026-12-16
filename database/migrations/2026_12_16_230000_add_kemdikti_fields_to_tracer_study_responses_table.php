<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tracer_study_responses', function (Blueprint $table) {
            if (! Schema::hasColumn('tracer_study_responses', 'nik')) {
                $table->string('nik', 20)->nullable()->after('nim');
            }
            if (! Schema::hasColumn('tracer_study_responses', 'npwp')) {
                $table->string('npwp', 30)->nullable()->after('phone_number');
            }
            if (! Schema::hasColumn('tracer_study_responses', 'extra_answers')) {
                $table->json('extra_answers')->nullable()->after('competencies');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tracer_study_responses', function (Blueprint $table) {
            $columns = array_values(array_filter(
                ['nik', 'npwp', 'extra_answers'],
                fn (string $col) => Schema::hasColumn('tracer_study_responses', $col)
            ));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};

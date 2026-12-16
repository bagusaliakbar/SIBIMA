<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('mbkm_logbooks')) {
            return;
        }

        Schema::table('mbkm_logbooks', function (Blueprint $table) {
            if (! Schema::hasColumn('mbkm_logbooks', 'supervisor1_status')) {
                $table->string('supervisor1_status', 20)->default('pending')->after('status');
                $table->text('supervisor1_notes')->nullable()->after('supervisor1_status');
                $table->foreignId('supervisor1_reviewed_by')->nullable()->after('supervisor1_notes')->constrained('users')->nullOnDelete();
                $table->timestamp('supervisor1_reviewed_at')->nullable()->after('supervisor1_reviewed_by');
            }
            if (! Schema::hasColumn('mbkm_logbooks', 'supervisor2_status')) {
                $table->string('supervisor2_status', 20)->default('pending')->after('supervisor1_reviewed_at');
                $table->text('supervisor2_notes')->nullable()->after('supervisor2_status');
                $table->foreignId('supervisor2_reviewed_by')->nullable()->after('supervisor2_notes')->constrained('users')->nullOnDelete();
                $table->timestamp('supervisor2_reviewed_at')->nullable()->after('supervisor2_reviewed_by');
            }
        });

        DB::table('mbkm_logbooks')
            ->where('status', 'approved')
            ->update([
                'supervisor1_status' => 'approved',
                'supervisor1_notes' => DB::raw('reviewer_notes'),
                'supervisor1_reviewed_by' => DB::raw('reviewed_by'),
                'supervisor1_reviewed_at' => DB::raw('reviewed_at'),
                'supervisor2_status' => 'approved',
                'supervisor2_notes' => DB::raw('reviewer_notes'),
                'supervisor2_reviewed_by' => DB::raw('reviewed_by'),
                'supervisor2_reviewed_at' => DB::raw('reviewed_at'),
            ]);

        DB::table('mbkm_logbooks')
            ->where('status', 'revision')
            ->update([
                'supervisor1_status' => 'revision',
                'supervisor1_notes' => DB::raw('reviewer_notes'),
                'supervisor1_reviewed_by' => DB::raw('reviewed_by'),
                'supervisor1_reviewed_at' => DB::raw('reviewed_at'),
            ]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('mbkm_logbooks')) {
            return;
        }

        Schema::table('mbkm_logbooks', function (Blueprint $table) {
            foreach (['supervisor1_reviewed_by', 'supervisor2_reviewed_by'] as $fkCol) {
                if (Schema::hasColumn('mbkm_logbooks', $fkCol)) {
                    $table->dropConstrainedForeignId($fkCol);
                }
            }
            foreach ([
                'supervisor1_status',
                'supervisor1_notes',
                'supervisor1_reviewed_at',
                'supervisor2_status',
                'supervisor2_notes',
                'supervisor2_reviewed_at',
            ] as $col) {
                if (Schema::hasColumn('mbkm_logbooks', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

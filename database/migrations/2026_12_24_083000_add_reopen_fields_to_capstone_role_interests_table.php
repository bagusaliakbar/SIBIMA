<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('capstone_role_interests', function (Blueprint $table) {
            $table->boolean('is_unlocked')->default(false)->after('submitted_at');
            $table->timestamp('reopen_requested_at')->nullable()->after('is_unlocked');
            $table->text('reopen_reason')->nullable()->after('reopen_requested_at');
            $table->foreignId('unlocked_by')->nullable()->after('reopen_reason')->constrained('users')->nullOnDelete();
            $table->timestamp('unlocked_at')->nullable()->after('unlocked_by');
        });
    }

    public function down(): void
    {
        Schema::table('capstone_role_interests', function (Blueprint $table) {
            $table->dropForeign(['unlocked_by']);
            $table->dropColumn([
                'is_unlocked',
                'reopen_requested_at',
                'reopen_reason',
                'unlocked_by',
                'unlocked_at',
            ]);
        });
    }
};

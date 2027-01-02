<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('users')
            ->where('role', 'mahasiswa')
            ->where('is_active', true)
            ->whereNotNull('pddikti_status')
            ->where(function ($q) {
                $q->whereRaw('LOWER(TRIM(pddikti_status)) = ?', ['do']);
                foreach (User::WITHDRAWN_PDDIKTI_KEYWORDS as $kw) {
                    $q->orWhereRaw('LOWER(pddikti_status) LIKE ?', ['%' . $kw . '%']);
                }
            })
            ->update([
                'is_active' => false,
                'updated_at' => now(),
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Data-fix migration: cannot safely restore prior active state for withdrawn accounts.
    }
};

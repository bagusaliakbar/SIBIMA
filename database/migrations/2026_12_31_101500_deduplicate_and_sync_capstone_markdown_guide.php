<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        if (! Schema::hasTable('guidance_documents') || ! Schema::hasColumn('guidance_documents', 'markdown_content')) {
            return;
        }

        $path = base_path('docs/panduan-capstone-project.md');
        if (! is_file($path)) {
            return;
        }

        $markdown = file_get_contents($path);
        if ($markdown === false || trim($markdown) === '') {
            return;
        }

        $records = DB::table('guidance_documents')
            ->where('category', 'panduan_capstone')
            ->where('content_type', 'markdown')
            ->whereNull('file_path')
            ->orderByDesc('view_count')
            ->orderBy('id')
            ->get();

        if ($records->isEmpty()) {
            return;
        }

        $primary = $records->first();
        DB::table('guidance_documents')
            ->where('id', $primary->id)
            ->update([
                'markdown_content' => $markdown,
                'updated_at' => now(),
            ]);

        $duplicateIds = $records->slice(1)->pluck('id')->all();
        if (! empty($duplicateIds)) {
            DB::table('guidance_documents')
                ->whereIn('id', $duplicateIds)
                ->delete();
        }
    }

    public function down(): void
    {
        // Idempotent deduplication and content sync migration; no-op on rollback.
    }
};

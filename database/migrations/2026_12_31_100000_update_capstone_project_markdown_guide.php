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

        $title = 'Pedoman Pelaksanaan Capstone Project';
        $category = 'panduan_capstone';
        $now = now();

        $existing = DB::table('guidance_documents')
            ->where('category', $category)
            ->where('content_type', 'markdown')
            ->whereNull('file_path')
            ->orderByDesc('view_count')
            ->orderBy('id')
            ->first();

        if ($existing) {
            DB::table('guidance_documents')
                ->where('id', $existing->id)
                ->update([
                    'markdown_content' => $markdown,
                    'updated_at' => $now,
                ]);
        } else {
            DB::table('guidance_documents')->insert([
                'title' => $title,
                'description' => 'Buku pedoman resmi pelaksanaan Capstone Project terintegrasi (Capstone Project, APSI Lanjut, dan Workshop Pemrograman) Program Studi Sistem Informasi Fasilkom Universitas Subang.',
                'category' => $category,
                'content_type' => 'markdown',
                'markdown_content' => $markdown,
                'file_path' => null,
                'original_name' => null,
                'file_size' => null,
                'file_extension' => null,
                'download_count' => 0,
                'view_count' => 0,
                'is_active' => true,
                'uploaded_by' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        // Idempotent content sync migration; intentionally no-op on rollback.
    }
};

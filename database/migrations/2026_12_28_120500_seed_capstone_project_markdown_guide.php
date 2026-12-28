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

        if (!Schema::hasTable('guidance_documents') || !Schema::hasColumn('guidance_documents', 'markdown_content')) {
            return;
        }

        $path = base_path('docs/panduan-capstone-project.md');
        if (!is_file($path)) {
            return;
        }

        $title = 'Pedoman Pelaksanaan Capstone Project';
        $exists = DB::table('guidance_documents')->where('title', $title)->exists();
        if ($exists) {
            return;
        }

        $markdown = file_get_contents($path);
        if ($markdown === false || trim($markdown) === '') {
            return;
        }

        $now = now();
        DB::table('guidance_documents')->insert([
            'title' => $title,
            'description' => 'Buku pedoman resmi pelaksanaan Capstone Project terintegrasi (Capstone Project, APSI Lanjut, dan Workshop Pemrograman) Program Studi Sistem Informasi Fasilkom Universitas Subang.',
            'category' => 'panduan_capstone',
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

    public function down(): void
    {
        if (app()->runningUnitTests() || !Schema::hasTable('guidance_documents')) {
            return;
        }

        DB::table('guidance_documents')
            ->where('title', 'Pedoman Pelaksanaan Capstone Project')
            ->where('category', 'panduan_capstone')
            ->whereNull('file_path')
            ->delete();
    }
};

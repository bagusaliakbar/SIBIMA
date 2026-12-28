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

        $path = base_path('docs/panduan-skripsi-2026.md');
        if (!is_file($path)) {
            return;
        }

        $title = 'Panduan Penyusunan Skripsi 2026';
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
            'description' => 'Buku panduan resmi penyusunan skripsi Program Studi Sistem Informasi Fasilkom Universitas Subang Tahun 2026 (mengacu pada IS2020 & IABEE), lengkap dengan alur, tatalaksana, sistematika, format penulisan, dan 18 lampiran.',
            'category' => 'panduan_skripsi',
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
            ->where('title', 'Panduan Penyusunan Skripsi 2026')
            ->where('category', 'panduan_skripsi')
            ->whereNull('file_path')
            ->delete();
    }
};

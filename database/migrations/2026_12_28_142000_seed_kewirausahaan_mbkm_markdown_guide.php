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

        $path = base_path('docs/panduan-kewirausahaan-mbkm.md');
        if (!is_file($path)) {
            return;
        }

        $title = 'Panduan Pelaksanaan dan Evaluasi Kewirausahaan MBKM';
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
            'description' => 'Panduan resmi pelaksanaan dan evaluasi Kewirausahaan MBKM Fakultas Ilmu Komputer Universitas Subang (SK Dekan No. 188/D/FIK-US/VI/2021 & pembaruan 2025), lengkap dengan SOP, konversi 20 SKS, formulir KW-01 s.d. KW-04, format proposal, dan tata tulis laporan akhir.',
            'category' => 'panduan_mbkm',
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
            ->where('title', 'Panduan Pelaksanaan dan Evaluasi Kewirausahaan MBKM')
            ->where('category', 'panduan_mbkm')
            ->whereNull('file_path')
            ->delete();
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guidance_documents', function (Blueprint $table) {
            $table->string('content_type', 20)->default('file')->after('category');
            $table->longText('markdown_content')->nullable()->after('description');
            $table->unsignedInteger('view_count')->default(0)->after('download_count');
            $table->string('file_path')->nullable()->change();
            $table->string('original_name')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('guidance_documents', function (Blueprint $table) {
            $table->dropColumn(['content_type', 'markdown_content', 'view_count']);
            $table->string('file_path')->nullable(false)->change();
            $table->string('original_name')->nullable(false)->change();
        });
    }
};

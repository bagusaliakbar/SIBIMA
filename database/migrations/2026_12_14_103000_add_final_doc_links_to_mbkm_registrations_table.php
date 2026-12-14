<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mbkm_registrations', function (Blueprint $table) {
            if (! Schema::hasColumn('mbkm_registrations', 'video_doc_url')) {
                $table->string('video_doc_url', 500)->nullable()->after('certificate_path');
            }
            if (! Schema::hasColumn('mbkm_registrations', 'photo_doc_url')) {
                $table->string('photo_doc_url', 500)->nullable()->after('video_doc_url');
            }
            if (! Schema::hasColumn('mbkm_registrations', 'prototype_url')) {
                $table->string('prototype_url', 500)->nullable()->after('photo_doc_url');
            }
            if (! Schema::hasColumn('mbkm_registrations', 'field_score_doc_url')) {
                $table->string('field_score_doc_url', 500)->nullable()->after('prototype_url');
            }
        });
    }

    public function down(): void
    {
        Schema::table('mbkm_registrations', function (Blueprint $table) {
            foreach (['field_score_doc_url', 'prototype_url', 'photo_doc_url', 'video_doc_url'] as $col) {
                if (Schema::hasColumn('mbkm_registrations', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

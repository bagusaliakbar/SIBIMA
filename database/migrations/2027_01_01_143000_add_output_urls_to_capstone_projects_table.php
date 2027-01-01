<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('capstone_projects')) {
            return;
        }

        Schema::table('capstone_projects', function (Blueprint $table) {
            if (! Schema::hasColumn('capstone_projects', 'testing_doc_url')) {
                $table->string('testing_doc_url', 500)->nullable()->after('final_report_url');
            }
            if (! Schema::hasColumn('capstone_projects', 'user_guide_url')) {
                $table->string('user_guide_url', 500)->nullable()->after('testing_doc_url');
            }
            if (! Schema::hasColumn('capstone_projects', 'article_doc_url')) {
                $table->string('article_doc_url', 500)->nullable()->after('user_guide_url');
            }
            if (! Schema::hasColumn('capstone_projects', 'loa_doc_url')) {
                $table->string('loa_doc_url', 500)->nullable()->after('article_doc_url');
            }
            if (! Schema::hasColumn('capstone_projects', 'journal_url')) {
                $table->string('journal_url', 500)->nullable()->after('loa_doc_url');
            }
            if (! Schema::hasColumn('capstone_projects', 'partner_letter_url')) {
                $table->string('partner_letter_url', 500)->nullable()->after('journal_url');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('capstone_projects')) {
            return;
        }

        Schema::table('capstone_projects', function (Blueprint $table) {
            $cols = array_values(array_filter([
                Schema::hasColumn('capstone_projects', 'testing_doc_url') ? 'testing_doc_url' : null,
                Schema::hasColumn('capstone_projects', 'user_guide_url') ? 'user_guide_url' : null,
                Schema::hasColumn('capstone_projects', 'article_doc_url') ? 'article_doc_url' : null,
                Schema::hasColumn('capstone_projects', 'loa_doc_url') ? 'loa_doc_url' : null,
                Schema::hasColumn('capstone_projects', 'journal_url') ? 'journal_url' : null,
                Schema::hasColumn('capstone_projects', 'partner_letter_url') ? 'partner_letter_url' : null,
            ]));

            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};

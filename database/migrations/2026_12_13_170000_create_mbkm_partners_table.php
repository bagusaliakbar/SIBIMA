<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mbkm_partners', function (Blueprint $table) {
            $table->id();
            $table->string('name', 200);
            $table->string('category', 60)->default('Perusahaan/Industri');
            $table->string('city', 120)->nullable();
            $table->text('address')->nullable();
            $table->string('contact_person', 150)->nullable();
            $table->string('contact_phone', 60)->nullable();
            $table->string('contact_email', 150)->nullable();
            $table->string('mou_number', 120)->nullable();
            $table->date('mou_start_date')->nullable();
            $table->date('mou_end_date')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::table('mbkm_registrations', function (Blueprint $table) {
            $table->foreignId('mbkm_partner_id')->nullable()->after('mitra_user_id')->constrained('mbkm_partners')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('mbkm_registrations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('mbkm_partner_id');
        });
        Schema::dropIfExists('mbkm_partners');
    }
};

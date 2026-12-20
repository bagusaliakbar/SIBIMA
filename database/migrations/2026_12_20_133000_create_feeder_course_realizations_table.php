<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('feeder_course_realizations')) {
            return;
        }

        Schema::create('feeder_course_realizations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_period_id')->nullable()->constrained('academic_periods')->nullOnDelete();
            $table->string('semester_code', 10)->index();
            $table->string('id_kelas_kuliah', 80);
            $table->string('id_prodi', 80)->nullable();
            $table->string('kode_mata_kuliah', 40)->nullable();
            $table->string('nama_mata_kuliah', 255);
            $table->string('nama_kelas_kuliah', 50)->nullable();
            $table->decimal('sks_mk', 4, 1)->nullable();
            $table->string('nidn', 40)->nullable();
            $table->string('nama_dosen', 191)->nullable();
            $table->unsignedSmallInteger('rencana_minggu_pertemuan')->default(16);
            $table->unsignedSmallInteger('realisasi_minggu_pertemuan')->default(0);
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->unique(['semester_code', 'id_kelas_kuliah'], 'feeder_course_real_sem_kelas_uniq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feeder_course_realizations');
    }
};

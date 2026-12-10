<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('neo_feeder_settings', function (Blueprint $table) {
            $table->id();
            $table->string('ws_url')->default('http://feeder.unsub.ac.id:8100/ws/live2.php');
            $table->string('username')->nullable();
            $table->text('password')->nullable();
            $table->json('prodi_ids')->nullable();
            $table->boolean('is_enabled')->default(false);
            $table->timestamp('last_tested_at')->nullable();
            $table->string('last_test_status', 20)->nullable();
            $table->string('last_test_message', 500)->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->string('last_sync_summary', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('student_academic_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_period_id')->constrained('academic_periods')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->string('nim', 50)->index();
            $table->string('feeder_registrasi_id', 64)->nullable();
            $table->boolean('krs_submitted')->default(false);
            $table->unsignedSmallInteger('krs_course_count')->default(0);
            $table->unsignedSmallInteger('krs_total_sks')->default(0);
            $table->json('krs_courses')->nullable();
            $table->string('akm_status', 50)->nullable();
            $table->decimal('ips', 4, 2)->nullable();
            $table->decimal('ipk', 4, 2)->nullable();
            $table->unsignedSmallInteger('sks_semester')->nullable();
            $table->unsignedSmallInteger('sks_total')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->unique(['academic_period_id', 'student_id'], 'student_academic_snapshots_period_student_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_academic_snapshots');
        Schema::dropIfExists('neo_feeder_settings');
    }
};

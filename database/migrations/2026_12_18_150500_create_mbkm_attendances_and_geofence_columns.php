<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mbkm_partners', function (Blueprint $table) {
            if (! Schema::hasColumn('mbkm_partners', 'latitude')) {
                $table->decimal('latitude', 10, 7)->nullable()->after('address');
            }
            if (! Schema::hasColumn('mbkm_partners', 'longitude')) {
                $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            }
            if (! Schema::hasColumn('mbkm_partners', 'geofence_radius_m')) {
                $table->unsignedInteger('geofence_radius_m')->default(200)->after('longitude');
            }
        });

        Schema::table('mbkm_registrations', function (Blueprint $table) {
            if (! Schema::hasColumn('mbkm_registrations', 'attendance_mode')) {
                $table->string('attendance_mode', 20)->default('auto')->after('program_type');
            }
        });

        if (! Schema::hasTable('mbkm_attendances')) {
            Schema::create('mbkm_attendances', function (Blueprint $table) {
                $table->id();
                $table->foreignId('mbkm_registration_id')->constrained('mbkm_registrations')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
                $table->date('attendance_date');
                $table->string('status', 20)->default('present'); // present, wfh, permission, sick, absent
                $table->timestamp('check_in_at')->nullable();
                $table->decimal('check_in_lat', 10, 7)->nullable();
                $table->decimal('check_in_lng', 10, 7)->nullable();
                $table->unsignedInteger('check_in_distance_m')->nullable();
                $table->string('check_in_photo_path')->nullable();
                $table->string('check_in_location_note')->nullable();
                $table->timestamp('check_out_at')->nullable();
                $table->decimal('check_out_lat', 10, 7)->nullable();
                $table->decimal('check_out_lng', 10, 7)->nullable();
                $table->unsignedInteger('check_out_distance_m')->nullable();
                $table->string('check_out_photo_path')->nullable();
                $table->decimal('work_hours', 5, 2)->nullable();
                $table->text('notes')->nullable();
                $table->string('proof_path')->nullable();
                $table->string('verification_status', 20)->default('approved'); // approved, pending, rejected
                $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('verified_at')->nullable();
                $table->string('verification_notes', 500)->nullable();
                $table->timestamps();

                $table->unique(['mbkm_registration_id', 'attendance_date'], 'mbkm_att_reg_date_unique');
                $table->index(['student_id', 'attendance_date']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mbkm_attendances');

        Schema::table('mbkm_registrations', function (Blueprint $table) {
            if (Schema::hasColumn('mbkm_registrations', 'attendance_mode')) {
                $table->dropColumn('attendance_mode');
            }
        });

        Schema::table('mbkm_partners', function (Blueprint $table) {
            foreach (['geofence_radius_m', 'longitude', 'latitude'] as $col) {
                if (Schema::hasColumn('mbkm_partners', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

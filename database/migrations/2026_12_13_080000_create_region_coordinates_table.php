<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('region_coordinates', function (Blueprint $table) {
            $table->id();
            $table->string('region_key', 180)->unique();
            $table->string('label', 180);
            $table->string('district', 120)->nullable();
            $table->string('regency', 120)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('source', 30)->default('builtin');
            $table->timestamp('geocoded_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('region_coordinates');
    }
};

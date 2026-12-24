<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('capstone_project_validations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('capstone_project_id')->constrained('capstone_projects')->cascadeOnDelete();
            $table->foreignId('validator_id')->constrained('users')->cascadeOnDelete();
            $table->string('decision', 20);
            $table->text('notes')->nullable();
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();

            $table->unique(['capstone_project_id', 'validator_id'], 'cpv_project_validator_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('capstone_project_validations');
    }
};

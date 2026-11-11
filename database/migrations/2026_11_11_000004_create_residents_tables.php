<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resident_field_definitions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kost_id')->constrained()->cascadeOnDelete();
            $table->string('key');
            $table->string('label');
            $table->string('type')->default('text');
            $table->boolean('is_required')->default(false);
            $table->timestamps();

            $table->unique(['kost_id', 'key']);
        });

        Schema::create('residents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kost_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('full_name');
            $table->string('phone');
            $table->string('email');
            $table->timestamps();

            $table->index(['kost_id', 'email']);
            $table->index('user_id');
        });

        Schema::create('resident_field_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resident_id')->constrained()->cascadeOnDelete();
            $table->foreignId('field_definition_id')->constrained('resident_field_definitions')->cascadeOnDelete();
            $table->text('value')->nullable();
            $table->timestamps();

            $table->unique(['resident_id', 'field_definition_id'], 'resident_field_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resident_field_values');
        Schema::dropIfExists('residents');
        Schema::dropIfExists('resident_field_definitions');
    }
};

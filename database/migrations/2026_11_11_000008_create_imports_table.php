<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('imports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kost_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind');
            $table->string('original_name');
            $table->string('stored_path');
            $table->string('status')->default('uploaded');
            $table->text('error_note')->nullable();
            $table->timestamps();

            $table->index(['kost_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('imports');
    }
};

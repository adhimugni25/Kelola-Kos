<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_channels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kost_id')->nullable()->constrained('kosts')->cascadeOnDelete();
            $table->string('type');
            $table->string('label');
            $table->string('provider')->nullable();
            $table->string('account_name')->nullable();
            $table->string('account_number')->nullable();
            $table->text('instructions')->nullable();
            $table->string('qr_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['kost_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_channels');
    }
};

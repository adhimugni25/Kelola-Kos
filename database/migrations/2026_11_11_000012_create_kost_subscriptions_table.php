<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kost_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kost_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_order_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('plan_months');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status')->default('active');
            $table->timestamps();

            $table->index(['kost_id', 'ends_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kost_subscriptions');
    }
};

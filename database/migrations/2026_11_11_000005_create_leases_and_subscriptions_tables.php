<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kost_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resident_id')->constrained()->cascadeOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedInteger('duration_months');
            $table->string('pay_mode');
            $table->string('status')->default('pending');
            $table->timestamps();

            $table->index(['kost_id', 'status']);
            $table->index(['room_id', 'status']);
        });

        Schema::create('service_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kost_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resident_id')->constrained()->cascadeOnDelete();
            $table->foreignId('personal_service_id')->constrained()->cascadeOnDelete();
            $table->date('start_month');
            $table->date('end_month')->nullable();
            $table->timestamps();

            $table->unique(['resident_id', 'personal_service_id', 'start_month'], 'subscription_unique');
            $table->index(['kost_id', 'start_month', 'end_month'], 'subscription_period_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_subscriptions');
        Schema::dropIfExists('leases');
    }
};

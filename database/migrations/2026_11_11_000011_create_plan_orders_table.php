<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plan_orders', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->unique();
            $table->unsignedInteger('plan_months');
            $table->string('plan_label');
            $table->unsignedBigInteger('amount');
            $table->string('full_name');
            $table->string('email');
            $table->string('phone', 40);
            $table->string('kost_name');
            $table->text('kost_address');
            $table->text('note')->nullable();
            $table->foreignId('payment_channel_id')->nullable()->constrained()->nullOnDelete();
            $table->string('method')->nullable();
            $table->string('proof_path')->nullable();
            $table->string('status')->default('pending_payment');
            $table->string('reject_reason')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('kost_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_orders');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();        // removed foreign constraint
            $table->unsignedBigInteger('booking_id')->nullable();     // removed foreign constraint
            $table->string('stripe_payment_intent_id');
            $table->string('stripe_customer_id')->nullable();
            $table->string('amount');
            $table->string('currency')->default('usd');
            $table->string('status')->default('pending');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};

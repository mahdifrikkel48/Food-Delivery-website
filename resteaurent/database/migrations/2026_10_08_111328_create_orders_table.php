<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
{
    Schema::create('orders', function (Blueprint $table) {
        $table->id();
        $table->string('reference')->unique();
        $table->string('customer_name');
        $table->string('phone');
        $table->string('address');
        $table->date('delivery_date');
        $table->time('delivery_time');
        $table->text('notes')->nullable();
        $table->string('payment_method');
        $table->string('payment_status')->default('pending');
        $table->string('card_last4', 4)->nullable();
        $table->string('status')->default('pending');
        $table->decimal('total', 8, 2);
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};

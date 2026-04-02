<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tiktok_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tiktok_shop_id')->constrained()->cascadeOnDelete();
            $table->string('order_id');
            $table->string('status')->nullable();
            $table->string('buyer_name')->nullable();
            $table->string('currency', 10)->nullable();
            $table->decimal('total_amount', 14, 2)->nullable();
            $table->json('raw')->nullable();
            $table->timestamps();
            $table->unique(['tiktok_shop_id', 'order_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tiktok_orders');
    }
};

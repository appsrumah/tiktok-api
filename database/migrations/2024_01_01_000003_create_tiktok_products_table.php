<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tiktok_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tiktok_shop_id')->constrained()->cascadeOnDelete();
            $table->string('product_id');
            $table->string('status')->nullable();
            $table->string('title')->nullable();
            $table->json('raw')->nullable();
            $table->timestamps();
            $table->unique(['tiktok_shop_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tiktok_products');
    }
};

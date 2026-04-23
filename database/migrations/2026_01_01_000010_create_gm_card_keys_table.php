<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gm_card_keys', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id')->comment('所属商品');
            $table->string('card_key', 500)->comment('卡密内容');
            $table->string('status', 10)->default('unused')->comment('状态：unused/used/voided');
            $table->unsignedBigInteger('order_id')->nullable()->comment('使用该卡密的订单ID');
            $table->timestamp('used_at')->nullable()->comment('使用时间');
            $table->timestamps();

            $table->unique(['product_id', 'card_key']);
            $table->index(['product_id', 'status']);
            $table->index('order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gm_card_keys');
    }
};

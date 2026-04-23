<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gm_promotions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('referrer_id')->comment('推广者用户ID');
            $table->unsignedBigInteger('referee_id')->comment('被推广用户ID');
            $table->unsignedBigInteger('order_id')->nullable()->comment('关联订单ID');
            $table->decimal('reward_amount', 10, 2)->default(0.00)->comment('奖励金额');
            $table->timestamp('created_at')->nullable();

            $table->index('referrer_id');
            $table->index('referee_id');
            $table->index('order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gm_promotions');
    }
};

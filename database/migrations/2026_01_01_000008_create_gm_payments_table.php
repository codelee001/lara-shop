<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gm_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id')->comment('关联订单');
            $table->string('trade_no', 64)->unique()->comment('第三方流水号');
            $table->decimal('amount', 10, 2)->comment('支付金额');
            $table->string('channel', 20)->comment('支付渠道');
            $table->string('status', 20)->default('pending')->comment('支付状态');
            $table->json('callback_data')->nullable()->comment('回调原始数据');
            $table->timestamp('paid_at')->nullable()->comment('支付成功时间');
            $table->timestamps();

            $table->index('order_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gm_payments');
    }
};

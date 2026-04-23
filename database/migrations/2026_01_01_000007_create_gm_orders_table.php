<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gm_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_no', 32)->unique()->comment('订单号');
            $table->unsignedBigInteger('station_id')->comment('所属分站');
            $table->unsignedBigInteger('user_id')->nullable()->comment('下单用户，游客为null');
            $table->unsignedBigInteger('product_id')->comment('商品ID');
            $table->unsignedInteger('quantity')->default(1)->comment('购买数量');
            $table->decimal('unit_price', 10, 4)->comment('下单时单价');
            $table->decimal('total_amount', 10, 2)->comment('订单总金额');
            $table->string('status', 20)->default('pending')->comment('订单状态');
            $table->string('payment_method', 20)->nullable()->comment('支付方式');
            $table->string('contact', 100)->nullable()->comment('联系方式（游客下单时填写）');
            $table->json('params')->nullable()->comment('下单参数');
            $table->text('delivery_content')->nullable()->comment('发货内容（卡密等）');
            $table->string('supplier_order_id', 100)->nullable()->comment('供应商订单ID');
            $table->text('fail_reason')->nullable()->comment('失败原因');
            $table->timestamp('paid_at')->nullable()->comment('支付时间');
            $table->timestamp('completed_at')->nullable()->comment('完成时间');
            $table->timestamps();

            $table->index(['station_id', 'status']);
            $table->index(['user_id', 'status']);
            $table->index('product_id');
            $table->index('status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gm_orders');
    }
};

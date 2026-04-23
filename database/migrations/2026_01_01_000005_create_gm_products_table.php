<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gm_products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('category_id')->comment('所属分类');
            $table->string('name', 200)->comment('商品名称');
            $table->text('description')->nullable()->comment('商品描述');
            $table->decimal('base_price', 10, 4)->default(0.0000)->comment('全局基础价格');
            $table->unsignedInteger('min_quantity')->default(1)->comment('最小购买数量');
            $table->unsignedInteger('max_quantity')->default(0)->comment('最大购买数量，0=不限');
            $table->string('product_type', 20)->default('self_operated')->comment('商品类型：self_operated/api_connected/card_key');
            $table->boolean('is_active')->default(true)->comment('是否上架');
            $table->unsignedBigInteger('api_supplier_id')->nullable()->comment('API供应商ID');
            $table->string('supplier_product_id', 100)->nullable()->comment('供应商商品ID');
            $table->json('params_config')->nullable()->comment('下单参数配置');
            $table->unsignedInteger('sort_order')->default(10)->comment('排序权重');
            $table->timestamps();

            $table->index(['category_id', 'is_active']);
            $table->index('product_type');
            $table->index('api_supplier_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gm_products');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gm_price_templates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('station_id')->comment('所属分站');
            $table->string('name', 100)->comment('模板名称');
            $table->string('mode', 20)->default('multiplier')->comment('定价模式：multiplier/fixed');
            $table->decimal('multiplier', 8, 4)->default(1.0000)->comment('倍数系数（mode=multiplier时有效）');
            $table->boolean('is_default')->default(false)->comment('是否为该分站的默认倍数模板');
            $table->timestamps();

            $table->index(['station_id', 'mode']);
            $table->index(['station_id', 'is_default']);
        });

        Schema::create('gm_price_template_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('template_id')->comment('所属价格模板');
            $table->unsignedBigInteger('product_id')->comment('商品ID');
            $table->decimal('fixed_price', 10, 4)->comment('固定售价');
            $table->timestamps();

            $table->unique(['template_id', 'product_id']);
            $table->index('product_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gm_price_template_items');
        Schema::dropIfExists('gm_price_templates');
    }
};

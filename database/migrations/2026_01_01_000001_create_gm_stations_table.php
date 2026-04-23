<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gm_stations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('domain', 100)->unique()->comment('绑定域名');
            $table->string('theme', 64)->default('default')->comment('前端主题');
            $table->boolean('is_active')->default(true)->comment('是否启用');
            $table->json('seo_config')->nullable()->comment('SEO配置：title/keywords/description');
            $table->json('payment_config')->nullable()->comment('支付渠道配置');
            $table->decimal('checkin_reward', 10, 2)->default(0.02)->comment('签到奖励金额');
            $table->decimal('promotion_rate', 8, 4)->default(0.0000)->comment('推广奖励比例 0~1');
            $table->boolean('enforce_min_price')->default(true)->comment('是否强制最低价格保护');
            $table->timestamps();

            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gm_stations');
    }
};

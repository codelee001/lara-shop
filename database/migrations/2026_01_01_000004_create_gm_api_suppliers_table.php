<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gm_api_suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->comment('供应商名称');
            $table->string('api_url', 255)->comment('API 接口地址');
            $table->string('api_key', 255)->comment('API 密钥');
            $table->unsignedSmallInteger('timeout_seconds')->default(30)->comment('请求超时秒数');
            $table->unsignedTinyInteger('max_retries')->default(3)->comment('最大重试次数');
            $table->unsignedInteger('fail_count')->default(0)->comment('连续失败次数');
            $table->unsignedInteger('fail_threshold')->default(10)->comment('告警阈值');
            $table->boolean('is_active')->default(true)->comment('是否启用');
            $table->timestamps();

            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gm_api_suppliers');
    }
};

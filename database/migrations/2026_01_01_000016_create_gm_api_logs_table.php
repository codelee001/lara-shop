<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gm_api_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('supplier_id')->comment('供应商ID');
            $table->unsignedBigInteger('order_id')->nullable()->comment('关联订单ID');
            $table->string('method', 10)->default('POST')->comment('HTTP方法');
            $table->string('url', 500)->comment('请求URL');
            $table->json('request_data')->nullable()->comment('请求数据');
            $table->json('response_data')->nullable()->comment('响应数据');
            $table->unsignedSmallInteger('http_status')->nullable()->comment('HTTP状态码');
            $table->unsignedInteger('duration_ms')->nullable()->comment('请求耗时（毫秒）');
            $table->timestamp('created_at')->nullable();

            $table->index(['supplier_id', 'created_at']);
            $table->index('order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gm_api_logs');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gm_admin_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->comment('操作管理员ID');
            $table->string('action', 100)->comment('操作类型');
            $table->text('description')->nullable()->comment('操作描述');
            $table->string('ip_address', 45)->nullable()->comment('操作IP');
            $table->json('context')->nullable()->comment('操作上下文数据');
            $table->timestamp('created_at')->nullable();

            $table->index(['user_id', 'action']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gm_admin_logs');
    }
};

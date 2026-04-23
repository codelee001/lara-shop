<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gm_tickets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('station_id')->comment('所属分站');
            $table->unsignedBigInteger('user_id')->comment('提交用户');
            $table->unsignedBigInteger('order_id')->comment('关联订单');
            $table->string('subject', 200)->comment('工单主题');
            $table->string('status', 20)->default('open')->comment('状态：open/replied/closed');
            $table->timestamps();

            $table->index(['station_id', 'status']);
            $table->index('user_id');
            $table->index('order_id');
        });

        Schema::create('gm_ticket_replies', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ticket_id')->comment('所属工单');
            $table->unsignedBigInteger('user_id')->nullable()->comment('回复用户（管理员回复时可为null）');
            $table->boolean('is_admin')->default(false)->comment('是否为管理员回复');
            $table->text('content')->comment('回复内容');
            $table->timestamp('created_at')->nullable();

            $table->index('ticket_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gm_ticket_replies');
        Schema::dropIfExists('gm_tickets');
    }
};

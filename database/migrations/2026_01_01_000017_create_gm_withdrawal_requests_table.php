<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gm_withdrawal_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->comment('申请用户');
            $table->unsignedBigInteger('station_id')->comment('所属分站');
            $table->decimal('amount', 10, 2)->comment('申请提现金额');
            $table->string('status', 20)->default('pending')->comment('状态：pending/approved/rejected');
            $table->string('account_info', 500)->comment('收款账户信息（JSON字符串）');
            $table->text('reject_reason')->nullable()->comment('拒绝原因');
            $table->timestamp('reviewed_at')->nullable()->comment('审核时间');
            $table->timestamps();

            $table->index(['station_id', 'status']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gm_withdrawal_requests');
    }
};

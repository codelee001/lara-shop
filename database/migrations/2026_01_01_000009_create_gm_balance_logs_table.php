<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gm_balance_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->comment('用户ID');
            $table->decimal('amount', 10, 2)->comment('变动金额（正=增加，负=减少）');
            $table->decimal('balance_after', 10, 2)->comment('变动后余额');
            $table->string('type', 30)->comment('变动类型');
            $table->string('description', 255)->nullable()->comment('变动说明');
            $table->unsignedBigInteger('related_id')->nullable()->comment('关联记录ID');
            $table->string('related_type', 50)->nullable()->comment('关联记录类型');
            $table->timestamp('created_at')->nullable();

            $table->index(['user_id', 'type']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gm_balance_logs');
    }
};

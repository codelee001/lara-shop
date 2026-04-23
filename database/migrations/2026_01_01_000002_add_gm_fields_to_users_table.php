<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('station_id')->nullable()->after('id')->comment('所属分站');
            $table->decimal('balance', 10, 2)->default(0.00)->after('remember_token')->comment('可用余额');
            $table->decimal('frozen_balance', 10, 2)->default(0.00)->after('balance')->comment('冻结余额（提现中）');
            $table->unsignedBigInteger('referrer_id')->nullable()->after('frozen_balance')->comment('推广者用户ID');
            $table->string('contact', 100)->nullable()->after('referrer_id')->comment('联系方式（手机/邮箱）');
            $table->boolean('is_banned')->default(false)->after('contact')->comment('是否封禁');
            $table->boolean('is_super_admin')->default(false)->after('is_banned')->comment('是否超级管理员');

            $table->index('station_id');
            $table->index('referrer_id');
            $table->index('is_banned');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['station_id']);
            $table->dropIndex(['referrer_id']);
            $table->dropIndex(['is_banned']);
            $table->dropColumn([
                'station_id',
                'balance',
                'frozen_balance',
                'referrer_id',
                'contact',
                'is_banned',
                'is_super_admin',
            ]);
        });
    }
};

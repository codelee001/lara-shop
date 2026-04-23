<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gm_categories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('station_id')->comment('所属分站');
            $table->string('name', 100)->comment('分类名称');
            $table->unsignedInteger('sort_order')->default(10)->comment('排序权重，越小越靠前');
            $table->boolean('is_active')->default(true)->comment('是否启用');
            $table->timestamps();

            $table->index(['station_id', 'is_active']);
            $table->index('sort_order');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gm_categories');
    }
};

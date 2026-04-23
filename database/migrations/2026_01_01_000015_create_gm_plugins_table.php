<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gm_plugins', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique()->comment('插件标识名');
            $table->string('class_name', 255)->comment('插件类全名');
            $table->boolean('is_active')->default(false)->comment('是否启用');
            $table->json('config')->nullable()->comment('插件配置');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gm_plugins');
    }
};

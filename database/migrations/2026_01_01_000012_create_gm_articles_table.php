<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gm_articles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('station_id')->comment('所属分站');
            $table->string('title', 200)->comment('文章标题');
            $table->string('slug', 255)->comment('SEO友好URL');
            $table->longText('content')->nullable()->comment('文章内容');
            $table->string('category', 100)->nullable()->comment('文章分类');
            $table->string('seo_keywords', 255)->nullable()->comment('SEO关键词');
            $table->string('seo_description', 500)->nullable()->comment('SEO描述');
            $table->boolean('is_published')->default(false)->comment('是否发布');
            $table->boolean('is_deleted')->default(false)->comment('是否软删除（返回410）');
            $table->timestamp('published_at')->nullable()->comment('发布时间');
            $table->timestamps();

            $table->unique(['station_id', 'slug']);
            $table->index(['station_id', 'is_published', 'is_deleted']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gm_articles');
    }
};

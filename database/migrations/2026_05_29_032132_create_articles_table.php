<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->comment('作者ID');
            $table->string('title')->comment('标题');
            $table->string('slug')->unique()->nullable()->comment('URL别名');
            $table->string('cover')->nullable()->comment('封面图');
            $table->text('summary')->nullable()->comment('摘要');
            $table->longText('content')->comment('正文(Markdown)');
            $table->longText('content_html')->nullable()->comment('正文(HTML渲染)');
            $table->string('category')->nullable()->comment('分类');
            $table->string('tags')->nullable()->comment('标签，逗号分隔');
            $table->tinyInteger('status')->default(1)->comment('状态:1发布,0草稿');
            $table->unsignedInteger('views')->default(0)->comment('浏览次数');
            $table->timestamp('published_at')->nullable()->comment('发布时间');
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('articles');
    }
};

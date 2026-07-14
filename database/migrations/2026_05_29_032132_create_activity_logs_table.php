<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->comment('操作用户ID');
            $table->string('username')->nullable()->comment('操作用户名');
            $table->string('action')->comment('操作行为，如:create,update,delete');
            $table->string('module')->nullable()->comment('操作模块');
            $table->text('description')->nullable()->comment('操作描述');
            $table->string('ip')->nullable()->comment('IP地址');
            $table->text('user_agent')->nullable()->comment('浏览器信息');
            $table->json('old_data')->nullable()->comment('变更前数据');
            $table->json('new_data')->nullable()->comment('变更后数据');
            $table->timestamps();

            $table->index('user_id');
            $table->index('module');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};

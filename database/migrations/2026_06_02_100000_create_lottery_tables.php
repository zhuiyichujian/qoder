<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 奖品表
        Schema::create('prizes', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->comment('奖品名称');
            $table->string('image', 255)->nullable()->comment('奖品图片');
            $table->unsignedInteger('total')->comment('奖品总数');
            $table->unsignedInteger('remaining')->comment('剩余数量');
            $table->unsignedInteger('probability')->default(0)->comment('中奖权重');
            $table->boolean('is_active')->default(true)->comment('是否启用');
            $table->unsignedTinyInteger('sort')->default(0)->comment('排序');
            $table->timestamps();
        });

        // 抽奖记录表
        Schema::create('lottery_records', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->unsignedBigInteger('prize_id')->nullable()->index();
            $table->string('prize_name', 100)->nullable();
            $table->boolean('is_winner')->default(false)->comment('是否中奖');
            $table->string('ip', 45)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lottery_records');
        Schema::dropIfExists('prizes');
    }
};

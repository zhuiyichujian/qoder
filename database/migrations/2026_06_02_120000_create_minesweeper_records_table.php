<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('minesweeper_records', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->index()->comment('玩家ID，未登录为null');
            $table->string('player_name', 50)->nullable()->comment('玩家昵称');
            $table->string('difficulty', 16)->comment('难度: easy/medium/hard');
            $table->unsignedSmallInteger('rows')->comment('行数');
            $table->unsignedSmallInteger('cols')->comment('列数');
            $table->unsignedSmallInteger('mines')->comment('地雷数');
            $table->unsignedInteger('duration')->comment('用时（秒）');
            $table->unsignedInteger('score')->default(0)->comment('得分');
            $table->boolean('is_win')->default(false)->comment('是否胜利');
            $table->string('ip', 45)->nullable();
            $table->timestamps();

            $table->index(['difficulty', 'is_win', 'score']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('minesweeper_records');
    }
};

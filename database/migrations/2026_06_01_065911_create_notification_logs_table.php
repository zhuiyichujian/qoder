<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_logs', function (Blueprint $table) {
            $table->id();
            $table->string('type', 32)->default('email')->comment('通知类型: email/sms/system');
            $table->string('to')->comment('接收人');
            $table->string('subject')->nullable()->comment('主题');
            $table->text('content')->nullable()->comment('内容');
            $table->string('status', 16)->default('pending')->comment('pending/processing/success/failed');
            $table->text('error')->nullable()->comment('失败原因');
            $table->integer('attempts')->default(0)->comment('尝试次数');
            $table->timestamp('processed_at')->nullable()->comment('处理时间');
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_logs');
    }
};

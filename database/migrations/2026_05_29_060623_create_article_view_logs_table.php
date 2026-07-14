<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('article_view_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained()->onDelete('cascade');
            $table->string('ip', 45);
            $table->string('user_agent', 500)->nullable();
            $table->string('referer', 500)->nullable();
            $table->date('viewed_date');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['article_id', 'viewed_date']);
            $table->index('viewed_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_view_logs');
    }
};

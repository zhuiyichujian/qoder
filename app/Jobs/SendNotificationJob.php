<?php

namespace App\Jobs;

use App\Models\NotificationLog;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendNotificationJob implements ShouldQueue
{
    use Queueable;

    /**
     * 任务最大尝试次数
     */
    public int $tries = 3;

    /**
     * 失败前的最大执行时长（秒）
     */
    public int $timeout = 60;

    /**
     * 重试之间等待的秒数
     */
    public int $backoff = 5;

    public function __construct(
        public int $logId,
    ) {}

    public function handle(): void
    {
        $log = NotificationLog::find($this->logId);
        if (!$log) {
            Log::warning("NotificationLog #{$this->logId} not found, skip job.");
            return;
        }

        $log->update([
            'status'   => NotificationLog::STATUS_PROCESSING,
            'attempts' => $log->attempts + 1,
        ]);

        try {
            match ($log->type) {
                'email'  => $this->sendEmail($log),
                'sms'    => $this->sendSms($log),
                'system' => $this->sendSystem($log),
                default  => throw new \InvalidArgumentException("不支持的通知类型: {$log->type}"),
            };

            $log->update([
                'status'       => NotificationLog::STATUS_SUCCESS,
                'processed_at' => now(),
                'error'        => null,
            ]);

            Log::info("通知发送成功 #{$log->id} type={$log->type} to={$log->to}");
        } catch (Throwable $e) {
            $log->update([
                'status'       => NotificationLog::STATUS_FAILED,
                'error'        => $e->getMessage(),
                'processed_at' => now(),
            ]);
            Log::error("通知发送失败 #{$log->id}: {$e->getMessage()}");
            throw $e;
        }
    }

    private function sendEmail(NotificationLog $log): void
    {
        // 演示：使用 Laravel Mail（默认 log driver 会写入 storage/logs/laravel.log）
        Mail::raw($log->content ?? '', function ($message) use ($log) {
            $message->to($log->to)
                    ->subject($log->subject ?? '系统通知');
        });
    }

    private function sendSms(NotificationLog $log): void
    {
        // 演示：实际项目中接入短信服务商
        Log::channel('single')->info("[SMS] to={$log->to} content={$log->content}");
        // 模拟耗时
        usleep(200_000);
    }

    private function sendSystem(NotificationLog $log): void
    {
        // 演示：站内通知
        Log::channel('single')->info("[System] to={$log->to} subject={$log->subject} content={$log->content}");
        usleep(100_000);
    }

    public function failed(Throwable $exception): void
    {
        $log = NotificationLog::find($this->logId);
        if ($log) {
            $log->update([
                'status' => NotificationLog::STATUS_FAILED,
                'error'  => '任务最终失败: ' . $exception->getMessage(),
            ]);
        }
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendNotificationJob;
use App\Models\NotificationLog;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Throwable;

class QueueController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:queue.manage'),
        ];
    }
    public function index(Request $request)
    {
        // 通知日志列表
        $status = $request->input('status', '');
        $type = $request->input('type', '');

        $query = NotificationLog::query()->latest('id');
        if ($status) {
            $query->where('status', $status);
        }
        if ($type) {
            $query->where('type', $type);
        }
        $logs = $query->paginate(15)->withQueryString();

        // 状态统计
        $stats = [
            'total'      => NotificationLog::count(),
            'pending'    => NotificationLog::where('status', 'pending')->count(),
            'processing' => NotificationLog::where('status', 'processing')->count(),
            'success'    => NotificationLog::where('status', 'success')->count(),
            'failed'     => NotificationLog::where('status', 'failed')->count(),
        ];

        // 失败任务表
        $failedJobs = DB::table('failed_jobs')->latest('failed_at')->limit(10)->get();

        // RabbitMQ 队列信息（通过 management API）
        $rabbitInfo = $this->getRabbitMQInfo();

        return view('admin.queue.index', compact(
            'logs', 'stats', 'failedJobs', 'rabbitInfo', 'status', 'type'
        ));
    }

    public function dispatch(Request $request)
    {
        $request->validate([
            'type'    => 'required|in:email,sms,system',
            'to'      => 'required|string|max:255',
            'subject' => 'nullable|string|max:255',
            'content' => 'required|string',
            'count'   => 'nullable|integer|min:1|max:100',
        ]);

        $count = (int) ($request->input('count', 1));
        $created = 0;

        for ($i = 0; $i < $count; $i++) {
            $log = NotificationLog::create([
                'type'    => $request->type,
                'to'      => $request->to,
                'subject' => $count > 1 ? "{$request->subject} #" . ($i + 1) : $request->subject,
                'content' => $request->content,
                'status'  => NotificationLog::STATUS_PENDING,
            ]);
            SendNotificationJob::dispatch($log->id)->onQueue('default');
            $created++;
        }

        return back()->with('success', "已投递 {$created} 个通知任务到 RabbitMQ");
    }

    public function retry(Request $request)
    {
        $request->validate(['id' => 'required|integer']);
        $log = NotificationLog::findOrFail($request->id);
        $log->update([
            'status' => NotificationLog::STATUS_PENDING,
            'error'  => null,
        ]);
        SendNotificationJob::dispatch($log->id)->onQueue('default');

        return back()->with('success', "已重新投递任务 #{$log->id}");
    }

    public function destroy(Request $request)
    {
        $request->validate(['id' => 'required|integer']);
        NotificationLog::where('id', $request->id)->delete();
        return back()->with('success', '已删除通知日志');
    }

    public function clearFailed()
    {
        DB::table('failed_jobs')->truncate();
        return back()->with('success', '已清空失败任务');
    }

    private function getRabbitMQInfo(): array
    {
        $host = env('RABBITMQ_HOST', '127.0.0.1');
        $user = env('RABBITMQ_USER', 'guest');
        $pass = env('RABBITMQ_PASSWORD', 'guest');
        $apiPort = env('RABBITMQ_API_PORT', 15672);

        $info = [
            'connected' => false,
            'host'      => $host,
            'port'      => env('RABBITMQ_PORT', 5672),
            'queues'    => [],
            'overview'  => null,
            'error'     => null,
        ];

        try {
            $base = "http://{$host}:{$apiPort}/api";

            $overview = Http::withBasicAuth($user, $pass)
                ->timeout(3)
                ->get("{$base}/overview");

            if ($overview->successful()) {
                $info['connected'] = true;
                $info['overview'] = $overview->json();

                $queues = Http::withBasicAuth($user, $pass)
                    ->timeout(3)
                    ->get("{$base}/queues");

                if ($queues->successful()) {
                    $info['queues'] = collect($queues->json())->map(fn($q) => [
                        'name'      => $q['name'] ?? '',
                        'vhost'     => $q['vhost'] ?? '/',
                        'messages'  => $q['messages'] ?? 0,
                        'ready'     => $q['messages_ready'] ?? 0,
                        'unacked'   => $q['messages_unacknowledged'] ?? 0,
                        'consumers' => $q['consumers'] ?? 0,
                        'state'     => $q['state'] ?? 'unknown',
                    ])->toArray();
                }
            } else {
                $info['error'] = "无法访问 Management API (HTTP {$overview->status()})";
            }
        } catch (Throwable $e) {
            $info['error'] = $e->getMessage();
        }

        return $info;
    }
}

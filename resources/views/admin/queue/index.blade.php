@extends('admin.layouts.app')
@section('title', '队列管理')
@section('page-title', '队列管理 (RabbitMQ)')

@section('content')
<!-- RabbitMQ 服务状态 -->
<div class="card mb-4">
    <div class="card-header d-flex align-items-center justify-content-between">
        <span>
            <i class="bi bi-hdd-network me-2 text-primary"></i>RabbitMQ 服务
            @if($rabbitInfo['connected'])
                <span class="badge bg-success ms-2"><i class="bi bi-check-circle"></i> 已连接</span>
            @else
                <span class="badge bg-danger ms-2"><i class="bi bi-x-circle"></i> 未连接</span>
            @endif
        </span>
        <small class="text-muted">{{ $rabbitInfo['host'] }}:{{ $rabbitInfo['port'] }}</small>
    </div>
    <div class="card-body">
        @if($rabbitInfo['connected'] && $rabbitInfo['overview'])
            @php $ov = $rabbitInfo['overview']; @endphp
            <div class="row g-3 mb-3">
                <div class="col-md-3">
                    <div class="small text-muted">RabbitMQ 版本</div>
                    <div class="fw-500">{{ $ov['rabbitmq_version'] ?? '-' }}</div>
                </div>
                <div class="col-md-3">
                    <div class="small text-muted">Erlang 版本</div>
                    <div class="fw-500">{{ $ov['erlang_version'] ?? '-' }}</div>
                </div>
                <div class="col-md-3">
                    <div class="small text-muted">总消息数</div>
                    <div class="fw-500">{{ $ov['queue_totals']['messages'] ?? 0 }}</div>
                </div>
                <div class="col-md-3">
                    <div class="small text-muted">就绪/未确认</div>
                    <div class="fw-500">{{ $ov['queue_totals']['messages_ready'] ?? 0 }} / {{ $ov['queue_totals']['messages_unacknowledged'] ?? 0 }}</div>
                </div>
            </div>

            @if(count($rabbitInfo['queues']) > 0)
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead>
                            <tr>
                                <th>队列名</th>
                                <th width="80">VHost</th>
                                <th width="100">总消息</th>
                                <th width="100">就绪</th>
                                <th width="100">未确认</th>
                                <th width="100">消费者</th>
                                <th width="100">状态</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($rabbitInfo['queues'] as $q)
                                <tr>
                                    <td><code>{{ $q['name'] }}</code></td>
                                    <td>{{ $q['vhost'] }}</td>
                                    <td>{{ $q['messages'] }}</td>
                                    <td>{{ $q['ready'] }}</td>
                                    <td>{{ $q['unacked'] }}</td>
                                    <td>
                                        @if($q['consumers'] > 0)
                                            <span class="badge bg-success">{{ $q['consumers'] }}</span>
                                        @else
                                            <span class="badge bg-secondary">0</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($q['state'] === 'running')
                                            <span class="badge bg-success">运行中</span>
                                        @else
                                            <span class="badge bg-warning">{{ $q['state'] }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="text-muted small">暂无队列</div>
            @endif
        @else
            <div class="alert alert-warning mb-0">
                <i class="bi bi-exclamation-triangle me-1"></i>
                无法连接 RabbitMQ Management API
                @if($rabbitInfo['error'])
                    <br><small class="text-muted">{{ $rabbitInfo['error'] }}</small>
                @endif
                <br><small class="text-muted">如未启动 worker，可执行：<code>php artisan rabbitmq:consume</code> 或 <code>php artisan queue:work rabbitmq</code></small>
            </div>
        @endif
    </div>
</div>

<!-- 状态统计 -->
<div class="row g-3 mb-4">
    @php
        $cards = [
            ['label' => '总数', 'value' => $stats['total'], 'color' => 'primary', 'icon' => 'envelope'],
            ['label' => '待处理', 'value' => $stats['pending'], 'color' => 'warning', 'icon' => 'hourglass-split'],
            ['label' => '处理中', 'value' => $stats['processing'], 'color' => 'info', 'icon' => 'arrow-repeat'],
            ['label' => '成功', 'value' => $stats['success'], 'color' => 'success', 'icon' => 'check-circle'],
            ['label' => '失败', 'value' => $stats['failed'], 'color' => 'danger', 'icon' => 'x-circle'],
        ];
    @endphp
    @foreach($cards as $c)
        <div class="col">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted small mb-1">{{ $c['label'] }}</div>
                            <div class="fs-4 fw-bold text-{{ $c['color'] }}">{{ $c['value'] }}</div>
                        </div>
                        <div class="rounded-circle bg-{{ $c['color'] }} bg-opacity-10 p-3">
                            <i class="bi bi-{{ $c['icon'] }} fs-4 text-{{ $c['color'] }}"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<!-- 投递测试 + 通知日志 -->
<div class="card mb-4">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
        <span><i class="bi bi-list-task me-2 text-primary"></i>通知任务日志</span>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#dispatchModal">
                <i class="bi bi-send me-1"></i>投递测试任务
            </button>
            <form method="GET" class="d-flex gap-2">
                <select name="type" class="form-select form-select-sm" style="width:120px">
                    <option value="">全部类型</option>
                    <option value="email" {{ $type == 'email' ? 'selected' : '' }}>email</option>
                    <option value="sms" {{ $type == 'sms' ? 'selected' : '' }}>sms</option>
                    <option value="system" {{ $type == 'system' ? 'selected' : '' }}>system</option>
                </select>
                <select name="status" class="form-select form-select-sm" style="width:130px">
                    <option value="">全部状态</option>
                    <option value="pending" {{ $status == 'pending' ? 'selected' : '' }}>待处理</option>
                    <option value="processing" {{ $status == 'processing' ? 'selected' : '' }}>处理中</option>
                    <option value="success" {{ $status == 'success' ? 'selected' : '' }}>成功</option>
                    <option value="failed" {{ $status == 'failed' ? 'selected' : '' }}>失败</option>
                </select>
                <button type="submit" class="btn btn-sm btn-outline-primary"><i class="bi bi-funnel"></i></button>
            </form>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th width="60">ID</th>
                    <th width="80">类型</th>
                    <th>接收人 / 主题</th>
                    <th width="100">状态</th>
                    <th width="80">尝试</th>
                    <th width="160">处理时间</th>
                    <th width="140">操作</th>
                </tr>
            </thead>
            <tbody>
            @forelse($logs as $log)
                <tr>
                    <td>{{ $log->id }}</td>
                    <td><span class="badge bg-secondary">{{ $log->type }}</span></td>
                    <td>
                        <div><strong>{{ $log->to }}</strong></div>
                        @if($log->subject)
                            <div class="small text-muted">{{ Str::limit($log->subject, 50) }}</div>
                        @endif
                        @if($log->status === 'failed' && $log->error)
                            <div class="small text-danger" title="{{ $log->error }}"><i class="bi bi-exclamation-triangle"></i> {{ Str::limit($log->error, 60) }}</div>
                        @endif
                    </td>
                    <td>
                        @switch($log->status)
                            @case('pending')<span class="badge bg-warning">待处理</span>@break
                            @case('processing')<span class="badge bg-info">处理中</span>@break
                            @case('success')<span class="badge bg-success">成功</span>@break
                            @case('failed')<span class="badge bg-danger">失败</span>@break
                            @default<span class="badge bg-secondary">{{ $log->status }}</span>
                        @endswitch
                    </td>
                    <td>{{ $log->attempts }}</td>
                    <td class="small text-muted">{{ $log->processed_at?->format('Y-m-d H:i:s') ?? '-' }}</td>
                    <td>
                        @if(in_array($log->status, ['failed', 'pending']))
                            <form method="POST" action="{{ route('admin.queue.retry') }}" class="d-inline">
                                @csrf
                                <input type="hidden" name="id" value="{{ $log->id }}">
                                <button type="submit" class="btn btn-sm btn-outline-success" title="重试">
                                    <i class="bi bi-arrow-clockwise"></i>
                                </button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('admin.queue.destroy') }}" class="d-inline" onsubmit="return confirm('确认删除该日志？')">
                            @csrf @method('DELETE')
                            <input type="hidden" name="id" value="{{ $log->id }}">
                            <button type="submit" class="btn btn-sm btn-outline-danger" title="删除">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">暂无通知任务</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($logs->hasPages())
        <div class="card-footer">{{ $logs->links() }}</div>
    @endif
</div>

<!-- 失败任务 -->
@if(count($failedJobs) > 0)
<div class="card mb-4">
    <div class="card-header d-flex align-items-center justify-content-between">
        <span><i class="bi bi-bug me-2 text-danger"></i>Laravel 失败任务 (failed_jobs)</span>
        <form method="POST" action="{{ route('admin.queue.failed.clear') }}" onsubmit="return confirm('确认清空所有失败任务？')">
            @csrf @method('DELETE')
            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash me-1"></i>清空</button>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead>
                <tr><th>UUID</th><th>队列</th><th>失败时间</th><th>异常</th></tr>
            </thead>
            <tbody>
                @foreach($failedJobs as $fj)
                    <tr>
                        <td><code class="small">{{ Str::limit($fj->uuid, 16) }}</code></td>
                        <td>{{ $fj->queue }}</td>
                        <td class="small">{{ $fj->failed_at }}</td>
                        <td class="small text-danger" style="max-width:400px;word-break:break-all;">{{ Str::limit($fj->exception, 120) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

<!-- 投递任务弹窗 -->
<div class="modal fade" id="dispatchModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('admin.queue.dispatch') }}">
                @csrf
                <div class="modal-header">
                    <h6 class="modal-title"><i class="bi bi-send me-2"></i>投递通知任务</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">通知类型 <span class="text-danger">*</span></label>
                        <select name="type" class="form-select" required>
                            <option value="email">Email 邮件</option>
                            <option value="sms">SMS 短信</option>
                            <option value="system">站内通知</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">接收人 <span class="text-danger">*</span></label>
                        <input type="text" name="to" class="form-control" required placeholder="例如: user@example.com 或 13800138000" value="{{ old('to', 'demo@example.com') }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">主题</label>
                        <input type="text" name="subject" class="form-control" placeholder="可选" value="{{ old('subject', '测试通知') }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">内容 <span class="text-danger">*</span></label>
                        <textarea name="content" class="form-control" rows="3" required>{{ old('content', '这是一条来自 RabbitMQ 队列的测试通知。') }}</textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">投递数量</label>
                        <input type="number" name="count" class="form-control" min="1" max="100" value="{{ old('count', 1) }}">
                        <div class="form-text">批量投递可用于压力测试，最多 100 个</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">取消</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-send me-1"></i>投递</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

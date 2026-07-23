@extends('admin.layouts.app')
@section('title', '仪表盘')
@section('page-title', '仪表盘')

@section('content')
<!-- 返回首页按钮 -->
<div class="d-flex justify-content-end mb-3">
    <a href="{{ url('/') }}" class="btn btn-outline-primary btn-sm">
        <i class="bi bi-house-door me-1"></i>返回首页
    </a>
</div>

<!-- 统计卡片 -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card h-100" style="border-left-color:#4f46e5">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon" style="background:#ede9fe;color:#4f46e5"><i class="bi bi-people-fill"></i></div>
                <div>
                    <div class="stat-value">{{ $stats['users'] }}</div>
                    <div class="stat-label">注册用户</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card h-100" style="border-left-color:#0ea5e9">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon" style="background:#e0f2fe;color:#0ea5e9"><i class="bi bi-file-earmark-text-fill"></i></div>
                <div>
                    <div class="stat-value">{{ $stats['articles'] }}</div>
                    <div class="stat-label">全部文章</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card h-100" style="border-left-color:#10b981">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon" style="background:#d1fae5;color:#10b981"><i class="bi bi-check-circle-fill"></i></div>
                <div>
                    <div class="stat-value">{{ $stats['published'] }}</div>
                    <div class="stat-label">已发布文章</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card h-100" style="border-left-color:#f59e0b">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon" style="background:#fef3c7;color:#f59e0b"><i class="bi bi-clock-history"></i></div>
                <div>
                    <div class="stat-value">{{ $stats['logs'] }}</div>
                    <div class="stat-label">操作记录</div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <!-- 最近操作日志 -->
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-clock-history me-2 text-primary"></i>最近操作日志</span>
                <a href="{{ route('admin.logs.index') }}" class="btn btn-sm btn-outline-secondary">查看全部</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>操作人</th><th>模块</th><th>描述</th><th>时间</th></tr></thead>
                        <tbody>
                        @forelse($recentLogs as $log)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div style="width:28px;height:28px;border-radius:50%;background:#4f46e5;color:#fff;display:flex;align-items:center;justify-content:center;font-size:.7rem;font-weight:700;flex-shrink:0;">
                                            {{ strtoupper(substr($log->username ?? 'U', 0, 1)) }}
                                        </div>
                                        <span>{{ $log->username }}</span>
                                    </div>
                                </td>
                                <td><span class="badge bg-light text-dark">{{ $log->module }}</span></td>
                                <td class="text-muted" style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $log->description }}</td>
                                <td class="text-muted small">{{ $log->created_at->diffForHumans() }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">暂无记录</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- 最近文章 -->
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-file-earmark-text me-2 text-primary"></i>最新文章</span>
                <a href="{{ route('admin.articles.index') }}" class="btn btn-sm btn-outline-secondary">查看全部</a>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                @forelse($recentArticles as $article)
                    <li class="list-group-item px-3 py-2">
                        <div class="d-flex align-items-start justify-content-between gap-2">
                            <div class="overflow-hidden">
                                <div class="fw-500 text-truncate" style="font-size:.875rem;">{{ $article->title }}</div>
                                <small class="text-muted">{{ $article->author->name ?? '-' }} · {{ $article->created_at->format('m-d') }}</small>
                            </div>
                            <span class="badge {{ $article->status ? 'bg-success' : 'bg-secondary' }} flex-shrink-0">
                                {{ $article->status ? '已发布' : '草稿' }}
                            </span>
                        </div>
                    </li>
                @empty
                    <li class="list-group-item text-center text-muted py-4">暂无文章</li>
                @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection

@extends('admin.layouts.app')
@section('title', '文章统计')
@section('page-title', '文章点击量统计')

@section('content')
<!-- 总览卡片 -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-lg-3">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small mb-1">总浏览量</div>
                        <div class="fs-4 fw-bold text-primary">{{ number_format($totalViews) }}</div>
                    </div>
                    <div class="rounded-circle bg-primary bg-opacity-10 p-3">
                        <i class="bi bi-eye fs-4 text-primary"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small mb-1">文章总数</div>
                        <div class="fs-4 fw-bold text-success">{{ $totalArticles }}</div>
                    </div>
                    <div class="rounded-circle bg-success bg-opacity-10 p-3">
                        <i class="bi bi-file-earmark-text fs-4 text-success"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small mb-1">今日浏览</div>
                        <div class="fs-4 fw-bold text-info">{{ number_format($todayViews) }}</div>
                    </div>
                    <div class="rounded-circle bg-info bg-opacity-10 p-3">
                        <i class="bi bi-graph-up fs-4 text-info"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small mb-1">昨日浏览</div>
                        <div class="fs-4 fw-bold text-warning">{{ number_format($yesterdayViews) }}</div>
                    </div>
                    <div class="rounded-circle bg-warning bg-opacity-10 p-3">
                        <i class="bi bi-clock-history fs-4 text-warning"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 趋势图 -->
<div class="card mb-4">
    <div class="card-header d-flex align-items-center justify-content-between">
        <span><i class="bi bi-bar-chart-line me-2 text-primary"></i>浏览趋势</span>
        <div class="btn-group btn-group-sm">
            <a href="{{ route('admin.stats.index', ['days' => 7]) }}" class="btn {{ $days == 7 ? 'btn-primary' : 'btn-outline-primary' }}">7天</a>
            <a href="{{ route('admin.stats.index', ['days' => 14]) }}" class="btn {{ $days == 14 ? 'btn-primary' : 'btn-outline-primary' }}">14天</a>
            <a href="{{ route('admin.stats.index', ['days' => 30]) }}" class="btn {{ $days == 30 ? 'btn-primary' : 'btn-outline-primary' }}">30天</a>
        </div>
    </div>
    <div class="card-body">
        <canvas id="trendChart" height="80"></canvas>
    </div>
</div>

<div class="row g-3 mb-4">
    <!-- 文章排行榜 -->
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header">
                <i class="bi bi-trophy me-2 text-warning"></i>点击量排行榜 Top 10
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr><th width="40">#</th><th>文章标题</th><th>分类</th><th width="100">浏览量</th></tr>
                    </thead>
                    <tbody>
                    @foreach($topArticles as $i => $art)
                        <tr>
                            <td>
                                @if($i < 3)
                                    <span class="badge {{ $i == 0 ? 'bg-danger' : ($i == 1 ? 'bg-warning' : 'bg-info') }}">{{ $i + 1 }}</span>
                                @else
                                    <span class="text-muted">{{ $i + 1 }}</span>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('blog.show', $art->encrypted_id) }}" target="_blank" class="text-decoration-none text-dark">
                                    {{ Str::limit($art->title, 30) }}
                                </a>
                            </td>
                            <td>
                                @if($art->category)
                                    <span class="badge bg-light text-dark">{{ $art->category }}</span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>
                                <span class="fw-bold text-primary">{{ number_format($art->views) }}</span>
                            </td>
                        </tr>
                    @endforeach
                    @if($topArticles->isEmpty())
                        <tr><td colspan="4" class="text-center text-muted py-4">暂无数据</td></tr>
                    @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- 分类统计 -->
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header">
                <i class="bi bi-pie-chart me-2 text-success"></i>分类点击量统计
            </div>
            <div class="card-body">
                @if(count($categoryStats))
                    <canvas id="categoryChart" height="200"></canvas>
                    <div class="mt-3">
                        <table class="table table-sm mb-0">
                            <thead><tr><th>分类</th><th>文章数</th><th>总浏览</th></tr></thead>
                            <tbody>
                            @foreach($categoryStats as $cs)
                                <tr>
                                    <td>{{ $cs['category'] }}</td>
                                    <td>{{ $cs['article_count'] }}</td>
                                    <td class="fw-bold">{{ number_format($cs['total_views']) }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="text-center text-muted py-4">暂无分类数据</div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- 最近访问记录 -->
<div class="card">
    <div class="card-header">
        <i class="bi bi-clock me-2 text-secondary"></i>最近访问记录
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr><th>文章</th><th>访问IP</th><th>来源</th><th>时间</th></tr>
            </thead>
            <tbody>
            @forelse($recentLogs as $log)
                <tr>
                    <td>{{ Str::limit($log->article?->title ?? '已删除', 30) }}</td>
                    <td><code>{{ $log->ip }}</code></td>
                    <td class="small text-muted">{{ $log->referer ? Str::limit($log->referer, 40) : '-' }}</td>
                    <td class="small text-muted">{{ $log->created_at?->format('m-d H:i:s') }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center text-muted py-4">暂无访问记录</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.bootcdn.net/ajax/libs/Chart.js/4.5.0/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // 趋势图
    const trendData = @json($trendData);
    new Chart(document.getElementById('trendChart'), {
        type: 'line',
        data: {
            labels: trendData.map(d => d.date.substring(5)),
            datasets: [{
                label: '浏览量',
                data: trendData.map(d => d.views),
                borderColor: '#4f46e5',
                backgroundColor: 'rgba(79,70,229,0.08)',
                fill: true,
                tension: 0.3,
                pointRadius: 3,
                pointHoverRadius: 6,
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { precision: 0 } },
                x: { grid: { display: false } }
            }
        }
    });

    // 分类饼图
    const catEl = document.getElementById('categoryChart');
    if (catEl) {
        const catData = @json($categoryStats);
        const colors = ['#4f46e5','#0ea5e9','#10b981','#f59e0b','#ef4444','#8b5cf6','#ec4899','#14b8a6'];
        new Chart(catEl, {
            type: 'doughnut',
            data: {
                labels: catData.map(c => c.category),
                datasets: [{
                    data: catData.map(c => c.total_views),
                    backgroundColor: colors.slice(0, catData.length),
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 12 } } }
            }
        });
    }
});
</script>
@endpush

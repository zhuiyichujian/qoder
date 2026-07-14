@extends('admin.layouts.app')

@section('title', '扫雷游戏管理')
@section('page-title', '扫雷游戏管理')

@section('content')
{{-- 统计卡片 --}}
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-lg-3">
        <div class="card stat-card">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-primary bg-opacity-10 text-primary"><i class="bi bi-controller"></i></div>
                <div><div class="stat-value">{{ $stats['total'] }}</div><div class="stat-label">总游戏次数</div></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card stat-card" style="border-left-color:#10b981;">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-success bg-opacity-10 text-success"><i class="bi bi-trophy-fill"></i></div>
                <div><div class="stat-value">{{ $stats['wins'] }}</div><div class="stat-label">胜利次数</div></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card stat-card" style="border-left-color:#f59e0b;">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-warning bg-opacity-10 text-warning"><i class="bi bi-calendar-day"></i></div>
                <div><div class="stat-value">{{ $stats['today'] }}</div><div class="stat-label">今日游戏</div></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card stat-card" style="border-left-color:#8b5cf6;">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-info bg-opacity-10 text-info"><i class="bi bi-people-fill"></i></div>
                <div><div class="stat-value">{{ $stats['players'] }}</div><div class="stat-label">参与玩家</div></div>
            </div>
        </div>
    </div>
</div>

{{-- Top 10 排行榜 --}}
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-bar-chart-fill me-2"></i>排行榜（Top 10）</span>
        <a href="{{ route('minesweeper.page') }}" target="_blank" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-box-arrow-up-right"></i> 打开游戏
        </a>
    </div>
    <div class="card-body">
        <ul class="nav nav-tabs mb-3" role="tablist">
            <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#lb-easy">初级</a></li>
            <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#lb-medium">中级</a></li>
            <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#lb-hard">高级</a></li>
        </ul>
        <div class="tab-content">
            @foreach(['easy' => '初级', 'medium' => '中级', 'hard' => '高级'] as $diff => $label)
            <div class="tab-pane fade @if($diff === 'easy') show active @endif" id="lb-{{ $diff }}">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th width="60">排名</th>
                            <th>玩家</th>
                            <th>得分</th>
                            <th>用时</th>
                            <th>时间</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($leaderboard[$diff] as $idx => $r)
                        <tr>
                            <td>
                                @if($idx === 0)<span style="color:#fbbf24;font-size:1.2rem;">🥇</span>
                                @elseif($idx === 1)<span style="color:#9ca3af;font-size:1.2rem;">🥈</span>
                                @elseif($idx === 2)<span style="color:#f59e0b;font-size:1.2rem;">🥉</span>
                                @else<strong>{{ $idx + 1 }}</strong>@endif
                            </td>
                            <td>
                                <strong>{{ $r->player_name }}</strong>
                                @if($r->user)<small class="text-muted">(注册用户)</small>@endif
                            </td>
                            <td><span class="badge bg-warning text-dark">{{ $r->score }}</span></td>
                            <td>{{ $r->duration }}s</td>
                            <td class="text-muted small">{{ $r->created_at->format('Y-m-d H:i') }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">该难度暂无胜利记录</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @endforeach
        </div>
    </div>
</div>

{{-- 每日活跃度统计 --}}
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-graph-up me-2"></i>每日活跃度统计（近 14 天）</span>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-lg-8">
                <canvas id="activityChart" height="280"></canvas>
            </div>
            <div class="col-lg-4">
                <h6 class="text-muted mb-2"><i class="bi bi-fire me-1"></i>玩家活跃排行（近 7 天）</h6>
                @if($playerActivity->count() > 0)
                <table class="table table-sm table-hover mb-0">
                    <thead><tr><th>玩家</th><th>游戏数</th><th>胜率</th><th>活跃天</th><th>最高分</th></tr></thead>
                    <tbody>
                        @foreach($playerActivity as $pa)
                        <tr>
                            <td><strong>{{ $pa->player_name }}</strong></td>
                            <td>{{ $pa->total_games }}</td>
                            <td>
                                @php $wr = $pa->total_games > 0 ? round($pa->wins / $pa->total_games * 100) : 0; @endphp
                                <span class="badge {{ $wr >= 50 ? 'bg-success' : ($wr >= 30 ? 'bg-warning text-dark' : 'bg-secondary') }}">{{ $wr }}%</span>
                            </td>
                            <td>{{ $pa->active_days }}天</td>
                            <td class="text-warning"><strong>{{ $pa->best_score }}</strong></td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
                @else
                <p class="text-muted small">近 7 天没有玩家数据</p>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- 次数限制管理 --}}
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-shield-check me-2"></i>每日次数限制管理（每人每天 10 次，0:00 重置）</span>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-5">
                <h6 class="text-muted mb-2">解除用户限制</h6>
                <form action="{{ route('admin.minesweeper.unlimit') }}" method="POST" class="d-flex gap-2 align-items-center">
                    @csrf
                    <select name="user_id" class="form-select form-select-sm" style="width:auto;" required>
                        <option value="">选择用户...</option>
                        @foreach($users as $u)
                        <option value="{{ $u->id }}">{{ $u->name }}{{ $u->email ? " ({$u->email})" : '' }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-unlock"></i> 解除今日限制</button>
                </form>
            </div>
            <div class="col-md-7">
                <h6 class="text-muted mb-2">今日玩家状态</h6>
                @if(count($playerLimits) > 0)
                <table class="table table-sm table-hover mb-0">
                    <thead><tr><th>用户</th><th>今日已玩</th><th>状态</th><th>操作</th></tr></thead>
                    <tbody>
                        @foreach($playerLimits as $pl)
                        <tr>
                            <td>{{ $pl['user']->name }}</td>
                            <td>{{ $pl['played'] }} 次</td>
                            <td>
                                @if($pl['unlimited'])
                                    <span class="badge bg-success">不限次</span>
                                @elseif($pl['played'] >= 10)
                                    <span class="badge bg-danger">已用完</span>
                                @else
                                    <span class="badge bg-info">剩余 {{ 10 - $pl['played'] }} 次</span>
                                @endif
                            </td>
                            <td>
                                @if($pl['unlimited'])
                                <form action="{{ route('admin.minesweeper.limit') }}" method="POST" class="d-inline">
                                    @csrf
                                    <input type="hidden" name="user_id" value="{{ $pl['user']->id }}">
                                    <button type="submit" class="btn btn-sm btn-outline-warning" onclick="return confirm('确定恢复该用户的次数限制？')">
                                        <i class="bi bi-lock"></i> 恢复限制
                                    </button>
                                </form>
                                @else
                                <form action="{{ route('admin.minesweeper.unlimit') }}" method="POST" class="d-inline">
                                    @csrf
                                    <input type="hidden" name="user_id" value="{{ $pl['user']->id }}">
                                    <button type="submit" class="btn btn-sm btn-outline-success">
                                        <i class="bi bi-unlock"></i> 解除
                                    </button>
                                </form>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
                @else
                <p class="text-muted small mb-0">今日还没有玩家进行过游戏</p>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- 历史记录 --}}
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-clock-history me-2"></i>历史记录</span>
        <form method="GET" class="d-flex gap-2">
            <select name="difficulty" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
                <option value="">全部难度</option>
                <option value="easy" @selected(request('difficulty') === 'easy')>初级</option>
                <option value="medium" @selected(request('difficulty') === 'medium')>中级</option>
                <option value="hard" @selected(request('difficulty') === 'hard')>高级</option>
            </select>
            <select name="is_win" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
                <option value="">全部结果</option>
                <option value="1" @selected(request('is_win') === '1')>胜利</option>
                <option value="0" @selected(request('is_win') === '0')>失败</option>
            </select>
        </form>
    </div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>玩家</th>
                    <th>难度</th>
                    <th>结果</th>
                    <th>用时</th>
                    <th>得分</th>
                    <th>规模</th>
                    <th>IP</th>
                    <th>时间</th>
                    <th>操作</th>
                </tr>
            </thead>
            <tbody>
                @forelse($records as $record)
                <tr>
                    <td>{{ $record->id }}</td>
                    <td>
                        {{ $record->player_name }}
                        @if(!$record->user_id)<small class="badge bg-secondary">游客</small>@endif
                    </td>
                    <td>
                        @if($record->difficulty === 'easy')<span class="badge bg-success">初级</span>
                        @elseif($record->difficulty === 'medium')<span class="badge bg-warning text-dark">中级</span>
                        @else<span class="badge bg-danger">高级</span>@endif
                    </td>
                    <td>
                        @if($record->is_win)<span class="badge bg-success">✓ 胜利</span>
                        @else<span class="badge bg-secondary">✗ 失败</span>@endif
                    </td>
                    <td>{{ $record->duration }}s</td>
                    <td><strong class="text-warning">{{ $record->score }}</strong></td>
                    <td class="small text-muted">{{ $record->rows }}×{{ $record->cols }} ({{ $record->mines }}雷)</td>
                    <td><code class="small">{{ $record->ip }}</code></td>
                    <td class="small text-muted">{{ $record->created_at->format('m-d H:i:s') }}</td>
                    <td>
                        <form action="{{ route('admin.minesweeper.destroy', $record) }}" method="POST" class="d-inline" onsubmit="return confirm('确定删除该记录？')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="10" class="text-center text-muted py-4">暂无记录</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($records->hasPages())
    <div class="card-footer">{{ $records->links() }}</div>
    @endif
</div>
@endsection

@push('scripts')
<script src="https://cdn.bootcdn.net/ajax/libs/Chart.js/4.5.0/chart.umd.min.js"></script>
<script>
(function() {
    const data = @json($activityChart);
    const ctx = document.getElementById('activityChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: data.map(d => d.date),
            datasets: [
                {
                    label: '游戏次数',
                    data: data.map(d => d.games),
                    backgroundColor: 'rgba(99, 102, 241, 0.7)',
                    borderColor: 'rgba(99, 102, 241, 1)',
                    borderWidth: 1,
                    borderRadius: 4,
                    yAxisID: 'y',
                    order: 2,
                },
                {
                    label: '活跃玩家',
                    data: data.map(d => d.players),
                    backgroundColor: 'rgba(16, 185, 129, 0.7)',
                    borderColor: 'rgba(16, 185, 129, 1)',
                    borderWidth: 1,
                    borderRadius: 4,
                    yAxisID: 'y',
                    order: 3,
                },
                {
                    label: '胜率 %',
                    data: data.map(d => d.win_rate),
                    type: 'line',
                    borderColor: 'rgba(245, 158, 11, 1)',
                    backgroundColor: 'rgba(245, 158, 11, 0.1)',
                    borderWidth: 2,
                    pointRadius: 4,
                    pointBackgroundColor: 'rgba(245, 158, 11, 1)',
                    fill: true,
                    tension: 0.3,
                    yAxisID: 'y1',
                    order: 1,
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { position: 'top' },
                tooltip: {
                    callbacks: {
                        afterBody: function(ctx) {
                            const idx = ctx[0].dataIndex;
                            return '胜利次数: ' + data[idx].wins;
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    position: 'left',
                    title: { display: true, text: '次数' },
                    ticks: { stepSize: 1 },
                },
                y1: {
                    beginAtZero: true,
                    max: 100,
                    position: 'right',
                    title: { display: true, text: '胜率 (%)' },
                    grid: { drawOnChartArea: false },
                }
            }
        }
    });
})();
</script>
@endpush

@extends('admin.layouts.app')

@section('title', '抽奖管理')
@section('page-title', '抽奖管理')

@section('content')
{{-- 统计卡片 --}}
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-lg-3">
        <div class="card stat-card">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-primary bg-opacity-10 text-primary"><i class="bi bi-trophy"></i></div>
                <div><div class="stat-value">{{ $stats['total_draws'] }}</div><div class="stat-label">总抽奖次数</div></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card stat-card" style="border-left-color:#10b981;">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-success bg-opacity-10 text-success"><i class="bi bi-star-fill"></i></div>
                <div><div class="stat-value">{{ $stats['total_winners'] }}</div><div class="stat-label">总中奖次数</div></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card stat-card" style="border-left-color:#f59e0b;">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-warning bg-opacity-10 text-warning"><i class="bi bi-calendar-day"></i></div>
                <div><div class="stat-value">{{ $stats['today_draws'] }}</div><div class="stat-label">今日抽奖</div></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card stat-card" style="border-left-color:#8b5cf6;">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-info bg-opacity-10 text-info"><i class="bi bi-award"></i></div>
                <div><div class="stat-value">{{ $stats['today_winners'] }}</div><div class="stat-label">今日中奖</div></div>
            </div>
        </div>
    </div>
</div>

{{-- 奖品管理 --}}
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-gift me-2"></i>奖品列表</span>
        <div>
            <form action="{{ route('admin.lottery.sync-stock') }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-warning"><i class="bi bi-arrow-repeat"></i> 同步Redis库存</button>
            </form>
            <button class="btn btn-sm btn-primary ms-2" data-bs-toggle="modal" data-bs-target="#addPrizeModal"><i class="bi bi-plus-lg"></i> 新增奖品</button>
        </div>
    </div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>名称</th>
                    <th>总数</th>
                    <th>剩余</th>
                    <th>权重</th>
                    <th>排序</th>
                    <th>状态</th>
                    <th>操作</th>
                </tr>
            </thead>
            <tbody>
                @forelse($prizes as $prize)
                <tr>
                    <td>{{ $prize->id }}</td>
                    <td>{{ $prize->name }}</td>
                    <td>{{ $prize->total }}</td>
                    <td><span class="badge {{ $prize->remaining > 0 ? 'bg-success' : 'bg-danger' }}">{{ $prize->remaining }}</span></td>
                    <td>{{ $prize->probability }}</td>
                    <td>{{ $prize->sort }}</td>
                    <td>
                        @if($prize->is_active)
                            <span class="badge bg-success">启用</span>
                        @else
                            <span class="badge bg-secondary">停用</span>
                        @endif
                    </td>
                    <td>
                        <button class="btn btn-sm btn-outline-primary edit-prize-btn"
                            data-id="{{ $prize->id }}"
                            data-name="{{ $prize->name }}"
                            data-total="{{ $prize->total }}"
                            data-probability="{{ $prize->probability }}"
                            data-sort="{{ $prize->sort }}"
                            data-active="{{ $prize->is_active ? 1 : 0 }}">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <form action="{{ route('admin.lottery.prize.destroy', $prize) }}" method="POST" class="d-inline" onsubmit="return confirm('确定删除该奖品？')">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center text-muted py-4">暂无奖品，请点击"新增奖品"添加</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- 抽奖记录 --}}
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-clock-history me-2"></i>抽奖记录</span>
        <div>
            <a href="{{ route('admin.lottery.index') }}" class="btn btn-sm {{ !request('winner') ? 'btn-primary' : 'btn-outline-secondary' }}">全部</a>
            <a href="{{ route('admin.lottery.index', ['winner' => 'yes']) }}" class="btn btn-sm {{ request('winner') === 'yes' ? 'btn-success' : 'btn-outline-secondary' }}">中奖</a>
            <a href="{{ route('admin.lottery.index', ['winner' => 'no']) }}" class="btn btn-sm {{ request('winner') === 'no' ? 'btn-danger' : 'btn-outline-secondary' }}">未中奖</a>
        </div>
    </div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>用户</th>
                    <th>结果</th>
                    <th>奖品</th>
                    <th>IP</th>
                    <th>时间</th>
                </tr>
            </thead>
            <tbody>
                @forelse($records as $record)
                <tr>
                    <td>{{ $record->id }}</td>
                    <td>{{ $record->user->name ?? '-' }}</td>
                    <td>
                        @if($record->is_winner)
                            <span class="badge bg-success">中奖</span>
                        @else
                            <span class="badge bg-secondary">未中奖</span>
                        @endif
                    </td>
                    <td>{{ $record->prize_name ?? '-' }}</td>
                    <td><code>{{ $record->ip }}</code></td>
                    <td>{{ $record->created_at->format('m-d H:i:s') }}</td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center text-muted py-4">暂无抽奖记录</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($records->hasPages())
    <div class="card-footer">{{ $records->links() }}</div>
    @endif
</div>

{{-- 新增奖品 Modal --}}
<div class="modal fade" id="addPrizeModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('admin.lottery.prize.store') }}" method="POST">
            @csrf
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">新增奖品</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">奖品名称 <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" required maxlength="100" placeholder="如：iPhone 16 Pro">
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label">总数量 <span class="text-danger">*</span></label>
                            <input type="number" name="total" class="form-control" required min="1" value="10">
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label">权重 <span class="text-danger">*</span></label>
                            <input type="number" name="probability" class="form-control" required min="1" max="10000" value="100">
                            <div class="form-text">值越大中奖概率越高</div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">排序</label>
                        <input type="number" name="sort" class="form-control" min="0" value="0">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">图片URL</label>
                        <input type="text" name="image" class="form-control" placeholder="可选，奖品图片地址">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">取消</button>
                    <button type="submit" class="btn btn-primary">添加</button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- 编辑奖品 Modal --}}
<div class="modal fade" id="editPrizeModal" tabindex="-1">
    <div class="modal-dialog">
        <form id="editPrizeForm" method="POST">
            @csrf @method('PUT')
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">编辑奖品</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">奖品名称 <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="edit-name" class="form-control" required maxlength="100">
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label">总数量 <span class="text-danger">*</span></label>
                            <input type="number" name="total" id="edit-total" class="form-control" required min="1">
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label">权重 <span class="text-danger">*</span></label>
                            <input type="number" name="probability" id="edit-probability" class="form-control" required min="1" max="10000">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label">排序</label>
                            <input type="number" name="sort" id="edit-sort" class="form-control" min="0">
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label">状态</label>
                            <select name="is_active" id="edit-active" class="form-select">
                                <option value="1">启用</option>
                                <option value="0">停用</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">取消</button>
                    <button type="submit" class="btn btn-primary">保存</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.edit-prize-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        const id = btn.dataset.id;
        document.getElementById('editPrizeForm').action = `/admin/lottery/prize/${id}`;
        document.getElementById('edit-name').value = btn.dataset.name;
        document.getElementById('edit-total').value = btn.dataset.total;
        document.getElementById('edit-probability').value = btn.dataset.probability;
        document.getElementById('edit-sort').value = btn.dataset.sort;
        document.getElementById('edit-active').value = btn.dataset.active;
        new bootstrap.Modal(document.getElementById('editPrizeModal')).show();
    });
});
</script>
@endpush

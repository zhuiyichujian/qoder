@extends('admin.layouts.app')
@section('title', 'Redis 管理')
@section('page-title', 'Redis 管理')

@section('content')
<!-- 服务器信息 -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-lg-3">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small mb-1">Key 总数</div>
                        <div class="fs-4 fw-bold text-primary">{{ number_format($serverInfo['db_size']) }}</div>
                    </div>
                    <div class="rounded-circle bg-primary bg-opacity-10 p-3">
                        <i class="bi bi-key fs-4 text-primary"></i>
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
                        <div class="text-muted small mb-1">内存使用</div>
                        <div class="fs-4 fw-bold text-success">{{ $serverInfo['used_memory'] }}</div>
                    </div>
                    <div class="rounded-circle bg-success bg-opacity-10 p-3">
                        <i class="bi bi-memory fs-4 text-success"></i>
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
                        <div class="text-muted small mb-1">客户端连接</div>
                        <div class="fs-4 fw-bold text-info">{{ $serverInfo['connected_clients'] }}</div>
                    </div>
                    <div class="rounded-circle bg-info bg-opacity-10 p-3">
                        <i class="bi bi-plug fs-4 text-info"></i>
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
                        <div class="text-muted small mb-1">Redis 版本</div>
                        <div class="fs-4 fw-bold text-warning">{{ $serverInfo['version'] }}</div>
                    </div>
                    <div class="rounded-circle bg-warning bg-opacity-10 p-3">
                        <i class="bi bi-server fs-4 text-warning"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 更多服务器信息 -->
<div class="card mb-4">
    <div class="card-header d-flex align-items-center justify-content-between">
        <span><i class="bi bi-info-circle me-2 text-primary"></i>服务器详情</span>
        <form method="POST" action="{{ route('admin.redis.flush') }}" class="d-inline" onsubmit="return confirm('确认清空当前 Redis 数据库？此操作不可撤销！')">
            @csrf @method('DELETE')
            <button type="submit" class="btn btn-sm btn-outline-danger">
                <i class="bi bi-trash me-1"></i>清空数据库
            </button>
        </form>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-3">
                <div class="small text-muted">运行时间</div>
                <div class="fw-500">{{ number_format($serverInfo['uptime_days'], 1) }} 天</div>
            </div>
            <div class="col-md-3">
                <div class="small text-muted">峰值内存</div>
                <div class="fw-500">{{ $serverInfo['peak_memory'] }}</div>
            </div>
            <div class="col-md-3">
                <div class="small text-muted">命中率</div>
                @php
                    $hits = $serverInfo['keyspace_hits'];
                    $misses = $serverInfo['keyspace_misses'];
                    $hitRate = ($hits + $misses) > 0 ? round($hits / ($hits + $misses) * 100, 1) : 0;
                @endphp
                <div class="fw-500">{{ $hitRate }}%</div>
            </div>
            <div class="col-md-3">
                <div class="small text-muted">总处理命令</div>
                <div class="fw-500">{{ number_format($serverInfo['total_commands']) }}</div>
            </div>
        </div>
    </div>
</div>

<!-- Key 列表 -->
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
        <span><i class="bi bi-list-ul me-2 text-primary"></i>Key 列表
            @if($search)
                <span class="badge bg-primary ms-1">搜索: {{ $search }}</span>
            @endif
            <span class="badge bg-secondary ms-1">{{ $totalKeys }} 个</span>
            @if($totalKeys > 100)
                <span class="text-muted small ms-1">(仅显示前 100 个)</span>
            @endif
        </span>
        <div class="d-flex gap-2 align-items-center">
            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addKeyModal">
                <i class="bi bi-plus-lg me-1"></i>新增 Key
            </button>
            <form method="GET" class="d-flex gap-2">
                <input type="text" name="search" class="form-control form-control-sm" style="width:240px" placeholder="搜索 Key（支持模糊匹配）" value="{{ $search }}">
                <button type="submit" class="btn btn-sm btn-outline-primary"><i class="bi bi-search"></i></button>
                @if($search)
                    <a href="{{ route('admin.redis.index') }}" class="btn btn-sm btn-outline-secondary">重置</a>
                @endif
            </form>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr><th>Key</th><th width="80">类型</th><th width="100">TTL</th><th width="160">操作</th></tr>
            </thead>
            <tbody>
            @forelse($keyDetails as $item)
                <tr>
                    <td>
                        <code class="text-dark" style="font-size:.82rem;word-break:break-all;">{{ $item['key'] }}</code>
                    </td>
                    <td>
                        <span class="badge
                            {{ $item['type'] === 'string' ? 'bg-primary' : '' }}
                            {{ $item['type'] === 'hash' ? 'bg-success' : '' }}
                            {{ $item['type'] === 'list' ? 'bg-info' : '' }}
                            {{ $item['type'] === 'set' ? 'bg-warning' : '' }}
                            {{ $item['type'] === 'zset' ? 'bg-danger' : '' }}
                            {{ !in_array($item['type'], ['string','hash','list','set','zset']) ? 'bg-secondary' : '' }}
                        ">{{ $item['type'] }}</span>
                    </td>
                    <td>
                        @if($item['ttl'] == -1)
                            <span class="text-muted small">永久</span>
                        @elseif($item['ttl'] == -2)
                            <span class="text-danger small">已过期</span>
                        @else
                            <span class="small">{{ number_format($item['ttl']) }}s</span>
                        @endif
                    </td>
                    <td>
                        <button type="button" class="btn btn-sm btn-outline-primary me-1 btn-view-key" data-key="{{ $item['key'] }}" title="查看">
                            <i class="bi bi-eye"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-success me-1 btn-edit-key" data-key="{{ $item['key'] }}" data-type="{{ $item['type'] }}" title="编辑">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <form method="POST" action="{{ route('admin.redis.destroy') }}" class="d-inline" onsubmit="return confirm('确认删除此 Key？')">
                            @csrf @method('DELETE')
                            <input type="hidden" name="key" value="{{ $item['key'] }}">
                            <button type="submit" class="btn btn-sm btn-outline-danger" title="删除">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center text-muted py-4">
                    @if($search)
                        未找到匹配的 Key
                    @else
                        暂无数据
                    @endif
                </td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- 查看 Key 值弹窗 -->
<div class="modal fade" id="keyModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title"><i class="bi bi-eye me-2"></i>Key 详情</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <span class="small text-muted">Key:</span>
                    <code id="modal-key" class="ms-1"></code>
                </div>
                <div class="mb-2">
                    <span class="small text-muted">Type:</span>
                    <span id="modal-type" class="badge bg-primary ms-1"></span>
                    <span class="small text-muted ms-3">TTL:</span>
                    <span id="modal-ttl" class="ms-1 small"></span>
                </div>
                <hr>
                <pre id="modal-value" style="max-height:400px;overflow:auto;background:#f8f9fa;padding:1rem;border-radius:6px;font-size:.82rem;white-space:pre-wrap;word-break:break-all;"></pre>
            </div>
        </div>
    </div>
</div>

<!-- 新增 Key 弹窗 -->
<div class="modal fade" id="addKeyModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('admin.redis.store') }}">
                @csrf
                <div class="modal-header">
                    <h6 class="modal-title"><i class="bi bi-plus-circle me-2"></i>新增 Key</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Key 名称 <span class="text-danger">*</span></label>
                        <input type="text" name="key" class="form-control" required placeholder="例如: user:1:name" value="{{ old('key') }}">
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label">数据类型 <span class="text-danger">*</span></label>
                            <select name="type" class="form-select" id="addKeyType" required>
                                <option value="string" {{ old('type') == 'string' ? 'selected' : '' }}>String (字符串)</option>
                                <option value="hash" {{ old('type') == 'hash' ? 'selected' : '' }}>Hash (哈希)</option>
                                <option value="list" {{ old('type') == 'list' ? 'selected' : '' }}>List (列表)</option>
                                <option value="set" {{ old('type') == 'set' ? 'selected' : '' }}>Set (集合)</option>
                                <option value="zset" {{ old('type') == 'zset' ? 'selected' : '' }}>ZSet (有序集合)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">TTL (秒)</label>
                            <input type="number" name="ttl" class="form-control" min="1" placeholder="留空为永久" value="{{ old('ttl') }}">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">值 <span class="text-danger">*</span></label>
                        <textarea name="value" class="form-control" rows="5" required placeholder="请输入值内容" id="addKeyValue">{{ old('value') }}</textarea>
                        <div class="form-text" id="valueHint">直接输入字符串值</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">取消</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>保存</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 编辑 Key 弹窗 -->
<div class="modal fade" id="editKeyModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('admin.redis.update') }}">
                @csrf @method('PUT')
                <div class="modal-header">
                    <h6 class="modal-title"><i class="bi bi-pencil-square me-2"></i>编辑 Key</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Key 名称</label>
                        <input type="text" name="key" id="editKeyName" class="form-control" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">数据类型</label>
                        <input type="text" id="editKeyType" class="form-control" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">TTL (秒)</label>
                        <input type="number" name="ttl" id="editKeyTtl" class="form-control" min="-1" placeholder="-1 或留空为永久">
                        <div class="form-text">-1 或留空表示永久有效</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">值 <span class="text-danger">*</span></label>
                        <textarea name="value" id="editKeyValue" class="form-control" rows="8" required></textarea>
                        <div class="form-text" id="editValueHint"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">取消</button>
                    <button type="submit" class="btn btn-success"><i class="bi bi-check-lg me-1"></i>更新</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.btn-view-key').forEach(btn => {
    btn.addEventListener('click', async function() {
        const key = this.dataset.key;
        const modal = new bootstrap.Modal(document.getElementById('keyModal'));

        document.getElementById('modal-key').textContent = key;
        document.getElementById('modal-type').textContent = '加载中...';
        document.getElementById('modal-ttl').textContent = '';
        document.getElementById('modal-value').textContent = '加载中...';
        modal.show();

        try {
            const resp = await fetch('{{ route("admin.redis.show") }}?key=' + encodeURIComponent(key));
            if (!resp.ok) throw new Error('Key not found');
            const data = await resp.json();

            document.getElementById('modal-key').textContent = data.key;
            document.getElementById('modal-type').textContent = data.type;
            document.getElementById('modal-ttl').textContent = data.ttl === -1 ? '永久' : data.ttl + 's';

            let val = data.value;
            if (typeof val === 'object') {
                val = JSON.stringify(val, null, 2);
            }
            try {
                const parsed = JSON.parse(val);
                val = JSON.stringify(parsed, null, 2);
            } catch(e) {}

            document.getElementById('modal-value').textContent = val;
        } catch(e) {
            document.getElementById('modal-value').textContent = '加载失败: ' + e.message;
        }
    });
});

// 新增 Key 类型切换提示
const typeSelect = document.getElementById('addKeyType');
const valueHint = document.getElementById('valueHint');
const valueInput = document.getElementById('addKeyValue');
const hints = {
    string: { hint: '直接输入字符串值', placeholder: '例如: hello world' },
    hash: { hint: 'JSON 格式 {"field":"value"} 或每行一个 field:value', placeholder: '{"name":"张三","age":"25"}' },
    list: { hint: 'JSON 数组 ["a","b"] 或每行一个元素', placeholder: '["item1","item2","item3"]' },
    set: { hint: 'JSON 数组 ["a","b"] 或每行一个成员', placeholder: '["member1","member2"]' },
    zset: { hint: 'JSON {"member":score} 或每行 score:member', placeholder: '{"player1":100,"player2":200}' },
};
if (typeSelect) {
    typeSelect.addEventListener('change', function() {
        const t = hints[this.value];
        if (t) {
            valueHint.textContent = t.hint;
            valueInput.placeholder = t.placeholder;
        }
    });
}

// 编辑 Key
const editHints = {
    string: '直接修改字符串值',
    hash: 'JSON 格式 {"field":"value"} 或每行一个 field:value',
    list: 'JSON 数组 ["a","b"] 或每行一个元素（将替换全部数据）',
    set: 'JSON 数组 ["a","b"] 或每行一个成员（将替换全部数据）',
    zset: 'JSON {"member":score} 或每行 score:member（将替换全部数据）',
};
document.querySelectorAll('.btn-edit-key').forEach(btn => {
    btn.addEventListener('click', async function() {
        const key = this.dataset.key;
        const type = this.dataset.type;
        const modal = new bootstrap.Modal(document.getElementById('editKeyModal'));

        document.getElementById('editKeyName').value = key;
        document.getElementById('editKeyType').value = type;
        document.getElementById('editKeyValue').value = '加载中...';
        document.getElementById('editKeyTtl').value = '';
        document.getElementById('editValueHint').textContent = editHints[type] || '';
        modal.show();

        try {
            const resp = await fetch('{{ route("admin.redis.show") }}?key=' + encodeURIComponent(key));
            if (!resp.ok) throw new Error('Key not found');
            const data = await resp.json();

            // 填充 TTL
            document.getElementById('editKeyTtl').value = data.ttl === -1 ? '' : data.ttl;

            // 填充值
            let val = data.value;
            if (typeof val === 'object') {
                val = JSON.stringify(val, null, 2);
            } else {
                try {
                    const parsed = JSON.parse(val);
                    val = JSON.stringify(parsed, null, 2);
                } catch(e) {}
            }
            document.getElementById('editKeyValue').value = val;
        } catch(e) {
            document.getElementById('editKeyValue').value = '加载失败: ' + e.message;
        }
    });
});
</script>
@endpush

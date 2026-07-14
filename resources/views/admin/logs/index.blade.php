@extends('admin.layouts.app')
@section('title', '操作日志')
@section('page-title', '操作日志')

@section('content')
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between">
        <span><i class="bi bi-clock-history me-2 text-primary"></i>操作日志</span>
        <form method="POST" action="{{ route('admin.logs.clear') }}" onsubmit="return confirm('确认清除30天前的日志？')">
            @csrf @method('DELETE')
            <button type="submit" class="btn btn-sm btn-outline-danger">
                <i class="bi bi-trash me-1"></i>清除旧日志
            </button>
        </form>
    </div>
    <div class="card-body border-bottom py-2">
        <form method="GET" class="d-flex gap-2 flex-wrap">
            <input type="text" name="search" class="form-control form-control-sm" style="width:200px" placeholder="搜索用户/描述" value="{{ request('search') }}">
            <select name="module" class="form-select form-select-sm" style="width:130px">
                <option value="">全部模块</option>
                @foreach($modules as $mod)
                    <option value="{{ $mod }}" {{ request('module')==$mod?'selected':'' }}>{{ $mod }}</option>
                @endforeach
            </select>
            <select name="action" class="form-select form-select-sm" style="width:120px">
                <option value="">全部操作</option>
                <option value="create" {{ request('action')=='create'?'selected':'' }}>创建</option>
                <option value="update" {{ request('action')=='update'?'selected':'' }}>更新</option>
                <option value="delete" {{ request('action')=='delete'?'selected':'' }}>删除</option>
            </select>
            <button type="submit" class="btn btn-sm btn-outline-primary">筛选</button>
            <a href="{{ route('admin.logs.index') }}" class="btn btn-sm btn-outline-secondary">重置</a>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr><th>操作人</th><th>操作</th><th>模块</th><th>描述</th><th>IP</th><th>时间</th></tr>
            </thead>
            <tbody>
            @forelse($logs as $log)
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <div style="width:28px;height:28px;border-radius:50%;background:#4f46e5;color:#fff;display:flex;align-items:center;justify-content:center;font-size:.7rem;font-weight:700;flex-shrink:0;">
                                {{ strtoupper(substr($log->username ?? 'S', 0, 1)) }}
                            </div>
                            <span class="small">{{ $log->username ?? 'System' }}</span>
                        </div>
                    </td>
                    <td>
                        @php
                            $actionColors = ['create'=>'success','update'=>'primary','delete'=>'danger','other'=>'secondary'];
                            $actionLabels = ['create'=>'创建','update'=>'更新','delete'=>'删除','other'=>'其他'];
                            $color = $actionColors[$log->action] ?? 'secondary';
                            $label = $actionLabels[$log->action] ?? $log->action;
                        @endphp
                        <span class="badge bg-{{ $color }}-subtle text-{{ $color }}" style="background:{{ $color=='success'?'#d1fae5':($color=='danger'?'#fee2e2':($color=='primary'?'#ede9fe':'#f1f5f9')) }};color:{{ $color=='success'?'#065f46':($color=='danger'?'#991b1b':($color=='primary'?'#4f46e5':'#475569')) }}">
                            {{ $label }}
                        </span>
                    </td>
                    <td><span class="badge bg-light text-dark">{{ $log->module }}</span></td>
                    <td class="text-muted small" style="max-width:250px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                        {{ $log->description }}
                    </td>
                    <td class="text-muted small">{{ $log->ip }}</td>
                    <td class="text-muted small" title="{{ $log->created_at }}">{{ $log->created_at->format('m-d H:i') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-5">暂无操作日志</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($logs->hasPages())
    <div class="card-body border-top py-2">{{ $logs->links() }}</div>
    @endif
</div>
@endsection

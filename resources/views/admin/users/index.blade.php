@extends('admin.layouts.app')
@section('title', '用户管理')
@section('page-title', '用户管理')

@section('content')
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between">
        <span><i class="bi bi-people me-2 text-primary"></i>用户列表</span>
        <a href="{{ route('admin.users.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i>新建用户
        </a>
    </div>
    <div class="card-body border-bottom py-2">
        <form method="GET" class="d-flex gap-2 flex-wrap">
            <input type="text" name="search" class="form-control form-control-sm" style="width:200px" placeholder="搜索姓名/邮箱" value="{{ request('search') }}">
            <select name="status" class="form-select form-select-sm" style="width:120px">
                <option value="">全部状态</option>
                <option value="active" {{ request('status')=='active'?'selected':'' }}>正常</option>
                <option value="inactive" {{ request('status')=='inactive'?'selected':'' }}>禁用</option>
            </select>
            <button type="submit" class="btn btn-sm btn-outline-primary">筛选</button>
            <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-outline-secondary">重置</a>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>ID</th><th>用户名</th><th>邮箱</th><th>角色</th><th>状态</th><th>注册时间</th><th>操作</th>
                </tr>
            </thead>
            <tbody>
            @forelse($users as $user)
                <tr>
                    <td class="text-muted">{{ $user->id }}</td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <div style="width:32px;height:32px;border-radius:50%;background:#4f46e5;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.8rem;flex-shrink:0;">
                                {{ strtoupper(substr($user->name, 0, 1)) }}
                            </div>
                            {{ $user->name }}
                        </div>
                    </td>
                    <td class="text-muted">{{ $user->email }}</td>
                    <td>
                        @foreach($user->roles as $role)
                            <span class="badge bg-indigo-subtle text-primary me-1" style="background:#ede9fe;color:#4f46e5">{{ $role->name }}</span>
                        @endforeach
                    </td>
                    <td>
                        @if($user->status)
                            <span class="badge badge-status-active px-2 py-1"><i class="bi bi-circle-fill me-1" style="font-size:.5rem"></i>正常</span>
                        @else
                            <span class="badge badge-status-inactive px-2 py-1"><i class="bi bi-circle-fill me-1" style="font-size:.5rem"></i>禁用</span>
                        @endif
                    </td>
                    <td class="text-muted small">{{ $user->created_at->format('Y-m-d') }}</td>
                    <td>
                        <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-sm btn-outline-primary me-1">
                            <i class="bi bi-pencil"></i>
                        </a>
                        @if($user->id !== auth()->id())
                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="d-inline" onsubmit="return confirm('确认删除该用户？')">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-5">暂无用户数据</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($users->hasPages())
    <div class="card-body border-top py-2">
        {{ $users->links() }}
    </div>
    @endif
</div>
@endsection

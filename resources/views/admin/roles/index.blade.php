@extends('admin.layouts.app')
@section('title', '角色管理')
@section('page-title', '角色权限管理')

@section('content')
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between">
        <span><i class="bi bi-person-badge me-2 text-primary"></i>角色列表</span>
        <a href="{{ route('admin.roles.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i>新建角色
        </a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr><th>角色名称</th><th>用户数</th><th>权限数</th><th>创建时间</th><th>操作</th></tr>
            </thead>
            <tbody>
            @forelse($roles as $role)
                <tr>
                    <td>
                        <span class="badge px-3 py-2 rounded-pill" style="background:#ede9fe;color:#4f46e5;font-size:.875rem;">
                            <i class="bi bi-shield-check me-1"></i>{{ $role->name }}
                        </span>
                    </td>
                    <td><span class="badge bg-light text-dark">{{ $role->users_count }} 人</span></td>
                    <td><span class="badge bg-light text-dark">{{ $role->permissions_count }} 项</span></td>
                    <td class="text-muted small">{{ $role->created_at->format('Y-m-d') }}</td>
                    <td>
                        <a href="{{ route('admin.roles.edit', $role) }}" class="btn btn-sm btn-outline-primary me-1">
                            <i class="bi bi-pencil"></i>
                        </a>
                        @if($role->name !== 'super-admin')
                        <form method="POST" action="{{ route('admin.roles.destroy', $role) }}" class="d-inline" onsubmit="return confirm('确认删除该角色？')">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-5">暂无角色数据</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($roles->hasPages())
    <div class="card-body border-top py-2">{{ $roles->links() }}</div>
    @endif
</div>
@endsection

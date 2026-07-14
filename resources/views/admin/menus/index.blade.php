@extends('admin.layouts.app')
@section('title', '菜单管理')
@section('page-title', '菜单管理')

@section('content')
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between">
        <span><i class="bi bi-layout-sidebar me-2 text-primary"></i>菜单列表</span>
        <a href="{{ route('admin.menus.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i>新建菜单
        </a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr><th style="width:40px"></th><th>菜单名称</th><th>图标</th><th>路由/URL</th><th>权限标识</th><th>排序</th><th>状态</th><th>操作</th></tr>
            </thead>
            <tbody>
            @forelse($menus as $menu)
                <tr class="table-light fw-500">
                    <td class="text-muted small">{{ $menu->id }}</td>
                    <td>
                        <i class="{{ $menu->icon ?: 'bi bi-folder' }} me-2 text-primary"></i>
                        {{ $menu->name }}
                    </td>
                    <td><code class="small">{{ $menu->icon }}</code></td>
                    <td class="text-muted small">{{ $menu->route ?: $menu->url }}</td>
                    <td><code class="small text-muted">{{ $menu->permission }}</code></td>
                    <td>{{ $menu->sort }}</td>
                    <td>
                        @if($menu->status)
                            <span class="badge badge-status-active">显示</span>
                        @else
                            <span class="badge badge-status-inactive">隐藏</span>
                        @endif
                    </td>
                    <td>
                        <a href="{{ route('admin.menus.edit', $menu) }}" class="btn btn-sm btn-outline-primary me-1">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <form method="POST" action="{{ route('admin.menus.destroy', $menu) }}" class="d-inline" onsubmit="return confirm('确认删除？')">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
                @foreach($menu->children as $child)
                <tr>
                    <td class="text-muted small ps-3">{{ $child->id }}</td>
                    <td class="ps-4">
                        <span class="text-muted me-1">└</span>
                        <i class="{{ $child->icon ?: 'bi bi-dash' }} me-2 text-secondary"></i>
                        {{ $child->name }}
                    </td>
                    <td><code class="small">{{ $child->icon }}</code></td>
                    <td class="text-muted small">{{ $child->route ?: $child->url }}</td>
                    <td><code class="small text-muted">{{ $child->permission }}</code></td>
                    <td>{{ $child->sort }}</td>
                    <td>
                        @if($child->status)
                            <span class="badge badge-status-active">显示</span>
                        @else
                            <span class="badge badge-status-inactive">隐藏</span>
                        @endif
                    </td>
                    <td>
                        <a href="{{ route('admin.menus.edit', $child) }}" class="btn btn-sm btn-outline-primary me-1">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <form method="POST" action="{{ route('admin.menus.destroy', $child) }}" class="d-inline" onsubmit="return confirm('确认删除？')">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
                @endforeach
            @empty
                <tr><td colspan="8" class="text-center text-muted py-5">暂无菜单数据</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

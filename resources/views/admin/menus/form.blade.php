@extends('admin.layouts.app')
@section('title', $menu->exists ? '编辑菜单' : '新增菜单')
@section('content')
<div class="card">
    <div class="card-body">
        <form method="post" action="{{ $menu->exists ? route('admin.menus.update', $menu) : route('admin.menus.store') }}">
            @csrf
            @if($menu->exists) @method('PUT') @endif
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">上级</label>
                    <select class="form-select" name="parent_id">
                        <option value="0">顶级分组</option>
                        @foreach($parents as $p)
                            <option value="{{ $p->id }}" {{ old('parent_id', $menu->parent_id) == $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">名称</label>
                    <input class="form-control" name="name" value="{{ old('name', $menu->name) }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">图标</label>
                    <input class="form-control" name="icon" value="{{ old('icon', $menu->icon) }}" placeholder="bi bi-house">
                </div>
                <div class="col-md-6">
                    <label class="form-label">路由名称</label>
                    <input class="form-control" name="route" value="{{ old('route', $menu->route) }}" placeholder="admin.users.index">
                </div>
                <div class="col-md-6">
                    <label class="form-label">URL</label>
                    <input class="form-control" name="url" value="{{ old('url', $menu->url) }}" placeholder="/custom-path">
                </div>
                <div class="col-md-6">
                    <label class="form-label">权限标识</label>
                    <select class="form-select" name="permission">
                        <option value="">-- 不限 --</option>
                        @foreach($permissions as $p)
                            <option value="{{ $p }}" {{ old('permission', $menu->permission) == $p ? 'selected' : '' }}>{{ $p }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">排序</label>
                    <input class="form-control" name="sort" type="number" value="{{ old('sort', $menu->sort ?? 0) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">状态</label>
                    <select class="form-select" name="status">
                        <option value="1" {{ old('status', $menu->status ?? 1) == 1 ? 'selected' : '' }}>启用</option>
                        <option value="0" {{ old('status', $menu->status ?? 1) == 0 ? 'selected' : '' }}>禁用</option>
                    </select>
                </div>
            </div>
            <div class="mt-3">
                <button class="btn btn-primary">保存</button>
                <a class="btn btn-outline-secondary" href="{{ route('admin.menus.index') }}">返回</a>
            </div>
        </form>
    </div>
</div>
@endsection

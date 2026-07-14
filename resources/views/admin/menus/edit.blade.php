@extends('admin.layouts.app')
@section('title', '编辑菜单')
@section('page-title', '编辑菜单')

@section('content')
<div class="row justify-content-center">
<div class="col-lg-7">
<div class="card">
    <div class="card-header"><i class="bi bi-pencil-square me-2 text-primary"></i>编辑菜单 — {{ $menu->name }}</div>
    <div class="card-body">
        <form method="POST" action="{{ route('admin.menus.update', $menu) }}">
            @csrf @method('PUT')
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">菜单名称 <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $menu->name) }}" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label">上级菜单</label>
                    <select name="parent_id" class="form-select">
                        <option value="0" {{ old('parent_id', $menu->parent_id)==0?'selected':'' }}>-- 顶级菜单 --</option>
                        @foreach($parents as $parent)
                            <option value="{{ $parent->id }}" {{ old('parent_id', $menu->parent_id)==$parent->id?'selected':'' }}>{{ $parent->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">图标</label>
                    <div class="input-group">
                        <span class="input-group-text" id="icon-preview"><i class="{{ old('icon', $menu->icon) ?: 'bi bi-question-circle' }}"></i></span>
                        <input type="text" name="icon" id="icon-input" class="form-control" value="{{ old('icon', $menu->icon) }}" placeholder="bi bi-house">
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label">路由名称</label>
                    <input type="text" name="route" class="form-control" value="{{ old('route', $menu->route) }}" placeholder="admin.users.index">
                </div>
                <div class="col-md-6">
                    <label class="form-label">URL路径</label>
                    <input type="text" name="url" class="form-control" value="{{ old('url', $menu->url) }}" placeholder="/admin/users">
                </div>
                <div class="col-md-6">
                    <label class="form-label">权限标识</label>
                    <input type="text" name="permission" class="form-control" value="{{ old('permission', $menu->permission) }}" placeholder="users.list">
                </div>
                <div class="col-md-4">
                    <label class="form-label">排序</label>
                    <input type="number" name="sort" class="form-control" value="{{ old('sort', $menu->sort) }}" min="0">
                </div>
                <div class="col-md-4">
                    <label class="form-label">状态</label>
                    <select name="status" class="form-select">
                        <option value="1" {{ old('status', $menu->status)==1?'selected':'' }}>显示</option>
                        <option value="0" {{ old('status', $menu->status)==0?'selected':'' }}>隐藏</option>
                    </select>
                </div>
            </div>
            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>保存</button>
                <a href="{{ route('admin.menus.index') }}" class="btn btn-outline-secondary">取消</a>
            </div>
        </form>
    </div>
</div>
</div>
</div>
@endsection
@push('scripts')
<script>
document.getElementById('icon-input').addEventListener('input', function() {
    document.getElementById('icon-preview').innerHTML = '<i class="' + this.value + '"></i>';
});
</script>
@endpush

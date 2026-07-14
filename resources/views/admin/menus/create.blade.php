@extends('admin.layouts.app')
@section('title', '新建菜单')
@section('page-title', '新建菜单')

@section('content')
<div class="row justify-content-center">
<div class="col-lg-7">
<div class="card">
    <div class="card-header"><i class="bi bi-plus-circle me-2 text-primary"></i>新建菜单</div>
    <div class="card-body">
        <form method="POST" action="{{ route('admin.menus.store') }}">
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">菜单名称 <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label">上级菜单</label>
                    <select name="parent_id" class="form-select">
                        <option value="0">-- 顶级菜单 --</option>
                        @foreach($parents as $parent)
                            <option value="{{ $parent->id }}" {{ old('parent_id')==$parent->id?'selected':'' }}>{{ $parent->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">图标 <small class="text-muted">（Bootstrap Icons class）</small></label>
                    <div class="input-group">
                        <span class="input-group-text" id="icon-preview"><i class="bi bi-question-circle"></i></span>
                        <input type="text" name="icon" id="icon-input" class="form-control" value="{{ old('icon') }}" placeholder="bi bi-house">
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label">路由名称</label>
                    <input type="text" name="route" class="form-control" value="{{ old('route') }}" placeholder="admin.users.index">
                </div>
                <div class="col-md-6">
                    <label class="form-label">URL路径</label>
                    <input type="text" name="url" class="form-control" value="{{ old('url') }}" placeholder="/admin/users">
                </div>
                <div class="col-md-6">
                    <label class="form-label">权限标识</label>
                    <input type="text" name="permission" class="form-control" value="{{ old('permission') }}" placeholder="users.list">
                </div>
                <div class="col-md-4">
                    <label class="form-label">排序</label>
                    <input type="number" name="sort" class="form-control" value="{{ old('sort', 0) }}" min="0">
                </div>
                <div class="col-md-4">
                    <label class="form-label">状态</label>
                    <select name="status" class="form-select">
                        <option value="1" {{ old('status','1')=='1'?'selected':'' }}>显示</option>
                        <option value="0" {{ old('status')=='0'?'selected':'' }}>隐藏</option>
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

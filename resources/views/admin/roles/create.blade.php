@extends('admin.layouts.app')
@section('title', '新建角色')
@section('page-title', '新建角色')

@section('content')
<div class="row justify-content-center">
<div class="col-lg-8">
<div class="card">
    <div class="card-header"><i class="bi bi-shield-plus me-2 text-primary"></i>新建角色</div>
    <div class="card-body">
        <form method="POST" action="{{ route('admin.roles.store') }}">
            @csrf
            <div class="mb-3">
                <label class="form-label">角色名称 <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                       value="{{ old('name') }}" placeholder="如：editor, moderator" required>
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-3">
                <label class="form-label">分配权限</label>
                @foreach($permissions as $module => $perms)
                <div class="mb-2">
                    <div class="fw-600 small text-muted mb-1 text-uppercase">{{ $module }}</div>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach($perms as $perm)
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="checkbox" name="permissions[]"
                                   value="{{ $perm->name }}" id="perm_{{ $perm->id }}"
                                   {{ in_array($perm->name, old('permissions', [])) ? 'checked' : '' }}>
                            <label class="form-check-label small" for="perm_{{ $perm->id }}">{{ $perm->name }}</label>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endforeach
            </div>
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>保存</button>
                <a href="{{ route('admin.roles.index') }}" class="btn btn-outline-secondary">取消</a>
            </div>
        </form>
    </div>
</div>
</div>
</div>
@endsection

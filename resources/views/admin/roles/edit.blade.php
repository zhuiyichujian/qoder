@extends('admin.layouts.app')
@section('title', '编辑角色')
@section('page-title', '编辑角色')

@section('content')
<div class="row justify-content-center">
<div class="col-lg-8">
<div class="card">
    <div class="card-header"><i class="bi bi-pencil-square me-2 text-primary"></i>编辑角色 — {{ $role->name }}</div>
    <div class="card-body">
        <form method="POST" action="{{ route('admin.roles.update', $role) }}">
            @csrf @method('PUT')
            <div class="mb-3">
                <label class="form-label">角色名称 <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                       value="{{ old('name', $role->name) }}" required>
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-3">
                <label class="form-label d-flex align-items-center justify-content-between">
                    分配权限
                    <button type="button" class="btn btn-link btn-sm p-0" onclick="toggleAll()">全选/取消</button>
                </label>
                @foreach($permissions as $module => $perms)
                <div class="mb-3 border rounded p-3">
                    <div class="fw-600 small mb-2 d-flex align-items-center gap-2">
                        <span class="badge" style="background:#ede9fe;color:#4f46e5;text-transform:uppercase">{{ $module }}</span>
                    </div>
                    <div class="d-flex flex-wrap gap-3">
                        @foreach($perms as $perm)
                        <div class="form-check form-check-inline perm-check">
                            <input class="form-check-input perm-cb" type="checkbox" name="permissions[]"
                                   value="{{ $perm->name }}" id="perm_{{ $perm->id }}"
                                   {{ in_array($perm->name, old('permissions', $rolePermissions)) ? 'checked' : '' }}>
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
@push('scripts')
<script>
function toggleAll() {
    const cbs = document.querySelectorAll('.perm-cb');
    const anyUnchecked = Array.from(cbs).some(cb => !cb.checked);
    cbs.forEach(cb => cb.checked = anyUnchecked);
}
</script>
@endpush

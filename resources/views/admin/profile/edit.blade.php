@extends('admin.layouts.app')
@section('title', '个人资料')
@section('page-title', '个人资料')

@push('styles')
<style>
    .profile-card { max-width: 600px; }
    .avatar-wrapper {
        position: relative;
        width: 100px; height: 100px;
        border-radius: 50%; overflow: hidden;
        border: 3px solid #e9ecef;
        cursor: pointer;
        transition: border-color .2s;
    }
    .avatar-wrapper:hover { border-color: var(--primary); }
    .avatar-wrapper img {
        width: 100%; height: 100%; object-fit: cover;
    }
    .avatar-placeholder {
        width: 100%; height: 100%;
        background: var(--primary); color: #fff;
        display: flex; align-items: center; justify-content: center;
        font-size: 2.5rem; font-weight: 700;
    }
    .avatar-overlay {
        position: absolute; inset: 0;
        background: rgba(0,0,0,.5); color: #fff;
        display: flex; align-items: center; justify-content: center;
        opacity: 0; transition: opacity .2s;
        font-size: .75rem;
    }
    .avatar-wrapper:hover .avatar-overlay { opacity: 1; }
    .avatar-input { display: none; }
    .avatar-preview-name {
        font-size: .8rem; color: #6c757d; margin-top: .5rem;
    }
</style>
@endpush

@section('content')
<div class="card profile-card">
    <div class="card-header">
        <i class="bi bi-person-circle me-2 text-primary"></i>修改个人资料
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('admin.profile.update') }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <!-- 头像 -->
            <div class="mb-4 text-center">
                <label class="d-inline-block">
                    <div class="avatar-wrapper mx-auto" id="avatarWrapper">
                        @if($user->avatar)
                            <img src="{{ asset('storage/' . $user->avatar) }}" alt="头像" id="avatarPreview">
                        @else
                            <div class="avatar-placeholder" id="avatarPlaceholder">
                                {{ strtoupper(substr($user->name, 0, 1)) }}
                            </div>
                        @endif
                        <div class="avatar-overlay">
                            <i class="bi bi-camera fs-5"></i>
                        </div>
                    </div>
                    <input type="file" name="avatar" class="avatar-input" id="avatarInput" accept="image/*">
                </label>
                <div class="avatar-preview-name" id="avatarFileName"></div>
                @error('avatar')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
            </div>

            <!-- 用户名 -->
            <div class="mb-3">
                <label class="form-label fw-500">用户名</label>
                <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                       value="{{ old('name', $user->name) }}" placeholder="请输入用户名">
                @error('name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <!-- 邮箱（只读） -->
            <div class="mb-4">
                <label class="form-label fw-500">邮箱</label>
                <input type="email" class="form-control" value="{{ $user->email }}" disabled>
                <div class="form-text">邮箱不可修改</div>
            </div>

            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg me-1"></i>保存修改
            </button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('avatarInput').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (!file) return;

    if (file.size > 2 * 1024 * 1024) {
        alert('图片不能超过 2MB');
        e.target.value = '';
        return;
    }

    const reader = new FileReader();
    reader.onload = function(ev) {
        const wrapper = document.getElementById('avatarWrapper');
        const placeholder = document.getElementById('avatarPlaceholder');
        let img = document.getElementById('avatarPreview');

        if (placeholder) placeholder.style.display = 'none';

        if (!img) {
            img = document.createElement('img');
            img.id = 'avatarPreview';
            wrapper.insertBefore(img, wrapper.firstChild);
        }
        img.src = ev.target.result;
    };
    reader.readAsDataURL(file);

    document.getElementById('avatarFileName').textContent = file.name;
});
</script>
@endpush

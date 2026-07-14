@extends('admin.layouts.app')
@section('title', '文章管理')
@section('page-title', '文章管理')

@section('content')
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between">
        <span><i class="bi bi-file-earmark-text me-2 text-primary"></i>文章列表</span>
        <a href="{{ route('admin.articles.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i>写文章
        </a>
    </div>
    <div class="card-body border-bottom py-2">
        <form method="GET" class="d-flex gap-2 flex-wrap">
            <input type="text" name="search" class="form-control form-control-sm" style="width:220px" placeholder="搜索标题" value="{{ request('search') }}">
            <select name="status" class="form-select form-select-sm" style="width:120px">
                <option value="">全部状态</option>
                <option value="published" {{ request('status')=='published'?'selected':'' }}>已发布</option>
                <option value="draft" {{ request('status')=='draft'?'selected':'' }}>草稿</option>
            </select>
            <button type="submit" class="btn btn-sm btn-outline-primary">筛选</button>
            <a href="{{ route('admin.articles.index') }}" class="btn btn-sm btn-outline-secondary">重置</a>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr><th width="60">封面</th><th>标题</th><th>作者</th><th>分类</th><th>浏览</th><th>状态</th><th>发布时间</th><th>操作</th></tr>
            </thead>
            <tbody>
            @forelse($articles as $article)
                <tr>
                    <td>
                        @if($article->cover)
                            <img src="{{ asset('storage/' . $article->cover) }}" alt="" style="width:48px;height:36px;object-fit:cover;border-radius:4px;">
                        @else
                            <div style="width:48px;height:36px;background:#f1f5f9;border-radius:4px;display:flex;align-items:center;justify-content:center;">
                                <i class="bi bi-image text-muted" style="font-size:.8rem"></i>
                            </div>
                        @endif
                    </td>
                    <td style="max-width:280px">
                        <div class="text-truncate fw-500">{{ $article->title }}</div>
                        @if($article->tags)
                            @foreach($article->tags_array as $tag)
                                <span class="badge bg-light text-secondary me-1" style="font-size:.7rem">{{ $tag }}</span>
                            @endforeach
                        @endif
                    </td>
                    <td class="text-muted">{{ $article->author->name ?? '-' }}</td>
                    <td>
                        @if($article->category)
                            <span class="badge bg-light text-dark">{{ $article->category }}</span>
                        @else
                            <span class="text-muted">-</span>
                        @endif
                    </td>
                    <td class="text-muted">{{ $article->views }}</td>
                    <td>
                        @if($article->status)
                            <span class="badge badge-status-active">已发布</span>
                        @else
                            <span class="badge" style="background:#f1f5f9;color:#64748b">草稿</span>
                        @endif
                    </td>
                    <td class="text-muted small">{{ $article->published_at?->format('Y-m-d') ?? '-' }}</td>
                    <td>
                        <a href="{{ route('admin.articles.edit', $article) }}" class="btn btn-sm btn-outline-primary me-1">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <form method="POST" action="{{ route('admin.articles.destroy', $article) }}" class="d-inline" onsubmit="return confirm('确认删除该文章？')">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-5">暂无文章，<a href="{{ route('admin.articles.create') }}">写第一篇</a></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($articles->hasPages())
    <div class="card-body border-top py-2">{{ $articles->links() }}</div>
    @endif
</div>
@endsection

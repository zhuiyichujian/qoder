@extends('front.layouts.app')
@section('title', '文章列表')

@push('styles')
<style>
    /* ── Hero ── */
    .hero {
        background: linear-gradient(135deg, #f0f4ff 0%, #faf5ff 50%, #f0fdf4 100%);
        padding: 4rem 1.5rem 3rem;
        text-align: center;
        position: relative;
        overflow: hidden;
    }
    .hero::before {
        content: '';
        position: absolute; inset: 0;
        background: url('/images/blog-hero.png') center/cover no-repeat;
        opacity: .06;
    }
    .hero-content { position: relative; z-index: 1; }
    .hero-badge {
        display: inline-flex; align-items: center; gap: .4rem;
        background: rgba(99,102,241,.1); color: #4f46e5;
        border: 1px solid rgba(99,102,241,.2);
        font-size: .75rem; font-weight: 600; letter-spacing: .5px;
        text-transform: uppercase; padding: .3rem .85rem;
        border-radius: 100px; margin-bottom: 1rem;
    }
    .hero-title {
        font-size: clamp(1.8rem, 4vw, 2.8rem);
        font-weight: 800;
        color: var(--text-heading);
        letter-spacing: -.5px;
        line-height: 1.2;
        margin-bottom: .75rem;
    }
    .hero-title span { color: var(--primary); }
    .hero-sub { color: var(--text-muted); font-size: 1rem; margin-bottom: 2rem; }

    /* ── 搜索栏 ── */
    .search-bar {
        max-width: 560px; margin: 0 auto;
        display: flex; gap: .5rem;
        background: #fff; border: 1px solid var(--border);
        border-radius: 12px; padding: .4rem .4rem .4rem .75rem;
        box-shadow: 0 4px 20px rgba(0,0,0,.06);
    }
    .search-bar input {
        flex: 1; border: none; outline: none;
        font-size: .9rem; font-family: inherit; color: var(--text-heading);
        background: transparent;
    }
    .search-bar input::placeholder { color: var(--text-muted); }
    .search-bar button {
        background: var(--primary); color: #fff; border: none;
        border-radius: 8px; padding: .5rem 1.25rem;
        font-size: .875rem; font-weight: 600; cursor: pointer;
        transition: opacity .15s; white-space: nowrap;
        display: flex; align-items: center; gap: .4rem;
        font-family: inherit;
    }
    .search-bar button:hover { opacity: .88; }

    /* ── 分类筛选 ── */
    .filter-bar {
        display: flex; align-items: center; gap: .5rem;
        flex-wrap: wrap; padding: 1.25rem 0;
        border-bottom: 1px solid var(--border);
        margin-bottom: 2rem;
    }
    .filter-label { font-size: .78rem; font-weight: 600; color: var(--text-muted); margin-right: .25rem; }
    .cat-tag {
        display: inline-flex; align-items: center; gap: .3rem;
        padding: .3rem .85rem; border-radius: 100px;
        border: 1px solid var(--border); background: #fff;
        font-size: .8rem; font-weight: 500; color: var(--text-body);
        cursor: pointer; transition: all .15s; text-decoration: none;
    }
    .cat-tag:hover { border-color: var(--primary); color: var(--primary); background: rgba(99,102,241,.05); }
    .cat-tag.active { background: var(--primary); color: #fff; border-color: var(--primary); }

    /* ── 文章卡片 ── */
    .articles-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
        gap: 1.5rem;
        margin-bottom: 3rem;
    }
    .article-card {
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: var(--radius);
        overflow: hidden;
        transition: transform .2s, box-shadow .2s;
        display: flex; flex-direction: column;
        text-decoration: none;
    }
    .article-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 12px 32px rgba(0,0,0,.08);
    }
    .card-cover {
        width: 100%; height: 180px; overflow: hidden;
    }
    .card-cover img {
        width: 100%; height: 100%; object-fit: cover;
        transition: transform .3s;
    }
    .article-card:hover .card-cover img { transform: scale(1.05); }
    .card-category-strip {
        height: 4px;
        background: linear-gradient(90deg, var(--primary), #7c3aed);
    }
    .card-body { padding: 1.35rem; flex: 1; display: flex; flex-direction: column; }
    .card-meta {
        display: flex; align-items: center; gap: .5rem;
        font-size: .75rem; color: var(--text-muted); margin-bottom: .65rem;
        flex-wrap: wrap;
    }
    .card-category {
        background: rgba(99,102,241,.08); color: var(--primary);
        padding: .15rem .6rem; border-radius: 100px;
        font-weight: 600; font-size: .7rem; text-transform: uppercase; letter-spacing: .3px;
    }
    .card-dot { width: 3px; height: 3px; border-radius: 50%; background: var(--border); }
    .card-title {
        font-size: 1.05rem; font-weight: 700; color: var(--text-heading);
        line-height: 1.4; margin-bottom: .6rem;
        display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
        transition: color .15s;
    }
    .article-card:hover .card-title { color: var(--primary); }
    .card-summary {
        font-size: .85rem; color: var(--text-muted); line-height: 1.65;
        display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;
        flex: 1;
    }
    .card-footer {
        padding: .85rem 1.35rem;
        border-top: 1px solid var(--border);
        display: flex; align-items: center; justify-content: space-between;
        font-size: .78rem;
    }
    .card-author { display: flex; align-items: center; gap: .45rem; color: var(--text-muted); }
    .author-avatar {
        width: 22px; height: 22px; border-radius: 50%;
        background: var(--primary); color: #fff;
        display: flex; align-items: center; justify-content: center;
        font-size: .62rem; font-weight: 700; flex-shrink: 0;
    }
    .card-read-more {
        display: flex; align-items: center; gap: .25rem;
        color: var(--primary); font-weight: 600; font-size: .78rem;
        transition: gap .15s;
    }
    .article-card:hover .card-read-more { gap: .45rem; }

    /* ── 标签 ── */
    .card-tags { display: flex; flex-wrap: wrap; gap: .3rem; margin-top: .7rem; }
    .tag {
        font-size: .68rem; background: var(--bg); border: 1px solid var(--border);
        border-radius: 4px; padding: .1rem .45rem; color: var(--text-muted);
    }

    /* ── 空状态 ── */
    .empty-state {
        text-align: center; padding: 5rem 1rem; color: var(--text-muted);
    }
    .empty-state i { font-size: 3rem; margin-bottom: 1rem; display: block; opacity: .4; }
    .empty-state p { font-size: .95rem; }

    /* ── 结果摘要 ── */
    .result-summary {
        font-size: .83rem; color: var(--text-muted); margin-bottom: 1.25rem;
    }
    .result-summary strong { color: var(--text-heading); }

    /* 分类对应颜色 */
    .strip-0 { background: linear-gradient(90deg, #4f46e5, #7c3aed); }
    .strip-1 { background: linear-gradient(90deg, #0ea5e9, #38bdf8); }
    .strip-2 { background: linear-gradient(90deg, #10b981, #34d399); }
    .strip-3 { background: linear-gradient(90deg, #f59e0b, #fbbf24); }
    .strip-4 { background: linear-gradient(90deg, #ef4444, #f87171); }
    .strip-5 { background: linear-gradient(90deg, #8b5cf6, #a78bfa); }
</style>
@endpush

@section('content')
<!-- Hero -->
<section class="hero">
    <div class="hero-content">
        <div class="hero-badge"><i class="bi bi-journal-text"></i> 技术博客</div>
        <h1 class="hero-title">探索<span>知识</span>，分享想法</h1>
        <p class="hero-sub">记录技术探索与思考，{{ $articles->total() }} 篇文章等你阅读</p>
        <form method="GET" action="{{ route('blog.index') }}" class="search-bar">
            @if($category)
                <input type="hidden" name="category" value="{{ $category }}">
            @endif
            <input type="text" name="search" value="{{ $search }}" placeholder="搜索文章标题、标签...">
            <button type="submit"><i class="bi bi-search"></i> 搜索</button>
        </form>
    </div>
</section>

<div class="container" style="padding-top:2rem">
    <!-- 分类筛选 -->
    @if($categories->count())
    <div class="filter-bar">
        <span class="filter-label">分类：</span>
        <a href="{{ route('blog.index', array_filter(['search' => $search])) }}"
           class="cat-tag {{ !$category ? 'active' : '' }}">
            <i class="bi bi-grid"></i> 全部
        </a>
        @foreach($categories as $cat)
        <a href="{{ route('blog.index', array_filter(['search' => $search, 'category' => $cat])) }}"
           class="cat-tag {{ $category === $cat ? 'active' : '' }}">
            {{ $cat }}
        </a>
        @endforeach
    </div>
    @endif

    <!-- 结果摘要 -->
    @if($search || $category)
    <p class="result-summary">
        共找到 <strong>{{ $articles->total() }}</strong> 篇文章
        @if($search)，关键词：<strong>「{{ $search }}」</strong>@endif
        @if($category)，分类：<strong>{{ $category }}</strong>@endif
        &nbsp;·&nbsp;
        <a href="{{ route('blog.index') }}" style="color:var(--primary)">清除筛选</a>
    </p>
    @endif

    <!-- 文章列表 -->
    @if($articles->count())
    <div class="articles-grid">
        @foreach($articles as $i => $article)
        <a href="{{ route('blog.show', $article->encrypted_id) }}" class="article-card">
            @if($article->cover)
                <div class="card-cover">
                    <img src="{{ asset('storage/' . $article->cover) }}" alt="{{ $article->title }}">
                </div>
            @else
                <div class="card-category-strip strip-{{ $i % 6 }}"></div>
            @endif
            <div class="card-body">
                <div class="card-meta">
                    @if($article->category)
                        <span class="card-category">{{ $article->category }}</span>
                        <span class="card-dot"></span>
                    @endif
                    <span>{{ $article->published_at?->format('Y-m-d') }}</span>
                    <span class="card-dot"></span>
                    <span><i class="bi bi-eye" style="font-size:.7rem"></i> {{ $article->views }}</span>
                </div>
                <div class="card-title">{{ $article->title }}</div>
                @if($article->summary)
                    <p class="card-summary">{{ $article->summary }}</p>
                @endif
                @if($article->tags_array)
                <div class="card-tags">
                    @foreach(array_slice($article->tags_array, 0, 3) as $tag)
                        <span class="tag">{{ $tag }}</span>
                    @endforeach
                </div>
                @endif
            </div>
            <div class="card-footer">
                <div class="card-author">
                    <div class="author-avatar">{{ strtoupper(substr($article->author?->name ?? 'U', 0, 1)) }}</div>
                    <span>{{ $article->author?->name ?? '匿名' }}</span>
                </div>
                <span class="card-read-more">阅读全文 <i class="bi bi-arrow-right"></i></span>
            </div>
        </a>
        @endforeach
    </div>

    <!-- 分页 -->
    @if($articles->hasPages())
    <div style="display:flex;justify-content:center;margin-bottom:2rem">
        {{ $articles->links('front.pagination') }}
    </div>
    @endif

    @else
    <div class="empty-state">
        <i class="bi bi-file-earmark-text"></i>
        <p>暂无符合条件的文章</p>
        @if($search || $category)
            <a href="{{ route('blog.index') }}" style="color:var(--primary);font-size:.875rem;margin-top:.5rem;display:inline-block">
                查看全部文章
            </a>
        @endif
    </div>
    @endif
</div>
@endsection

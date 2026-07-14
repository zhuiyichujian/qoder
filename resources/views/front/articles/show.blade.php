@extends('front.layouts.app')
@section('title', $article->title)
@section('meta-desc', $article->summary ?: Str::limit(strip_tags($article->content_html), 160))

@push('styles')
<style>
    .article-hero {
        background: linear-gradient(135deg, #f0f4ff 0%, #faf5ff 100%);
        padding: 3.5rem 1.5rem 2.5rem;
        border-bottom: 1px solid var(--border);
    }
    .article-hero-inner { max-width: 780px; margin: 0 auto; }
    .article-breadcrumb {
        display: flex; align-items: center; gap: .5rem;
        font-size: .78rem; color: var(--text-muted); margin-bottom: 1.25rem;
    }
    .article-breadcrumb a { color: var(--primary); }
    .article-breadcrumb i { font-size: .65rem; }
    .article-category {
        display: inline-flex; align-items: center;
        background: rgba(99,102,241,.1); color: var(--primary);
        padding: .25rem .85rem; border-radius: 100px;
        font-size: .75rem; font-weight: 700; letter-spacing: .3px;
        text-transform: uppercase; margin-bottom: .9rem;
    }
    .article-title {
        font-size: clamp(1.6rem, 3.5vw, 2.4rem);
        font-weight: 800; color: var(--text-heading);
        letter-spacing: -.5px; line-height: 1.25;
        margin-bottom: 1rem;
    }
    .article-meta {
        display: flex; align-items: center; flex-wrap: wrap; gap: 1rem;
        font-size: .82rem; color: var(--text-muted);
    }
    .meta-item { display: flex; align-items: center; gap: .35rem; }
    .author-avatar-lg {
        width: 30px; height: 30px; border-radius: 50%;
        background: var(--primary); color: #fff;
        display: flex; align-items: center; justify-content: center;
        font-size: .78rem; font-weight: 700;
    }

    /* ── 文章标签 ── */
    .article-tags { display: flex; flex-wrap: wrap; gap: .4rem; margin-top: 1rem; }
    .article-cover {
        margin-top: 1.5rem; border-radius: 12px; overflow: hidden;
    }
    .article-cover img {
        width: 100%; max-height: 400px; object-fit: cover; display: block;
    }
    .article-tag {
        font-size: .75rem; background: #fff; border: 1px solid var(--border);
        border-radius: 6px; padding: .2rem .65rem; color: var(--text-muted);
        transition: all .15s;
    }
    .article-tag:hover { border-color: var(--primary); color: var(--primary); }

    /* ── 内容区 ── */
    .article-layout {
        max-width: 1100px; margin: 0 auto; padding: 2.5rem 1.5rem;
        display: grid; grid-template-columns: 1fr 260px; gap: 3rem;
    }
    @media (max-width: 768px) {
        .article-layout { grid-template-columns: 1fr; }
        .article-sidebar { display: none; }
    }

    /* ── 正文排版 ── */
    .article-content {
        min-width: 0;
        font-size: 1rem; line-height: 1.85; color: var(--text-body);
    }
    .article-content h1,.article-content h2,.article-content h3,
    .article-content h4,.article-content h5 {
        color: var(--text-heading); font-weight: 700;
        margin: 1.75rem 0 .75rem; line-height: 1.3;
    }
    .article-content h2 { font-size: 1.4rem; border-bottom: 2px solid var(--border); padding-bottom: .4rem; }
    .article-content h3 { font-size: 1.15rem; }
    .article-content p { margin-bottom: 1.25rem; }
    .article-content a { color: var(--primary); text-decoration: underline; text-underline-offset: 3px; }
    .article-content img { border-radius: 10px; margin: 1.5rem auto; box-shadow: 0 4px 16px rgba(0,0,0,.08); }
    .article-content pre {
        background: #1e1e2d; color: #e2e8f0; padding: 1.25rem;
        border-radius: 10px; overflow-x: auto; margin: 1.5rem 0;
        font-size: .87rem; line-height: 1.6;
    }
    .article-content code {
        background: rgba(99,102,241,.08); color: var(--primary);
        padding: .15rem .4rem; border-radius: 4px; font-size: .875em;
    }
    .article-content pre code { background: none; color: inherit; padding: 0; }
    .article-content blockquote {
        border-left: 4px solid var(--primary); margin: 1.5rem 0;
        padding: .75rem 1.25rem; background: rgba(99,102,241,.04);
        border-radius: 0 8px 8px 0; color: var(--text-muted);
    }
    .article-content ul, .article-content ol { padding-left: 1.5rem; margin-bottom: 1.25rem; }
    .article-content li { margin-bottom: .4rem; }
    .article-content table { width: 100%; border-collapse: collapse; margin: 1.5rem 0; font-size: .9rem; }
    .article-content th, .article-content td { border: 1px solid var(--border); padding: .6rem .85rem; }
    .article-content th { background: var(--bg); font-weight: 600; color: var(--text-heading); }
    .article-content hr { border: none; border-top: 1px solid var(--border); margin: 2rem 0; }

    /* ── 侧边栏 ── */
    .article-sidebar { position: relative; }
    .sidebar-sticky { position: sticky; top: 80px; }
    .sidebar-card {
        background: #fff; border: 1px solid var(--border);
        border-radius: 12px; padding: 1.25rem; margin-bottom: 1.25rem;
    }
    .sidebar-title {
        font-size: .78rem; font-weight: 700; color: var(--text-muted);
        text-transform: uppercase; letter-spacing: .5px; margin-bottom: .85rem;
    }

    /* ── 相关文章 ── */
    .related-item {
        display: flex; flex-direction: column; gap: .2rem;
        padding: .65rem 0; border-bottom: 1px solid var(--border);
    }
    .related-item:last-child { border-bottom: none; padding-bottom: 0; }
    .related-title {
        font-size: .85rem; font-weight: 600; color: var(--text-heading);
        line-height: 1.4; transition: color .15s;
        display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
    }
    .related-item:hover .related-title { color: var(--primary); }
    .related-meta { font-size: .72rem; color: var(--text-muted); }

    /* ── 返回按钮 ── */
    .back-btn {
        display: inline-flex; align-items: center; gap: .4rem;
        color: var(--text-muted); font-size: .82rem; font-weight: 500;
        padding: .4rem 0; transition: color .15s; margin-bottom: 2rem;
    }
    .back-btn:hover { color: var(--primary); }
</style>
@endpush

@section('content')
<!-- 文章头部 -->
<div class="article-hero">
    <div class="article-hero-inner">
        <nav class="article-breadcrumb">
            <a href="{{ route('blog.index') }}">文章</a>
            <i class="bi bi-chevron-right"></i>
            @if($article->category)
                <a href="{{ route('blog.index', ['category' => $article->category]) }}">{{ $article->category }}</a>
                <i class="bi bi-chevron-right"></i>
            @endif
            <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:200px">{{ $article->title }}</span>
        </nav>

        @if($article->category)
            <div class="article-category">{{ $article->category }}</div>
        @endif

        <h1 class="article-title">{{ $article->title }}</h1>

        <div class="article-meta">
            <div class="meta-item">
                <div class="author-avatar-lg">{{ strtoupper(substr($article->author?->name ?? 'U', 0, 1)) }}</div>
                <span>{{ $article->author?->name ?? '匿名' }}</span>
            </div>
            <div class="meta-item"><i class="bi bi-calendar3"></i> {{ $article->published_at?->format('Y年m月d日') }}</div>
            <div class="meta-item"><i class="bi bi-eye"></i> {{ $article->views }} 次阅读</div>
            @if($article->editor_type === 'richtext')
                <div class="meta-item"><i class="bi bi-type-bold"></i> 富文本</div>
            @else
                <div class="meta-item"><i class="bi bi-markdown"></i> Markdown</div>
            @endif
        </div>

        @if($article->tags_array)
        <div class="article-tags">
            @foreach($article->tags_array as $tag)
                <a href="{{ route('blog.index', ['search' => $tag]) }}" class="article-tag">{{ $tag }}</a>
            @endforeach
        </div>
        @endif

        @if($article->cover)
        <div class="article-cover">
            <img src="{{ asset('storage/' . $article->cover) }}" alt="{{ $article->title }}">
        </div>
        @endif
    </div>
</div>

<!-- 正文 + 侧边栏 -->
<div class="article-layout">
    <div>
        <a href="{{ route('blog.index') }}" class="back-btn">
            <i class="bi bi-arrow-left"></i> 返回文章列表
        </a>
        <article class="article-content">
            {!! $article->content_html !!}
        </article>
    </div>

    <aside class="article-sidebar">
        <div class="sidebar-sticky">
            <!-- 文章信息 -->
            <div class="sidebar-card">
                <div class="sidebar-title">文章信息</div>
                <div style="font-size:.82rem;color:var(--text-muted);display:flex;flex-direction:column;gap:.5rem">
                    <div><i class="bi bi-person me-1"></i> {{ $article->author?->name ?? '匿名' }}</div>
                    <div><i class="bi bi-calendar3 me-1"></i> {{ $article->published_at?->format('Y-m-d') }}</div>
                    <div><i class="bi bi-eye me-1"></i> {{ $article->views }} 次阅读</div>
                    @if($article->category)
                    <div><i class="bi bi-folder me-1"></i>
                        <a href="{{ route('blog.index', ['category' => $article->category]) }}"
                           style="color:var(--primary)">{{ $article->category }}</a>
                    </div>
                    @endif
                </div>
            </div>

            <!-- 相关文章 -->
            @if($related->count())
            <div class="sidebar-card">
                <div class="sidebar-title">相关文章</div>
                @foreach($related as $rel)
                <a href="{{ route('blog.show', $rel->encrypted_id) }}" class="related-item">
                    <div class="related-title">{{ $rel->title }}</div>
                    <div class="related-meta">{{ $rel->published_at?->format('m-d') }} · {{ $rel->views }} 阅读</div>
                </a>
                @endforeach
            </div>
            @endif
        </div>
    </aside>
</div>
@endsection

@push('scripts')
<script>
// 代码块添加语言标签（可选增强）
document.querySelectorAll('.article-content pre code').forEach(el => {
    const classes = el.className.split(' ');
    const lang = classes.find(c => c.startsWith('language-'));
    if (lang) {
        const label = document.createElement('span');
        label.style.cssText = 'position:absolute;top:.5rem;right:.75rem;font-size:.65rem;color:#64748b;text-transform:uppercase;letter-spacing:.5px;';
        label.textContent = lang.replace('language-', '');
        el.parentElement.style.position = 'relative';
        el.parentElement.appendChild(label);
    }
});
</script>
@endpush

<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\ArticleViewLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ArticleFrontController extends Controller
{
    public function index(Request $request)
    {
        $query = Article::with('author')->published()->latest('published_at');

        $search   = $request->input('search', '');
        $category = $request->input('category', '');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('summary', 'like', "%{$search}%")
                  ->orWhere('tags', 'like', "%{$search}%");
            });
        }

        if ($category) {
            $query->where('category', $category);
        }

        $articles = $query->paginate(9)->withQueryString();

        // 分类列表（缓存 10 分钟，存储为数组避免反序列化问题）
        $categories = collect(Cache::remember('front_categories', 600, function () {
            return Article::published()
                ->whereNotNull('category')
                ->distinct()
                ->pluck('category')
                ->sort()
                ->values()
                ->toArray();
        }));

        return view('front.articles.index', compact('articles', 'categories', 'search', 'category'));
    }

    public function show(string $encryptedId)
    {
        $article = Article::findByEncryptedId($encryptedId);

        if (!$article || !$article->status) {
            abort(404);
        }

        // 增加浏览量（防刷：同一 IP 1 小时内只计一次）
        $cacheKey = 'article_view_' . $article->id . '_' . md5(request()->ip());
        if (!Cache::has($cacheKey)) {
            $article->increment('views');
            Cache::put($cacheKey, 1, 3600);

            // 记录详细访问日志
            ArticleViewLog::record(
                $article->id,
                request()->ip(),
                request()->userAgent(),
                request()->header('referer')
            );
        }

        // 相关文章
        $related = Article::published()
            ->where('id', '!=', $article->id)
            ->where('category', $article->category)
            ->latest('published_at')
            ->limit(4)
            ->get();

        return view('front.articles.show', compact('article', 'related'));
    }
}

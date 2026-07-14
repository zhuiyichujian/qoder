<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Article;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ArticleController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:articles.list', only: ['index']),
            new Middleware('permission:articles.create', only: ['create', 'store']),
            new Middleware('permission:articles.edit', only: ['edit', 'update']),
            new Middleware('permission:articles.delete', only: ['destroy']),
        ];
    }
    public function index(Request $request)
    {
        $query = Article::with('author')->latest();

        if ($search = $request->input('search')) {
            $query->where('title', 'like', "%{$search}%");
        }
        if ($status = $request->input('status')) {
            $query->where('status', $status == 'published' ? 1 : 0);
        }

        $articles = $query->paginate(15)->withQueryString();
        return view('admin.articles.index', compact('articles'));
    }

    public function create()
    {
        return view('admin.articles.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title'       => 'required|string|max:200',
            'content'     => 'required|string',
            'editor_type' => 'required|in:markdown,richtext',
            'summary'     => 'nullable|string|max:500',
            'category'    => 'nullable|string|max:50',
            'tags'        => 'nullable|string|max:200',
            'status'      => 'required|in:0,1',
            'cover'       => 'nullable|image|mimes:jpg,jpeg,png,gif,webp|max:2048',
        ], [
            'title.required'   => '请输入文章标题',
            'content.required' => '请输入文章内容',
        ]);

        $article = new Article();
        $article->user_id      = auth()->id();
        $article->title        = $data['title'];
        $article->slug         = Str::slug($data['title']) ?: Str::random(8);
        $article->summary      = $data['summary'] ?? null;
        $article->category     = $data['category'] ?? null;
        $article->tags         = $data['tags'] ?? null;
        $article->status       = $data['status'];
        $article->published_at = $data['status'] == 1 ? now() : null;
        $article->setContentAndHtml($data['content'], $data['editor_type']);

        if ($request->hasFile('cover')) {
            $article->cover = $request->file('cover')->store('covers', 'public');
        }

        $article->save();

        Cache::forget('front_categories');

        ActivityLog::record('create', 'articles', "发布文章: {$article->title}");
        return redirect()->route('admin.articles.index')->with('success', '文章创建成功');
    }

    public function edit(Article $article)
    {
        return view('admin.articles.edit', compact('article'));
    }

    public function update(Request $request, Article $article)
    {
        $data = $request->validate([
            'title'       => 'required|string|max:200',
            'content'     => 'required|string',
            'editor_type' => 'required|in:markdown,richtext',
            'summary'     => 'nullable|string|max:500',
            'category'    => 'nullable|string|max:50',
            'tags'        => 'nullable|string|max:200',
            'status'      => 'required|in:0,1',
            'cover'       => 'nullable|image|mimes:jpg,jpeg,png,gif,webp|max:2048',
        ]);

        $old = $article->only('title', 'status');

        if ($data['status'] == 1 && !$article->published_at) {
            $article->published_at = now();
        }
        $article->title    = $data['title'];
        $article->summary  = $data['summary'] ?? null;
        $article->category = $data['category'] ?? null;
        $article->tags     = $data['tags'] ?? null;
        $article->status   = $data['status'];
        $article->setContentAndHtml($data['content'], $data['editor_type']);

        if ($request->hasFile('cover')) {
            if ($article->cover && Storage::disk('public')->exists($article->cover)) {
                Storage::disk('public')->delete($article->cover);
            }
            $article->cover = $request->file('cover')->store('covers', 'public');
        }

        $article->save();

        Cache::forget('front_categories');

        ActivityLog::record('update', 'articles', "更新文章: {$article->title}", $old, $article->fresh()->only('title', 'status'));
        return redirect()->route('admin.articles.index')->with('success', '文章更新成功');
    }

    public function destroy(Article $article)
    {
        ActivityLog::record('delete', 'articles', "删除文章: {$article->title}");
        $article->delete();
        Cache::forget('front_categories');
        return back()->with('success', '文章删除成功');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\ArticleViewLog;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;

class ArticleStatsController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:stats.list', only: ['index']),
        ];
    }
    public function index(Request $request)
    {
        $days = $request->input('days', 30);

        // 总览数据
        $totalViews = Article::sum('views');
        $totalArticles = Article::count();
        $todayViews = ArticleViewLog::where('viewed_date', today())->count();
        $yesterdayViews = ArticleViewLog::where('viewed_date', today()->subDay())->count();

        // 文章点击量排行榜 Top 10
        $topArticles = Article::orderByDesc('views')
            ->limit(10)
            ->get(['id', 'title', 'slug', 'category', 'views', 'published_at']);

        // 最近 N 天每日趋势
        $startDate = now()->subDays($days - 1)->toDateString();
        $dailyTrend = ArticleViewLog::where('viewed_date', '>=', $startDate)
            ->select(DB::raw('viewed_date, COUNT(*) as view_count'))
            ->groupBy('viewed_date')
            ->orderBy('viewed_date')
            ->pluck('view_count', 'viewed_date')
            ->toArray();

        // 补全缺失的日期
        $trendData = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i)->toDateString();
            $trendData[] = [
                'date'  => $date,
                'views' => $dailyTrend[$date] ?? 0,
            ];
        }

        // 分类点击量统计
        $categoryStats = Article::whereNotNull('category')
            ->select('category', DB::raw('SUM(views) as total_views'), DB::raw('COUNT(*) as article_count'))
            ->groupBy('category')
            ->orderByDesc('total_views')
            ->get()
            ->toArray();

        // 最近访问记录
        $recentLogs = ArticleViewLog::with('article:id,title,slug')
            ->latest('created_at')
            ->limit(20)
            ->get();

        return view('admin.stats.index', compact(
            'totalViews', 'totalArticles', 'todayViews', 'yesterdayViews',
            'topArticles', 'trendData', 'categoryStats', 'recentLogs', 'days'
        ));
    }
}

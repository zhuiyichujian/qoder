<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Article;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = Cache::remember('dashboard_stats', 60, function () {
            return [
                'users'    => User::count(),
                'articles' => Article::count(),
                'published'=> Article::published()->count(),
                'logs'     => ActivityLog::count(),
            ];
        });

        $recentLogs = ActivityLog::with('user')
            ->latest()
            ->limit(10)
            ->get();

        $recentArticles = Article::with('author')
            ->latest()
            ->limit(5)
            ->get();

        return view('admin.dashboard', compact('stats', 'recentLogs', 'recentArticles'));
    }
}

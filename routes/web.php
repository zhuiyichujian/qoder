<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\ArticleController;
use App\Http\Controllers\Admin\ArticleStatsController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LotteryController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\QueueController;
use App\Http\Controllers\Admin\RedisController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\ArticleFrontController;
use App\Http\Controllers\MinesweeperController;
use Illuminate\Support\Facades\Route;

// 前台文章页面
Route::prefix('blog')->name('blog.')->group(function () {
    Route::get('/', [ArticleFrontController::class, 'index'])->name('index');
    Route::get('/{encryptedId}', [ArticleFrontController::class, 'show'])->name('show');
});

// 前台抽奖
Route::get('/lottery', [LotteryController::class, 'page'])->name('lottery.page');
Route::post('/lottery/draw', [LotteryController::class, 'draw'])->name('lottery.draw')->middleware('auth');

// 前台扫雷游戏
Route::get('/minesweeper', [MinesweeperController::class, 'page'])->name('minesweeper.page');
Route::post('/minesweeper/start', [MinesweeperController::class, 'startGame'])->name('minesweeper.start');
Route::post('/minesweeper/submit', [MinesweeperController::class, 'submit'])->name('minesweeper.submit');

Route::get('/', fn() => redirect()->route('blog.index'));

// 后台认证路由
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->name('login.post');
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');

    // 需要登录的后台路由
    Route::middleware(['auth', 'admin'])->group(function () {
        Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // 用户管理
        Route::resource('users', UserController::class)->except(['show']);

        // 角色管理
        Route::resource('roles', RoleController::class)->except(['show']);

        // 菜单管理
        Route::resource('menus', MenuController::class)->except(['show']);

        // 文章管理
        Route::resource('articles', ArticleController::class)->except(['show']);

        // 操作日志
        Route::get('logs', [ActivityLogController::class, 'index'])->name('logs.index');
        Route::delete('logs/clear', [ActivityLogController::class, 'clear'])->name('logs.clear');

        // 文章统计
        Route::get('stats', [ArticleStatsController::class, 'index'])->name('stats.index');

        // 个人资料
        Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');

        // Redis 管理
        Route::get('redis', [RedisController::class, 'index'])->name('redis.index');
        Route::post('redis', [RedisController::class, 'store'])->name('redis.store');
        Route::put('redis', [RedisController::class, 'update'])->name('redis.update');
        Route::get('redis/show', [RedisController::class, 'show'])->name('redis.show');
        Route::delete('redis/key', [RedisController::class, 'destroy'])->name('redis.destroy');
        Route::delete('redis/flush', [RedisController::class, 'flush'])->name('redis.flush');

        // 队列管理 (RabbitMQ)
        Route::get('queue', [QueueController::class, 'index'])->name('queue.index');
        Route::post('queue/dispatch', [QueueController::class, 'dispatch'])->name('queue.dispatch');
        Route::post('queue/retry', [QueueController::class, 'retry'])->name('queue.retry');
        Route::delete('queue/log', [QueueController::class, 'destroy'])->name('queue.destroy');
        Route::delete('queue/failed/clear', [QueueController::class, 'clearFailed'])->name('queue.failed.clear');

        // 抽奖管理
        Route::get('lottery', [LotteryController::class, 'index'])->name('lottery.index');
        Route::post('lottery/prize', [LotteryController::class, 'storePrize'])->name('lottery.prize.store');
        Route::put('lottery/prize/{prize}', [LotteryController::class, 'updatePrize'])->name('lottery.prize.update');
        Route::delete('lottery/prize/{prize}', [LotteryController::class, 'destroyPrize'])->name('lottery.prize.destroy');
        Route::post('lottery/sync-stock', [LotteryController::class, 'syncStock'])->name('lottery.sync-stock');

        // 扫雷游戏管理
        Route::get('minesweeper', [MinesweeperController::class, 'adminIndex'])->name('minesweeper.index');
        Route::delete('minesweeper/{record}', [MinesweeperController::class, 'destroy'])->name('minesweeper.destroy');
        Route::post('minesweeper/unlimit', [MinesweeperController::class, 'unlimitUser'])->name('minesweeper.unlimit');
        Route::post('minesweeper/limit', [MinesweeperController::class, 'limitUser'])->name('minesweeper.limit');
    });
});

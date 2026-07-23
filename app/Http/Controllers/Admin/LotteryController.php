<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LotteryRecord;
use App\Models\Prize;
use App\Services\LotteryService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class LotteryController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        // 仅约束后台方法；前台 page/draw 不受权限校验
        return [
            new Middleware('permission:lottery.list', only: ['index']),
            new Middleware('permission:lottery.manage', only: ['storePrize', 'updatePrize', 'destroyPrize', 'syncStock']),
        ];
    }
    /**
     * 后台 - 抽奖管理首页
     */
    public function index(Request $request)
    {
        $prizes = Prize::orderBy('sort')->get();
        $records = LotteryRecord::with('user')
            ->when($request->winner, fn($q) => $q->where('is_winner', $request->winner === 'yes'))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $stats = [
            'total_draws' => LotteryRecord::count(),
            'total_winners' => LotteryRecord::where('is_winner', true)->count(),
            'today_draws' => LotteryRecord::whereDate('created_at', today())->count(),
            'today_winners' => LotteryRecord::whereDate('created_at', today())->where('is_winner', true)->count(),
        ];

        return view('admin.lottery.index', compact('prizes', 'records', 'stats'));
    }

    /**
     * 后台 - 新增奖品
     */
    public function storePrize(Request $request,  Prize $prize)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'total' => 'required|integer|min:1',
            'probability' => 'required|integer|min:1|max:10000',
            'sort' => 'nullable|integer|min:0',
            'image' => 'nullable|string|max:255',
        ]);

        $validated['remaining'] = $validated['total'];
        $validated['sort'] = $validated['sort'] ?? 0;
        $validated['is_active'] = true;

        Prize::create($validated);

        // 同步库存到 Redis
        app(LotteryService::class)->syncStockToRedis($prize);

        return back()->with('success', '奖品添加成功');
    }

    /**
     * 后台 - 更新奖品
     */
    public function updatePrize(Request $request, Prize $prize)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'total' => 'required|integer|min:1',
            'probability' => 'required|integer|min:1|max:10000',
            'sort' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        // 如果增加了总数，同步增加剩余
        $diff = $validated['total'] - $prize->total;
        if ($diff > 0) {
            $validated['remaining'] = $prize->remaining + $diff;
        }

        $validated['is_active'] = $request->boolean('is_active');
        $prize->update($validated);

        app(LotteryService::class)->syncStockToRedis($prize);

        return back()->with('success', '奖品更新成功');
    }

    /**
     * 后台 - 删除奖品
     */
    public function destroyPrize(Prize $prize)
    {
        $prize->delete();
        app(LotteryService::class)->syncStockToRedis($prize);

        return back()->with('success', '奖品已删除');
    }

    /**
     * 后台 - 同步库存到 Redis
     */
    public function syncStock(Prize $prize)
    {
        app(LotteryService::class)->syncStockToRedis($prize);
        return back()->with('success', 'Redis 库存已同步');
    }

    /**
     * 前台 API - 执行抽奖（JSON 响应，支持高并发）
     */
    public function draw(Request $request)
    {
        $user = auth()->user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => '请先登录'], 401);
        }

        $service = app(LotteryService::class);
        $result = $service->draw($user->id, $request->ip());

        return response()->json([
            'success' => $result['success'],
            'message' => $result['message'],
            'prize' => isset($result['prize']) ? [
                'id' => $result['prize']->id,
                'name' => $result['prize']->name,
                'image' => $result['prize']->image,
            ] : null,
        ]);
    }

    /**
     * 前台 - 抽奖页面
     */
    public function page()
    {
        $prizes = Prize::where('is_active', true)->orderBy('sort')->get();
        return view('lottery.index', compact('prizes'));
    }
}

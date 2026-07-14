<?php

namespace App\Http\Controllers;

use App\Models\MinesweeperRecord;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;

class MinesweeperController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        // 仅约束后台方法；前台 page/startGame/submit 不受权限校验
        return [
            new Middleware('permission:minesweeper.list', only: ['adminIndex']),
            new Middleware('permission:minesweeper.manage', only: ['destroy', 'unlimitUser', 'limitUser']),
        ];
    }
    // 每日次数限制
    private const DAILY_LIMIT = 10;
    private const DAILY_KEY_PREFIX = 'minesweeper:daily:';
    private const UNLIMITED_KEY_PREFIX = 'minesweeper:unlimited:';  // 白名单(当天不限次)
    private const SESSION_KEY_PREFIX = 'minesweeper:session:';      // 游戏会话

    // 每个难度的最短通关时间（秒）- 人类不可能突破的下限
    private const MIN_DURATION = [
        'easy'   => 3,   // 初级最快也得3秒
        'medium' => 15,  // 中级最快15秒
        'hard'   => 40,  // 高级最快40秒
    ];

    // 服务端计时允许的误差范围（秒）
    private const TIME_TOLERANCE = 3;

    /**
     * 前台游戏页面
     */
    public function page(Request $request)
    {
        $difficulty = $request->input('difficulty', 'easy');
        if (!isset(MinesweeperRecord::DIFFICULTIES[$difficulty])) {
            $difficulty = 'easy';
        }

        $user = Auth::user();

        // 玩家个人最高分（每个难度）
        $personalBest = [];
        if ($user) {
            foreach (array_keys(MinesweeperRecord::DIFFICULTIES) as $diff) {
                $personalBest[$diff] = MinesweeperRecord::where('user_id', $user->id)
                    ->where('difficulty', $diff)
                    ->where('is_win', true)
                    ->max('score') ?? 0;
            }
        }

        // 全站排行榜（每个难度 Top 10）
        $leaderboard = [];
        foreach (array_keys(MinesweeperRecord::DIFFICULTIES) as $diff) {
            $leaderboard[$diff] = MinesweeperRecord::where('difficulty', $diff)
                ->where('is_win', true)
                ->orderByDesc('score')
                ->orderBy('duration')
                ->limit(10)
                ->get();
        }

        // 个人历史记录
        $history = collect();
        if ($user) {
            $history = MinesweeperRecord::where('user_id', $user->id)
                ->latest()
                ->limit(20)
                ->get();
        }

        // 今日剩余次数
        $todayPlayed = 0;
        $remaining = self::DAILY_LIMIT;
        $isUnlimited = false;
        if ($user) {
            $dailyKey = self::DAILY_KEY_PREFIX . date('Ymd') . ':' . $user->id;
            $todayPlayed = (int) Redis::get($dailyKey);
            $unlimitedKey = self::UNLIMITED_KEY_PREFIX . date('Ymd') . ':' . $user->id;
            $isUnlimited = (bool) Redis::get($unlimitedKey);
            $remaining = $isUnlimited ? 999 : max(0, self::DAILY_LIMIT - $todayPlayed);
        }

        return view('minesweeper.index', compact(
            'difficulty', 'personalBest', 'leaderboard', 'history',
            'todayPlayed', 'remaining', 'isUnlimited'
        ));
    }

    /**
     * 开始游戏 - 签发会话 token
     */
    public function startGame(Request $request)
    {
        $validated = $request->validate([
            'difficulty' => 'required|in:easy,medium,hard',
        ]);

        $user = Auth::user();
        $token = Str::random(40);
        $sessionKey = self::SESSION_KEY_PREFIX . $token;

        // 会话数据：难度、开始时间、用户ID、IP
        $sessionData = [
            'difficulty' => $validated['difficulty'],
            'started_at' => time(),
            'user_id'    => $user?->id,
            'ip'         => $request->ip(),
            'used'       => false,
        ];

        // 会话有效期 30 分钟（一局游戏不可能超过30分钟）
        Redis::setex($sessionKey, 1800, json_encode($sessionData));

        return response()->json([
            'success' => true,
            'token'   => $token,
        ]);
    }

    /**
     * 提交游戏结果
     */
    public function submit(Request $request)
    {
        $validated = $request->validate([
            'difficulty'  => 'required|in:easy,medium,hard',
            'duration'    => 'required|integer|min:1|max:9999',
            'is_win'      => 'required|boolean',
            'player_name' => 'nullable|string|max:50',
            'game_token'  => 'required|string|size:40',
        ]);

        $user = Auth::user();
        $isWin = (bool) $validated['is_win'];

        // ========== 游戏会话验证 ==========
        $token = $validated['game_token'];
        $sessionKey = self::SESSION_KEY_PREFIX . $token;
        $sessionRaw = Redis::get($sessionKey);

        if (!$sessionRaw) {
            return response()->json([
                'success' => false,
                'message' => '游戏会话无效或已过期，请重新开始',
            ], 403);
        }

        $session = json_decode($sessionRaw, true);

        // 验证1：会话只能使用一次（防重放）
        if (!empty($session['used'])) {
            return response()->json([
                'success' => false,
                'message' => '该局游戏已提交过结果',
            ], 403);
        }

        // 验证2：难度必须与开局时一致
        if ($session['difficulty'] !== $validated['difficulty']) {
            Redis::del($sessionKey);
            return response()->json([
                'success' => false,
                'message' => '游戏数据异常：难度不匹配',
            ], 403);
        }

        // 验证3：用户身份一致
        if ($session['user_id'] !== ($user?->id)) {
            Redis::del($sessionKey);
            return response()->json([
                'success' => false,
                'message' => '游戏数据异常：用户不匹配',
            ], 403);
        }

        // 验证4：服务端计时校验
        $serverElapsed = time() - $session['started_at'];
        $clientDuration = (int) $validated['duration'];

        // 前端报的时间不能比服务端实际经过时间还长很多（允许少量误差）
        if ($clientDuration > $serverElapsed + self::TIME_TOLERANCE) {
            Redis::del($sessionKey);
            return response()->json([
                'success' => false,
                'message' => '游戏数据异常：计时不合法',
            ], 403);
        }

        // 验证5：胜利时检查最短通关时间
        if ($isWin) {
            $minTime = self::MIN_DURATION[$validated['difficulty']] ?? 3;
            // 同时检查前端时间和服务端时间
            if ($clientDuration < $minTime || $serverElapsed < $minTime) {
                Redis::del($sessionKey);
                return response()->json([
                    'success' => false,
                    'message' => '游戏数据异常：通关时间不合理',
                ], 403);
            }
        }

        // 标记会话已使用，保留10秒后自动删除（防止极端并发重放）
        $session['used'] = true;
        Redis::setex($sessionKey, 10, json_encode($session));

        // ========== 每日次数限制检查 ==========
        if ($user) {
            $dailyKey = self::DAILY_KEY_PREFIX . date('Ymd') . ':' . $user->id;
            $unlimitedKey = self::UNLIMITED_KEY_PREFIX . date('Ymd') . ':' . $user->id;
            $isUnlimited = (bool) Redis::get($unlimitedKey);

            if (!$isUnlimited) {
                $todayCount = (int) Redis::get($dailyKey);
                if ($todayCount >= self::DAILY_LIMIT) {
                    return response()->json([
                        'success' => false,
                        'message' => '今日游戏次数已用完（每天最多 ' . self::DAILY_LIMIT . ' 次）',
                        'limit_reached' => true,
                    ], 429);
                }
            }

            // 计数 +1，过期时间到当天 24:00
            Redis::incr($dailyKey);
            Redis::expireAt($dailyKey, strtotime('tomorrow'));
        }

        // ========== 正常记录保存 ==========
        // 使用服务端时间作为实际用时（更可信），但允许取两者较小值
        $trustedDuration = min($clientDuration, $serverElapsed);

        $cfg = MinesweeperRecord::DIFFICULTIES[$validated['difficulty']];
        $score = MinesweeperRecord::calculateScore(
            $validated['difficulty'],
            $trustedDuration,
            $isWin
        );

        $playerName = $user
            ? $user->name
            : (trim($validated['player_name'] ?? '') ?: '游客');

        $record = MinesweeperRecord::create([
            'user_id'     => $user?->id,
            'player_name' => $playerName,
            'difficulty'  => $validated['difficulty'],
            'rows'        => $cfg['rows'],
            'cols'        => $cfg['cols'],
            'mines'       => $cfg['mines'],
            'duration'    => $trustedDuration,
            'score'       => $score,
            'is_win'      => $isWin,
            'ip'          => $request->ip(),
        ]);

        // 是否打破个人最高分
        $isNewPersonalBest = false;
        if ($user && $isWin) {
            $previousBest = MinesweeperRecord::where('user_id', $user->id)
                ->where('difficulty', $validated['difficulty'])
                ->where('is_win', true)
                ->where('id', '!=', $record->id)
                ->max('score') ?? 0;
            $isNewPersonalBest = $score > $previousBest;
        }

        return response()->json([
            'success' => true,
            'record' => [
                'id'       => $record->id,
                'score'    => $record->score,
                'duration' => $record->duration,
                'is_win'   => $record->is_win,
            ],
            'new_personal_best' => $isNewPersonalBest,
            'message' => $isWin
                ? ($isNewPersonalBest ? "恭喜！打破个人最高分，得分 {$score}！" : "胜利！得分 {$score}")
                : '游戏失败，再接再厉！',
        ]);
    }

    /**
     * 后台管理 - 列表
     */
    public function adminIndex(Request $request)
    {
        $difficulty = $request->input('difficulty');
        $isWin = $request->input('is_win');

        $records = MinesweeperRecord::with('user')
            ->when($difficulty, fn($q) => $q->where('difficulty', $difficulty))
            ->when($isWin !== null && $isWin !== '', fn($q) => $q->where('is_win', $isWin === '1'))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $stats = [
            'total'       => MinesweeperRecord::count(),
            'wins'        => MinesweeperRecord::where('is_win', true)->count(),
            'today'       => MinesweeperRecord::whereDate('created_at', today())->count(),
            'players'     => MinesweeperRecord::distinct('user_id')->count('user_id'),
        ];

        // Top 10 排行榜（按难度分）
        $leaderboard = [];
        foreach (array_keys(MinesweeperRecord::DIFFICULTIES) as $diff) {
            $leaderboard[$diff] = MinesweeperRecord::with('user')
                ->where('difficulty', $diff)
                ->where('is_win', true)
                ->orderByDesc('score')
                ->orderBy('duration')
                ->limit(10)
                ->get();
        }

        // 近14天每日活跃度统计
        $dailyActivity = MinesweeperRecord::select(
                DB::raw("DATE(created_at) as date"),
                DB::raw("COUNT(*) as games"),
                DB::raw("COUNT(DISTINCT user_id) as players"),
                DB::raw("SUM(CASE WHEN is_win = 1 THEN 1 ELSE 0 END) as wins")
            )
            ->where('created_at', '>=', now()->subDays(13)->startOfDay())
            ->groupBy(DB::raw('DATE(created_at)'))
            ->orderBy('date')
            ->get();

        // 补齐无数据的天
        $activityMap = $dailyActivity->keyBy('date');
        $activityChart = [];
        for ($i = 13; $i >= 0; $i--) {
            $date = now()->subDays($i)->format('Y-m-d');
            $row = $activityMap->get($date);
            $activityChart[] = [
                'date'    => now()->subDays($i)->format('m-d'),
                'games'   => $row->games ?? 0,
                'players' => $row->players ?? 0,
                'wins'    => $row->wins ?? 0,
                'win_rate' => ($row && $row->games > 0) ? round($row->wins / $row->games * 100, 1) : 0,
            ];
        }

        // 玩家活跃排行（近7天）
        $playerActivity = MinesweeperRecord::select(
                'user_id',
                'player_name',
                DB::raw("COUNT(*) as total_games"),
                DB::raw("SUM(CASE WHEN is_win = 1 THEN 1 ELSE 0 END) as wins"),
                DB::raw("MAX(score) as best_score"),
                DB::raw("COUNT(DISTINCT DATE(created_at)) as active_days")
            )
            ->whereNotNull('user_id')
            ->where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->groupBy('user_id', 'player_name')
            ->orderByDesc('total_games')
            ->limit(10)
            ->get();

        // 玩家今日次数和白名单信息
        $users = User::where('status', 1)->orderBy('name')->get();
        $playerLimits = [];
        foreach ($users as $u) {
            $dailyKey = self::DAILY_KEY_PREFIX . date('Ymd') . ':' . $u->id;
            $unlimitedKey = self::UNLIMITED_KEY_PREFIX . date('Ymd') . ':' . $u->id;
            $played = (int) Redis::get($dailyKey);
            $unlimited = (bool) Redis::get($unlimitedKey);
            if ($played > 0 || $unlimited) {
                $playerLimits[] = [
                    'user' => $u,
                    'played' => $played,
                    'unlimited' => $unlimited,
                ];
            }
        }

        return view('admin.minesweeper.index', compact(
            'records', 'stats', 'leaderboard', 'users', 'playerLimits',
            'activityChart', 'playerActivity'
        ));
    }

    /**
     * 后台 - 解除某用户今日次数限制
     */
    public function unlimitUser(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
        ]);

        $userId = $validated['user_id'];
        $unlimitedKey = self::UNLIMITED_KEY_PREFIX . date('Ymd') . ':' . $userId;
        Redis::set($unlimitedKey, 1);
        Redis::expireAt($unlimitedKey, strtotime('tomorrow'));

        $user = User::find($userId);
        return back()->with('success', "已解除用户 [{$user->name}] 今日游戏次数限制");
    }

    /**
     * 后台 - 恢复某用户今日次数限制
     */
    public function limitUser(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
        ]);

        $userId = $validated['user_id'];
        $unlimitedKey = self::UNLIMITED_KEY_PREFIX . date('Ymd') . ':' . $userId;
        Redis::del($unlimitedKey);

        $user = User::find($userId);
        return back()->with('success', "已恢复用户 [{$user->name}] 今日游戏次数限制");
    }

    /**
     * 后台 - 删除记录
     */
    public function destroy(MinesweeperRecord $record)
    {
        $record->delete();
        return back()->with('success', '记录已删除');
    }
}

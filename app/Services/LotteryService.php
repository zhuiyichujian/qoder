<?php

namespace App\Services;

use App\Models\LotteryRecord;
use App\Models\Prize;
use App\Models\User;
use Illuminate\Support\Facades\Redis;

class LotteryService
{
    /**
     * 高并发抽奖：奖池按概率抽取 -> Redis Lua 原子扣库存 -> DB 记录
     */
    public function draw(?User $user): array
    {
        if (!$user) {
            return ['success' => false, 'message' => '请先登录'];
        }

        $prizes = Prize::active()->orderBy('sort')->get();
        if ($prizes->isEmpty()) {
            return ['success' => false, 'message' => '当前无奖品可抽'];
        }

        $prize = $this->pickByProbability($prizes);

        if ($prize) {
            $ok = $this->tryDecrementStock($prize->id);
            if (!$ok) {
                $prize = null; // 库存不足，回落为未中奖
            }
        }

        $record = LotteryRecord::create([
            'user_id'    => $user->id,
            'prize_id'   => $prize?->id,
            'prize_name' => $prize?->name,
            'is_win'     => (bool) $prize,
            'ip'         => request()->ip(),
        ]);

        return [
            'success' => true,
            'is_win'  => (bool) $prize,
            'prize'   => $prize ? ['id' => $prize->id, 'name' => $prize->name, 'image' => $prize->image] : null,
            'record'  => $record->id,
            'message' => $prize ? '恭喜中奖：'.$prize->name : '很遗憾，未中奖',
        ];
    }

    private function pickByProbability($prizes): ?Prize
    {
        $sum = 0.0;
        foreach ($prizes as $p) {
            $sum += (float) $p->probability;
        }
        if ($sum <= 0) return null;
        $r = mt_rand(0, 1_000_000) / 1_000_000 * $sum;
        $cum = 0.0;
        foreach ($prizes as $p) {
            $cum += (float) $p->probability;
            if ($r <= $cum) return $p;
        }
        return $prizes->last();
    }

    /**
     * Redis Lua 原子扣减库存，返回是否成功
     */
    public function tryDecrementStock(int $prizeId): bool
    {
        $key = 'prize:stock:'.$prizeId;
        $lua = <<<'LUA'
        local v = redis.call('GET', KEYS[1])
        if not v then return -1 end
        v = tonumber(v)
        if v <= 0 then return 0 end
        redis.call('DECR', KEYS[1])
        return 1
        LUA;
        try {
            $ret = (int) Redis::eval($lua, 1, $key);
        } catch (\Throwable $e) {
            return false;
        }
        if ($ret === -1) {
            // Redis 中没有库存缓存，回落数据库
            return Prize::where('id', $prizeId)->where('remaining', '>', 0)
                ->decrement('remaining') > 0;
        }
        if ($ret === 1) {
            Prize::where('id', $prizeId)->where('remaining', '>', 0)->decrement('remaining');
            return true;
        }
        return false;
    }

    public function syncStockToRedis(Prize $prize): void
    {
        Redis::set('prize:stock:'.$prize->id, (int) $prize->remaining);
    }
}

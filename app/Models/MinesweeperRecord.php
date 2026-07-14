<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MinesweeperRecord extends Model
{
    protected $fillable = [
        'user_id', 'player_name', 'difficulty',
        'rows', 'cols', 'mines',
        'duration', 'score', 'is_win', 'ip',
    ];

    protected $casts = [
        'is_win' => 'boolean',
        'rows' => 'integer',
        'cols' => 'integer',
        'mines' => 'integer',
        'duration' => 'integer',
        'score' => 'integer',
    ];

    // 难度配置
    public const DIFFICULTIES = [
        'easy'   => ['rows' => 9,  'cols' => 9,  'mines' => 10, 'label' => '初级', 'multiplier' => 1],
        'medium' => ['rows' => 16, 'cols' => 16, 'mines' => 40, 'label' => '中级', 'multiplier' => 3],
        'hard'   => ['rows' => 16, 'cols' => 30, 'mines' => 99, 'label' => '高级', 'multiplier' => 8],
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * 计算得分：难度倍率 × max(0, (基础分 - 用时))
     */
    public static function calculateScore(string $difficulty, int $duration, bool $isWin): int
    {
        if (!$isWin) {
            return 0;
        }
        $cfg = self::DIFFICULTIES[$difficulty] ?? self::DIFFICULTIES['easy'];
        // 基础分：难度越高基础分越大
        $base = match ($difficulty) {
            'medium' => 600,
            'hard'   => 1200,
            default  => 300,
        };
        $score = max(0, $base - $duration) * $cfg['multiplier'];
        return (int) $score;
    }
}

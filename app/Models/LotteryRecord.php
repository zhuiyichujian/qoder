<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LotteryRecord extends Model
{
    protected $fillable = [
        'user_id', 'prize_id', 'prize_name', 'is_winner', 'ip',
    ];

    protected $casts = [
        'is_winner' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    public function prize(): BelongsTo
    {
        return $this->belongsTo(Prize::class);
    }
}

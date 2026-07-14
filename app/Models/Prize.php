<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Prize extends Model
{
    protected $fillable = [
        'name', 'image', 'total', 'remaining', 'probability', 'is_active', 'sort',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'total' => 'integer',
        'remaining' => 'integer',
        'probability' => 'integer',
        'sort' => 'integer',
    ];

    public function records(): HasMany
    {
        return $this->hasMany(LotteryRecord::class);
    }
}

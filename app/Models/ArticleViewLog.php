<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArticleViewLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'article_id',
        'ip',
        'user_agent',
        'referer',
        'viewed_date',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'viewed_date' => 'date',
            'created_at'  => 'datetime',
        ];
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public static function record(int $articleId, string $ip, ?string $userAgent = null, ?string $referer = null): void
    {
        static::create([
            'article_id'  => $articleId,
            'ip'          => $ip,
            'user_agent'  => $userAgent ? mb_substr($userAgent, 0, 500) : null,
            'referer'     => $referer ? mb_substr($referer, 0, 500) : null,
            'viewed_date' => now()->toDateString(),
            'created_at'  => now(),
        ]);
    }
}

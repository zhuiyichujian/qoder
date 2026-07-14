<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Hashids\Hashids;
use League\CommonMark\CommonMarkConverter;

class Article extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'title',
        'slug',
        'cover',
        'summary',
        'content',
        'content_html',
        'category',
        'tags',
        'status',
        'editor_type',
        'views',
        'published_at',
    ];

    protected $casts = [
        'status'       => 'integer',
        'views'        => 'integer',
        'published_at' => 'datetime',
    ];

    public function author()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * 设置 content：Markdown 模式自动渲染 HTML，富文本模式直接存储 HTML
     */
    public function setContentAndHtml(string $content, string $editorType): void
    {
        $this->attributes['content'] = $content;
        if ($editorType === 'markdown') {
            $converter = new CommonMarkConverter([
                'html_input'         => 'strip',
                'allow_unsafe_links' => false,
            ]);
            $this->attributes['content_html'] = $converter->convert($content)->getContent();
        } else {
            // 富文本模式：content 本身就是 HTML，直接存储
            $this->attributes['content_html'] = $content;
        }
        $this->attributes['editor_type'] = $editorType;
    }

    public function getTagsArrayAttribute(): array
    {
        if (empty($this->tags)) {
            return [];
        }
        return array_filter(array_map('trim', explode(',', $this->tags)));
    }

    public function scopePublished($query)
    {
        return $query->where('status', 1);
    }

    /**
     * 获取 Hashids 实例
     */
    private static function hashids(): Hashids
    {
        return new Hashids(config('app.key'), 8);
    }

    /**
     * 获取加密后的文章ID（用于前端URL）
     */
    public function getEncryptedIdAttribute(): string
    {
        return static::hashids()->encode($this->id);
    }

    /**
     * 通过加密ID查找文章
     */
    public static function findByEncryptedId(string $encryptedId): ?self
    {
        $decoded = static::hashids()->decode($encryptedId);
        if (empty($decoded)) {
            return null;
        }
        return static::find($decoded[0]);
    }
}

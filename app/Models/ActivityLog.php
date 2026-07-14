<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    protected $fillable = [
        'user_id',
        'username',
        'action',
        'module',
        'description',
        'ip',
        'user_agent',
        'old_data',
        'new_data',
    ];

    protected $casts = [
        'old_data' => 'array',
        'new_data' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function record(string $action, string $module, string $description, array $oldData = [], array $newData = []): void
    {
        $user = auth()->user();
        static::create([
            'user_id'     => $user?->id,
            'username'    => $user?->name ?? 'System',
            'action'      => $action,
            'module'      => $module,
            'description' => $description,
            'ip'          => request()->ip(),
            'user_agent'  => request()->userAgent(),
            'old_data'    => $oldData ?: null,
            'new_data'    => $newData ?: null,
        ]);
    }
}

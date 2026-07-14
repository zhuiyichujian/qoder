<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    protected $fillable = [
        'parent_id',
        'name',
        'icon',
        'route',
        'url',
        'permission',
        'sort',
        'status',
    ];

    protected $casts = [
        'parent_id' => 'integer',
        'sort'      => 'integer',
        'status'    => 'integer',
    ];

    public function parent()
    {
        return $this->belongsTo(Menu::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Menu::class, 'parent_id')->orderBy('sort');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 1);
    }

    public function scopeTopLevel($query)
    {
        return $query->where('parent_id', 0);
    }
}

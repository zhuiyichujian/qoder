<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Menu;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class MenuController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:menus.list', only: ['index']),
            new Middleware('permission:menus.create', only: ['create', 'store']),
            new Middleware('permission:menus.edit', only: ['edit', 'update']),
            new Middleware('permission:menus.delete', only: ['destroy']),
        ];
    }
    public function index()
    {
        $menus = Menu::topLevel()->with('children')->orderBy('sort')->get();
        return view('admin.menus.index', compact('menus'));
    }

    public function create()
    {
        $parents = Menu::topLevel()->active()->orderBy('sort')->get();
        return view('admin.menus.create', compact('parents'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'       => 'required|string|max:50',
            'parent_id'  => 'required|integer|min:0',
            'icon'       => 'nullable|string|max:50',
            'route'      => 'nullable|string|max:100',
            'url'        => 'nullable|string|max:200',
            'permission' => 'nullable|string|max:100',
            'sort'       => 'required|integer|min:0',
            'status'     => 'required|in:0,1',
        ], [
            'name.required' => '请输入菜单名称',
        ]);

        $menu = Menu::create($data);
        ActivityLog::record('create', 'menus', "创建菜单: {$menu->name}");
        return redirect()->route('admin.menus.index')->with('success', '菜单创建成功');
    }

    public function edit(Menu $menu)
    {
        $parents = Menu::topLevel()->active()->where('id', '!=', $menu->id)->orderBy('sort')->get();
        return view('admin.menus.edit', compact('menu', 'parents'));
    }

    public function update(Request $request, Menu $menu)
    {
        $data = $request->validate([
            'name'       => 'required|string|max:50',
            'parent_id'  => 'required|integer|min:0',
            'icon'       => 'nullable|string|max:50',
            'route'      => 'nullable|string|max:100',
            'url'        => 'nullable|string|max:200',
            'permission' => 'nullable|string|max:100',
            'sort'       => 'required|integer|min:0',
            'status'     => 'required|in:0,1',
        ]);

        $menu->update($data);
        ActivityLog::record('update', 'menus', "更新菜单: {$menu->name}");
        return redirect()->route('admin.menus.index')->with('success', '菜单更新成功');
    }

    public function destroy(Menu $menu)
    {
        if ($menu->children()->count() > 0) {
            return back()->with('error', '请先删除该菜单下的子菜单');
        }
        ActivityLog::record('delete', 'menus', "删除菜单: {$menu->name}");
        $menu->delete();
        return back()->with('success', '菜单删除成功');
    }
}

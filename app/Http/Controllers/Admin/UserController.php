<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:users.list', only: ['index']),
            new Middleware('permission:users.create', only: ['create', 'store']),
            new Middleware('permission:users.edit', only: ['edit', 'update']),
            new Middleware('permission:users.delete', only: ['destroy']),
        ];
    }
    public function index(Request $request)
    {
        $query = User::with('roles')->latest();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }
        if ($status = $request->input('status')) {
            $query->where('status', $status == 'active' ? 1 : 0);
        }

        $users = $query->paginate(15)->withQueryString();
        $roles = Role::all();
        return view('admin.users.index', compact('users', 'roles'));
    }

    public function create()
    {
        $roles = Role::all();
        return view('admin.users.create', compact('roles'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'     => 'required|string|max:50',
            'email'    => 'required|email|unique:users',
            'password' => 'required|min:6|confirmed',
            'status'   => 'required|in:0,1',
            'roles'    => 'nullable|array',
        ], [
            'name.required'     => '请输入用户名',
            'email.required'    => '请输入邮箱',
            'email.unique'      => '邮箱已被使用',
            'password.required' => '请输入密码',
            'password.min'      => '密码至少6位',
            'password.confirmed'=> '两次密码不一致',
        ]);

        $user = User::create([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'password' => Hash::make($data['password']),
            'status'   => $data['status'],
        ]);

        if (!empty($data['roles'])) {
            $user->syncRoles($data['roles']);
        }

        ActivityLog::record('create', 'users', "创建用户: {$user->name}");
        return redirect()->route('admin.users.index')->with('success', '用户创建成功');
    }

    public function edit(User $user)
    {
        $roles = Role::all();
        $userRoles = $user->roles->pluck('name')->toArray();
        return view('admin.users.edit', compact('user', 'roles', 'userRoles'));
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name'     => 'required|string|max:50',
            'email'    => "required|email|unique:users,email,{$user->id}",
            'password' => 'nullable|min:6|confirmed',
            'status'   => 'required|in:0,1',
            'roles'    => 'nullable|array',
        ]);

        $old = $user->toArray();
        $user->update([
            'name'   => $data['name'],
            'email'  => $data['email'],
            'status' => $data['status'],
        ]);

        if (!empty($data['password'])) {
            $user->update(['password' => Hash::make($data['password'])]);
        }

        $user->syncRoles($data['roles'] ?? []);

        ActivityLog::record('update', 'users', "更新用户: {$user->name}", $old, $user->fresh()->toArray());
        return redirect()->route('admin.users.index')->with('success', '用户更新成功');
    }

    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', '不能删除当前登录账号');
        }
        ActivityLog::record('delete', 'users', "删除用户: {$user->name}");
        $user->delete();
        return back()->with('success', '用户删除成功');
    }
}

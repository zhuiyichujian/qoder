<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        // 1. 创建权限
        $permissions = [
            // 用户管理
            'users.list', 'users.create', 'users.edit', 'users.delete',
            // 角色管理
            'roles.list', 'roles.create', 'roles.edit', 'roles.delete',
            // 菜单管理
            'menus.list', 'menus.create', 'menus.edit', 'menus.delete',
            // 文章管理
            'articles.list', 'articles.create', 'articles.edit', 'articles.delete',
            // 日志管理
            'logs.list', 'logs.clear',
            // 文章统计
            'stats.list',
            // Redis 管理
            'redis.manage',
            // 队列管理
            'queue.manage',
            // 抽奖管理
            'lottery.list', 'lottery.manage',
            // 扫雷游戏管理
            'minesweeper.list', 'minesweeper.manage',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        // 2. 创建角色
        $superAdmin = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $superAdmin->syncPermissions($permissions); // 超管拥有所有权限

        $editor = Role::firstOrCreate(['name' => 'editor', 'guard_name' => 'web']);
        $editor->syncPermissions(['articles.list', 'articles.create', 'articles.edit', 'articles.delete']);

        $viewer = Role::firstOrCreate(['name' => 'viewer', 'guard_name' => 'web']);
        $viewer->syncPermissions(['articles.list', 'users.list']);

        // 3. 创建超级管理员账号
        $admin = User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name'     => 'Admin',
                'password' => Hash::make('password'),
                'status'   => 1,
            ]
        );
        $admin->syncRoles(['super-admin']);

        // 4. 创建示例用户
        $editorUser = User::firstOrCreate(
            ['email' => 'editor@example.com'],
            [
                'name'     => 'Editor',
                'password' => Hash::make('password'),
                'status'   => 1,
            ]
        );
        $editorUser->syncRoles(['editor']);

        // 5. 初始化菜单
        $this->seedMenus();

        $this->command->info('✓ 初始化完成！管理员账号：admin@example.com / password');
    }

    private function seedMenus(): void
    {
        // 清空后按分组重建，确保菜单表与侧边栏完全一致
        Menu::query()->delete();

        // 分组结构：顶级菜单为分组标题（无路由），children 为实际链接
        $groups = [
            [
                'name' => '主菜单', 'icon' => 'bi bi-grid', 'sort' => 1,
                'children' => [
                    ['name' => '仪表盘', 'icon' => 'bi bi-grid-1x2', 'route' => 'admin.dashboard', 'permission' => null, 'sort' => 1],
                ],
            ],
            [
                'name' => '内容管理', 'icon' => 'bi bi-folder', 'sort' => 2,
                'children' => [
                    ['name' => '文章管理', 'icon' => 'bi bi-file-earmark-text', 'route' => 'admin.articles.index', 'permission' => 'articles.list', 'sort' => 1],
                    ['name' => '点击统计', 'icon' => 'bi bi-bar-chart', 'route' => 'admin.stats.index', 'permission' => 'stats.list', 'sort' => 2],
                ],
            ],
            [
                'name' => '系统管理', 'icon' => 'bi bi-gear', 'sort' => 3,
                'children' => [
                    ['name' => '用户管理', 'icon' => 'bi bi-people', 'route' => 'admin.users.index', 'permission' => 'users.list', 'sort' => 1],
                    ['name' => '角色权限', 'icon' => 'bi bi-person-badge', 'route' => 'admin.roles.index', 'permission' => 'roles.list', 'sort' => 2],
                    ['name' => '菜单管理', 'icon' => 'bi bi-layout-sidebar', 'route' => 'admin.menus.index', 'permission' => 'menus.list', 'sort' => 3],
                    ['name' => '操作日志', 'icon' => 'bi bi-clock-history', 'route' => 'admin.logs.index', 'permission' => 'logs.list', 'sort' => 4],
                    ['name' => 'Redis 管理', 'icon' => 'bi bi-database', 'route' => 'admin.redis.index', 'permission' => 'redis.manage', 'sort' => 5],
                    ['name' => '队列管理', 'icon' => 'bi bi-stack', 'route' => 'admin.queue.index', 'permission' => 'queue.manage', 'sort' => 6],
                    ['name' => '抽奖管理', 'icon' => 'bi bi-gift', 'route' => 'admin.lottery.index', 'permission' => 'lottery.list', 'sort' => 7],
                    ['name' => '扫雷游戏', 'icon' => 'bi bi-grid-3x3-gap-fill', 'route' => 'admin.minesweeper.index', 'permission' => 'minesweeper.list', 'sort' => 8],
                ],
            ],
        ];

        foreach ($groups as $group) {
            $parent = Menu::create([
                'parent_id' => 0,
                'name'      => $group['name'],
                'icon'      => $group['icon'],
                'sort'      => $group['sort'],
                'status'    => 1,
            ]);

            foreach ($group['children'] as $child) {
                Menu::create([
                    'parent_id'  => $parent->id,
                    'name'       => $child['name'],
                    'icon'       => $child['icon'],
                    'route'      => $child['route'],
                    'permission' => $child['permission'],
                    'sort'       => $child['sort'],
                    'status'     => 1,
                ]);
            }
        }
    }
}

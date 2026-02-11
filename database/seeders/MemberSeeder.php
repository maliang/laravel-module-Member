<?php

namespace Modules\Member\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Lartrix\Models\Menu;
use Lartrix\Models\Permission;

class MemberSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedDemoMember();
        $this->seedPermissions();
        $this->seedMenus();
    }

    protected function seedDemoMember(): void
    {
        $model = config('member.model', \Modules\Member\Models\Member::class);

        $model::firstOrCreate(
            ['username' => 'demo'],
            [
                'username' => 'demo',
                'email' => 'demo@example.com',
                'password' => Hash::make('123456'),
                'nickname' => '演示用户',
                'status' => true,
            ]
        );
    }

    protected function seedPermissions(): void
    {
        $guard = config('lartrix.guard', 'admin');

        $permissions = [
            // 会员管理
            ['name' => 'member', 'title' => '会员管理', 'module' => 'member', 'sort' => 1],
            ['name' => 'member.list', 'title' => '会员列表', 'module' => 'member', 'parent' => 'member', 'sort' => 1],
            ['name' => 'member.create', 'title' => '创建会员', 'module' => 'member', 'parent' => 'member', 'sort' => 2],
            ['name' => 'member.update', 'title' => '编辑会员', 'module' => 'member', 'parent' => 'member', 'sort' => 3],
            ['name' => 'member.delete', 'title' => '删除会员', 'module' => 'member', 'parent' => 'member', 'sort' => 4],
            ['name' => 'member.status', 'title' => '禁用/启用会员', 'module' => 'member', 'parent' => 'member', 'sort' => 5],

            // 会员等级
            ['name' => 'member.level', 'title' => '会员等级', 'module' => 'member', 'sort' => 2],
            ['name' => 'member.level.list', 'title' => '等级列表', 'module' => 'member', 'parent' => 'member.level', 'sort' => 1],
            ['name' => 'member.level.create', 'title' => '创建等级', 'module' => 'member', 'parent' => 'member.level', 'sort' => 2],
            ['name' => 'member.level.update', 'title' => '编辑等级', 'module' => 'member', 'parent' => 'member.level', 'sort' => 3],
            ['name' => 'member.level.delete', 'title' => '删除等级', 'module' => 'member', 'parent' => 'member.level', 'sort' => 4],

            // 社交账号
            ['name' => 'member.social', 'title' => '社交账号', 'module' => 'member', 'sort' => 3],
            ['name' => 'member.social.list', 'title' => '社交账号列表', 'module' => 'member', 'parent' => 'member.social', 'sort' => 1],
            ['name' => 'member.social.unbind', 'title' => '解绑社交账号', 'module' => 'member', 'parent' => 'member.social', 'sort' => 2],
        ];

        $parentIds = [];

        foreach ($permissions as $permission) {
            $parentName = $permission['parent'] ?? null;
            unset($permission['parent']);

            $permission['guard_name'] = $guard;
            if ($parentName && isset($parentIds[$parentName])) {
                $permission['parent_id'] = $parentIds[$parentName];
            }

            $created = Permission::firstOrCreate(
                ['name' => $permission['name'], 'guard_name' => $guard],
                $permission
            );

            $parentIds[$permission['name']] = $created->id;
        }
    }

    protected function seedMenus(): void
    {
        $guard = config('lartrix.guard', 'admin');
        $apiPrefix = '/' . ltrim(config('lartrix.api_prefix', 'api/admin'), '/');

        // 会员管理父菜单
        $memberMenu = Menu::firstOrCreate(
            ['name' => 'member', 'guard_name' => $guard],
            [
                'guard_name' => $guard,
                'parent_id' => null,
                'name' => 'member',
                'path' => '/member',
                'redirect' => '/member/list',
                'title' => '会员管理',
                'icon' => 'mdi:account-group',
                'order' => 20,
                'component' => null,
                'permissions' => null,
                'keep_alive' => true,
                'use_json_renderer' => false,
                'schema_source' => null,
            ]
        );

        $menus = [
            ['name' => 'member.list', 'path' => '/member/list', 'title' => '会员列表', 'icon' => 'mdi:account-multiple', 'order' => 1, 'schema_source' => $apiPrefix . '/member/schema/list'],
            ['name' => 'member.level', 'path' => '/member/level', 'title' => '会员等级', 'icon' => 'mdi:star', 'order' => 2, 'schema_source' => $apiPrefix . '/member/schema/level'],
            ['name' => 'member.social', 'path' => '/member/social', 'title' => '社交账号', 'icon' => 'mdi:share-variant', 'order' => 3, 'schema_source' => $apiPrefix . '/member/schema/social'],
        ];

        foreach ($menus as $menu) {
            Menu::firstOrCreate(
                ['name' => $menu['name'], 'guard_name' => $guard],
                array_merge($menu, [
                    'guard_name' => $guard,
                    'parent_id' => $memberMenu->id,
                    'component' => null,
                    'permissions' => null,
                    'keep_alive' => true,
                    'use_json_renderer' => true,
                ])
            );
        }
    }
}

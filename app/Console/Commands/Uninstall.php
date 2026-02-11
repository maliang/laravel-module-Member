<?php

namespace Modules\Member\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Lartrix\Models\Menu;
use Lartrix\Models\Permission;

class Uninstall extends Command
{
    protected $signature = 'member:uninstall {--force : 强制执行}';
    protected $description = '卸载 Member 模块';

    protected array $tables = [
        'member_socials',
        'members',
    ];

    protected array $permissionNames = [
        'member',
        'member.list',
        'member.create',
        'member.update',
        'member.delete',
        'member.status',
        'member.level',
        'member.level.list',
        'member.level.create',
        'member.level.update',
        'member.level.delete',
        'member.social',
        'member.social.list',
        'member.social.unbind',
    ];

    protected array $menuNames = [
        'member.social',
        'member.level',
        'member.list',
        'member',
    ];

    public function handle(): int
    {
        $this->warn('Uninstalling Member module...');
        $this->line('');

        if (!$this->option('force') && !$this->confirm('This will delete all member data, permissions and menus. Continue?')) {
            return self::SUCCESS;
        }

        // 1. 删除数据库表
        $this->info('Step 1: Dropping tables...');
        Schema::disableForeignKeyConstraints();
        foreach ($this->tables as $table) {
            if (Schema::hasTable($table)) {
                Schema::drop($table);
                $this->line("  Dropped: {$table}");
            }
        }
        Schema::enableForeignKeyConstraints();

        // 2. 删除权限
        $this->info('Step 2: Removing permissions...');
        $this->removePermissions();

        // 3. 删除菜单
        $this->info('Step 3: Removing menus...');
        $this->removeMenus();

        $this->line('');
        $this->info('Member module uninstalled successfully!');
        return self::SUCCESS;
    }

    protected function removePermissions(): void
    {
        $guard = config('lartrix.guard', 'admin');
        $count = Permission::where('guard_name', $guard)
            ->whereIn('name', $this->permissionNames)
            ->delete();
        $this->line("  Removed {$count} permissions.");
    }

    protected function removeMenus(): void
    {
        $guard = config('lartrix.guard', 'admin');
        $count = Menu::where('guard_name', $guard)
            ->whereIn('name', $this->menuNames)
            ->delete();
        $this->line("  Removed {$count} menus.");
    }
}

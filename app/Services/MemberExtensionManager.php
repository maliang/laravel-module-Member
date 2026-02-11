<?php

namespace Modules\Member\Services;

use Modules\Member\Contracts\MemberExtension;

class MemberExtensionManager
{
    /** @var MemberExtension[] */
    protected array $extensions = [];

    /**
     * 注册扩展
     */
    public function register(MemberExtension $extension): void
    {
        $this->extensions[$extension->getIdentifier()] = $extension;
    }

    /**
     * 获取所有扩展
     *
     * @return MemberExtension[]
     */
    public function getExtensions(): array
    {
        return $this->extensions;
    }

    /**
     * 获取所有侧边栏菜单
     */
    public function getSidebarMenus(): array
    {
        $menus = [];
        foreach ($this->extensions as $extension) {
            $menus = array_merge($menus, $extension->getSidebarMenus());
        }

        // 按 order 排序
        usort($menus, fn($a, $b) => ($a['order'] ?? 50) <=> ($b['order'] ?? 50));

        return $menus;
    }

    /**
     * 获取所有小部件
     */
    public function getProfileWidgets($member): array
    {
        $widgets = [];
        foreach ($this->extensions as $extension) {
            $widgets = array_merge($widgets, $extension->getProfileWidgets($member));
        }

        // 按 order 排序
        usort($widgets, fn($a, $b) => ($a['order'] ?? 50) <=> ($b['order'] ?? 50));

        return $widgets;
    }

    /**
     * 获取所有统计数据
     */
    public function getStatistics($member): array
    {
        $stats = [];
        foreach ($this->extensions as $extension) {
            $stats = array_merge($stats, $extension->getStatistics($member));
        }

        // 按 order 排序
        usort($stats, fn($a, $b) => ($a['order'] ?? 50) <=> ($b['order'] ?? 50));

        return $stats;
    }
}

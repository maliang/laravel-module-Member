<?php

namespace Modules\Member\Contracts;

/**
 * 会员中心扩展接口
 *
 * 其他模块实现此接口，可向会员中心添加：
 * - 侧边栏菜单
 * - 个人中心卡片/小部件
 * - 统计数据
 */
interface MemberExtension
{
    /**
     * 获取扩展标识
     */
    public function getIdentifier(): string;

    /**
     * 获取侧边栏菜单项
     *
     * @return array<array{label: string, url: string, icon?: string, badge?: int, order?: int, children?: array}>
     */
    public function getSidebarMenus(): array;

    /**
     * 获取个人中心小部件
     *
     * @param mixed $member 当前会员
     * @return array<array{title: string, view: string, data?: array, order?: int}>
     */
    public function getProfileWidgets($member): array;

    /**
     * 获取统计数据
     *
     * @param mixed $member 当前会员
     * @return array<array{label: string, value: int|string, url?: string, icon?: string, order?: int}>
     */
    public function getStatistics($member): array;
}

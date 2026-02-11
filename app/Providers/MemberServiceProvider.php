<?php

namespace Modules\Member\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Modules\Member\Console\InstallCommand;
use Modules\Member\Services\MemberExtensionManager;

class MemberServiceProvider extends ServiceProvider
{
    protected string $moduleName = 'Member';
    protected string $moduleNameLower = 'member';

    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../../config/config.php',
            $this->moduleNameLower
        );

        // 注册扩展管理器为单例
        $this->app->singleton(MemberExtensionManager::class);
    }

    public function boot(): void
    {
        $this->registerConfig();
        $this->registerViews();
        $this->registerCommands();
        $this->registerViewComposers();
        $this->registerBladeDirectives();
        $this->loadMigrationsFrom(__DIR__ . '/../../database/migrations');

        // 配置社会化登录
        $this->configureSocialite();
    }

    protected function registerConfig(): void
    {
        $this->publishes([
            __DIR__ . '/../../config/config.php' => config_path($this->moduleNameLower . '.php'),
        ], 'member-config');
    }

    protected function registerViews(): void
    {
        $this->loadViewsFrom(__DIR__ . '/../../resources/views', $this->moduleNameLower);

        $this->publishes([
            __DIR__ . '/../../resources/views' => resource_path('views/vendor/' . $this->moduleNameLower),
        ], 'member-views');
    }

    protected function registerCommands(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                InstallCommand::class,
            ]);
        }
    }

    /**
     * 配置社会化登录
     */
    protected function configureSocialite(): void
    {
        $socialite = config('member.socialite', []);

        foreach ($socialite as $provider => $config) {
            if (!empty($config['enabled']) && !empty($config['client_id'])) {
                config([
                    "services.{$provider}" => [
                        'client_id' => $config['client_id'],
                        'client_secret' => $config['client_secret'],
                        'redirect' => config('member.path', '/member') . "/auth/{$provider}/callback",
                    ],
                ]);
            }
        }
    }

    /**
     * 注册视图组合器，向视图注入扩展数据
     */
    protected function registerViewComposers(): void
    {
        View::composer('member::*', function ($view) {
            $manager = $this->app->make(MemberExtensionManager::class);
            $member = auth()->guard('member')->user();

            $view->with('extensionMenus', $manager->getSidebarMenus());
            $view->with('extensionWidgets', $manager->getProfileWidgets($member));
            $view->with('extensionStats', $manager->getStatistics($member));
        });
    }

    /**
     * 注册 Blade 指令
     */
    protected function registerBladeDirectives(): void
    {
        // 渲染扩展菜单
        Blade::directive('memberExtensionMenus', function () {
            return '<?php foreach($extensionMenus ?? [] as $menu): ?>'
                . '<a href="<?php echo e($menu[\'url\']); ?>" class="block px-4 py-2 text-gray-600 hover:bg-gray-100 hover:text-gray-800">'
                . '<?php if(isset($menu[\'icon\'])): ?><span class="mr-2"><?php echo e($menu[\'icon\']); ?></span><?php endif; ?>'
                . '<?php echo e($menu[\'label\']); ?>'
                . '<?php if(isset($menu[\'badge\']) && $menu[\'badge\'] > 0): ?>'
                . '<span class="ml-2 px-2 py-0.5 bg-red-500 text-white text-xs rounded-full"><?php echo e($menu[\'badge\']); ?></span>'
                . '<?php endif; ?>'
                . '</a>'
                . '<?php endforeach; ?>';
        });

        // 渲染扩展统计
        Blade::directive('memberExtensionStats', function () {
            return '<?php foreach($extensionStats ?? [] as $stat): ?>'
                . '<div class="text-center">'
                . '<?php if(isset($stat[\'url\'])): ?><a href="<?php echo e($stat[\'url\']); ?>" class="block hover:text-blue-600"><?php endif; ?>'
                . '<div class="text-2xl font-bold text-gray-800"><?php echo e($stat[\'value\']); ?></div>'
                . '<div class="text-sm text-gray-500"><?php echo e($stat[\'label\']); ?></div>'
                . '<?php if(isset($stat[\'url\'])): ?></a><?php endif; ?>'
                . '</div>'
                . '<?php endforeach; ?>';
        });

        // 渲染扩展小部件
        Blade::directive('memberExtensionWidgets', function () {
            return '<?php foreach($extensionWidgets ?? [] as $widget): ?>'
                . '<?php echo $__env->make($widget[\'view\'], $widget[\'data\'] ?? [], \Illuminate\Support\Arr::except(get_defined_vars(), [\'__data\', \'__path\']))->render(); ?>'
                . '<?php endforeach; ?>';
        });
    }

    public function provides(): array
    {
        return [
            MemberExtensionManager::class,
        ];
    }
}

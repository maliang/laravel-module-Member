<?php

namespace Modules\Member\Http\Controllers;

use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    /**
     * 获取会员路径
     */
    protected function getPath(string $suffix = ''): string
    {
        return config('member.path', '/member') . $suffix;
    }

    /**
     * 获取当前会员
     */
    protected function member()
    {
        return auth()->guard('member')->user();
    }
}

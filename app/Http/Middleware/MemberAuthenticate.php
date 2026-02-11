<?php

namespace Modules\Member\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MemberAuthenticate
{
    /**
     * 处理请求
     */
    public function handle(Request $request, Closure $next)
    {
        if (!Auth::guard('member')->check()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => '未登录'], 401);
            }

            $path = config('member.path', '/member');
            return redirect($path . '/login');
        }

        return $next($request);
    }
}

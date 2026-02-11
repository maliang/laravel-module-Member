<?php

namespace Modules\Member\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Modules\Member\Models\Member;

class AuthController extends Controller
{
    /**
     * 登录页面
     */
    public function showLogin()
    {
        if (Auth::guard('member')->check()) {
            return redirect($this->getPath());
        }

        return view('member::auth.login', [
            'registration' => config('member.registration', true),
            'socialite' => $this->getEnabledSocialite(),
        ]);
    }

    /**
     * 处理登录
     */
    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $field = $this->detectLoginField($request->input('username'));
        $credentials = [
            $field => $request->input('username'),
            'password' => $request->input('password'),
        ];

        if (!Auth::guard('member')->attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['username' => '用户名或密码错误'])->withInput();
        }

        $user = Auth::guard('member')->user();

        if (!$user->status) {
            Auth::guard('member')->logout();
            return back()->withErrors(['username' => '账号已被禁用'])->withInput();
        }

        $request->session()->regenerate();

        return redirect()->intended($this->getPath());
    }

    /**
     * 注册页面
     */
    public function showRegister()
    {
        if (!config('member.registration', true)) {
            abort(404);
        }

        if (Auth::guard('member')->check()) {
            return redirect($this->getPath());
        }

        return view('member::auth.register', [
            'socialite' => $this->getEnabledSocialite(),
        ]);
    }

    /**
     * 处理注册
     */
    public function register(Request $request)
    {
        if (!config('member.registration', true)) {
            abort(404);
        }

        $request->validate([
            'username' => 'required|string|min:3|max:32|unique:members,username',
            'email' => 'nullable|email|unique:members,email',
            'phone' => 'nullable|string|unique:members,phone',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $model = config('member.model', Member::class);

        $member = $model::create([
            'username' => $request->input('username'),
            'email' => $request->input('email'),
            'phone' => $request->input('phone'),
            'password' => Hash::make($request->input('password')),
            'nickname' => $request->input('username'),
            'status' => true,
        ]);

        Auth::guard('member')->login($member);

        return redirect($this->getPath());
    }

    /**
     * 登出
     */
    public function logout(Request $request)
    {
        Auth::guard('member')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect($this->getPath('/login'));
    }

    /**
     * 检测登录字段类型
     */
    protected function detectLoginField(string $value): string
    {
        if (filter_var($value, FILTER_VALIDATE_EMAIL)) {
            return 'email';
        }

        if (preg_match('/^1[3-9]\d{9}$/', $value)) {
            return 'phone';
        }

        return 'username';
    }

    /**
     * 获取启用的社会化登录
     */
    protected function getEnabledSocialite(): array
    {
        $socialite = config('member.socialite', []);
        $enabled = [];

        foreach ($socialite as $provider => $config) {
            if (!empty($config['enabled'])) {
                $enabled[$provider] = $config;
            }
        }

        return $enabled;
    }

    /**
     * 获取路径
     */
    protected function getPath(string $suffix = ''): string
    {
        return config('member.path', '/member') . $suffix;
    }
}

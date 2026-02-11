<?php

namespace Modules\Member\Http\Controllers;

use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;
use Modules\Member\Models\Member;
use Modules\Member\Models\MemberSocial;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class SocialiteController extends Controller
{
    /**
     * 支持的社会化登录提供商
     */
    protected array $providers = ['github', 'wechat', 'weibo', 'qq'];

    /**
     * 跳转到第三方登录
     */
    public function redirect(string $provider)
    {
        $this->validateProvider($provider);

        return Socialite::driver($provider)->redirect();
    }

    /**
     * 处理回调
     */
    public function callback(string $provider)
    {
        $this->validateProvider($provider);

        try {
            $socialUser = Socialite::driver($provider)->user();
        } catch (\Exception $e) {
            return redirect($this->getPath('/login'))
                ->withErrors(['socialite' => '第三方登录失败，请重试']);
        }

        // 查找是否已绑定
        $social = MemberSocial::where('provider', $provider)
            ->where('provider_id', $socialUser->getId())
            ->first();

        if ($social) {
            // 已绑定，直接登录
            Auth::guard('member')->login($social->member);
            return redirect($this->getPath());
        }

        // 未绑定
        if (Auth::guard('member')->check()) {
            // 已登录，绑定到当前账号
            $this->bindSocial(Auth::guard('member')->user(), $provider, $socialUser);
            return redirect($this->getPath())->with('success', '绑定成功');
        }

        // 未登录，创建新账号并绑定
        $member = $this->createMemberFromSocial($provider, $socialUser);
        Auth::guard('member')->login($member);

        return redirect($this->getPath());
    }

    /**
     * 解除绑定
     */
    public function unbind(Request $request, string $provider)
    {
        $this->validateProvider($provider);

        $member = $this->member();

        // 检查是否有其他登录方式
        $hasPassword = !empty($member->password);
        $socialCount = $member->socials()->count();

        if (!$hasPassword && $socialCount <= 1) {
            return back()->withErrors(['socialite' => '至少保留一种登录方式']);
        }

        $member->socials()->where('provider', $provider)->delete();

        return back()->with('success', '解绑成功');
    }

    /**
     * 验证提供商
     */
    protected function validateProvider(string $provider): void
    {
        if (!in_array($provider, $this->providers)) {
            abort(404);
        }

        $config = config("member.socialite.{$provider}", []);

        if (empty($config['enabled'])) {
            abort(404);
        }
    }

    /**
     * 绑定社会化登录
     */
    protected function bindSocial($member, string $provider, $socialUser): MemberSocial
    {
        return MemberSocial::create([
            'member_id' => $member->id,
            'provider' => $provider,
            'provider_id' => $socialUser->getId(),
            'nickname' => $socialUser->getNickname(),
            'avatar' => $socialUser->getAvatar(),
            'raw' => $socialUser->getRaw(),
        ]);
    }

    /**
     * 从社会化登录创建会员
     */
    protected function createMemberFromSocial(string $provider, $socialUser): Member
    {
        $model = config('member.model', Member::class);

        $member = $model::create([
            'username' => $provider . '_' . Str::random(8),
            'nickname' => $socialUser->getNickname() ?: $provider . '用户',
            'avatar' => $socialUser->getAvatar(),
            'email' => $socialUser->getEmail(),
            'status' => true,
        ]);

        $this->bindSocial($member, $provider, $socialUser);

        return $member;
    }
}

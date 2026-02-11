<?php

namespace Modules\Member\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class VerifyController extends Controller
{
    /**
     * 发送邮箱验证码
     */
    public function sendEmailCode(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $email = $request->input('email');
        $code = $this->generateCode();
        $cacheKey = 'member_email_code:' . $email;

        // 检查发送频率
        if (Cache::has($cacheKey)) {
            return response()->json(['success' => false, 'message' => '请稍后再试']);
        }

        // 存储验证码（5分钟有效）
        Cache::put($cacheKey, $code, 300);

        // TODO: 发送邮件
        // Mail::to($email)->send(new VerifyCodeMail($code));

        return response()->json(['success' => true, 'message' => '验证码已发送']);
    }

    /**
     * 发送手机验证码
     */
    public function sendPhoneCode(Request $request)
    {
        $request->validate([
            'phone' => 'required|string|regex:/^1[3-9]\d{9}$/',
        ]);

        $phone = $request->input('phone');
        $code = $this->generateCode();
        $cacheKey = 'member_phone_code:' . $phone;

        // 检查发送频率
        if (Cache::has($cacheKey)) {
            return response()->json(['success' => false, 'message' => '请稍后再试']);
        }

        // 存储验证码（5分钟有效）
        Cache::put($cacheKey, $code, 300);

        // TODO: 发送短信
        // SMS::send($phone, $code);

        return response()->json(['success' => true, 'message' => '验证码已发送']);
    }

    /**
     * 验证邮箱
     */
    public function verifyEmail(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'code' => 'required|string|size:6',
        ]);

        $email = $request->input('email');
        $code = $request->input('code');
        $cacheKey = 'member_email_code:' . $email;

        $cachedCode = Cache::get($cacheKey);

        if (!$cachedCode || $cachedCode !== $code) {
            return response()->json(['success' => false, 'message' => '验证码错误或已过期']);
        }

        Cache::forget($cacheKey);

        $member = $this->member();
        if ($member && $member->email === $email) {
            $member->markEmailAsVerified();
        }

        return response()->json(['success' => true, 'message' => '验证成功']);
    }

    /**
     * 验证手机
     */
    public function verifyPhone(Request $request)
    {
        $request->validate([
            'phone' => 'required|string',
            'code' => 'required|string|size:6',
        ]);

        $phone = $request->input('phone');
        $code = $request->input('code');
        $cacheKey = 'member_phone_code:' . $phone;

        $cachedCode = Cache::get($cacheKey);

        if (!$cachedCode || $cachedCode !== $code) {
            return response()->json(['success' => false, 'message' => '验证码错误或已过期']);
        }

        Cache::forget($cacheKey);

        $member = $this->member();
        if ($member && $member->phone === $phone) {
            $member->markPhoneAsVerified();
        }

        return response()->json(['success' => true, 'message' => '验证成功']);
    }

    /**
     * 生成验证码
     */
    protected function generateCode(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }
}

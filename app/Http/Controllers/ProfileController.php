<?php

namespace Modules\Member\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    /**
     * 个人中心首页
     */
    public function index()
    {
        return view('member::profile.index', [
            'member' => $this->member(),
        ]);
    }

    /**
     * 编辑资料页面
     */
    public function edit()
    {
        return view('member::profile.edit', [
            'member' => $this->member(),
        ]);
    }

    /**
     * 更新资料
     */
    public function update(Request $request)
    {
        $member = $this->member();

        $request->validate([
            'nickname' => 'nullable|string|max:32',
            'email' => 'nullable|email|unique:members,email,' . $member->id,
            'phone' => 'nullable|string|unique:members,phone,' . $member->id,
            'avatar' => 'nullable|string|max:255',
        ]);

        $member->update($request->only(['nickname', 'email', 'phone', 'avatar']));

        return back()->with('success', '资料更新成功');
    }

    /**
     * 修改密码页面
     */
    public function showPassword()
    {
        return view('member::profile.password', [
            'member' => $this->member(),
        ]);
    }

    /**
     * 修改密码
     */
    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $member = $this->member();

        if (!Hash::check($request->input('current_password'), $member->password)) {
            return back()->withErrors(['current_password' => '当前密码错误']);
        }

        $member->update([
            'password' => Hash::make($request->input('password')),
        ]);

        return back()->with('success', '密码修改成功');
    }
}

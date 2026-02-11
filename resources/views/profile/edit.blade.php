@extends('member::layouts.app')

@section('title', '编辑资料')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="bg-white rounded-lg shadow-md p-6">
        <h2 class="text-xl font-bold mb-6">编辑资料</h2>

        <form action="{{ config('member.path', '/member') }}/profile" method="POST">
            @csrf

            <div class="mb-4">
                <label for="username" class="block text-gray-700 text-sm font-bold mb-2">用户名</label>
                <input type="text" id="username" value="{{ $member->username }}"
                    class="w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-100 cursor-not-allowed"
                    disabled>
                <p class="mt-1 text-xs text-gray-500">用户名不可修改</p>
            </div>

            <div class="mb-4">
                <label for="nickname" class="block text-gray-700 text-sm font-bold mb-2">昵称</label>
                <input type="text" name="nickname" id="nickname" value="{{ old('nickname', $member->nickname) }}"
                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div class="mb-4">
                <label for="email" class="block text-gray-700 text-sm font-bold mb-2">邮箱</label>
                <input type="email" name="email" id="email" value="{{ old('email', $member->email) }}"
                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div class="mb-4">
                <label for="phone" class="block text-gray-700 text-sm font-bold mb-2">手机号</label>
                <input type="text" name="phone" id="phone" value="{{ old('phone', $member->phone) }}"
                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div class="mb-6">
                <label for="avatar" class="block text-gray-700 text-sm font-bold mb-2">头像 URL</label>
                <input type="text" name="avatar" id="avatar" value="{{ old('avatar', $member->avatar) }}"
                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div class="flex space-x-4">
                <button type="submit"
                    class="bg-blue-500 text-white py-2 px-6 rounded-md hover:bg-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                    保存
                </button>
                <a href="{{ config('member.path', '/member') }}"
                    class="py-2 px-6 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                    返回
                </a>
            </div>
        </form>
    </div>
</div>
@endsection

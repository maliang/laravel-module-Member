@extends('member::layouts.app')

@section('title', '登录')

@section('content')
<div class="min-h-[60vh] flex items-center justify-center">
    <div class="bg-white p-8 rounded-lg shadow-md w-full max-w-md">
        <h2 class="text-2xl font-bold text-center mb-6">会员登录</h2>

        <form action="{{ config('member.path', '/member') }}/login" method="POST">
            @csrf

            <div class="mb-4">
                <label for="username" class="block text-gray-700 text-sm font-bold mb-2">用户名/邮箱/手机</label>
                <input type="text" name="username" id="username" value="{{ old('username') }}"
                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                    required autofocus>
            </div>

            <div class="mb-4">
                <label for="password" class="block text-gray-700 text-sm font-bold mb-2">密码</label>
                <input type="password" name="password" id="password"
                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                    required>
            </div>

            <div class="mb-6">
                <label class="flex items-center">
                    <input type="checkbox" name="remember" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                    <span class="ml-2 text-sm text-gray-600">记住我</span>
                </label>
            </div>

            <button type="submit"
                class="w-full bg-blue-500 text-white py-2 px-4 rounded-md hover:bg-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                登录
            </button>
        </form>

        @if(count($socialite) > 0)
            <div class="mt-6">
                <div class="relative">
                    <div class="absolute inset-0 flex items-center">
                        <div class="w-full border-t border-gray-300"></div>
                    </div>
                    <div class="relative flex justify-center text-sm">
                        <span class="px-2 bg-white text-gray-500">其他登录方式</span>
                    </div>
                </div>

                <div class="mt-4 flex justify-center space-x-4">
                    @foreach($socialite as $provider => $config)
                        <a href="{{ config('member.path', '/member') }}/auth/{{ $provider }}"
                            class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                            {{ ucfirst($provider) }}
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        @if($registration)
            <p class="mt-6 text-center text-sm text-gray-600">
                还没有账号？
                <a href="{{ config('member.path', '/member') }}/register" class="text-blue-500 hover:text-blue-600">立即注册</a>
            </p>
        @endif
    </div>
</div>
@endsection

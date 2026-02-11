@extends('member::layouts.app')

@section('title', '个人中心')

@section('content')
<div class="bg-white rounded-lg shadow-md p-6">
    <div class="flex items-center space-x-6 mb-8">
        <div class="w-24 h-24 rounded-full bg-gray-200 flex items-center justify-center overflow-hidden">
            @if($member->avatar)
                <img src="{{ $member->avatar }}" alt="头像" class="w-full h-full object-cover">
            @else
                <span class="text-3xl text-gray-400">{{ mb_substr($member->nickname ?? $member->username, 0, 1) }}</span>
            @endif
        </div>
        <div>
            <h2 class="text-2xl font-bold text-gray-800">{{ $member->nickname ?? $member->username }}</h2>
            <p class="text-gray-500">{{ $member->email ?? $member->phone ?? '未绑定联系方式' }}</p>
        </div>
    </div>

    {{-- 扩展统计数据 --}}
    @if(!empty($extensionStats))
        <div class="grid grid-cols-3 md:grid-cols-6 gap-4 mb-8 p-4 bg-gray-50 rounded-lg">
            @memberExtensionStats
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="border rounded-lg p-4">
            <h3 class="text-lg font-semibold mb-4">基本信息</h3>
            <dl class="space-y-2">
                <div class="flex">
                    <dt class="w-24 text-gray-500">用户名</dt>
                    <dd class="text-gray-800">{{ $member->username }}</dd>
                </div>
                <div class="flex">
                    <dt class="w-24 text-gray-500">昵称</dt>
                    <dd class="text-gray-800">{{ $member->nickname ?? '-' }}</dd>
                </div>
                <div class="flex">
                    <dt class="w-24 text-gray-500">邮箱</dt>
                    <dd class="text-gray-800">
                        {{ $member->email ?? '-' }}
                        @if($member->email && $member->hasVerifiedEmail())
                            <span class="ml-2 text-xs text-green-500">已验证</span>
                        @elseif($member->email)
                            <span class="ml-2 text-xs text-yellow-500">未验证</span>
                        @endif
                    </dd>
                </div>
                <div class="flex">
                    <dt class="w-24 text-gray-500">手机</dt>
                    <dd class="text-gray-800">
                        {{ $member->phone ?? '-' }}
                        @if($member->phone && $member->hasVerifiedPhone())
                            <span class="ml-2 text-xs text-green-500">已验证</span>
                        @elseif($member->phone)
                            <span class="ml-2 text-xs text-yellow-500">未验证</span>
                        @endif
                    </dd>
                </div>
                <div class="flex">
                    <dt class="w-24 text-gray-500">注册时间</dt>
                    <dd class="text-gray-800">{{ $member->created_at->format('Y-m-d H:i') }}</dd>
                </div>
            </dl>
        </div>

        <div class="border rounded-lg p-4">
            <h3 class="text-lg font-semibold mb-4">快捷操作</h3>
            <div class="space-y-3">
                <a href="{{ config('member.path', '/member') }}/profile"
                    class="block w-full text-center px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                    编辑资料
                </a>
                <a href="{{ config('member.path', '/member') }}/password"
                    class="block w-full text-center px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                    修改密码
                </a>
                {{-- 扩展菜单 --}}
                @memberExtensionMenus
            </div>
        </div>
    </div>

    {{-- 扩展小部件 --}}
    @memberExtensionWidgets

    @php
        $socialite = config('member.socialite', []);
        $enabledSocialite = array_filter($socialite, fn($c) => !empty($c['enabled']));
    @endphp

    @if(count($enabledSocialite) > 0)
        <div class="mt-6 border rounded-lg p-4">
            <h3 class="text-lg font-semibold mb-4">社会化登录绑定</h3>
            <div class="space-y-3">
                @foreach($enabledSocialite as $provider => $config)
                    <div class="flex items-center justify-between py-2 border-b last:border-b-0">
                        <span class="text-gray-700">{{ ucfirst($provider) }}</span>
                        @if($member->hasSocialBound($provider))
                            <form action="{{ config('member.path', '/member') }}/auth/{{ $provider }}" method="POST" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-500 hover:text-red-600 text-sm">解除绑定</button>
                            </form>
                        @else
                            <a href="{{ config('member.path', '/member') }}/auth/{{ $provider }}"
                                class="text-blue-500 hover:text-blue-600 text-sm">立即绑定</a>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection

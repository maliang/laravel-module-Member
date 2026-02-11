<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', '会员中心')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        [x-cloak] { display: none !important; }
    </style>
    @stack('styles')
</head>
<body class="bg-gray-100 min-h-screen">
    <nav class="bg-white shadow">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <a href="{{ config('member.path', '/member') }}" class="text-xl font-bold text-gray-800">
                        会员中心
                    </a>
                </div>
                <div class="flex items-center space-x-4">
                    @auth('member')
                        <span class="text-gray-600">{{ auth()->guard('member')->user()->nickname ?? auth()->guard('member')->user()->username }}</span>
                        <form action="{{ config('member.path', '/member') }}/logout" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="text-gray-600 hover:text-gray-800">退出</button>
                        </form>
                    @else
                        <a href="{{ config('member.path', '/member') }}/login" class="text-gray-600 hover:text-gray-800">登录</a>
                        @if(config('member.registration', true))
                            <a href="{{ config('member.path', '/member') }}/register" class="text-gray-600 hover:text-gray-800">注册</a>
                        @endif
                    @endauth
                </div>
            </div>
        </div>
    </nav>

    <main class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
        @if(session('success'))
            <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    @stack('scripts')
</body>
</html>

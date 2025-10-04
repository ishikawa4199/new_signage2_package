<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', '管理画面') - デジタルサイネージ</title>
    <script src="https://cdn.tailwindcss.com"></script>
    @stack('styles')
</head>
<body class="bg-gray-100">
    <div class="min-h-screen flex">
        <!-- サイドバー -->
        <div class="w-64 bg-gray-800 text-white">
            <div class="p-4">
                <h1 class="text-xl font-bold">管理画面</h1>
                <p class="text-sm text-gray-400">{{ auth('admin')->user()->name }}</p>
            </div>
            
            <nav class="mt-4">
                <a href="{{ route('admin.dashboard') }}" class="block px-4 py-2 hover:bg-gray-700 {{ request()->routeIs('admin.dashboard') ? 'bg-gray-700' : '' }}">
                    ダッシュボード
                </a>
                <a href="{{ route('admin.advertisements.index') }}" class="block px-4 py-2 hover:bg-gray-700 {{ request()->routeIs('admin.advertisements.*') ? 'bg-gray-700' : '' }}">
                    広告管理
                </a>
                @if(auth('admin')->user()->isFull())
                <a href="{{ route('admin.positions.index') }}" class="block px-4 py-2 hover:bg-gray-700 {{ request()->routeIs('admin.positions.*') ? 'bg-gray-700' : '' }}">
                    ポジション管理
                </a>
                @endif
                <form method="POST" action="{{ route('admin.logout') }}" class="mt-4">
                    @csrf
                    <button type="submit" class="w-full text-left px-4 py-2 hover:bg-gray-700">
                        ログアウト
                    </button>
                </form>
            </nav>
        </div>

        <!-- メインコンテンツ -->
        <div class="flex-1">
            <header class="bg-white shadow">
                <div class="px-6 py-4">
                    <h2 class="text-2xl font-semibold text-gray-800">
                        @yield('page-title')
                    </h2>
                </div>
            </header>

            <main class="p-6">
                @if(session('success'))
                    <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                        {{ session('success') }}
                    </div>
                @endif

                @if(session('error'))
                    <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
                        {{ session('error') }}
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
        </div>
    </div>

    @stack('scripts')
</body>
</html>


<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>@yield('title', '留言板反馈')</title>
    <script src="{{ asset('static/tailwind/tailwind3.4.17.js') }}"></script>
    <link rel="stylesheet" href="{{ asset('static/tailwind/css/font-awesome.all.css') }}?v={{ QingRelease }}" />
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#1E6FFF',
                        success: '#10B981',
                        warning: '#F59E0B',
                        danger: '#EF4444'
                    }
                }
            }
        };
    </script>
    <style type="text/tailwindcss">
        @layer utilities {
            .card { @apply bg-white rounded-xl shadow-sm border border-gray-100; }
            .btn-primary { @apply bg-primary hover:bg-blue-600 text-white px-4 py-2 rounded-lg text-sm transition-colors; }
            .btn-danger { @apply bg-danger hover:bg-red-600 text-white px-3 py-1.5 rounded-lg text-xs transition-colors; }
            .badge { @apply inline-block px-2 py-0.5 rounded text-xs font-medium; }
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    <header class="bg-white border-b border-gray-100 sticky top-0 z-10">
        <div class="max-w-6xl mx-auto px-6 py-4 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <i class="fas fa-comment-dots text-primary text-2xl"></i>
                <h1 class="text-xl font-bold text-gray-800">@yield('title', '留言板反馈')</h1>
            </div>
            <a href="{{ wurl('m/feedback') }}" class="text-sm text-gray-500 hover:text-primary">
                <i class="fas fa-inbox mr-1"></i>留言列表
            </a>
        </div>
    </header>

    <main class="max-w-6xl mx-auto px-6 py-6">
        @yield('content')
    </main>

    <footer class="text-center text-xs text-gray-400 py-6">
        轻如云系统 · 留言板反馈示例应用
    </footer>
</body>
</html>

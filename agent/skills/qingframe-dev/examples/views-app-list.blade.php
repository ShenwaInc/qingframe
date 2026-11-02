<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>我的留言</title>
    <script src="{{ asset('static/tailwind/tailwind3.4.17.js') }}"></script>
    <link rel="stylesheet" href="{{ asset('static/tailwind/css/font-awesome.all.css') }}?v={{ QingRelease }}" />
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: { primary: '#1E6FFF', success: '#10B981', warning: '#F59E0B' }
                }
            }
        };
    </script>
</head>
<body class="bg-gray-50 min-h-screen">
    <div class="max-w-2xl mx-auto px-4 py-8">
        <div class="text-center mb-8">
            <i class="fas fa-list-alt text-primary text-4xl"></i>
            <h1 class="text-2xl font-bold text-gray-800 mt-3">我的留言</h1>
            <p class="text-sm text-gray-500 mt-1">共 {{ $total }} 条</p>
        </div>

        <div class="space-y-4">
            @forelse($list as $item)
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <div class="flex items-start justify-between mb-2">
                    <h3 class="font-semibold text-gray-800">{{ $item->title }}</h3>
                    @if($item->status == 0)
                        <span class="badge bg-yellow-100 text-yellow-700 text-xs px-2 py-0.5 rounded">待处理</span>
                    @elseif($item->status == 1)
                        <span class="badge bg-green-100 text-green-700 text-xs px-2 py-0.5 rounded">已回复</span>
                    @else
                        <span class="badge bg-gray-100 text-gray-500 text-xs px-2 py-0.5 rounded">已忽略</span>
                    @endif
                </div>
                <div class="text-gray-600 text-sm whitespace-pre-wrap">{{ $item->content }}</div>
                <div class="text-xs text-gray-400 mt-3">{{ $item->createtime ? date('Y-m-d H:i', $item->createtime) : '' }}</div>
                @if($item->reply)
                <div class="mt-3 bg-blue-50 border-l-4 border-primary rounded-r-lg p-3">
                    <div class="text-xs font-medium text-primary mb-1">管理员回复</div>
                    <div class="text-sm text-gray-700 whitespace-pre-wrap">{{ $item->reply }}</div>
                </div>
                @endif
            </div>
            @empty
            <div class="text-center text-gray-400 py-16">
                <i class="fas fa-inbox text-4xl block mb-3"></i>暂无留言
            </div>
            @endforelse
        </div>
    </div>
</body>
</html>

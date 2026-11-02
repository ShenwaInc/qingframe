@extends('feedback::layout.main')

@section('title', '留言板反馈')

@section('content')
{{-- 顶部统计与筛选 --}}
<div class="flex flex-col sm:flex-row sm:items-center justify-between mb-6 gap-4">
    <div>
        <h2 class="text-2xl font-bold text-gray-800">留言管理</h2>
        <p class="text-sm text-gray-500 mt-1">共 <span class="font-semibold text-primary">{{ $total }}</span> 条留言</p>
    </div>
    <div class="flex items-center gap-2 flex-wrap">
        {{-- 前台入口：直达按钮 --}}
        <a href="{{ $appUrl }}" target="_blank" class="btn-primary">
            <i class="fas fa-external-link-alt mr-1"></i>访问前台
        </a>
        {{-- 前台入口：复制链接按钮 --}}
        <button type="button" onclick="copyAppUrl()" class="bg-white hover:bg-gray-50 text-gray-700 px-3 py-2 rounded-lg text-sm border border-gray-200 transition-colors">
            <i class="fas fa-copy mr-1"></i>复制链接
        </button>
        {{-- 前台入口：二维码（H5/响应式）--}}
        <div class="relative group">
            <button type="button" class="bg-white hover:bg-gray-50 text-gray-700 px-3 py-2 rounded-lg text-sm border border-gray-200 transition-colors">
                <i class="fas fa-qrcode mr-1"></i>二维码
            </button>
            <div class="absolute right-0 mt-2 hidden group-hover:block bg-white border border-gray-100 rounded-xl shadow-lg p-3 z-20 w-max">
                <img id="app-qrcode" src="" alt="前台入口二维码" class="w-32 h-32 shrink-0 object-contain"/>
                <div class="text-xs text-gray-400 text-center mt-1">手机扫码直达前台</div>
            </div>
        </div>

        <form method="get" action="{{ wurl('m/feedback') }}" class="flex items-center gap-2">
            <select name="status" class="border border-gray-200 rounded-lg px-3 py-2 text-sm">
                <option value="">全部状态</option>
                <option value="0" {{ $filters['status'] === '0' ? 'selected' : '' }}>待处理</option>
                <option value="1" {{ $filters['status'] === '1' ? 'selected' : '' }}>已回复</option>
                <option value="2" {{ $filters['status'] === '2' ? 'selected' : '' }}>已忽略</option>
            </select>
            <input type="text" name="keyword" value="{{ $filters['keyword'] }}" placeholder="搜索标题/内容/昵称"
                   class="border border-gray-200 rounded-lg px-3 py-2 text-sm w-56"/>
            <button type="submit" class="btn-primary"><i class="fas fa-search mr-1"></i>搜索</button>
        </form>
    </div>
</div>

{{-- 留言列表 --}}
<div class="card overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-gray-50 text-gray-500">
            <tr>
                <th class="px-4 py-3 text-left">ID</th>
                <th class="px-4 py-3 text-left">标题 / 内容</th>
                <th class="px-4 py-3 text-left">提交人</th>
                <th class="px-4 py-3 text-left">状态</th>
                <th class="px-4 py-3 text-left">时间</th>
                <th class="px-4 py-3 text-right">操作</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse($list as $item)
            <tr class="hover:bg-gray-50">
                <td class="px-4 py-3 text-gray-400">{{ $item->id }}</td>
                <td class="px-4 py-3">
                    <div class="font-medium text-gray-800">{{ $item->title }}</div>
                    <div class="text-gray-500 text-xs truncate max-w-xs">{{ \Illuminate\Support\Str::limit($item->content, 50) }}</div>
                </td>
                <td class="px-4 py-3 text-gray-600">
                    {{ $item->nickname ?: '匿名' }}
                    @if($item->mobile)<div class="text-xs text-gray-400">{{ $item->mobile }}</div>@endif
                </td>
                <td class="px-4 py-3">
                    @if($item->status == 0)
                        <span class="badge bg-yellow-100 text-yellow-700">待处理</span>
                    @elseif($item->status == 1)
                        <span class="badge bg-green-100 text-green-700">已回复</span>
                    @else
                        <span class="badge bg-gray-100 text-gray-500">已忽略</span>
                    @endif
                </td>
                <td class="px-4 py-3 text-gray-400 text-xs">{{ $item->createtime ? date('Y-m-d H:i', $item->createtime) : '-' }}</td>
                <td class="px-4 py-3 text-right whitespace-nowrap">
                    <a href="{{ $detailUrl }}?id={{ $item->id }}" class="text-primary hover:text-blue-700 text-xs mr-3">
                        <i class="fas fa-eye mr-1"></i>详情
                    </a>
                    <form method="post" action="{{ $removeUrl }}" class="inline" onsubmit="return confirm('确定删除该留言吗？');">
                        @csrf
                        <input type="hidden" name="id" value="{{ $item->id }}"/>
                        <button type="submit" class="text-danger hover:text-red-700 text-xs">
                            <i class="fas fa-trash mr-1"></i>删除
                        </button>
                    </form>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="6" class="px-4 py-12 text-center text-gray-400">
                    <i class="fas fa-inbox text-3xl block mb-2"></i>暂无留言
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

{{-- 前台入口脚本：复制链接 + 二维码 --}}
<script>
(function () {
    var appUrl = {!! json_encode($appUrl) !!};

    // 复制链接
    window.copyAppUrl = function () {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(appUrl).then(function () {
                alert('前台链接已复制：' + appUrl);
            }).catch(function () {
                fallbackCopy(appUrl);
            });
        } else {
            fallbackCopy(appUrl);
        }
    };

    function fallbackCopy(text) {
        var t = document.createElement('input');
        t.value = text;
        document.body.appendChild(t);
        t.select();
        try { document.execCommand('copy'); alert('前台链接已复制：' + text); }
        catch (e) { alert('复制失败，请手动复制：' + text); }
        document.body.removeChild(t);
    }

    // 二维码：优先使用框架/第三方二维码库，此处用公开 API 作为示例占位
    // 生产环境建议在服务端生成二维码，避免依赖外链
    var qrImg = document.getElementById('app-qrcode');
    if (qrImg) {
        qrImg.src = 'https://api.qrserver.com/v1/create-qr-code/?size=160x160&data=' + encodeURIComponent(appUrl);
    }
})();
</script>
@endsection

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>意见反馈</title>
    <script src="{{ asset('static/tailwind/tailwind3.4.17.js') }}"></script>
    <link rel="stylesheet" href="{{ asset('static/tailwind/css/font-awesome.all.css') }}?v={{ QingRelease }}" />
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: { primary: '#1E6FFF' }
                }
            }
        };
    </script>
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center px-4">
    <div class="w-full max-w-lg bg-white rounded-2xl shadow-sm border border-gray-100 p-8">
        <div class="text-center mb-6">
            <i class="fas fa-comment-dots text-primary text-4xl"></i>
            <h1 class="text-2xl font-bold text-gray-800 mt-3">意见反馈</h1>
            <p class="text-sm text-gray-500 mt-1">欢迎留下您的宝贵意见，我们会尽快回复</p>
        </div>

        <form method="post" action="{{ $submitUrl }}">
            @csrf
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">昵称</label>
                    <input type="text" name="nickname" placeholder="您的昵称（选填）"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary"/>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">联系电话</label>
                    <input type="text" name="mobile" placeholder="方便我们联系您（选填）"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary"/>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">标题 <span class="text-danger">*</span></label>
                    <input type="text" name="title" placeholder="请输入留言标题" required
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary"/>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">内容 <span class="text-danger">*</span></label>
                    <textarea name="content" rows="5" placeholder="请详细描述您的意见或问题..." required
                              class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary"></textarea>
                </div>
                <button type="submit" class="w-full bg-primary hover:bg-blue-600 text-white py-2.5 rounded-lg text-sm font-medium transition-colors">
                    <i class="fas fa-paper-plane mr-1"></i>提交反馈
                </button>
            </div>
        </form>
    </div>
</body>
</html>

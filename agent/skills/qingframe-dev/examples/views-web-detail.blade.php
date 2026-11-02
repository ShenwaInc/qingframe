@extends('feedback::layout.main')

@section('title', '留言详情')

@section('content')
<div class="flex items-center justify-between mb-6">
    <h2 class="text-2xl font-bold text-gray-800">留言详情 #{{ $message->id }}</h2>
    <a href="{{ $backUrl }}" class="text-sm text-gray-500 hover:text-primary">
        <i class="fas fa-arrow-left mr-1"></i>返回列表
    </a>
</div>

{{-- 留言内容 --}}
<div class="card p-6 mb-6">
    <div class="flex items-start justify-between mb-4">
        <div>
            <h3 class="text-lg font-semibold text-gray-800">{{ $message->title }}</h3>
            <div class="text-xs text-gray-400 mt-1">
                <i class="fas fa-user mr-1"></i>{{ $message->nickname ?: '匿名' }}
                @if($message->mobile) · {{ $message->mobile }} @endif
                <span class="mx-2">|</span>
                <i class="fas fa-clock mr-1"></i>{{ $message->createtime ? date('Y-m-d H:i', $message->createtime) : '-' }}
            </div>
        </div>
        @if($message->status == 0)
            <span class="badge bg-yellow-100 text-yellow-700">待处理</span>
        @elseif($message->status == 1)
            <span class="badge bg-green-100 text-green-700">已回复</span>
        @else
            <span class="badge bg-gray-100 text-gray-500">已忽略</span>
        @endif
    </div>
    <div class="text-gray-700 leading-relaxed whitespace-pre-wrap border-t border-gray-100 pt-4">
        {{ $message->content }}
    </div>
</div>

{{-- 管理员回复 --}}
@if($message->reply)
<div class="card p-6 mb-6 border-l-4 border-l-primary">
    <div class="flex items-center gap-2 mb-3 text-sm font-medium text-primary">
        <i class="fas fa-reply"></i>管理员回复
        <span class="text-xs text-gray-400 font-normal">{{ $message->reply_time ? date('Y-m-d H:i', $message->reply_time) : '' }}</span>
    </div>
    <div class="text-gray-700 leading-relaxed whitespace-pre-wrap">{{ $message->reply }}</div>
</div>
@endif

{{-- 回复表单 --}}
<div class="card p-6">
    <h4 class="font-semibold text-gray-800 mb-4">
        <i class="fas fa-edit mr-1"></i>{{ $message->reply ? '修改回复' : '回复留言' }}
    </h4>
    <form method="post" action="{{ $replyUrl }}">
        @csrf
        <input type="hidden" name="id" value="{{ $message->id }}"/>
        <textarea name="reply" rows="4" class="w-full border border-gray-200 rounded-lg p-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary"
                  placeholder="请输入回复内容...">{{ $message->reply }}</textarea>
        <div class="mt-4 flex items-center gap-3">
            <button type="submit" class="btn-primary"><i class="fas fa-paper-plane mr-1"></i>提交回复</button>
            <a href="{{ $backUrl }}" class="text-sm text-gray-400 hover:text-gray-600">取消</a>
        </div>
    </form>
</div>
@endsection

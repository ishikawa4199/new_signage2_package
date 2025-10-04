@extends('layouts.admin')

@section('title', '広告管理')
@section('page-title', '広告管理')

@section('content')
<!-- 広告タイプタブ -->
<div class="mb-6">
    <div class="flex gap-2 border-b border-gray-200">
        <a href="{{ route('admin.advertisements.index', ['type' => 'normal']) }}" class="px-6 py-3 font-medium {{ request('type') === 'normal' || !request('type') ? 'border-b-2 border-indigo-600 text-indigo-600' : 'text-gray-500 hover:text-gray-700' }}">
            通常広告
        </a>
        <a href="{{ route('admin.advertisements.index', ['type' => 'scheduled']) }}" class="px-6 py-3 font-medium {{ request('type') === 'scheduled' ? 'border-b-2 border-indigo-600 text-indigo-600' : 'text-gray-500 hover:text-gray-700' }}">
            予約配信広告
        </a>
    </div>
</div>

<div class="mb-6 flex justify-between items-center">
    <div class="flex gap-4">
    <a href="{{ route('admin.advertisements.index', array_merge(['type' => request('type', 'normal')])) }}" class="px-4 py-2 rounded {{ !request('status') ? 'bg-indigo-600 text-white' : 'bg-gray-200' }}">
        すべて
    </a>
    <a href="{{ route('admin.advertisements.index', array_merge(['type' => request('type', 'normal')], ['status' => 'pending'])) }}" class="px-4 py-2 rounded {{ request('status') === 'pending' ? 'bg-orange-600 text-white' : 'bg-gray-200' }}">
        承認待ち
    </a>
    <a href="{{ route('admin.advertisements.index', array_merge(['type' => request('type', 'normal')], ['status' => 'approved'])) }}" class="px-4 py-2 rounded {{ request('status') === 'approved' ? 'bg-green-600 text-white' : 'bg-gray-200' }}">
        承認済み
    </a>
    <a href="{{ route('admin.advertisements.index', array_merge(['type' => request('type', 'normal')], ['status' => 'rejected'])) }}" class="px-4 py-2 rounded {{ request('status') === 'rejected' ? 'bg-red-600 text-white' : 'bg-gray-200' }}">
        却下
    </a>
    </div>
    
    <a href="{{ route('admin.advertisements.create') }}" class="bg-indigo-600 text-white px-6 py-2 rounded hover:bg-indigo-700">
        新規作成
    </a>
</div>

<div class="bg-white rounded-lg shadow">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead>
                <tr>
                    <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase">ID</th>
                    <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase">広告名</th>
                    <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase">ユーザー</th>
                    <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase">区分</th>
                    <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase">タイプ</th>
                    @if(request('type') === 'scheduled')
                    <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase">配信開始</th>
                    <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase">配信状況</th>
                    @else
                    <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase">ステータス</th>
                    <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase">登録日時</th>
                    @endif
                    <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase">操作</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse($advertisements as $ad)
                <tr>
                    <td class="px-6 py-4 whitespace-nowrap text-sm">#{{ $ad->id }}</td>
                    <td class="px-6 py-4">
                        <div class="text-sm font-medium text-gray-900">{{ $ad->name ?? '（未設定）' }}</div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        @if($ad->user)
                            <div class="text-sm font-medium text-gray-900">{{ $ad->user->name }}</div>
                            <div class="text-sm text-gray-500">{{ $ad->user->email }}</div>
                        @else
                            <div class="text-sm font-medium text-gray-900">管理者作成</div>
                            <div class="text-sm text-gray-500">-</div>
                        @endif
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                        @if($ad->user)
                            <span class="px-2 py-1 text-xs rounded {{ $ad->user->user_type === 'student' ? 'bg-blue-100 text-blue-800' : 'bg-purple-100 text-purple-800' }}">
                                {{ $ad->user->user_type === 'student' ? '学生' : '企業' }}
                            </span>
                        @else
                            <span class="px-2 py-1 text-xs rounded bg-gray-100 text-gray-800">管理者</span>
                        @endif
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                        {{ $ad->content_type === 'upload' ? 'アップロード' : 'レイアウト' }}
                        @if($ad->content_type === 'upload')
                            <span class="text-xs text-gray-500">({{ $ad->file_type }})</span>
                        @endif
                    </td>
                    @if(request('type') === 'scheduled')
                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                        {{ $ad->scheduled_start_at ? $ad->scheduled_start_at->format('Y/m/d H:i') : '-' }}
                    </td>
                    <td class="px-6 py-4 text-sm">
                        @if($ad->content_type === 'upload' && $ad->file_type === 'video')
                            @php
                                $progress = $ad->scheduled_play_count > 0 
                                    ? ($ad->actual_play_count / $ad->scheduled_play_count) * 100 
                                    : 0;
                                $isCompleted = $ad->actual_play_count >= $ad->scheduled_play_count;
                            @endphp
                            <div class="space-y-1">
                                <div class="flex items-center justify-between text-xs">
                                    <span>再生: {{ number_format($ad->actual_play_count) }}/{{ number_format($ad->scheduled_play_count) }}</span>
                                    <span class="text-gray-500">{{ number_format($progress, 1) }}%</span>
                                </div>
                                <div class="w-32 bg-gray-200 rounded-full h-2">
                                    <div class="h-2 rounded-full {{ $isCompleted ? 'bg-green-600' : 'bg-blue-600' }}" style="width: {{ min($progress, 100) }}%"></div>
                                </div>
                                @if($isCompleted)
                                    <span class="inline-block px-2 py-0.5 text-xs rounded bg-green-100 text-green-800">配信完了</span>
                                @elseif(\Carbon\Carbon::parse($ad->scheduled_start_at) > now())
                                    <span class="inline-block px-2 py-0.5 text-xs rounded bg-yellow-100 text-yellow-800">配信前</span>
                                @else
                                    <span class="inline-block px-2 py-0.5 text-xs rounded bg-blue-100 text-blue-800">配信中</span>
                                @endif
                            </div>
                        @else
                            @php
                                $now = now();
                                $start = \Carbon\Carbon::parse($ad->scheduled_start_at);
                                $end = \Carbon\Carbon::parse($ad->scheduled_end_at);
                                $isExpired = $end < $now;
                                $isStarted = $start <= $now;
                            @endphp
                            <div class="space-y-1">
                                <div class="text-xs">終了: {{ $end->format('m/d H:i') }}</div>
                                @if($isExpired)
                                    <span class="inline-block px-2 py-0.5 text-xs rounded bg-gray-100 text-gray-800">期間終了</span>
                                @elseif(!$isStarted)
                                    <span class="inline-block px-2 py-0.5 text-xs rounded bg-yellow-100 text-yellow-800">配信前</span>
                                @else
                                    <span class="inline-block px-2 py-0.5 text-xs rounded bg-green-100 text-green-800">配信中</span>
                                @endif
                            </div>
                        @endif
                    </td>
                    @else
                    <td class="px-6 py-4 whitespace-nowrap">
                        @if($ad->approval_status === 'pending')
                            <span class="px-2 py-1 text-xs rounded bg-orange-100 text-orange-800">承認待ち</span>
                        @elseif($ad->approval_status === 'approved')
                            <span class="px-2 py-1 text-xs rounded bg-green-100 text-green-800">承認済み</span>
                        @else
                            <span class="px-2 py-1 text-xs rounded bg-red-100 text-red-800">却下</span>
                        @endif
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $ad->created_at->format('Y/m/d H:i') }}</td>
                    @endif
                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                        <a href="{{ route('admin.advertisements.show', $ad) }}" class="text-indigo-600 hover:text-indigo-900 mr-3">詳細</a>
                        <a href="{{ route('admin.advertisements.edit', $ad) }}" class="text-blue-600 hover:text-blue-900">編集</a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="px-6 py-4 text-center text-gray-500">広告がありません</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    
    <div class="px-6 py-4 border-t border-gray-200">
        {{ $advertisements->links() }}
    </div>
</div>
@endsection


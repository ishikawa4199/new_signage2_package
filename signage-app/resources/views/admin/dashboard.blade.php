@extends('layouts.admin')

@section('title', 'ダッシュボード')
@section('page-title', 'ダッシュボード')

@section('content')
<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
    <!-- 統計カード -->
    <div class="bg-white rounded-lg shadow p-6">
        <h3 class="text-gray-500 text-sm font-medium mb-2">承認待ち広告</h3>
        <p class="text-3xl font-bold text-orange-600">{{ $stats['pending_ads'] }}</p>
    </div>
    
    <div class="bg-white rounded-lg shadow p-6">
        <h3 class="text-gray-500 text-sm font-medium mb-2">承認済み広告</h3>
        <p class="text-3xl font-bold text-green-600">{{ $stats['approved_ads'] }}</p>
    </div>
    
    <div class="bg-white rounded-lg shadow p-6">
        <h3 class="text-gray-500 text-sm font-medium mb-2">却下された広告</h3>
        <p class="text-3xl font-bold text-red-600">{{ $stats['rejected_ads'] }}</p>
    </div>
    
    <div class="bg-white rounded-lg shadow p-6">
        <h3 class="text-gray-500 text-sm font-medium mb-2">総登録ユーザー</h3>
        <p class="text-3xl font-bold text-indigo-600">{{ $stats['total_users'] }}</p>
        <p class="text-sm text-gray-500 mt-2">学生: {{ $stats['student_users'] }} / 企業: {{ $stats['company_users'] }}</p>
    </div>
    
    <div class="bg-white rounded-lg shadow p-6">
        <h3 class="text-gray-500 text-sm font-medium mb-2">ポジション数</h3>
        <p class="text-3xl font-bold text-purple-600">{{ $stats['total_positions'] }}</p>
        <p class="text-sm text-gray-500 mt-2">アクティブ: {{ $stats['active_positions'] }}</p>
    </div>
    
    <div class="bg-white rounded-lg shadow p-6">
        <h3 class="text-gray-500 text-sm font-medium mb-2">未承認コメント</h3>
        <p class="text-3xl font-bold text-blue-600">{{ $stats['pending_comments'] }}</p>
    </div>
</div>

<!-- 承認待ち広告 -->
<div class="bg-white rounded-lg shadow mb-8">
    <div class="px-6 py-4 border-b border-gray-200">
        <h2 class="text-xl font-semibold">承認待ち広告</h2>
    </div>
    <div class="p-6">
        @if($pending_advertisements->isEmpty())
            <p class="text-gray-500 text-center py-4">承認待ちの広告はありません</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase">ID</th>
                            <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase">ユーザー</th>
                            <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase">区分</th>
                            <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase">タイプ</th>
                            <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase">登録日時</th>
                            <th class="px-6 py-3 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase">操作</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($pending_advertisements as $ad)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">#{{ $ad->id }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $ad->user ? $ad->user->name : '管理者作成' }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                @if($ad->user)
                                    <span class="px-2 py-1 text-xs rounded {{ $ad->user->user_type === 'student' ? 'bg-blue-100 text-blue-800' : 'bg-purple-100 text-purple-800' }}">
                                        {{ $ad->user->user_type === 'student' ? '学生' : '企業' }}
                                    </span>
                                @else
                                    <span class="px-2 py-1 text-xs rounded bg-gray-100 text-gray-800">管理者</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $ad->content_type === 'upload' ? 'アップロード' : 'レイアウト' }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $ad->created_at->format('Y/m/d H:i') }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                <a href="{{ route('admin.advertisements.show', $ad) }}" class="text-indigo-600 hover:text-indigo-900">詳細</a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

<!-- 最近承認された広告 -->
<div class="bg-white rounded-lg shadow">
    <div class="px-6 py-4 border-b border-gray-200">
        <h2 class="text-xl font-semibold">最近承認された広告</h2>
    </div>
    <div class="p-6">
        @if($recent_approved->isEmpty())
            <p class="text-gray-500 text-center py-4">承認済みの広告はありません</p>
        @else
            <div class="space-y-4">
                @foreach($recent_approved as $ad)
                <div class="flex items-center justify-between p-4 border border-gray-200 rounded">
                    <div>
                        <p class="font-medium">{{ $ad->user ? $ad->user->name : '管理者作成' }}</p>
                        <p class="text-sm text-gray-500">承認日時: {{ $ad->approved_at->format('Y/m/d H:i') }}</p>
                    </div>
                    <a href="{{ route('admin.advertisements.show', $ad) }}" class="text-indigo-600 hover:text-indigo-900">詳細</a>
                </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection


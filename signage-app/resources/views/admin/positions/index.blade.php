@extends('layouts.admin')

@section('title', 'ポジション管理')
@section('page-title', 'ポジション管理')

@section('content')
<div class="mb-6">
    <a href="{{ route('admin.positions.create') }}" class="inline-block bg-indigo-600 text-white px-4 py-2 rounded hover:bg-indigo-700">
        新規ポジション作成
    </a>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
    @forelse($positions as $position)
    <div class="bg-white rounded-lg shadow p-6">
        <div class="flex items-start justify-between mb-4">
            <div>
                <h3 class="text-lg font-semibold">{{ $position->name }}</h3>
                @if($position->is_user_selectable)
                    <span class="text-xs text-blue-600">ユーザー選択可</span>
                @endif
            </div>
            <span class="px-2 py-1 text-xs rounded {{ $position->status === 'active' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800' }}">
                {{ $position->status === 'active' ? 'アクティブ' : '非アクティブ' }}
            </span>
        </div>
        
        <div class="space-y-2 mb-4 text-sm">
            <div class="flex justify-between">
                <span class="text-gray-600">URL Token:</span>
                <code class="text-xs bg-gray-100 px-2 py-1 rounded">{{ Str::limit($position->url_token, 20) }}</code>
            </div>
            <div class="flex justify-between">
                <span class="text-gray-600">表示時間:</span>
                <span>{{ $position->display_duration }}秒</span>
            </div>
            <div class="flex justify-between">
                <span class="text-gray-600">広告数:</span>
                <span>{{ $position->advertisements_count }}件</span>
            </div>
        </div>
        
        <div class="flex gap-2">
            <a href="{{ route('admin.positions.show', $position) }}" class="flex-1 text-center bg-indigo-600 text-white px-3 py-2 rounded hover:bg-indigo-700 text-sm">
                詳細
            </a>
            <a href="{{ route('admin.positions.edit', $position) }}" class="flex-1 text-center bg-gray-600 text-white px-3 py-2 rounded hover:bg-gray-700 text-sm">
                編集
            </a>
        </div>
        
        <div class="mt-3">
            <a href="{{ route('signage.show', $position->url_token) }}" target="_blank" class="block text-center text-xs text-indigo-600 hover:text-indigo-900">
                サイネージを表示
            </a>
        </div>
    </div>
    @empty
    <div class="col-span-full bg-white rounded-lg shadow p-6 text-center text-gray-500">
        ポジションがありません
    </div>
    @endforelse
</div>
@endsection


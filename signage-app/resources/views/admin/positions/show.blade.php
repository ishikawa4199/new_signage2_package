@extends('layouts.admin')

@section('title', 'ポジション詳細')
@section('page-title', $position->name)

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- 左側: 割り当て済み広告 -->
    <div class="lg:col-span-2">
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold">割り当て済み広告</h3>
                <a href="{{ route('signage.show', $position->url_token) }}" target="_blank" class="text-indigo-600 hover:text-indigo-900 text-sm">
                    サイネージを表示
                </a>
            </div>
            
            @if($position->advertisements->isEmpty())
                <p class="text-gray-500 text-center py-8">広告が割り当てられていません</p>
            @else
                <div class="space-y-4">
                    @foreach($position->advertisements as $ad)
                    <div class="border rounded p-4 {{ $ad->pivot->is_active ? '' : 'bg-gray-50' }}">
                        <div class="flex items-start justify-between mb-3">
                            <div class="flex-1">
                                <div class="flex items-center gap-2 mb-2">
                                    <h4 class="font-medium">{{ $ad->name ?? '（未設定）' }}</h4>
                                    @if($ad->pivot->is_active)
                                        <span class="px-2 py-1 text-xs rounded bg-green-100 text-green-800">配信中</span>
                                    @else
                                        <span class="px-2 py-1 text-xs rounded bg-red-100 text-red-800">配信停止</span>
                                    @endif
                                </div>
                                <p class="text-sm text-gray-600">
                                    作成者: {{ $ad->user ? $ad->user->name : '管理者作成' }}
                                    @if($ad->user)
                                        <span class="px-2 py-1 text-xs rounded {{ $ad->user->user_type === 'student' ? 'bg-blue-100 text-blue-800' : 'bg-purple-100 text-purple-800' }}">
                                            {{ $ad->user->user_type === 'student' ? '学生' : '企業' }}
                                        </span>
                                    @else
                                        <span class="px-2 py-1 text-xs rounded bg-gray-100 text-gray-800">管理者</span>
                                    @endif
                                </p>
                                <p class="text-sm text-gray-600">
                                    タイプ: {{ $ad->content_type === 'upload' ? 'アップロード' : 'レイアウト' }}
                                    @if($ad->content_type === 'upload')
                                        ({{ $ad->file_type }})
                                    @endif
                                </p>
                                <p class="text-sm text-gray-600">表示順: {{ $ad->pivot->display_order }}</p>
                            </div>
                            <a href="{{ route('admin.advertisements.show', $ad) }}" class="text-indigo-600 hover:text-indigo-900 text-sm">
                                詳細
                            </a>
                        </div>
                        
                        <div class="flex gap-2 mt-3 pt-3 border-t">
                            <form method="POST" action="{{ route('admin.positions.toggle', [$position, $ad]) }}" class="flex-1">
                                @csrf
                                <button type="submit" class="w-full px-3 py-1 text-sm rounded {{ $ad->pivot->is_active ? 'bg-orange-600 text-white hover:bg-orange-700' : 'bg-green-600 text-white hover:bg-green-700' }}">
                                    {{ $ad->pivot->is_active ? '配信停止' : '配信再開' }}
                                </button>
                            </form>
                            
                            <form method="POST" action="{{ route('admin.positions.detach', [$position, $ad]) }}" onsubmit="return confirm('本当に削除しますか？')" class="flex-1">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="w-full px-3 py-1 text-sm rounded bg-red-600 text-white hover:bg-red-700">
                                    削除
                                </button>
                            </form>
                        </div>
                    </div>
                    @endforeach
                </div>
            @endif
        </div>
        
        <!-- 広告を追加 -->
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-semibold mb-4">広告を追加</h3>
            
            @if($approved_ads->isEmpty())
                <p class="text-gray-500 text-sm">追加可能な承認済み広告がありません</p>
            @else
                <form method="POST" action="{{ route('admin.positions.assign', $position) }}">
                    @csrf
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">広告を選択 *</label>
                        <select name="advertisement_id" class="w-full border border-gray-300 rounded px-3 py-2" required>
                            <option value="">選択してください</option>
                            @foreach($approved_ads as $ad)
                            <option value="{{ $ad->id }}">
                                #{{ $ad->id }} - {{ $ad->name ?? '（未設定）' }} / 作成者: {{ $ad->user ? $ad->user->name : '管理者' }} ({{ $ad->user ? ($ad->user->user_type === 'student' ? '学生' : '企業') : '管理者' }})
                            </option>
                            @endforeach
                        </select>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">表示順 *</label>
                        <input type="number" name="display_order" value="0" min="0" class="w-full border border-gray-300 rounded px-3 py-2" required>
                        <p class="text-sm text-gray-500 mt-1">小さい数字ほど先に表示されます</p>
                    </div>
                    
                    <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded hover:bg-indigo-700">
                        追加する
                    </button>
                </form>
            @endif
        </div>
    </div>
    
    <!-- 右側: ポジション情報 -->
    <div class="lg:col-span-1">
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h3 class="text-lg font-semibold mb-4">ポジション情報</h3>
            <dl class="space-y-3">
                <div>
                    <dt class="text-sm text-gray-600">名前</dt>
                    <dd class="font-medium">{{ $position->name }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-600">URL Token</dt>
                    <dd class="font-mono text-sm bg-gray-100 p-2 rounded break-all">{{ $position->url_token }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-600">ステータス</dt>
                    <dd>
                        <span class="px-2 py-1 text-xs rounded {{ $position->status === 'active' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800' }}">
                            {{ $position->status === 'active' ? 'アクティブ' : '非アクティブ' }}
                        </span>
                    </dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-600">表示時間</dt>
                    <dd>{{ $position->display_duration }}秒</dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-600">割り当て広告数</dt>
                    <dd>{{ $position->advertisements->count() }}件</dd>
                </div>
            </dl>
            
            <div class="mt-6 space-y-2">
                <a href="{{ route('admin.positions.edit', $position) }}" class="block text-center bg-gray-600 text-white px-4 py-2 rounded hover:bg-gray-700">
                    編集
                </a>
                <a href="{{ route('admin.positions.index') }}" class="block text-center bg-gray-300 text-gray-700 px-4 py-2 rounded hover:bg-gray-400">
                    一覧に戻る
                </a>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-semibold mb-4">サイネージURL</h3>
            <div class="bg-gray-100 p-3 rounded">
                <p class="text-xs text-gray-600 mb-1">このURLをブラウザで開いてください</p>
                <code class="text-sm break-all">{{ url('/signage/' . $position->url_token) }}</code>
            </div>
        </div>
    </div>
</div>
@endsection


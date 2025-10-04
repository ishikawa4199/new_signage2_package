@extends('layouts.admin')

@section('title', '広告詳細')
@section('page-title', '広告詳細 #' . $advertisement->id)

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- 左側: 広告内容 -->
    <div class="lg:col-span-2">
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold">広告内容</h3>
                <a href="{{ route('admin.advertisements.edit', $advertisement) }}" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 text-sm">
                    編集
                </a>
            </div>
            
            <!-- 広告名 -->
            <div class="mb-4">
                <p class="text-sm text-gray-600">広告名</p>
                <p class="font-medium text-lg">{{ $advertisement->name ?? '（未設定）' }}</p>
            </div>
            
            @if($advertisement->content_type === 'upload')
                <div class="mb-4">
                    <p class="text-sm text-gray-600 mb-2">タイプ: {{ $advertisement->file_type === 'image' ? '画像' : '動画' }}</p>
                    @if($advertisement->file_path)
                        @if($advertisement->file_type === 'image')
                            <img src="{{ route('admin.file', $advertisement->file_path) }}" alt="広告画像" class="max-w-full h-auto rounded border">
                        @else
                            <video controls class="max-w-full h-auto rounded border">
                                <source src="{{ route('admin.file', $advertisement->file_path) }}" type="video/mp4">
                            </video>
                        @endif
                    @else
                        <p class="text-gray-500 text-sm">ファイルが設定されていません</p>
                    @endif
                </div>
            @else
                <div class="mb-4">
                    <p class="text-sm text-gray-600 mb-2">タイプ: 固定レイアウト ({{ $advertisement->layout_type }})</p>
                    <div class="border rounded p-4 bg-gray-50">
                        @if($advertisement->layout_image)
                            <img src="{{ route('admin.file', $advertisement->layout_image) }}" alt="レイアウト画像" class="max-w-xs h-auto rounded mb-4">
                        @endif
                        @if($advertisement->layout_video)
                            <video controls class="max-w-xs h-auto rounded mb-4">
                                <source src="{{ route('admin.file', $advertisement->layout_video) }}" type="video/mp4">
                            </video>
                        @endif
                        <p class="font-medium">タイトル: {{ $advertisement->layout_location }}</p>
                        <p class="text-gray-700 mt-2 whitespace-pre-wrap">{{ $advertisement->layout_comment }}</p>
                    </div>
                </div>
            @endif
        </div>
        
        <!-- ポジション割り当て -->
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-semibold mb-4">割り当てポジション</h3>
            @if($advertisement->positions->isEmpty())
                <p class="text-gray-500 text-sm">まだポジションに割り当てられていません</p>
            @else
                <div class="space-y-2">
                    @foreach($advertisement->positions as $position)
                    <div class="flex items-center justify-between p-3 border rounded">
                        <div>
                            <p class="font-medium">{{ $position->name }}</p>
                            <p class="text-sm text-gray-500">表示順: {{ $position->pivot->display_order }}</p>
                        </div>
                        <span class="px-2 py-1 text-xs rounded {{ $position->status === 'active' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800' }}">
                            {{ $position->status === 'active' ? 'アクティブ' : '非アクティブ' }}
                        </span>
                    </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
    
    <!-- 右側: ユーザー情報と承認操作 -->
    <div class="lg:col-span-1">
        <!-- ユーザー情報 -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h3 class="text-lg font-semibold mb-4">作成者情報</h3>
            @if($advertisement->user)
            <dl class="space-y-2">
                <div>
                    <dt class="text-sm text-gray-600">名前</dt>
                    <dd class="font-medium">{{ $advertisement->user->name }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-600">フリガナ</dt>
                    <dd>{{ $advertisement->user->furigana }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-600">区分</dt>
                    <dd>
                        <span class="px-2 py-1 text-xs rounded {{ $advertisement->user->user_type === 'student' ? 'bg-blue-100 text-blue-800' : 'bg-purple-100 text-purple-800' }}">
                            {{ $advertisement->user->user_type === 'student' ? '学生' : '企業' }}
                        </span>
                    </dd>
                </div>
                @if($advertisement->user->student_number)
                <div>
                    <dt class="text-sm text-gray-600">学籍番号</dt>
                    <dd>{{ $advertisement->user->student_number }}</dd>
                </div>
                @endif
                @if($advertisement->user->company_name)
                <div>
                    <dt class="text-sm text-gray-600">企業名</dt>
                    <dd>{{ $advertisement->user->company_name }}</dd>
                </div>
                @endif
                <div>
                    <dt class="text-sm text-gray-600">メールアドレス</dt>
                    <dd>{{ $advertisement->user->email }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-gray-600">料金受取場所</dt>
                    <dd>{{ $advertisement->user->payment_location }}</dd>
                </div>
            </dl>
            @else
            <div class="text-center py-6">
                <span class="px-3 py-2 text-sm rounded bg-gray-100 text-gray-800">管理者が作成した広告</span>
                <p class="text-sm text-gray-500 mt-2">ユーザー情報はありません</p>
            </div>
            @endif
        </div>
        
        <!-- 承認ステータス -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h3 class="text-lg font-semibold mb-4">承認ステータス</h3>
            <div class="mb-4">
                @if($advertisement->approval_status === 'pending')
                    <span class="px-3 py-1 text-sm rounded bg-orange-100 text-orange-800">承認待ち</span>
                @elseif($advertisement->approval_status === 'approved')
                    <span class="px-3 py-1 text-sm rounded bg-green-100 text-green-800">承認済み</span>
                    <p class="text-sm text-gray-600 mt-2">承認日時: {{ $advertisement->approved_at->format('Y/m/d H:i') }}</p>
                @else
                    <span class="px-3 py-1 text-sm rounded bg-red-100 text-red-800">却下</span>
                    @if($advertisement->rejection_reason)
                    <div class="mt-3 p-3 bg-red-50 rounded">
                        <p class="text-sm text-gray-700">却下理由:</p>
                        <p class="text-sm mt-1">{{ $advertisement->rejection_reason }}</p>
                    </div>
                    @endif
                @endif
            </div>
            
            @if($advertisement->approval_status === 'pending')
            <div class="space-y-2">
                <form method="POST" action="{{ route('admin.advertisements.approve', $advertisement) }}">
                    @csrf
                    <button type="submit" class="w-full bg-green-600 text-white py-2 rounded hover:bg-green-700">
                        承認する
                    </button>
                </form>
                
                <button onclick="showRejectModal()" class="w-full bg-red-600 text-white py-2 rounded hover:bg-red-700">
                    却下する
                </button>
            </div>
            @endif
        </div>
        
        <!-- 予約配信情報 -->
        @if($advertisement->is_scheduled)
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h3 class="text-lg font-semibold mb-4">予約配信情報</h3>
            <dl class="space-y-3 text-sm">
                <div>
                    <dt class="text-gray-600">配信開始日時</dt>
                    <dd class="font-medium">{{ \Carbon\Carbon::parse($advertisement->scheduled_start_at)->format('Y/m/d H:i') }}</dd>
                </div>
                @if($advertisement->content_type === 'upload' && $advertisement->file_type === 'video')
                <div>
                    <dt class="text-gray-600">目標再生回数</dt>
                    <dd class="font-medium">{{ number_format($advertisement->scheduled_play_count) }}回</dd>
                </div>
                <div>
                    <dt class="text-gray-600">現在の再生回数</dt>
                    <dd class="font-medium text-blue-600"><span data-actual-count>{{ number_format($advertisement->actual_play_count) }}</span>回</dd>
                </div>
                <div>
                    <dt class="text-gray-600">進捗状況</dt>
                    <dd>
                        @php
                            $progress = $advertisement->scheduled_play_count > 0 
                                ? ($advertisement->actual_play_count / $advertisement->scheduled_play_count) * 100 
                                : 0;
                        @endphp
                        <div class="w-full bg-gray-200 rounded-full h-2.5 mt-1">
                            <div data-progress-bar class="bg-blue-600 h-2.5 rounded-full" style="width: {{ min($progress, 100) }}%"></div>
                        </div>
                        <span data-progress-text class="text-xs text-gray-500 mt-1">{{ number_format($progress, 1) }}%</span>
                    </dd>
                </div>
                @else
                <div>
                    <dt class="text-gray-600">配信終了日時</dt>
                    <dd class="font-medium">{{ \Carbon\Carbon::parse($advertisement->scheduled_end_at)->format('Y/m/d H:i') }}</dd>
                </div>
                @endif
                <div>
                    <dt class="text-gray-600">対象サイネージ</dt>
                    <dd>
                        @php
                            $positions = \App\Models\Position::whereIn('id', $advertisement->scheduled_positions ?? [])->get();
                        @endphp
                        @if($positions->isEmpty())
                            <span class="text-gray-500">なし</span>
                        @else
                            @foreach($positions as $position)
                                <span class="inline-block px-2 py-1 text-xs rounded bg-gray-100 text-gray-800 mr-1 mb-1">{{ $position->name }}</span>
                            @endforeach
                        @endif
                    </dd>
                </div>
            </dl>
            
            <!-- 延長・中止ボタン -->
            <div class="mt-4 pt-4 border-t space-y-2">
                <button onclick="showExtendModal()" class="w-full bg-indigo-600 text-white py-2 rounded hover:bg-indigo-700 text-sm">
                    配信期間を延長
                </button>
                <button onclick="showCancelModal()" class="w-full bg-red-600 text-white py-2 rounded hover:bg-red-700 text-sm">
                    予約配信を中止
                </button>
            </div>
        </div>
        @endif
        
        <!-- 登録情報 -->
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-semibold mb-4">登録情報</h3>
            <dl class="space-y-2 text-sm">
                <div>
                    <dt class="text-gray-600">登録日時</dt>
                    <dd>{{ $advertisement->created_at->format('Y/m/d H:i') }}</dd>
                </div>
                <div>
                    <dt class="text-gray-600">更新日時</dt>
                    <dd>{{ $advertisement->updated_at->format('Y/m/d H:i') }}</dd>
                </div>
            </dl>
        </div>
    </div>
</div>

<!-- 却下モーダル -->
<div id="rejectModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
    <div class="bg-white rounded-lg p-6 max-w-md w-full">
        <h3 class="text-lg font-semibold mb-4">広告を却下</h3>
        <form method="POST" action="{{ route('admin.advertisements.reject', $advertisement) }}">
            @csrf
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">却下理由 *</label>
                <textarea name="rejection_reason" rows="4" class="w-full border border-gray-300 rounded px-3 py-2" required></textarea>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 bg-red-600 text-white py-2 rounded hover:bg-red-700">
                    却下する
                </button>
                <button type="button" onclick="hideRejectModal()" class="flex-1 bg-gray-300 text-gray-700 py-2 rounded hover:bg-gray-400">
                    キャンセル
                </button>
            </div>
        </form>
    </div>
</div>

<!-- 延長モーダル -->
@if($advertisement->is_scheduled)
<div id="extendModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
    <div class="bg-white rounded-lg p-6 max-w-md w-full">
        <h3 class="text-lg font-semibold mb-4">配信期間を延長</h3>
        <form method="POST" action="{{ route('admin.advertisements.extend-scheduled', $advertisement) }}">
            @csrf
            @if($advertisement->content_type === 'upload' && $advertisement->file_type === 'video')
                <!-- 動画の場合: 再生回数を追加 -->
                <input type="hidden" name="extend_type" value="play_count">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">追加する再生回数 *</label>
                    <input type="number" name="additional_play_count" min="1" max="1000" value="10" class="w-full border border-gray-300 rounded px-3 py-2" required>
                    <p class="text-xs text-gray-500 mt-1">現在: {{ $advertisement->actual_play_count }}/{{ $advertisement->scheduled_play_count }}回</p>
                </div>
            @else
                <!-- 画像・レイアウトの場合: 終了日時を延長 -->
                <input type="hidden" name="extend_type" value="end_date">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">新しい終了日時 *</label>
                    <input type="datetime-local" name="new_end_date" class="w-full border border-gray-300 rounded px-3 py-2" required>
                    <p class="text-xs text-gray-500 mt-1">現在の終了: {{ \Carbon\Carbon::parse($advertisement->scheduled_end_at)->format('Y/m/d H:i') }}</p>
                </div>
            @endif
            <div class="flex gap-2">
                <button type="submit" class="flex-1 bg-indigo-600 text-white py-2 rounded hover:bg-indigo-700">
                    延長する
                </button>
                <button type="button" onclick="hideExtendModal()" class="flex-1 bg-gray-300 text-gray-700 py-2 rounded hover:bg-gray-400">
                    キャンセル
                </button>
            </div>
        </form>
    </div>
</div>

<!-- 中止確認モーダル -->
<div id="cancelModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
    <div class="bg-white rounded-lg p-6 max-w-md w-full">
        <h3 class="text-lg font-semibold mb-4 text-red-600">予約配信を中止</h3>
        <div class="mb-4">
            <p class="text-gray-700 mb-2">この予約配信を中止しますか？</p>
            <div class="bg-yellow-50 border border-yellow-200 rounded p-3 text-sm text-yellow-800">
                <p class="font-medium mb-1">⚠️ 注意事項</p>
                <ul class="list-disc list-inside space-y-1 text-xs">
                    <li>すべてのサイネージで即座に配信が停止されます</li>
                    <li>配信履歴は保持されます</li>
                    @if($advertisement->content_type === 'upload' && $advertisement->file_type === 'video')
                    <li>現在の再生回数: {{ $advertisement->actual_play_count }}/{{ $advertisement->scheduled_play_count }}回</li>
                    @else
                    <li>予定終了日時: {{ \Carbon\Carbon::parse($advertisement->scheduled_end_at)->format('Y年m月d日 H:i') }}</li>
                    @endif
                </ul>
            </div>
        </div>
        <form method="POST" action="{{ route('admin.advertisements.cancel-scheduled', $advertisement) }}">
            @csrf
            <div class="flex gap-2">
                <button type="submit" class="flex-1 bg-red-600 text-white py-2 rounded hover:bg-red-700">
                    中止する
                </button>
                <button type="button" onclick="hideCancelModal()" class="flex-1 bg-gray-300 text-gray-700 py-2 rounded hover:bg-gray-400">
                    キャンセル
                </button>
            </div>
        </form>
    </div>
</div>
@endif

@push('scripts')
<script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
<script>
function showRejectModal() {
    document.getElementById('rejectModal').classList.remove('hidden');
}

function hideRejectModal() {
    document.getElementById('rejectModal').classList.add('hidden');
}

function showExtendModal() {
    document.getElementById('extendModal').classList.remove('hidden');
}

function hideExtendModal() {
    document.getElementById('extendModal').classList.add('hidden');
}

function showCancelModal() {
    document.getElementById('cancelModal').classList.remove('hidden');
}

function hideCancelModal() {
    document.getElementById('cancelModal').classList.add('hidden');
}

// Pusherでリアルタイム更新を受信（予約配信の再生回数）
@if($advertisement->is_scheduled && $advertisement->content_type === 'upload' && $advertisement->file_type === 'video')
try {
    const pusher = new Pusher('{{ config('broadcasting.connections.pusher.key') }}', {
        cluster: '{{ config('broadcasting.connections.pusher.options.cluster') }}',
        encrypted: true
    });
    
    const channel = pusher.subscribe('admin.advertisements');
    
    channel.bind('play-count.updated', function(data) {
        if (data.advertisement_id === {{ $advertisement->id }}) {
            console.log('再生回数更新:', data);
            
            // 再生回数を更新
            const actualCountEl = document.querySelector('[data-actual-count]');
            const progressBar = document.querySelector('[data-progress-bar]');
            const progressText = document.querySelector('[data-progress-text]');
            
            if (actualCountEl) {
                actualCountEl.textContent = data.actual_play_count.toLocaleString();
            }
            
            if (progressBar && progressText) {
                const progress = (data.actual_play_count / data.scheduled_play_count) * 100;
                progressBar.style.width = Math.min(progress, 100) + '%';
                progressText.textContent = progress.toFixed(1) + '%';
                
                // 完了時に色を変更
                if (progress >= 100) {
                    progressBar.classList.remove('bg-blue-600');
                    progressBar.classList.add('bg-green-600');
                }
            }
        }
    });
    
    console.log('Pusherリアルタイム更新を開始しました');
} catch (error) {
    console.error('Pusher初期化エラー:', error);
}
@endif
</script>
@endpush
@endsection


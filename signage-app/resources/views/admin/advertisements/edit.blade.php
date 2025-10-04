@extends('layouts.admin')

@section('content')
<div class="max-w-4xl mx-auto">
    <div class="mb-6 flex items-center justify-between">
        <h1 class="text-3xl font-bold text-gray-900">広告を編集</h1>
        <a href="{{ route('admin.advertisements.show', $advertisement) }}" class="text-gray-600 hover:text-gray-900">
            詳細に戻る
        </a>
    </div>

    @if ($errors->any())
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
            <ul class="list-disc list-inside">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.advertisements.update', $advertisement) }}" enctype="multipart/form-data" class="bg-white rounded-lg shadow p-6">
        @csrf
        @method('PUT')

        <!-- 広告名 -->
        <div class="mb-6">
            <label class="block text-sm font-medium text-gray-700 mb-2">広告名 <span class="text-red-500">*</span></label>
            <input type="text" name="name" value="{{ old('name', $advertisement->name) }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50" placeholder="例：学園祭案内ポスター">
            <p class="mt-1 text-sm text-gray-500">広告を識別するための名前を入力してください</p>
        </div>

        <!-- コンテンツタイプ選択 -->
        <div class="mb-6">
            <label class="block text-sm font-medium text-gray-700 mb-2">広告タイプ <span class="text-red-500">*</span></label>
            <div class="space-y-2">
                <label class="flex items-center">
                    <input type="radio" name="content_type" value="upload" class="border-gray-300 text-indigo-600 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50" onchange="toggleContentType()" {{ $advertisement->content_type === 'upload' ? 'checked' : '' }}>
                    <span class="ml-2">画像・動画をアップロード</span>
                </label>
                <label class="flex items-center">
                    <input type="radio" name="content_type" value="layout" class="border-gray-300 text-indigo-600 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50" onchange="toggleContentType()" {{ $advertisement->content_type === 'layout' ? 'checked' : '' }}>
                    <span class="ml-2">固定レイアウトを作成</span>
                </label>
            </div>
        </div>

        <!-- アップロードタイプ -->
        <div id="uploadSection" style="display: none;">
            <!-- 既存のfile_typeを保持するhidden input -->
            <input type="hidden" name="file_type" id="fileTypeHidden" value="{{ $advertisement->file_type }}">
            
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">ファイルタイプ <span class="text-red-500">*</span></label>
                <div class="space-y-2">
                    <label class="flex items-center">
                        <input type="radio" name="file_type_radio" value="image" class="border-gray-300 text-indigo-600 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50" onchange="updateFileType(this.value)" {{ $advertisement->file_type === 'image' ? 'checked' : '' }}>
                        <span class="ml-2">画像</span>
                    </label>
                    <label class="flex items-center">
                        <input type="radio" name="file_type_radio" value="video" class="border-gray-300 text-indigo-600 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50" onchange="updateFileType(this.value)" {{ $advertisement->file_type === 'video' ? 'checked' : '' }}>
                        <span class="ml-2">動画</span>
                    </label>
                </div>
            </div>

            @if($advertisement->file_path)
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">現在のファイル</label>
                @if($advertisement->file_type === 'image')
                    <img src="{{ route('admin.file', $advertisement->file_path) }}" alt="現在の画像" class="max-w-xs h-auto rounded border">
                @else
                    <video controls class="max-w-xs h-auto rounded border">
                        <source src="{{ route('admin.file', $advertisement->file_path) }}" type="video/mp4">
                    </video>
                @endif
            </div>
            @endif

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">新しいファイルを選択（変更する場合）</label>
                <input type="file" name="file" accept="image/*,video/*" class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                <p class="mt-1 text-sm text-gray-500">画像: JPG, PNG, GIF / 動画: MP4, MOV（最大50MB）</p>
            </div>
        </div>

        <!-- レイアウトタイプ -->
        <div id="layoutSection" style="display: none;">
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">レイアウトタイプ <span class="text-red-500">*</span></label>
                <select name="layout_type" id="layoutType" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50">
                    <option value="">選択してください</option>
                    <option value="type1" {{ old('layout_type', $advertisement->layout_type) === 'type1' ? 'selected' : '' }}>タイプ1（左:画像、右:テキスト）</option>
                    <option value="type2" {{ old('layout_type', $advertisement->layout_type) === 'type2' ? 'selected' : '' }}>タイプ2（中央:画像、下:テキスト）</option>
                    <option value="type3" {{ old('layout_type', $advertisement->layout_type) === 'type3' ? 'selected' : '' }}>タイプ3（全画面:画像 + 半透明テキスト）</option>
                    <option value="type_news" {{ old('layout_type', $advertisement->layout_type) === 'type_news' ? 'selected' : '' }}>ニュースレイアウト（管理者専用・左:画像、右:タイトルと長文）</option>
                    <option value="type_video" {{ old('layout_type', $advertisement->layout_type) === 'type_video' ? 'selected' : '' }}>動画レイアウト（管理者専用・左:動画、右:タイトルとコメント）</option>
                    <option value="type_alert" {{ old('layout_type', $advertisement->layout_type) === 'type_alert' ? 'selected' : '' }}>警告レイアウト（管理者専用・画像不要）</option>
                </select>
            </div>
            
            <div id="layoutImageSection">
                @if($advertisement->layout_image)
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">現在の画像</label>
                    <img src="{{ route('admin.file', $advertisement->layout_image) }}" alt="現在のレイアウト画像" class="max-w-xs h-auto rounded border">
                </div>
                @endif

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">新しい画像を選択（変更する場合）</label>
                    <input type="file" name="layout_image" accept="image/*" class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                    <p class="mt-1 text-sm text-gray-500">JPG, PNG, GIF（最大10MB）</p>
                </div>
            </div>
            
            <div id="layoutVideoSection" style="display: none;">
                @if($advertisement->layout_video)
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">現在の動画</label>
                    <video controls class="max-w-xs h-auto rounded border">
                        <source src="{{ route('admin.file', $advertisement->layout_video) }}" type="video/mp4">
                    </video>
                </div>
                @endif

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">新しい動画を選択（変更する場合）</label>
                    <input type="file" name="layout_video" accept="video/*" class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                    <p class="mt-1 text-sm text-gray-500">MP4, MOV（最大50MB）</p>
                </div>
            </div>

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">場所名 <span class="text-red-500">*</span></label>
                <input type="text" name="layout_location" value="{{ old('layout_location', $advertisement->layout_location) }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50">
            </div>

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">コメント <span class="text-red-500">*</span></label>
                <textarea name="layout_comment" rows="4" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50">{{ old('layout_comment', $advertisement->layout_comment) }}</textarea>
            </div>
            
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">QRコード用データ（任意）</label>
                <input type="text" name="layout_qr_data" value="{{ old('layout_qr_data', $advertisement->layout_qr_data) }}" placeholder="URLやテキストを入力するとQRコードが生成されます" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50">
                <p class="mt-1 text-sm text-gray-500">例: https://example.com</p>
            </div>
            
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">テキスト配置 <span class="text-red-500">*</span></label>
                <div class="space-y-2">
                    <label class="flex items-center">
                        <input type="radio" name="text_align" value="left" class="border-gray-300 text-indigo-600" {{ old('text_align', $advertisement->text_align ?? 'left') === 'left' ? 'checked' : '' }}>
                        <span class="ml-2">左寄せ</span>
                    </label>
                    <label class="flex items-center">
                        <input type="radio" name="text_align" value="center" class="border-gray-300 text-indigo-600" {{ old('text_align', $advertisement->text_align) === 'center' ? 'checked' : '' }}>
                        <span class="ml-2">中央寄せ</span>
                    </label>
                </div>
            </div>
        </div>
        
        <!-- カスタム表示時間 -->
        <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700 mb-2">表示時間（秒）</label>
            <input type="number" name="custom_display_duration" value="{{ old('custom_display_duration', $advertisement->custom_display_duration) }}" min="1" max="300" placeholder="未指定の場合はポジションのデフォルト時間" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50">
            <p class="mt-1 text-sm text-gray-500">未入力の場合、ポジションに設定されている表示時間が使用されます。</p>
        </div>

        <!-- 予約一斉配信 -->
        <div class="mb-6 border-t pt-6 mt-6">
            <h3 class="text-lg font-semibold mb-4">予約一斉配信設定</h3>
            
            <div class="mb-4">
                <label class="flex items-center">
                    <input type="checkbox" name="is_scheduled" value="1" id="isScheduled" class="rounded border-gray-300 text-indigo-600" {{ old('is_scheduled', $advertisement->is_scheduled) ? 'checked' : '' }} onchange="toggleScheduledSettings()">
                    <span class="ml-2 text-sm font-medium text-gray-700">予約一斉配信を有効にする</span>
                </label>
            </div>

            <div id="scheduledSettings" style="display: {{ old('is_scheduled', $advertisement->is_scheduled) ? 'block' : 'none' }};">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">開始日時 <span class="text-red-500">*</span></label>
                    <input type="datetime-local" name="scheduled_start_at" value="{{ old('scheduled_start_at', $advertisement->scheduled_start_at ? $advertisement->scheduled_start_at->format('Y-m-d\TH:i') : '') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50">
                </div>

                <div class="mb-4" id="scheduledEndField">
                    <label class="block text-sm font-medium text-gray-700 mb-2">終了日時 <span class="text-red-500">*</span></label>
                    <input type="datetime-local" name="scheduled_end_at" value="{{ old('scheduled_end_at', $advertisement->scheduled_end_at ? $advertisement->scheduled_end_at->format('Y-m-d\TH:i') : '') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50">
                    <p class="mt-1 text-sm text-gray-500">画像・レイアウト広告の場合のみ使用されます。</p>
                </div>

                <div class="mb-4" id="scheduledPlayCountField" style="display: none;">
                    <label class="block text-sm font-medium text-gray-700 mb-2">再生回数 <span class="text-red-500">*</span></label>
                    <input type="number" name="scheduled_play_count" value="{{ old('scheduled_play_count', $advertisement->scheduled_play_count) }}" min="1" max="1000" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50">
                    <p class="mt-1 text-sm text-gray-500">動画広告の場合のみ使用されます。</p>
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">対象サイネージ</label>
                    <p class="text-sm text-gray-500 mb-2">配信先のポジションを選択してください（複数選択可）</p>
                    <div class="space-y-2 max-h-48 overflow-y-auto border border-gray-300 rounded p-3">
                        @foreach($positions as $position)
                        <label class="flex items-center">
                            <input type="checkbox" name="scheduled_positions[]" value="{{ $position->id }}" class="rounded border-gray-300 text-indigo-600" {{ (is_array(old('scheduled_positions', $advertisement->scheduled_positions)) && in_array($position->id, old('scheduled_positions', $advertisement->scheduled_positions))) ? 'checked' : '' }}>
                            <span class="ml-2">{{ $position->name }}</span>
                        </label>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="flex gap-3 mt-6">
            <button type="submit" class="bg-indigo-600 text-white px-6 py-2 rounded hover:bg-indigo-700">
                更新
            </button>
            <a href="{{ route('admin.advertisements.show', $advertisement) }}" class="bg-gray-300 text-gray-700 px-6 py-2 rounded hover:bg-gray-400">
                キャンセル
            </a>
        </div>
    </form>
</div>

<script>
// file_type の hidden input を更新する関数
function updateFileType(value) {
    document.getElementById('fileTypeHidden').value = value;
    if (document.getElementById('isScheduled').checked) {
        updateScheduledFields();
    }
}

function toggleContentType() {
    const contentType = document.querySelector('input[name="content_type"]:checked')?.value;
    const uploadSection = document.getElementById('uploadSection');
    const layoutSection = document.getElementById('layoutSection');
    
    if (contentType === 'upload') {
        uploadSection.style.display = 'block';
        layoutSection.style.display = 'none';
    } else if (contentType === 'layout') {
        uploadSection.style.display = 'none';
        layoutSection.style.display = 'block';
    } else {
        uploadSection.style.display = 'none';
        layoutSection.style.display = 'none';
    }
}

// レイアウトタイプ変更時の処理
function toggleLayoutImage() {
    const layoutType = document.getElementById('layoutType').value;
    const layoutImageSection = document.getElementById('layoutImageSection');
    const layoutVideoSection = document.getElementById('layoutVideoSection');
    
    if (layoutType === 'type_alert') {
        layoutImageSection.style.display = 'none';
        layoutVideoSection.style.display = 'none';
    } else if (layoutType === 'type_video') {
        layoutImageSection.style.display = 'none';
        layoutVideoSection.style.display = 'block';
    } else {
        layoutImageSection.style.display = 'block';
        layoutVideoSection.style.display = 'none';
    }
}

// 予約配信設定の表示/非表示
function toggleScheduledSettings() {
    const isScheduled = document.getElementById('isScheduled').checked;
    const scheduledSettings = document.getElementById('scheduledSettings');
    
    if (isScheduled) {
        scheduledSettings.style.display = 'block';
        updateScheduledFields();
    } else {
        scheduledSettings.style.display = 'none';
    }
}

// コンテンツタイプに応じて予約配信のフィールドを切り替え
function updateScheduledFields() {
    const fileType = document.getElementById('fileTypeHidden')?.value;
    const contentType = document.querySelector('input[name="content_type"]:checked')?.value;
    const scheduledEndField = document.getElementById('scheduledEndField');
    const scheduledPlayCountField = document.getElementById('scheduledPlayCountField');
    
    // 動画の場合は再生回数、それ以外は終了日時
    if (contentType === 'upload' && fileType === 'video') {
        scheduledEndField.style.display = 'none';
        scheduledPlayCountField.style.display = 'block';
    } else {
        scheduledEndField.style.display = 'block';
        scheduledPlayCountField.style.display = 'none';
    }
}

// ページ読み込み時に実行
document.addEventListener('DOMContentLoaded', function() {
    toggleContentType();
    
    // レイアウトタイプ変更時のイベントリスナーを追加
    const layoutTypeSelect = document.getElementById('layoutType');
    if (layoutTypeSelect) {
        layoutTypeSelect.addEventListener('change', toggleLayoutImage);
        toggleLayoutImage(); // 初期表示時にも実行
    }
    
    // 予約配信の初期表示
    toggleScheduledSettings();
    
    // コンテンツタイプ変更時に予約配信フィールドも更新
    const contentTypeRadios = document.querySelectorAll('input[name="content_type"]');
    contentTypeRadios.forEach(radio => {
        radio.addEventListener('change', function() {
            toggleContentType();
            if (document.getElementById('isScheduled').checked) {
                updateScheduledFields();
            }
        });
    });
    
    const fileTypeRadios = document.querySelectorAll('input[name="file_type_radio"]');
    fileTypeRadios.forEach(radio => {
        radio.addEventListener('change', function() {
            updateFileType(this.value);
        });
    });
});
</script>
@endsection


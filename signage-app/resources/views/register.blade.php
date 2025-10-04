@extends('layouts.app')

@section('title', 'ユーザー登録')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8" id="app">
    <div class="bg-white shadow-md rounded-lg p-8">
        <h1 class="text-3xl font-bold mb-6 text-center">広告掲載申し込み</h1>
        
        <form method="POST" action="{{ route('register.submit') }}" enctype="multipart/form-data">
            @csrf
            
            <!-- ユーザータイプ選択 -->
            <div class="mb-6">
                <label class="block text-sm font-medium text-gray-700 mb-2">申し込み区分 *</label>
                <div class="flex gap-4">
                    <label class="flex items-center">
                        <input type="radio" name="user_type" value="student" class="mr-2" required v-model="userType">
                        <span>学生</span>
                    </label>
                    <label class="flex items-center">
                        <input type="radio" name="user_type" value="company" class="mr-2" required v-model="userType">
                        <span>企業</span>
                    </label>
                </div>
                @error('user_type')
                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- 基本情報 -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">お名前 *</label>
                    <input type="text" name="name" value="{{ old('name') }}" class="w-full border border-gray-300 rounded px-3 py-2" required>
                    @error('name')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">フリガナ *</label>
                    <input type="text" name="furigana" value="{{ old('furigana') }}" class="w-full border border-gray-300 rounded px-3 py-2" required>
                    @error('furigana')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- 学生専用フィールド -->
            <div v-show="userType === 'student'">
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">学籍番号 *</label>
                    <input type="text" name="student_number" value="{{ old('student_number') }}" class="w-full border border-gray-300 rounded px-3 py-2">
                    @error('student_number')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- 企業専用フィールド -->
            <div v-show="userType === 'company'">
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">企業名 *</label>
                    <input type="text" name="company_name" value="{{ old('company_name') }}" class="w-full border border-gray-300 rounded px-3 py-2">
                    @error('company_name')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="mb-6">
                <label class="block text-sm font-medium text-gray-700 mb-2">メールアドレス *</label>
                <input type="email" name="email" value="{{ old('email') }}" class="w-full border border-gray-300 rounded px-3 py-2" required>
                @error('email')
                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="mb-6">
                <label class="block text-sm font-medium text-gray-700 mb-2">料金受取場所 *</label>
                <input type="text" name="payment_location" value="{{ old('payment_location') }}" class="w-full border border-gray-300 rounded px-3 py-2" required placeholder="例: 本部テント">
                @error('payment_location')
                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- 掲載場所選択 -->
            <div class="mb-6">
                <label class="block text-sm font-medium text-gray-700 mb-2">掲載場所 *（複数選択可）</label>
                @if($positions->isEmpty())
                    <p class="text-gray-500 text-sm">現在選択可能な掲載場所がありません。</p>
                @else
                    <div class="border border-gray-300 rounded px-3 py-2 max-h-48 overflow-y-auto">
                        @foreach($positions as $position)
                            <label class="flex items-center py-2 hover:bg-gray-50 cursor-pointer">
                                <input type="checkbox" name="positions[]" value="{{ $position->id }}" class="mr-3" {{ in_array($position->id, old('positions', [])) ? 'checked' : '' }}>
                                <div class="flex-1">
                                    <span class="font-medium">{{ $position->name }}</span>
                                    <p class="text-xs text-gray-500">表示時間: {{ $position->display_duration }}秒</p>
                                </div>
                            </label>
                        @endforeach
                    </div>
                    <p class="text-sm text-gray-500 mt-1">広告を表示したい場所を選択してください（複数選択可能）</p>
                @endif
                @error('positions')
                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <hr class="my-8">

            <!-- 広告名 -->
            <div class="mb-6">
                <label class="block text-sm font-medium text-gray-700 mb-2">広告名 *</label>
                <input type="text" name="ad_name" value="{{ old('ad_name') }}" required class="w-full border border-gray-300 rounded px-3 py-2" placeholder="例：学園祭案内ポスター">
                <p class="text-sm text-gray-500 mt-1">広告を識別するための名前を入力してください</p>
                @error('ad_name')
                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- 広告タイプ選択 -->
            <div class="mb-6">
                <label class="block text-sm font-medium text-gray-700 mb-2">広告タイプ *</label>
                <div class="flex gap-4">
                    <label class="flex items-center">
                        <input type="radio" name="content_type" value="upload" class="mr-2" required v-model="contentType">
                        <span>ファイルアップロード</span>
                    </label>
                    <label class="flex items-center">
                        <input type="radio" name="content_type" value="layout" class="mr-2" required v-model="contentType">
                        <span>固定レイアウト</span>
                    </label>
                </div>
                @error('content_type')
                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- アップロードタイプ -->
            <div v-show="contentType === 'upload'">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">ファイルタイプ *</label>
                    <select name="file_type" class="w-full border border-gray-300 rounded px-3 py-2">
                        <option value="">選択してください</option>
                        <option value="image">画像</option>
                        <option value="video">動画</option>
                    </select>
                    @error('file_type')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">ファイル（最大50MB） *</label>
                    <input type="file" name="file" accept="image/*,video/*" class="w-full border border-gray-300 rounded px-3 py-2">
                    <p class="text-sm text-gray-500 mt-1">対応形式: JPG, PNG, GIF, MP4, MOV</p>
                    @error('file')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- レイアウトタイプ -->
            <div v-show="contentType === 'layout'">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">画像（最大10MB） *</label>
                    <input type="file" name="layout_image" accept="image/*" class="w-full border border-gray-300 rounded px-3 py-2">
                    @error('layout_image')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">場所名 *</label>
                    <input type="text" name="layout_location" value="{{ old('layout_location') }}" class="w-full border border-gray-300 rounded px-3 py-2">
                    @error('layout_location')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">コメント *</label>
                    <textarea name="layout_comment" rows="3" class="w-full border border-gray-300 rounded px-3 py-2">{{ old('layout_comment') }}</textarea>
                    @error('layout_comment')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">レイアウトタイプ *</label>
                    <select name="layout_type" class="w-full border border-gray-300 rounded px-3 py-2">
                        <option value="">選択してください</option>
                        <option value="type1" {{ old('layout_type') === 'type1' ? 'selected' : '' }}>タイプ1（左:画像、右:テキスト）</option>
                        <option value="type2" {{ old('layout_type') === 'type2' ? 'selected' : '' }}>タイプ2（中央:画像、下:テキスト）</option>
                        <option value="type3" {{ old('layout_type') === 'type3' ? 'selected' : '' }}>タイプ3（全画面:画像 + 半透明テキスト）</option>
                    </select>
                    @error('layout_type')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">QRコード用データ（任意）</label>
                    <input type="text" name="layout_qr_data" value="{{ old('layout_qr_data') }}" placeholder="URLやテキストを入力するとQRコードが生成されます" class="w-full border border-gray-300 rounded px-3 py-2">
                    <p class="text-sm text-gray-500 mt-1">例: https://example.com</p>
                    @error('layout_qr_data')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">テキスト配置 *</label>
                    <div class="space-y-2">
                        <label class="flex items-center">
                            <input type="radio" name="text_align" value="left" class="border-gray-300 text-indigo-600" {{ old('text_align', 'left') === 'left' ? 'checked' : '' }}>
                            <span class="ml-2">左寄せ</span>
                        </label>
                        <label class="flex items-center">
                            <input type="radio" name="text_align" value="center" class="border-gray-300 text-indigo-600" {{ old('text_align') === 'center' ? 'checked' : '' }}>
                            <span class="ml-2">中央寄せ</span>
                        </label>
                    </div>
                    @error('text_align')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="mt-8">
                <button type="submit" class="w-full bg-indigo-600 text-white py-3 rounded-lg hover:bg-indigo-700 font-semibold">
                    申し込む
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script src="https://unpkg.com/vue@3/dist/vue.global.js"></script>
<script>
const { createApp, ref } = Vue;

createApp({
    setup() {
        const userType = ref('{{ old("user_type") }}');
        const contentType = ref('{{ old("content_type") }}');
        
        return {
            userType,
            contentType
        };
    }
}).mount('#app');
</script>
@endpush
@endsection


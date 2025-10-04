@extends('layouts.admin')

@section('title', 'ポジション編集')
@section('page-title', 'ポジション編集')

@section('content')
<div class="max-w-2xl">
    <div class="bg-white rounded-lg shadow p-6">
        <form method="POST" action="{{ route('admin.positions.update', $position) }}">
            @csrf
            @method('PUT')
            
            <div class="mb-6">
                <label class="block text-sm font-medium text-gray-700 mb-2">ポジション名 *</label>
                <input type="text" name="name" value="{{ old('name', $position->name) }}" class="w-full border border-gray-300 rounded px-3 py-2" required>
                @error('name')
                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>
            
            <div class="mb-6">
                <label class="block text-sm font-medium text-gray-700 mb-2">URL Token *</label>
                <input type="text" name="url_token" value="{{ old('url_token', $position->url_token) }}" class="w-full border border-gray-300 rounded px-3 py-2" required>
                @error('url_token')
                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>
            
            <div class="mb-6">
                <label class="block text-sm font-medium text-gray-700 mb-2">ステータス *</label>
                <select name="status" class="w-full border border-gray-300 rounded px-3 py-2" required>
                    <option value="active" {{ old('status', $position->status) === 'active' ? 'selected' : '' }}>アクティブ</option>
                    <option value="inactive" {{ old('status', $position->status) === 'inactive' ? 'selected' : '' }}>非アクティブ</option>
                </select>
                @error('status')
                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>
            
            <div class="mb-6">
                <label class="flex items-center">
                    <input type="checkbox" name="is_user_selectable" value="1" {{ old('is_user_selectable', $position->is_user_selectable) ? 'checked' : '' }} class="mr-2">
                    <span class="text-sm font-medium text-gray-700">ユーザーが掲載場所として選択可能にする</span>
                </label>
                <p class="text-sm text-gray-500 mt-1">チェックすると、ユーザー登録時にこのポジションを選択できるようになります</p>
                @error('is_user_selectable')
                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>
            
            <div class="mb-6">
                <label class="block text-sm font-medium text-gray-700 mb-2">表示時間（秒） *</label>
                <input type="number" name="display_duration" value="{{ old('display_duration', $position->display_duration) }}" min="1" max="60" class="w-full border border-gray-300 rounded px-3 py-2" required>
                @error('display_duration')
                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>
            
            <div class="flex gap-3">
                <button type="submit" class="bg-indigo-600 text-white px-6 py-2 rounded hover:bg-indigo-700">
                    更新する
                </button>
                <a href="{{ route('admin.positions.show', $position) }}" class="bg-gray-300 text-gray-700 px-6 py-2 rounded hover:bg-gray-400">
                    キャンセル
                </a>
            </div>
        </form>
        
        <hr class="my-6">
        
        <form method="POST" action="{{ route('admin.positions.destroy', $position) }}" onsubmit="return confirm('本当に削除しますか？');">
            @csrf
            @method('DELETE')
            <button type="submit" class="bg-red-600 text-white px-6 py-2 rounded hover:bg-red-700">
                ポジションを削除
            </button>
        </form>
    </div>
</div>
@endsection


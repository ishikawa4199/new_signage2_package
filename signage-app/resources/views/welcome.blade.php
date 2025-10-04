@extends('layouts.app')

@section('title', 'トップページ')

@section('nav-right')
    <a href="{{ route('register') }}" class="bg-indigo-600 text-white px-4 py-2 rounded hover:bg-indigo-700">
        広告掲載申し込み
    </a>
    <a href="{{ route('admin.login') }}" class="ml-2 bg-gray-600 text-white px-4 py-2 rounded hover:bg-gray-700">
        管理者ログイン
    </a>
@endsection

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="text-center py-16">
        <h1 class="text-5xl font-bold text-gray-900 mb-6">
            学園祭デジタルサイネージ
        </h1>
        <p class="text-xl text-gray-600 mb-8">
            あなたの広告を学園祭で表示しませんか？
        </p>
        <a href="{{ route('register') }}" class="inline-block bg-indigo-600 text-white px-8 py-4 rounded-lg text-lg font-semibold hover:bg-indigo-700">
            今すぐ申し込む
        </a>
    </div>
</div>
@endsection

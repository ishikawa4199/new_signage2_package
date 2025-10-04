@extends('layouts.app')

@section('title', '登録完了')

@section('content')
<div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="bg-white shadow-md rounded-lg p-8 text-center">
        <div class="text-green-500 text-6xl mb-4">✓</div>
        <h1 class="text-3xl font-bold mb-4">登録が完了しました</h1>
        <p class="text-gray-600 mb-8">
            広告掲載の申し込みありがとうございます。<br>
            管理者による承認後、サイネージに表示されます。<br>
            承認までしばらくお待ちください。
        </p>
        <a href="/" class="inline-block bg-indigo-600 text-white px-6 py-3 rounded-lg hover:bg-indigo-700">
            トップページに戻る
        </a>
    </div>
</div>
@endsection


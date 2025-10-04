<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\SignageController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\AdvertisementController;
use App\Http\Controllers\Admin\PositionController;

// ユーザー側
Route::get('/', function () {
    return view('welcome');
});

// ユーザー登録
Route::get('/register', [UserController::class, 'showRegisterForm'])->name('register');
Route::post('/register', [UserController::class, 'register'])->name('register.submit');
Route::get('/register/success', [UserController::class, 'registerSuccess'])->name('register.success');

// サイネージ表示
Route::get('/signage/server-time', [SignageController::class, 'getServerTime'])->name('signage.server-time');
Route::get('/signage/{urlToken}/file/{filePath}', [SignageController::class, 'serveFile'])->name('signage.file')->where('filePath', '.*');
Route::get('/signage/{urlToken}/data', [SignageController::class, 'getAdvertisements'])->name('signage.data');
Route::post('/signage/{urlToken}/heartbeat', [SignageController::class, 'heartbeat'])->name('signage.heartbeat');
Route::get('/signage/{urlToken}', [SignageController::class, 'show'])->name('signage.show');
Route::post('/signage/advertisement/{advertisementId}/play-count', [SignageController::class, 'incrementPlayCount'])->name('signage.increment-play-count');

// コメント投稿
Route::post('/comments', [CommentController::class, 'store'])->name('comments.store');

// 管理者側
Route::prefix('admin')->name('admin.')->group(function () {
    // 認証
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // 認証が必要なルート
    Route::middleware(['auth:admin'])->group(function () {
        // ダッシュボード
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // 管理者用ファイル配信
        Route::get('/file/{filePath}', [AdvertisementController::class, 'serveFile'])->name('file')->where('filePath', '.*');

        // 広告管理
        Route::get('/advertisements', [AdvertisementController::class, 'index'])->name('advertisements.index');
        Route::get('/advertisements/create', [AdvertisementController::class, 'create'])->name('advertisements.create');
        Route::post('/advertisements', [AdvertisementController::class, 'store'])->name('advertisements.store');
        Route::get('/advertisements/{advertisement}', [AdvertisementController::class, 'show'])->name('advertisements.show');
        Route::get('/advertisements/{advertisement}/edit', [AdvertisementController::class, 'edit'])->name('advertisements.edit');
        Route::put('/advertisements/{advertisement}', [AdvertisementController::class, 'update'])->name('advertisements.update');
        Route::post('/advertisements/{advertisement}/approve', [AdvertisementController::class, 'approve'])->name('advertisements.approve');
        Route::post('/advertisements/{advertisement}/reject', [AdvertisementController::class, 'reject'])->name('advertisements.reject');
        Route::post('/advertisements/{advertisement}/extend-scheduled', [AdvertisementController::class, 'extendScheduled'])->name('advertisements.extend-scheduled');
        Route::post('/advertisements/{advertisement}/cancel-scheduled', [AdvertisementController::class, 'cancelScheduled'])->name('advertisements.cancel-scheduled');

        // ポジション管理（full権限のみ）
        Route::middleware(['admin.full'])->group(function () {
            Route::resource('positions', PositionController::class);
            Route::post('/positions/{position}/assign-advertisement', [PositionController::class, 'assignAdvertisement'])->name('positions.assign');
            Route::post('/positions/{position}/toggle-advertisement/{advertisement}', [PositionController::class, 'toggleAdvertisement'])->name('positions.toggle');
            Route::delete('/positions/{position}/detach-advertisement/{advertisement}', [PositionController::class, 'detachAdvertisement'])->name('positions.detach');
        });
    });
});

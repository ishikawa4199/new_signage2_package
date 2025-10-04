<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('advertisements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade'); // ユーザーID
            $table->enum('content_type', ['upload', 'layout']); // upload: アップロード, layout: 固定レイアウト
            $table->enum('file_type', ['image', 'video'])->nullable(); // 画像 or 動画
            $table->string('file_path')->nullable(); // ファイルパス
            $table->string('layout_image')->nullable(); // レイアウト用画像
            $table->string('layout_location')->nullable(); // レイアウト用場所名
            $table->text('layout_comment')->nullable(); // レイアウト用コメント
            $table->enum('approval_status', ['pending', 'approved', 'rejected'])->default('pending'); // 承認ステータス
            $table->text('rejection_reason')->nullable(); // 却下理由
            $table->timestamp('approved_at')->nullable(); // 承認日時
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('advertisements');
    }
};

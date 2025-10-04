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
        Schema::table('advertisements', function (Blueprint $table) {
            $table->boolean('is_scheduled')->default(false)->after('custom_display_duration')->comment('予約配信フラグ');
            $table->dateTime('scheduled_start_at')->nullable()->after('is_scheduled')->comment('予約配信開始日時');
            $table->dateTime('scheduled_end_at')->nullable()->after('scheduled_start_at')->comment('予約配信終了日時（画像・レイアウト用）');
            $table->integer('scheduled_play_count')->nullable()->after('scheduled_end_at')->comment('予約再生回数（動画用）');
            $table->integer('actual_play_count')->default(0)->after('scheduled_play_count')->comment('実際の再生回数');
            $table->json('scheduled_positions')->nullable()->after('actual_play_count')->comment('対象サイネージ（ポジションID配列）');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('advertisements', function (Blueprint $table) {
            $table->dropColumn([
                'is_scheduled',
                'scheduled_start_at',
                'scheduled_end_at',
                'scheduled_play_count',
                'actual_play_count',
                'scheduled_positions',
            ]);
        });
    }
};

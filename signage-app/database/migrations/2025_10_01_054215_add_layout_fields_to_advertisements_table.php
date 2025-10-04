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
            $table->string('layout_type')->nullable()->after('layout_comment'); // レイアウトタイプ
            $table->text('layout_qr_data')->nullable()->after('layout_type'); // QRコード用データ
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('advertisements', function (Blueprint $table) {
            $table->dropColumn(['layout_type', 'layout_qr_data']);
        });
    }
};

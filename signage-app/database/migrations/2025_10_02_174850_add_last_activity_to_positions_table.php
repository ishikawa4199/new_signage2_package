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
        Schema::table('positions', function (Blueprint $table) {
            $table->timestamp('last_activity_at')->nullable()->after('display_duration')->comment('最終アクティビティ時刻');
            $table->integer('heartbeat_interval')->default(60)->after('last_activity_at')->comment('ハートビート間隔（秒）');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('positions', function (Blueprint $table) {
            $table->dropColumn(['last_activity_at', 'heartbeat_interval']);
        });
    }
};

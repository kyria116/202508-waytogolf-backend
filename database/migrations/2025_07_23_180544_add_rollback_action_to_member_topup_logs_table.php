<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {


        // 修改 member_topup_logs 欄位 action，新增 rollback 動作
        // 這個欄位用來記錄儲值的動作類型，例如 topup、deduct 或 rollback
        // 這樣可以在儲值記錄中清楚地區分不同的操作

        DB::statement("ALTER TABLE member_topup_logs MODIFY COLUMN `action` enum('topup','deduct','rollback') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL COMMENT '動作';");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("ALTER TABLE member_topup_logs MODIFY COLUMN `action` enum('topup','deduct') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL COMMENT '動作';");
    }
};

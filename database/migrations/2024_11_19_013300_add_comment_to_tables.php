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
        DB::statement("ALTER TABLE member_top_up_logs comment '會員儲值紀錄'");
        DB::statement("ALTER TABLE membership_plans  comment '會員方案'");
        DB::statement("ALTER TABLE fairway_types  comment '球道分類'");
        DB::statement("ALTER TABLE fairways  comment '球道'");
        DB::statement("ALTER TABLE order_payment_logs comment '訂單帳款紀錄'");
        DB::statement("ALTER TABLE payment_config comment '金流設定'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tables', function (Blueprint $table) {
            //
        });
    }
};

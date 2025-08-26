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

        DB::statement("ALTER TABLE reservations ADD paidtopup int(11) DEFAULT 0 NULL COMMENT '使用的儲值';");
        DB::statement("ALTER TABLE reservations CHANGE paidtopup paidtopup int(11) DEFAULT 0 NULL COMMENT '使用的儲值' AFTER coupondiscountamount;");
        DB::statement("ALTER TABLE reservations MODIFY COLUMN totalamount int(11) DEFAULT 0 NOT NULL COMMENT '應付總額 = 球道總額 - 優惠券折扣金額 - 會員儲值折扣金額 - 使用的儲值';");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropColumn('paidtopup');
        });
    }
};

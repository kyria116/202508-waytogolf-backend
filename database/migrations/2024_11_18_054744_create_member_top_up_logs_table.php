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
        Schema::create('member_top_up_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->onUpdate('cascade')->onDelete('restrict'); // 關聯到會員
            $table->decimal('amount', 10, 2); // 儲值金額
            $table->enum('paymentmethod', ['cash', 'credit_card', 'bank_transfer'])->nullable()->comment('付款方式')->default('cash'); // 付款方式
            $table->string('receiptnumber')->nullable()->comment('發票號碼'); // 發票號碼
            $table->date('receiptdate')->nullable()->comment('發票日期'); // 發票日期
            $table->string('receiptcompanyname')->nullable()->comment('發票公司抬頭'); // 發票公司抬頭
            $table->string('receipttaxid')->nullable()->comment('發票統一編號'); // 發票統一編號
            $table->string('receiptaddress')->nullable()->comment('發票地址'); // 發票地址
            $table->string('receiptmembercarrier')->nullable()->comment('會員載具'); // 會員載具
            $table->string('receiptmobilecarrier')->nullable()->comment('手機載具'); // 手機載具

            $table->date('startdate')->nullable()->comment('啟用日'); // 啟用日
            $table->date('enddate')->nullable()->comment('截止日'); // 截止日
            $table->foreignId('createduser_id')->constrained('users')->onUpdate('cascade')->comment("新增人");
            $table->timestamps();
        });

        //@todo 改成 member_id
        // DB::statement("ALTER TABLE member_top_up_logs ADD memberuser_id bigint(20) unsigned NOT NULL COMMENT '會員使用者 ID';");
        // DB::statement("ALTER TABLE member_top_up_logs CHANGE memberuser_id memberuser_id bigint(20) unsigned NOT NULL COMMENT '會員使用者 ID' AFTER store_id;");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('member_top_up_logs');
    }
};

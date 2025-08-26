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
        Schema::create('membership_plans', function (Blueprint $table) {
            $table->id(); // 主鍵
            $table->string('name')->unique(); // 方案名稱，例如：商務會員
            $table->decimal('price', 10, 2); // 方案價格，例如：6000
            $table->decimal('topupdiscount', 5, 2)->default(1.00); // 儲值折扣，例如：0.9 表示 9 折
            $table->text('description')->nullable(); // 方案說明，例如：適合商務人士的高額會員方案
            $table->timestamps(); // 追蹤新增與更新時間
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Schema::dropIfExists('membership_plans');
    }
};

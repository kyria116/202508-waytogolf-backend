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
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique()->comment(""); // 優惠代碼
            // $table->foreignId('course_type_id')->nullable()->constrained()->onDelete('set null'); // 關聯球道類型
            $table->enum('type', ['free', 'discount', 'price_off', 'hours_off'])->comment(""); // 優惠類型
            $table->decimal('discountrate', 5, 2)->nullable()->comment("折扣優惠 (例如 0.9 表示 9 折)"); // 折扣優惠 (例如 0.9 表示 9 折)
            $table->decimal('discountamount', 10, 2)->nullable()->comment("折價優惠金額"); // 折價優惠金額
            $table->integer('discounthours')->nullable()->comment("折抵時數"); // 折抵時數
            $table->integer('usagelimit')->nullable()->default(0)->comment("有效次數，0 或 null 表示無上限"); // 有效次數，0 或 null 表示無上限
            $table->boolean('ispermanent')->default(false)->comment("是否永久有效"); // 是否永久有效
            $table->date('startdate')->nullable()->comment("生效開始日期"); // 生效開始日期
            $table->date('enddate')->nullable()->comment("生效結束日期"); // 生效結束日期
            $table->boolean('isphonebound')->default(false)->comment("是否綁定手機"); // 是否綁定手機
            $table->text('description')->nullable()->comment("備註"); // 備註
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Schema::dropIfExists('coupons');
    }
};

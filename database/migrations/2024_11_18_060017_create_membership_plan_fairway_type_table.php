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
        Schema::create('membership_plan_fairway_type', function (Blueprint $table) {
            $table->id(); // 主鍵
            $table->foreignId('membershipplan_id')->constrained('membership_plans')->onUpdate('cascade')->onDelete('restrict'); // 關聯到會員方案
            $table->foreignId('fairwaytype_id')->constrained('fairway_types')->onUpdate('cascade')->onDelete('restrict'); // 關聯到球道類型
            $table->timestamps(); // 追蹤新增與更新時間
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('membership_plan_fairway_type');
    }
};

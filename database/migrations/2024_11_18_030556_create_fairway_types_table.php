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
        Schema::create('fairway_types', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // 名稱
            $table->text('description')->nullable()->comment('簡介');
            $table->text('usagepolicy')->nullable()->comment('使用規範');
            $table->decimal('price', 10, 0)->comment('時租定價'); // 訂價
            $table->boolean('onlinebookingenabled')->default(false)->comment('是否開啟線上預約'); // 是否開啟線上預約
            $table->integer('suggestedpeople')->unsigned()->comment('建議人數'); // 建議人數
            $table->decimal('perpersonfee', 10, 0)->nullable()->comment('每人收費'); // 每人收費
            $table->integer('giftedballs')->unsigned()->nullable()->comment('每小時贈送球數'); // 贈送球數
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fairway_types');
    }
};

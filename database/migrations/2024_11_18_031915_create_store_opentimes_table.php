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
    //   DB::statement("CREATE TABLE `store_opentimes` (
    //     `id` int(20) NOT NULL AUTO_INCREMENT COMMENT '流水號',
    //     `store_id` int(20) NOT NULL COMMENT '店家 ID',
    //     `dayofweek` tinyint(1) NOT NULL COMMENT '星期幾',
    //     `holiday` tinyint(1) DEFAULT NULL COMMENT '是否為公休日',
    //     `starttime` time DEFAULT NULL COMMENT '開始時間',
    //     `endtime` time DEFAULT NULL COMMENT '結束時間',
    //     `created_at` timestamp NULL DEFAULT NULL,
    //     `updated_at` timestamp NULL DEFAULT NULL,
    //     PRIMARY KEY (`id`),
    //     KEY `store_opentimes_FK` (`store_id`),
    //     CONSTRAINT `store_opentimes_FK` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`) ON UPDATE CASCADE
    //     ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='店家營業時間範本';");

    Schema::create('store_opentimes', function (Blueprint $table) {
        $table->id(); // 主鍵
        $table->enum('daytype', ['weekday', 'holiday']); // 預約時段類型（平日或假日）
        $table->time('starttime'); // 預約開始時間
        $table->time('endtime');   // 預約結束時間
        $table->boolean('isavailable')->default(true); // 是否可用，預設為開放
        $table->timestamps(); // 新增及更新時間戳記
    });

    }

    /**
     * {
  "timeunit": "30",
  "minday": "0",
  "maxday": "30",
  "minunit": "10", // 最短時租
  "maxunit": "240", 最長時租
  "rightnow": "0",
  "holiday": "0",
  "weekday": [ // 平日時段
    {
      "start": "08:00",
      "end": "24:00",
      "price": "500"
    }
  ],
  "weekend": [ // 假日時段
    {
      "start": "07:00",
      "end": "24:00",
      "price": "500"
    }
  ],
  "close": []
}
     */

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('store_opentimes');
    }
};

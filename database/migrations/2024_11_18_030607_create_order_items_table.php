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
        DB::statement(" CREATE TABLE `order_items` (
        `id` int(20) NOT NULL AUTO_INCREMENT COMMENT '流水號',
        `order_id` int(20) NOT NULL COMMENT '訂單 ID',
        `fairwaytype_id` bigint(20) unsigned NOT NULL COMMENT '球道分類 ID',
        `fairway_id` bigint(20) unsigned NOT NULL COMMENT '球道 ID',
        `description` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '描述',
        `quantity` int(20) NOT NULL COMMENT '數量',
        `price` int(11) NOT NULL COMMENT '價格',
        `pricedescription` text COLLATE utf8mb4_unicode_ci COMMENT '價格計算的過程說明',
        `expectreturntimedatetype_id` smallint(6) NOT NULL COMMENT '預期結束時間的價格類型 ID',
        `expectreturntimehourlyprice` smallint(6) NOT NULL COMMENT '預期結束時間的價格類型小時單價(用來計算逾期費)',
        `expectreturntimeovertimeminutes` smallint(6) DEFAULT NULL COMMENT '預期結束時間的的價格類型逾時門檻(用來計算逾期費)',
        `penalty` int(11) DEFAULT NULL COMMENT '逾期費用 = 逾期期間X期間單價',
        `subtotal` int(11) NOT NULL COMMENT '小計 = 個別車道 X 車道單價(預計期間x期間單價) + 逾期費用(逾期期間X期間單價)',
        `created_at` timestamp NULL DEFAULT NULL,
        `updated_at` timestamp NULL DEFAULT NULL,
        PRIMARY KEY (`id`),
        KEY `order_id` (`order_id`),
        KEY `fairway_id` (`fairway_id`),
        KEY `fairwaytype_id` (`fairwaytype_id`),
        CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`fairway_id`) REFERENCES `fairways` (`id`) ON UPDATE CASCADE,
        CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`fairwaytype_id`) REFERENCES `fairway_types` (`id`) ON UPDATE CASCADE,
        CONSTRAINT `order_items_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='訂單預定資訊';");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};

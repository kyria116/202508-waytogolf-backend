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
        DB::statement("CREATE TABLE `orders` (
        `id` int(20) NOT NULL AUTO_INCREMENT COMMENT '流水號',
        `serialno` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '訂單編號',
        `state` enum('new','paid','completed','canceled') COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '狀態：new=已預約、paid=已付款、completed=已完成、canceled=已取消',
        `selfcompleted` tinyint(4) DEFAULT '0' COMMENT '手動完成',
        `selfcompleteduser_id` int(11) DEFAULT '0' COMMENT '手動完成人',
        `selfcompletedtime` datetime DEFAULT NULL COMMENT '手動完成時間',
        `store_id` bigint(20) unsigned NOT NULL COMMENT '店家 ID',
        `expectstarttime` datetime NOT NULL COMMENT '預約開始時間',
        `expectendtime` datetime NOT NULL COMMENT '預約結束時間',
        `actualstarttime` datetime DEFAULT NULL COMMENT '實際開始時間',
        `actualendtime` datetime DEFAULT NULL COMMENT '實際結束時間',
        `receiptnumber` varchar(8) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '發票號碼',
        `receiptdate` date DEFAULT NULL COMMENT '發票日期',
        `expecttotalamount` int(11) NOT NULL COMMENT '預定訂單總額',
        `totalamount` int(11) NOT NULL DEFAULT '0' COMMENT '訂單總額 = (個別車道 X 價格(預計期間x期間單價)) + 逾期費用(逾期期間X期間單價)',
        `salesamount` int(11) NOT NULL COMMENT '銷貨總額 = 訂單總額 - 銷或退回(折讓) + 其他營業收入',
        `receivedamount` int(11) DEFAULT '0' COMMENT '已收金額 (預收貨款)',
        `allowanceamount` int(11) DEFAULT '0' COMMENT '已折扣金額',
        `writeoffamount` int(11) DEFAULT '0' COMMENT '已沖銷金額',
        `accountsreceivable` int(11) NOT NULL COMMENT '應收帳款 = 銷貨總額  - 已收金額',
        `settledstate` enum('unsettled','settled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unsettled' COMMENT '結清狀態：unsettled=未結清、settled=已結清',
        `processmemo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '處理備忘錄',
        `membername` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '會員姓名',
        `membercellphone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '會員手機',
        `memberemail` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '會員 Email',
        `membernote` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '會員備註',
        `source` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '訂單來源',
        `cancelreason` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '取消原因',
        `canceltime` datetime DEFAULT NULL COMMENT '取消時間',
        `canceleduser_id` bigint(20) unsigned DEFAULT NULL COMMENT '取消人',
        `created_at` timestamp NULL DEFAULT NULL,
        `createduser_id` bigint(20) unsigned NOT NULL COMMENT '新增人',
        `updated_at` timestamp NULL DEFAULT NULL,
        `modifieduser_id` bigint(20) unsigned NOT NULL COMMENT '最後修改人',
        PRIMARY KEY (`id`),
        UNIQUE KEY `orders_serialno_unique` (`serialno`),
        KEY `store_id` (`store_id`),
        KEY `orders_createduser_id_foreign` (`createduser_id`),
        KEY `orders_modifieduser_id_foreign` (`modifieduser_id`),
        KEY `orders_canceleduser_id_foreign` (`canceleduser_id`),
        CONSTRAINT `orders_canceleduser_id_foreign` FOREIGN KEY (`canceleduser_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
        CONSTRAINT `orders_createduser_id_foreign` FOREIGN KEY (`createduser_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
        CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`) ON UPDATE CASCADE,
        CONSTRAINT `orders_modifieduser_id_foreign` FOREIGN KEY (`modifieduser_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='訂單';");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Schema::dropIfExists('coupons');
        Schema::dropIfExists('orders');

    }
};

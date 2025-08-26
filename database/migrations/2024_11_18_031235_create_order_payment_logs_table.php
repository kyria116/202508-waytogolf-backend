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
      DB::statement("CREATE TABLE `order_payment_logs` (
        `id` int(20) NOT NULL AUTO_INCREMENT COMMENT '流水號',
        `serialno` varchar(20) NOT NULL COMMENT '單據編號',
        `action` varchar(100) DEFAULT NULL COMMENT '動作',
        `salesamountdiff` int(11) NOT NULL DEFAULT '0' COMMENT '銷貨總額(差額)',
        `salesamountremaining` int(11) NOT NULL COMMENT '銷貨總額(餘額)',
        `payeetype` varchar(20) DEFAULT NULL COMMENT '收/退款方類型',
        `payeetypename` varchar(10) DEFAULT NULL COMMENT '收/退款方名稱',
        `paytype` enum('cash','creditcard','other') DEFAULT NULL COMMENT '支付類型',
        `paytypeprovider` varchar(10) DEFAULT NULL COMMENT '第三方支付商',
        `payload` text COMMENT 'payload',
        `receivedamountdiff` int(11) DEFAULT '0' COMMENT '已收金額(差額)',
        `receivedamountremaining` int(11) DEFAULT '0' COMMENT '已收金額(餘額)',
        `accountsreceivable` int(11) NOT NULL COMMENT '應收帳款(總額)',
        `providertrade_id` varchar(100) DEFAULT NULL COMMENT '第三方交易字串(可作退款用)',
        `order_id` int(20) NOT NULL COMMENT '訂單 ID',
        `date` datetime NOT NULL COMMENT '發生時間',
        `user_id` bigint(20) unsigned NOT NULL COMMENT '操作人',
        `created_at` timestamp NULL DEFAULT NULL,
        `updated_at` timestamp NULL DEFAULT NULL,
        PRIMARY KEY (`id`),
        UNIQUE KEY `order_payment_logs_serialno_unique` (`serialno`),
        KEY `order_id` (`order_id`),
        KEY `order_payment_logs_user_id_foreign` (`user_id`),
        CONSTRAINT `order_payment_logs_ibfk_3` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON UPDATE CASCADE,
        CONSTRAINT `order_payment_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COMMENT='訂單付款/退款/其他款項異動紀錄';");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_payment_logs');
    }
};

/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `coupon_fairway_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `coupon_fairway_types` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `coupon_id` bigint(20) unsigned NOT NULL,
  `fairwaytype_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `coupon_fairway_types_coupon_id_foreign` (`coupon_id`),
  KEY `coupon_fairway_types_fairwaytype_id_foreign` (`fairwaytype_id`),
  CONSTRAINT `coupon_fairway_types_coupon_id_foreign` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `coupon_fairway_types_fairwaytype_id_foreign` FOREIGN KEY (`fairwaytype_id`) REFERENCES `fairway_types` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='優惠券球道分類';

/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `coupons`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `coupons` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` enum('free','discount','price_off','hours_off') COLLATE utf8mb4_unicode_ci NOT NULL,
  `discountrate` decimal(5,2) DEFAULT NULL COMMENT '折扣優惠 (例如 0.9 表示 9 折)',
  `discountamount` decimal(10,2) DEFAULT NULL COMMENT '折價優惠金額',
  `discounthours` int(11) DEFAULT NULL COMMENT '折抵時數',
  `usagelimit` int(11) DEFAULT '0' COMMENT '有效次數，0 或 null 表示無上限',
  `ispermanent` tinyint(1) NOT NULL DEFAULT '0' COMMENT '是否永久有效',
  `startdate` date DEFAULT NULL COMMENT '生效開始日期',
  `enddate` date DEFAULT NULL COMMENT '生效結束日期',
  `isphonebound` tinyint(1) NOT NULL DEFAULT '0' COMMENT '是否綁定手機',
  `description` text COLLATE utf8mb4_unicode_ci COMMENT '備註',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `coupons_code_unique` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='優惠券';
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fairway_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fairway_types` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '名稱',
  `description` text COLLATE utf8mb4_unicode_ci COMMENT '簡介',
  `usagepolicy` text COLLATE utf8mb4_unicode_ci COMMENT '使用規範',
  `price` decimal(10,0) NOT NULL COMMENT '時租定價',
  `onlinereserveenabled` tinyint(1) NOT NULL DEFAULT '0' COMMENT '是否開啟線上預約',
  `suggestedpeople` int(10) unsigned NOT NULL COMMENT '建議人數',
  `freeperpersonfeenumberofpeople` decimal(2,0) DEFAULT NULL COMMENT '免人頭費人數',
  `perpersonfee` decimal(10,0) DEFAULT NULL COMMENT '人頭費',
  `giftedballs` int(10) unsigned NOT NULL COMMENT '每小時贈送球數(球盒數)',
  `filepath` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '照片檔案路徑',
  `contenttype` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '照片內容類型',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='球道分類';

/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `floors`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `floors` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '名稱',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='樓層';

/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fairways`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fairways` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `fairwaytype_id` bigint(20) unsigned NOT NULL,
  `number` int(10) unsigned NOT NULL,
  `floor_id` bigint(20) unsigned DEFAULT NULL COMMENT '樓層',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fairways_fairwaytype_id_foreign` (`fairwaytype_id`),
  KEY `floor_id_foreign` (`floor_id`),
  CONSTRAINT `fairways_fairwaytype_id_foreign` FOREIGN KEY (`fairwaytype_id`) REFERENCES `fairway_types` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `floor_id_foreign` FOREIGN KEY (`floor_id`) REFERENCES `floors` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='球道';

/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `ticket_machines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ticket_machines` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '名稱',
  `qrlock_qrid` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'QRLock QRID',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='QRLock 門禁';

/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `member_topups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `member_topups` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `serialno` varchar(20) DEFAULT NULL COMMENT '單據編號',
  `membertopupplan_id` bigint(20) unsigned NOT NULL,
  `member_id` bigint(20) unsigned NOT NULL,
  `code` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '儲值代碼',
  `storedamount` decimal(10,2) NOT NULL COMMENT '儲值金額',
  `balanceamount` decimal(10,2) NOT NULL COMMENT '儲值餘額',
  -- `paymentmethod` enum('cash','credit_card','bank_transfer') COLLATE utf8mb4_unicode_ci DEFAULT 'cash' COMMENT '付款方式',
  -- `receiptnumber` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '發票號碼',
  -- `receiptdate` date DEFAULT NULL COMMENT '發票日期',
  -- `receiptcompanyname` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '發票公司抬頭',
  -- `receipttaxid` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '發票統一編號',
  -- `receiptaddress` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '發票地址',
  -- `receiptmembercarrier` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '會員載具',
  -- `receiptmobilecarrier` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '手機載具',
  `startdate` date DEFAULT NULL COMMENT '啟用日',
  `enddate` date DEFAULT NULL COMMENT '截止日',
  `createduser_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `member_topup_plans_id_foreign` (`membertopupplan_id`),
  KEY `member_topups_member_id_foreign` (`member_id`),
  KEY `member_topups_createduser_id_foreign` (`createduser_id`),
  CONSTRAINT `member_topup_plans_id_foreign` FOREIGN KEY (`membertopupplan_id`) REFERENCES `member_topup_plans` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `member_topups_createduser_id_foreign` FOREIGN KEY (`createduser_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `member_topups_member_id_foreign` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='會員儲值資料';

/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `member_topup_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;

CREATE TABLE `member_topup_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `serialno` varchar(20) NOT NULL COMMENT '單據編號',
  `membertopup_id` bigint(20) unsigned NOT NULL,
  `reservation_id` bigint(20) unsigned DEFAULT NULL,
  `member_id` bigint(20) unsigned NOT NULL,
  `action` enum('topup','deduct') COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '動作',
  `amount` decimal(10,2) NOT NULL COMMENT '使用儲值',
  `balanceamountbefore` decimal(10,2) NOT NULL COMMENT '使用前儲值餘額',
  `balanceamountafter` decimal(10,2) NOT NULL COMMENT '使用後儲值餘額',
  `description` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '說明',
  `createduser_id` bigint(20) unsigned DEFAULT NULL COMMENT '新增人可能是非管理者所以沒 user_id',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `member_topups_id_foreign` (`membertopup_id`),
  KEY `member_topup_logs_reservation_id_foreign` (`reservation_id`),
  KEY `member_topup_logs_member_id_foreign` (`member_id`),
  KEY `member_topup_logs_createduser_id_foreign` (`createduser_id`),
  CONSTRAINT `member_topups_id_foreign` FOREIGN KEY (`membertopup_id`) REFERENCES `member_topups` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `member_topup_logs_reservation_id_foreign` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `member_topup_logs_createduser_id_foreign` FOREIGN KEY (`createduser_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `member_topup_logs_member_id_foreign` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='會員儲值使用紀錄';

/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `members` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT '流水號',
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '姓名',
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'email',
  `sex` enum('male','female') COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '性別',
  `birthday` date DEFAULT NULL COMMENT '生日',
  `idcountry` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '身分識別碼國籍',
  `idnumber` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '身分證',
  `cellphone` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '手機',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '新增時間',
  `updated_at` timestamp NULL DEFAULT NULL COMMENT '最後修改時間',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='會員';
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `member_topup_plan_fairway_type`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `member_topup_plan_fairway_types` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `membertopupplan_id` bigint(20) unsigned NOT NULL,
  `fairwaytype_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `membertopupplanfairwaytype_membertopupplan_id_foreign` (`membertopupplan_id`),
  KEY `membertopupplanfairwaytype_fairwaytype_id_foreign` (`fairwaytype_id`),
  CONSTRAINT `membertopupplanfairwaytype_fairwaytype_id_foreign` FOREIGN KEY (`fairwaytype_id`) REFERENCES `fairway_types` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `membertopupplanfairwaytype_membertopupplan_id_foreign` FOREIGN KEY (`membertopupplan_id`) REFERENCES `member_topup_plans` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='會員儲值方案球道分類';
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `member_topup_plans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `member_topup_plans` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '方案名稱',
  `amount` decimal(10,0) NOT NULL COMMENT '儲值金額',
  `discount` decimal(5,2) NOT NULL DEFAULT '1.00' COMMENT '折扣優惠折數',
  `description` text COLLATE utf8mb4_unicode_ci COMMENT '方案說明',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `member_topup_plans_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='會員儲值方案';

/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `reservation_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `reservation_items` (
  `id` int(20) NOT NULL AUTO_INCREMENT COMMENT '流水號',
  `reservation_id` bigint(20) unsigned NOT NULL COMMENT '預約單 ID',
  `fairway_id` bigint(20) unsigned NOT NULL COMMENT '球道 ID',
  `description` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '描述',
  `price` int(11) NOT NULL COMMENT '球道單價',
  `perpersonfee` decimal(10,0) DEFAULT 0 COMMENT '人頭費',
  `giftedballs` int(10) unsigned NOT NULL COMMENT '每小時贈送球數(球盒數)',
  `numberofpeople` tinyint(1) NOT NULL COMMENT '人數',
  `totalfairwayfee` int(11) NOT NULL COMMENT '總球道費用',
  `totalperpersonfee` int(11) NOT NULL COMMENT '總人頭費',
  `totalgiftedballs` int(10) unsigned NOT NULL COMMENT '總贈送球數(球盒數)',
  -- 沒用到 `subtotaldescription` text COLLATE utf8mb4_unicode_ci COMMENT '小計計算的過程說明',
  `subtotal` int(11) NOT NULL COMMENT '小計 = 總球道費用 + 人頭費',
  `qrlockbook` varchar(15) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'QRLock 合約密碼單號',
  `qrlockpassword` varchar(5) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'QRLock 門禁合約密碼',
  `qrlockqrcode` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'QRLock 門禁 QRCode編碼',

  -- @todo 產生時間應該要存吧?
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `reservation_id` (`reservation_id`),
  KEY `fairway_id` (`fairway_id`),
  CONSTRAINT `reservation_items_ibfk_1` FOREIGN KEY (`fairway_id`) REFERENCES `fairways` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `reservation_items_reservation_id_foreign` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='預約單預定球道';

/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `reservation_payment_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `reservation_payment_logs` (
  `id` int(20) NOT NULL AUTO_INCREMENT COMMENT '流水號',
  `serialno` varchar(20) NOT NULL COMMENT '單據編號',
  `providertoken` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '廠商驗證碼',
  `providertokenexpiredate` datetime DEFAULT NULL COMMENT '廠商驗證碼到期時間',
  `action` varchar(100) DEFAULT NULL COMMENT '動作',
  `salesamountdiff` int(11) NOT NULL DEFAULT '0' COMMENT '銷貨總額(差額)',
  `salesamountremaining` int(11) NOT NULL COMMENT '銷貨總額(餘額)',
  -- 沒用到 `payeetype` varchar(20) DEFAULT NULL COMMENT '收/退款方類型',
  -- 沒用到 `payeetypename` varchar(10) DEFAULT NULL COMMENT '收/退款方名稱',
  `paytype` enum('cash','creditcard','other') DEFAULT NULL COMMENT '支付類型',
  `paytypeprovider` varchar(10) DEFAULT NULL COMMENT '第三方支付商',
  `payload` text COMMENT 'payload',
  `receivedamountdiff` int(11) DEFAULT '0' COMMENT '已收金額(差額)',
  `receivedamountremaining` int(11) DEFAULT '0' COMMENT '已收金額(餘額)',
  `accountsreceivable` int(11) NOT NULL COMMENT '應收帳款(總額)',
  `providertradeno` varchar(20) DEFAULT NULL COMMENT '第三方訂單編號',
  `reservation_id` bigint(20) unsigned NOT NULL COMMENT '預約單 ID',
  `state` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unpaid' COMMENT '付款狀態：成功=success,失敗=fail',
  `date` datetime NOT NULL COMMENT '發生時間',
  `user_id` bigint(20) unsigned DEFAULT NULL COMMENT '操作人',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `reservation_payment_logs_serialno_unique` (`serialno`),
  KEY `reservation_id` (`reservation_id`),
  KEY `reservation_payment_logs_user_id_foreign` (`user_id`),
  CONSTRAINT `reservation_payment_logs_ibfk_3` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `reservation_payment_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COMMENT='預約單帳款紀錄';

/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `reservations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `reservations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT '流水號',
  `serialno` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '預約單編號',
  `state` enum('new','paid','completed','canceled') COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '狀態：new=已預約、paid=已付款、completed=已完成、canceled=已取消',
  `selfcompleted` tinyint(4) DEFAULT '0' COMMENT '手動完成',
  `selfcompleteduser_id` int(11) DEFAULT '0' COMMENT '手動完成人',
  `selfcompletedtime` datetime DEFAULT NULL COMMENT '手動完成時間',
  `store_id` bigint(20) unsigned NOT NULL COMMENT '店家 ID',
  `expectstarttime` datetime NOT NULL COMMENT '預約開始時間',
  `expectendtime` datetime NOT NULL COMMENT '預約結束時間',
  -- `actualstarttime` datetime DEFAULT NULL COMMENT '實際開始時間',
  -- `actualendtime` datetime DEFAULT NULL COMMENT '實際結束時間',
  -- `receiptnumber` varchar(8) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '發票號碼',
  -- `receiptdate` date DEFAULT NULL COMMENT '發票日期',
  -- `expecttotalamount` int(11) NOT NULL COMMENT '預定預約單總額',
  `totalnumberofpeople` int(11) NOT NULL DEFAULT '0' COMMENT '預約人數',
  `totalperpersonfee` int(11) NOT NULL DEFAULT '0' COMMENT '人頭費',
  `totalfairwayfee` int(11) NOT NULL DEFAULT '0' COMMENT '球道費用',
  `itemtotalamount` int(11) NOT NULL DEFAULT '0' COMMENT '總費用 = 球道費用+人頭費',
  -- `salesamount` int(11) NOT NULL COMMENT '銷貨總額 = 預約單總額 - 銷或退回(折讓)',
  -- `receivedamount` int(11) DEFAULT '0' COMMENT '已收金額 (預收貨款)',
  -- `allowanceamount` int(11) DEFAULT '0' COMMENT '已折扣金額',
  `topupdiscountamount` int(11) DEFAULT '0' COMMENT '會員儲值折扣金額',
  `coupondiscountamount` int(11) DEFAULT '0' COMMENT '優惠券折扣金額',
  `totalamount` int(11) NOT NULL DEFAULT '0' COMMENT '預約單總額 = 總費用 - 會員儲值折扣金額 - 優惠券折扣金額',
  -- `writeoffamount` int(11) DEFAULT '0' COMMENT '已沖銷金額',
  -- `accountsreceivable` int(11) NOT NULL COMMENT '應收帳款 = 銷貨總額  - 已收金額',
  `settledstate` enum('unsettled','settled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unsettled' COMMENT '結清狀態：unsettled=未結清、settled=已結清',
  `receiptissuetype` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '發票開立方式',
  `processmemo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '處理備忘錄',
  `membername` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '會員姓名',
  `membercellphone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '會員手機',
  `memberemail` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '會員 Email',
  `membernote` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '會員備註',
  `transactiontoken` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '自訂交易用的授權 token',
  `urlcode` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '前台網址對應的預約單代碼',
  `sms_id` bigint(20) unsigned DEFAULT NULL COMMENT '簡訊 ID',
  `cancelreason` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '取消原因',
  `canceltime` datetime DEFAULT NULL COMMENT '取消時間',
  `canceleduser_id` bigint(20) unsigned DEFAULT NULL COMMENT '取消人',
  `created_at` timestamp NULL DEFAULT NULL,
  `createduser_id` bigint(20) unsigned DEFAULT NULL COMMENT '新增人(沒有帳號也能新增)',
  `updated_at` timestamp NULL DEFAULT NULL,
  `modifieduser_id` bigint(20) unsigned DEFAULT NULL COMMENT '最後修改人',
  `coupon_id` bigint(20) unsigned DEFAULT NULL COMMENT '優惠券 ID',
  `member_id` bigint(20) unsigned DEFAULT NULL COMMENT '會員 ID',
  `membertopup_id` bigint(20) unsigned DEFAULT NULL COMMENT '會員儲值 ID',
  PRIMARY KEY (`id`),
  UNIQUE KEY `reservations_serialno_unique` (`serialno`),
  UNIQUE KEY `reservations_urlcode_unique` (`urlcode`),
  KEY `store_id` (`store_id`),
  KEY `createduser_id` (`createduser_id`),
  KEY `modifieduser_id` (`modifieduser_id`),
  KEY `canceleduser_id` (`canceleduser_id`),
  KEY `coupon_id` (`coupon_id`),
  KEY `member_id` (`member_id`),
  KEY `membertopup_id` (`membertopup_id`),
  CONSTRAINT `reservations_canceleduser_id_foreign` FOREIGN KEY (`canceleduser_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `reservations_coupon_id_foreign` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `reservations_createduser_id_foreign` FOREIGN KEY (`createduser_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `reservations_ibfk_1` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `reservations_member_id_foreign` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `reservations_membertopup_id_foreign` FOREIGN KEY (`membertopup_id`) REFERENCES `member_topups` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `reservations_modifieduser_id_foreign` FOREIGN KEY (`modifieduser_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='預約單';
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `payment_config`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payment_config` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='金流設定';
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `personal_access_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tokenable_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `abilities` text COLLATE utf8mb4_unicode_ci,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `stores`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stores` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT '店家 ID',
  `name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '店家名稱',
  `taxidnumber` varchar(15) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '統一編號',
  `email` text COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '店家 Email',
  `contact` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '聯絡人',
  `contacttel` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '連絡電話',
  `address` text COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '地址',
  `rentintervalhours` decimal(4,2) DEFAULT NULL COMMENT '租賃間隔時間',
  `rentminhours` int(10) unsigned DEFAULT NULL COMMENT '最低計價時數',
  `rentmaxhours` int(10) unsigned DEFAULT NULL COMMENT '最長計價時數',
  `termofservice` text COLLATE utf8mb4_unicode_ci COMMENT '服務條款',
  `weekdaystarttime` time DEFAULT NULL COMMENT '平日開始時間',
  `weekdayendtime` time DEFAULT NULL COMMENT '平日結束時間',
  `holidaystarttime` time DEFAULT NULL COMMENT '假日開始時間',
  `holidayendtime` time DEFAULT NULL COMMENT '假日結束時間',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='店家';
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `account` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '帳號',
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_account_unique` (`account`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='使用者帳號';

/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payments` (
    `id` bigint(20) UNSIGNED AUTO_INCREMENT PRIMARY KEY COMMENT 'ID',
    -- `serialno` varchar(15) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '付款單編號',
    `paymentmethod` ENUM('cash', 'creditcard','other') NOT NULL COMMENT '付款方式',
--   目前沒有用途 `membertopup_id` bigint(20) unsigned DEFAULT NULL COMMENT '會員儲值 ID', 
    `refertype` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '參考單據類型 ex: 預約單、儲值紀錄',
    `referno` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '參考單據編號',
    `refer_id` bigint(20) unsigned NOT NULL COMMENT '參考單據 ID',
    `amount` DECIMAL(10, 2) NOT NULL COMMENT '支付金額',
    -- 目前沒有用途 `paidamount` DECIMAL(10, 2) DEFAULT 0 COMMENT '已付款金額=應付金額-已折扣金額-使用儲值金額',
    -- 目前沒有用途 `discountamount` DECIMAL(10, 2) DEFAULT 0 COMMENT '已折扣金額',
    -- 目前沒有用途 `paidtopup` DECIMAL(10, 2) DEFAULT 0 COMMENT '使用的儲值金額',
    -- 付款人資料
    `payername` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '付款人姓名',
    `payercellphone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '付款人手機',
    `payeremail` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '付款人 Email',
    -- 付款
    `paymentdate` DATETIME DEFAULT NULL COMMENT '付款時間',
    `paymentrefno` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '綠界付款訂單編號',
    `paymentstatus` enum('unpaid','paid','failed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unpaid' COMMENT '付款狀態',
    `paidfailreason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '付款失敗原因',
    -- 目前沒有用途 `nopaymentreason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '不用付款原因',
    -- 退款
    `refundstatus` enum('not_refunded','refunded','refund_failed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'not_refunded' COMMENT '退款狀態',
    `refunddate` DATETIME DEFAULT NULL COMMENT '退款時間',
    -- 目前沒有用途 `refundamount` DECIMAL(10, 2) DEFAULT 0 COMMENT '退還已付款金額',
    -- 目前沒有用途 `refundtopup` DECIMAL(10, 2) DEFAULT 0 COMMENT '退還儲值金額',
    `refundfailreason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '退款失敗原因',
    `refundreason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '退款原因',
    -- 發票狀態
    `receiptstatus` ENUM('pending', 'issued', 'issue_failed', 'invalided', 'invalid_failed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending' COMMENT '發票狀態',
    `receiptissuetype` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '發票開立方式 EX: member, mobile, company',
    `receiptissuefailreason` text COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '發票開立失敗原因 (僅在 receiptstatus=issue_failed 時有值)',
    `receiptcanceledfailreason` text COMMENT '發票作廢失敗原因 (僅在 receiptstatus=invalid_failed 時有值)',
    -- 發票開立資訊
    `receiptnumber` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '發票號碼',
    `receiptdate` datetime DEFAULT NULL COMMENT '發票日期',
    `receiptcustomername` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '發票客戶姓名',
    `receiptcustomercellphone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '發票客戶手機',
    `receiptcustomeremail` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '發票客戶 Email',
    `receiptcustomertaxid` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '發票統一編號',
    `receiptcustomeraddress` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '發票地址',
    `receiptmembercarrier` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '會員載具',
    `receiptmobilecarrier` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '手機載具',
    -- 作廢發票
    `receiptcanceledtime` datetime DEFAULT NULL COMMENT '作廢時間',
    `receiptcanceledreason` text COMMENT '發票作廢原因',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '建立時間',
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '最後更新時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='付款單';

/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `payment_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payment_items` (
  `id` int(20) NOT NULL AUTO_INCREMENT COMMENT '流水號',
  `payment_id` bigint(20) unsigned NOT NULL COMMENT '帳單 ID',
  `name` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '明細說明',
  `price` int(11) NOT NULL COMMENT '價格',
  `quantity` tinyint(1) NOT NULL COMMENT '數量',
  `subtotal` int(11) NOT NULL COMMENT '小計 = 價格 x 數量',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `payment_id` (`payment_id`),
  CONSTRAINT `payment_items_payment_id_foreign` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='付款明細';



/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (123,'2014_10_12_000000_create_users_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (124,'2014_10_12_100000_create_password_reset_tokens_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (125,'2019_08_19_000000_create_failed_jobs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (126,'2019_12_14_000001_create_personal_access_tokens_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (129,'2024_11_18_024600_create_members_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (130,'2024_11_18_024601_create_stores_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (131,'2024_11_18_025459_create_orders_table',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (132,'2024_11_18_030556_create_fairway_types_table',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (133,'2024_11_18_030606_create_fairways_table',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (134,'2024_11_18_030607_create_order_items_table',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (135,'2024_11_18_031235_create_order_payment_logs_table',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (136,'2024_11_18_031915_create_store_opentimes_table',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (137,'2024_11_18_054507_create_membership_plans_table',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (138,'2024_11_18_054744_create_member_top_up_logs_table',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (139,'2024_11_18_060017_create_membership_plan_fairway_type_table',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (140,'2024_11_18_060939_create_coupons_table',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (141,'2024_11_18_060940_create_coupon_fairway_types_table',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (142,'2024_11_18_094148_create_payment_config_table',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (143,'2024_11_19_013300_add_comment_to_tables',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (144,'2024_11_19_013754_add_coupon_fk_to_orders_table',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (145,'2024_11_19_014602_add_membership_plan_fk_to_members_table',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (146,'2024_11_19_031432_add_store_fk_to_store_opentimes_table',4);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (147,'2024_11_19_035932_change_member_fk_to_orders_table',4);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (148,'2024_11_19_073649_add_account_to_users_table',5);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (149,'2024_11_19_080058_add_code_to_members_table',6);

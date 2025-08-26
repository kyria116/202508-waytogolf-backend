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
      DB::statement("CREATE TABLE `stores` (
                    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT '店家 ID',
                    `name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '店家名稱',
                    `taxidnumber` varchar(15) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '統一編號',
                    `contact` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '聯絡人',
                    `contacttel` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '連絡電話',
                    `overtimeexceedhours` int(11) DEFAULT NULL COMMENT '超過 n 小時用 24 小時費',
                    `rentintervalhours` decimal(4,2) DEFAULT NULL COMMENT '租賃間隔時間',
                    `rentminhours` int(10) unsigned DEFAULT NULL COMMENT '最低計價時數',
                    `rentmaxhours` int(10) unsigned DEFAULT NULL COMMENT '最長計價時數',
                    `termofservice` text COLLATE utf8mb4_unicode_ci COMMENT '服務條款',
                    `created_at` timestamp NULL DEFAULT NULL,
                    `updated_at` timestamp NULL DEFAULT NULL,
                    PRIMARY KEY (`id`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='店家';"
);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stores');
    }
};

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
        DB::statement("
            CREATE TABLE `members` (
            `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT '流水號',
            `user_id` bigint(20) unsigned DEFAULT NULL COMMENT '使用者帳號 ID',
            `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '姓名',
            `sex` enum('male','female') COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '性別',
            `birthday` date DEFAULT NULL COMMENT '生日',
            `idcountry` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '身分識別碼國籍',
            `idnumber` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '身分證',
            `cellphone` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '手機',
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '新增時間',
            `updated_at` timestamp NULL DEFAULT NULL COMMENT '最後修改時間',
            PRIMARY KEY (`id`),
            KEY `user_id` (`user_id`),
            CONSTRAINT `members_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='會員';
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Schema::dropIfExists('membership_plans');
        Schema::dropIfExists('members');

    }
};

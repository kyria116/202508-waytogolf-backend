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
        Schema::table('reservations', function (Blueprint $table) {
            $table->boolean('isfairwayqrgenerated')->default(0)->comment('已產生球道 QRLock Code')->after('expectendtime');
            $table->dateTime('fairwayqrgeneratedtime')->nullable()->comment('已產生球道 QRLock Code 的時間')->after('isfairwayqrgenerated');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropColumn('isfairwayqrgenerated');
            $table->dropColumn('fairwayqrgeneratedtime');
        });
    }
};

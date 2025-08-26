<?php

use App\Models\Store;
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
        Schema::table('stores', function (Blueprint $table) {
            $table->string(Store::FIELD_LINELINK)->comment('LINE 連結')->nullable()->after(Store::FIELD_OPENTIMEDESC);
            $table->string(Store::FIELD_FACEBOOKLINK)->comment('FB 連結')->nullable()->after(Store::FIELD_LINELINK);
            $table->string(Store::FIELD_INSTAGRAMLINK)->comment('IG 連結')->nullable()->after(Store::FIELD_FACEBOOKLINK);
            $table->string(Store::FIELD_YOUTUBELINK)->comment('Youtube 連結')->nullable()->after(Store::FIELD_INSTAGRAMLINK);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->dropColumn(Store::FIELD_LINELINK);
            $table->dropColumn(Store::FIELD_FACEBOOKLINK);
            $table->dropColumn(Store::FIELD_INSTAGRAMLINK);
            $table->dropColumn(Store::FIELD_YOUTUBELINK);
        });
    }
};

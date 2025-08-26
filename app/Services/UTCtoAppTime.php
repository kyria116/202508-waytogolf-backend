<?php

namespace App\Services;

use Carbon\Carbon;

class UTCtoAppTime
{


    public static function parse(string $iso8601Time)
    {
        // 將 UTC 時間字串解析成 Carbon 物件
        $utcDateTime = Carbon::parse($iso8601Time);

        // 設定時區為台灣（Asia/Taipei）
        return $utcDateTime->setTimezone(config('app.timezone'));
    }

    public static function parseToString(string $utcTime)
    {
        return self::parse($utcTime)->format("Y-m-d H:i:s");
    }
}

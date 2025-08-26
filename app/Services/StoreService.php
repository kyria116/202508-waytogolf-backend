<?php

namespace App\Services;

use App\Models\Store;
use DateTime;

class StoreService
{


/**
 * 取得店家可預約的時間區間
 *
 * @param Store $store
 * @param string $datetime
 * @return DateTime[] [$startDateTime, $endDateTime] 開始時間與結束時間就是店家基本資料預設的時間
 */
    public static function getReserveOpenPeriodByDate(Store $store, string $datetime)
    {

        $startTimestamp = strtotime($datetime);

        // 判斷當日是平日還是假日
        $dayOfWeek = date('w', $startTimestamp); // 0=星期日, 6=星期六
        $isHoliday = ($dayOfWeek == 0 || $dayOfWeek == 6);

        if ($isHoliday) {
            $holidaystarttime = $store->holidaystarttime;
            $holidayendtime = $store->holidayendtime;
            $holidayStartObj = new DateTime(date('Y-m-d', $startTimestamp) . ' ' . $holidaystarttime);
            $holidayEndObj = new DateTime(date('Y-m-d', $startTimestamp) . ' ' . $holidayendtime);
            $holidayEndObj = self::_calculateEndTime($holidayStartObj, $holidayEndObj);

            return [$holidayStartObj, $holidayEndObj];
        } else {
            // 設定平日與假日的時段
            $weekdaystarttime = $store->weekdaystarttime;
            $weekdayendtime = $store->weekdayendtime;
            $weekdayStartObj = new DateTime(date('Y-m-d', $startTimestamp) . ' ' . $weekdaystarttime);
            $weekdayEndObj = new DateTime(date('Y-m-d', $startTimestamp) . ' ' . $weekdayendtime);
            $weekdayEndObj = self::_calculateEndTime($weekdayStartObj, $weekdayEndObj);
            return [$weekdayStartObj, $weekdayEndObj];
        }
    }


    private static function _calculateEndTime($startTime, $endTime)
    {

        // 如果結束時間小於開始時間，則表示跨天
        if ($endTime < $startTime) {
            $endTime->modify('+1 day'); // 將結束時間加一天
        }
        return $endTime;
    }
}

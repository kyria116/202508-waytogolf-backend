<?php

namespace App\Services;

use App\Models\Fairway;
use App\Models\FairwayType;
use App\Models\Floor;
use App\Models\Reservation;
use App\Models\ReservationItem;
use App\Models\Store;
use DateTime;
use Exception;

class FairwayService
{
    const INV_ARRAY_FORMAT = 'Ymd-His';

    const DEBUG = false;


    /**
     * 取得球道總覽：樓層 > 分類 > 球道
     *
     * @param array $fairways
     * @return array
     */
    function getOverview($fairways)
    {

        $overview = [];
        $floorById = Floor::all()->keyBy('id');
        $fairwayTypeWithId = FairwayType::all()->keyBy('id');

        foreach ($fairways as $fairway) {
            if (!isset($overview[$fairway->floor_id])) {
                $overview[$fairway->floor_id] = $floorById[$fairway->floor_id]->toArray();
                $overview[$fairway->floor_id]['fairwaytypes'] = [];
            }
            if (!isset($overview[$fairway->floor_id]['fairwaytypes'][$fairway->fairwaytype_id])) {

                $overview[$fairway->floor_id]['fairwaytypes'][$fairway->fairwaytype_id] = $fairwayTypeWithId[$fairway->fairwaytype_id]->toArray();
            }
            $overview[$fairway->floor_id]['fairwaytypes'][$fairway->fairwaytype_id]['fairways'][] = $fairway;
        }

        $response = [];

        foreach ($overview as $floor) {
            $fairwayTypes = $floor['fairwaytypes'];
            unset($floor['fairwaytypes']);
            $floorRow = $floor;
            foreach ($fairwayTypes as $fairwaytype) {
                $floorRow['fairwaytypes'][] = $fairwaytype;
            }
            $response[] = $floorRow;
        }


        return $response;
    }

    const SEARCH_FRONT_AVAILABLE_TYPE = 'time-periods';

    const AVAILABLE_PARTIALLY_RESERVED = 'partially-reserved';
    const AVAILABLE_FULLY_RESERVED = 'fully-reserved';
    const AVAILABLE_FULLY_AVAILABLE = 'fully-available';
    const AVAILABLE_NOT_AVAILABLE = 'not-available';

    /**
     * 取得閒置球道
     * 球道資料會記錄 dates 欄位，裡面會有每個時段的可用性，此欄位是用可購買時段單位來做區隔 EX: 可購買時段單位是 0.25 小時，則 10:00 ~ 10:15 會是一個區段
     * dates 欄位總期間最短最長是用 condition 參數帶入的 starttime, endtime
     * @param FairwayInvSearchCondition $condition
     * @param bool $validateByReserve 是否要檢查是否可以預約
     * @param bool $isFront 是否是前台查詢
     * @param string $frontType 前台查詢類型 依時段查詢 self::SEARCH_FRONT_AVAILABLE_TYPE
     * @param array $dateRange 查詢日期區間
     * @return  Illuminate\Support\Collection fairways
     */
    function getIdles(FairwayInvSearchCondition $condition, $validateByReserve = false, $isFront = false, $frontType = null, $dateRange = null)
    {

        if (!$condition->starttime) {
            throw new Exception("查詢閒置球道，請傳入 starttime");
        }
        if (!$condition->endtime) {
            throw new Exception("查詢閒置球道，請傳入 endtime");
        }

        $defaultFairwayTypeIds = FairwayType::pluck('id')->toArray();
        if ($isFront) {
            $defaultFairwayTypeIds = FairwayType::ofFront()->pluck('id')->toArray();
            // 只抓可以在前台預約的球道分類
            if (!empty($condition->fairwayTypeId) && !in_array($condition->fairwayTypeId, $defaultFairwayTypeIds)) {
                $condition->fairwayTypeId = -1;
            }
        }

        // 1. 設定查詢的球道
        $fairways = Fairway::where(function ($query) use ($condition, $defaultFairwayTypeIds) {
            if (!empty($condition->fairwayIds)) {
                $query->whereIn('id', $condition->fairwayIds);
            }

            if (!empty($condition->fairwayTypeId)) {
                $query->where('fairwaytype_id', $condition->fairwayTypeId);
            }
        })->whereIn(Fairway::FIELD_FAIRWAYTYPE_ID, $defaultFairwayTypeIds)->orderBy('number', 'asc')->get();


        $fairwayIds = [];
        foreach ($fairways as $fairway) {
            $fairwayIds[] = $fairway->id;
        }
        // 預約時若找不到球道要跳 exception
        if ($validateByReserve && empty($fairwayIds)) {
            throw new Exception("找不到球道資訊");
        }

        $condition->fairwayIds = is_array($fairwayIds) ? array_unique($fairwayIds) : null;

        // 2. 取得符合查詢日期的球道預約單，若傳入的查詢日期、球道 ID 都已經被使用就不能預約
        // 🔒 當是預約驗證時，使用樂觀鎖
        $orderItemDateQty = self::getReservingItemQuantityWithDate(
            $condition->starttime,
            $condition->endtime,
            $condition->fairwayIds,
            $condition->ignoreReservationId, // 需要 ignore 的 reservationId
            $validateByReserve // 傳入是否需要鎖
        );


        if (self::DEBUG) {
            foreach ($orderItemDateQty as $fairwayId => $oItem) {
                echo 'order fairway id: ' . $fairwayId . "\r";
                foreach ($oItem as $date => $quantity) {
                    echo " date $date quantity: " . $quantity . "\r";
                }
                echo "---------------\r";
            }
        }

        // 依查詢期間產生該期間的其間陣列
        if(empty($dateRange)){
            $dateRange = DatePeriodService::getFullDatePeriod($condition->starttime, $condition->endtime);
        }

        $searchEndTime = new DateTime($condition->endtime);
        $fairways->map(function ($fairway) use ($dateRange, $orderItemDateQty, $searchEndTime, $validateByReserve, $frontType) {
            $fairway->available = self::AVAILABLE_FULLY_AVAILABLE;
            $usedTimes = 0;
            $periods = [];
            $previousDate = null;
            $reservations = $orderItemDateQty[$fairway->id] ?? [];
            foreach ($dateRange as $date) {

                if ($previousDate) {
                    $periods[] = [
                        'start' => $previousDate->format("Y-m-d H:i:s"),
                        'end'   => $date->format("Y-m-d H:i:s"),
                    ];
                }

                $previousDate = $date; // 儲存目前時間以便下一輪使用
            }

            // 最後一個區間可根據需求補上
            // EX: 查出來的 previousDate == 10:00, 但查詢的結束時間是12:00 所以要補上 10:00 ~ 12:00 的區間
            if ($previousDate && $previousDate->format("Y-m-d H:i:s") != $searchEndTime->format("Y-m-d H:i:s")) {
                $periods[] = [
                    'start' => $previousDate->format("Y-m-d H:i:s"),
                    'end'   => $searchEndTime->format("Y-m-d H:i:s"), // 使用 $endDate 作為結束時間
                ];
            }

            foreach ($periods as $index => $period) {
                $start = $period['start'];
                $end = $period['end'];
                $periodUsedTimes = 0;
                foreach ($reservations as $reservation) {
                    $used = DatePeriodService::isOverlappingPeriod(
                        new DateTime($start),
                        new DateTime($end),
                        new DateTime($reservation->expectstarttime),
                        new DateTime($reservation->expectendtime)
                    );

                    if ($used === true) {
                        $periodUsedTimes += 1;
                    }
                }

                $periods[$index]['available'] = empty($periodUsedTimes) ? 1 : 0;

                if ($periodUsedTimes > 0) {
                    $usedTimes += 1;
                }
            }

            $periodCount = count($periods);


            if ($usedTimes > 0) {
                $fairway->available = self::AVAILABLE_PARTIALLY_RESERVED;
                // if ($validateByReserve) {
                //     // 預約時只要有一個時段被預約就不可以預約
                //     $fairway->available = self::AVAILABLE_PARTIALLY_BOOKED;
                // }

                // if ($frontType == self::SEARCH_FRONT_AVAILABLE_TYPE) {
                //     // 預約時只要有一個時段被預約就不可以預約
                //     $fairway->available = self::AVAILABLE_PARTIALLY_BOOKED;
                // }
            }

            if ($periodCount > 0 && $usedTimes == $periodCount) {
                // 若查詢時段都已被使用就不給預約
                $fairway->available = self::AVAILABLE_FULLY_RESERVED;
            }

            if ($periodCount == 0) {
                // 若查詢時段都沒有資料就不給預約
                $fairway->available = self::AVAILABLE_NOT_AVAILABLE;
            }   

            // $fairway->periods = $periods;
            $fairway->dates = $periods;
            //$fairway->fairwaytype; // 需取出 fairwaytype 才能讓前端顯示分類名稱
            return $fairway;
        });

        // [
        //     '2021-10-2':[
        //         idle:0
        //     ]
        // ]
        return $fairways;
    }

    /**
     * 找球道共同有空的時段
     *
     * @param FairwayInvSearchCondition $condition
     * @param boolean $validateByReserve
     * @param boolean $isFront
     * @return array
     */
    function getIdleTimePeriods(FairwayInvSearchCondition $condition, $validateByReserve = false, $isFront = false, $dateRange = null)
    {
        $fairways = $this->getIdles($condition, $validateByReserve, $isFront, null, $dateRange);
        if (empty($fairways)) {
            return;
        }

        // 測試用程式碼: 前面三筆球道都被預約滿了，則回傳值應該將該期間的 available 設為 0
        // foreach ($fairways as $index => $fairway) {
        //     $dates = [];
        //     $count = 3;
        //     foreach ($fairway->dates as $fPeriod) {
        //         if ($count == 0) {
        //             $dates[] = $fPeriod;
        //         }else{
        //             $fPeriod['available'] = 0;
        //             $dates[] = $fPeriod;
        //             $count--;
        //         }
        //     }
        //     $fairways[$index]->dates = $dates;
        // }

        // 原始資料是 fairways [ fairway:[ dates:[[start:xxx, end:xxx, available:1], ...], ...], ...]
        // 我要判斷如果該時段全部的球道都已經被使用，那那時段就應該要顯示 false
        // 如果有一個球道還有空，那就顯示 true, 只需要回傳 periods 回去

        $typePeriod = [];
        $dateKeyFormat = 'YmdHis';
        foreach ($fairways as  $fairway) {
            foreach ($fairway->dates as $fPeriod) {
                
                $fPeriodStartDate = new DateTime($fPeriod['start']);
                $dateKey = $fPeriodStartDate->format($dateKeyFormat);
                if (!isset($typePeriod[$dateKey])) {
                    $typePeriod[$dateKey] = [
                        'start' => $fPeriod['start'],
                        'end' => $fPeriod['end'],
                        'period' => $fPeriodStartDate->format("H:i"),
                        'available' => false,
                        'usedtimes' => 0,
                    ];
                }

                $typePeriod[$dateKey]['usedtimes'] += $fPeriod['available'] == 0 ? 1 : 0;
            }
        }

        $result = [];

        // 當已被預約的球道數量等於總球道數量時，表示該時段已被預約滿
        // 反之則表示還有空位
        $totalFairwayCount = $fairways->count();
        foreach ($typePeriod as $period) {
            if ($totalFairwayCount == $period['usedtimes']) {
                $period['available'] = false;
            } else {
                $period['available'] = true;
            }

            $result[] = $period;
        }

        return $result;
    }

    /**
     * 取得預約中的訂單球道
     *
     * @param string $starttime 開始時間
     * @param string $endtime 結束時間
     * @param int[] $fairwayIds 球道 IDs
     * @param int $reservationId 過濾 reservation Id
     * @param bool $withLock 是否使用樂觀鎖
     * @return array
     */
    private static function getReservingItemQuantityWithDate(
        $starttime,
        $endtime,
        $fairwayIds = null,
        $reservationId = null,
        $withLock = false
    ) {
        // 1. 找出符合查詢期間的預定中的預約單
        $query = Reservation::whereIn(Reservation::STATE, [
                Reservation::STATE_NEW, 
                Reservation::STATE_PAID, 
                Reservation::STATE_COMPLETED
            ])
            ->where(function ($query) use ($reservationId, $starttime, $endtime) {
                if (!empty($reservationId)) {
                    $query->where('id', '!=', $reservationId);
                }
                $query->where(Reservation::EXPECTSTARTTIME, '<=', $endtime);
                $query->where(Reservation::EXPECTENDTIME, '>', $starttime);
            });

        // 🔒 只有在預約時才加鎖（withLock = true）
        if ($withLock) {
            $query->lockForUpdate();
        }

        $reservations = $query->get();

        if (self::DEBUG) {
            echo "getReservingItemQuantityWithDate.....\r";
            self::echoReservations($reservations);
        }

        // 3. 將預約單球道都設定被預約時段都+1
        $ordersWithKeyId = $reservations->keyBy('id');
        if (self::DEBUG) {
            echo "last order: \r";
            self::echoReservations($ordersWithKeyId);
        }
        
        $orderIds = $reservations->pluck('id');
        $orderItems = ReservationItem::whereIn(ReservationItem::FIELD_RESERVATION_ID, $orderIds);
        if (!empty($fairwayIds)) {
            $orderItems->whereIn(ReservationItem::FIELD_FAIRWAY_ID, $fairwayIds);
        }

        $reserveItemsByDate = [];
        foreach ($orderItems->get() as $item) {
            $order = $ordersWithKeyId[$item->reservation_id];
            $reserveItemsByDate[$item->fairway_id][] = $order;
        }

        return $reserveItemsByDate;
    }


    public static function echoReservations($reservations)
    {
        foreach ($reservations as $reservation) {
            echo 'order: ';
            foreach ($reservation->toArray() as $key => $value) {
                echo " " . $key . ": " . $value;
            }
            echo "\r----\r";
        }
        echo "\r";
    }
}

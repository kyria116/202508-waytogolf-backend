<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Reservation;
use DateTime;
use Exception;

class CouponService
{



    /**
     * 根據優惠碼判斷是否有效
     *
     * @param [type] $starttime 使用開始時間
     * @param [type] $endtime  使用結束時間
     * @param [type] $membercellphone 預定人手機
     * @param string $code 優惠代碼
     * @return Coupon
     */
    public function getValidByCode($starttime, $endtime, $membercellphone, $code)
    {

        $coupon = Coupon::where('code', $code)->first();

        if (empty($coupon)) {
            throw new Exception('找不到優惠券');
        }

        $starttimeObj = new DateTime($starttime);
        $endtimeObj = new DateTime($endtime);

        if ($starttimeObj > $endtimeObj) {
            throw new Exception('開始時間必須小於結束時間');
        }

        if (empty($coupon->ispermanent)) {
            // 是否永久有效
            $couponValidStartDate = new DateTime($coupon->startdate);
            $couponValidEndDate = new DateTime($coupon->enddate);
            if ($starttimeObj >= $couponValidStartDate && $endtimeObj <= $couponValidEndDate) {
                // 在有效期內
            } else {
                throw new Exception("無法使用已過期的優惠券");
            }
        }

        if (is_numeric($coupon->usagelimit) && $coupon->usagelimit > 0) {
            // 沒超過使用上限才能使用
            $usedCount = Reservation::where(Reservation::COUPON_ID, $coupon->id)->where(Reservation::STATE, '!=', Reservation::STATE_CANCELED)->count();
            if ($usedCount < $coupon->usagelimit) {
                // 尚可使用
            } else {
                throw new Exception('無法使用已達使用人數上限的優惠券');
            }
        }

        if ($coupon->isphonebound == 1) {
            $usedCount = Reservation::where(Reservation::COUPON_ID, $coupon->id)
                ->where(Reservation::MEMBERCELLPHONE, $membercellphone)
                ->where(Reservation::STATE, '!=', Reservation::STATE_CANCELED)->count();

            if ($usedCount > 0) {
                throw new Exception('此手機之前已使用過此優惠券，不可以重複使用');
            }
        }

        return $coupon;
    }

    public static function getTypes()
    {
        $res = [];
        foreach (Coupon::TYPES as $type => $name) {
            $res[] = [
                'type' => $type,
                'name' => $name
            ];
        }

        return $res;
    }
}

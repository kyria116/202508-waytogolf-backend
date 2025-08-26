<?php

namespace App\Services\ECPay\Payment\Ecpg;

use App\Models\Reservation;
use Exception;

class PaymentValidator
{

    /**
     * 驗證是否可以建立綠界訂單
     *
     * @param Reservation $reservation
     * @return bool
     */
    public static function validCreateOrder(Reservation $reservation)
    {
     
        switch ($reservation->state) {
            case Reservation::STATE_CANCELED:
                throw new Exception("預約單已取消，無須付款");
            case Reservation::STATE_COMPLETED:
                throw new Exception("預約單已完成，無須付款");
            case Reservation::STATE_PAID:
                throw new Exception("預約單已付款完成");
            default:
                # code...
                break;
        }

        if (empty($reservation->totalamount)) {
            //避免訂單出現：The parameter [TotalAmount] Incorrect format 錯誤代碼: 5100011  
            throw new Exception("總金額不得為 0 才能執行");
        }
        return true;
    }
}

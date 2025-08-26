<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReservationPaymentLog extends Model
{
    use HasFactory;

    const PAYTYPE_CASH = 'cash';
    const PAYTYPE_CREDITCARD = 'creditcard';
    const PAYTYPE_TOPUP = 'topup';
   
    
    const PROVIDER_ECPAY = 'ecpay';

    const STATE_SUCCESS = 'success';
    const STATE_FAIL = 'fail';
    const STATE_UNPAID = 'unpaid';

    const ACTION_REFUND = '退款';
    const ACTION_PAID = '付款';

    const FIELD_SERIALNO = 'serialno';
    const FIELD_ACTION = 'action';
    const FIELD_SALESAMOUNTDIFF = 'salesamountdiff';            // 銷貨總額(差額)
    const FIELD_SALESAMOUNTREMAINING = 'salesamountremaining'; // 銷貨總額(餘額)
    const FIELD_PROVIDERTOKEN = 'providertoken';
    const FIELD_PROVIDERTOKENEXPIREDATE = 'providertokenexpiredate';
    const FIELD_PAYTYPE = 'paytype';
    const FIELD_PAYTYPEPROVIDER = 'paytypeprovider';
    const FIELD_PAYLOAD = 'payload';
    const FIELD_RECEIVEDAMOUNTDIFF = 'receivedamountdiff'; //  '已收金額(差額)'
    const FIELD_RECEIVEDAMOUNTREMAINING = 'receivedamountremaining'; //已收金額(餘額)
    const FIELD_ACCOUNTSRECEIVABLE = 'accountsreceivable';
    const FIELD_PROVIDERTRADENO = 'providertradeno';
    const FIELD_RESERVATION_ID = 'reservation_id';
    const FIELD_DATE = 'date';
    const FIELD_USER_ID = 'user_id';
    const FIELD_STATE = 'state';

    protected $fillable = [
        self::FIELD_SERIALNO,
        self::FIELD_ACTION,
        self::FIELD_SALESAMOUNTDIFF,
        self::FIELD_SALESAMOUNTREMAINING,
        self::FIELD_PROVIDERTOKEN,
        self::FIELD_PROVIDERTOKENEXPIREDATE,
        self::FIELD_PAYTYPE,
        self::FIELD_PAYTYPEPROVIDER,
        self::FIELD_PAYLOAD,
        self::FIELD_RECEIVEDAMOUNTDIFF,
        self::FIELD_RECEIVEDAMOUNTREMAINING,
        self::FIELD_ACCOUNTSRECEIVABLE,
        self::FIELD_PROVIDERTRADENO,
        self::FIELD_RESERVATION_ID,
        self::FIELD_DATE,
        self::FIELD_USER_ID,
    ];

    public function reservation()
    {
        return $this->belongsTo(Reservation::class);
    }
}

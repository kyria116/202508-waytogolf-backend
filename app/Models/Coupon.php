<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    use HasFactory;

    const TABLE_NAME = 'coupons';

    const TYPE_FREE = 'free';
    /**
     * 折扣優惠
     */
    const TYPE_DISCOUNT = 'discount';

    /**
     * 折抵時數
     */
    const TYPE_HOURS_OFF = 'hours_off';

    /**
     * 折價優惠
     */
    const TYPE_PRICE_OFF = 'price_off';

    const TYPES = [
        self::TYPE_FREE => '整單免費',
        self::TYPE_DISCOUNT => '折扣優惠',
        self::TYPE_HOURS_OFF => '折抵時數',
        self::TYPE_PRICE_OFF => '折價優惠'
    ];

    const FIELD_CODE = 'code';
    const FIELD_TYPE = 'type';
    const FIELD_DISCOUNTRATE = 'discountrate';
    const FIELD_DISCOUNTAMOUNT = 'discountamount';
    const FIELD_DISCOUNTHOURS = 'discounthours';
    const FIELD_USAGELIMIT = 'usagelimit';
    const FIELD_ISPERMANENT = 'ispermanent';
    const FIELD_STARTDATE = 'startdate';
    const FIELD_ENDDATE = 'enddate';
    const FIELD_ISPHONEBOUND = 'isphonebound';
    const FIELD_DESCRIPTION = 'description';

    protected $fillable = [
        self::FIELD_CODE, // 折扣代碼
        self::FIELD_TYPE, // 折扣類型
        self::FIELD_DISCOUNTRATE, // 折扣%
        self::FIELD_DISCOUNTAMOUNT, // 折扣優惠 (當 type = price_off 的時候才會填)
        self::FIELD_DISCOUNTHOURS, // 折抵時數
        self::FIELD_USAGELIMIT, // 使用上限，null 為無限次
        self::FIELD_ISPERMANENT, // 是否永久有效
        self::FIELD_STARTDATE,
        self::FIELD_ENDDATE,
        self::FIELD_ISPHONEBOUND, // 是否綁定手機
        self::FIELD_DESCRIPTION,
    ];


    public function fairwaytypes()
    {
        return $this->hasMany(CouponFairwayType::class);
    }
}

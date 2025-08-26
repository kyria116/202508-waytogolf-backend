<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReservationItem extends Model
{
    use HasFactory;

    // 定義常數
    const FIELD_RESERVATION_ID = 'reservation_id';
    const FIELD_FAIRWAY_ID = 'fairway_id';
    const FIELD_DESCRIPTION = 'description';
    const FIELD_PRICE = 'price';
    const FIELD_PERPERSONFEE = 'perpersonfee';
    const FIELD_GIFTEDBALLS = 'giftedballs';

    const FIELD_TOTALGIFTEDBALLS = 'totalgiftedballs';
    const FIELD_NUMBEROFPEOPLE = 'numberofpeople';
    const FIELD_TOTALFAIRWAYFEE = 'totalfairwayfee';
    const FIELD_TOTALPERPERSONFEE = 'totalperpersonfee';
    const FIELD_SUBTOTAL = 'subtotal';

    // QRLock 欄位
    const FIELD_QRLOCKBOOK = 'qrlockbook';
    const FIELD_QRLOCKPASSWORD = 'qrlockpassword';
    const FIELD_QRLOCKQRCODE = 'qrlockqrcode';

    // 使用常數填充 $fillable
    protected $fillable = [
        self::FIELD_RESERVATION_ID,
        self::FIELD_FAIRWAY_ID,
        self::FIELD_DESCRIPTION,
        self::FIELD_PRICE,
        self::FIELD_PERPERSONFEE,
        self::FIELD_GIFTEDBALLS,
        self::FIELD_NUMBEROFPEOPLE,
        self::FIELD_TOTALGIFTEDBALLS,
        self::FIELD_TOTALFAIRWAYFEE,
        self::FIELD_TOTALPERPERSONFEE,
        self::FIELD_SUBTOTAL
    ];

    public function fairway(){

        return $this->belongsTo(Fairway::class)->withTrashed();
    }
}

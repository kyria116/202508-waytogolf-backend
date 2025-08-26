<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MemberTopupLog extends Model
{
    use HasFactory;

    const ACTION_TOPUP = 'topup';      // 儲值
    const ACTION_DEDUCT = 'deduct';    // 扣儲值
    const ACTION_ROLLBACK = 'rollback'; // 取消使用還原

    const FIELD_ACTION ='action';
    const FIELD_MEMBERTOPUP_ID = 'membertopup_id';
    const FIELD_RESERVATION_ID= 'reservation_id';
    const FIELD_SERIALNO = 'serialno';
    const FIELD_DESCRIPTION = 'description';
    const FIELD_CREATEDUSER_ID = 'createduser_id';
    protected $fillable = [
        self::FIELD_SERIALNO,
        self::FIELD_MEMBERTOPUP_ID,
        self::FIELD_RESERVATION_ID,
        'member_id',
        'action', // 增或減
        'description',
        'amount',
        'balanceamountbefore',
        'balanceamountafter',
        self::FIELD_CREATEDUSER_ID
    ];

    function reservation()
    {
        return $this->belongsTo(Reservation::class);
    }

    function membertopup(){
        return $this->belongsTo(MemberTopup::class,self::FIELD_MEMBERTOPUP_ID);
    }
}

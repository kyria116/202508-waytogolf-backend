<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MemberTopup extends Model
{
    use HasFactory, SoftDeletes;

    const REFERTYPE = 'member_topups';

    const FIELD_MEMBERTOPUPPLAN_ID = 'membertopupplan_id';
    const FIELD_MEMBER_ID = 'member_id';
    const FIELD_CODE = 'code';
    const FIELD_STOREDAMOUNT = 'storedamount';
    const FIELD_BALANCEAMOUNT = 'balanceamount';
    const FIELD_STARTDATE = 'startdate';
    const FIELD_ENDDATE = 'enddate';
    const FIELD_CREATEDUSER_ID = 'createduser_id';
    const FIELD_CREATED_AT = 'created_at';

    protected $fillable = [
        'membertopupplan_id',
        'member_id',
        'code',
        'storedamount',
        'balanceamount',
        'startdate',
        'enddate',
        'createduser_id'
    ];

    function membertopupplan()
    {
        return $this->belongsTo(MemberTopupPlan::class, self::FIELD_MEMBERTOPUPPLAN_ID);
    }

    function member()
    {
        return $this->belongsTo(Member::class, self::FIELD_MEMBER_ID);
    }

    function logs()
    {
        return $this->hasMany(MemberTopupLog::class, MemberTopupLog::FIELD_MEMBERTOPUP_ID);
    }
}

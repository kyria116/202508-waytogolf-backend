<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CouponFairwayType extends Model
{
    use HasFactory;


    const FIELD_COUPON_ID = 'coupon_id';
    const FIELD_FAIRWAYTYPE_ID = 'fairwaytype_id';

    protected $fillable=[
        self::FIELD_COUPON_ID,
        self::FIELD_FAIRWAYTYPE_ID
    ];

    public function fairwaytype(){
        return $this->belongsTo(FairwayType::class)->withTrashed();
    }
}

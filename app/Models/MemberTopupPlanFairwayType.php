<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MemberTopupPlanFairwayType extends Model
{
    use HasFactory;

    const FIELD_FAIRWAYTYPE_ID = 'fairwaytype_id';
    const FIELD_PLAN_ID = 'membertopupplan_id';

    protected $fillable = [
        'fairwaytype_id',
        'membertopupplan_id'
    ];

    public function fairwaytype(){
        return $this->belongsTo(FairwayType::class)->withTrashed();
    }
}

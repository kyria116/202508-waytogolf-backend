<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MemberTopupPlan extends Model
{
    use HasFactory;

    const TABLE_NAME = 'member_topup_plans';
    const FIELD_NAME = 'name';
    const FIELD_AMOUNT = 'amount';
    const FIELD_DISCOUNT = 'discount';
    const FIELD_DESCRIPTION = 'description';

    protected $fillable = [
        'name',
        'amount',
        'discount',
        'description'
    ];

    public function fairwaytypes()
    {
        return $this->hasMany(MemberTopupPlanFairwayType::class, 'membertopupplan_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FairwayType extends Model
{
    use HasFactory,SoftDeletes;

    const IMAGE_PATH = 'fairwaytypes/photo';

    const TABLE_NAME = 'fairway_types';

    const FIELD_NAME = 'name';
    const FIELD_DESCRIPTION = 'description';
    const FIELD_USAGEPOLICY = 'usagepolicy';
    const FIELD_PRICE = 'price';
    const FIELD_ONLINERESERVEENABLED = 'onlinereserveenabled';
    const FIELD_FREEPERPERSONFEENUMBEROFPEOPLE = 'freeperpersonfeenumberofpeople';
    const FIELD_SUGGESTEDPEOPLE = 'suggestedpeople';
    const FIELD_PERPERSONFEE = 'perpersonfee';
    const FIELD_GIFTEDBALLS = 'giftedballs';

    const FIELD_FILEPATH = 'filepath';
    const FIELD_CONTENTTYPE = 'contenttype';

    protected $fillable = [
        self::FIELD_NAME,
        self::FIELD_DESCRIPTION,
        self::FIELD_USAGEPOLICY,
        self::FIELD_PRICE,
        self::FIELD_ONLINERESERVEENABLED, //是否開啟線上預約
        self::FIELD_FREEPERPERSONFEENUMBEROFPEOPLE, // 免人頭費人數
        self::FIELD_SUGGESTEDPEOPLE,
        self::FIELD_PERPERSONFEE,
        self::FIELD_GIFTEDBALLS, // 每小時贈送球數
        self::FIELD_FILEPATH,
        self::FIELD_CONTENTTYPE
    ];


    /**
     * 只取可開放線上預約的分類
     *
     * @param [type] $query
     * @return void
     */
    public function scopeOfFront(Builder $query)
    {

        return $query->where(self::FIELD_ONLINERESERVEENABLED, 1);
    }
}

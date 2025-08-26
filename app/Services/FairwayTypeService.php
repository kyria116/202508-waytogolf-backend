<?php

namespace App\Services;

use App\Models\FairwayType;

class FairwayTypeService
{


    /**
     * 取得名稱顯示
     *
     * @param int[] $ids
     * @return string
     */
    public static function getNames($ids)
    {
        $names = FairwayType::whereIn('id', $ids)->pluck(FairwayType::FIELD_NAME)->toArray();
        if (empty($names)) {
            return "未知球道";
        }
        return implode(",", $names);
    }
}

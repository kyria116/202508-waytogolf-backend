<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Fairway extends Model
{
    // 有些已經 disable 但之前有預約單，為了保持關聯，所以要用軟刪除
    use HasFactory, SoftDeletes;

    const FIELD_NUMBER = 'number';
    const FIELD_FAIRWAYTYPE_ID = 'fairwaytype_id';
    const FIELD_FLOOR_ID = 'floor_id';

    protected $fillable = [
        self::FIELD_NUMBER,
        self::FIELD_FAIRWAYTYPE_ID,
        self::FIELD_FLOOR_ID
    ];

    public function fairwaytype()
    {

        return $this->belongsTo(FairwayType::class, self::FIELD_FAIRWAYTYPE_ID)->withTrashed();
    }

    public function floor()
    {
        return $this->belongsTo(Floor::class);
    }
}

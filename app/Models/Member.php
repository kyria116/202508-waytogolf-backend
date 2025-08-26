<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Member extends Model
{
    use HasFactory;

    const TABLE_NAME = 'members';
    const SEARCH_TOPUPCODE = 'topupcode';

    const FIELD_NAME = 'name';
    const FIELD_EMAIL = 'email';
    const FIELD_CELLPHONE = 'cellphone';
    const FIELD_CREATED_AT = 'created_at';

    protected $fillable = [
        self::FIELD_NAME,
        self::FIELD_CELLPHONE,
        self::FIELD_EMAIL
    ];

    function membertopups()
    {
        return $this->hasMany(MemberTopup::class, MemberTopup::FIELD_MEMBER_ID);
    }

    function scopeOfNameLike($query, $name)
    {

        if (empty($name)) {
            return $query;
        }

        return $query->where(self::FIELD_NAME, 'like', '%' . $name . '%');
    }

    function scopeOfCellphoneLike($query, $cellphone)
    {

        if (empty($cellphone)) {
            return $query;
        }

        return $query->where(self::FIELD_CELLPHONE, 'like', '%' . $cellphone . '%');
    }
}

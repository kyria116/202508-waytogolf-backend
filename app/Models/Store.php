<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Store extends Model
{
    use HasFactory;

    const DEFAULT_STORE_ID = 1;

    const FIELD_NAME = 'name';
    const FIELD_TAXIDNUMBER = 'taxidnumber';
    const FIELD_EMAIL = 'email';
    const FIELD_CONTACT = 'contact';
    const FIELD_CONTACTTEL = 'contacttel';
    const FIELD_ADDRESS = 'address';
    const FIELD_RENTINTERVALHOURS = 'rentintervalhours';
    const FIELD_RENTMINHOURS = 'rentminhours';
    const FIELD_RENTMAXHOURS = 'rentmaxhours';
    const FIELD_TERMOFSERVICE = 'termofservice';
    const FIELD_WEEKDAYSTARTTIME = 'weekdaystarttime';
    const FIELD_WEEKDAYENDTIME = 'weekdayendtime';
    const FIELD_HOLIDAYSTARTTIME = 'holidaystarttime';
    const FIELD_HOLIDAYENDTIME = 'holidayendtime';
    const FIELD_OPENTIMEDESC='opentimedesc';
    const FIELD_USAGEPOLICY = "usagepolicy";
    const FIELD_LINELINK = 'linelink';
    const FIELD_FACEBOOKLINK = 'facebooklink';
    const FIELD_INSTAGRAMLINK = 'instagramlink';
    const FIELD_YOUTUBELINK = 'youtubelink';
    protected $fillable = [
        self::FIELD_NAME,
        self::FIELD_TAXIDNUMBER,
        self::FIELD_EMAIL,
        self::FIELD_CONTACT,
        self::FIELD_CONTACTTEL,
        self::FIELD_ADDRESS,
        self::FIELD_RENTINTERVALHOURS,
        self::FIELD_RENTMINHOURS,
        self::FIELD_RENTMAXHOURS,
        self::FIELD_TERMOFSERVICE,
        self::FIELD_WEEKDAYSTARTTIME,
        self::FIELD_WEEKDAYENDTIME,
        self::FIELD_HOLIDAYSTARTTIME,
        self::FIELD_HOLIDAYENDTIME,
        self::FIELD_OPENTIMEDESC,
        self::FIELD_USAGEPOLICY,
        self::FIELD_LINELINK,
        self::FIELD_FACEBOOKLINK,
        self::FIELD_INSTAGRAMLINK,
        self::FIELD_YOUTUBELINK,
    ];
}

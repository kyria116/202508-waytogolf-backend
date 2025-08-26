<?php

namespace App\Services\SMS\Cresclab;

class Config
{

    public static function getAccessToken()
    {
        return config('services.cresclab.access_token');
    }

    public static function getPushSmsUrl()
    {
        return config('services.cresclab.push_sms_url');
    }

    public static function getPnpSettingId()
    {
        return config('services.cresclab.pnp_setting_id');
    }
}

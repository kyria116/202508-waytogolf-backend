<?php

namespace App\Services\QRLock;

class Config
{



    const ERROR_KEY_ERRKEY = 'errKEY';
    const ERROR_KEY_ERRQR = 'errQR';
    const ERROR_KEY_ERRDATA = 'errDATA';

    public static function getDomain()
    {
        return config('services.miezo.qrlock_domain');
    }

    public static function getKey()
    {
        return config('services.miezo.qrlock_key');
    }



    public static function getMessageByErrorKey($errorKey)
    {

        switch ($errorKey) {
            case self::ERROR_KEY_ERRKEY:
                return "無效金鑰";
            case self::ERROR_KEY_ERRQR:
                return "無效QRID";
            case self::ERROR_KEY_ERRDATA:
                return "查無此單號";
            default:
                return "未知的錯誤，錯誤代碼：" . $errorKey;
        }
    }
}

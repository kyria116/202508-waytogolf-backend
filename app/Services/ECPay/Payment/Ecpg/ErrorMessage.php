<?php

namespace App\Services\ECPay\Payment\Ecpg;

/**
 * 綠界信用卡付款常見錯誤訊息
 */
class ErrorMessage
{

    const CODE_FORMAT = '5100011';

    public static function getMessage($errorCode, $orgMessage)
    {

        // 因為目前綠界沒有立即點擊3D驗證URL，後續無法再針對同一筆訂單預約單付款，所以需要請他重新預約
        $msg = [
            self::CODE_FORMAT=>'資料格式錯誤',
            // Payment data has expired.
            '5100008' =>'付款資料已過期，請重新付款',
            // 5100012 The parameter [MerchantTradeNo] cannot be repeated.
            '5100012' => '付款資料已過期，請重新付款', // 目前就算回傳此訊息也可以重新產生一筆 payment_log 重新付款，所以不需要顯示 '預約單已經綁定信用卡，請重新預約'
            // Pay Fail.
            '10100058' => '付款失敗，請重新付款',
            // Different from the [MerchantTradeNo] sent in GetTokenbyTrade API
            '5100079'=>'付款資料已過期，請重新付款'
        ];

        return isset($msg[$errorCode]) ? $msg[$errorCode] :  $orgMessage;
    }
}

<?php

namespace App\Services\ECPay\Receipt;

class ReceiptConst
{

    /**
     * 錯誤代碼： 無法連接遠端 Server
     */
    const ERRORCODE_SYNC_SERVER_CONNECT_FAIL = -1599;

    /**
     * 錯誤代碼： 資料驗證失敗
     */
    const ERRORCODE_POST_DATA_INVALID = -1600;

    /**
     * 錯誤代碼： 遠端同步失敗
     */
    const ERRORCODE_SYNC_RESPONSE_ERROR = -1601;

    /**
     * 錯誤代碼： 查無可使用字軌或發票號碼
     */
    const ERRORCODE_SYNC_NO_NUMBER = -1602;

    /**
     * 錯誤代碼： 產生壓碼的 IV 或 Key 錯誤
     */
    const ERRORCODE_SYNC_AUTH_FAILD = -1603;


}

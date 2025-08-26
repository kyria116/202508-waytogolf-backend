<?php
namespace App\Exceptions;

use Exception;

class ReservationException extends Exception
{
    // 錯誤碼常數定義
    const ERROR_SYSTEM_BUSY = 1001;           // 系統繁忙
    const ERROR_FAIRWAY_OCCUPIED = 1002;      // 球道已被預約
    const ERROR_VALIDATION_FAILED = 1003;    // 驗證失敗
    const ERROR_GENERAL = 1000;              // 一般預約錯誤

    protected $errorCode;
    protected $statusCode;
    protected $suggestion;

    public function __construct($message = "", $errorCode = null, $statusCode = 400, $suggestion = null)
    {
        parent::__construct($message);
        $this->errorCode = $errorCode;
        $this->statusCode = $statusCode;
        $this->suggestion = $suggestion;
    }

    public function getErrorCode()
    {
        return $this->errorCode;
    }

    public function getStatusCode()
    {
        return $this->statusCode;
    }

    public function getSuggestion()
    {
        return $this->suggestion;
    }

    /**
     * 系統繁忙異常
     */
    public static function systemBusy($message = "預約失敗，系統繁忙請稍後再試")
    {
        return new static($message, self::ERROR_SYSTEM_BUSY, 503, '請等待幾秒後重新預約');
    }

    /**
     * 球道已被預約異常
     */
    public static function fairwayOccupied($message)
    {
        return new static($message, self::ERROR_FAIRWAY_OCCUPIED, 409, '請選擇其他時段或球道');
    }

    /**
     * 驗證失敗異常
     */
    public static function validationFailed($message)
    {
        return new static($message, self::ERROR_VALIDATION_FAILED, 422, '請檢查輸入資料');
    }

    /**
     * 一般預約錯誤
     */
    public static function generalError($message)
    {
        return new static($message, self::ERROR_GENERAL, 400);
    }
}
<?php

namespace App\Services\ECPay\Payment\Ecpg;

use App\Models\Payment;
use App\Models\ReservationPaymentLog;
use App\Services\ECPay\AesCrypter;
use App\Services\ECPay\ECPayException;
use App\Services\ReservationService;
use Exception;
use Illuminate\Support\Facades\Log;

/**
 * 信用卡付款：步驟 4. 將綠界的付款結果，儲存到本系統(由綠界自動 POST 給我們)
 */
class OrderResult
{

    private $ecPayOrderResult = null;
    private $payload = null;
    private $logDefaultMsg = null;

    function __construct(array $ecPayOrderResult, $referType, $referSerialno, $referId)
    {
        $this->ecPayOrderResult = $ecPayOrderResult;
        // 解密 Data 參數內容
        $szHashKey = config('services.ecpay.merchant_creditcard_hash_key'); //ECPAY_MERCHANT_HASH_KEY;
        $szHashIV = config('services.ecpay.merchant_creditcard_hash_iv');
        $oCrypter = new AesCrypter($szHashKey, $szHashIV);
        $dataDec = $oCrypter->Decrypt($this->ecPayOrderResult['Data']);
        $this->payload = json_decode($dataDec, true);
        Log::info('綠界信用卡付款回傳值解密結果：', $this->payload);
        $this->logDefaultMsg = "{$referType}：{$referSerialno}(ID：{$referId})";
    }



    function getPayload()
    {
        try {

            $tradeStatus = $this->payload['OrderInfo']['TradeStatus'];

            if (isset($this->payload["RtnCode"])) {
                if ($this->payload["RtnCode"] === 1 && $tradeStatus == 1) {
                    Log::info($this->logDefaultMsg . " 付款成功");

                    return $this->payload;
                } else {
                    throw new Exception($this->payload["RtnMsg"] . '，交易狀態：' . $tradeStatus, $this->payload["RtnCode"]);
                }
            } else {
                throw new Exception("Data未含有RtnCode");
            }
        } catch (\Throwable $th) {

            $failReason = ErrorMessage::getMessage($th->getCode(), $th->getMessage());
            $funcFailName = "付款失敗，原因：" . $failReason;
            Log::error("{$this->logDefaultMsg} {$funcFailName} 原始訊息：" . $th->getMessage() . " 錯誤代碼: " . $th->getCode());
            throw new ECPayException($funcFailName, $th->getCode());
        }
    }
}

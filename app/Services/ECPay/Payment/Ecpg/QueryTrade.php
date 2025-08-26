<?php

namespace App\Services\ECPay\Payment\Ecpg;

use App\Services\ECPay\FactoryService;
use Ecpay\Sdk\Factories\Factory;
use Exception;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Log;

/**
 * 查詢綠界訂單
 */
class QueryTrade extends FactoryService
{

    private $url = null;

    // Canceled:此筆交易已取消
    // Unauthorized:銀行未授權完成
    // Authorized:銀行已完成授權

    /**
     * Canceled:此筆交易已取消
     */
    const STATUS_CANCELED = 'Canceled';
    /**
     * Unauthorized:銀行未授權完成
     */
    const STATUS_UNAUTHORIZED = 'Unauthorized';
    /**
     * Authorized:銀行已完成授權
     */
    const STATUS_AUTHORIZED = 'Authorized';

    // 若有關帳明細交易，狀態回傳值如下
    /**
     * To be captured:要關帳
     */
    const STATUS_TO_BE_CAPTURED = 'To be captured';

    /**
     * Captured:已關帳
     */
    const STATUS_CAPTURED = 'Captured';

    /**
     *  Operation canceled:操作取消
     */
    const STATUS_OPERATION_CANCELED = 'Operation canceled';

    function __construct()
    {
        parent::__construct(FactoryService::TYPE_PAYMENT);

        if (App::environment('production')) {
            // The environment is production
            $this->url = "https://ecpayment.ecpay.com.tw/1.0.0/CreditDetail/QueryTrade";
        }else{
            $this->url = "https://ecpayment-stage.ecpay.com.tw/1.0.0/CreditDetail/QueryTrade";
        }

        // $this->merchantId = config('services.ecpay.merchant_id_for_creditcard'); //ECPAY_MERCHANT_ID;
        // $this->hashIV =  config('services.ecpay.merchant_creditcard_hash_iv');
        // $this->hashKey = config('services.ecpay.merchant_creditcard_hash_key');

        // $factory = new Factory([
        //     'hashKey' => $this->hashKey,
        //     'hashIv' => $this->hashIV,
        // ]);
        // $this->postService = $factory->create('PostWithAesJsonResponseService');
    }

    /**
     * 取得商家訂單
     *
     * @param string $merchantTradeNo 特店交易編號
     * @return {
    "RtnMsg": "",
    "RtnValue": {
        "TradeID ": 245678,
        "Amount ":100,
        "ClsAmt ": 100,
        "AuthTime": "2018/09/25 14:59:54",
        "Status": "To be captured"
    },
     "CloseData": [{
        "Status": "To be captured",
        "Amount":  100,
           "DateTime" :"2018/09/26 14:59:54"
        }]
    }
     */
    function query($merchantTradeNo)
    {

        $data = [
            'PlatformID' => null,
            'MerchantID' => $this->merchantId,
            'MerchantTradeNo' => $merchantTradeNo,
        ];

        return $this->_post($this->url, $data);
        // 抓 State 
    }

    /**
     * 送出到綠界
     * @return array
     * 
    {
    "RtnMsg": "",
    "RtnValue": {
        "TradeID ": 245678,
        "Amount ":100,
        "ClsAmt ": 100,
        "AuthTime": "2018/09/25 14:59:54",
        "Status": "To be captured"
    },
     "CloseData": [{
        "Status": "To be captured",
        "Amount":  100,
           "DateTime" :"2018/09/26 14:59:54"
        }]
    }
     * @throws Exception
     */
    private function _post($url, $data)
    {
        try {

            // 送出
            $response = $this->post($data, $url);
            //  取得回傳資料
            Log::info("取得綠界的預約單 payment_logs( " . $data['MerchantTradeNo'] . ") 結果: ", $response);
           
            return $response;
        } catch (Exception $exc) {

            // 找發生錯誤的 function 判斷為何種失敗
            $trace = $exc->getTrace();
            $errorCode = $exc->getCode();
            throw new Exception($exc->getMessage() . " 錯誤代碼 (" . $exc->getCode() . ")", $errorCode);
        }
    }
}

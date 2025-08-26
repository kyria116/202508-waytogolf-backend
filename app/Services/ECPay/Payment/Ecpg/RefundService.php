<?php

namespace App\Services\ECPay\Payment\Ecpg;

use App\Services\ECPay\FactoryService;
use Exception;
use Illuminate\Support\Facades\App;

class RefundService extends FactoryService
{
    private $url = null;
    /**
     * 關帳：要對訂單做關帳
     */
    const ACTION_CLOSE = 'C';
    /**
     * 退刷：在系統關帳或自行關帳後，可修改訂單金額。
     */
    const ACTION_R = 'R';
    /**
     * 取消：可用於取消關帳，訂單將會回復到前一個的狀態。
     */
    const ACTION_E = 'E';
    /**
     * 放棄：適用在關帳前放棄此筆交易，不做請款。
     */
    const ACTION_N = 'N';

    public function __construct()
    {
        parent::__construct(FactoryService::TYPE_PAYMENT);

        if (App::environment('production')) {
            // The environment is production
            $this->url = "https://ecpayment.ecpay.com.tw/1.0.0/Credit/DoAction";
        } else {
            // 信用卡退款沒有測試環境：因無法提供實際授權，故無法使用此API
            $this->url = "https://ecpayment.ecpay.com.tw/1.0.0/Credit/DoAction";
        }
    }

    /**
     * 退款
     *
     * @param string $merchantTradeNo 特店交易編號
     * @param string $tradeNo 綠界交易編號
     * @param int $totalamount 退款金額
     * @param boolean $fullRefund 是否全額退款
     * @return void
     */
    public function refund($merchantTradeNo, $tradeNo, $totalamount, $fullRefund = true)
    {

        if (!App::environment('production')) {
            throw new Exception("測試環境不支援退款");
        }
        
        // { "RtnMsg": "", 
        // "RtnValue": { 
        // "TradeID ": 245678, "Amount ":100, "ClsAmt ": 100, "AuthTime": "2018/09/25 14:59:54",
        //  "Status": "To be captured" }, "CloseData": [{ "Status": "To be captured", "Amount": 100, "DateTime" :"2018/09/26 14:59:54" }] }
        $queryTrade = new QueryTrade();
        $trade = $queryTrade->query($merchantTradeNo);
        $tradeRtnValue = $trade['RtnValue'];
        $tradeStatus = $trade['RtnValue']['Status'];

        if (!$tradeRtnValue) {
            return false;
        }

        // 情境/狀態	|已授權	 | 要關帳	| 已關帳
        // 全額退刷	    |    N	 | E→N	   | R

        $actions = [];
        switch ($tradeStatus) {
            // 若未有關帳明細交易，狀態回傳值如下--------
            case QueryTrade::STATUS_CANCELED: // Canceled:此筆交易已取消
                break;
            case QueryTrade::STATUS_UNAUTHORIZED:  // Unauthorized:銀行未授權完成
                break;
            case QueryTrade::STATUS_AUTHORIZED: // Authorized:銀行已完成授權
                // 若訂單狀態為已授權時，呼叫信用卡請退款API，執行放棄交易 (Action=N)釋放信用卡佔額。
                $actions = [self::ACTION_N];
                break;
            // 若有關帳明細交易，狀態回傳值如下-----------
            case QueryTrade::STATUS_TO_BE_CAPTURED: // To be captured:要關帳
                // 若訂單狀態為要關帳時，呼叫信用卡請退款API，先執行取消，接著進行放棄。
                // i. 全額退款: 先執行[取消] (Action=E)，接著進行[放棄] (Action=N)。
                // ii. 部份退款: 執行[退刷] (Action=R)。
                if ($fullRefund === true) {
                    $actions = [self::ACTION_E, self::ACTION_N];
                } else {
                    $actions = [self::ACTION_R];
                }
                break;
            case QueryTrade::STATUS_CAPTURED: // Captured:已關帳
                // 若訂單狀態為已關帳時，呼叫信用卡請退款API，執行退刷。
                // 執行[退刷] (Action=R)。
                $actions = [self::ACTION_R];
                break;
            case QueryTrade::STATUS_OPERATION_CANCELED: // Operation canceled:操作取消
                break;
            default:
                # code...
                break;
        }

        if (empty($actions)) {
            return true;
        }

        // 執行退款
        foreach ($actions as $action) {

            // {
            //     "MerchantID": "3002607",
            //     "MerchantTradeNo": "20180914001",
            //     "TradeNo": "1809261503338172",
            //     "Action": "C",
            //     "TotalAmount": 100
            // }

            $data = [
                'PlatformID' => null,
                'MerchantID' => $this->merchantId,
                'MerchantTradeNo' => $merchantTradeNo,
                'TradeNo' => $tradeNo,
                'Action' => $action, // 由 ecpay trade 的 Status 決定 
                "TotalAmount" => $totalamount
            ];

            //  {
            // "RtnCode": 1,    //  RtnCode  交易狀態 1 代表 API 執行成功，其餘代碼均為失敗，失敗代碼請參考交易訊息代碼表。
            // "RtnMsg": "Success",
            // "MerchantID": "1234567890",
            // "MerchantTradeNo": "20180914001",
            // "TradeNo": "1809261503338172"
            // }
            $resData = $this->_post($data);
        }

        return true;
    }


    /**
     * 送出到綠界
     * @return array
     * 
     * @throws Exception
     */
    private function _post($data)
    {
        try {

            // 送出
            $data = $this->post($data, $this->url);

            //  取得回傳資料

            if ($data['RtnCode'] != 1) {
                $errorCode = $data['RtnCode'];
                throw new Exception($data['RtnMsg'] . " 錯誤代碼 ( " . $errorCode . " )", $errorCode);
            }

            return $data;
        } catch (Exception $exc) {

            // 找發生錯誤的 function 判斷為何種失敗
            $errorCode = $exc->getCode();
            throw new Exception($exc->getMessage() . " 錯誤代碼 (" . $exc->getCode() . ")", $errorCode);
        }
    }
}

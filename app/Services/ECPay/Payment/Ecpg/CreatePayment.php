<?php

namespace App\Services\ECPay\Payment\Ecpg;

use App\Models\Reservation;
use App\Services\ECPay\FactoryService;
use App\Services\PaymentService;
use Exception;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Log;

/**
 * 信用卡付款：步驟3. 建立綠界付款
 */
class CreatePayment extends FactoryService
{

    private $reservation = null;
    private $payToken = null;
    private $paymentService = null;
    private $paymentLog = null;
    private $paymentLogSerialno = null;
    private $logDefaultMsg = null;
    private $url = null;

    /**
     * 初始化
     *
     * @param string $payToken 
     * @param string $referType 單據類型
     * @param string $referSerialno 單據編號
     * @param int $referId 單據 ID
     * @param string $paymentLogSerialno 付款紀錄編號
     * @param int $paymentLogId 付款紀錄 ID
     * 
     */
    public function __construct($payToken, $referType, $referSerialno, $referId, $paymentLogSerialno, $paymentLogId)
    {
        parent::__construct(FactoryService::TYPE_PAYMENT);

        if (App::environment('production')) {
            // The environment is production
            $this->url = "https://ecpg.ecpay.com.tw/Merchant/CreatePayment";
        } else {
            $this->url = "https://ecpg-stage.ecpay.com.tw/Merchant/CreatePayment";
        }

        // $this->reservation = $reservationInfo;
        $this->payToken = $payToken;
        $this->paymentLogSerialno = $paymentLogSerialno;
        // $this->paymentService = new PaymentService();
        // $this->paymentLog = $this->paymentService->getLogLastUnPaid($this->reservation);
        $this->logDefaultMsg = "建立信用卡交易 > {$referType}：{$referSerialno}(ID：{$referId}) 取得最新付款單：{$paymentLogSerialno} (ID： {$paymentLogId}) paytoken: {$this->payToken}";

        Log::info($this->logDefaultMsg);
    }

    function create()
    {
        $systemError = null;

        try {
            //介接資訊
            Log::info('merchant_create_payment_url: ' . $this->url);
            Log::info('merchant_id: ' . $this->merchantId);

            $data = [
                "MerchantID" => $this->merchantId,
                "PayToken" => $this->payToken,
                "MerchantTradeNo" => $this->paymentLogSerialno,
            ];

            $debug = false;
            $dataDec1 = $this->post($data, $this->url);
            if (isset($dataDec1["RtnCode"])) {
                $systemError = false;
                if ($dataDec1["RtnCode"] === 1) {
                    //印出Data解密結果
                    if ($debug) {
                        echo "成功<br>";
                    }
                    Log::info($this->logDefaultMsg . " 交易用連結：", $dataDec1);

                    $threeDInfo = $dataDec1['ThreeDInfo'];
                    return [
                        'code' => $dataDec1['RtnCode'],
                        'message' => '信用卡交易成功',
                        'redirect_url' => $threeDInfo['ThreeDURL'] ?? null
                    ];
                } else {

                    throw new Exception($dataDec1["RtnMsg"], $dataDec1["RtnCode"]);
                    // echo "失敗<br>";
                    // echo $DataDec, "<br>";
                }
            } else {
                throw new Exception("Data未含有RtnCode");
            }
        } catch (\Throwable $th) {
            // 5100008 Payment data has expired.
            $funcFailName = "建立信用卡交易失敗，原因：" . ErrorMessage::getMessage($th->getCode(), $th->getMessage());
            Log::error("{$this->logDefaultMsg} {$funcFailName} 原始訊息：" . $th->getMessage() . " 錯誤代碼: " . $th->getCode());
            if ($systemError === false) {
                throw new Exception($funcFailName, $th->getCode());
            } else {
                // Server error
                throw new Exception("系統發生錯誤，" . $funcFailName, $th->getCode());
            }
        }
    }
}

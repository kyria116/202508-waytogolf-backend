<?php

namespace App\Services\ECPay\Payment\Ecpg;

// use App\Models\Reservation;
// use App\Models\ReservationItem;
// use App\Models\User;
// use App\Rules\Cellphone;
use App\Services\ECPay\FactoryService;
use App\Services\ECPay\Payment\Ecpg\GetTokenByTrade\OrderInfoDTO;
// use App\Services\PaymentService;
use App\Services\ReservationInfo\CreditCardHolderInfo;
// use DateTime;
use Exception;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Log;

/**
 * 信用卡付款：步驟1. 取得廠商驗證碼 (不綁定信用卡)
 * 不綁定信用卡，取得廠商驗證碼
 */
class GetTokenByTrade extends FactoryService
{

    // private $reservation = null;
    private $data = [];
    // private $paymentService = null;
    // private $paymentLog = null;
    private $logDefaultMsg = null;
    private $url = null;
    // private $paymentLogDto = null;
    private $referType = null;
    private $referId = null;
    private $referSerialno = null;

    /**
     * 初始化
     *
     * @param string $referType 單據類型
     * @param string $referSerialno 單據編號
     * @param int $referId 單據 ID
     * @param string $referUrl 單據付款結果的 Root Url
     * @param OrderInfoDTO $paymentLogDto 訂單資訊
     * @param CreditCardHolderInfo $creditCardInfo 持卡人資訊
     * @param int $payuserId 綠界會員 ID
     */
    public function __construct($referType, $referSerialno,$referId, $referUrl, OrderInfoDTO $paymentLogDto, CreditCardHolderInfo $creditCardInfo, $payuserId = null)
    {

        parent::__construct(FactoryService::TYPE_PAYMENT);

        $this->referId = $referId;
        $this->referType = $referType;
        $this->referSerialno = $referSerialno;
        $this->paymentLogDto = $paymentLogDto;
        if (App::environment('production')) {
            // The environment is production
            $this->url = "https://ecpg.ecpay.com.tw/Merchant/GetTokenbyTrade";
        } else {
            $this->url = "https://ecpg-stage.ecpay.com.tw/Merchant/GetTokenbyTrade";
        }

        $szMerchantID = $this->merchantId; //ECPAY_MERCHANT_ID;
        // $reservationUrl = config('app.url') . '/api/reservations/' . $paymentLog->ID;
        // $reservationUrl = str_replace('//api', '/api', $reservationUrl);

        // save credit card info
        // $creditCardInfo->cardholderemail = $this->reservation->memberemail;
        // $creditCardInfo->cardmobilenumber = $this->reservation->membercellphone;
        // $creditCardInfo->cardholdername = $this->reservation->membername;

        // 建立付款單
        // $rItems = ReservationItem::where(ReservationItem::FIELD_RESERVATION_ID, $this->reservation->id)->get();
        // $itemNames = [];
        // foreach ($rItems as $item) {
        //     $itemNames[] = $item->fairway->fairwaytype->name . '- 編號 ' . $item->fairway->number;
        // }


        // $this->paymentService = new PaymentService();
        // $this->paymentLog = $this->paymentService->newLogByEcPay($this->reservation, $createdUser);
        $this->logDefaultMsg = "信用卡付款取得廠商驗證碼 > {$this->referType}：{$this->referSerialno}(ID：{$this->referId}) 付款單：" . $paymentLogDto->MerchantTradeNo . "(ID：" . $paymentLogDto->ID . ")";
        // $this->logDefaultMsg = "信用卡付款取得廠商驗證碼 > 預約單：" . $this->reservation->serialno . "(ID：" . $this->reservation->id . ") 付款單：" . $paymentLogDto->MerchantTradeNo . "(ID：" . $this->paymentLog->id . ")";
        // Log::info($this->logDefaultMsg . "建立完成");
        $rememberCard = 0;
        $this->data = [
            "MerchantID" => $szMerchantID,
            "RememberCard" => $rememberCard,
            "PaymentUIType" => 2, // 本次需求為不定期不定額
            "ChoosePaymentList" => "1", // 信用卡一次付清
            "OrderInfo" => $paymentLogDto->toArray(),
            // [
            //     "MerchantTradeDate" => date('Y/m/d H:i:s', (new DateTime($this->paymentLog->created_at))->getTimestamp()),
            //     "MerchantTradeNo" => $this->paymentLog->serialno,
            //     "TotalAmount" => $paymentLog->totalamount,
            //     "TradeDesc" => "信用卡交易",
            //     "ItemName" => implode("#", $itemNames),
            //     "ReturnURL" => $reservationUrl . '/pay-creditcard/background-confirm-result'  // "http://localhost:8078/PayReturnUrlPage.php" // 綁卡回傳結果
            // ],
            "CardInfo" => [
                "OrderResultURL" => $referUrl . '/pay-creditcard/confirm-result'  //"http://localhost:8078/PayOrderResultUrlPage.php"
                // "CreditInstallment" => "3,6,9,12" 目前沒分期
            ],
            "ConsumerInfo" => [
                "MerchantMemberID" => $payuserId,
                "Email" => $creditCardInfo->cardholderemail,
                "Phone" =>  $creditCardInfo->cardmobilenumber,
                "Name" =>  $creditCardInfo->cardholdername,
                "CountryCode" => $creditCardInfo->cardbillincountrycode,
                "Address" => $creditCardInfo->cardbillingaddress
            ]
        ];
    }

    public function getTokenInfo()
    {
        // $systemError = null;
         try {

            // if (empty($this->data)) {
            //     throw new Exception("訂單資料不可為空");
            // }

            //介接資訊
            // $oService = new NetworkService(); // // 初始化網路服務物件。
            // $oService->ServiceURL = config('services.ecpay.merchant_get_token_by_trade_url'); //'https://ecpg-stage.ecpay.com.tw/Merchant/GetTokenbyBindingCard';
            // $dataDec1 = $oService->ServerPost($this->data);

            $dataDec1 = $this->post($this->data, $this->url);
            // var_dump($dataDec1);
            if (isset($dataDec1["RtnCode"])) {
                $systemError = false;
                if ($dataDec1["RtnCode"] === 1) {
                    $token = $dataDec1["Token"];
                    $expiredDate = $dataDec1["TokenExpireDate"];
                    Log::info($this->logDefaultMsg . " 取得廠商驗證碼：" . $token, $dataDec1);

                    // $this->paymentService->setLogToken($this->paymentLog, $token, $expiredDate);
                    //印出Data解密結果
                    return [
                        'code' => $dataDec1["RtnCode"],
                        'message' => '取得成功',
                        'token' => $token,
                        'tokenexpiredate' => $expiredDate
                    ];;
                    // echo "成功<br>";
                    // echo $dataDec, "<br>";
                } else {
                    // 付款失敗 500
                    $errorCode = $dataDec1["RtnCode"];
                    $errorMsg = $dataDec1["RtnMsg"];
                    $displayMsg = ErrorMessage::getMessage($errorCode, $errorMsg);
                    // EX: 預約單：WG021231212125 付款單：WG02123121212501 付款失敗 原始訊息: xxxxx, code: xxx
                    Log::error("{$this->logDefaultMsg} 原始訊息：" . $errorMsg . " 錯誤代碼: " . $errorCode);

                    throw new Exception("取得信用卡付款廠商驗證碼失敗，原因：{$displayMsg}", $errorCode);
                    // echo "失敗<br>";
                    // echo $dataDec, "<br>";
                }
            } else {
                // 付款失敗 500
                throw new Exception("取得信用卡付款廠商驗證碼失敗 ，原因：Data未含有RtnCode");

            }
        } catch (\Throwable $th) {

            $funcFailName = "取得信用卡付款廠商驗證碼失敗 ，原因：" . ErrorMessage::getMessage($th->getCode(), $th->getMessage());
            // $cardLogSerialno = empty($this->paymentLog) ? '未知' : $this->paymentLog->serialno;
            // Log::error("預約單：" . $this->reservation->serialno . " 付款單：" . $cardLogSerialno . " $funcFailName 原始訊息：" . $th->getMessage() . " 錯誤代碼: " . $th->getCode());
            if ($systemError === false) {
                // Exception::__construct(): Argument #2 ($code) must be of type int, string given
                throw new Exception($funcFailName, $th->getCode());
            } else {
                // Server error
                throw new Exception("系統發生錯誤，" . $funcFailName);
            }
        }
    }
}

// 

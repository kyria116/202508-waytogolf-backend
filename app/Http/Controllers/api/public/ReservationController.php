<?php

namespace App\Http\Controllers\api\public;

use App\Http\Controllers\Controller;
use App\Http\Requests\PreviewReservationRequest;
use App\Http\Requests\StoreReservationRequest;
use App\Models\Coupon;
use App\Models\Fairway;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\ReservationItem;
use App\Models\ReservationPaymentLog;
use App\Services\DatePeriodService;
use App\Services\ECPay\Payment\Ecpg\CreatePayment;
use App\Services\ECPay\Payment\Ecpg\GetTokenByTrade;
use App\Services\ECPay\Payment\Ecpg\GetTokenByTrade\OrderInfoDTO;
use App\Services\ECPay\Payment\Ecpg\OrderResult;
use App\Services\ECPay\Payment\Ecpg\PaymentValidator;
use App\Services\FairwayService;
use App\Services\FairwayTypePhotoService;
use App\Services\ImageService;
use App\Services\PaymentService;
use App\Services\QRLockService;
use App\Services\ReservationInfo\CreditCardHolderInfo;
use App\Services\ReservationService;
use App\Services\UTCtoAppTime;
use DateInterval;
use DateTime;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ReservationController extends Controller
{

    protected $reservationService = null;
    protected $paymentService = null;
    const REFERTYPENAME ="預約單";
    function __construct(ReservationService $reservationService, PaymentService $paymentService)
    {
        $this->reservationService = $reservationService;
        $this->paymentService = $paymentService;
    }
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreReservationRequest $request)
    {

        //儲存預約單
        $info = $request->validated();
        unset($info[Reservation::PROCESSMEMO]); // 處理備註只有後台人員可以寫
        $items = $info['items'];
        $payment = $info['payment'];
        unset($info['items']);
        unset($info['payment']);
        $payment[Payment::FIELD_PAYMENTMETHOD] = Payment::PAYMENTMETHOD_CREDITCARD;

        $this->validFairwayTypeByFairwayId($items[0][ReservationItem::FIELD_FAIRWAY_ID]);

        $data = $this->reservationService->reserve($info, $items, $payment, Reservation::SOURCE_FRONTEND);

        return response()->json($data);
    }

    /**
     * Display the specified resource.
     */
    public function show(Reservation $reservation)
    {
        $reservation = $this->reservationService->show($reservation);
        return response()->json($reservation);
    }

    public function showByCode(Request $request, $code)
    {

        $data = Reservation::where(Reservation::FIELD_URLCODE, $code)->firstOrFail();
        $data = $this->reservationService->show($data);
        return response()->json($data);
    }


    public function deleteByCode(Request $request, $code)
    {
        $reservation = Reservation::where(Reservation::FIELD_URLCODE, $code)->firstOrFail();

        // 預約開始前48小時無法線上取消退款或更改
        // 超過此時限，則需最晚於擊球時間30分鐘前，親至現場櫃台辦理退票，未辦理取消、退款或逾時報到，將不退還該筆金額，恕不得要求退款。
        $beforeHours = 48;
        if (!ReservationService::canModifyBeforeHours($reservation, $beforeHours)) {
            throw new Exception("預約開始前 " . $beforeHours . " 小時無法線上取消退款或更改");
        }

        $data = $this->reservationService->cancel($reservation, "消費者取消", true);
        return response()->json($data);
    }
    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Reservation $order)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Reservation $reservation)
    {
        $validated = $request->validate([
            Reservation::CANCELREASON => 'required'
        ]);

        // 預約開始前48小時無法線上取消退款或更改
        // 超過此時限，則需最晚於擊球時間30分鐘前，親至現場櫃台辦理退票，未辦理取消、退款或逾時報到，將不退還該筆金額，恕不得要求退款。
        $beforeHours = 48;
        if (!ReservationService::canModifyBeforeHours($reservation, $beforeHours)) {
            throw new Exception("預約開始前 " . $beforeHours . " 小時無法線上取消退款或更改");
        }

        // 前台退款預設為取消並退款
        $data = $this->reservationService->cancel($reservation, $validated[Reservation::CANCELREASON], true);
        return response()->json($data);
    }

    /**
     * 信用卡付款：步驟1. 取得廠商驗證碼 (不綁定信用卡)
     *
     * @param Request $request
     * @param Reservation $reservation
     * @return void
     */
    public function storeCreditCardToken(Request $request, Reservation $reservation)
    {
        $creditCardInfo = $request->validate([
            "cardholdername" => "nullable|string",
            "cardmobilenumber" => "nullable|string",
            "cardholderemail" => "nullable|email",
            "cardbillincountrycode" => "nullable|string",
            "cardbillingaddress" => "nullable|string"
        ]);

        Log::info("不綁定信用卡，取得廠商驗證碼", $request->all());

        // 1. 取得廠商驗證碼
        PaymentValidator::validCreateOrder($reservation);

        // 設定廠商驗證碼訂單資料
        $paymentLog = $this->paymentService->newLogByEcPay($reservation);

        if (empty($paymentLog)) {
            throw new Exception("預約單 {$reservation->serialno} 建立付款記錄失敗");
        }

        $payLogDate = date('Y/m/d H:i:s', (new DateTime($paymentLog->created_at))->getTimestamp());
        $payLogSerialno = $paymentLog->serialno;

        $rItems = ReservationItem::where(ReservationItem::FIELD_RESERVATION_ID, $reservation->id)->get();
        $itemNames = [];
        foreach ($rItems as $item) {
            $itemNames[] = $item->fairway->fairwaytype->name . '- 編號 ' . $item->fairway->number;
        }

        $returnTradeUrl = config('app.url') . '/api/reservations/' . $reservation->id;
        $returnTradeUrl = str_replace('//api', '/api', $returnTradeUrl);

        $orderInfo = new OrderInfoDTO($paymentLog->id, $payLogDate, $payLogSerialno, $reservation->totalamount, $itemNames, $returnTradeUrl);

        $creditCardInfo = new CreditCardHolderInfo($creditCardInfo);
        $creditCardInfo->cardholderemail = $reservation->memberemail;
        $creditCardInfo->cardmobilenumber = $reservation->membercellphone;
        $creditCardInfo->cardholdername = $reservation->membername;

        $tokenObj = new GetTokenByTrade("預約單", $reservation->serialno, $reservation->id, $returnTradeUrl, $orderInfo, $creditCardInfo);
        $res = $tokenObj->getTokenInfo();

        // 2. 設定付款紀錄廠商編號
        $token = $res["token"];
        $expiredDate = $res["tokenexpiredate"];
        $this->paymentService->setLogToken($paymentLog, $token, $expiredDate);

        return response()->json($res);
    }

    public function previewReservation(PreviewReservationRequest $request)
    {
        $info = $request->validated();
        unset($info[Reservation::PROCESSMEMO]); // 處理備註只有後台人員可以寫

        $items = $info['items'];
        unset($info['items']);
        $payment = [];
        $payment[Payment::FIELD_PAYMENTMETHOD] = Payment::PAYMENTMETHOD_CREDITCARD;
        $payment[Payment::FIELD_RECEIPTISSUETYPE] = null;

        $this->validFairwayTypeByFairwayId($items[0][ReservationItem::FIELD_FAIRWAY_ID]);

        $orderInfo = $this->reservationService->displayPrepareReservationData($info, $items, $payment, Reservation::SOURCE_FRONTEND, true);
        // [$orderInfo, $items, $payment, $topup, $errors] = $this->reservationService->prepareReservationData($info, $items, $payment, true);
        // $lastFairway = null;
        // foreach ($items as $index => $item) {
        //     $fairway = Fairway::find($item[ReservationItem::FIELD_FAIRWAY_ID]);
        //     $items[$index]['number'] = $fairway->number;
        //     $lastFairway = $fairway;
        // }

        // $orderInfo['fairwaytype'] = null;
        // $fairwayTypePhotoService = new FairwayTypePhotoService((new ImageService()));
        // if (!empty($lastFairway->fairwaytype)) {
        //     $orderInfo['fairwaytype'] = $fairwayTypePhotoService->show($lastFairway->fairwaytype);
        // }

        // $orderInfo['items'] = $items;
        // $orderInfo['topup'] = $topup;
        // $orderInfo['errors'] = $errors;
        return response()->json($orderInfo);
    }

    private function validFairwayTypeByFairwayId($fairwayId)
    {
        $fairway = Fairway::find($fairwayId);
        if (empty($fairway)) {
            throw new Exception("找不到球道");
        }

        if ($fairway->fairwaytype->onlinereserveenabled != 1) {
            throw new Exception("球道分類 (" . $fairway->fairwaytype->name . ") 不開放線上預約，請來電內洽");
        }
        return true;
    }

    /**
     * 信用卡付款：步驟2. 使用廠商驗證碼取得 paytoken (請複製網址到瀏覽器操作)
     */

    /**
     * 信用卡付款：步驟3. 建立綠界付款
     */
    public function payCreditCardOrder(Request $request, Reservation $reservation)
    {

        if (!isset($request->paytoken)) {
            throw new Exception('paytoken 不可為空值');
        }


        Log::info("建立信用卡交易：", $request->all());
        $paymentLog = $this->paymentService->getLogLastUnPaid($reservation);
        if (empty($paymentLog)) {
            throw new Exception("找不到預約單 {$reservation->serialno} 的付款記錄");
        }
        $payment = new CreatePayment($request->paytoken, self::REFERTYPENAME, $reservation->serialno, $reservation->id, $paymentLog->serialno, $paymentLog->id);

        $data = $payment->create();

        return response()->json($data);
    }

    /**
     * 信用卡付款：步驟3.1. 點擊 reservation payresult_url (綠界產生的付款網址) 進行付款
     */

    /**
     * 信用卡付款：步驟 4. 將綠界的付款結果，儲存到本系統
     *
     * @param Request $request
     * @param Reservation $reservation
     * @return void
     */
    public function payCreditCardOrderResult(Request $request, Reservation $reservation)
    {
        $resultData = $_POST['ResultData'];

        $resultData = json_decode($resultData, true);
        Log::info('綠界信用卡付款回傳值：', $request->all());

        // 顯示付款結果連結
        try {
            $orderResultObj = new OrderResult($resultData, self::REFERTYPENAME, $reservation->serialno, $reservation->id);
            $payload = $orderResultObj->getPayload();

            if (isset($payload['OrderInfo'])) {
                $cardLogSerialno = $payload['OrderInfo']['MerchantTradeNo'];
                $paymentLog = ReservationPaymentLog::where('serialno', $cardLogSerialno)->first();
            }

            $refNo = $payload['OrderInfo']['TradeNo'] ?? null;

            if (empty($paymentLog)) {
                throw new Exception("找不到付款 Log ");
            } else {
                $paymentLogReservation = $paymentLog->reservation;
            }
            if (empty($paymentLogReservation)) {
                throw new Exception("找不到付款預約單");
            }
            if ($reservation->id != $paymentLogReservation->id) {
                throw new Exception("付款預約單：" . $paymentLogReservation->serialno . "與付款結果頁面所屬預約單：" . $reservation->serialno . "不符");
            }

            $reservation = $this->reservationService->payAndSetQRLockCode($reservation, Payment::PAYMENTMETHOD_CREDITCARD, $paymentLog, $refNo, $payload);

            // echo "付款成功";
            // exit;
        } catch (\Throwable $th) {
            // 正常情況應該是他去抓付款狀態說明是否付款成功
            Log::error($th->getMessage());
            //@todo 需將錯誤訊息存至資料庫

            try {
                $reservation = $this->reservationService->payFail($reservation, Payment::PAYMENTMETHOD_CREDITCARD, $paymentLog, $refNo, $payload, $th->getMessage());
            } catch (\Throwable $th) {
                Log::error($th->getMessage());
            }
            
            // echo "付款失敗，請聯絡系統管理者";
            // exit;
        }

        $payresultUrl = ReservationService::getFrontPageUrlPath($reservation->fresh());
        // echo $payresultUrl;
        return redirect($payresultUrl);
    }
}

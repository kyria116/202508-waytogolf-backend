<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\PaymentItem;
use App\Models\Reservation;
use App\Models\ReservationPaymentLog;
use App\Models\User;
use App\Services\ECPay\Receipt\B2CReceiptService;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PaymentService
{



    /**
     * 建付款單
     *
     * @return Payment
     */
    function new($referType, $referId, $paymentInfo, $items)
    {

        // payment, payment_item
        $callback = function () use ($referType, $referId, $paymentInfo, $items) {
            // 存到 payment 
            // payment 發票 cellphone email 預設為 payer           
            $paymentInfo = $this->_preparePayment($referType, $referId, $paymentInfo);

            // paidadmount = amount - discountadmount - paidtopup
            // $paidamount = $paymentInfo[Payment::FIELD_AMOUNT];
            // if (isset($paymentInfo[Payment::FIELD_DISCOUNTAMOUNT])) {
            //     if (is_numeric($paymentInfo[Payment::FIELD_DISCOUNTAMOUNT])) {
            //         // 有用優惠券折抵，付款類型就改其他
            //         $paidamount -= $paymentInfo[Payment::FIELD_DISCOUNTAMOUNT];
            //         $paymentInfo[Payment::FIELD_PAYMENTMETHOD] = Payment::PAYMENTMETHOD_OTHER;
            //     }
            // }

            // if (isset($paymentInfo[Payment::FIELD_PAIDTOPUP])) {
            //     if (is_numeric($paymentInfo[Payment::FIELD_PAIDTOPUP])) {
            //         // 有用儲值付款，付款類型就改其他
            //         $paidamount -= $paymentInfo[Payment::FIELD_PAIDTOPUP];
            //         $paymentInfo[Payment::FIELD_PAYMENTMETHOD] = Payment::PAYMENTMETHOD_OTHER;
            //     }
            // }

            // if ($paidamount == 0) {
            //     // 當預約單用儲值付，其付款金額若為 0 ，所以應該自動調成已付款，且不虛開發票
            //     $paymentInfo[Payment::FIELD_PAYMENTSTATUS] = Payment::PAYMENTSTATUS_PAID;
            //     $paymentInfo[Payment::FIELD_RECEIPTISSUETYPE] = Payment::RECEIPT_ISSUE_TYPE_NOT_ISSUE;
            // }

            // $paymentInfo[Payment::FIELD_PAIDAMOUNT] = $paidamount;
            $payment = Payment::create($paymentInfo);

            $this->_updateItems($payment, $items);

            $payment->items;
            return $payment;
        };
        $payment = DB::transaction($callback);
        return $payment;
    }


    function update(Payment $payment, $referType, $referId, $paymentInfo, $items)
    {

        if ($payment->paymentstatus == Payment::PAYMENTSTATUS_PAID) {
            throw new Exception("已付款的付款單不可以修改");
        }

        // payment, payment_item
        $callback = function () use ($payment, $referType, $referId, $paymentInfo, $items) {
            $paymentInfo = $this->_preparePayment($referType, $referId, $paymentInfo);
            $payment->update($paymentInfo);

            $this->_updateItems($payment, $items);

            $payment->items;
            return $payment;
        };

        $payment = DB::transaction($callback);
        return $payment;
    }

    function _preparePayment($referType, $referId, $paymentInfo)
    {
        // 存到 payment 
        // payment 發票 cellphone email 預設為 payer           
        $paymentInfo[Payment::FIELD_RECEIPTCUSTOMERPHONE] = $paymentInfo[Payment::FIELD_PAYERCELLPHONE];
        $paymentInfo[Payment::FIELD_RECEIPTCUSTOMEREMAIL] = $paymentInfo[Payment::FIELD_PAYEREMAIL];
        $paymentInfo[Payment::FIELD_REFERTYPE] = $referType;
        $paymentInfo[Payment::FIELD_REFER_ID] = $referId;
        $paymentInfo[Payment::FIELD_PAYMENTDATE] = date('Y-m-d H:i:s');

        return $paymentInfo;
    }


    private function _updateItems(Payment $payment, $items)
    {
        $itemIds = [];
        foreach ($items as $item) {
            $item[PaymentItem::FIELD_PAYMENT_ID] = $payment->id;

            $itemIdent = [
                PaymentItem::FIELD_PAYMENT_ID =>  $item[PaymentItem::FIELD_PAYMENT_ID],
                PaymentItem::FIELD_NAME =>  $item[PaymentItem::FIELD_NAME],
            ];

            $paymentItem = PaymentItem::updateOrCreate($itemIdent, $item);
            $itemIds[] = $paymentItem->id;
        }

        // 刪除其他不需要的 items
        PaymentItem::where(PaymentItem::FIELD_PAYMENT_ID, $payment->id)->whereNotIn('id', $itemIds)->delete();
    }


    function delete(Payment $payment)
    {
        return $payment->delete();
    }

    /**
     * 建立付款單操作紀錄
     *
     * @param Reservation $reservation
     * @param User|null $createdUser
     * @return ReservationPaymentLog
     */
    function newLogByEcPay(Reservation $reservation, User $createdUser = null)
    {
        return DB::transaction(function () use ($reservation) {

            $logInfo = [];
            $logInfo[ReservationPaymentLog::FIELD_RESERVATION_ID] = $reservation->id;
            $logInfo[ReservationPaymentLog::FIELD_SERIALNO] = $this->_getNextPaymentLogSerialno($reservation);
            $logInfo[ReservationPaymentLog::FIELD_USER_ID] = empty($createdUser) ? null : $createdUser->id;
            $logInfo[ReservationPaymentLog::FIELD_PAYTYPEPROVIDER] = ReservationPaymentLog::PROVIDER_ECPAY;
            $logInfo[ReservationPaymentLog::FIELD_SALESAMOUNTDIFF] = 0; // 預設本次沒有修改
            $logInfo[ReservationPaymentLog::FIELD_ACCOUNTSRECEIVABLE] = $reservation->totalamount; // 假設全支付
            $logInfo[ReservationPaymentLog::FIELD_SALESAMOUNTREMAINING] = $reservation->totalamount; // 假設全支付
            $logInfo[ReservationPaymentLog::FIELD_DATE] = date('Y-m-d H:i:s');

            $log = ReservationPaymentLog::create($logInfo);
            return $log;
        });
    }

    function setLogToken(ReservationPaymentLog $log, $token, $expiredDate)
    {
        $log->providertoken = $token;
        $log->providertokenexpiredate = $expiredDate;
        $log->update();
        return $log->refresh();
    }

    function getUnPaidLog(Reservation $reservation)
    {
        // 當付款 Log 沒有 providertoken 表示尚未紀錄到綠界，所以下次付款時可使用同一筆付款 Log 
        return ReservationPaymentLog::where(ReservationPaymentLog::FIELD_RESERVATION_ID, $reservation->id)
            ->whereNull('providertoken')
            ->where('state', ReservationPaymentLog::STATE_UNPAID)->orderBy('id', 'desc')->first();
    }

    function getLogLastUnPaid(Reservation $reservation)
    {

        // 202412021456
        // 當付款 Log  UNPAID 表示尚未紀錄到綠界，所以下次付款時可使用同一筆付款 Log 
        return ReservationPaymentLog::where(ReservationPaymentLog::FIELD_RESERVATION_ID, $reservation->id)
            ->where(ReservationPaymentLog::FIELD_STATE, ReservationPaymentLog::STATE_UNPAID)->orderBy('id', 'desc')->first();
    }

    /**
     * 預約單信用卡付款
     *
     * @param ReservationPaymentLog $log
     * @param string $refno 綠界單據編號
     * @param json $payload
     * @param int $amount
     * @return ReservationPaymentLog
     */
    function payReservationByCreditCard(ReservationPaymentLog $log, $refno, $payload)
    {


        $callback = function () use ($log, $refno, $payload) {

            // 紀錄本次付款原始結果
            $paymentMethod = Payment::PAYMENTMETHOD_CREDITCARD;

            $payment = Payment::where(Payment::FIELD_REFER_ID, $log->reservation_id)
                ->where(Payment::FIELD_PAYMENTMETHOD, $paymentMethod)
                ->where(Payment::FIELD_REFERTYPE, Reservation::REFERTYPE)->first();

            if (empty($payment)) {
                throw new Exception("找不到預約單的付款單");
            }

            $amount = $payment->amount;
            $log->providertradeno = $refno; // 綠界的單據編號
            $log->paytype = $paymentMethod;
            $log->action = ReservationPaymentLog::ACTION_PAID;
            $log->state = ReservationPaymentLog::STATE_SUCCESS;
            if (!empty($payload)) {
                $log->payload = json_encode($payload);
            }
            $log->receivedamountdiff = $amount; // 預約單應付金額總額
            $log->receivedamountremaining = 0;
            $log->update();

            // 更新付款單資料
            $this->_setPaidInfo($payment, $refno);
        };
        DB::transaction($callback);

        return $log->refresh();
    }

    function payReservation(Reservation $reservation, $paymentMethod)
    {
        if ($reservation->state != Reservation::STATE_NEW) {
            throw new Exception("預約單必須為未付款才可執行");
        }

        $payment = Payment::reservation($reservation->id)->paymentMethod($paymentMethod)->first();
        if (empty($payment)) {
            throw new Exception("找不到付款單");
        }

        switch ($payment->paymentmethod) {
            case  Payment::PAYMENTMETHOD_CREDITCARD:
                throw new Exception("請改用 payReservationByCreditCard() 支付信用卡");
                break;
            case Payment::PAYMENTMETHOD_CASH:
                // 新增現金紀錄
                $this->newLogByEcPay($reservation, Auth::user() ?? null);
                break;
            default:
                # code...
                break;
        }

        return $this->_setPaidInfo($payment);
    }

    function pay(Payment $payment, $paymentrefno = null)
    {
        if ($payment->paymentmethod == Payment::PAYMENTMETHOD_CREDITCARD) {
            throw new Exception("請改用 payReservationByCreditCard 支付信用卡");
        }

        return $this->_setPaidInfo($payment, $paymentrefno);
    }

    /**
     * 更新付款資料
     *
     * @param Payment $payment
     * @param string $paymentrefno 外部系統單據編號(方便查外部系統付款單用)
     * @return Payment
     */
    private function _setPaidInfo($payment, $paymentrefno = null)
    {
        $payment->paymentstatus = Payment::PAYMENTSTATUS_PAID;
        $payment->paymentdate = date('Y-m-d H:i:s');
        $payment->paymentrefno = $paymentrefno;
        $payment->update();
        return $payment->fresh();
    }

    /**
     * 預約單付款失敗
     *
     * @param ReservationPaymentLog $log
     * @param string $paymentMethod
     * @param string $refno
     * @param string $payload
     * @param string $failreason
     * @return ReservationPaymentLog
     */
    function payFailByReservation(Reservation $reservation, $paymentMethod, $failreason, ReservationPaymentLog $log = null, $refno = null, $payload = null)
    {
        $callback = function () use ($reservation, $log, $paymentMethod, $refno, $payload, $failreason) {
            $payment = Payment::where(Payment::FIELD_REFER_ID, $reservation->id)->where(Payment::FIELD_REFERTYPE, Reservation::REFERTYPE)->first();

            if (empty($payment)) {
                throw new Exception("找不到預約單的付款單");
            }

            if (!empty($log)) {
                $log->providertradeno = $refno;
                $log->paytype = $payment->paymentmethod;
                $log->action = ReservationPaymentLog::ACTION_PAID;
                $log->payload = json_encode($payload);
                $log->state = ReservationPaymentLog::STATE_FAIL;
                $log->failreason = $failreason;
                $log->update();
            }

            $payment->paymentstatus = Payment::PAYMENTSTATUS_FAILED;
            $payment->paymentdate = date('Y-m-d H:i:s');
            $payment->paymentrefno = $refno;
            $payment->paidfailreason = $failreason;
            $payment->paymentmethod = $paymentMethod;
            $payment->update();

            return $payment->refresh();
        };

        return DB::transaction($callback);
    }

    function get() {}

    function getArrayByReservationId($reservationId, $throwException = false)
    {

        $payment = Payment::reservation($reservationId)->get();

        if (empty($payment) && $throwException) {
            throw new Exception("找不到預約單對應的付款訊");
        }

        return  $payment;   // 取得付款單
    }

    function getByReservation(Reservation $reservation)
    {

        return Payment::reservation($reservation->id)->first();
    }

    private static function _getNextPaymentLogSerialno(Reservation $reservation)
    {
        // 查詢並鎖定資料
        $logs = ReservationPaymentLog::where('reservation_id', $reservation->id)
            ->lockForUpdate()
            ->get();
        $count = $logs->count();

        return $reservation->serialno . sprintf('%02d', $count + 1);
    }

    /**
     * 設定退款狀態
     * 若 paymentmethod = createdcard 就要刷退
     *
     * @param Payment $payment
     * @param string $refundreason
     * @return Payment
     */
    public function setRefunded(Payment $payment, $refundreason)
    {
        $payment->refundreason = $refundreason;
        $payment->refundstatus = Payment::REFUNDSTATUS_REFUNED;
        // 因為是全退，所以 amount 等於退款金額
        // $payment->refundamount = $payment->paidamount;
        // $payment->refundtopup = $payment->paidtopup; 
        $payment->refunddate = date('Y-m-d H:i:s');
        $payment->update();

        return $payment->fresh();
    }

    public function issueReceipt(Payment $payment)
    {

        try {
            $receiptService = new B2CReceiptService();
            $response = $receiptService->issue($payment);
            $payment->receiptnumber = $response['InvoiceNo']; // 若開立失敗，綠界會回傳空值
            $payment->receiptdate = $response['InvoiceDate'];
            $payment->receiptrandomnumber = $response['RandomNumber'];
            $payment->receiptstatus = Payment::RECEIPTSTATUS_ISSUED;    
            $payment->update();
        } catch (\Throwable $th) {
            $payment->receiptissuefailreason = $th->getMessage();
            $payment->receiptstatus = Payment::RECEIPTSTATUS_ISSUED_FAILED;
            $payment->update();
        }
        
        return $payment->fresh();
    }
    public function invalidReceipt(Payment $payment, $receiptcanceledreason)
    {
        try {
            $receiptService = new B2CReceiptService();
            $response = $receiptService->invalid($payment, $receiptcanceledreason);
            if ($response['RtnCode'] == 1) {
                // 作廢成功
                $payment->receiptstatus = Payment::RECEIPTSTATUS_INVALIDED;
                $payment->receiptcanceledfailreason = null;
            }
        } catch (\Throwable $th) {
            // 作廢失敗
            $payment->receiptcanceledfailreason = $th->getMessage();
            $payment->receiptstatus = Payment::RECEIPTSTATUS_INVALID_FAILED;
        }

        $payment->receiptcanceledreason = $receiptcanceledreason;
        $payment->receiptcanceledtime = date('Y-m-d H:i:s');
        $payment->update();

        return $payment->fresh();
    }
}

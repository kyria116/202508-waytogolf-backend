<?php

namespace App\Services;

use App\Models\Member;
use App\Models\MemberTopup;
use App\Models\MemberTopupLog;
use App\Models\MemberTopupPlan;
use App\Models\Payment;
use App\Models\PaymentItem;
use App\Models\Reservation;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MemberTopupService
{

    protected $paymentService;
    function __construct(PaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    /**
     * 儲值功能，新增記錄並更新餘額
     *
     * @param int $memberId 會員 ID
     * @param array $info 儲值資料
     * @return MemberTopup
     * @throws \\Exception
     */
    public function topup($memberId, $info, array $payment): MemberTopup
    {

        $planId = $info[MemberTopup::FIELD_MEMBERTOPUPPLAN_ID];
        $code = $info[MemberTopup::FIELD_CODE];
        $plan = MemberTopupPlan::find($planId);

        if (empty($plan)) {
            throw new \Exception("找不到會員的儲值方案");
        }

        $amount = $plan->amount;

        return DB::transaction(function () use ($memberId, $planId, $code, $amount, $payment) {

            // code 只能給同一個人使用，且同一個 plan 
            $otherMemberUsed = MemberTopup::where(MemberTopup::FIELD_CODE, $code)->where(MemberTopup::FIELD_MEMBER_ID, '!=', $memberId)->first();
            $otherPlanUsed = MemberTopup::where(MemberTopup::FIELD_CODE, $code)->where(MemberTopup::FIELD_MEMBERTOPUPPLAN_ID, '!=', $planId)->first();

            if (!empty($otherMemberUsed)) {
                throw new Exception("代碼重複：代碼已被其他會員使用，請更換。");
            }
            if (!empty($otherPlanUsed)) {
                throw new Exception("代碼重複：代碼已被 {$otherPlanUsed->membertopupplan->name}方案 使用，請更換。");
            }

            // 1. 查詢或建立 member_topups 記錄
            $topup = MemberTopup::firstOrCreate(
                [
                    MemberTopup::FIELD_CODE => $code,
                    MemberTopup::FIELD_MEMBER_ID => $memberId,
                    MemberTopup::FIELD_MEMBERTOPUPPLAN_ID => $planId
                ],
                // 儲值金額
                [
                    MemberTopup::FIELD_STOREDAMOUNT => 0,
                    MemberTopup::FIELD_BALANCEAMOUNT => 0,
                    MemberTopup::FIELD_CREATEDUSER_ID => Auth::id()
                ]
            );

            if (empty($topup->serialno)) {
                $topup->serialno = $this->getNewSerialno($topup);
            }
            // 2. 更新餘額
            $topup->storedamount += $amount;
            // $topup->balanceamount += $amount;
            $topup->save();

            // 2. 記錄操作日誌
            $log = $this->_create($topup->fresh(), MemberTopupLog::ACTION_TOPUP, $amount, "儲值");

            // 4. 存到帳單
            $member = Member::find($memberId);
            $payment[Payment::FIELD_PAYMENTMETHOD] = Payment::PAYMENTMETHOD_CASH;
            // 由於開立發票時需使用 payment_referno 作為參考單據編號，且此編號必須唯一，但由於儲值（topup）記錄會不斷更新金額，因此需改以 member_topup_logs 的編號作為參考單據編號。
            $payment[Payment::FIELD_REFERNO] = $log->serialno;

            //設定付款人資訊
            $payment[Payment::FIELD_PAYERNAME] = $member->name;
            $payment[Payment::FIELD_PAYERCELLPHONE] = $member->cellphone;
            $payment[Payment::FIELD_PAYEREMAIL] = $member->email;

            $payment[Payment::FIELD_AMOUNT] = $amount;
            $paymentItems[] = [
                PaymentItem::FIELD_NAME => '儲值費',
                PaymentItem::FIELD_PRICE => $amount,
                PaymentItem::FIELD_QUANTITY => 1,
                PaymentItem::FIELD_SUBTOTAL => $amount
            ];

            // 4.1 建立帳單
            $payment = $this->paymentService->new(MemberTopup::REFERTYPE, $topup->id, $payment, $paymentItems);

            // 4.2 儲值即付款，付款方式預設為現金，沒有參考的現金單據故不需傳入 paymentrefno
            $this->paymentService->pay($payment);
            return $topup->fresh();
        });
    }

    /**
     * 扣款功能，記錄並更新餘額
     *
     * @param int $memberId 會員 ID
     * @param int $amount 扣款金額
     * @return MemberTopup
     * @throws \\Exception
     */
    public function deductByPlanId(int $memberId, int $planId, int $amount, $description): MemberTopup
    {
        $topup = MemberTopup::where('member_id', $memberId)->where(
            MemberTopup::FIELD_MEMBERTOPUPPLAN_ID,
            $planId
        )->firstOrFail();

        return $this->deduct($topup, $amount, $description);
    }

    function deduct(MemberTopup $topup, $amount, $description, $reservationId = null)
    {

        return $this->_create(
            $topup,
            MemberTopupLog::ACTION_DEDUCT,
            $amount,
            $description,
            $reservationId
        );
    }

    /**
     * 儲值還原
     * @param Payment $payment
     * @return MemberTopup
     */

    function rollbackTopupByPayment(Payment $payment)
    {

        // 若是 refund　表示已經還原過儲值，不可重複還原
        $topup = MemberTopup::find($payment->refer_id);
        if (empty($topup) || $payment->refertype != MemberTopup::REFERTYPE) {
            throw new Exception("找不到要還原儲值的儲值紀錄");
        }

        if ($payment->refundstatus == Payment::REFUNDSTATUS_REFUNED) {
            return $topup;
        }

        // 若剩餘的儲值不足 payment 當初儲值的金額 則不可以減少
        $balanceamount = round($topup->balanceamount);
        $amount = round($payment->amount);
        if ($balanceamount < $amount) {
            throw new Exception("剩餘儲值 " . $balanceamount . " 不足，所以無法扣抵本次儲值的金額 " . $amount);
        }

        // 作廢發票 
        $refundreason = "取消儲值";

        if ($payment->receiptstatus == Payment::RECEIPTSTATUS_ISSUED) {
            // 判斷是否可作廢
            $this->paymentService->invalidReceipt($payment, $refundreason);
        }
        // 設定付款單狀態
        $this->paymentService->setRefunded($payment, $refundreason);

        return $this->_create($topup, MemberTopupLog::ACTION_DEDUCT, $payment->amount, $refundreason);
    }

    /**
     * 儲值還原
     * @param Reservation $reservation
     * @return MemberTopup
     */
    function rollbackTopupByReservation(Reservation $reservation, $reason)
    {

        $rollbackedLog = MemberTopupLog::where(MemberTopupLog::FIELD_RESERVATION_ID, $reservation->id)->where(
            MemberTopupLog::FIELD_ACTION,
            MemberTopupLog::ACTION_ROLLBACK
        )->first();

        if (!empty($rollbackedLog)) {
            // 當找到已還原的紀錄，不可重複還原
            return $rollbackedLog;
        }

        return $this->_create(
            $reservation->membertopup,
            MemberTopupLog::ACTION_ROLLBACK,
            $reservation->paidtopup,
            $reason,
            $reservation->id
        );
    }

    /**
     * 新增儲值 log
     *
     * @param MemberTopup $topup
     * @param string $action
     * @param int $amount
     * @param string $description
     * @param int $reservationId
     * @return MemberTopup
     */
    function _create(MemberTopup $topup, $action, $amount, $description,  $reservationId = null)
    {
        return DB::transaction(function () use ($topup, $amount, $description, $action, $reservationId) {

            $balanceBefore = $topup->balanceamount;
            $blanceAfter = $balanceBefore;
            if ($action == MemberTopupLog::ACTION_DEDUCT) {

                // 確認餘額足夠
                if ($topup->balanceamount < $amount) {
                    throw new Exception("餘額只剩 " . round($topup->balanceamount) . " 不足以支付 {$amount}");
                }

                $blanceAfter -= $amount;
            } else {
                $blanceAfter += $amount;
            }

            $topup->balanceamount = $blanceAfter;
            $topup->save();

            // 記錄操作日誌
            return MemberTopupLog::create([
                MemberTopupLog::FIELD_SERIALNO => $this->getNextTopupLogSerialno($topup),
                'member_id' => $topup->member_id,
                'membertopup_id' => $topup->id,
                MemberTopupLog::FIELD_RESERVATION_ID => $reservationId ?? null,
                'action' => $action,
                MemberTopupLog::FIELD_DESCRIPTION => $description,
                'amount' => $amount,
                'balanceamountbefore' => $balanceBefore,
                'balanceamountafter' => $topup->balanceamount,
                MemberTopupLog::FIELD_CREATEDUSER_ID => Auth::id() ?? null
            ]);
        });
    }


    function getNewSerialno(MemberTopup $topup)
    {
        $dateStr =  $topup->created_at->format('Ymd');
        $id = $topup->id;
        $serialno =  intval($dateStr) + $id;
        $baseSerialno = strtoupper(base_convert($serialno, 10, 26));
        // 格式: EX: 2022-01-05 15:16 => 220105xxxx
        return InvoiceCode::TOPUP . substr($dateStr, 2) . sprintf('%08s', $baseSerialno);
    }


    private static function getNextTopupLogSerialno(MemberTopup $topup)
    {
        $count = MemberTopupLog::where(MemberTopupLog::FIELD_MEMBERTOPUP_ID, $topup->id)->count();
        return $topup->serialno . sprintf('%02d', $count + 1);
    }
}

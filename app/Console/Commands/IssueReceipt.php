<?php

namespace App\Console\Commands;

use App\Models\Payment;
use App\Services\PaymentService;
use DateTime;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class IssueReceipt extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'receipt:issue';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = '還沒開發票的就盡快開發票';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // 目前只抓本日需要開發票的去開
        // 只有已經付款沒有退款才能開發票
        $nowDate = date('Y-m-d');
        $payments = Payment::where('created_at', 'like', "$nowDate%")
            ->where(Payment::FIELD_PAYMENTSTATUS, Payment::PAYMENTSTATUS_PAID)
            ->where(Payment::FIELD_REFUNDSTATUS, Payment::REFUNDSTATUS_NOT_REFUNED)
            ->where(Payment::FIELD_RECEIPTISSUETYPE, '!=', Payment::RECEIPT_ISSUE_TYPE_NOT_ISSUE)
            ->where(Payment::FIELD_RECEIPTSTATUS, Payment::RECEIPTSTATUS_PENDING)
            ->where(Payment::FIELD_AMOUNT, '>', 0)
            ->where(
                Payment::FIELD_RECEIPTSTATUS,
                Payment::RECEIPTSTATUS_PENDING
            )->get();

        $paymentService = new PaymentService();
        $payments->map(function ($payment) use ($nowDate, $paymentService) {

            try {
                if (round($payment->amount) > 0) {
                    $payment = $paymentService->issueReceipt($payment);
                    Log::info("付款單 ID： $payment->id, 付款單參考單據：$payment->referno, 參考單據類型：$payment->refertype ,發票開立方式：$payment->receiptissuetype 發票號碼：$payment->receiptnumber, 發票日期：$payment->receiptdate, 發票狀態：$payment->receiptstatus, 失敗原因：$payment->receiptissuefailreason 。\n");
                } else {
                    Log::info("付款單 ID： $payment->id, 付款單參考單據：$payment->referno, 參考單據類型：$payment->refertype 金額為0不需開立發票 \n");
                }
            } catch (\Throwable $th) {
                // 開發票，若失敗會記錄原因到 payment 中，故不再顯示在 log
                // Log::error("付款單 ID： $payment->id, 參考單據：$payment->referno, 參考單據類型：$payment->refertype ,發票開立方式：$payment->receiptissuetype 原始訊息：" . $th->getMessage() . " 錯誤代碼: " . $th->getCode(), $th->getTrace());
            }
        });
    }
}

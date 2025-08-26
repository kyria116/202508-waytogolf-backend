<?php

namespace App\Services\ECPay\Receipt;

use App\Models\Payment;
use App\Services\ECPay\FactoryService;
use Exception;
use Illuminate\Support\Facades\App;

class B2CReceiptService extends FactoryService
{
    private $issueUrl = null;
    private $voidWithReissueUrl = null;
    private $invalidUrl = null;
    /**
     * 當字軌類別[InvType]為07時，則此欄位請填入1、2、3或9
        當字軌類別[InvType]為08時，則此欄位請填入3或4
        1：應稅。
        2：零稅率。
        3：免稅。
        4：應稅（特種稅率）
        9：混合應稅與免稅或零稅率，必需通過申請核可。
        綠界稅額計算方式
        一般發票(非混稅、非特種) :
        ( 發票金額 / 1.05 ) * 0.05 並四捨五入至整數
        混稅發票 :
        ( 應稅品項小計總和 / 1.05 ) * 0.05 並四捨五入至整數
     *
     * @var integer
     */
    private $taxType1 = 1;

    public function __construct()
    {

        parent::__construct(FactoryService::TYPE_RECEIPT);

        if (App::environment('production')) {
            // The environment is production
            $this->issueUrl = "https://einvoice.ecpay.com.tw/B2CInvoice/Issue";
            $this->voidWithReissueUrl = 'https://einvoice.ecpay.com.tw/B2CInvoice/VoidWithReIssue';
            $this->invalidUrl = 'https://einvoice.ecpay.com.tw/B2CInvoice/Invalid';
        } else {
            $this->issueUrl = 'https://einvoice-stage.ecpay.com.tw/B2CInvoice/Issue';
            $this->voidWithReissueUrl = 'https://einvoice-stage.ecpay.com.tw/B2CInvoice/VoidWithReIssue';
            $this->invalidUrl = 'https://einvoice-stage.ecpay.com.tw/B2CInvoice/Invalid';
        }
    }

    public function issue(Payment $payment)
    {

        $saleAmount = round($payment->amount);

        if (empty($saleAmount)) {
            return false;
        }


        $data = $this->_getIssueData($payment);
        $response = $this->_post($this->issueUrl, $data);

        // 已移去 PaymentService::issueReceipt()
        // $payment->receiptnumber = $response['InvoiceNo']; // 若開立失敗，綠界會回傳空值
        // $payment->receiptdate = $response['InvoiceDate'];

        // if ($response['RtnCode'] == 1) {
        //     $payment->receiptstatus = Payment::RECEIPTSTATUS_ISSUED;
        // } else {
        //     $payment->receiptissuefailreason = $response['RtnMsg'];
        //     $payment->receiptstatus = Payment::RECEIPTSTATUS_ISSUED_FAILED;
        // }
        // $payment->update();

        return $response;
    }

    /**
     * 註銷重開
     * 可以用原本發票的發票號碼、發票日期、參考編號。需在48 小時內處理
     * @return array
     */
    public function voidWithReIssue(Payment $payment, $voidReason)
    {
        if ($payment->receiptstatus != Payment::RECEIPTSTATUS_ISSUED) {
            return;
        }

        $data = [
            'VoidModel' => [
                'MerchantID' => $this->merchantId,
                'InvoiceNo' => $payment->receiptnumber,
                'VoidReason' => $voidReason,
            ],

            'IssueModel' => $this->_getIssueData($payment),
        ];

        $response = $this->_post($this->voidWithReissueUrl, $data);
        return $response;
    }

    private function _getIssueData(Payment $payment)
    {
        $saleAmount = round($payment->amount);

        //  202412041123 根據不同的開立類型設定發票客戶資料
        $customerName = $payment->receiptcustomername;
        $customerPhone = $payment->receiptcustomercellphone;
        $customerEmail = $payment->receiptcustomeremail ?? null;
        $customerAddr = $payment->receiptcustomeraddress;
        $customerIdentifier = null; // 預設為空值，若是要開公司發票才需要帶入
        $carrierType = null;
        $carrierNum = null;
        switch ($payment->receiptissuetype) {
            case Payment::RECEIPT_ISSUE_TYPE_MEMBER:
                //直接寄信到 reservation 的 member 信箱
                break;
            case Payment::RECEIPT_ISSUE_TYPE_MOBILE_CARRIER_NUM: // 存載具
                $carrierNum = $payment->receiptmobilecarrier;
                $carrierType = 3;
                break;
            case Payment::RECEIPT_ISSUE_TYPE_COMPANY_INVOICE: // 存到公司去
                $customerIdentifier = $payment->receiptcustomertaxid;
                break;
            default:
                break;
        }

        $data = [
            'MerchantID' => $this->merchantId,
            'RelateNumber' => $payment->referno,
            'CustomerName' => $customerName,      // 當列印註記[Print]=1(列印)時，此參數為必填 若是一般開發票不會有名稱跟電話
            'CustomerPhone' => $customerPhone,  // 當客戶電子信箱[CustomerEmail]為空字串時，為必填
            'CustomerEmail ' => $customerEmail,    // 當客戶手機號碼[CustomerPhone]為空字串時，為必填
            'CustomerAddr' => $customerAddr,    // 當列印註記[Print]=1(列印)時，此參數為必填
            'CustomerIdentifier  ' => $customerIdentifier,
            'CarrierType  ' => $carrierType, // 空字串：無載具
            //              1：綠界電子發票載具
            //              2：自然人憑證號碼
            //              3：手機條碼載具
            //              如果列印參數[Print]=1(表示要列印)，且需要同時存放載具，則只能帶3 : 手機條碼載具。如果不需要載具，請帶入空字串。
            // 當列印註記[Print]=0(不列印)，且統一編號[CustomerIdentifier]有值時，此參數不可帶空字串。
            // 只有存在綠界電子發票載具(此參數帶1)的發票，中獎後才能在ibon列印領取必填
            'CarrierNum ' => $carrierNum,
            //             當[CarrierType]=”” 時，請帶空字串。
            // 當[CarrierType]=1
            // 請帶空字串，系統會自動帶入值，為客戶電子信箱或客戶手機號碼擇一(以客戶電子信箱優先)，請注意，綠界會重新編碼後產出綠界載具編號。
            // [CarrierType]=2
            // 請帶固定長度為16且格式為2碼大寫英文字母加上14碼數字
            // [CarrierType]=3 
            // 請帶固定長度為8碼字元，第1碼為【/】; 其餘7碼則由數字【0-9】、大寫英文【A-Z】與特殊符號【+】【-】【.】這39個字元組成的編號

            'Print' => '0',
            'Donation' => '0',
            'TaxType' => $this->taxType1,
            'SalesAmount' => $saleAmount,
            'Items' => $this->_getFormatedItems($payment),
            'InvType' => '07' // 07：一般稅額 08 : 特種稅額
        ];
        return $data;
    }

    private function _getFormatedItems(Payment $payment)
    {
        $items = [];
        foreach ($payment->items as $item) {
            $itemPriceIncludeTax = $item->price;
            $itemAmount = round($item->subtotal);
            $items[] = [
                'ItemName' =>  $item->name,
                'ItemCount' => $item->quantity,
                'ItemWord' => '式',
                'ItemPrice' => $itemPriceIncludeTax,
                'ItemTaxType' => '1',
                'ItemAmount' => $itemAmount,
            ];
        }
        return $items;
    }
    /**
     * 作廢發票
     *
     * @param Payment $payment
     * @return array
     */
    public function invalid(Payment $payment, $receiptcanceledreason)
    {
        if ($payment->receiptstatus != Payment::RECEIPTSTATUS_ISSUED) {
            return;
        }

        $data = [
            'MerchantID' => $this->merchantId,
            'InvoiceNo' => $payment->receiptnumber,
            'InvoiceDate' => $payment->receiptdate,
            'Reason' => $receiptcanceledreason,
        ];

        $response = $this->_post($this->invalidUrl, $data);
        return $response;
    }

    /**
     * 送出到綠界
     * @return array
     * @throws Exception
     */
    // private function _post($postService, $input, $url)
    private function _post($url, $data)
    {
        try {
            $input = [
                'MerchantID' => $this->merchantId,
                'RqHeader' => [
                    'Timestamp' => time(),
                    'Revision' => '3.0.0',
                ],
                'Data' => $data,
            ];
            // 送出
            $data = $this->post($data, $url);

            //  取得回傳資料
            if ($data['RtnCode'] != 1) {
                $errorCode = $data['RtnCode'];
                // $sysErrorCode = ReceiptConst::ERRORCODE_SYNC_RESPONSE_ERROR;

                if ($errorCode == 44) {
                    $errorCode = ReceiptErrorCode::NOT_FIND_RECEIPT;
                } else if ($errorCode == ReceiptErrorCode::ERRORCODE_NO_NUMBER) {
                    // $sysErrorCode = ReceiptConst::ERRORCODE_SYNC_NO_NUMBER;
                }

                throw new Exception($data['RtnMsg'] . " 綠界錯誤代碼 ( " . $errorCode . " )", $errorCode);
            }

            return $data;
        } catch (Exception $exc) {

            // 找發生錯誤的 function 判斷為何種失敗
            $trace = $exc->getTrace();
            $errorFunction = $trace[0]['function'];
            $errorCode = $exc->getCode();

            // switch ($errorFunction) {
            //     case 'ServerPost':
            //         // 連不到遠端伺服器
            //         $errorCode = ReceiptConst::ERRORCODE_SYNC_SERVER_CONNECT_FAIL;
            //         break;
            //     case 'process_return':
            //         // 壓碼錯誤
            //         $errorCode = ReceiptConst::ERRORCODE_SYNC_AUTH_FAILD;
            //         break;
            //     default:
            //         $errorCode = ReceiptConst::ERRORCODE_POST_DATA_INVALID;
            //         break;
            // }

            throw new Exception($exc->getMessage() . " 系統錯誤代碼 (" . $exc->getCode() . ")", $errorCode);
        }
    }
}

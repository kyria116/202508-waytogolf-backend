<?php

namespace App\Services\QRLock;

use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Mockery\CountValidator\Exact;

/**
 * 新增合約密碼
 * 
 */
class ContractPasswordCreator
{

    /**
     * 產品序號 ( 一個門就是一個產品序號 )
     *
     * @var string
     */
    private $qrId = null;

    /**
     * 產品序號的金鑰
     *
     * @var string
     */
    private $key = null;

    /**
     * 開始時間
     *
     * @var DateTime
     */
    private $startTime = null;

    /**
     * 結束時間
     *
     * @var DateTime
     */
    private $endTime = null;
    private $remark = null;

    /**
     * 同步門禁序號：產品序號1=產品序號2=…= 同步設備序號可透過【查詢可同步設備列表】API查詢
     * @var string
     */
    private $syncId = null;

    /**
     * 代表密碼可使用次數，次數使用完畢立即失效
     *
     * @var int
     */
    private $times = null;

    /**
     * 初始化合約密碼資料
     *
     * @param string $qrId 產品序號 ( 一個門就是一個產品序號 )
     * @param string $key 產品序號的金鑰
     * @param DateTime $startTime 開始時間
     * @param DateTime $endTime 結束時間
     * @param string|null $remark 備註
     * @param string|null $syncId 同步門禁序號：產品序號1=產品序號2=…= 同步設備序號可透過【查詢可同步設備列表】API查詢
     * @param int|null $times 代表密碼可使用次數，次數使用完畢立即失效
     */
    function __construct($qrId, $startTime, $endTime, $remark = null, $syncId = null, $times = null)
    {

        $this->qrId = $qrId;
        $this->key = Config::getKey();

        // XXXX-XX-XX XX:XX = 年-月-日時:分，24小時制
        $this->startTime = $startTime->format('Y-m-d H:i');
        $this->endTime = $endTime->format('Y-m-d H:i');
        $this->remark = $remark;
        $this->syncId = $syncId;
        $this->times = $times;
    }

    /**
     * 送出新增合約密碼
     *
     * @return [ QRLock 單號, QRLock 密碼]
     */
    function create()
    {
        $params = [
            'QRID' => $this->qrId,
            'KEY' => $this->key,
            'SYNCID' => $this->syncId,
            'STARTTIME' => $this->startTime,
            'ENDTIME' => $this->endTime,
            'REMARK' => $this->remark,
            'TIMES' => $this->times
        ];
        $url = Config::getDomain() . '/new_contract';

        $response = Http::withQueryParameters(
            $params
        )->get($url);

        // Throw an exception if a client or server error occurred...
        $response->throw();

        // Throw an exception unless the response has a specific status code...
        $response->throwUnlessStatus(200);

        // 正常 QR0242412007&8359
        $content = $response->body();
        // 錯誤 errKEY errQR errDATA 20241210 當發現 QRID, key 同時錯誤，一次只會顯示一個錯誤

        if (preg_match('/^QR\d{10}&\d{4}$/', $content)) {
            // 合法的格式 QR0242412007&8359
            $parts = explode('&', $content);
            $qrlockInvoiceNo = $parts[0]; // 第一部分 QRLock 單號
            $qrlockPassword = $parts[1]; // 第二部分 QRLock 密碼
        } else {
            switch ($content) {
                case 'errKEY':
                    throw new Exception("無效金鑰");
                    break;
                case 'errQR':
                    throw new Exception("無效QRID");
                    break;
                case 'errDATA':
                    throw new Exception("日期或時間錯誤");
                    break;
                default:
                    Log::error("發生不明錯誤", $content);
                    throw new Exception("發生不明錯誤");
                    break;
            }
        }

        return [$qrlockInvoiceNo, $qrlockPassword];
    }
}

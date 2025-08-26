<?php

namespace App\Services\QRLock;

use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * 產生 QRCode 編碼 ( 產生合約密碼的 QRCode 編碼)
 */
class ContractPasswordQRCodeGenerator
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
     * QRCODE所代表的密碼 ( 密碼來自 CreateContractPassword )
     *
     * @var string
     */
    private $password = null;

    function __construct($qrId, $password)
    {

        $this->qrId = $qrId;
        $this->key = Config::getKey();
        $this->password = $password;
    }

    function generate()
    {
        $response = Http::withQueryParameters(
            [
                'QRID' => $this->qrId,
                'KEY' => $this->key,
                'PASS' => $this->password
            ]
        )->get(Config::getDomain() . '/passqrcode');

        // Throw an exception if a client or server error occurred...
        $response->throw();

        // Throw an exception unless the response has a specific status code...
        $response->throwUnlessStatus(200);

        // 正常會回傳一組編碼 EX: 676086461
        $content = $response->body();
        // 使用正則表達式檢查是否為 9 碼數字
        if (preg_match('/^\d{9}$/', $content)) {
            return $content;
        } else {
            $errorMessage = Config::getMessageByErrorKey($content);
            Log::error($errorMessage, $content);
            throw new Exception($errorMessage);
        }
    }
}

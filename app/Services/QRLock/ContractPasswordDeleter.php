<?php

namespace App\Services\QRLock;

use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * 刪除時效性密碼 (刪除合約密碼)
 */
class ContractPasswordDeleter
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
     * 單號
     *
     * @var string
     */
    private $book = null;

    function __construct($qrId, $book)
    {
        $this->qrId = $qrId;
        $this->key = Config::getKey();
        $this->book = $book;
    }

    function exec()
    {
        $response = Http::withQueryParameters(
            [
                'QRID' => $this->qrId,
                'KEY' => $this->key,
                'BOOK' => $this->book
            ]
        )->get(Config::getDomain() . '/deleteold');

        // Throw an exception if a client or server error occurred...
        $response->throw();

        // Throw an exception unless the response has a specific status code...
        $response->throwUnlessStatus(200);

        // 正常 Success
        $content = $response->body();

        if ($content === "Success") {
            return true;
        } else {
            $errorMessage = Config::getMessageByErrorKey($content);
            Log::error($errorMessage, $content);
            throw new Exception($errorMessage);
        }
    }
}

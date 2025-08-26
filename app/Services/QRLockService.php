<?php

namespace App\Services;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;

class QRLockService
{

    /**
     * 取得 QRCode圖片字串
     *
     * @param string $qrlockqrcode QRCode 代碼
     * @param boolean $toBase64
     * @return string
     */
    public static function getQRCodeData($qrlockqrcode, $toBase64 = false)
    {
        if (empty($qrlockqrcode)) {
            return null;
        }

        // 使用 Endroid QR Code 生成 QR Code     
        $result = Builder::create()
            ->data($qrlockqrcode) // QR Code 的內容
            ->encoding(new Encoding('UTF-8'))
            ->errorCorrectionLevel(ErrorCorrectionLevel::High) // 使用字串來設定錯誤校正級別
            ->size(200)
            ->build();

        if ($toBase64) {
            // 前後台介面使用此字串
            return base64_encode($result->getString());
        } else {
            // QRCode 信件使用此字串
            return $result->getString();
        }
    }
}

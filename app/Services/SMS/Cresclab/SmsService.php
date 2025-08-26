<?php

namespace App\Services\SMS\Cresclab;

use App\Models\Reservation;
use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SmsService
{


    public function __construct() {}

    public function pushReserveSuccessSms($cellphone, $url)
    {

        // QRCode 網址
        $phone = $this->formatTaiwanPhoneNumber($cellphone);
        $input = [
            'pnp_setting_id' => Config::getPnpSettingId(),
            'data' => [
                'phone_number' => $phone,
                'pnp' => [
                    'url' => $url,
                ],
                'sms' => [
                    'url' => $url,

                ],
            ],
        ];

        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer ' . Config::getAccessToken(),
        ])->post(Config::getPushSmsUrl(), $input);

        Log::info("發送預約單簡訊: ", $input);

        $responseBody = json_decode($response->body(), true) ?? [];
        $responseState = $response->status();
        Log::info("發送預約單簡訊狀態: {$responseState} 結果: ", $responseBody);

        if ($responseState == 200) {
            return $responseBody['id'];
        } else {
            if ($responseState >= 400 && $responseState < 500) {
                throw new Exception($response->body(), $responseState);
            } else {
                Log::error($response->body());
            }
        }
    }


    function formatTaiwanPhoneNumber($phoneNumber)
    {
        // 移除非數字字元
        $cleanNumber = preg_replace('/\D/', '', $phoneNumber);

        // 檢查是否是台灣手機號碼
        if (preg_match('/^09\d{8}$/', $cleanNumber)) {
            // 將 '09' 替換為 '+8869'
            return preg_replace('/^0/', '+886', $cleanNumber);
        } else {
            // 若格式不正確，回傳原始號碼或錯誤訊息
            throw new Exception('Invalid phone number');
        }
    }
}

<?php

namespace App\Services\ECPay;

use Ecpay\Sdk\Factories\Factory;
use Exception;

class FactoryService
{

    protected $hashIV = null;
    protected $hashKey = null;
    protected $merchantId = null;
    protected $postService = null;


    const TYPE_PAYMENT = 'payment';
    const TYPE_RECEIPT = 'receipt';

    function __construct($type)
    {
        if ($type == self::TYPE_PAYMENT) {
            // $this->hashIV = Config::getHashIV();
            // $this->hashKey = Config::getHashKey();
            // $this->merchantId = Config::getMerchantId();
            $this->hashIV = config('services.ecpay.merchant_creditcard_hash_iv');
            $this->hashKey = config('services.ecpay.merchant_creditcard_hash_key');
            $this->merchantId = config('services.ecpay.merchant_id_for_creditcard');
        } else {
            $this->merchantId = config('services.ecpay.merchant_id_for_invoice'); //ECPAY_MERCHANT_ID;
            $this->hashIV =  config('services.ecpay.merchant_invoice_hash_iv');
            $this->hashKey = config('services.ecpay.merchant_invoice_hash_key');
        }

        $factory = new Factory([
            'hashKey' => $this->hashKey,
            'hashIv' => $this->hashIV,
        ]);

        $this->postService = $factory->create('PostWithAesJsonResponseService');
    }

    function post($data, $url)
    {
        $input = [

            "MerchantID" => $this->merchantId,
            "RqHeader" => [
                "Timestamp" => time(),
            ],
            "Data" => $data
        ];

        $res = $this->postService->post($input, $url);
        if ($res['TransCode'] != 1) {
            $transCode = $res['TransCode'];
            throw new Exception($res['TransMsg'], $transCode);
        }

        if (!isset($res["Data"])) {
            throw new Exception("回傳沒有Data");
        }

        if ($res["Data"] === '') {
            throw new Exception("Data回傳空值");
        }

        return $res["Data"];
    }
}

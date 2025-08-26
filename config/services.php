<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],
    'ecpay'=>[
        'merchant_id_for_creditcard'=>env('ECPAY_MERCHANT_ID_FOR_CREDITCARD', '3002607'),
        'merchant_creditcard_hash_key'=>env('ECPAY_MERCHANT_CREDITCARD_HASH_KEY', 'pwFHCqoQZGmho4w6'),
        'merchant_creditcard_hash_iv'=>env('ECPAY_MERCHANT_CREDITCARD_HASH_IV', 'EkRm7iFT261dpevs'),


        'merchant_id_for_invoice'=>env('ECPAY_MERCHANT_ID_FOR_INVOICE', '2000132'),
        'merchant_invoice_hash_key'=>env('ECPAY_MERCHANT_INVOICE_HASH_KEY', 'ejCk326UnaZWKisg'),
        'merchant_invoice_hash_iv'=>env('ECPAY_MERCHANT_INVOICE_HASH_IV', 'q9jcZX8Ib9LM8wYk'),
    ],
    'cresclab'=>[
        'access_token'=>env('CRESCLAB_ACCESS_TOKEN'),
        'pnp_setting_id'=>env('CRESCLAB_PNP_SETTING_ID'),
        'push_sms_url'=>env('CRESCLAB_PUSH_SMS_URL','https://private-anon-86307a252e-cresclabstaging.apiary-mock.com/openapi/v1/pnp/message/push/'),
    ]
    // 正式站 https://einvoice.ecpay.com.tw/B2CInvoice/Issue
    ,
    'miezo'=>[
        'qrlock_domain'=>env('MIEZO_QRLOCK_DOMAIN',"https://qrlocktest.ddns.net"),// 不加斜線，由其他呼叫者自行決定要不要加
        'qrlock_key'=>env('MIEZO_QRLOCK_KEY',"03N0jZN41ki2")
    ]
];

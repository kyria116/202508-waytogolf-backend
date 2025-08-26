<?php

namespace App\Services\ECPay\Payment\Ecpg\GetTokenByTrade;

class OrderInfoDTO
{
    public $ID = 0;
    public string $MerchantTradeDate;
    public string $MerchantTradeNo;
    public float $TotalAmount;
    public string $TradeDesc;
    public string $ItemName;
    public string $ReturnURL;

    /**
     * 
     *
     * @param int $tradeId
     * @param string $tradeDate Y-m-d H:i:s
     * @param string $tradeNo
     * @param int $totalamount
     * @param array $itemNames
     * @param string $returnTradeUrl
     */
    public function __construct($tradeId, $tradeDate, $tradeNo, $totalamount, array $itemNames, string $returnTradeUrl)
    {
        $this->ID = $tradeId;
        $this->MerchantTradeDate = $tradeDate;
        $this->MerchantTradeNo = $tradeNo;
        $this->TotalAmount = $totalamount;
        $this->TradeDesc = "信用卡交易";
        $this->ItemName = implode("#", $itemNames);
        $this->ReturnURL = $returnTradeUrl . '/pay-creditcard/background-confirm-result';
    }

    public function toArray(): array
    {
        $arr = get_object_vars($this);
        unset($arr['ID']);  // 系統內部使用，不回傳給綠界
        return $arr;
    }
}

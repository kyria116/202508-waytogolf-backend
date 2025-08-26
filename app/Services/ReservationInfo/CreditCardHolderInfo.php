<?php

namespace App\Services\ReservationInfo;

class CreditCardHolderInfo extends FieldData
{

    public $cardholdername = null;
    public $cardmobilenumber = null;
    public $cardholderemail = null;
    public $cardbillincountrycode = null;
    public $cardbillingaddress = null;

    const NAME_RULE_PATTERN = '/[\d\s]+/u';

    public function __construct(array $info)
    {
        parent::__construct($info);

        if(!empty($this->cardholdername)){
            $this->cardholdername = preg_replace(self::NAME_RULE_PATTERN,'',$this->cardholdername);
        }
        if (!empty($this->cardmobilenumber)) {
            $this->cardmobilenumber = str_replace('+', '', $this->cardmobilenumber);
            $this->cardmobilenumber = str_replace('-', '', $this->cardmobilenumber);
        }
    }
}

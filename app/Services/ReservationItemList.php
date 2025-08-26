<?php

namespace App\Services;

class ReservationItemList
{
    // 總費用 = 總球道費+總人頭費
    public $totalamount = 0;
    //　總球道費　
    public $totalFairwayFee = 0;
    // 總人頭費
    public $totalPersonFee = 0;
    public $items = [];
    public $errors =[];
}

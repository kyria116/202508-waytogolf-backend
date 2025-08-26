<?php

namespace App\Services;


class FairwayInvSearchCondition
{

    /**
     * 開始時間
     *
     * @var string
     */
    public $starttime = null;

    /**
     * 開始時間
     *
     * @var string
     */
    public $endtime = null;


    /**
     * 特定地區
     *
     * @var int[]
     */
    public $regionIds = null;

    /**
     * 車行 ID
     *
     * @var int
     */
    public $companyId = null;

    /**
     * 店家 ID
     *
     * @var int
     */
    public $storeId = null;

    /**
     * 球道類型 ID
     *
     * @var int
     */
    public $fairwayTypeId = null;

    /**
     * 球道 IDs
     *
     * @var int[]
     */
    public $fairwayIds = null;

    /**
     * 車型 ID
     *
     * @var int
     */
    public $vehicletypeId = null;

    /**
     * 車品牌 ID
     *
     * @var int
     */
    public $brandId = null;

    /**
     * 需略過哪個訂單 ID
     *
     * @var int
     */
    public $ignoreReservationId = null;

    /**
     * 庫存需大於此數量
     *
     * @var int
     */
    public $quantity = null;

}

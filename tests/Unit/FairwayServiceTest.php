<?php

namespace Tests\Unit;

use App\Services\FairwayService;
use App\Models\Fairway;
use App\Models\FairwayType;
use App\Models\Reservation;
use App\Models\ReservationItem;
use App\Models\Store;
use App\Services\FairwayInvSearchCondition;
use DateTime;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FairwayServiceTest extends TestCase
{
    use RefreshDatabase;

    protected $fairwayService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fairwayService = new FairwayService();
    }

    /**
     * 測試當 starttime 為空時，是否拋出異常
     */
    public function testGetIdles_whenStarttimeIsEmpty_throwsException()
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage("查詢閒置球道，請傳入 starttime");

        $condition = new FairwayInvSearchCondition();
        $condition->endtime = '2025-03-22 10:00:00';

        $this->fairwayService->getIdles($condition);
    }

    /**
     * 測試當 endtime 為空時，是否拋出異常
     */
    public function testGetIdles_whenEndtimeIsEmpty_throwsException()
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage("查詢閒置球道，請傳入 endtime");

        $condition = new FairwayInvSearchCondition();
        $condition->starttime = '2025-03-22 08:00:00';

        $this->fairwayService->getIdles($condition);
    }

    /**
     * 測試當 validateByReserve 為 true 且找不到球道資訊時，是否拋出異常
     */
    public function testGetIdles_whenValidateByReserveIsTrueAndNoFairwayFound_throwsException()
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage("找不到球道資訊");

        $condition = new FairwayInvSearchCondition();
        $condition->starttime = '2025-03-22 08:00:00';
        $condition->endtime = '2025-03-22 10:00:00';
        $condition->fairwayTypeId = 1; // 假設不存在的球道類型 ID

        $this->fairwayService->getIdles($condition, true);
    }

    /**
     * 測試沒有預約時，所有球道都應該是完全可用的
     */
    public function testGetIdles_whenNoReservationsExist_allFairwaysShouldBeFullyAvailable()
    {
        // 準備測試數據
        $fairwayType = FairwayType::factory()->create();
        $fairway = Fairway::factory()->create(['fairwaytype_id' => $fairwayType->id]);

        $condition = new FairwayInvSearchCondition();
        $condition->starttime = '2025-03-22 08:00:00';
        $condition->endtime = '2025-03-22 10:00:00';
        $condition->fairwayTypeId = $fairwayType->id;

        // 執行測試
        $fairways = $this->fairwayService->getIdles($condition);

        // 斷言
        $this->assertCount(1, $fairways);
        $this->assertEquals(FairwayService::AVAILABLE_FULLY_AVAILABLE, $fairways[0]->available);
    }

    /**
     * 測試部分預約時，球道應該是部分可用的
     */
    public function testGetIdles_whenPartialReservationsExist_fairwayShouldBePartiallyAvailable()
    {
        // 準備測試數據
        $fairwayType = FairwayType::factory()->create();
        $fairway = Fairway::factory()->create(['fairwaytype_id' => $fairwayType->id]);

        // 建立一個預約，時間為 08:30 - 09:00
        $reservation = Reservation::factory()->create([
            'expectstarttime' => '2025-03-22 08:30:00',
            'expectendtime' => '2025-03-22 09:00:00',
        ]);
        ReservationItem::factory()->create([
            'reservation_id' => $reservation->id,
            'fairway_id' => $fairway->id,
            'expectstarttime' => $reservation->expectstarttime,
            'expectendtime' => $reservation->expectendtime,
        ]);

        $condition = new FairwayInvSearchCondition();
        $condition->starttime = '2025-03-22 08:00:00';
        $condition->endtime = '2025-03-22 10:00:00';
        $condition->fairwayTypeId = $fairwayType->id;

        // 執行測試
        $fairways = $this->fairwayService->getIdles($condition);

        // 斷言
        $this->assertCount(1, $fairways);
        $this->assertEquals(FairwayService::AVAILABLE_PARTIALLY_RESERVED, $fairways[0]->available);
    }

    /**
     * 測試完全預約時，球道應該是完全不可用的
     */
    public function testGetIdles_whenFullyReserved_fairwayShouldBeFullyReserved()
    {
        // 準備測試數據
        $fairwayType = FairwayType::factory()->create();
        $fairway = Fairway::factory()->create(['fairwaytype_id' => $fairwayType->id]);

        // 建立一個預約，時間為 08:00 - 10:00 (完全覆蓋查詢時間)
        $reservation = Reservation::factory()->create([
            'expectstarttime' => '2025-03-22 08:00:00',
            'expectendtime' => '2025-03-22 10:00:00',
        ]);
        ReservationItem::factory()->create([
            'reservation_id' => $reservation->id,
            'fairway_id' => $fairway->id,
            'expectstarttime' => $reservation->expectstarttime,
            'expectendtime' => $reservation->expectendtime,
        ]);

        $condition = new FairwayInvSearchCondition();
        $condition->starttime = '2025-03-22 08:00:00';
        $condition->endtime = '2025-03-22 10:00:00';
        $condition->fairwayTypeId = $fairwayType->id;

        // 執行測試
        $fairways = $this->fairwayService->getIdles($condition);

        // 斷言
        $this->assertCount(1, $fairways);
        $this->assertEquals(FairwayService::AVAILABLE_FULLY_RESERVED, $fairways[0]->available);
    }
}
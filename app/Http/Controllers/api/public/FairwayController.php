<?php

namespace App\Http\Controllers\api\public;

use App\Http\Controllers\Controller;
use App\Models\FairwayType;
use App\Models\Store;
use App\Services\DatePeriodService;
use App\Services\FairwayInvSearchCondition;
use App\Services\FairwayService;
use App\Services\StoreService;
use App\Services\UTCtoAppTime;
use DateInterval;
use DateTime;
use Exception;
use Illuminate\Http\Request;

class FairwayController extends Controller
{

    protected $fairwayService;
    public function __construct(FairwayService $fairwayService)
    {
        $this->fairwayService = $fairwayService;
    }


    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {

        $fairwayTypes = FairwayType::all()->keyBy('id');
        $data = $this->_index($request);
        $data->map(function ($fairway) use ($fairwayTypes) {
            $fairway->suggestedpeople = 0;
            if (isset($fairwayTypes[$fairway->fairwaytype_id])) {
                $fairway->suggestedpeople = $fairwayTypes[$fairway->fairwaytype_id]->suggestedpeople;
            }
            return $fairway;
        });
        return response()->json($data);
    }


    public function indexOverview(Request $request)
    {
        $data = $this->_index($request);
        // 前台：球道總覽：樓層>分類>球道
        $fairwayService = new FairwayService();
        $overview = $fairwayService->getOverview($data);
        return response()->json($overview);
    }

    private function _index(Request $request)
    {
        $type = $request->get('type') ?? null;
        $condition = $this->prepareIndexRequest($request);
        $data = $this->fairwayService->getIdles($condition, false, true, $type);
        return $data;
    }

    private function prepareIndexRequest(Request $request)
    {
        $validated = $request->validate([
            'reservestarttime' => 'required',
            'reserveendtime' => 'required',
            'fairwaytype_id' => 'nullable',
            'fairway_ids' => 'array|nullable',
            'fairway_ids.*' => 'integer',
        ]);


        $starttime = UTCtoAppTime::parseToString($validated['reservestarttime']);
        $endtime = UTCtoAppTime::parseToString($validated['reserveendtime']);

        $condition = new FairwayInvSearchCondition();
        $condition->starttime = $starttime;
        $condition->endtime = $endtime;
        $condition->fairwayTypeId = $request->get('fairwaytype_id');


        // 不能預約不要出現球道就好
        // $fairwayType = FairwayType::find($condition->fairwayTypeId);
        // if (empty($fairwayType)) {
        //     throw new Exception("找不到球道分類");
        // }

        // if ($fairwayType->onlinereserveenabled != 1) {
        //     throw new Exception("{$fairwayType->name}，目前不提供線上預約");
        // }

        if (isset($validated['fairway_ids']) && is_array($validated['fairway_ids'])) {
            $condition->fairwayIds = $validated['fairway_ids'];
        }
        return $condition;
    }


    public function getIdleTimePeriods(Request $request)
    {
        $validated = $request->validate([
            'fairwaytype_id' => 'required|integer',
            'date' => 'required|date',
            'hours' => 'required|integer',
        ]);

        $date = UTCtoAppTime::parse($validated['date']);
        $dateObj = new DateTime($date);
        list($reserveStart, $reserveEnd) = StoreService::getReserveOpenPeriodByDate(Store::find(Store::DEFAULT_STORE_ID), $dateObj->format("Y-m-d H:i:s"));

        // 若為今日要判斷要將目前時間+15分鐘且加完後，若無法被15整除則找最近的15分鐘整點時間
        $currentDate = new DateTime();
        if ($dateObj->format('Y-m-d') === $currentDate->format('Y-m-d')) {

            // 如果是今天，則進行相應的處理
            if ($reserveStart < $currentDate) {
                $reserveStart = $currentDate;

                $minute = $reserveStart->format("i");

                if ($minute <= 5) {
                    // 00:00 - 05:00
                    $reserveStart->setTime($reserveStart->format("H"), 15, 0);
                } elseif ($minute <= 20) {
                    // 05:00 - 20:00
                    $reserveStart->setTime($reserveStart->format("H"), 30, 0);
                } else if ($minute <= 35) {
                    // 20:00 - 35:00
                    $reserveStart->setTime($reserveStart->format("H"), 45, 0);
                } else if($minute <= 49){
                    // 35:00 - 49:00
                    $reserveStart->setTime($reserveStart->format("H") + 1, 0, 0);
                } else {
                    // 50:00 - 59:59
                    $reserveStart->setTime($reserveStart->format("H") + 1, 15, 0);
                }
            }
        }

        $starttime = $reserveStart->format('Y-m-d H:i:s');
        $endtime = $reserveEnd->format('Y-m-d H:i:s');
        $condition = new FairwayInvSearchCondition();
        $condition->fairwayTypeId = $validated['fairwaytype_id'];
        $condition->starttime = $starttime;
        $condition->endtime = $endtime;
        $hours = $request->get('hours') ?? 1;
        $intervalMinutes = $hours * 60;
        $interval = new DateInterval("PT" . $intervalMinutes . "M");
        $dateRange = DatePeriodService::getDateRangeByDateTime($reserveStart, $reserveEnd);
        $fdata = $this->fairwayService->getIdleTimePeriods($condition, false, true, $dateRange);

        // 取得店家可預約的時段區間
        $data = [];
        foreach ($dateRange as $rDate) {

            $dateEnd = clone $rDate;
            $dateEnd->add($interval);
            $available = true;
            foreach ($fdata as $fPeiod) {

                if ($fPeiod['available'] == true) {
                    // 只針對已被預約的時段判斷若與顯示的時段重疊則不允許預約
                    continue;
                }

                $isOverlap = DatePeriodService::isOverlappingPeriod($rDate, $dateEnd, new DateTime($fPeiod['start']), new DateTime($fPeiod['end']));
                if ($isOverlap) {
                    $available = false;
                    break;
                }
            }

            if ($dateEnd > $reserveEnd) {
                // 當結束時間已 < 可預約的結束時間，才可預約
                $available = false;
                break;
            }
            $item = [
                'start' => $rDate->format("Y-m-d H:i:s"),
                'end' =>  $dateEnd->format("Y-m-d H:i:s"),
                'period' => $rDate->format("H:i"),
                'avaliable' => $available
            ];
            $data[] = $item;
        }

        return response()->json($data);
    }


    public function getTimePeriods(Request $request)
    {

        $validated = $request->validate([
            'date' => 'required|date',
            'hours' => 'required|integer',
        ]);


        $dateObj = UTCtoAppTime::parse($validated['date']);
        $houors = $request->get('hours') ?? 1;
        $interval = new DateInterval("PT" . $houors . "H");
        // 取得店家可預約的區間
        list($reserveStart, $reserveEnd) = StoreService::getReserveOpenPeriodByDate(Store::find(Store::DEFAULT_STORE_ID), $dateObj->format("Y-m-d H:i:s"));
        $dateRange = DatePeriodService::getDateRangeByDateTime($reserveStart, $reserveEnd);
        $data = [];

        foreach ($dateRange as $rDate) {

            $dateEnd = clone $rDate;
            $dateEnd->add($interval);
            $avaliable = true;
            if ($dateEnd > $reserveEnd) {
                // 當結束時間已 < 可預約的結束時間，才可預約
                $avaliable = false;
                break;
            }
            $item = [
                'start' => $rDate->format("Y-m-d H:i:s"),
                'end' =>  $dateEnd->format("Y-m-d H:i:s"),
                'period' => $rDate->format("H:i"),
                'avaliable' => $avaliable
            ];
            $data[] = $item;
        }

        return response()->json($data);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}

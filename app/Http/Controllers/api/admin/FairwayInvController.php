<?php

namespace App\Http\Controllers\api\admin;

use App\Http\Controllers\Controller;
use App\Services\FairwayInvSearchCondition;
use App\Services\FairwayService;
use App\Services\UTCtoAppTime;
use DateTime;
use Exception;
use Illuminate\Http\Request;

class FairwayInvController extends Controller
{
    protected $fairwayService;
    public function __construct(FairwayService $fairwayService)
    {
        $this->fairwayService = $fairwayService;
    }

    public function indexOverview(Request $request)
    {
        $data = $this->_indexByPeriod($request);
        // 前台：球道總覽：樓層>分類>球道
        $fairwayService = new FairwayService();
        $overview = $fairwayService->getOverview($data);
        return response()->json($overview);
    }

    private function _indexByPeriod(Request $request)
    {
        $validated = $request->validate([
        // 必須是時間格式的字串 2025-01-21T16:00:00.000Z 或 2025-01-21 16:00:00
            'reservestarttime' => 'required|date_format:Y-m-d\TH:i:s.v\Z,Y-m-d H:i:s',
            'reserveendtime' => 'nullable|date_format:Y-m-d\TH:i:s.v\Z,Y-m-d H:i:s',
            'hours' => 'nullable|numeric',
            'fairwaytype_id' => 'nullable',
            'reservation_id' => 'nullable|integer',
        ]);

        $starttime = UTCtoAppTime::parseToString($validated['reservestarttime']);
        if (isset($validated['reserveendtime'])) {
            $endtime = UTCtoAppTime::parseToString($validated['reserveendtime']);
        } else if (isset($validated['hours'])) {
            // 如果 reserveendtime 沒有提供，則使用 hours 來計算結束時間
            $endtime = new DateTime($starttime);
            $minutes = $validated['hours'] * 60; // 將小時轉換為分鐘
            $endtime->modify('+' . $minutes . ' minutes');
            $endtime = $endtime->format('Y-m-d H:i:s');
        } else {
            throw new Exception("預約時數、預約結束時間須擇一填寫");
        }

        $fairwayService = new FairwayService();

        $condition = new FairwayInvSearchCondition();
        $condition->starttime = $starttime;
        $condition->endtime = $endtime;
        $condition->fairwayTypeId = $request->get('fairwaytype_id') ?? null;
        $condition->ignoreReservationId = $request->get('reservation_id') ?? null;

        $data = $fairwayService->getIdles($condition, false, false);
        return $data;
    }



    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {

        $data = $this->_indexByPeriod($request);

        $request->validate([
            'show-all' => 'nullable|boolean',
        ]);
        $showAll = $request->get('show-all', false);
        
        // 只顯示可以預約的球道
        if(!$showAll) {
            $data = $data->filter(function ($fairway) {
                return $fairway->available === FairwayService::AVAILABLE_FULLY_AVAILABLE;
            });
        }
        
        return response()->json($data);
    }

}

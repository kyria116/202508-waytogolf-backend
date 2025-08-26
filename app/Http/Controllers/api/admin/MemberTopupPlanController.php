<?php

namespace App\Http\Controllers\api\admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MemberTopupPlanRequest;
use App\Http\Requests\UpdateMemberTopupPlanRequest;
use App\Models\FairwayType;
use App\Models\MemberTopupPlan;
use App\Models\MemberTopupPlanFairwayType;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MemberTopupPlanController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $count = $request->count ?? 10;
        $data = MemberTopupPlan::paginate($count);
        $data->map(function ($plan) {
            $plan->fairwaytypes;
            $plan->fairwaytypes->map(function ($fairwaytype) {

                $fairwaytype->fairwaytype;
                return $fairwaytype;
            });
            return $plan;
        });
        return response()->json($data);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(MemberTopupPlanRequest $request)
    {
        $validated = $request->validated();

        $fairwaytypes = $validated[MemberTopupPlanRequest::FIELD_FAIRWAYTYPES];
        unset($validated[MemberTopupPlanRequest::FIELD_FAIRWAYTYPES]);
        $info = $validated;

        $data = DB::transaction(function () use ($info, $fairwaytypes) {
            $plan = MemberTopupPlan::create($info);

            $this->_setFairwayTypes($plan->fresh(), $fairwaytypes);

            $plan->fairwaytypes;
            return $plan;
        });
        return response()->json($data);
    }

    /**
     * Display the specified resource.
     */
    public function show(MemberTopupPlan $memberTopupPlan)
    {
        $memberTopupPlan->fairwaytypes;
        return response()->json($memberTopupPlan);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateMemberTopupPlanRequest $request, MemberTopupPlan $plan)
    {
        $validated = $request->validated();
        $fairwaytypes = $validated[UpdateMemberTopupPlanRequest::FIELD_FAIRWAYTYPES];
        unset($validated[UpdateMemberTopupPlanRequest::FIELD_FAIRWAYTYPES]);
        $info = $validated;

        $data = DB::transaction(function () use ($plan, $info, $fairwaytypes) {
            $plan->update($info);

            $fairwaytypeIds = $this->_setFairwayTypes($plan->fresh(), $fairwaytypes);

            if (!empty($fairwaytypeIds)) {
                MemberTopupPlanFairwayType::where(MemberTopupPlanFairwayType::FIELD_PLAN_ID, $plan->id)
                    ->whereNotIn(MemberTopupPlanFairwayType::FIELD_FAIRWAYTYPE_ID, $fairwaytypeIds)->delete();
            }

            $plan->fresh();
            $plan->fairwaytypes;
            return $plan;
        });
        return response()->json($data);
    }


    private function _setFairwayTypes(MemberTopupPlan $plan, $fairwayTypes)
    {
        $fairwaytypeIds = [];
        foreach ($fairwayTypes as $fairwaytype) {
            $ftypeId = $fairwaytype[MemberTopupPlanFairwayType::FIELD_FAIRWAYTYPE_ID];

            if (!FairwayType::find($ftypeId)) {
                throw new Exception("找不到球道分類 ID: " . $ftypeId);
            }
            $cFairwaytype = [
                MemberTopupPlanFairwayType::FIELD_PLAN_ID => $plan->id,
                MemberTopupPlanFairwayType::FIELD_FAIRWAYTYPE_ID =>  $ftypeId,
            ];

            MemberTopupPlanFairwayType::firstOrCreate($cFairwaytype);
            $fairwaytypeIds[] = $cFairwaytype[MemberTopupPlanFairwayType::FIELD_FAIRWAYTYPE_ID];
        }

        return $fairwaytypeIds;
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(MemberTopupPlan $plan)
    {

        try {
            $plan = $plan->delete();
            return response()->json($plan);
        } catch (QueryException $e) {
            Log::error($e->getMessage(), $e->getTrace());
            $statusCode = Response::HTTP_UNPROCESSABLE_ENTITY;
            throw new Exception("已被其他資料使用無法刪除", $statusCode);
        }
    }
}

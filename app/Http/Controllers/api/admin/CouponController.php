<?php

namespace App\Http\Controllers\api\admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CouponRequest;
use App\Http\Requests\UpdateCouponRequest;
use App\Models\Coupon;
use App\Models\CouponFairwayType;
use App\Models\FairwayType;
use App\Services\CouponService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\QueryException;

class CouponController extends Controller
{


    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $count = $request->count ?? 10;
        $data = Coupon::where(function ($query) {})->paginate($count);
        $data->map(function ($coupon) {
            // 畫面須顯示以下資料
            $coupon->fairwaytypes;
            $coupon->fairwaytypes->map(function ($fairwaytype) {

                $fairwaytype->fairwaytype;
                return $fairwaytype;
            });
            return $coupon;
        });
        return response()->json($data);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(CouponRequest $request)
    {
        $validated = $this->_formatInfo($request->validated());

        $fairwaytypes = $validated[CouponRequest::FIELD_FAIRWAYTYPES];
        unset($validated[CouponRequest::FIELD_FAIRWAYTYPES]);
        $info = $validated;

        $data = DB::transaction(function () use ($info, $fairwaytypes) {
            $coupon = Coupon::create($info);

            $this->_setFairwayTypes($coupon->fresh(), $fairwaytypes);

            $coupon->fairwaytypes;
            return $coupon;
        });
        return response()->json($data);
    }

    /**
     * Display the specified resource.
     */
    public function show(Coupon $coupon)
    {
        $coupon->fairwaytypes->map(function ($ctype) {
            $ctype->fairwaytype;
            return $ctype;
        });

        return response()->json($coupon);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateCouponRequest $request, Coupon $coupon)
    {
        $validated = $this->_formatInfo($request->validated());
        $fairwaytypes = $validated[UpdateCouponRequest::FIELD_FAIRWAYTYPES];
        unset($validated[UpdateCouponRequest::FIELD_FAIRWAYTYPES]);
        $info = $validated;

        $data = DB::transaction(function () use ($coupon, $info, $fairwaytypes) {
            $coupon->update($info);

            $fairwaytypeIds = $this->_setFairwayTypes($coupon->fresh(), $fairwaytypes);

            if (!empty($fairwaytypeIds)) {
                CouponFairwayType::where(CouponFairwayType::FIELD_COUPON_ID, $coupon->id)
                    ->whereNotIn(CouponFairwayType::FIELD_FAIRWAYTYPE_ID, $fairwaytypeIds)->delete();
            }

            $coupon->fresh();
            $coupon->fairwaytypes;
            return $coupon;
        });
        return response()->json($data);
    }

    private function _formatInfo($validated)
    {
        $type = $validated[Coupon::FIELD_TYPE];
        switch ($type) {
            case Coupon::TYPE_DISCOUNT:
                $validated[Coupon::FIELD_DISCOUNTAMOUNT] = null;
                $validated[Coupon::FIELD_DISCOUNTHOURS] = null;
                break;
            case Coupon::TYPE_PRICE_OFF:
                $validated[Coupon::FIELD_DISCOUNTRATE] = null;
                $validated[Coupon::FIELD_DISCOUNTHOURS] = null;
                break;
            case Coupon::TYPE_HOURS_OFF:
                $validated[Coupon::FIELD_DISCOUNTRATE] = null;
                $validated[Coupon::FIELD_DISCOUNTAMOUNT] = null;
                break;

            default:
                # code...
                break;
        }
        return $validated;
    }

    private function _setFairwayTypes(Coupon $coupon, $fairwayTypes)
    {
        $fairwaytypeIds = [];
        foreach ($fairwayTypes as $fairwaytype) {
            $ftypeId = $fairwaytype[CouponFairwayType::FIELD_FAIRWAYTYPE_ID];

            if (!FairwayType::find($ftypeId)) {
                throw new Exception("找不到球道分類 ID: " . $ftypeId);
            }
            $cFairwaytype = [
                CouponFairwayType::FIELD_COUPON_ID => $coupon->id,
                CouponFairwayType::FIELD_FAIRWAYTYPE_ID =>  $ftypeId,
            ];

            CouponFairwayType::firstOrCreate($cFairwaytype);
            $fairwaytypeIds[] = $cFairwaytype[CouponFairwayType::FIELD_FAIRWAYTYPE_ID];
        }

        return $fairwaytypeIds;
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Coupon $coupon)
    {
        try {
            $data = $coupon->delete();
        } catch (QueryException $e) {
            Log::error($e->getMessage(), $e->getTrace());
            $statusCode = Response::HTTP_UNPROCESSABLE_ENTITY;
            throw new Exception("已被預約單使用無法刪除", $statusCode);
        }

        return response()->json($data);
    }

    public function indexTypes()
    {
        $data = CouponService::getTypes();
        return response()->json($data);
    }
}

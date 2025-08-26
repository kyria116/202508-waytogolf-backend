<?php

namespace App\Http\Controllers\api\public;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Services\CouponService;
use Illuminate\Http\Request;

class CouponController extends Controller
{

    protected $couponService;
    function __construct(CouponService $couponService)
    {
        $this->couponService = $couponService;
    }
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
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
    public function show(Request $request)
    {

        $validated = $request->validate([
            'code' => 'required|string',
            // 'starttime' => 'required',
            // 'endtime' => 'required',
            // 'membercellphone' => 'required',
        ]);

        $data = Coupon::where(Coupon::FIELD_CODE, $validated['code'])->firstOrFail();
        
        // $data = $this->couponService->getValidByCode($validated['starttime'], $validated['endtime'], $validated['membercellphone'], $validated['code']);
        return response()->json($data);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Coupon $coupon)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Coupon $coupon)
    {
        //
    }
}

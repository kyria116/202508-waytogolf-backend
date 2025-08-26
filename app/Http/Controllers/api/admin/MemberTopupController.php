<?php

namespace App\Http\Controllers\api\admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTopupRequest;
use App\Models\Member;
use App\Models\MemberTopup;
use App\Models\MemberTopupLog;
use App\Models\MemberTopupPlan;
use App\Models\Payment;
use App\Services\MemberTopupService;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MemberTopupController extends Controller
{

    protected $topupService = null;

    function __construct(MemberTopupService $topupService)
    {

        $this->topupService = $topupService;
    }
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request, Member $member)
    {
        $count = $request->count ?? 10;
        $data = MemberTopup::where('member_id', $member->id)->orderBy(MemberTopup::FIELD_CREATED_AT, 'desc')->paginate($count);
        $data->map(function ($topup) {
            $topup->membertopupplan; // 顯示 plan 
            return $topup;
        });
        return response()->json($data);
    }

    /**
     * Display a listing of the resource.
     */
    public function indexPayments(Request $request, Member $member, MemberTopup $topup)
    {
        $count = $request->count ?? 10;
        $data = Payment::topup($topup->id)->paginate($count);
        return response()->json($data);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreTopupRequest $request, Member $member)
    {
        $validated = $request->validated();

        $info = $validated;
        $payment = $validated['payment'];
        unset($info['payment']);

        // 儲值
        $memberTopup = $this->topupService->topup($member->id, $info, $payment);


        return response()->json($memberTopup);
    }

    /**
     * Display the specified resource.
     */
    public function show(Member $member, MemberTopup $memberTopup)
    {
        $memberTopup->membertopupplan; // 顯示 plan 
        return response()->json($memberTopup);
    }

    public function showByTopupCode(Request $request, $topupCode)
    {
        $data = MemberTopup::where(MemberTopup::FIELD_CODE, $topupCode)->with('member')->first();
        
        return response()->json($data);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Member $member, MemberTopup $memberTopup)
    {
        // 將
    }

    /**
     * 取消儲值
     *
     * @param Request $request
     * @param Member $member
     * @param MemberTopup $memberTopup
     * @param Payment $payment
     * @return void
     */
    public function cancelPayment(Request $request, Member $member, MemberTopup $memberTopup, Payment $payment)
    {

        //   測試取消儲值，刪除方案
        $data = $this->topupService->rollbackTopupByPayment($payment);
        return response()->json($data);
    }

    /**
     * 刪除會員儲值的會員方案
     */
    public function destroy(Request $request, Member $member, MemberTopup $memberTopup)
    {

        try {

            if($member->id != $memberTopup->member_id){
                throw new Exception("無法刪除非本人的儲值方案");
            }

            $balanceamount = round($memberTopup->balanceamount);
            if ($balanceamount > 0) {
                // 取得 membertopup 最後一筆 付款紀錄，看若與她相等，請她先取消儲值，才能刪除會員方案
                $payment = Payment::topup($memberTopup->id)->orderBy(Payment::FIELD_CREATED_AT, 'desc')->first();
                $paymentAmount = round($payment->amount);
                if (!empty($payment) && $balanceamount >= $paymentAmount) {
                    throw new Exception("請先取消將最近一次的儲值紀錄，系統將一併作廢發票");
                }
            }

            $data = $this->topupService->deduct($memberTopup, $balanceamount,'會員餘額歸零');            
            $data = $memberTopup->delete();
        } catch (QueryException $e) {
            Log::error($e->getMessage(), $e->getTrace());
            $statusCode = Response::HTTP_UNPROCESSABLE_ENTITY;
            throw new Exception("已被預約單使用無法刪除", $statusCode);
        }

        return response()->json($data);
    }

    public function getLogs(Request $request, Member $member)
    {

        $count = $request->count ?? 10;
        $topupId = $request->topup_id ?? -1;

        if (!isset($request->topup_id) || !is_numeric($request->topup_id)) {
            $topupId = -1;
        } else {
            $topupId = $request->topup_id;
        }

        $data = MemberTopupLog::where('member_id', $member->id)->where(MemberTopupLog::FIELD_MEMBERTOPUP_ID, $topupId)->where(function ($query) {})->paginate($count);

        $data->map(function ($log) {
            if ($log->action == MemberTopupLog::ACTION_TOPUP) {
                $payment = Payment::topup($log->membertopup_id)->where(Payment::FIELD_REFERNO, $log->serialno)->first();
                if (!empty($payment)) {
                    $log->payment = $payment;
                }
            }
            return $log;
        });

        return response()->json($data);
    }
}

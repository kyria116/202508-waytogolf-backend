<?php

namespace App\Http\Controllers\api\public;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\MemberTopup;
use Exception;
use Illuminate\Http\Request;

class MemberController extends Controller
{
    function show(Request $request)
    {

        $validated = $request->validate([
            'code' => 'required|string',
            'cellphone' => 'required',
        ], [], [
            'code' => '會員儲值代碼',
            'cellphone' => '手機',
            //'cellphone' => '手機或電子信箱',
        ]);


        $topup = MemberTopup::where(MemberTopup::FIELD_CODE, $validated['code'])->first();
        if (empty($topup)) {
            throw new Exception("找不到符合儲值代碼的會員");
        }

        $cellphone = $validated['cellphone'];
        $member = Member::where(function ($query) use ($cellphone) {
            $query->where(Member::FIELD_CELLPHONE, $cellphone);
            // $query->orWhere(Member::FIELD_EMAIL, $cellphone);
        })->first();

        if (empty($member)) {
            throw new Exception("找不到會員資料");
        }

        if ($member->id != $topup->member_id) {
            throw new Exception("找不到符合的會員資料");
        }

        $member->topup = $topup;

        $member->topup->logs; // 取得使用紀錄
        $member->topup->logs->map(function ($log) {
            if (!empty($log->reservation)) {
                $log->reservation->setVisible(['serialno']);
            }
            return $log;
        });


        return response()->json($member);
    }
}

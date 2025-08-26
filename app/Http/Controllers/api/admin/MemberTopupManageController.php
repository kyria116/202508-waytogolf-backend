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

class MemberTopupManageController extends Controller
{

    protected $topupService = null;

    function __construct(MemberTopupService $topupService)
    {

        $this->topupService = $topupService;
    }
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $count = $request->count ?? 10;
        $data = MemberTopup::where(function ($query) use ($request) {
            $code = $request->get('code');

            if (!empty($code)) {
                $query->where(MemberTopup::FIELD_CODE, $code);
            }
        })->paginate($count);
        return response()->json($data);
    }
}

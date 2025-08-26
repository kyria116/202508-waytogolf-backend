<?php

namespace App\Http\Controllers\api\admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MemberRequest;
use App\Http\Requests\UpdateMemberRequest;
use App\Models\Member;
use App\Models\MemberTopup;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class MemberController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $count = $request->count ?? 10;
        $data = Member::ofNameLike($request->get(Member::FIELD_NAME))
            ->ofCellphoneLike($request->get(Member::FIELD_CELLPHONE))
            ->where(function ($query) use ($request) {
                if ($request->get(Member::SEARCH_TOPUPCODE)) {
                    $query->whereHas('membertopups', function ($query) use ($request) {
                        $query->where(MemberTopup::FIELD_CODE, $request->get(Member::SEARCH_TOPUPCODE));
                    });
                }
            })->orderBy(Member::FIELD_CREATED_AT, 'desc')->paginate($count);

        return response()->json($data);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(MemberRequest $request)
    {

        $validated = $request->validated();
        $data = Member::create($validated);
        return response()->json($data);
    }

    /**
     * Display the specified resource.
     */
    public function show(Member $member)
    {
        return response()->json($member);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateMemberRequest $request, Member $member)
    {

        $member->update($request->validated());
        return response()->json($member->fresh());
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Member $member)
    {

        try {
            $data = $member->delete();
            return response()->json($data);
        } catch (QueryException $e) {
            Log::error($e->getMessage(), $e->getTrace());
            $statusCode = Response::HTTP_UNPROCESSABLE_ENTITY;
            throw new Exception("已被其他資料使用無法刪除", $statusCode);
        }
    }
}

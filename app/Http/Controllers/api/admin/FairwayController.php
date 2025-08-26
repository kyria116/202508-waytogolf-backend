<?php

namespace App\Http\Controllers\api\admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\FairwayRequest;
use App\Http\Requests\UpdateFairwayRequest;
use App\Models\Fairway;
use App\Services\FairwayService;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class FairwayController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $count = 9999; // 因為前台要有批次修改功能，若加分頁，可能會有漏改的問題故先預設 較大的筆數
        $data = Fairway::where(function () {})->paginate($count);
        $data->map(function ($fairway) {
            $fairway->floor;
            $fairway->fairwaytype;
            return $fairway;
        });
        return response()->json($data);
    }


    public function indexOverview(Request $request)
    {
        $data = Fairway::all();
        // 前台：球道總覽：樓層>分類>球道
        $fairwayService = new FairwayService();
        $overview = $fairwayService->getOverview($data);
        return response()->json($overview);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(FairwayRequest $request)
    {
        $validated = $request->validated();

        $data = Fairway::create($validated);
        return response()->json($data);
    }

    /**
     * Display the specified resource.
     */
    public function show(Fairway $fairway)
    {
        return response()->json($fairway);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateFairwayRequest $request, Fairway $fairway)
    {
        $fairway->update($request->validated());
        return response()->json($fairway->fresh());
    }

    public function updateFairwayType(Request $request)
    {

        $validated =  $request->validate([
            'fairwaytype_id' => ['integer', 'required', 'exists:App\Models\FairwayType,id'],
            'fairway_ids' => ['array', 'required'],
            'fairway_ids.*' => ['integer', 'required', 'exists:App\Models\Fairway,id'],
        ]);

        foreach ($validated['fairway_ids'] as $fairwayId) {
            $fairway = Fairway::find($fairwayId);

            if (!empty($fairway)) {
                $fairway->fairwaytype_id = $validated['fairwaytype_id'];
                $fairway->update();
            }
        }
        return response()->json(true);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Fairway $fairway)
    {

        try {
            $data = $fairway->delete();
            return response()->json($data);
        } catch (QueryException $e) {
            Log::error($e->getMessage(), $e->getTrace());
            $statusCode = Response::HTTP_UNPROCESSABLE_ENTITY;
            throw new Exception("已被預約單使用無法刪除", $statusCode);
        }
    }
}

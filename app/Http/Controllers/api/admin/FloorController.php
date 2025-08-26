<?php

namespace App\Http\Controllers\api\admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFloorRequest;
use App\Http\Requests\UpdateFloorRequest;
use App\Models\Floor;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class FloorController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $count = $request->count ?? 10;
        $data = Floor::paginate($count);
        return response()->json($data);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreFloorRequest $request)
    {
        $validated = $request->validated();
        $data = Floor::create($validated);
        return response()->json($data);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, Floor $floor)
    {
        return response()->json($floor);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateFloorRequest $request, Floor $floor)
    {
        $validated = $request->validated();

        $floor->update($validated);

        return response()->json($floor->fresh());
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Floor $floor)
    {
        try {
            $data = $floor->delete();
            return response()->json($data);
        } catch (QueryException $e) {
            Log::error($e->getMessage(), $e->getTrace());
            $statusCode = Response::HTTP_UNPROCESSABLE_ENTITY;
            throw new Exception("已被其他資料使用無法刪除", $statusCode);
        }
    }
}

<?php

namespace App\Http\Controllers\api\admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFairwayTypeRequest;
use App\Http\Requests\UpdateFairwayTypeRequest;
use App\Models\FairwayType;
use App\Services\FairwayTypePhotoService;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class FairwayTypeController extends Controller
{

    protected $fairwayTypePhotoService;
    function __construct(FairwayTypePhotoService $fairwayTypePhotoService)
    {
        $this->fairwayTypePhotoService = $fairwayTypePhotoService;
    }
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $count = $request->count ?? 10;
        $data = FairwayType::where(function ($query) {})->paginate($count);
        $data->map(function ($type) {
            return $this->fairwayTypePhotoService->show($type);
        });

        return response()->json($data);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreFairwayTypeRequest $request)
    {

        $validated = $request->validated();


        $data = FairwayType::create($validated);


        return response()->json($data);
    }

    /**
     * Display the specified resource.
     */
    public function show(FairwayType $fairwayType)
    {
        $fairwayType = $this->fairwayTypePhotoService->show($fairwayType);
        return response()->json($fairwayType);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateFairwayTypeRequest $request, FairwayType $fairwayType)
    {

        $fairwayType->update($request->validated());
        return response()->json($fairwayType->fresh());
    }

    public function uploadPhoto(Request $request, FairwayType $fairwayType)
    {

        $validated = $request->validate([
            'photo' => 'required|image|min:0.1|max:10240'
        ]);
        $data = $this->fairwayTypePhotoService->store($fairwayType, $validated['photo']);
        return response()->json($data);
    }
    public function deletePhoto(Request $request, FairwayType $fairwayType)
    {

        $data = $this->fairwayTypePhotoService->delete($fairwayType);
        return response()->json($data->fresh());
    }


    /**
     * Remove the specified resource from storage.
     */
    public function destroy(FairwayType $fairwayType)
    {

        try {
            $data = $fairwayType->delete();
            return response()->json($data);
        } catch (QueryException $e) {
            Log::error($e->getMessage(), $e->getTrace());
            $statusCode = Response::HTTP_UNPROCESSABLE_ENTITY;
            throw new Exception("已被其他資料使用無法刪除", $statusCode);
        }
    }
}

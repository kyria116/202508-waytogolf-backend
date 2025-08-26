<?php

namespace App\Http\Controllers\api\public;

use App\Http\Controllers\Controller;
use App\Models\FairwayType;
use App\Services\FairwayTypePhotoService;
use App\Services\ImageService;
use Illuminate\Http\Request;

class FairwayTypeController extends Controller
{

    protected $fairwayTypePhotoService, $imageService;
    function __construct(FairwayTypePhotoService $fairwayTypePhotoService, ImageService $imageService)
    {
        $this->fairwayTypePhotoService = $fairwayTypePhotoService;
        $this->imageService = $imageService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $data = FairwayType::get();

        $data->map(function ($type) {
            return $this->fairwayTypePhotoService->show($type);
        });

        return response()->json($data);
    }

    public function showPhoto(Request $request, FairwayType $fairwayType)
    {

        $storegeFilePath = $this->imageService->getStorageThumbnailPath($fairwayType->filepath);
        $fullFilePath = $this->imageService->getFullPath($storegeFilePath);
        return response()->file($fullFilePath);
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
    public function show(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}

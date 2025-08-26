<?php

namespace App\Services;

use App\Models\FairwayType;

class FairwayTypePhotoService
{
    const ROUTE_NAME_FAIRWAY_TYPE_PHOTO = 'fairway-type-photo';

    protected $imageService;
    public function __construct(ImageService $imageService)
    {
        $this->imageService = $imageService;
    }

    /**
     * 儲存球道分類照片
     *
     * @param FairwayType $type
     * @param file $imageFile
     * @return FairwayType
     */
    function store(FairwayType $type, $imageFile = null)
    {

        if ($imageFile) {
            if ($type->filepath) {
                // 刪除舊圖片
                $this->imageService->removeFile($type->filepath);
            }

            $image = $this->imageService->uploadByFileContent(
                $imageFile,
                FairwayType::IMAGE_PATH,
                $type->id
            );
            $type->update([
                'filepath' => $image['image_filepath'],
                'contenttype' => $imageFile->getMimeType() // 都抓不到值 why?
            ]);
            $type->refresh();
        }

        return $type;
    }

    const TYPE_PATH = 'path';
    const TYPE_BASE64 = 'base64';
    /**
     * 取得照片
     *
     * @param FairwayType $type
     * @param string $size 若不傳入，則回傳縮圖
     * @return FairwayType
     */
    function show(FairwayType $type, $showType = self::TYPE_PATH, $size = null)
    {
        if ($size != ImageService::SIZES_ORIGINAL) {
            if ($showType == self::TYPE_BASE64) {
                $filedata = $this->imageService->getThumbnailData($type->filepath);
                $type->filedata = $filedata;
            } else {
                $type->fileurl = $this->getPhotoUrl($type);
            }
        } else {
            if ($showType == self::TYPE_BASE64) {
                $filedata = $this->imageService->getData($type->filepath);
                $type->filedata = $filedata;
            } else {
                $type->fileurl = $this->getPhotoUrl($type);
            }
        }

        return $type;
    }

    function getPhotoUrl(FairwayType $fairwayType)
    {
        // route 加上 time 才不會有圖片快取的問題
        return route(self::ROUTE_NAME_FAIRWAY_TYPE_PHOTO, ['fairway_type' => $fairwayType, 'time' => time()]);
    }

    function delete(FairwayType $type)
    {

        if (!empty($type->filepath)) {
            $this->imageService->removeFile($type->filepath);
        }
        $type->filepath = null;
        $type->contenttype = null;
        $type->refresh();
        return $type;
    }
}

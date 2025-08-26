<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Imagick\Driver;

class ImageService
{
    const FILE_NAME_SUBFIX_THUMB = '-thumb';

    const DEFAULT_IMAGE = 'default_photo.png';

    const SIZES_ORIGINAL = 'original';

    function __construct() {}

    /**
     * 上傳 fileContent 類型的圖片
     * @param Illuminate\Http\UploadedFile|string $file 檔案內容
     * @param string $destPath 目的路徑
     * @param string $destFileName 檔名
     * @param bool $makeThumbnail 是否壓縮圖檔
     * @param int $maxWidth 縮圖最大寬度
     * @param int $maxHeight 縮圖最大高度
     * @return array 檔案路徑
     */
    public function uploadByFileContent($file, $destPath, $destFileName, $makeThumbnail = true, $maxWidth = 300, $maxHeight = 300)
    {
        if (is_string($file)) {
            $ext = pathinfo($file)['extension'];
        } else {
            $ext = $file->extension();
        }

        // 若 destpath root 為 public 需移除，請直接使用 PublicImageService 
        $destPath = str_replace('public/', '', $destPath);
        return $this->_uploadByFileContent($file, $destPath, $destFileName, $makeThumbnail, $maxWidth, $maxHeight);
    }

    private function _uploadByFileContent($file, $destPath, $destFileName, $makeThumbnail = true, $maxWidth = 300, $maxHeight = 300)
    {
        if (is_string($file)) {
            $ext = pathinfo($file)['extension'];
        } else {
            $ext = $file->extension();
        }

        $destFileFullName = "$destFileName.$ext";
        $thumbnailFilePath = null;
        $thumbnailFileUrl = null;
        if ($makeThumbnail) {
            $imagePath = Storage::putFileAs($destPath, $file, $destFileFullName);
            $pathParts = pathinfo($imagePath);
            $thumbnailFileName = $this->resizeTo(
                Storage::path($imagePath),
                Storage::path($destPath),
                $pathParts['filename'] . self::FILE_NAME_SUBFIX_THUMB . '.' .  $pathParts['extension'],
                $maxWidth,
                $maxHeight
            );
            $thumbnailFilePath = $destPath . '/' . $thumbnailFileName;
            $thumbnailFileUrl  = Storage::url($destPath) . '/' . $thumbnailFileName;
        }
        return [
            // EX: public/images/vehicle/spec/photo/10.jpg
            "image_filepath" => Storage::putFileAs($destPath, $file, $destFileFullName), // 檔案路徑
            // EX: /storage/images/vehicle/spec/photo/10.jpg
            "image_url" => Storage::url($destPath) . '/' . $destFileFullName,
            // EX: public/images/vehicle/spec/photo/10-thumb.jpg
            "thumbnail_filepath" => $thumbnailFilePath,
            // EX:  storage/images/vehicle/spec/photo/10-thumb.jpg
            "thumbnail_url" => $thumbnailFileUrl,
        ];
    }

    /**
     * 壓縮圖片 (指定大小)
     * @param string $imagePath 要壓縮的圖片路徑
     * @param string $destPath 目的路徑
     * @param string $imageName 檔名
     * @param int $minWidth 最小寬度
     * @param int $minHeight 最小高度
     * @return string 檔案名稱
     */
    public function resizeTo($imagePath, $destPath, $imageName, $minWidth, $minHeight)
    {

        // 判斷照片的方向：使用手機拍照的照片，php 會無法辨識寬高，所以要使用 exif 判斷        
        $exifInfo = @exif_read_data($imagePath);
        $rotateValue = 0;
        if (isset($exifInfo) && !empty($exifInfo['Orientation'])) {
            switch ($exifInfo['Orientation']) {
                case 8:
                    $rotateValue = 90;
                    break;
                case 3:
                    $rotateValue = 180;
                    break;
                case 6:
                    $rotateValue = -90;
                    break;
            }
        }

        $imageManager = ImageManager::gd();
        $img = $imageManager->read($imagePath);

        // 經測試已知上傳 高度 > 寬度的圖片，其傳入的預設是用橫的，造成 高度=>寬度 , 寬度=>高度。
        // 使用 orientate 方法來確保不自動旋轉方向 無效
        // var_dump('height: ' . $img->height()); // 直的：寬 3096  橫的：height:684
        // var_dump('width: ' . $img->width()); //  直的：高 5504  橫的：width: 1554

        // 判斷寬高並設定最小寬高
        if ($img->height() > $img->width()) {
            $minHeight = null;
            $img->scale(width: $minWidth);
        } else {
            $minWidth = null;
            $img->scale(height: $minHeight);
        }

        $img->rotate($rotateValue)->save($destPath . '/' . $imageName);
        return $imageName;
    }

    /**
     * 取得 storage/app 下的縮圖路徑
     * @param string $filePath 路徑(包含檔名)
     * @return string 
     */
    public function getStorageThumbnailPath($filePath)
    {
        $defaultPhotoPath =  self::DEFAULT_IMAGE;
        if (!$filePath) return $defaultPhotoPath;
        $pathParts = pathinfo($filePath);
        $path = $pathParts['dirname'] . '/' . $pathParts['filename'] . self::FILE_NAME_SUBFIX_THUMB . '.' .  $pathParts['extension'];
        return $path;
    }

    /**
     * 取得 data:image/jpeg;base64 縮圖資料
     *
     * @param string $filePath 路徑(包含檔名)
     * @return string
     */
    public function getThumbnailData($filePath)
    {
        $dirFilePath = $this->getStorageThumbnailPath($filePath);
        $fullFilePath = $this->getFullPath($dirFilePath);    //EX： /app/backend/storage/app/public/vehicle/spec/photo/        
        $type = pathinfo($fullFilePath, PATHINFO_EXTENSION);

        if (!is_file($fullFilePath)) {
            return;
        }
        $data = file_get_contents($fullFilePath);
        $base64 = 'data:image/' . $type . ';base64,' . base64_encode($data);
        return $base64;
    }

    /**
     * 取得 data:image/jpeg;base64 縮圖資料
     *
     * @param string $filePath 路徑(包含檔名)
     * @return string
     */
    public function getData($filePath)
    {

        $filePath = $this->getFullPath($filePath);    //EX： /app/backend/storage/app/public/vehicle/spec/photo/
        if (!is_file($filePath)) {
            $filePath = $this->getFullPath(self::DEFAULT_IMAGE);
        }

        $type = pathinfo($filePath, PATHINFO_EXTENSION);

        if (!is_file($filePath)) {
            return;
        }
        $data = file_get_contents($filePath);
        $base64 = 'data:image/' . $type . ';base64,' . base64_encode($data);
        return $base64;
    }

    public function getFullPath($filePath)
    {
        return storage_path('app') . "/" . $filePath;
    }

    public function exist($filePath)
    {
        if (empty($filePath)) {
            return false;
        }

        $fileFullPath = $this->getFullPath($filePath);
        if (is_file($fileFullPath)) {
            return true;
        }
        return false;
    }

    const PUBLIC_ROOT_PATH = "public/images";

    const PUBLIC_ROUTE_ROOT_PATH = "/api/images";

    /**
     * 取得公開圖片的縮圖路徑
     * @param string $filePath 路徑(包含檔名)
     * @return string 
     */
    // vehicle/spec/photo/1.jpeg
    public function getPublicThumbnailPath($filePath)
    {
        if (!$filePath) return self::DEFAULT_IMAGE;
        $pathParts = pathinfo(self::PUBLIC_ROOT_PATH . "/" . $filePath);
        // public/images/vehicle/spec/photo/1-thumb.jpeg
        return $pathParts['dirname'] . '/' . $pathParts['filename'] . self::FILE_NAME_SUBFIX_THUMB . '.' .  $pathParts['extension'];
    }

    public function getPublicPath($filePath)
    {
        return self::PUBLIC_ROOT_PATH . '/' . $filePath;
    }

    /**
     * 取得公開圖片的縮圖路徑
     * @param string $filePath 路徑(包含檔名)
     * @return string 
     */
    // vehicle/spec/photo/1.jpeg
    public function getPublicThumbnailUrl($filePath)
    {
        $path = $this->getPublicThumbnailPath($filePath);
        // public/images/vehicle/spec/photo/1-thumb.jpeg
        $filePath = str_replace(self::PUBLIC_ROOT_PATH . '/', '', $path);

        return $this->getPublicFullUrl($filePath);
    }

    // vehicle/spec/photo/1.jpeg
    public function getPublicUrl($filePath)
    {
        if (!$filePath) return  self::DEFAULT_IMAGE;
        // 產生 api/images/vehicle/spec/photo/1.jpeg
        return $this->getPublicFullUrl($filePath);
    }

    private function getPublicFullUrl($filePath)
    {
        return  self::PUBLIC_ROUTE_ROOT_PATH . "/" . $filePath;
        //retuPUBLIC_rn $filePath = str_replace(self::ROOT_PATH, self::ROUTE_ROOT_PATH, $filePath);
    }

    /**
     * 刪除圖片檔案
     * @param string $filePath 路徑
     * @return bool 
     */
    public function removeFile(string $filePath)
    {
        $thumbnailFilePath  = $this->getStorageThumbnailPath($filePath);

        if ($thumbnailFilePath == self::DEFAULT_IMAGE) {
            return true;
        }

        // 可以刪除原始圖
        if (Storage::exists($thumbnailFilePath)) {
            // 刪除縮圖
            return Storage::delete([$filePath, $thumbnailFilePath]);
        } else {
            return Storage::delete($filePath);
        }
    }
}

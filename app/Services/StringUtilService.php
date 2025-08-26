<?php 
namespace App\Services;

class StringUtilService{

    public static function isJson($data = '', $assoc = false) {
        $data = json_decode($data, $assoc);
        if ($data && (is_object($data)) || (is_array($data) && !empty($data))) {
            return $data;
        }
        return false;
    }
    
    
}
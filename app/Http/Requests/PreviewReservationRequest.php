<?php

namespace App\Http\Requests;

use App\Models\Reservation;
use App\Rules\Cellphone;
use App\Services\ReservationService;
use App\Services\UTCtoAppTime;
use Exception;
use DateTime;
use Illuminate\Foundation\Http\FormRequest;

class PreviewReservationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {

        return [
            // 預定時段
            Reservation::EXPECTSTARTTIME => ['required', 'date'],
            Reservation::EXPECTENDTIME => ['required', 'date', 'after:expectstarttime'],
            ReservationService::ACTION_FIELD_TOPUPCODE => 'nullable',
            Reservation::TOTALNUMBEROFPEOPLE=>['required', 'integer'],
            // 優惠代碼
            ReservationService::ACTION_FIELD_COUPONCODE=> 'nullable',
            "items" => 'array|required',
            'items.*.fairway_id' => ['required', 'integer'],
        ];
    }
    
    
    /**
     * Get custom attributes for validator errors.
     *
     * @return array
     */
    public function attributes()
    {
        return [
             // 預定時段
             Reservation::EXPECTSTARTTIME => '開始時段',
             Reservation::EXPECTENDTIME => '結束時段',
             ReservationService::ACTION_FIELD_TOPUPCODE => '會員代碼',
             Reservation::TOTALNUMBEROFPEOPLE=>'人數',
             // 優惠代碼
             ReservationService::ACTION_FIELD_COUPONCODE=> '優惠券代碼',
             "items" => '球道清單',
             'items.*.fairway_id' => '球道',
        ];
    }


    /**
     * Override validated() 方法，自動轉換 UTC 到台灣時間
     */
    public function validated($key = null, $default = null)
    {
        $validated = parent::validated($key, $default);

        foreach ($validated as $key => $value) {
            if (in_array($key, [Reservation::EXPECTSTARTTIME, Reservation::EXPECTENDTIME])) {
                if ($this->isUtcDatetime($value)) {
                    $validated[$key] = UTCtoAppTime::parseToString($value);
                }
            }
        }

        $now = new DateTime();
        $startTime = new DateTime($validated[Reservation::EXPECTSTARTTIME]);
        $endTime = new DateTime($validated[Reservation::EXPECTENDTIME]);
        
        if($startTime < $now){
            throw new Exception("開始時段必須大於現在時間");
        }
        if($endTime < $now){
            throw new Exception("結束時段必須大於現在時間");
        }

        return $validated;
    }

    /**
     * 判斷值是否為 UTC 日期時間格式
     */
    private function isUtcDatetime($value)
    {
        return is_string($value) && preg_match('/\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\.\d{3}Z/', $value);
    }

}

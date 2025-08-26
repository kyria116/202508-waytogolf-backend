<?php

namespace App\Http\Requests;

use App\Models\Payment;
use App\Models\Reservation;
use App\Rules\Cellphone;
use App\Services\ReservationService;
use App\Services\UTCtoAppTime;
use Exception;
use DateTime;
use Illuminate\Foundation\Http\FormRequest;

class StoreReservationRequest extends FormRequest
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
            Reservation::TOTALNUMBEROFPEOPLE => ['required', 'integer'],
            ReservationService::ACTION_FIELD_TOPUPCODE => 'nullable',
            // 優惠代碼
            ReservationService::ACTION_FIELD_COUPONCODE => 'nullable',
            // 預定人資料
            "membername" => "required",
            "membercellphone" => ["required", new Cellphone],
            "memberemail" => "nullable",
            // // 發票開立方式：會員載具、手機載具、公司發票
            // "receiptissuetype" => "required",
            // // 公司發票
            // "receiptcompanyname" =>'nullable',
            // "receipttaxid" => 'nullable',
            // "receiptaddress" => 'nullable',
            // // 會員載具
            // "receiptmembercarrier" => 'nullable',
            // // 手機載具
            // "receiptmobilecarrier" => 'nullable',
            "processmemo" => 'nullable',
            "payment" => ['required', 'array'],
            // 發票開立方式：會員載具、手機載具、公司發票
            Payment::REQUEST_FIELD_RECEIPTISSUETYPE => ['nullable'],
            // 發票客戶名稱(若 issuetype 是 company 才需要填)
            Payment::REQUEST_FIELD_RECEIPTCUSTOMERNAME => 'required_if:payment.receiptissuetype,' . Payment::RECEIPT_ISSUE_TYPE_COMPANY_INVOICE,
            Payment::REQUEST_FIELD_RECEIPTCUSTOMERTAXID => 'required_if:payment.receiptissuetype,' . Payment::RECEIPT_ISSUE_TYPE_COMPANY_INVOICE,
            Payment::REQUEST_FIELD_RECEIPTCUSTOMERADDRESS => 'required_if:payment.receiptissuetype,' . Payment::RECEIPT_ISSUE_TYPE_COMPANY_INVOICE,
            // 會員載具
            Payment::REQUEST_FIELD_RECEIPTMEMBERCARRIER => 'nullable',
            // 手機載具
            Payment::REQUEST_FIELD_RECEIPTMOBILECARRIER => 'nullable',
            "items" => 'array|required',
            'items.*.fairway_id' => ['required', 'integer']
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
            Reservation::TOTALNUMBEROFPEOPLE => '總人數',

            // 優惠代碼
            ReservationService::ACTION_FIELD_COUPONCODE => '優惠券代碼',
            "items" => '球道清單',
            'items.*.fairway_id' => '球道',

            // 預定人資料
            Reservation::MEMBERNAME => '預定人',
            Reservation::MEMBERCELLPHONE => '手機',
            Reservation::MEMBEREMAIL => 'Email',
            Reservation::PROCESSMEMO => '處理備註',
            "payment" => '付款單',
            // 會員載具
            "payment.receiptmembercarrier" => '會員載具',

            // 手機載具
            "payment.receiptmobilecarrier" => '手機載具',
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
